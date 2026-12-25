<?php
/**
 * Тема FreeRide.
 *
 * Правило теми: вона нічого не знає про ціни й курси — тільки про те,
 * як їх показати. Усі дані приходять із плагіна FreeRide Core.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FR_THEME_DIR', get_stylesheet_directory() );
define( 'FR_THEME_URI', get_stylesheet_directory_uri() );

/**
 * Словник теми.
 *
 * Мова оригіналу в коді — українська: msgid'и тут українські, а
 * languages/freeride-en_US.mo містить англійські відповідники. Так воно
 * навпаки до звички WordPress, зате безпечно: якщо перекладу бракує,
 * українець бачить українське, а не англійське.
 *
 * Файл відкриваємо самі, а не через load_theme_textdomain(). Та від
 * WordPress 6.7 лише запамʼятовує теку й відкладає читання «до першого
 * звернення» — а поряд із Polylang, який підміняє мову власним
 * механізмом, це відкладене читання так і не настає: сторінка /en/
 * виходила з українськими підписами, хоч locale вже був en_US.
 *
 * Друге підключення, на change_locale, потрібне на випадок, коли мову
 * визначають пізніше за тему (так буває, коли її беруть не з адреси).
 */
function fr_load_textdomain(): void {
	$locale = determine_locale();
	$mofile = FR_THEME_DIR . '/languages/freeride-' . $locale . '.mo';
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'freeride', $mofile, $locale );
	}
}
add_action( 'change_locale', 'fr_load_textdomain' );

add_action( 'after_setup_theme', static function (): void {
	fr_load_textdomain();

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus( [
		'primary' => __( 'Головне меню', 'freeride' ),
		'footer'  => __( 'Меню в підвалі', 'freeride' ),
	] );
	// Розміри під наші картки, щоб не віддавати 3000px там, де треба 600
	add_image_size( 'fr-card', 760, 520, true );
	add_image_size( 'fr-hero', 1920, 1000, true );
} );

/**
 * Версія файлу — його час зміни. На бойовому сервері це знімає вічну
 * проблему «я правив CSS, а в людей старий»: адреса міняється сама.
 */
function fr_asset( string $rel ): array {
	$path = FR_THEME_DIR . '/assets/' . $rel;
	return [ FR_THEME_URI . '/assets/' . $rel, file_exists( $path ) ? (string) filemtime( $path ) : FR_VERSION ];
}

function fr_style( string $handle, string $file, array $deps = [] ): void {
	[ $uri, $ver ] = fr_asset( $file );
	wp_enqueue_style( $handle, $uri, $deps, $ver );
}

function fr_script( string $handle, string $file ): void {
	[ $uri, $ver ] = fr_asset( $file );
	wp_enqueue_script( $handle, $uri, [], $ver, [ 'strategy' => 'defer' ] );
}

/**
 * Просимо браузер почати качати два шрифти одразу, не чекаючи, поки
 * він розбере CSS і дійде до першого заголовка.
 *
 * Чому саме ці два: курсивний Montserrat малює заголовки й логотип,
 * Manrope — усе решта. Разом це все, що людина бачить до першого
 * прокручування. Третій файл (пряма Montserrat) потрібен лише
 * калькуляторові й сторінкам курсів — його чекаємо своєю чергою.
 *
 * Мова сторінки тут уже не має значення: кирилиця й латиниця лежать
 * в одному файлі, бо в українському тексті однаково трапляється
 * латинське слово.
 */
function fr_font_preload(): void {
	foreach ( [ 'montserrat-italic.woff2', 'manrope.woff2' ] as $file ) {
		[ $uri ] = fr_asset( 'fonts/' . $file );
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( $uri )
		);
	}
}
add_action( 'wp_head', 'fr_font_preload', 2 );

/**
 * Іконка сайту.
 *
 * Чому руками, а не вбудованим «значком сайту» WordPress: той значок —
 * запис у медіатеці, тобто живе лише в базі. На чистій базі сайт
 * піднявся б без іконки, а в нас решта оформлення приходить кодом.
 *
 * Самі файли збирає `wp/tools/build-favicon.py` із того самого
 * `montserrat-italic.woff2`, яким набрано «FreeRide®» у шапці, — щоб на
 * вкладці й у шапці була та сама літера, а не схожа.
 *
 * Порядок рядків має значення: браузер бере перший формат, який
 * розуміє. Вектор першим — він різкий на будь-якій щільності екрана й
 * важить 266 байт; `.ico` лишається для старих браузерів.
 *
 * `?v=` тут не зайве. Статику на хостингу віддає nginx із річним
 * строком кешування, тож без мітки часу змінена іконка не дійшла б до
 * тих, хто вже був на сайті.
 */
function fr_favicon(): void {
	foreach ( [
		'icons/favicon.svg'          => '<link rel="icon" href="%s" type="image/svg+xml">',
		'icons/favicon.ico'          => '<link rel="icon" href="%s" sizes="32x32">',
		'icons/apple-touch-icon.png' => '<link rel="apple-touch-icon" href="%s">',
	] as $file => $tag ) {
		[ $uri, $ver ] = fr_asset( $file );
		printf( $tag . "\n", esc_url( $uri . '?v=' . $ver ) );
	}
}
add_action( 'wp_head', 'fr_favicon', 3 );

/**
 * Голий запит `/favicon.ico` WordPress відправляє на свій сірий
 * логотип у `wp-includes/images/`, бо «значок сайту» не заданий. Такі
 * запити шлють агрегатори, месенджери й старі читалки — перехоплюємо
 * раніше, ніж це зробить ядро.
 */
add_action( 'do_faviconico', static function (): void {
	[ $uri, $ver ] = fr_asset( 'icons/favicon.ico' );
	wp_redirect( $uri . '?v=' . $ver, 302 );
	exit;
} );

add_action( 'wp_enqueue_scripts', static function (): void {
	fr_style( 'fr-fonts', 'fonts.css' );
	fr_style( 'fr-base', 'base.css', [ 'fr-fonts' ] );
	fr_style( 'fr-home', 'home.css', [ 'fr-base' ] );   // шапка, бургер, підвал — скрізь
	// Смужка згоди й заглушки чужих віджетів — теж скрізь: смужка
	// має зустріти людину на тій сторінці, з якої вона зайшла.
	fr_style( 'fr-consent', 'consent.css', [ 'fr-base' ] );
	fr_script( 'fr-consent', 'consent.js' );

	fr_script( 'fr-nav', 'nav.js' );
	fr_script( 'fr-contact', 'contact.js' );
	fr_script( 'fr-reveal', 'reveal.js' );

	// Решта — тільки там, де потрібна
	if ( is_post_type_archive( FR_COURSE ) || is_singular( FR_COURSE ) ) {
		fr_style( 'fr-courses', 'courses.css', [ 'fr-base' ] );
	}
	if ( is_singular( FR_COURSE ) ) {
		fr_style( 'fr-course', 'course.css', [ 'fr-courses' ] );
		fr_style( 'fr-pages', 'pages.css', [ 'fr-base' ] );   // картки відгуків
	}
	if ( is_page_template( 'page-calculator.php' ) ) {
		fr_style( 'fr-calc', 'calc.css', [ 'fr-base' ] );
		fr_script( 'fr-calc', 'calc.js' );
		// Калькулятор читає прайс із адмінки тим самим кодом, яким раніше
		// читав файл: схема відповіді збігається один в один.
		// Мову дописуємо в адресу: REST викликають без сторінки, і сам
		// він не здогадається, якою мовою підписувати заняття.
		$price_url = rest_url( 'freeride/v1/pricing' );
		if ( function_exists( 'fr_lang' ) && fr_lang() ) {
			$price_url = add_query_arg( 'lang', fr_lang(), $price_url );
		}
		wp_localize_script( 'fr-calc', 'FR_CALC_I18N', fr_calc_i18n() );
		wp_add_inline_script(
			'fr-calc',
			'window.FR_PRICING_URL=' . wp_json_encode( $price_url ) . ';',
			'before'
		);
	}
	if ( is_page_template( [ 'page-about.php', 'page-reviews.php', 'page-team.php' ] ) ) {
		fr_style( 'fr-pages', 'pages.css', [ 'fr-base' ] );
	}
	// Віджети відгуків Trustindex стоять на двох сторінках — підгонка
	// їхнього вигляду під сайт потрібна лише там.
	if ( is_front_page() || is_page_template( 'page-reviews.php' ) ) {
		fr_style( 'fr-revs', 'revs.css', [ 'fr-base' ] );
	}
	// Сторінка інструктора: там і картки відгуків, і зірки
	if ( is_singular( FR_MATE ) ) {
		fr_style( 'fr-pages', 'pages.css', [ 'fr-base' ] );
	}
	// Слайдер фото — скрізь, де показують інструкторів. Він зʼявляється
	// лише в того, у кого кадрів більше одного, тож на решті сторінок
	// це були б зайві два файли.
	if ( is_singular( FR_MATE ) || is_page_template( [ 'page-about.php', 'page-team.php' ] ) ) {
		fr_style( 'fr-slider', 'slider.css', [ 'fr-base' ] );
		fr_script( 'fr-slider', 'slider.js' );
	}
	if ( is_page_template( [ 'page-certificate.php', 'page-bikepick.php', 'page-legal.php' ] ) ) {
		fr_style( 'fr-services', 'services.css', [ 'fr-base' ] );
	}
	if ( is_page_template( [ 'page-certificate.php', 'page-bikepick.php' ] ) ) {
		fr_style( 'fr-contacts', 'contacts.css', [ 'fr-base' ] );   // форма заявки
	}
	if ( is_page_template( 'page-gallery.php' ) ) {
		fr_style( 'fr-gallery', 'gallery.css', [ 'fr-base' ] );
		fr_script( 'fr-gallery', 'gallery.js' );
	}
	if ( is_page_template( 'page-contacts.php' ) ) {
		fr_style( 'fr-contacts', 'contacts.css', [ 'fr-base' ] );
	}
	// Запис на заняття: і на своїй сторінці, і будь-де через [fr_booking]
	if ( fr_has_booking() ) {
		fr_style( 'fr-contacts', 'contacts.css', [ 'fr-base' ] );   // поля й кнопка
		fr_style( 'fr-booking', 'booking.css', [ 'fr-contacts' ] );
		fr_script( 'fr-booking', 'booking.js' );
		wp_localize_script( 'fr-booking', 'FR_BOOKING_I18N', fr_booking_i18n() );
	}
	if ( is_page_template( 'page-reviews.php' ) ) {
		fr_script( 'fr-reviews', 'reviews.js' );
	}
}, 10 );

/**
 * Який курс можна записати онлайн.
 *
 * Пробний урок — рівно одна година в календарі Appointer, тож людина
 * здатна вибрати й зайняти її сама. Решта курсів це пакети на 5–20 годин:
 * там розклад складають з інструктором, і сітка вільних годин радше
 * заплутала б, ніж допомогла.
 */
/**
 * Куди веде кнопка «Запис на урок» у шапці.
 *
 * Раніше вона вела на головну, на якір `#final` — банер унизу сторінки.
 * Тобто з будь-якої сторінки людина потрапляла на головну, її прокручувало
 * в самий низ, і там вона бачила ще одну кнопку. Два прокручування
 * і три натискання до форми.
 *
 * Тепер — сторінка запису: її форма починається на першому екрані,
 * прокручувати нічого не треба. Якщо сторінку видалили, падаємо
 * на курс, який можна записати онлайн, і лише потім на головну.
 */
function fr_booking_url(): string {
	$page = get_page_by_path( 'zapys' );
	if ( $page instanceof WP_Post ) {
		// Сторінка запису в кожної мови своя: англійця з англійської
		// сторінки не можна відправляти на українську форму.
		$page = get_post( fr_translated_id( (int) $page->ID ) );
	}
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return (string) get_permalink( $page );
	}

	$course = get_posts( [
		'post_type'   => FR_COURSE,
		'name'        => fr_booking_course(),
		'numberposts' => 1,
	] );
	if ( $course ) {
		return (string) get_permalink( fr_translated_id( (int) $course[0]->ID ) ) . '#booking';
	}

	return home_url( '/' );
}

/**
 * Той самий запис мовою поточної сторінки.
 *
 * Шаблони шукають службові сторінки за українським слагом — він
 * один і не змінюється. Без цього кроку посилання вело б на
 * українську копію з англійської сторінки. Перекладу немає —
 * лишаємо оригінал, це краще за битий лінк.
 */
function fr_translated_id( int $id ): int {
	if ( ! $id || ! function_exists( 'pll_get_post' ) || ! function_exists( 'fr_lang' ) ) {
		return $id;
	}
	$lang = fr_lang();

	return $lang ? ( (int) pll_get_post( $id, $lang ) ?: $id ) : $id;
}

function fr_booking_course(): string {
	return (string) apply_filters( 'fr_booking_course_slug', 'probnyj' );
}

/**
 * Чи записують цей курс онлайн.
 *
 * Раніше це був один пробний урок: він рівно година календаря, а решта
 * курсів — пакети на 5–20 годин. Тепер кожному курсу відповідає своя
 * послуга в Appointer, і бронюється ПЕРШЕ заняття; решту ставить
 * інструктор. Ознака одна — чи прив'язана послуга.
 */
function fr_is_bookable_course( int $id ): bool {
	return FR_COURSE === get_post_type( $id )
		&& function_exists( 'fr_course_service' )
		&& fr_course_service( $id ) > 0;
}

/**
 * Чи є на сторінці форма запису.
 *
 * Шукаємо і шаблон, і короткий код: форму ставлять і окремою сторінкою,
 * і блоком усередині іншої — а вантажити скрипт календаря на всіх
 * сторінках сайту не варто.
 */
function fr_has_booking(): bool {
	if ( is_page_template( 'page-booking.php' ) ) {
		return true;
	}
	if ( is_singular( FR_COURSE ) && fr_is_bookable_course( get_queried_object_id() ) ) {
		return true;
	}
	$post = get_post();
	return $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'fr_booking' );
}

add_shortcode( 'fr_booking', static function ( $atts ): string {
	$atts = shortcode_atts( [ 'title' => '', 'intro' => '' ], $atts, 'fr_booking' );
	ob_start();
	get_template_part( 'parts/booking', null, array_filter( $atts ) );
	return (string) ob_get_clean();
} );

/** Клас js на <html> — щоб сторінка без скриптів не ховала вміст. */
add_action( 'wp_head', static function (): void {
	echo "<script>document.documentElement.classList.add('js')</script>\n";
}, 1 );

/** Прибираємо те, чого на цьому сайті немає. */
add_action( 'init', static function (): void {
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	// Емодзі-скрипт — 10 КБ на кожній сторінці заради нічого
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
} );

require_once FR_THEME_DIR . '/inc/nav.php';
require_once FR_THEME_DIR . '/inc/sprite.php';
require_once FR_THEME_DIR . '/inc/template-tags.php';
