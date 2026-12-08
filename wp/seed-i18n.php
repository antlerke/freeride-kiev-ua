<?php
/**
 * Налаштування двомовності. Запускається ПЕРЕД seed.php.
 *
 * Запуск:  ./seed.sh  (сам викликає цей файл першим)
 *
 * Тут тільки мови й режим Polylang. Контент — у seed.php (українська)
 * та seed-en.php (англійська).
 *
 * Ідемпотентний: мова, яка вже є, не створюється вдруге.
 */

// Без declare(strict_types): wp eval-file виконує файл через eval().

if ( ! function_exists( 'PLL' ) || ! PLL() ) {
	WP_CLI::error( 'Polylang не активний. Спершу ./init.sh' );
}

$pll = PLL();

// ── Мови ────────────────────────────────────────────────────────────
// Українська перша: Polylang робить мовою за замовчуванням ту, яку
// створено першою, а саме від неї залежить, чия версія живе в корені.
$want = [
	[ 'locale' => 'uk',    'slug' => 'uk', 'name' => 'Українська', 'flag' => 'ua', 'term_group' => 1 ],
	[ 'locale' => 'en_US', 'slug' => 'en', 'name' => 'English',    'flag' => 'us', 'term_group' => 2 ],
];

$have = [];
foreach ( (array) pll_languages_list( [ 'fields' => 'slug' ] ) as $s ) {
	$have[] = (string) $s;
}

foreach ( $want as $lang ) {
	if ( in_array( $lang['slug'], $have, true ) ) {
		continue;
	}
	// Категорія за замовчуванням під кожну мову нам не потрібна:
	// рубрик на сайті немає взагалі, блог не ведеться.
	$lang['no_default_cat'] = true;
	$res = $pll->model->languages->add( $lang );
	if ( is_wp_error( $res ) ) {
		WP_CLI::error( 'мова ' . $lang['slug'] . ': ' . $res->get_error_message() );
	}
	WP_CLI::log( '  мова: створено ' . $lang['name'] );
}

// ── Режим ───────────────────────────────────────────────────────────
// force_lang = 1  — мова з теки в адресі: /en/…
// hide_default    — українська лишається в корені, без /uk/
// media_support   — вимкнено: 155 зображень не мають мови, і одне й те
//                   саме фото має працювати в обох версіях
// browser         — вимкнено: не перекидаємо людину за мовою браузера,
//                   бо в Києві іноземець часто з українським браузером,
//                   а українець — з англійським
$o = $pll->options;
$o['force_lang']    = 1;
$o['hide_default']  = true;
$o['rewrite']       = true;
$o['browser']       = false;
// Головна живе за /en/, а не за /en/<слаг сторінки>: інакше Polylang
// веде перемикач на /en/home-en/ і адреса головної виглядає як
// службова. З цим прапорцем слаг головної назовні не виходить узагалі.
$o['redirect_lang'] = true;
$o['media_support'] = false;
$o['default_lang']  = 'uk';

// Перекладаємо лише те, що людина бачить: курси й інструкторів.
// fr_review — відгуки реальних людей, їх не перекладаємо (див. нижче).
// fr_lead і fr_booking — службові записи, назовні не виходять.
$o['post_types'] = [ 'fr_course', 'fr_mate' ];
$o['taxonomies'] = [];

// Що тягнути з української копії в англійську автоматично. Свідомо НЕ
// вмикаємо «post_meta»: усі тексти сторінок лежать у полях ACF, і
// синхронізація мета затирала б переклад українським оригіналом.
$o['sync'] = [ 'post_date', 'menu_order', '_thumbnail_id' ];

$o->save();
WP_CLI::log( '  Polylang: /en/ у теці, українська в корені' );

// ── Мова наявного контенту ──────────────────────────────────────────
// Записи, створені до ввімкнення Polylang, мови не мають і з увімкненим
// плагіном просто зникають з вибірок. Проставляємо українську всьому,
// що її ще не має.
$types = [ 'page', 'post', 'fr_course', 'fr_mate' ];
$fixed = 0;
foreach ( get_posts( [
	'post_type'   => $types,
	'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
	'numberposts' => -1,
	'fields'      => 'ids',
] ) as $pid ) {
	if ( ! pll_get_post_language( $pid ) ) {
		pll_set_post_language( $pid, 'uk' );
		$fixed++;
	}
}
if ( $fixed ) {
	WP_CLI::log( '  мова «uk» проставлена записам: ' . $fixed );
}

WP_CLI::success( 'Двомовність налаштовано.' );
