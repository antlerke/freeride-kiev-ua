<?php
/**
 * Вебхуки Appointer.
 *
 * Потрібні нам із двох причин. Перша: `feedbackToken` — адреса сторінки
 * відгуку — у REST-схемі відсутній і приходить тільки тут, тож без
 * вебхука посилання на відгук узяти нізвідки. Друга: записи й скасування
 * роблять і в кабінеті, і з телефону інструктора, а не лише через сайт;
 * вебхук дає про них знати одразу, і наші вільні години не брешуть.
 *
 * Підпис перевіряємо обовʼязково. Без цього адреса endpoint-а —
 * відкрита форма: будь-хто, хто її вгадає, малює нам чужі записи.
 * Поки секрет не заданий, ендпоінт відповідає 503 і нічого не робить:
 * тихо приймати непідписане небезпечніше, ніж не приймати нічого.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Секрет endpoint-а з кабінету: Налаштування → API → Вебхуки. */
function fr_ap_hook_secret(): string {
	$s = (string) getenv( 'FR_APPOINTER_WEBHOOK_SECRET' );
	if ( '' === $s && defined( 'FR_APPOINTER_WEBHOOK_SECRET' ) ) {
		$s = (string) constant( 'FR_APPOINTER_WEBHOOK_SECRET' );
	}
	return trim( $s );
}

add_action( 'rest_api_init', static function (): void {
	register_rest_route( 'freeride/v1', '/appointer/webhook', [
		'methods'             => 'POST',
		// Своя перевірка підпису замінює права WordPress: запит приходить
		// від сервера Appointer, у нього немає й не може бути кук.
		'permission_callback' => '__return_true',
		'callback'            => 'fr_ap_webhook',
	] );
} );

function fr_ap_webhook( WP_REST_Request $req ): WP_REST_Response {
	$secret = fr_ap_hook_secret();
	if ( '' === $secret ) {
		return new WP_REST_Response( [ 'ok' => false, 'reason' => 'not configured' ], 503 );
	}

	// Підпис рахується від СИРОГО тіла. Будь-який json_decode/encode
	// по дорозі змінить байти, і підпис не зійдеться.
	$raw = (string) $req->get_body();
	parse_str( strtr( (string) $req->get_header( 'x-appointer-signature' ), ',', '&' ), $sig );

	$t = (int) ( $sig['t'] ?? 0 );
	if ( ! $t || abs( time() - $t ) > 300 ) {
		return new WP_REST_Response( [ 'ok' => false, 'reason' => 'stale' ], 400 );
	}
	if ( ! hash_equals( hash_hmac( 'sha256', $t . '.' . $raw, $secret ), (string) ( $sig['v1'] ?? '' ) ) ) {
		return new WP_REST_Response( [ 'ok' => false, 'reason' => 'signature' ], 400 );
	}

	// Повтори доставки мають той самий UUID. Двічі обробляти не треба,
	// але відповідати треба 200 — інакше Appointer повторюватиме 45 годин.
	$delivery = sanitize_text_field( (string) $req->get_header( 'x-appointer-delivery' ) );
	if ( $delivery && 'test' !== $delivery ) {
		$seen = 'fr_ap_hook_' . md5( $delivery );
		if ( get_transient( $seen ) ) {
			return new WP_REST_Response( [ 'ok' => true, 'dup' => true ], 200 );
		}
		set_transient( $seen, 1, DAY_IN_SECONDS );
	}

	$body = json_decode( $raw, true );
	$type = (string) ( $body['eventType'] ?? '' );

	if ( 'webhook.test' === $type ) {
		update_option( 'fr_ap_hook_last_test', current_time( 'mysql' ), false );
		return new WP_REST_Response( [ 'ok' => true ], 200 );
	}
	if ( ! str_starts_with( $type, 'event.' ) || ! is_array( $body['data'] ?? null ) ) {
		return new WP_REST_Response( [ 'ok' => true, 'skip' => true ], 200 );
	}

	fr_ap_webhook_apply( $type, $body['data'], (string) ( $body['occurredAt'] ?? '' ) );

	// Хто ще хоче знати про зміну в календарі — слухає цю дію. Звірка
	// її не кличе: вона переграє старі зміни, а не повідомляє про нові.
	do_action( 'fr_ap_event', $type, $body['data'] );

	// Будь-яка зміна в календарі міняє вільні години — з якого б боку
	// її не внесли. Кеш слотів скидаємо завжди.
	fr_ap_slots_forget();

	return new WP_REST_Response( [ 'ok' => true ], 200 );
}

/** Пошук локального запису за номером у CRM. */
function fr_ap_webhook_post( int $eventId ): ?int {
	if ( ! $eventId ) {
		return null;
	}
	$found = get_posts( [
		'post_type'        => FR_BOOKING,
		'post_status'      => 'any',
		'numberposts'      => 1,
		'fields'           => 'ids',
		'meta_key'         => 'appointer_event_id',
		'meta_value'       => (string) $eventId,
		'suppress_filters' => true,
	] );
	return $found ? (int) $found[0] : null;
}

function fr_ap_webhook_apply( string $type, array $e, string $occurred ): void {
	$id = fr_ap_webhook_post( (int) ( $e['eventId'] ?? 0 ) );
	if ( ! $id ) {
		return;   // Запис із кабінету — нам достатньо скинутого кешу слотів.
	}

	// Доставки можуть прийти не в тому порядку, у якому сталися події.
	// Старшу за вже збережену просто ігноруємо.
	$was = (string) get_post_meta( $id, 'occurred_at', true );
	if ( $was && $occurred && strtotime( $occurred ) < strtotime( $was ) ) {
		return;
	}
	if ( $occurred ) {
		update_post_meta( $id, 'occurred_at', $occurred );
	}

	$status = [
		'waiting'      => 'очікує',
		'confirmed'    => 'підтверджено',
		'attended'     => 'відбулося',
		'not_attended' => 'не прийшов',
		'cancelled'    => 'скасовано',
	][ (string) ( $e['status'] ?? '' ) ] ?? '';

	if ( ! empty( $e['isDeleted'] ) || 'event.deleted' === $type ) {
		$status = 'скасовано';
		if ( ! empty( $e['cancellationComment'] ) ) {
			update_post_meta( $id, 'cancel_reason', sanitize_text_field( (string) $e['cancellationComment'] ) );
		}
	}
	if ( $status ) {
		update_post_meta( $id, 'status', $status );
	}

	// Час могли перенести в кабінеті. Вебхук віддає його в поясі компанії
	// без зсуву, REST — в ISO зі зсувом; другий аргумент конструктора
	// застосовується лише тоді, коли зсуву в рядку немає, тож обидва
	// формати розбираються цим самим рядком.
	if ( ! empty( $e['startTimestamp'] ) ) {
		$when = new DateTimeImmutable( (string) $e['startTimestamp'], fr_ap_tz() );
		update_post_meta( $id, 'slot', $when->setTimezone( fr_ap_tz() )->format( 'Y-m-d H:i' ) );
	}
	if ( isset( $e['totalPaid'] ) ) {
		update_post_meta( $id, 'paid', (string) $e['totalPaid'] );
	}

	// Те, заради чого все це. Токен живе лише тут.
	$token = (string) ( $e['feedbackToken'] ?? '' );
	if ( '' !== $token ) {
		update_post_meta( $id, 'feedback_token', $token );
		update_post_meta( $id, 'feedback_url', 'https://widget.client.appointer.ua/feedback/' . rawurlencode( $token ) );
		do_action( 'fr_booking_feedback_ready', $id, $token );
	}
}

/* ------------------------------------------------------------------ *
 *  Звірка
 * ------------------------------------------------------------------ */

/**
 * Вебхук може не дійти: сервер перезавантажували, сертифікат протермінувався,
 * Appointer виклав доставку в DLQ. Раз на чверть години беремо все, що
 * змінилося з останньої звірки, і доводимо локальні записи до правди.
 *
 * `updatedFrom` віддає зміни від найстаріших, тож останній відповідь —
 * найсвіжіша. Видалені приходять лише з `isDeleted=1`, тому запитуємо двічі.
 */
add_filter( 'cron_schedules', static function ( array $s ): array {
	$s['fr_quarter_hour'] = [ 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Кожні 15 хвилин' ];
	return $s;
} );

add_action( 'init', static function (): void {
	if ( fr_ap_ready() && ! wp_next_scheduled( 'fr_ap_reconcile' ) ) {
		wp_schedule_event( time() + 300, 'fr_quarter_hour', 'fr_ap_reconcile' );
	}
} );

add_action( 'fr_ap_reconcile', 'fr_ap_reconcile' );

function fr_ap_reconcile(): void {
	$since = (string) get_option( 'fr_ap_synced_at', '' );
	if ( '' === $since ) {
		$since = fr_ap_now()->modify( '-1 day' )->format( 'c' );
	}
	$mark = fr_ap_now()->format( 'c' );

	foreach ( [ 0, 1 ] as $deleted ) {
		$list = fr_ap( 'GET', '/events', null, [ 'updatedFrom' => $since, 'isDeleted' => $deleted ] );
		if ( is_wp_error( $list ) ) {
			return;   // Не зсуваємо позначку: наступний запуск спробує той самий період.
		}
		foreach ( $list as $e ) {
			fr_ap_webhook_apply(
				$deleted ? 'event.deleted' : 'event.updated',
				$e,
				(string) ( $e['lastUpdateTimestamp'] ?? '' )
			);
		}
	}

	update_option( 'fr_ap_synced_at', $mark, false );
	fr_ap_slots_forget();
}
