<?php
/**
 * Appointer: серверний клієнт.
 *
 * Єдине місце, де сайт торкається CRM. Ключ дає повний доступ до бази
 * клієнтів компанії, тож він живе лише в оточенні контейнера і ніколи
 * не потрапляє ні у віддану сторінку, ні в базу WordPress, ні в репозиторій.
 * Усе, що треба браузеру, він дістає через наші власні ендпоінти —
 * вони віддають тільки вільні години, без жодних персональних даних.
 *
 * Вільні слоти рахуємо самі з графіка й записів. У віджета Appointer є
 * недокументований ендпоінт із готовими `freeTimeList`, але він
 * недокументований: зміниться без попередження — і сайт перестане
 * продавати. Розрахунок за документованим API — тридцять рядків нижче.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_AP_BASE = 'https://client.appointer.ua/api/public/v1';

/** Часовий пояс компанії. Не беремо з налаштувань WordPress: там його можуть змінити. */
function fr_ap_tz(): DateTimeZone {
	static $tz = null;
	return $tz ??= new DateTimeZone( 'Europe/Kyiv' );
}

function fr_ap_now(): DateTimeImmutable {
	return new DateTimeImmutable( 'now', fr_ap_tz() );
}

/**
 * Ключ приходить змінною оточення (docker-compose → .env).
 * Константа в wp-config.php лишається другим шляхом — для хостингу без Docker.
 */
function fr_ap_key(): string {
	$k = (string) getenv( 'FR_APPOINTER_KEY' );
	if ( '' === $k && defined( 'FR_APPOINTER_KEY' ) ) {
		$k = (string) constant( 'FR_APPOINTER_KEY' );
	}
	return trim( $k );
}

function fr_ap_ready(): bool {
	return '' !== fr_ap_key();
}

/** У лог іде причина, але не ключ і не телефони. */
function fr_ap_log( string $msg ): void {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( '[appointer] ' . $msg );
	}
}

/**
 * Запит до API.
 *
 * GET повторюємо раз при обриві звʼязку — мережа між Hetzner і Appointer
 * іноді відвалюється на секунду. POST не повторюємо ніколи: другий
 * такий самий запит створить другий запис.
 */
function fr_ap( string $method, string $path, ?array $body = null, array $query = [] ): array|WP_Error {
	if ( ! fr_ap_ready() ) {
		return new WP_Error( 'fr_ap_no_key', 'Ключ Appointer не налаштований.' );
	}

	$url = FR_AP_BASE . $path . ( $query ? '?' . http_build_query( $query ) : '' );
	$args = [
		'method'  => $method,
		'timeout' => 12,
		'headers' => [
			'Authorization' => 'Bearer ' . fr_ap_key(),
			'Accept'        => 'application/json',
		],
	];
	if ( null !== $body ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( $body, JSON_UNESCAPED_UNICODE );
	}

	$res = wp_remote_request( $url, $args );
	if ( is_wp_error( $res ) && 'GET' === $method ) {
		$res = wp_remote_request( $url, $args );
	}
	if ( is_wp_error( $res ) ) {
		fr_ap_log( $method . ' ' . $path . ' — ' . $res->get_error_message() );
		return new WP_Error( 'fr_ap_network', 'CRM не відповідає.' );
	}

	$code = (int) wp_remote_retrieve_response_code( $res );
	$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );

	if ( $code < 200 || $code > 299 ) {
		$why = is_array( $data ) ? (string) ( $data['message'] ?? '' ) : '';
		fr_ap_log( $method . ' ' . $path . ' → ' . $code . ' ' . $why );
		return new WP_Error( 'fr_ap_http_' . $code, $why ?: 'CRM відмовила.', [ 'status' => $code ] );
	}

	return is_array( $data ) ? $data : [];
}

/**
 * Позначка часу для API — завжди в UTC.
 *
 * Appointer зсув часової зони не читає: бере самі цифри, і
 * `2026-12-20T14:00:00+02:00` лягає в базу як 14:00 UTC, тобто 16:00
 * за Києвом. Так поїхав перший справжній запис із сайту: людині
 * сказали 14:00, у календарі стало 16:00 (2026-12-18). До того ж
 * ключ належав іншому обліковому запису CRM, і тоді зсув ураховувався,
 * — тобто поведінка залежить від налаштувань на їхньому боці й може
 * змінитися без попередження.
 *
 * Тому віддаємо цифри, уже переведені в UTC: вони правильні і якщо
 * зсув ігнорують, і якщо читають. А створений запис однаково
 * перечитуємо — див. fr_ap_event().
 */
function fr_ap_stamp( DateTimeInterface $t ): string {
	return ( new DateTimeImmutable( '@' . $t->getTimestamp() ) )->format( 'Y-m-d\TH:i:sP' );
}

/** Межі доби в поясі компанії, у форматі, який розуміє API. */
function fr_ap_day_bounds( string $date ): array {
	$d = new DateTimeImmutable( $date . ' 00:00:00', fr_ap_tz() );
	return [ fr_ap_stamp( $d ), fr_ap_stamp( $d->modify( '+1 day -1 second' ) ) ];
}

/** Активні послуги: потрібні як білий список цін і тривалостей. */
function fr_ap_services(): array {
	$cached = get_transient( 'fr_ap_services' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$list = fr_ap( 'GET', '/services' );
	if ( is_wp_error( $list ) ) {
		return [];
	}

	$out = [];
	foreach ( $list as $s ) {
		if ( empty( $s['isActive'] ) ) {
			continue;
		}
		$id         = (int) ( $s['productId'] ?? 0 );
		$out[ $id ] = [
			'id'       => $id,
			'name'     => (string) ( $s['nameML']['nameUk'] ?? $s['nameML']['nameEn'] ?? 'Заняття' ),
			'price'    => (float) ( $s['price'] ?? 0 ),
			'duration' => max( 15, (int) ( $s['duration'] ?? 60 ) ),
			// Код — єдиний надійний звʼязок із тим, що на сайті. Курс
			// тримає номер послуги у власному мета-полі, а окремі
			// заняття живуть у репітері цін і такого поля не мають:
			// їх шукають саме за кодом.
			'code'     => trim( (string) ( $s['code'] ?? '' ) ),
		];
	}

	set_transient( 'fr_ap_services', $out, HOUR_IN_SECONDS );
	return $out;
}

/** Інструктори. Власницький акаунт у списку є, але графіка в нього немає, тож у слоти він не потрапить. */
function fr_ap_instructors( bool $fresh = false ): array {
	$cached = get_transient( 'fr_ap_users' );
	if ( ! $fresh && is_array( $cached ) ) {
		return $cached;
	}

	$list = fr_ap( 'GET', '/company-users' );
	if ( is_wp_error( $list ) ) {
		return [];
	}

	$out = [];
	foreach ( $list as $u ) {
		if ( 'active' !== ( $u['status'] ?? '' ) ) {
			continue;
		}
		$id         = (int) ( $u['companyUserId'] ?? 0 );
		$out[ $id ] = [
			'id'   => $id,
			'name' => (string) ( $u['widgetName'] ?: $u['firstName'] ?: 'Інструктор' ),
			'role' => (string) ( $u['position'] ?? '' ),
		];
	}

	set_transient( 'fr_ap_users', $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * Хто справді приймає записи з сайту.
 *
 * У CRM лишаються всі, кого там завели, — зокрема тестові інструктори,
 * яких просили не видаляти. Але сайт має пропонувати лише тих, у кого
 * є опублікована сторінка: це видима, керована з адмінки відповідь на
 * питання «хто у нас працює», і вона сама тримається в парі зі
 * сторінкою «Команда».
 *
 * Якщо жодної пари не знайшлося — віддаємо всіх із CRM. Порожній
 * список означав би «записатися нема до кого», а тиха відмова в записі
 * гірша за зайвого інструктора у списку.
 */
function fr_ap_bookable( bool $fresh = false ): array {
	$all = fr_ap_instructors( $fresh );

	$allowed = [];
	foreach ( get_posts( [
		'post_type'   => FR_MATE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
	] ) as $mid ) {
		$apid = (int) get_field( 'appointer_id', $mid );
		if ( $apid && isset( $all[ $apid ] ) ) {
			$allowed[ $apid ] = $all[ $apid ];
		}
	}

	return apply_filters( 'fr_ap_bookable', $allowed ?: $all, $all );
}

/**
 * Вільні години.
 *
 * Беремо робочі інтервали з графіка, ріжемо їх кроком у тривалість заняття
 * і викидаємо те, що перетинається з наявними записами. Заняття йдуть
 * годину без перерв, тож крок дорівнює тривалості.
 *
 * $fresh обходить кеш: перед самим створенням запису ми перевіряємо слот
 * ще раз і вже не маємо права дивитися в кеш шістдесятисекундної давнини.
 */
function fr_ap_slots_key( string $from, string $to, int $duration ): string {
	// Покоління в ключі замінює обхід таблиці транзієнтів: створили запис —
	// підкрутили лічильник, і всі попередні відповіді стали недійсні.
	$gen = (int) get_option( 'fr_ap_slots_gen', 0 );
	return 'fr_ap_slots_' . md5( $gen . '|' . $from . '|' . $to . '|' . $duration );
}

function fr_ap_slots_forget(): void {
	update_option( 'fr_ap_slots_gen', (int) get_option( 'fr_ap_slots_gen', 0 ) + 1, false );
}

function fr_ap_slots( string $from, string $to, int $duration = 60, bool $fresh = false ): array {
	$key = fr_ap_slots_key( $from, $to, $duration );
	if ( ! $fresh ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}

	[ $start ] = fr_ap_day_bounds( $from );
	[ , $end ] = fr_ap_day_bounds( $to );

	// Графік беремо з запасом в добу з обох боків: інтервал може початися
	// звечора попереднього дня, а API фільтрує за початком інтервалу.
	$sched = fr_ap( 'GET', '/company-user-schedules', null, [
		'from' => ( new DateTimeImmutable( $start ) )->modify( '-1 day' )->format( 'c' ),
		'to'   => ( new DateTimeImmutable( $end ) )->modify( '+1 day' )->format( 'c' ),
	] );
	$events = fr_ap( 'GET', '/events', null, [ 'from' => $start, 'to' => $end ] );

	if ( is_wp_error( $sched ) || is_wp_error( $events ) ) {
		return [];
	}

	// Зайняте: усе, крім скасованого й видаленого. Чернетку віджета
	// (isDraft) теж вважаємо зайнятою — вона тримає слот до expiresAt.
	$busy = [];
	foreach ( $events as $e ) {
		if ( ! empty( $e['isDeleted'] ) || 'cancelled' === ( $e['status'] ?? '' ) ) {
			continue;
		}
		foreach ( (array) ( $e['companyUserId'] ?? [] ) as $uid ) {
			$busy[ (int) $uid ][] = [
				strtotime( (string) $e['startTimestamp'] ),
				strtotime( (string) $e['endTimestamp'] ),
			];
		}
	}

	$lead  = (int) apply_filters( 'fr_booking_lead_hours', 3 );
	$edge  = fr_ap_now()->modify( '+' . $lead . ' hours' )->getTimestamp();
	$step  = $duration * 60;
	$slots = [];

	foreach ( $sched as $iv ) {
		$uid = (int) ( $iv['companyUserId'] ?? 0 );
		$s   = strtotime( (string) ( $iv['startTimestamp'] ?? '' ) );
		$e   = strtotime( (string) ( $iv['endTimestamp'] ?? '' ) );
		if ( ! $uid || ! $s || ! $e ) {
			continue;
		}

		for ( $t = $s; $t + $step <= $e; $t += $step ) {
			if ( $t < $edge ) {
				continue;
			}
			$day = ( new DateTimeImmutable( '@' . $t ) )->setTimezone( fr_ap_tz() );
			if ( $day->format( 'Y-m-d' ) < $from || $day->format( 'Y-m-d' ) > $to ) {
				continue;
			}
			foreach ( $busy[ $uid ] ?? [] as [ $bs, $be ] ) {
				if ( $t < $be && $t + $step > $bs ) {
					continue 2;
				}
			}
			$slots[ $day->format( 'Y-m-d' ) ][ $day->format( 'H:i' ) ][] = $uid;
		}
	}

	ksort( $slots );
	foreach ( $slots as &$day ) {
		ksort( $day );
	}
	unset( $day );

	set_transient( $key, $slots, MINUTE_IN_SECONDS );
	return $slots;
}

/**
 * Телефон у вигляді, однаковому для пошуку й для запису.
 *
 * Повертає E.164 («+» і самі цифри) або порожній рядок, якщо номер
 * ні на що не схожий.
 *
 * Український номер пишуть як завгодно — 067…, 0 (67)…, 38067…, — і
 * все це той самий номер. Тому без коду країни вважаємо номер
 * українським: таких тут 99 зі ста.
 *
 * Але не всі: у школу записуються й люди з іноземними номерами
 * (замовник, 2026-12-08). Ознака — «+» або «00» попереду: тоді код
 * країни людина вже написала сама, і чіпати номер не треба.
 */
function fr_ap_phone( string $raw ): string {
	$raw  = trim( $raw );
	$digs = preg_replace( '/\D+/', '', $raw ) ?? '';
	if ( '' === $digs ) {
		return '';
	}

	// «+» або «00» — міжнародний запис того самого: 00 це той самий
	// «плюс», просто набраний із тонального телефону.
	$intl = str_starts_with( $raw, '+' ) || str_starts_with( $digs, '00' );

	if ( $intl ) {
		$digs = ltrim( str_starts_with( $digs, '00' ) ? substr( $digs, 2 ) : $digs, '0' );

		// Український номер знаємо напевне, тож перевіряємо суворо:
		// так ловиться зайва або загублена цифра в найчастішому разі.
		if ( str_starts_with( $digs, '380' ) ) {
			return 12 === strlen( $digs ) ? '+' . $digs : '';
		}

		// Решта світу: E.164 дозволяє до пʼятнадцяти цифр разом із
		// кодом країни. Знизу беремо девʼять — стільки ж вимагає форма.
		$n = strlen( $digs );
		return ( $n >= 9 && $n <= 15 ) ? '+' . $digs : '';
	}

	// Коду країни немає — вгадувати його ми не беремося: «671234567»
	// це український номер, а не номер із країни з кодом 67. Тому без
	// «плюса» приймаємо тільки українські шаблони, а решті форма
	// скаже дописати код країни.
	$digs = ltrim( $digs, '0' );                       // 0ХХ… → ХХ…
	if ( 9 === strlen( $digs ) ) {
		$digs = '380' . $digs;
	}
	return 12 === strlen( $digs ) && str_starts_with( $digs, '380' ) ? '+' . $digs : '';
}

/**
 * Клієнт за телефоном, інакше новий.
 *
 * Телефон у компанії унікальний: повторне створення падає з
 * `400 Phone must be unique`. Тому спершу шукаємо.
 */
function fr_ap_customer( string $phone, string $name, string $email = '' ): int|WP_Error {
	$found = fr_ap( 'GET', '/customers', null, [ 'fullSearch' => $phone, 'limit' => 20 ] );
	if ( ! is_wp_error( $found ) ) {
		$tail = substr( preg_replace( '/\D+/', '', $phone ) ?? '', -9 );
		foreach ( $found as $c ) {
			if ( $tail && str_ends_with( preg_replace( '/\D+/', '', (string) ( $c['phone'] ?? '' ) ) ?? '', $tail ) ) {
				return (int) $c['customerId'];
			}
		}
	}

	$made = fr_ap( 'POST', '/customers', array_filter( [
		'firstName' => $name !== '' ? $name : 'Гість сайту',
		'phone'     => $phone,
		'email'     => $email ?: null,
	] ) );
	if ( is_wp_error( $made ) ) {
		return $made;
	}

	$id = (int) ( $made['customerId'] ?? 0 );
	return $id ?: new WP_Error( 'fr_ap_customer', 'CRM не повернула клієнта.' );
}

/**
 * Коментар до запису в CRM.
 *
 * Єдине місце, де джерело переходу видно в Appointer: власних полів
 * під нього CRM не має, а чат і адмінка — це вже інші вікна. Менеджер
 * відкриває картку запису й одразу бачить, звідки людина прийшла.
 *
 * Джерело стоїть перед текстом людини навмисно: коментар буває на
 * кілька рядків, і мітка, дописана після нього, в картці просто не
 * видно без розгортання.
 */
function fr_ap_comment( string $note = '', string $ref = '' ): string {
	$parts = [ 'Запис із сайту.' ];

	$ref = trim( $ref );
	if ( '' !== $ref ) {
		$parts[] = 'Джерело: ' . $ref . '.';
	}

	$note = trim( $note );
	if ( '' !== $note ) {
		$parts[] = $note;
	}

	return implode( ' ', $parts );
}

/**
 * Створення запису.
 *
 * `customColor` передаємо завжди: без нього API падає з внутрішньою
 * помилкою assertCustomColor() — це баг на їхньому боці.
 */
function fr_ap_event( int $customer, int $instructor, string $date, string $time, array $service, string $note = '', string $ref = '' ): array|WP_Error {
	$start = new DateTimeImmutable( $date . ' ' . $time, fr_ap_tz() );
	$end   = $start->modify( '+' . $service['duration'] . ' minutes' );

	$body = [
		'companyUserId'      => $instructor,
		'customerId'         => $customer,
		'startTimestamp'     => fr_ap_stamp( $start ),
		'endTimestamp'       => fr_ap_stamp( $end ),
		'productInEvent'     => [ [ 'productSelect' => $service['id'], 'quantity' => 1 ] ],
		'status'             => 'waiting',
		'customColor'        => 'default',
		'comment'            => fr_ap_comment( $note, $ref ),
		'isFeedbackEnabled'  => 1,
		// Повідомлення клієнту лишаємо за Appointer: поки не під'єднано
		// Telegram-бота, це все одно нічого не надсилає, а SMS платні.
		'sendSmsAfterSubmit' => (int) apply_filters( 'fr_booking_notify_customer', 0 ),
	];

	$made = fr_ap( 'POST', '/events', $body );
	if ( is_wp_error( $made ) ) {
		return $made;
	}

	$id = (int) ( $made['eventId'] ?? 0 );
	if ( ! $id ) {
		return new WP_Error( 'fr_ap_event', 'CRM не повернула запис.' );
	}

	return fr_ap_event_at( $id, $made, $body, $start, $end );
}

/** Чи стоїть запис на ту саму мить, яку сайт назвав людині. */
function fr_ap_event_ok( array $ev, DateTimeImmutable $want ): bool {
	$got = strtotime( (string) ( $ev['startTimestamp'] ?? '' ) );
	return $got && $got === $want->getTimestamp();
}

/**
 * Запис мусить стояти на тій годині, яку людина побачила на сайті:
 * вона приїде саме тоді, і сперечатися з нею нема чим.
 *
 * Тож не віримо CRM на слово. Якщо час поїхав — посуваємо рівно на
 * стільки ж назад і перевіряємо ще раз. Друга спроба остання:
 * мовчазний цикл гірший за гучну заявку, яку менеджер перевірить
 * руками. Сам запис при цьому лишаємо — людина записалася, і втратити
 * її через наші незгоди з CRM було б найгірше з усього.
 */
function fr_ap_event_at( int $id, array $made, array $body, DateTimeImmutable $want, DateTimeImmutable $end ): array {
	if ( fr_ap_event_ok( $made, $want ) ) {
		return $made;
	}

	$got = strtotime( (string) ( $made['startTimestamp'] ?? '' ) );
	if ( $got ) {
		$back = $want->getTimestamp() - $got;
		$body['startTimestamp'] = fr_ap_stamp( $want->modify( $back . ' seconds' ) );
		$body['endTimestamp']   = fr_ap_stamp( $end->modify( $back . ' seconds' ) );
		fr_ap( 'PUT', '/events/' . $id, $body );

		$now = fr_ap( 'GET', '/events/' . $id );
		if ( ! is_wp_error( $now ) && fr_ap_event_ok( $now, $want ) ) {
			fr_ap_log( 'подію ' . $id . ' довелося посунути на ' . $back . ' с' );
			return $now;
		}
		$made = is_wp_error( $now ) ? $made : $now;
	}

	// Те, що CRM показує менеджерові, — щоб у чаті стояла не абстрактна
	// скарга, а година, яку він побачить у календарі.
	$shown = strtotime( (string) ( $made['startTimestamp'] ?? '' ) );
	$made['fr_time_shift'] = $shown
		? ( new DateTimeImmutable( '@' . $shown ) )->setTimezone( fr_ap_tz() )->format( 'd.m H:i' )
		: 'невідомо';
	fr_ap_log( 'подія ' . $id . ' стоїть на ' . $made['fr_time_shift'] . ', а мало бути ' . $want->format( 'd.m H:i' ) );

	return $made;
}

/* ------------------------------------------------------------------ *
 *  Оцінки учнів
 * ------------------------------------------------------------------ */

/**
 * Рейтинг інструкторів.
 *
 * Документованого ендпоінта для відгуків у REST API немає зовсім, тож
 * беремо те саме джерело, з якого малює зірки їхній власний віджет:
 * `/uk/api/v3/order`. Він недокументований і може змінитися без
 * попередження — тому тут це припустимо, а в розрахунку слотів ні.
 * Якщо він відпаде, зірок на сайті просто не буде: сторінка не зламається
 * і нічого не збреше. Авторизація не потрібна, це публічні дані віджета.
 */
function fr_ap_ratings(): array {
	$cached = get_transient( 'fr_ap_ratings' );
	return is_array( $cached ) ? $cached : [];
}

/**
 * Оновлення рейтингів. Ходить у мережу — тому лише за розкладом.
 *
 * Сторінка команди не має права чекати на чужий сервер: варто тому
 * підвиснути на вісім секунд, і наша сторінка висить разом із ним,
 * та ще й у того відвідувача, якому просто не пощастило з таймінгом.
 * Тож показ читає тільки кеш, а наповнює його ось це завдання.
 */
function fr_ap_refresh_ratings(): array {
	$url = add_query_arg( [
		'for'       => (string) apply_filters( 'fr_appointer_widget_slug', 'motoshkolafreeride' ),
		'companyId' => (int) apply_filters( 'fr_appointer_company_id', 5285 ),
	], 'https://client.appointer.ua/uk/api/v3/order' );

	$res  = wp_remote_get( $url, [ 'timeout' => 8 ] );
	$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );

	$out = [];
	foreach ( (array) ( $data['companyUserList'] ?? [] ) as $id => $u ) {
		$f     = (array) ( $u['feedback'] ?? [] );
		$count = (int) ( $f['count'] ?? 0 );
		if ( $count < 1 ) {
			continue;
		}
		// Їхній власний віджет малює зірки з `averageRate` — видно в його
		// коді. У відповіді це поле з'являється не завжди, тож `totalRate`
		// лишається запасним: якщо він більший за п'ятірку, це сума оцінок.
		$rate = (float) ( $f['averageRate'] ?? 0 );
		if ( $rate <= 0 ) {
			$total = (float) ( $f['totalRate'] ?? 0 );
			if ( $total <= 0 ) {
				continue;
			}
			$rate = $total > 5 ? $total / $count : $total;
		}
		$out[ (int) $id ] = [
			'count' => $count,
			'rate'  => round( min( 5, $rate ), 1 ),
		];
	}

	// Кеш короткий, але не хвилинний: оцінки міняються рідко, а ходити
	// по чужий недокументований ендпоінт на кожен показ сторінки не варто.
	// Кеш тримаємо довше за період оновлення: якщо чергове завдання
	// не спрацює, на сторінці лишаться вчорашні зірки, а не порожнеча.
	set_transient( 'fr_ap_ratings', $out, DAY_IN_SECONDS );

	// Тексти беремо лише в тих, у кого взагалі є відгуки: решті нема
	// чого віддавати, а зайвий запит коштує стільки ж, скільки потрібний.
	foreach ( array_keys( $out ) as $uid ) {
		fr_ap_refresh_feedback( (int) $uid );
	}

	return $out;
}

add_action( 'fr_ap_ratings_refresh', 'fr_ap_refresh_ratings' );

/**
 * Хто з інструкторів узагалі має робочий графік.
 *
 * Потрібне не для запису — там правда береться з вільних годин, —
 * а для сторінки інструктора: пропонувати «Записатися до Руслана»
 * тому, у кого графіка немає, означає вести людину в глухий кут.
 *
 * Читаємо лише збережений список: сторінка не має права чекати на
 * чужий сервер. Поки список не зібрано, вважаємо, що онлайн-запису
 * немає ні в кого — так найгірше, що станеться, це загальна кнопка
 * замість іменної, а не обіцянка години, якої не існує.
 */
function fr_ap_scheduled(): array {
	$v = get_option( 'fr_ap_scheduled' );
	return is_array( $v ) ? array_map( 'intval', $v ) : [];
}

function fr_ap_takes_booking( int $companyUserId ): bool {
	return $companyUserId && in_array( $companyUserId, fr_ap_scheduled(), true );
}

/** Ходить у мережу — тільки за розкладом, поряд з оцінками. */
function fr_ap_refresh_scheduled(): array {
	$from = fr_ap_now();
	$to   = $from->modify( '+' . ( function_exists( 'fr_booking_horizon' ) ? fr_booking_horizon() : 45 ) . ' days' );

	$sched = fr_ap( 'GET', '/company-user-schedules', null, [
		'from' => $from->format( 'c' ),
		'to'   => $to->format( 'c' ),
	] );
	if ( is_wp_error( $sched ) ) {
		return fr_ap_scheduled();   // лишаємо вчорашній список, а не порожній
	}

	$ids = [];
	foreach ( (array) $sched as $iv ) {
		$uid = (int) ( $iv['companyUserId'] ?? 0 );
		if ( $uid ) {
			$ids[ $uid ] = true;
		}
	}
	$ids = array_keys( $ids );
	sort( $ids );

	update_option( 'fr_ap_scheduled', $ids, false );
	return $ids;
}

add_action( 'fr_ap_ratings_refresh', 'fr_ap_refresh_scheduled' );

add_action( 'init', static function (): void {
	// Раз на чверть години, а не раз на годину: між «клієнт лишив
	// відгук» і «відгук видно на сайті» не повинно бути години
	// мовчання — ані під час тестування, ані потім.
	$next = wp_get_scheduled_event( 'fr_ap_ratings_refresh' );
	if ( $next && 'fr_quarter_hour' !== ( $next->schedule ?? '' ) ) {
		wp_clear_scheduled_hook( 'fr_ap_ratings_refresh' );   // лишилося з години
		$next = false;
	}
	if ( ! $next ) {
		wp_schedule_event( time() + 60, 'fr_quarter_hour', 'fr_ap_ratings_refresh' );
	}
} );

/**
 * Бот, який надсилає клієнтові підтвердження, нагадування й прохання
 * про відгук. Його веде Appointer, не ми — наш бот пише в чат школи.
 *
 * Telegram не дозволяє боту написати першим, тож поки людина не
 * натисне «Старт» і не поділиться номером, усі ці повідомлення
 * нікуди не підуть. За номером Appointer і зіставляє підписника
 * з карткою клієнта.
 */
function fr_reminder_bot(): string {
	$name = function_exists( 'get_field' ) ? trim( (string) get_field( 'reminder_bot', 'option' ) ) : '';
	return ltrim( (string) apply_filters( 'fr_reminder_bot', $name ?: 'FreeRideAppointer_bot' ), '@' );
}

/** Оцінка одного інструктора або null, якщо відгуків ще немає. */
function fr_ap_rating( int $companyUserId ): ?array {
	return fr_ap_ratings()[ $companyUserId ] ?? null;
}

/** Відгуки одного інструктора з кешу. Порожньо — значить ще не збирали або їх немає. */
function fr_ap_feedback( int $companyUserId ): array {
	$cached = get_transient( 'fr_ap_fb_' . $companyUserId );
	return is_array( $cached ) ? $cached : [];
}

/**
 * Тексти відгуків про інструктора.
 *
 * Той самий недокументований ендпоінт, яким користується їхній віджет.
 * Віддає лише опубліковані: поки відгук «на модерації», його тут немає,
 * тож рішення школи, що показувати людям, лишається за школою.
 *
 * Тексти пишуть клієнти — це чужий ввід, і поводимося з ним відповідно:
 * чистимо на вході, екрануємо на виході.
 */
function fr_ap_refresh_feedback( int $companyUserId ): array {
	$url = add_query_arg( [
		'for'           => (string) apply_filters( 'fr_appointer_widget_slug', 'motoshkolafreeride' ),
		'companyId'     => (int) apply_filters( 'fr_appointer_company_id', 5285 ),
		'companyUserId' => $companyUserId,
	], 'https://client.appointer.ua/uk/api/v3/feedback' );

	$res  = wp_remote_get( $url, [ 'timeout' => 8 ] );
	$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $data ) ) {
		return fr_ap_feedback( $companyUserId );   // мережа мовчить — лишаємо, що було
	}

	$out = [];
	foreach ( $data as $f ) {
		$text = sanitize_textarea_field( (string) ( $f['text'] ?? '' ) );
		$rate = (int) ( $f['rate'] ?? 0 );
		if ( $rate < 1 || $rate > 5 ) {
			continue;
		}
		$out[] = [
			'rate' => $rate,
			'text' => mb_substr( $text, 0, 1200 ),
			'date' => (string) ( $f['addingTimestamp'] ?? '' ),
		];
	}

	set_transient( 'fr_ap_fb_' . $companyUserId, $out, DAY_IN_SECONDS );
	return $out;
}
