<?php
/**
 * «Інструменти → Стан FreeRide».
 *
 * Сайт тримається на чотирьох нитках до чужих систем: ключ Appointer,
 * секрет вебхука, звірка за розкладом і бот у Telegram. Кожна вміє
 * обірватися тихо — ключ протермінувався, контейнер підняли без
 * оточення, бота вигнали з групи. Тоді заявки нікуди не йдуть, а на
 * сайті все виглядає як завжди. Ця сторінка існує, щоб це було видно
 * з першого погляду, без читання логів.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', static function (): void {
	add_management_page(
		'Стан FreeRide',
		'Стан FreeRide',
		'manage_options',
		'fr-status',
		'fr_status_page'
	);
} );

/** «3 години тому» або «—». */
function fr_status_ago( string $mysql ): string {
	if ( '' === $mysql ) {
		return '—';
	}
	$t = strtotime( $mysql . ' +0000' ) ?: strtotime( $mysql );
	if ( ! $t ) {
		return esc_html( $mysql );
	}
	return sprintf( '%s <span style="color:#646970">(%s тому)</span>',
		esc_html( $mysql ),
		esc_html( human_time_diff( $t ) )
	);
}

function fr_status_mark( bool $ok, string $yes, string $no ): string {
	return $ok
		? '<span style="color:#00855b">●</span> ' . esc_html( $yes )
		: '<span style="color:#b32d2e">●</span> <strong>' . esc_html( $no ) . '</strong>';
}

function fr_status_page(): void {
	$tg_err = (string) get_option( 'fr_tg_last_error', '' );

	$count = static function ( string $type ): int {
		$q = new WP_Query( [
			'post_type'      => $type,
			'post_status'    => 'any',
			'date_query'     => [ [ 'after' => '7 days ago' ] ],
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'no_found_rows'  => false,
		] );
		return (int) $q->found_posts;
	};

	$rows = [
		'Ключ Appointer' => fr_status_mark(
			fr_ap_ready(),
			'у оточенні контейнера',
			'немає — запис не працює'
		),
		'Секрет вебхука' => fr_status_mark(
			'' !== fr_ap_hook_secret(),
			'у оточенні контейнера',
			'немає — зміни з кабінету не доходять'
		),
		'Остання перевірка вебхука' => fr_status_ago( (string) get_option( 'fr_ap_hook_last_test', '' ) ),
		'Остання звірка з CRM'      => fr_status_ago( (string) get_option( 'fr_ap_synced_at', '' ) ),
		'Чат школи в Telegram'      => fr_status_mark(
			fr_tg_ready(),
			'бот і чат задані',
			'не налаштовано — заявки нікуди не йдуть'
		),
		'Останнє надсилання в чат'  => fr_status_ago( (string) get_option( 'fr_tg_last_ok', '' ) ),
		'Записів за тиждень'        => (string) $count( FR_BOOKING ),
		'Заявок за тиждень'         => (string) $count( FR_LEAD ),

		// Найчастіша помилка запуску: сайт переїхав на бойовий домен,
		// а галочка «не індексувати» лишилася з тестової копії. Тоді
		// Yoast прибирає canonical, а Google просто не заходить.
		'Індексація пошуковиками'   => get_option( 'blog_public' )
			? '<span style="color:#00855b">●</span> відкрито'
			: '<span style="color:#b32d2e">●</span> <strong>закрито</strong>'
				. ' <span style="color:#646970">— так і має бути на тестовій копії,'
				. ' але на бойовому домені це треба увімкнути:'
				. ' Налаштування → Читання</span>',
	];

	if ( '' !== $tg_err ) {
		$rows['Остання помилка Telegram'] = '<code>' . esc_html( $tg_err ) . '</code>';
	}

	echo '<div class="wrap"><h1>Стан FreeRide</h1>';
	echo '<table class="widefat striped" style="max-width:780px"><tbody>';
	foreach ( $rows as $k => $v ) {
		printf(
			'<tr><th scope="row" style="width:260px">%s</th><td>%s</td></tr>',
			esc_html( $k ),
			$v           // значення складаємо тут самі, вони вже безпечні
		);
	}
	echo '</tbody></table>';

	$url = wp_nonce_url( admin_url( 'admin-post.php?action=fr_tg_test' ), 'fr_tg_test' );
	printf(
		'<p style="margin-top:18px"><a class="button" href="%s">Надіслати тестове повідомлення в чат</a></p>',
		esc_url( $url )
	);

	echo '<p style="color:#646970;max-width:780px">Ключі живуть лише в оточенні '
		. 'контейнера, не в базі. Якщо тут «немає», значить сервіс підняли без '
		. '<code>.env</code> — потрібен <code>docker compose up -d</code>, '
		. 'а не <code>restart</code>: змінні читаються при створенні контейнера.</p>';

	echo '</div>';
}

add_action( 'admin_post_fr_tg_test', static function (): void {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'fr_tg_test' ) ) {
		wp_die( 'Немає прав.' );
	}
	fr_tg_send( '🏍 <b>Перевірка звʼязку</b>' . "\n" . '<i>' . fr_tg_esc( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</i>' );
	wp_safe_redirect( admin_url( 'tools.php?page=fr-status' ) );
	exit;
} );
