<?php
/**
 * Заявки з форм.
 *
 * Заявка спершу лягає записом у базу і лише потім іде на пошту.
 * Порядок саме такий навмисно: пошта на хостингу відвалюється
 * регулярно й тихо, і втрачена заявка — це втрачений клієнт.
 * У базі вона лишається в будь-якому разі.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_LEAD = 'fr_lead';
const FR_LEAD_SPAM = 'fr_spam';

add_action( 'init', static function (): void {
	register_post_type( FR_LEAD, [
		'labels' => [
			'name'          => 'Заявки',
			'singular_name' => 'Заявка',
			'menu_name'     => 'Заявки',
			'all_items'     => 'Усі заявки',
			'edit_item'     => 'Заявка',
			'not_found'     => 'Заявок немає',
		],
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-email-alt',
		'menu_position'       => 23,
		'capability_type'     => 'post',
		'capabilities'        => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap'        => true,
		'supports'            => [ 'title' ],
		'has_archive'         => false,
		'rewrite'             => false,
		'exclude_from_search' => true,
	] );
} );

/**
 * Окремий статус для спаму.
 *
 * Чому не видаляти одразу: будь-яка автоматична перевірка колись
 * помилиться, а втрачена справжня заявка — це втрачений клієнт, тобто
 * рівно те, заради чого сайт існує. Тож спам не зникає, а лягає у свою
 * купку: у списку заявок зʼявляється вкладка «Спам», а в «Усі» його
 * немає. Старше за 30 днів прибирає cron нижче.
 */
add_action( 'init', static function (): void {
	register_post_status( FR_LEAD_SPAM, [
		'label'                     => 'Спам',
		'public'                    => false,
		'internal'                  => false,
		'exclude_from_search'       => true,
		'show_in_admin_all_list'    => false,
		'show_in_admin_status_list' => true,
		'label_count'               => _n_noop( 'Спам <span class="count">(%s)</span>', 'Спам <span class="count">(%s)</span>' ),
	] );
} );

/** Поля заявки видно прямо в списку — відкривати кожну не треба. */
add_filter( 'manage_' . FR_LEAD . '_posts_columns', static function ( array $c ): array {
	return [
		'cb'       => $c['cb'] ?? '',
		'title'    => 'Хто',
		'fr_phone' => 'Телефон',
		'fr_topic' => 'Тема',
		'fr_msg'   => 'Повідомлення',
		'fr_ref'   => 'Джерело',
		'fr_sent'  => 'Пошта',
		'date'     => 'Коли',
	];
} );

add_action( 'manage_' . FR_LEAD . '_posts_custom_column', static function ( string $col, int $id ): void {
	switch ( $col ) {
		case 'fr_phone':
			$p = (string) get_post_meta( $id, 'phone', true );
			echo $p ? '<a href="tel:' . esc_attr( $p ) . '">' . esc_html( $p ) . '</a>' : '—';
			break;
		case 'fr_topic':
			echo esc_html( (string) get_post_meta( $id, 'topic', true ) ?: '—' );
			break;
		case 'fr_msg':
			echo esc_html( wp_trim_words( (string) get_post_meta( $id, 'message', true ), 14 ) );
			break;
		case 'fr_sent':
			// У спаму тут не «не пішла» червоним, а причина: інакше
			// кожен рядок у вкладці «Спам» виглядав би як збій пошти.
			$why = (string) get_post_meta( $id, 'spam', true );
			if ( $why ) {
				echo '<span style="color:#787c82" title="Заявку визнано спамом і в чат не надсилали">' . esc_html( $why ) . '</span>';
				break;
			}
			echo get_post_meta( $id, 'sent', true )
				? '<span title="У чат школи надіслано">✓</span>'
				: '<span style="color:#b32d2e" title="У Telegram не пішло — заявку видно лише тут">не пішла</span>';
			break;
		case 'fr_ref':
			fr_ref_cell( $id );
			break;
	}
}, 10, 2 );

/* ------------------------------------------------------------------ *
 *  Захист від спаму
 * ------------------------------------------------------------------ */

/**
 * Підпис мітки часу з форми.
 *
 * Без підпису мітку можна просто переписати на свіжу, і перевірка
 * нічого не варта. Ключ — сіль WordPress: вона в `wp-config`, назовні
 * не виходить і на кожній установці своя.
 */
function fr_lead_stamp( int $t ): string {
	return hash_hmac( 'sha256', (string) $t, wp_salt( 'fr_lead' ) );
}

/** Скільки секунд людині треба щонайменше, щоб заповнити форму. */
const FR_LEAD_MIN_SECONDS = 3;

/** Скільки сторінка з формою лишається дійсною. */
const FR_LEAD_MAX_SECONDS = 12 * HOUR_IN_SECONDS;

/**
 * Чи схожа заявка на спам, і якщо так — чим саме.
 *
 * Повертає порожній рядок для нормальної заявки або коротку причину.
 * Причина лягає в поле запису, щоб потім було видно, яке правило
 * спрацювало, і чи не ловить воно живих людей.
 *
 * Капчі тут немає навмисно: вона псує конверсію на тому самому кроці,
 * заради якого існує сторінка, і відсіває частину людей разом з
 * ботами. Усі перевірки нижче для людини невидимі.
 */
function fr_lead_spam_reason( array $post, string $text ): string {
	// 1. Приманки. Будь-яке значення — робот.
	foreach ( [ 'fr_subject', 'fr_website' ] as $trap ) {
		if ( ! empty( $post[ $trap ] ) ) {
			return 'приманка ' . $trap;
		}
	}

	// 2. Мітка часу. Чужа або підроблена мітка — теж привід.
	$t    = (int) ( $post['fr_t'] ?? 0 );
	$sign = (string) ( $post['fr_ts'] ?? '' );
	if ( ! $t || ! hash_equals( fr_lead_stamp( $t ), $sign ) ) {
		return 'мітка часу підроблена';
	}
	$age = time() - $t;
	if ( $age < FR_LEAD_MIN_SECONDS ) {
		return 'надто швидко: ' . $age . ' с';
	}
	if ( $age > FR_LEAD_MAX_SECONDS ) {
		return 'сторінку відкрито ' . round( $age / HOUR_IN_SECONDS ) . ' год тому';
	}

	// 3. Посилання. Це найнадійніше правило саме для такого спаму:
	// він існує рівно заради того, щоб підсунути адресу. Людина, яка
	// хоче вчитися їздити, посилань у заявці не пише — вона пише
	// телефон, а телефон ми й просимо.
	//
	// Адресу пошти навмисно не ловимо, хоч вона й схожа на посилання:
	// окремого поля для пошти у формі немає, тож людина, яка захоче
	// лишити її замість телефона, напише її саме тут.
	if ( preg_match( '~https?://|www\.|\[url|\bt\.me/~iu', $text ) ) {
		return 'посилання в тексті';
	}

	// 4. Хмара хештегів — підпис тих самих розсилок.
	if ( preg_match_all( '~#[^\s#]{2,}~u', $text ) >= 3 ) {
		return 'хештеги';
	}

	return '';
}

/**
 * Обмеження частоти з однієї адреси.
 *
 * Межа навмисно висока: за одним IP сидить і ціла родина, і цілий
 * офіс, і весь мобільний оператор через NAT. Це захист від потоку, а
 * не від окремої заявки — поодинокий спам ловлять правила вище.
 */
function fr_lead_rate_ok(): bool {
	$key = 'fr_ld_ip_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
	$n   = (int) get_transient( $key );
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	return $n < (int) apply_filters( 'fr_lead_max_per_ip', 10 );
}

/**
 * Приймання форми.
 *
 * Порядок перевірок: спершу те, що взагалі не має доходити до бази
 * (чужий nonce, потік з однієї адреси), потім телефон — єдине, про що
 * ми говоримо людині вголос, — і вже тоді ознаки спаму.
 *
 * Роботові завжди відповідаємо так само, як на успіх. Інакше він за
 * кілька спроб намацає, яке саме правило його ловить, і обійде його.
 */
add_action( 'admin_post_nopriv_fr_lead', 'fr_handle_lead' );
add_action( 'admin_post_fr_lead', 'fr_handle_lead' );

function fr_handle_lead(): void {
	$back = wp_get_referer() ?: home_url( '/' );

	if ( ! isset( $_POST['fr_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fr_nonce'] ), 'fr_lead' ) ) {
		wp_safe_redirect( add_query_arg( 'fr', 'error', $back ) . '#form' );
		exit;
	}
	// Потік з однієї адреси навіть не записуємо: сенс обмеження в
	// тому, щоб такий запит коштував нам якомога менше.
	if ( ! fr_lead_rate_ok() ) {
		wp_safe_redirect( add_query_arg( 'fr', 'ok', $back ) . '#form' );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['fr_name'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['fr_phone'] ?? '' ) );
	$topic   = sanitize_text_field( wp_unslash( $_POST['fr_topic'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['fr_message'] ?? '' ) );
	// Джерело переходу кладе в поле analytics.js. Це не текст людини,
	// а наша власна мітка, тож ріжемо по довжині й не більше.
	$ref = mb_substr( sanitize_text_field( wp_unslash( $_POST['fr_ref'] ?? '' ) ), 0, 120 );

	// Телефон обовʼязковий: без нього заявка нічого не варта
	if ( '' === $phone || strlen( preg_replace( '/\D/', '', $phone ) ) < 9 ) {
		wp_safe_redirect( add_query_arg( 'fr', 'phone', $back ) . '#form' );
		exit;
	}

	// Шукаємо ознаки спаму по всьому, що людина написала руками.
	$spam = fr_lead_spam_reason( $_POST, $name . "\n" . $topic . "\n" . $message );

	$id = wp_insert_post( [
		'post_type'   => FR_LEAD,
		'post_status' => $spam ? FR_LEAD_SPAM : 'publish',
		'post_title'  => $name !== '' ? $name : 'Без імені',
	], true );

	if ( is_wp_error( $id ) ) {
		wp_safe_redirect( add_query_arg( 'fr', 'error', $back ) . '#form' );
		exit;
	}

	update_post_meta( $id, 'phone', $phone );
	update_post_meta( $id, 'topic', $topic );
	update_post_meta( $id, 'message', $message );
	update_post_meta( $id, 'source', esc_url_raw( $back ) );
	update_post_meta( $id, 'ref', $ref );

	// Спам нікуди не йде: він лежить у своїй вкладці в адмінці, і
	// якщо туди колись потрапить жива людина — заявку можна дістати.
	if ( $spam ) {
		update_post_meta( $id, 'spam', $spam );
		wp_safe_redirect( add_query_arg( 'fr', 'ok', $back ) . '#form' );
		exit;
	}

	$ok = fr_tg_lead( [
		'name'    => $name,
		'phone'   => $phone,
		'topic'   => $topic,
		'message' => $message,
		'source'  => $back,
		'ref'     => $ref,
		'admin'   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
	] );
	update_post_meta( $id, 'sent', $ok ? '1' : '' );

	wp_safe_redirect( add_query_arg( 'fr', 'ok', $back ) . '#form' );
	exit;
}

/** Вміст заявки — на сторінці редагування, щоб було де прочитати цілком. */
add_action( 'add_meta_boxes', static function (): void {
	add_meta_box( 'fr_lead_box', 'Заявка', static function ( WP_Post $p ): void {
		$rows = [
			'Телефон'      => get_post_meta( $p->ID, 'phone', true ),
			'Тема'         => get_post_meta( $p->ID, 'topic', true ),
			'Повідомлення' => get_post_meta( $p->ID, 'message', true ),
			'Джерело'      => get_post_meta( $p->ID, 'ref', true ),
			'Звідки'       => get_post_meta( $p->ID, 'source', true ),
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
	}, FR_LEAD, 'normal', 'high' );
} );

/* ------------------------------------------------------------------ *
 *  Прибирання
 * ------------------------------------------------------------------ */

/**
 * Спам старший за місяць видаляємо.
 *
 * Місяць — щоб вистачило часу помітити, що правило ловить когось
 * живого, і дістати заявку. Далі він уже нікому не потрібен, а база
 * на шаред-хостингу не безрозмірна.
 *
 * Завдання крутить cron хостингу, що смикає wp-cron.php раз на
 * чверть години: вбудований wp-cron вимкнено у `fr-config.php`.
 */
add_action( 'init', static function (): void {
	if ( ! wp_next_scheduled( 'fr_leads_purge_spam' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'fr_leads_purge_spam' );
	}
} );

add_action( 'fr_leads_purge_spam', static function (): void {
	$old = get_posts( [
		'post_type'      => FR_LEAD,
		'post_status'    => FR_LEAD_SPAM,
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'date_query'     => [ [ 'before' => '30 days ago' ] ],
	] );
	foreach ( $old as $id ) {
		wp_delete_post( (int) $id, true );
	}
} );
