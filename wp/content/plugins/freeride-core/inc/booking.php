<?php
/**
 * Запис на заняття: наша форма замість віджета Appointer.
 *
 * Чому своя форма. Віджет не вміє нашого оформлення зсередини, тягне
 * власний React на кожну сторінку, не дає ні передоплати (провайдерів
 * у компанії не під'єднано), ні власної сторінки відгуку, ні звʼязку
 * з майбутньою картою райдера. А головне — він пише в CRM напряму з
 * браузера, тож перевірити щось до запису неможливо.
 *
 * Що саме перевіряємо тут, чого не перевіряє ніхто інший:
 *
 *  1. Слот мусить бути серед тих, що ми самі порахували секунду тому.
 *     Appointer приймає будь-який час: поза графіком, у минуле, на зайняту
 *     годину — у документації так і написано. Якщо довіритися тому, що
 *     надіслав браузер, запис можна створити на третю ночі 2019 року.
 *  2. Послугу й ціну бере сервер зі списку послуг CRM. Із браузера
 *     приходить лише `productId`, і той звіряється з білим списком —
 *     інакше ціну можна переписати в DevTools.
 *  3. Перевірка слоту й створення запису відбуваються під замком бази.
 *     Сам Appointer перевіряє зайнятість не атомарно: два одночасні
 *     запити проходять обидва, і два учні їдуть на одну годину.
 *     Замок робить нашу форму єдиною чергою.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_BOOKING = 'fr_booking';

/** Локальна копія запису. CRM — джерело правди, але заявку не можна втрачати через її недоступність. */
add_action( 'init', static function (): void {
	register_post_type( FR_BOOKING, [
		'labels' => [
			'name'          => 'Записи',
			'singular_name' => 'Запис',
			'menu_name'     => 'Записи на заняття',
			'all_items'     => 'Усі записи',
			'edit_item'     => 'Запис',
			'not_found'     => 'Записів немає',
		],
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-calendar-alt',
		'menu_position'       => 24,
		'capability_type'     => 'post',
		'capabilities'        => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap'        => true,
		'supports'            => [ 'title' ],
		'has_archive'         => false,
		'rewrite'             => false,
		'exclude_from_search' => true,
	] );
} );

add_filter( 'manage_' . FR_BOOKING . '_posts_columns', static function (): array {
	return [
		'cb'        => '<input type="checkbox">',
		'title'     => 'Хто',
		'fr_when'   => 'Коли',
		'fr_phone'  => 'Телефон',
		'fr_event'  => 'У CRM',
		'fr_status' => 'Статус',
		'fr_ref'    => 'Джерело',
		'date'      => 'Записався',
	];
} );

add_action( 'manage_' . FR_BOOKING . '_posts_custom_column', static function ( string $col, int $id ): void {
	switch ( $col ) {
		case 'fr_when':
			echo esc_html( (string) get_post_meta( $id, 'slot', true ) );
			break;
		case 'fr_phone':
			$p = (string) get_post_meta( $id, 'phone', true );
			echo $p ? '<a href="tel:' . esc_attr( $p ) . '">' . esc_html( $p ) . '</a>' : '—';
			break;
		case 'fr_event':
			$e = (int) get_post_meta( $id, 'appointer_event_id', true );
			echo $e
				? '<a target="_blank" rel="noopener" href="https://client.appointer.ua/uk/company-5285/calendar">#' . esc_html( (string) $e ) . '</a>'
				: '<span style="color:#b32d2e">не створено</span>';
			break;
		case 'fr_status':
			echo esc_html( (string) get_post_meta( $id, 'status', true ) ?: '—' );
			break;
		case 'fr_ref':
			fr_ref_cell( $id );
			break;
	}
}, 10, 2 );

/* ------------------------------------------------------------------ *
 *  Наші ендпоінти
 * ------------------------------------------------------------------ */

add_action( 'rest_api_init', static function (): void {

	// Вільні години. Персональних даних не віддає нічого: лише дати,
	// години та імена інструкторів — те саме, що видно в розкладі.
	register_rest_route( 'freeride/v1', '/booking/slots', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'fr_booking_slots_route',
	] );

	register_rest_route( 'freeride/v1', '/booking', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'fr_booking_create_route',
		'args'                => [
			'date'       => [ 'required' => true ],
			'time'       => [ 'required' => true ],
			'phone'      => [ 'required' => true ],
			'instructor' => [ 'required' => true ],
			'service'    => [ 'required' => true ],
		],
	] );
} );

/** Скільки днів наперед показуємо. Далі графік усе одно не заповнений. */
function fr_booking_horizon(): int {
	return (int) apply_filters( 'fr_booking_horizon_days', 45 );
}

function fr_booking_slots_route( WP_REST_Request $req ): WP_REST_Response {
	$services = fr_ap_services();

	// Який курс записують. Слаг, а не номер послуги: номер — це чужий
	// ідентифікатор, і підставити в адресу можна будь-який. Слаг ми
	// звіряємо зі своїм списком, тож обрати можна лише те, що сайт
	// справді пропонує.
	$course  = sanitize_title( (string) $req->get_param( 'course' ) );
	// Мова приходить параметром: у REST немає сторінки, за якою
	// Polylang міг би її вгадати, а без неї у відповідь ідуть курси
	// обох мов — у формі зʼявлялося б десять програм замість пʼяти.
	$lang    = fr_rest_lang( $req );
	fr_use_lang( $lang );
	$courses = fr_bookable_courses( $lang );
	// Окремі години йдуть тим самим шляхом, що й курси: та сама
	// послуга на 60 хвилин, той самий календар. Різниця лише в тому,
	// як їх підписати, тому у відповідь вони йдуть окремим списком.
	$extras  = fr_bookable_extras( $lang );
	$known   = $courses + $extras;
	$pid     = $known[ $course ]['service'] ?? 0;
	$service = $pid ? ( $services[ $pid ] ?? null ) : null;

	// Курс не назвали або його послуга зникла з CRM — беремо перший
	// курс зі списку, щоб форма не лишалася порожньою. Саме курс, не
	// окрему годину: з каталогу сюди приходять по програмі.
	if ( ! $service ) {
		foreach ( $courses as $slug => $c ) {
			if ( isset( $services[ $c['service'] ] ) ) {
				$service = $services[ $c['service'] ];
				// Віддаємо слаг, який справді взяли: інакше форма не
				// знає, яку програму підсвітити, і людина бачить ціну
				// без назви.
				$course  = $slug;
				break;
			}
		}
	}
	if ( ! $service ) {
		$service = $services ? reset( $services ) : null;
	}

	if ( ! $service ) {
		// CRM недоступна — форма покаже телефон замість календаря.
		$r = new WP_REST_Response( [ 'ok' => false, 'reason' => 'crm' ], 200 );
		$r->header( 'Cache-Control', 'public, max-age=30' );
		return $r;
	}

	$from  = fr_ap_now()->format( 'Y-m-d' );
	$to    = fr_ap_now()->modify( '+' . fr_booking_horizon() . ' days' )->format( 'Y-m-d' );
	$slots = fr_ap_slots( $from, $to, $service['duration'] );

	// У CRM лишаються всі заведені співробітники, зокрема тестові.
	// Записують із сайту лише тих, у кого є опублікована сторінка
	// інструктора. Чистимо саме години, а не лише підписи: якщо о 14:00
	// вільний тільки хтось зайвий, цієї години взагалі не має бути —
	// інакше людина вибере час, якого для неї немає.
	$bookable = fr_ap_bookable();
	foreach ( $slots as $day => $hours ) {
		foreach ( $hours as $hh => $ids ) {
			$ids = array_values( array_filter(
				array_map( 'intval', (array) $ids ),
				static fn( int $id ): bool => isset( $bookable[ $id ] )
			) );
			if ( $ids ) {
				$slots[ $day ][ $hh ] = $ids;
			} else {
				unset( $slots[ $day ][ $hh ] );
			}
		}
		if ( ! $slots[ $day ] ) {
			unset( $slots[ $day ] );
		}
	}

	// У відповідь ідуть лише ті, хто справді має вільні години. Власницький
	// акаунт компанії теж значиться співробітником, але графіка в нього
	// немає — і віддавати його ім'я назовні ні до чого.
	$busy   = [];
	foreach ( $slots as $hours ) {
		foreach ( $hours as $ids ) {
			foreach ( $ids as $id ) {
				$busy[ (int) $id ] = true;
			}
		}
	}
	// Нового інструктора могли завести в кабінеті хвилину тому, а список
	// співробітників кешується на годину. Якщо в слотах є хтось, кого в
	// кеші немає, перепитуємо CRM — інакше людина побачила б номер
	// замість імені й не зрозуміла б, до кого записується.
	$users = fr_ap_instructors();
	foreach ( array_keys( $busy ) as $id ) {
		if ( ! isset( $users[ $id ] ) ) {
			$users = fr_ap_instructors( true );
			break;
		}
	}

	$people = [];
	foreach ( $users as $id => $u ) {
		if ( isset( $busy[ (int) $id ] ) ) {
			$people[ (int) $id ] = $u['name'];
		}
	}
	// Імена — мовою сторінки: з CRM вони приходять лише українською.
	$people = fr_instructor_names( $people, $lang );

	$r = new WP_REST_Response( [
		'ok'          => true,
		'service'     => $service,
		'course'      => $course && isset( $known[ $course ] ) ? $course : '',
		'courses'     => array_values( array_map(
			static fn( array $c ): array => [
				'slug'  => $c['slug'],
				'code'  => $c['code'],
				'title' => $c['title'],
				'hours' => $c['hours'],
			],
			$courses
		) ),
		'extras'      => array_values( array_map(
			static fn( array $e ): array => [
				'slug'  => $e['slug'],
				'label' => $e['label'],
				'rate'  => $e['rate'],
				'icon'  => $e['icon'],
			],
			$extras
		) ),
		'instructors' => $people,
		'days'        => $slots,
	], 200 );
	// Хвилина кешу: достатньо, щоб витримати навалу з реклами, і мало,
	// щоб людина не побачила щойно зайнятий слот.
	$r->header( 'Cache-Control', 'public, max-age=60' );
	return $r;
}

/** Хто прийшов. За проксі справжню адресу підставляє wp-config. */
function fr_booking_ip(): string {
	return (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
}

/**
 * Обмеження частоти.
 *
 * Два рахунки: з однієї адреси й на один телефон. Перший проти ботів,
 * другий проти людини, яка з нудьги заб'є інструктору весь тиждень.
 */
function fr_booking_rate_ok( string $phone ): string {
	$ip   = 'fr_bk_ip_' . md5( fr_booking_ip() );
	$ph   = 'fr_bk_ph_' . md5( $phone );
	$okIp = (int) get_transient( $ip ) < (int) apply_filters( 'fr_booking_max_per_ip', 15 );
	$okPh = (int) get_transient( $ph ) < (int) apply_filters( 'fr_booking_max_per_phone', 3 );

	// Спробу з адреси рахуємо завжди: інакше бот перебирав би слоти
	// безкоштовно. Телефон рахуємо лише за створений запис — людина,
	// яка натрапила на щойно зайняту годину, не винна.
	set_transient( $ip, (int) get_transient( $ip ) + 1, HOUR_IN_SECONDS );

	// Яка саме межа — це дві різні ситуації для людини, і плутати їх
	// не можна. За одним IP сидить ціла родина або офіс: сказати їм
	// «ви вже записані» означає збрехати тому, хто ще не записувався.
	if ( ! $okPh ) {
		return 'phone';
	}
	return $okIp ? '' : 'ip';
}

function fr_booking_rate_done( string $phone ): void {
	$ph = 'fr_bk_ph_' . md5( $phone );
	set_transient( $ph, (int) get_transient( $ph ) + 1, DAY_IN_SECONDS );
}

function fr_booking_err( string $code, string $msg, int $status = 400 ): WP_REST_Response {
	return new WP_REST_Response( [ 'ok' => false, 'code' => $code, 'error' => $msg ], $status );
}

function fr_booking_create_route( WP_REST_Request $req ): WP_REST_Response {
	if ( ! fr_ap_ready() ) {
		return fr_booking_err( 'crm', __( 'Запис тимчасово недоступний. Зателефонуйте нам, будь ласка.', 'freeride-core' ), 503 );
	}

	// Приманка і час заповнення. Робот надсилає форму миттєво й
	// заповнює все, що бачить у розмітці.
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return new WP_REST_Response( [ 'ok' => true, 'bot' => true ], 200 );
	}
	$opened = (int) $req->get_param( 'opened' );
	if ( $opened > 0 && ( time() - $opened ) < 3 ) {
		return new WP_REST_Response( [ 'ok' => true, 'bot' => true ], 200 );
	}

	$nonce = (string) $req->get_param( 'nonce' );
	if ( ! wp_verify_nonce( $nonce, 'fr_booking' ) ) {
		return fr_booking_err( 'nonce', __( 'Сторінка відкрита надто давно. Онови її й спробуй ще раз.', 'freeride-core' ), 403 );
	}

	$name  = trim( sanitize_text_field( (string) $req->get_param( 'name' ) ) );
	$phone = fr_ap_phone( (string) $req->get_param( 'phone' ) );
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	$note  = trim( sanitize_textarea_field( (string) $req->get_param( 'note' ) ) );
	// Джерело переходу: його кладе у форму analytics.js, сервер лише переносить.
	$ref   = mb_substr( sanitize_text_field( (string) $req->get_param( 'ref' ) ), 0, 120 );
	$date  = trim( (string) $req->get_param( 'date' ) );
	$time  = trim( (string) $req->get_param( 'time' ) );
	$uid   = (int) $req->get_param( 'instructor' );
	$pid   = (int) $req->get_param( 'service' );

	if ( '' === $phone ) {
		return fr_booking_err( 'phone', __( 'Перевірте номер. Український — 067 123 45 67, закордонний — з кодом країни: +48 601 234 567.', 'freeride-core' ) );
	}
	if ( mb_strlen( $name ) > 60 || mb_strlen( $note ) > 500 ) {
		return fr_booking_err( 'long', __( 'Задовге поле.', 'freeride-core' ) );
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
		return fr_booking_err( 'slot', __( 'Виберіть дату й час.', 'freeride-core' ) );
	}

	$services = fr_ap_services();
	if ( ! isset( $services[ $pid ] ) ) {
		return fr_booking_err( 'service', __( 'Такої послуги немає.', 'freeride-core' ) );
	}

	// Записати можна лише на те, що сайт пропонує. У CRM послуг може
	// бути більше — заведені для кабінету, старі, тимчасові; через
	// форму вони недосяжні.
	$lang    = fr_rest_lang( $req );
	fr_use_lang( $lang );
	$allowed = array_merge(
		array_column( fr_bookable_courses( $lang ), 'service' ),
		array_column( fr_bookable_extras( $lang ), 'service' )
	);
	if ( $allowed && ! in_array( $pid, array_map( 'intval', $allowed ), true ) ) {
		return fr_booking_err( 'service', __( 'На цю програму не записують онлайн.', 'freeride-core' ) );
	}

	$service = $services[ $pid ];

	$limit = fr_booking_rate_ok( $phone );
	if ( 'phone' === $limit ) {
		return fr_booking_err( 'rate', __( 'На цей номер уже є записи. Щоб додати ще один, зателефонуйте нам.', 'freeride-core' ), 429 );
	}
	if ( 'ip' === $limit ) {
		return fr_booking_err( 'rate', __( 'Забагато спроб поспіль. Зачекайте трохи або зателефонуйте нам.', 'freeride-core' ), 429 );
	}

	// Той самий слот і той самий телефон за останні дві хвилини — це
	// подвійне натискання, а не другий учень.
	$once = 'fr_bk_1_' . md5( $phone . $date . $time );
	$prev = get_transient( $once );
	if ( is_array( $prev ) ) {
		return new WP_REST_Response( $prev, 200 );
	}

	global $wpdb;
	$lock = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', 'fr_booking', 7 ) );
	if ( '1' !== $lock ) {
		return fr_booking_err( 'busy', __( 'Саме зараз записується хтось інший. Спробуйте ще раз за секунду.', 'freeride-core' ), 503 );
	}

	try {
		// Перевірка слоту без кешу — під замком і за мить до створення.
		$fresh = fr_ap_slots( $date, $date, $service['duration'], true );
		$free  = $fresh[ $date ][ $time ] ?? [];

		// Той самий відбір, що й у списку вільних годин. Без нього
		// запит в обхід форми записав би до інструктора, якого сайт
		// нікому не показує.
		$bookable = fr_ap_bookable();
		$free     = array_values( array_filter(
			array_map( 'intval', (array) $free ),
			static fn( int $id ): bool => isset( $bookable[ $id ] )
		) );

		if ( ! $free ) {
			// Сюди ж потрапляє підроблений час: минуле, ніч, вихідний.
			// Список вільних годин — єдине джерело правди про те, що можна.
			return fr_booking_err( 'taken', __( 'Ця година вже недоступна. Виберіть іншу, будь ласка.', 'freeride-core' ), 409 );
		}
		// Нуль — свідоме «будь-хто вільний»: так форма надсилає вибір,
		// коли людина не стала обирати інструктора сама.
		if ( 0 === $uid ) {
			$uid = (int) $free[0];
		}
		if ( ! in_array( $uid, array_map( 'intval', $free ), true ) ) {
			// Його щойно зайняли, або він у цю годину взагалі не працює —
			// для людини це одне й те саме. Підставляти іншого мовчки
			// не можна: вона обирала конкретного інструктора.
			return fr_booking_err( 'taken', __( 'Цей інструктор на цю годину недоступний. Виберіть інший час або іншого інструктора.', 'freeride-core' ), 409 );
		}

		$customer = fr_ap_customer( $phone, $name, $email );
		if ( is_wp_error( $customer ) ) {
			return fr_booking_err( 'crm', __( 'Не вдалося зберегти запис. Зателефонуйте нам, будь ласка.', 'freeride-core' ), 502 );
		}

		$event = fr_ap_event( $customer, $uid, $date, $time, $service, $note, $ref );
		if ( is_wp_error( $event ) ) {
			fr_booking_store( $name, $phone, $email, $date, $time, $uid, $service, $note, 0, $customer, 'помилка CRM', $ref );
			return fr_booking_err( 'crm', __( 'Не вдалося зберегти запис. Зателефонуйте нам, будь ласка.', 'freeride-core' ), 502 );
		}
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', 'fr_booking' ) );
	}

	$eid = (int) $event['eventId'];

	// Час у CRM не збігся з тим, що побачила людина. Запис лишаємо —
	// але статус і чат мають про це сказати, бо сам собою такий запис
	// виглядає цілком звичайним.
	$shift  = (string) ( $event['fr_time_shift'] ?? '' );
	$status = '' === $shift ? 'очікує' : 'час у CRM не збігся: ' . $shift;

	fr_booking_store( $name, $phone, $email, $date, $time, $uid, $service, $note, $eid, $customer, $status, $ref );
	fr_booking_rate_done( $phone );
	fr_ap_slots_forget();

	$ok = [
		'ok'    => true,
		'event' => $eid,
		'when'  => $date . ' ' . $time,
		'who'   => fr_instructor_name(
			$uid,
			(string) ( fr_ap_instructors()[ $uid ]['name'] ?? __( 'інструктор', 'freeride-core' ) ),
			$lang
		),
	];
	set_transient( $once, $ok, 2 * MINUTE_IN_SECONDS );
	return new WP_REST_Response( $ok, 201 );
}

/** Локальний слід запису: у ньому ж потім житиме токен відгуку й карта райдера. */
function fr_booking_store( string $name, string $phone, string $email, string $date, string $time, int $uid, array $service, string $note, int $eventId, int $customerId, string $status, string $ref = '' ): int {
	$id = wp_insert_post( [
		'post_type'   => FR_BOOKING,
		'post_status' => 'publish',
		'post_title'  => $name !== '' ? $name : 'Без імені',
	], true );

	if ( is_wp_error( $id ) ) {
		return 0;
	}

	$meta = [
		'phone'                     => $phone,
		'email'                     => $email,
		'slot'                      => $date . ' ' . $time,
		'note'                      => $note,
		'service'                   => $service['name'],
		'price'                     => (string) $service['price'],
		'appointer_event_id'        => (string) $eventId,
		'appointer_customer_id'     => (string) $customerId,
		'appointer_company_user_id' => (string) $uid,
		'status'                    => $status,
		'ref'                       => $ref,
	];
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}

	// Пошту не використовуємо: SMTP на хостингу школи немає. Appointer
	// пише про новий запис лише призначеному інструкторові особисто —
	// спільного каналу, де менеджер бачить усі записи, у нього немає.
	fr_tg_once( 'new-' . $eventId );   // щоб вебхук не повторив те саме
	fr_tg_booking( [
		'name'       => $name,
		'phone'      => $phone,
		'slot'       => $date . ' ' . $time,
		'instructor' => fr_ap_instructors()[ $uid ]['name'] ?? (string) $uid,
		'service'    => $service['name'],
		'price'      => $service['price'],
		'note'       => $note,
		'event'      => $eventId,
		'source'     => fr_booking_source( $eventId, $status ),
		'ref'        => $ref,
	] );

	return (int) $id;
}

/**
 * Звідки запис — і що з ним не так. Менеджер читає цей рядок у чаті
 * першим, тож біда має бути видна саме тут, а не в журналі сервера.
 */
function fr_booking_source( int $eventId, string $status ): string {
	if ( ! $eventId ) {
		return 'форма на сайті, У CRM НЕ СТВОРЕНО';
	}
	if ( str_starts_with( $status, 'час у CRM' ) ) {
		return 'форма на сайті, ' . mb_strtoupper( $status ) . ' — ПЕРЕВІРТЕ КАЛЕНДАР';
	}
	return 'форма на сайті';
}

/** Вміст запису на сторінці редагування. */
add_action( 'add_meta_boxes', static function (): void {
	add_meta_box( 'fr_booking_box', 'Запис', static function ( WP_Post $p ): void {
		$rows = [
			'Телефон'    => get_post_meta( $p->ID, 'phone', true ),
			'Пошта'      => get_post_meta( $p->ID, 'email', true ),
			'Коли'       => get_post_meta( $p->ID, 'slot', true ),
			'Послуга'    => get_post_meta( $p->ID, 'service', true ),
			'Ціна'       => get_post_meta( $p->ID, 'price', true ),
			'Коментар'   => get_post_meta( $p->ID, 'note', true ),
			'Джерело'    => get_post_meta( $p->ID, 'ref', true ),
			'Статус'     => get_post_meta( $p->ID, 'status', true ),
			'Запис CRM'  => get_post_meta( $p->ID, 'appointer_event_id', true ),
			'Клієнт CRM' => get_post_meta( $p->ID, 'appointer_customer_id', true ),
			'Відгук'     => get_post_meta( $p->ID, 'feedback_url', true ),
		];
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $k => $v ) {
			printf(
				'<tr><th style="width:140px">%s</th><td>%s</td></tr>',
				esc_html( $k ),
				nl2br( esc_html( (string) $v ) ) ?: '—'
			);
		}
		echo '</tbody></table>';
	}, FR_BOOKING, 'normal', 'high' );
} );
