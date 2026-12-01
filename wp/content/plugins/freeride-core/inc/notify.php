<?php
/**
 * Сповіщення в Telegram.
 *
 * Пошти в цьому проєкті немає навмисно: SMTP на хостингу школи не
 * налаштований, а лист однаково ніхто не читає вчасно. Менеджер живе
 * в телефоні, тож заявки й записи йдуть у груповий чат школи.
 *
 * Appointer сповіщати вміє, але не тим, що потрібно школі: його
 * повідомлення про новий запис іде особисто **призначеному
 * співробітникові**, у Telegram, і знаходить його за номером телефону.
 * Спільного каналу, куди бачить менеджер, у нього немає взагалі —
 * ні групового чату, ні push у застосунку (миттєвий сигнал один:
 * звук у відкритому кабінеті). А менеджерові треба бачити всі записи,
 * щоб передзвонити й допродати.
 *
 * Тому надсилаємо самі. Одне не заміняє другого: коли в інструкторів
 * з'являться телефони, хай Appointer пише їм особисто про їхні
 * заняття — наш бот однаково веде спільну стрічку школи.
 *
 * Дві точки входу, щоб у чат потрапив будь-який запис, хоч би хто його
 * створив: наша форма сповіщає одразу, а вебхук `event.created` ловить
 * записи з кабінету. Збіг знімається позначкою за номером запису в CRM,
 * бо на наш власний запис Appointer теж надішле подію.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_TG_API = 'https://api.telegram.org/bot';

/* ------------------------------------------------------------------ *
 *  Доступи
 * ------------------------------------------------------------------ */

/**
 * Токен і чат — лише змінні оточення, як і ключ Appointer. У базу не
 * кладемо: у базу лазить адмінка й бекапи, а оточення лишається
 * в контейнері.
 */
function fr_tg_token(): string {
	return trim( (string) getenv( 'FR_TG_BOT_TOKEN' ) );
}

function fr_tg_chat(): string {
	return trim( (string) getenv( 'FR_TG_CHAT_ID' ) );
}

function fr_tg_ready(): bool {
	return '' !== fr_tg_token() && '' !== fr_tg_chat();
}

/* ------------------------------------------------------------------ *
 *  Надсилання
 * ------------------------------------------------------------------ */

/** Telegram у режимі HTML розуміє лише ці три сутності. */
function fr_tg_esc( string $s ): string {
	return str_replace( [ '&', '<', '>' ], [ '&amp;', '&lt;', '&gt;' ], $s );
}

/**
 * Надсилає повідомлення. Помилку не приховуємо: кладемо в опцію, яку
 * видно на «Інструментах → Стан FreeRide», інакше канал тихо вмирає
 * і ніхто не дізнається, що заявки нікуди не йдуть.
 */
function fr_tg_send( string $html ): bool {
	/**
	 * Сухий прогін. Потрібен, щоб дивитися на вигляд повідомлення без
	 * бота й без чату: `wp fr tg-preview`, або `add_filter( 'fr_tg_dry',
	 * '__return_true' )` у тесті.
	 */
	if ( apply_filters( 'fr_tg_dry', false ) ) {
		update_option( 'fr_tg_last_dry', $html, false );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::line( $html );
			WP_CLI::line( str_repeat( '─', 40 ) );
		}
		return true;
	}

	if ( ! fr_tg_ready() ) {
		update_option( 'fr_tg_last_error', 'не налаштовано: немає FR_TG_BOT_TOKEN або FR_TG_CHAT_ID', false );
		return false;
	}

	$res = wp_remote_post( FR_TG_API . fr_tg_token() . '/sendMessage', [
		'timeout' => 8,
		'headers' => [ 'Content-Type' => 'application/json; charset=utf-8' ],
		'body'    => wp_json_encode( [
			'chat_id'    => fr_tg_chat(),
			'text'       => $html,
			'parse_mode' => 'HTML',
			// Посилання на адмінку не треба розгортати в прев'ю.
			'link_preview_options' => [ 'is_disabled' => true ],
		] ),
	] );

	if ( is_wp_error( $res ) ) {
		update_option( 'fr_tg_last_error', $res->get_error_message(), false );
		return false;
	}

	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );

	if ( 200 !== $code || empty( $body['ok'] ) ) {
		update_option( 'fr_tg_last_error', sprintf(
			'%d %s',
			$code,
			(string) ( $body['description'] ?? 'без опису' )
		), false );
		return false;
	}

	update_option( 'fr_tg_last_error', '', false );
	update_option( 'fr_tg_last_ok', current_time( 'mysql' ), false );
	return true;
}

/**
 * Одна подія — одне повідомлення. Вебхук повторюється до 45 годин,
 * а наша форма вже могла сповістити про цей самий запис.
 */
function fr_tg_once( string $key ): bool {
	$k = 'fr_tg_' . md5( $key );
	if ( get_transient( $k ) ) {
		return false;
	}
	set_transient( $k, 1, 3 * DAY_IN_SECONDS );
	return true;
}

/* ------------------------------------------------------------------ *
 *  Людський час
 * ------------------------------------------------------------------ */

/**
 * «субота, 6 грудня, 14:00». Назви місяців і днів прописані тут, а не
 * взяті з `date_i18n`: у крон-запуску й у wp-cli переклад може бути
 * не завантажений, і менеджер отримає «Saturday, 6 December».
 */
function fr_tg_when( string $slot ): string {
	$months = [ 1 => 'січня', 'лютого', 'березня', 'квітня', 'травня', 'червня',
		'липня', 'серпня', 'вересня', 'жовтня', 'листопада', 'грудня' ];
	$days = [ 1 => 'понеділок', 'вівторок', 'середа', 'четвер', 'пʼятниця', 'субота', 'неділя' ];

	try {
		$d = new DateTimeImmutable( $slot, fr_ap_tz() );
	} catch ( Exception $e ) {
		return $slot;
	}

	return sprintf(
		'%s, %d %s, %s',
		$days[ (int) $d->format( 'N' ) ],
		(int) $d->format( 'j' ),
		$months[ (int) $d->format( 'n' ) ],
		$d->format( 'H:i' )
	);
}

/** Скільки лишилося до заняття — менеджерові важливіше за саму дату. */
function fr_tg_in( string $slot ): string {
	try {
		$d = new DateTimeImmutable( $slot, fr_ap_tz() );
	} catch ( Exception $e ) {
		return '';
	}
	$h = (int) floor( ( $d->getTimestamp() - time() ) / 3600 );
	if ( $h < 0 ) {
		return 'вже минуло';
	}
	if ( $h < 24 ) {
		return $h < 2 ? 'менш як за дві години' : 'за ' . $h . ' год';
	}
	$days = (int) round( $h / 24 );
	return 'за ' . $days . ' ' . ( 1 === $days ? 'день' : ( $days < 5 ? 'дні' : 'днів' ) );
}

/* ------------------------------------------------------------------ *
 *  Записи
 * ------------------------------------------------------------------ */

/**
 * Повідомлення про запис. `$d` — те, що знає про нього той, хто кличе:
 * name, phone, slot, instructor, service, price, note, event, source, first.
 */
function fr_tg_booking( array $d ): bool {
	$e = static fn( $v ): string => fr_tg_esc( (string) $v );

	$head = ! empty( $d['first'] )
		? '🏍 <b>Новий запис</b> — перше заняття'
		: '🏍 <b>Новий запис</b>';

	$lines = [ $head, '' ];

	$when = (string) ( $d['slot'] ?? '' );
	if ( '' !== $when ) {
		$in = fr_tg_in( $when );
		$lines[] = '📅 ' . $e( fr_tg_when( $when ) ) . ( $in ? ' <i>(' . $e( $in ) . ')</i>' : '' );
	}

	$who = trim( (string) ( $d['name'] ?? '' ) );
	$lines[] = '👤 ' . ( '' !== $who ? '<b>' . $e( $who ) . '</b>' : '<i>без імені</i>' );

	$phone = trim( (string) ( $d['phone'] ?? '' ) );
	if ( '' !== $phone ) {
		$lines[] = '📞 <code>' . $e( $phone ) . '</code>';
	}

	if ( ! empty( $d['instructor'] ) ) {
		$lines[] = '🧑‍🏫 ' . $e( $d['instructor'] );
	}
	if ( ! empty( $d['service'] ) ) {
		$price = ! empty( $d['price'] ) ? ', ' . (int) $d['price'] . ' грн' : '';
		$lines[] = '🎯 ' . $e( $d['service'] ) . $e( $price );
	}
	if ( ! empty( $d['note'] ) ) {
		$lines[] = '💬 ' . $e( $d['note'] );
	}

	$tail = array_filter( [
		(string) ( $d['source'] ?? '' ),
		! empty( $d['event'] ) ? 'CRM #' . (int) $d['event'] : '',
	] );
	if ( $tail ) {
		$lines[] = '';
		$lines[] = '<i>' . $e( implode( ' · ', $tail ) ) . '</i>';
	}

	return fr_tg_send( implode( "\n", $lines ) );
}

/**
 * Запис зник або переїхав. Менеджерові це потрібно не менше за новий:
 * звільнилася година, яку можна комусь віддати.
 */
function fr_tg_changed( string $what, array $d ): bool {
	$e = static fn( $v ): string => fr_tg_esc( (string) $v );

	$lines = [
		'❌ <b>' . $e( $what ) . '</b>',
		'',
		'📅 ' . $e( fr_tg_when( (string) ( $d['slot'] ?? '' ) ) ),
		'👤 ' . $e( (string) ( $d['name'] ?? 'без імені' ) ),
	];
	if ( ! empty( $d['phone'] ) ) {
		$lines[] = '📞 <code>' . $e( $d['phone'] ) . '</code>';
	}
	if ( ! empty( $d['instructor'] ) ) {
		$lines[] = '🧑‍🏫 ' . $e( $d['instructor'] );
	}
	if ( ! empty( $d['reason'] ) ) {
		$lines[] = '💬 ' . $e( $d['reason'] );
	}
	if ( ! empty( $d['event'] ) ) {
		$lines[] = '';
		$lines[] = '<i>CRM #' . (int) $d['event'] . '</i>';
	}

	return fr_tg_send( implode( "\n", $lines ) );
}

/**
 * Заявка з форми звʼязку. Це не запис у календарі: людина лишила
 * телефон і чекає дзвінка, тож у чат ідуть і сторінка, з якої написали,
 * і посилання на заявку в адмінці.
 */
function fr_tg_lead( array $d ): bool {
	$e = static fn( $v ): string => fr_tg_esc( (string) $v );

	$lines = [ '✉️ <b>Заявка з сайту</b>', '' ];

	$who = trim( (string) ( $d['name'] ?? '' ) );
	$lines[] = '👤 ' . ( '' !== $who ? '<b>' . $e( $who ) . '</b>' : '<i>без імені</i>' );

	if ( ! empty( $d['phone'] ) ) {
		$lines[] = '📞 <code>' . $e( $d['phone'] ) . '</code>';
	}
	if ( ! empty( $d['topic'] ) ) {
		$lines[] = '🎯 ' . $e( $d['topic'] );
	}
	if ( ! empty( $d['message'] ) ) {
		$lines[] = '💬 ' . $e( $d['message'] );
	}
	if ( ! empty( $d['source'] ) ) {
		$lines[] = '';
		$lines[] = '<i>' . $e( $d['source'] ) . '</i>';
	}
	if ( ! empty( $d['admin'] ) ) {
		// Саме fr_tg_esc, а не esc_url: той віддає `&#038;`, а Telegram
		// знає лише &amp;, &lt; і &gt; — посилання з числовою сутністю
		// у нього ламається.
		$lines[] = '<a href="' . fr_tg_esc( esc_url_raw( (string) $d['admin'] ) ) . '">відкрити в адмінці</a>';
	}

	return fr_tg_send( implode( "\n", $lines ) );
}

/* ------------------------------------------------------------------ *
 *  Події з CRM
 * ------------------------------------------------------------------ */

/**
 * Усе, що сталося в календарі, приходить сюди з вебхука. Звірка
 * (`fr_ap_reconcile`) цю дію не кличе навмисно: вона переграє зміни
 * за чверть години й засипала б чат повторами.
 */
add_action( 'fr_ap_event', static function ( string $type, array $e ): void {
	$id = (int) ( $e['eventId'] ?? 0 );
	if ( ! $id || ! fr_tg_ready() ) {
		return;
	}

	$c   = (array) ( $e['customers'][0] ?? [] );
	$u   = (array) ( $e['companyUsers'][0] ?? [] );
	$srv = (array) ( $e['services'][0] ?? [] );

	$d = [
		'name'       => trim( (string) ( $c['firstName'] ?? '' ) . ' ' . (string) ( $c['lastName'] ?? '' ) ),
		'phone'      => (string) ( $c['phone'] ?? '' ),
		'slot'       => (string) ( $e['startTimestamp'] ?? '' ),
		'instructor' => (string) ( $u['name'] ?? '' ),
		'service'    => (string) ( $srv['name'] ?? ( $e['title'] ?? '' ) ),
		'price'      => (float) ( $srv['sum'] ?? ( $e['totalPrice'] ?? 0 ) ),
		'note'       => (string) ( $e['comment'] ?? '' ),
		'event'      => $id,
		'first'      => ! empty( $e['isFirstForCustomer'] ),
	];

	$gone = ! empty( $e['isDeleted'] ) || 'event.deleted' === $type
		|| 'cancelled' === (string) ( $e['status'] ?? '' );

	if ( $gone ) {
		if ( fr_tg_once( 'gone-' . $id ) ) {
			$d['reason'] = (string) ( $e['cancellationComment'] ?? $e['comment'] ?? '' );
			fr_tg_changed( 'Запис скасовано', $d );
		}
		return;
	}

	if ( 'event.created' !== $type ) {
		return;   // Переноси й зміни статусу в чат не шлемо: буде шум.
	}

	// Наша форма вже сповістила про цей запис — вебхук про нього ж
	// прийде через кілька хвилин.
	if ( ! fr_tg_once( 'new-' . $id ) ) {
		return;
	}

	$d['source'] = 'widget' === (string) ( $e['origin'] ?? '' ) ? 'онлайн-запис' : 'кабінет';
	fr_tg_booking( $d );
}, 10, 2 );

/* ------------------------------------------------------------------ *
 *  Пошук чату
 * ------------------------------------------------------------------ */

/**
 * `wp fr tg-chat` — показує, у які чати бота вже додали. Інакше
 * ідентифікатор групи взяти ніде: у самому Telegram його не видно.
 *
 * Працює лише доти, доки не виставлено вебхук бота, і бачить лише
 * свіжі оновлення, тому в групі треба щось написати перед запуском.
 */
function fr_tg_chats(): array {
	if ( '' === fr_tg_token() ) {
		return [];
	}
	$res = wp_remote_get( FR_TG_API . fr_tg_token() . '/getUpdates?limit=100', [ 'timeout' => 15 ] );
	if ( is_wp_error( $res ) ) {
		return [];
	}
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );

	$out = [];
	foreach ( (array) ( $body['result'] ?? [] ) as $u ) {
		foreach ( [ 'message', 'edited_message', 'channel_post', 'my_chat_member' ] as $k ) {
			$chat = $u[ $k ]['chat'] ?? null;
			if ( is_array( $chat ) && ! empty( $chat['id'] ) ) {
				$out[ (string) $chat['id'] ] = trim(
					(string) ( $chat['title'] ?? $chat['username'] ?? $chat['first_name'] ?? '' )
					. ' [' . (string) ( $chat['type'] ?? '?' ) . ']'
				);
			}
		}
	}
	return $out;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'fr tg-chat', static function (): void {
		if ( '' === fr_tg_token() ) {
			WP_CLI::error( 'FR_TG_BOT_TOKEN не заданий у оточенні контейнера.' );
		}
		$chats = fr_tg_chats();
		if ( ! $chats ) {
			WP_CLI::warning( 'Оновлень немає. Додайте бота в групу і напишіть там будь-що, потім повторіть.' );
			return;
		}
		foreach ( $chats as $id => $title ) {
			WP_CLI::line( $id . '  ' . $title );
		}
	} );

	WP_CLI::add_command( 'fr tg-test', static function (): void {
		$ok = fr_tg_send( '🏍 <b>Перевірка звʼязку</b>' . "\n" . '<i>Сайт FreeRide на ' . fr_tg_esc( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</i>' );
		$ok ? WP_CLI::success( 'Надіслано.' )
			: WP_CLI::error( 'Не вийшло: ' . (string) get_option( 'fr_tg_last_error' ) );
	} );

	WP_CLI::add_command( 'fr tg-preview', static function (): void {
		add_filter( 'fr_tg_dry', '__return_true' );

		$slot = ( new DateTimeImmutable( 'tomorrow 14:00', fr_ap_tz() ) )->format( 'Y-m-d H:i' );

		fr_tg_booking( [
			'name' => 'Сергій Коваленко', 'phone' => '+380671234567',
			'slot' => $slot, 'instructor' => 'Андрій', 'service' => 'Пробний урок',
			'price' => 1500, 'note' => 'Є досвід на скутері, права категорії B',
			'event' => 12345, 'source' => 'форма на сайті', 'first' => true,
		] );

		fr_tg_changed( 'Запис скасовано', [
			'name' => 'Сергій Коваленко', 'phone' => '+380671234567',
			'slot' => $slot, 'instructor' => 'Андрій',
			'reason' => 'Переносить на наступний тиждень', 'event' => 12345,
		] );

		fr_tg_lead( [
			'name' => 'Марина', 'phone' => '+380501112233',
			'topic' => 'Повний курс', 'message' => 'Коли найближчий набір?',
			'source' => home_url( '/motocourses/polnyj-kurs/' ),
			'admin' => admin_url( 'post.php?post=1&action=edit' ),
		] );
	} );
}
