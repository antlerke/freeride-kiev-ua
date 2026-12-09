<?php
/**
 * Двомовність на боці плагіна.
 *
 * Сайт двомовний, а дані приходять із трьох різних місць, і кожне
 * перекладається по-своєму:
 *
 *   • записи (курси, інструктори, сторінки) — окремі копії, їх
 *     розводить Polylang сам;
 *   • рядки, зашиті в код, — gettext, домен `freeride-core`;
 *   • поля «Курси → Ціни» й «Контакти сайту» — одні на весь сайт,
 *     бо це налаштування, а не контент. Їх перекладають у Polylang,
 *     у розділі «Переклади рядків», а тут вони лише реєструються.
 *
 * Без Polylang усе це тихо вироджується в українську.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Група в «Перекладах рядків», щоб вони не загубилися серед чужих. */
const FR_STR_GROUP = 'FreeRide';

/**
 * Словник плагіна.
 *
 * Вантажимо вручну з тієї ж причини, що й у темі: load_plugin_textdomain()
 * від WordPress 6.7 лише запамʼятовує теку, а відкладене читання поряд
 * із Polylang не настає.
 */
function fr_core_load_textdomain(): void {
	$locale = determine_locale();
	$mofile = FR_DIR . 'languages/freeride-core-' . $locale . '.mo';
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'freeride-core', $mofile, $locale );
	}
}
add_action( 'plugins_loaded', 'fr_core_load_textdomain' );
add_action( 'change_locale', 'fr_core_load_textdomain' );

/**
 * Мова, якою зараз говорить сайт: 'uk', 'en' або '' без Polylang.
 *
 * У REST поточної мови немає — запит приходить без сторінки, —
 * тому там її передають параметром, див. fr_rest_lang().
 */
function fr_lang(): string {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return '';
	}
	$lang = pll_current_language( 'slug' );
	if ( is_string( $lang ) && '' !== $lang ) {
		return $lang;
	}
	$def = pll_default_language( 'slug' );
	return is_string( $def ) ? $def : '';
}

/**
 * Мова запиту REST.
 *
 * Беремо з параметра `lang`, але довіряємо лише списку наявних мов:
 * у параметр можна написати будь-що, а він потрапляє у вибірку.
 */
function fr_rest_lang( WP_REST_Request $req ): string {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return '';
	}
	$want = sanitize_key( (string) $req->get_param( 'lang' ) );
	$all  = (array) pll_languages_list( [ 'fields' => 'slug' ] );
	if ( $want && in_array( $want, $all, true ) ) {
		return $want;
	}
	$def = pll_default_language( 'slug' );
	return is_string( $def ) ? $def : '';
}

/**
 * Перемикає локаль запиту на потрібну мову.
 *
 * У REST немає сторінки, тож WordPress лишається на мові за
 * замовчуванням — і повідомлення про помилку запису приходило б
 * англійцеві українською. Мова вже звірена зі списком у
 * fr_rest_lang(), тут лишається знайти її локаль.
 */
function fr_use_lang( string $lang ): void {
	if ( '' === $lang || ! function_exists( 'pll_languages_list' ) ) {
		return;
	}
	$locales = (array) pll_languages_list( [ 'fields' => 'locale' ] );
	$slugs   = (array) pll_languages_list( [ 'fields' => 'slug' ] );
	$i       = array_search( $lang, $slugs, true );
	if ( false === $i || empty( $locales[ $i ] ) ) {
		return;
	}
	if ( $locales[ $i ] !== determine_locale() ) {
		switch_to_locale( (string) $locales[ $i ] );
	}
}

/**
 * Переклад значення, введеного в адмінці.
 *
 * Порожнє чи числове лишаємо як є: перекладати там нічого, а в
 * списку рядків такі записи лише заважають.
 */
function fr_t( string $value, string $lang = '' ): string {
	if ( '' === trim( $value ) || ! function_exists( 'pll_translate_string' ) ) {
		return $value;
	}
	$lang = $lang ?: fr_lang();
	return $lang ? (string) pll_translate_string( $value, $lang ) : $value;
}

/**
 * Поля, які перекладаються рядками, а не копіями записів.
 *
 * Повертає пари «назва в списку → значення», щоб їх могли взяти і
 * реєстрація, і сид, який проставляє переклади.
 */
function fr_translatable_strings(): array {
	$out = [];
	$add = static function ( string $name, $value ) use ( &$out ): void {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' !== $value ) {
			$out[ $name ] = $value;
		}
	};

	foreach ( (array) get_field( 'lesson_types', 'option' ) as $r ) {
		$id = (string) ( $r['id'] ?? '' );
		$add( 'Заняття: ' . $id, $r['label'] ?? '' );
		$add( 'Заняття, опис: ' . $id, $r['desc'] ?? '' );
	}
	// Банки: «ПриватБанк» англійською пишеться PrivatBank, і це не
	// переклад за смаком, а власне написання банку.
	foreach ( (array) get_field( 'pay_banks', 'option' ) as $r ) {
		$add( 'Банк: ' . (string) ( $r['name'] ?? '' ), $r['name'] ?? '' );
	}
	foreach ( (array) get_field( 'extras', 'option' ) as $r ) {
		$add( 'Окреме заняття: ' . (string) ( $r['type'] ?? '' ), $r['label'] ?? '' );
	}
	foreach ( (array) get_field( 'documents', 'option' ) as $r ) {
		$id = (string) ( $r['id'] ?? '' );
		$add( 'Документи: ' . $id, $r['label'] ?? '' );
		$add( 'Документи, примітка: ' . $id, $r['note'] ?? '' );
	}
	foreach ( [
		'custom_name'   => 'Калькулятор: назва збірної програми',
		'custom_badge'  => 'Калькулятор: плашка збірної програми',
		'custom_note'   => 'Калькулятор: примітка збірної програми',
		'custom_cta'    => 'Калькулятор: кнопка',
		'archive_title' => 'Каталог: заголовок',
		'archive_intro' => 'Каталог: вступ',
		'pay_title'     => 'Оплата частинами: заголовок',
		'footer_about'  => 'Підвал: про школу',
	] as $field => $name ) {
		$add( $name, get_field( $field, 'option' ) );
	}
	foreach ( [
		'summer_address' => 'Адреса: літній майданчик',
		'winter_address' => 'Адреса: зимовий клас',
		'summer_hours'   => 'Графік: літній',
		'winter_hours'   => 'Графік: зимовий',
		'address'        => 'Адреса: запасна',
		'hours'          => 'Графік: запасний',
	] as $field => $name ) {
		$add( $name, get_field( $field, 'option' ) );
	}

	return $out;
}

/**
 * Показує ці рядки в Polylang → «Переклади рядків».
 *
 * Лише в адмінці: на фронті реєстрація нічого не дає — переклад
 * однаково береться зі збереженого, — а полями ACF дарма смикати
 * базу на кожному показі сторінки.
 */
add_action( 'init', static function (): void {
	if ( ! is_admin() || ! function_exists( 'pll_register_string' ) ) {
		return;
	}
	foreach ( fr_translatable_strings() as $name => $value ) {
		pll_register_string( $name, $value, FR_STR_GROUP, mb_strlen( $value ) > 80 );
	}
} );

/**
 * Поля головної — і на її перекладі.
 *
 * Група `group_fr_front` прив'язана до правила «page_type ==
 * front_page», а головною WordPress вважає лише українську сторінку.
 * Без цього фільтра редактор англійської головної бачив би порожній
 * екран без жодного поля, хоча сама сторінка малюється з них.
 */
add_filter( 'acf/location/rule_match/page_type', static function ( $match, $rule, $options ) {
	// Лише правило «дорівнює»: при «не дорівнює» хибний $match
	// означає якраз головну, і перекладу тут нічого додавати.
	if ( 'front_page' !== ( $rule['value'] ?? '' ) || '==' !== ( $rule['operator'] ?? '==' ) || $match ) {
		return $match;
	}
	$front = (int) get_option( 'page_on_front' );
	$post  = (int) ( $options['post_id'] ?? 0 );
	if ( ! $front || ! $post || ! function_exists( 'pll_get_post_translations' ) ) {
		return $match;
	}

	return in_array( $post, array_map( 'intval', pll_get_post_translations( $front ) ), true );
}, 10, 3 );

/**
 * Опис кадру англійською.
 *
 * Polylang не перекладає медіа на цьому сайті: вкладення одне на обидві
 * мови, і alt у нього теж один. Доки всі кадри були згенеровані й
 * декоративні (alt=""), це нічого не означало. Зі справжніми знімками
 * майданчика alt став змістовним — і без цього фільтра на англійських
 * сторінках читач екрана чув би українську.
 *
 * Переклад кладе photos/import.php у мету `_fr_alt_en` поруч зі звичним
 * `_wp_attachment_image_alt`. Немає перекладу — лишається оригінал:
 * українська краща за порожнечу.
 */
add_filter( 'wp_get_attachment_image_attributes', static function ( $attr, $attachment ) {
	if ( empty( $attr['alt'] ) || ! $attachment instanceof WP_Post ) {
		return $attr;
	}
	if ( ! function_exists( 'pll_default_language' ) ) {
		return $attr;
	}
	$lang = fr_lang();
	$def  = (string) pll_default_language( 'slug' );
	if ( '' === $lang || $lang === $def ) {
		return $attr;
	}

	$en = get_post_meta( $attachment->ID, '_fr_alt_' . $lang, true );
	if ( is_string( $en ) && '' !== $en ) {
		$attr['alt'] = $en;
	}

	return $attr;
}, 10, 2 );
