<?php
/**
 * Курси як послуги Appointer.
 *
 * Онлайн записують не «годину взагалі», а конкретну програму: людина
 * обирає курс на сайті, і в CRM має бути видно, на що саме вона
 * прийшла. Тому кожному курсу відповідає послуга в Appointer.
 *
 * Тривалість послуги — одна година, бо бронюється ПЕРШЕ заняття:
 * курс на 5–20 годин розтягнутий на тижні, і покласти його одним
 * записом у календар неможливо. Решту годин ставить інструктор.
 *
 * Ціна — повна вартість курсу. Оплата проходить поза сайтом, тож це
 * інформація, а не рахунок: і менеджер, і клієнт бачать у картці
 * запису, про яку суму йдеться (рішення замовника 2026-12-01).
 *
 * Звʼязок тримається полем `code` послуги: туди пишемо код курсу
 * (TRIAL, STARTER…), а в курс — `appointer_service` з productId.
 * Шукати за назвою не можна: назву в кабінеті перейменують, і
 * синхронізація почне плодити дублі.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Скільки триває заняття в календарі, хвилин. */
const FR_LESSON_MINUTES = 60;

/** Послуга Appointer, прив'язана до курсу. 0 — не прив'язана. */
function fr_course_service( int $course_id ): int {
	return (int) get_post_meta( $course_id, 'appointer_service', true );
}

/**
 * Курси, на які можна записатися онлайн: опубліковані й з прив'язаною
 * послугою. Порядок — той самий, що в каталозі.
 */
function fr_bookable_courses( string $lang = '' ): array {
	$args = [
		'post_type'      => FR_COURSE,
		'post_status'    => 'publish',
		'numberposts'    => -1,
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
		'meta_key'       => 'appointer_service',
		'meta_compare'   => 'EXISTS',
	];
	// Без мови REST віддав би і український курс, і його англійську
	// копію — у формі зʼявлялося б десять програм замість пʼяти.
	if ( '' !== $lang ) {
		$args['lang'] = $lang;
	}
	$found = get_posts( $args );

	$out = [];
	foreach ( $found as $p ) {
		$pid = fr_course_service( $p->ID );
		if ( $pid ) {
			$out[ $p->post_name ] = [
				'id'      => $p->ID,
				'slug'    => $p->post_name,
				'title'   => get_the_title( $p ),
				// Код курсу — те саме, що написано в каталозі й у
				// заголовку сторінки курсу (STARTER, ADVANCED…). Форма
				// підписує програми ним, щоб людина, яка прийшла з
				// каталогу, побачила знайоме слово, а не друге ім'я.
				'code'    => (string) get_field( 'code', $p->ID ),
				'hours'   => function_exists( 'fr_course_hours' ) ? (int) fr_course_hours( $p->ID ) : 0,
				'service' => $pid,
			];
		}
	}
	return $out;
}

/**
 * Окремі заняття по годині.
 *
 * Чимала частина людей приходить не на курс, а на одну годину —
 * потренуватися або відновити навички після зими (замовник,
 * 2026-12-08). Окремого типу запису під них немає навмисно: ставки
 * вже лежать у «Курси → Ціни → Додаткові заняття», звідки їх бере
 * калькулятор. Другий список тих самих годин у другому місці
 * розійшовся б із першим після першої ж зміни ціни.
 *
 * Іконку беремо з типів занять: у репітері цін її немає, а тип
 * той самий, що й у складі курсів.
 *
 * @return array<string,array{id:string,code:string,label:string,rate:int,icon:string}>
 */
function fr_extra_lessons(): array {
	// Іконку й опис заняття веде не прайс, а список типів: прайс
	// відповідає за ціну, список — за те, як заняття виглядає й
	// називається людською мовою.
	$look = [];
	foreach ( (array) get_field( 'lesson_types', 'option' ) as $row ) {
		if ( ! empty( $row['id'] ) ) {
			$look[ (string) $row['id'] ] = [
				'icon' => (string) ( $row['icon'] ?: 'i-moto' ),
				'desc' => (string) ( $row['desc'] ?? '' ),
			];
		}
	}

	$out = [];
	foreach ( (array) get_field( 'extras', 'option' ) as $row ) {
		$type = (string) ( $row['type'] ?? '' );
		$rate = (int) ( $row['rate'] ?? 0 );
		$name = trim( (string) ( $row['label'] ?? '' ) );
		if ( '' === $type || '' === $name || $rate <= 0 ) {
			continue;
		}
		$out[ $type ] = [
			'id'    => $type,
			// Префікс потрібен, щоб код заняття не зіткнувся з кодом
			// курсу: і те, й те лежить в Appointer одним списком.
			'code'  => 'EXTRA-' . strtoupper( $type ),
			'label' => $name,
			'rate'  => $rate,
			'icon'  => $look[ $type ]['icon'] ?? 'i-moto',
			'desc'  => $look[ $type ]['desc'] ?? '',
		];
	}
	return $out;
}

/**
 * Окремі заняття, на які вже можна записатися онлайн.
 *
 * Номер послуги не зберігаємо ніде: шукаємо за кодом у списку, який
 * однаково вже прийшов із CRM і лежить у кеші. Так воно само собою
 * лагодиться після будь-якого перенесення бази — а в окремого
 * заняття й немає запису, у якому той номер тримати.
 *
 * Слаг із префіксом `extra-`: ним заняття ходить у формі запису
 * нарівні з курсом, і сплутати його зі слагом курсу не можна.
 */
function fr_bookable_extras( string $lang = '' ): array {
	$by_code = [];
	foreach ( fr_ap_services() as $s ) {
		if ( '' !== ( $s['code'] ?? '' ) ) {
			$by_code[ $s['code'] ] = (int) $s['id'];
		}
	}

	$out = [];
	foreach ( fr_extra_lessons() as $e ) {
		$pid = $by_code[ $e['code'] ] ?? 0;
		if ( ! $pid ) {
			continue;
		}
		$e['slug']    = 'extra-' . $e['id'];
		$e['service'] = $pid;
		// Назва в CRM лишається українською — її читає адміністратор
		// школи. Перекладаємо лише те, що йде у форму на сайті.
		$e['label']   = fr_t( $e['label'], $lang );
		if ( '' !== $e['desc'] ) {
			$e['desc'] = fr_t( $e['desc'], $lang );
		}
		$out[ $e['slug'] ] = $e;
	}
	return $out;
}

/** Назва послуги в Appointer: коротка, бо її видно в клітинці календаря. */
function fr_service_name( int $course_id ): string {
	$title = get_the_title( $course_id );
	$hours = function_exists( 'fr_course_hours' ) ? fr_course_hours( $course_id ) : 0;

	// У пробного одна година — дописувати «— 1 год» ні до чого.
	return $hours > 1 ? $title . ' — ' . $hours . ' год' : $title;
}

/**
 * Зводить послуги Appointer з курсами сайту.
 *
 * Нічого не видаляє: послуга, якої більше немає серед курсів, лишається
 * в CRM — на неї можуть посилатися старі записи. Прибирають вручну.
 */
function fr_services_sync( bool $apply ): array {
	$report = [];

	$remote = fr_ap( 'GET', '/services' );
	if ( is_wp_error( $remote ) ) {
		return [ [ 'error', 'CRM не відповідає: ' . $remote->get_error_message() ] ];
	}

	$by_code = [];
	foreach ( (array) $remote as $s ) {
		$code = trim( (string) ( $s['code'] ?? '' ) );
		if ( '' !== $code ) {
			$by_code[ $code ] = $s;
		}
	}

	$courses = get_posts( [
		'post_type'   => FR_COURSE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => 'menu_order',
		'order'       => 'ASC',
	] );

	foreach ( $courses as $c ) {
		// Мовні копії курсу мають однаковий код, тобто ведуть до однієї
		// послуги в CRM. Через це кожен деплой перейменовував її то
		// українською, то англійською — залежно від того, яка копія
		// трапилася циклу останньою, — і дарма смикав API. Назва
		// послуги має бути українська: її читають адміністратори
		// школи в кабінеті Appointer.
		if ( function_exists( 'pll_get_post_language' ) && function_exists( 'pll_default_language' ) ) {
			$lang = pll_get_post_language( $c->ID );
			if ( $lang && $lang !== pll_default_language() ) {
				continue;
			}
		}

		$code = trim( (string) get_field( 'code', $c->ID ) );
		if ( '' === $code ) {
			$report[] = [ 'skip', $c->post_name . ': немає коду курсу' ];
			continue;
		}

		$name  = fr_service_name( $c->ID );
		$price = (float) get_field( 'price', $c->ID );
		$known = $by_code[ $code ] ?? null;

		// Послугу могли прив'язати раніше, ще без коду — тоді беремо її
		// за збереженим productId і дописуємо код.
		if ( ! $known ) {
			$saved = fr_course_service( $c->ID );
			foreach ( (array) $remote as $s ) {
				if ( $saved && $saved === (int) ( $s['productId'] ?? 0 ) ) {
					$known = $s;
					break;
				}
			}
		}

		$body = [
			'nameML'   => [ 'nameUk' => $name ],
			'duration' => FR_LESSON_MINUTES,
			'workCost' => 0,
			'price'    => $price,
			'code'     => $code,
			'isActive' => true,
		];

		if ( $known ) {
			$pid  = (int) $known['productId'];
			$same = $name === (string) ( $known['nameML']['nameUk'] ?? '' )
				&& abs( $price - (float) ( $known['price'] ?? 0 ) ) < 0.01
				&& $code === trim( (string) ( $known['code'] ?? '' ) )
				&& FR_LESSON_MINUTES === (int) ( $known['duration'] ?? 0 );

			if ( $same ) {
				$report[] = [ 'ok', sprintf( '%s → #%d «%s», без змін', $code, $pid, $name ) ];
			} else {
				$report[] = [ 'patch', sprintf( '%s → #%d «%s», %s грн', $code, $pid, $name, (int) $price ) ];
				if ( $apply ) {
					$res = fr_ap( 'PATCH', '/services/' . $pid, $body );
					if ( is_wp_error( $res ) ) {
						$report[] = [ 'error', $code . ': ' . $res->get_error_message() ];
						continue;
					}
				}
			}
			if ( $apply ) {
				update_post_meta( $c->ID, 'appointer_service', $pid );
			}
			continue;
		}

		$report[] = [ 'create', sprintf( '%s «%s», %s грн', $code, $name, (int) $price ) ];
		if ( ! $apply ) {
			continue;
		}

		$res = fr_ap( 'POST', '/services', $body );
		if ( is_wp_error( $res ) ) {
			$report[] = [ 'error', $code . ': ' . $res->get_error_message() ];
			continue;
		}
		$pid = (int) ( $res['productId'] ?? 0 );
		if ( $pid ) {
			update_post_meta( $c->ID, 'appointer_service', $pid );
			$report[] = [ 'ok', $code . ' → #' . $pid ];
		}
	}

	// Окремі заняття. Та сама механіка, але без мета-поля: прив'язка
	// тримається кодом EXTRA-*, який ми самі й пишемо.
	foreach ( fr_extra_lessons() as $e ) {
		$known = $by_code[ $e['code'] ] ?? null;
		$body  = [
			'nameML'   => [ 'nameUk' => $e['label'] ],
			'duration' => FR_LESSON_MINUTES,
			'workCost' => 0,
			'price'    => (float) $e['rate'],
			'code'     => $e['code'],
			'isActive' => true,
		];

		if ( $known ) {
			$pid  = (int) $known['productId'];
			$same = $e['label'] === (string) ( $known['nameML']['nameUk'] ?? '' )
				&& abs( $e['rate'] - (float) ( $known['price'] ?? 0 ) ) < 0.01
				&& FR_LESSON_MINUTES === (int) ( $known['duration'] ?? 0 );

			if ( $same ) {
				$report[] = [ 'ok', sprintf( '%s → #%d «%s», без змін', $e['code'], $pid, $e['label'] ) ];
				continue;
			}
			$report[] = [ 'patch', sprintf( '%s → #%d «%s», %d грн/год', $e['code'], $pid, $e['label'], $e['rate'] ) ];
			if ( $apply ) {
				$res = fr_ap( 'PATCH', '/services/' . $pid, $body );
				if ( is_wp_error( $res ) ) {
					$report[] = [ 'error', $e['code'] . ': ' . $res->get_error_message() ];
				}
			}
			continue;
		}

		$report[] = [ 'create', sprintf( '%s «%s», %d грн/год', $e['code'], $e['label'], $e['rate'] ) ];
		if ( ! $apply ) {
			continue;
		}
		$res = fr_ap( 'POST', '/services', $body );
		if ( is_wp_error( $res ) ) {
			$report[] = [ 'error', $e['code'] . ': ' . $res->get_error_message() ];
			continue;
		}
		$report[] = [ 'ok', $e['code'] . ' → #' . (int) ( $res['productId'] ?? 0 ) ];
	}

	if ( $apply ) {
		delete_transient( 'fr_ap_services' );
	}
	return $report;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'fr services', static function ( $args ): void {
		$apply = in_array( 'yes', (array) $args, true );
		if ( ! fr_ap_ready() ) {
			WP_CLI::error( 'Немає ключа Appointer у оточенні контейнера.' );
		}
		foreach ( fr_services_sync( $apply ) as [ $kind, $line ] ) {
			$kind === 'error' ? WP_CLI::warning( $line ) : WP_CLI::log( '  ' . $kind . ': ' . $line );
		}
		$apply
			? WP_CLI::success( 'Зведено.' )
			: WP_CLI::log( "\n  Це лише перегляд. Щоб виконати — додати аргумент yes" );
	} );
}

/**
 * Імена інструкторів мовою сторінки.
 *
 * У CRM імена записані українською — вона для адміністратора. Для
 * відвідувача беремо заголовок картки інструктора потрібною мовою:
 * картки звʼязані з CRM полем `appointer_id`, і переклад у них уже
 * є. Кого в картках немає — лишається як у CRM: це краще, ніж
 * показати людині номер співробітника.
 *
 * @param array<int, string> $crm id у CRM → імʼя звідти.
 * @return array<int, string>
 */
function fr_instructor_names( array $crm, string $lang = '' ): array {
	if ( '' === $lang || ! $crm ) {
		return $crm;
	}
	$mates = get_posts( [
		'post_type'   => FR_MATE,
		'numberposts' => -1,
		'post_status' => 'publish',
		'lang'        => $lang,
		'meta_query'  => [
			[ 'key' => 'appointer_id', 'compare' => 'EXISTS' ],
		],
	] );
	foreach ( $mates as $m ) {
		$id = (int) get_post_meta( $m->ID, 'appointer_id', true );
		if ( $id && isset( $crm[ $id ] ) ) {
			$crm[ $id ] = get_the_title( $m );
		}
	}

	return $crm;
}

/** Те саме для одного інструктора. */
function fr_instructor_name( int $crm_id, string $fallback, string $lang = '' ): string {
	$one = fr_instructor_names( [ $crm_id => $fallback ], $lang );

	return (string) ( $one[ $crm_id ] ?? $fallback );
}
