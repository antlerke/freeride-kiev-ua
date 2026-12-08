<?php
/**
 * Адмінка: щоб у списку курсів було видно те саме, що на сайті.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'manage_' . FR_COURSE . '_posts_columns', static function ( array $cols ): array {
	$new = [];
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['fr_code']  = 'Код';
			$new['fr_hours'] = 'Годин';
			$new['fr_price'] = 'Ціна';
			$new['fr_calc']  = 'У калькуляторі';
			$new['fr_order'] = 'Порядок';
		}
	}
	return $new;
} );

add_action( 'manage_' . FR_COURSE . '_posts_custom_column', static function ( string $col, int $id ): void {
	switch ( $col ) {
		case 'fr_code':
			echo esc_html( (string) get_field( 'code', $id ) );
			break;
		case 'fr_hours':
			$h = fr_course_hours( $id );
			echo $h ? esc_html( $h . ' год' ) : '<span style="color:#b32d2e">склад не заповнено</span>';
			break;
		case 'fr_price':
			$p = (int) get_field( 'price', $id );
			echo $p ? esc_html( number_format_i18n( $p ) . ' грн' ) : '<span style="color:#b32d2e">—</span>';
			break;
		case 'fr_calc':
			echo get_field( 'in_calculator', $id ) ? '✓' : '—';
			break;
		case 'fr_order':
			echo (int) get_post_field( 'menu_order', $id );
			break;
	}
}, 10, 2 );

add_filter( 'manage_edit-' . FR_COURSE . '_sortable_columns', static function ( array $c ): array {
	$c['fr_price'] = 'fr_price';
	$c['fr_order'] = 'menu_order';
	return $c;
} );

add_action( 'pre_get_posts', static function ( WP_Query $q ): void {
	if ( ! is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( 'fr_price' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', 'price' );
		$q->set( 'orderby', 'meta_value_num' );
	}
} );

/** За замовчуванням список курсів іде в порядку показу на сайті. */
add_action( 'pre_get_posts', static function ( WP_Query $q ): void {
	if ( is_admin() && $q->is_main_query() && FR_COURSE === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order' );
		$q->set( 'order', 'ASC' );
	}
} );

/*
 * ── Порожній редактор на сторінках ──────────────────────────────────
 *
 * Весь текст сайту живе в полях під редактором, а саме поле
 * post_content порожнє геть скрізь, окрім двох юридичних сторінок.
 * Велика біла рамка посеред екрана про це не здогадується й виглядає
 * так, ніби сторінка порожня й текст треба писати туди.
 *
 * Найгірше, що половина шаблонів цей текст таки показала б (внизу,
 * окремим блоком), а друга половина — ні. Тобто написане туди
 * зникало б без сліду рівно через раз, і зрозуміти закономірність
 * ззовні неможливо.
 *
 * Тому редактор лишається тільки там, де сторінка справді з нього
 * складається.
 */

/** Шаблони, у яких post_content — і є сторінка. */
const FR_CONTENT_TEMPLATES = [ 'page-legal.php' ];

/**
 * Звідки береться вміст сторінок, у яких немає жодного поля.
 *
 * Такі сторінки складаються з чужих даних, і людина, яка відкрила їх
 * і побачила сам лише заголовок, має дізнатися, куди йти, — інакше
 * вирішить, що щось зламалося.
 */
function fr_page_source_hint( string $template ): string {
	switch ( $template ) {
		case 'page-team.php':
			return sprintf(
				'Ця сторінка збирається з інструкторів — правити їх у розділі <a href="%s">Інструктори</a>.',
				esc_url( admin_url( 'edit.php?post_type=' . FR_MATE ) )
			);
		case 'page-calculator.php':
			return sprintf(
				'Ця сторінка збирається з курсів і цін — правити їх у <a href="%s">Курсах</a> і на екрані <a href="%s">Прайс і калькулятор</a>.',
				esc_url( admin_url( 'edit.php?post_type=' . FR_COURSE ) ),
				esc_url( admin_url( 'admin.php?page=fr-pricing' ) )
			);
		case 'page-booking.php':
			return 'Ця сторінка показує вільні години з Appointer. Розклад ведеться там, а не тут.';
	}
	return '';
}

/**
 * Прибираємо редактор ще до того, як WordPress вирішить, який саме
 * редактор вантажити: пізніше він уже встигне завантажити блоковий.
 */
add_action( 'load-post.php', static function (): void {
	// Читаємо лише, щоб вибрати вигляд екрана — нічого не зберігаємо.
	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $id || 'page' !== get_post_type( $id ) ) {
		return;
	}
	$tpl = (string) get_post_meta( $id, '_wp_page_template', true );
	if ( in_array( $tpl, FR_CONTENT_TEMPLATES, true ) ) {
		return;
	}
	remove_post_type_support( 'page', 'editor' );
} );

/**
 * Замість рамки — один рядок про те, де шукати текст.
 */
add_action( 'edit_form_after_title', static function ( WP_Post $post ): void {
	if ( 'page' !== $post->post_type || post_type_supports( 'page', 'editor' ) ) {
		return;
	}

	$tpl  = (string) get_post_meta( $post->ID, '_wp_page_template', true );
	$hint = fr_page_source_hint( $tpl );

	if ( '' === $hint ) {
		$hint = 'Текст цієї сторінки — у блоках нижче.';
	}

	printf(
		'<div class="notice notice-info inline" style="margin:14px 0 0"><p>%s</p></div>',
		wp_kses( $hint, [ 'a' => [ 'href' => [] ] ] )
	);
} );
