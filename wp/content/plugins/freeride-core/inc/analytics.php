<?php
/**
 * Аналітика: GTM, GA4, Meta Pixel.
 *
 * Зі старого сайту переносити майже нічого: там стоїть
 * `UA-169829716-1` — Universal Analytics, який Google вимкнув у липні
 * 2023-го й видалив дані в 2024-му. Ідентифікатор мертвий, лічильник
 * треба заводити новий. Уцілів лише піксель Meta `175771770858474`,
 * його можна перенести один в один. Контейнера GTM на старому сайті
 * не було зовсім.
 *
 * Ідентифікатори живуть в опціях, а не в коді: маркетолог має міняти
 * їх сам, без розгортання. Порожнє поле означає «не підключати» —
 * жодного стороннього скрипта на сторінці тоді не буде.
 *
 * Події штовхаємо в `dataLayer`, а не прямо в GA4 чи Meta. Тоді теги
 * налаштовуються в GTM, і наступна рекламна система не вимагає правок
 * у темі. Коли GTM не підключений, `analytics.js` викликає gtag і fbq
 * напряму — щоб події не пропадали.
 *
 * Чого в подіях немає ніколи: імені, телефону, пошти, коментаря.
 * Так вимагає ТЗ (розділ 21), і так само вимагають правила самих
 * рекламних систем.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ *
 *  Налаштування
 * ------------------------------------------------------------------ */

add_action( 'acf/init', static function (): void {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		return;
	}

	acf_add_options_page( [
		'page_title'  => 'Аналітика',
		'menu_title'  => 'Аналітика',
		'menu_slug'   => 'fr-analytics',
		'parent_slug' => 'options-general.php',
		'capability'  => 'manage_options',
		'autoload'    => true,
	] );

	acf_add_local_field_group( [
		'key'      => 'group_fr_analytics',
		'title'    => 'Лічильники',
		'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'fr-analytics' ] ] ],
		'fields'   => [
			[
				'key' => 'field_fr_gtm', 'name' => 'gtm_id', 'label' => 'Google Tag Manager',
				'type' => 'text', 'placeholder' => 'GTM-XXXXXXX',
				'instructions' => 'Найкращий варіант: усі інші теги — GA4, Meta, Google Ads — налаштовуються всередині GTM, без правок на сайті. Якщо заповнити це поле, два наступні можна лишити порожніми.',
			],
			[
				'key' => 'field_fr_ga4', 'name' => 'ga4_id', 'label' => 'Google Analytics 4',
				'type' => 'text', 'placeholder' => 'G-XXXXXXXXXX',
				'instructions' => 'Старий лічильник UA-169829716-1 не переноситься: Universal Analytics вимкнено в 2023 році, дані видалено. Потрібна нова властивість GA4.',
			],
			[
				'key' => 'field_fr_pixel', 'name' => 'meta_pixel_id', 'label' => 'Meta Pixel',
				'type' => 'text', 'placeholder' => '175771770858474',
				'instructions' => 'Піксель зі старого сайту — 175771770858474. Його можна перенести, він досі чинний.',
			],
			[
				'key' => 'field_fr_clarity', 'name' => 'clarity_id', 'label' => 'Microsoft Clarity',
				'type' => 'text', 'placeholder' => 'zmbq5joccq',
				'instructions' => 'Записи сесій і теплові карти. Ідентифікатор проєкту — у Clarity, Settings → Setup.',
			],
			[
				'key' => 'field_fr_gsc', 'name' => 'gsc_verify', 'label' => 'Google Search Console',
				'type' => 'text',
				'instructions' => 'Лише значення content з мета-теґа перевірки. Якщо домен підтверджено через DNS, поле не потрібне.',
			],
		],
	] );
} );

/** Значення поля аналітики. Поза ACF — порожньо, і це нормально. */
function fr_an( string $key ): string {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	return trim( (string) get_field( $key, 'option' ) );
}

/* ------------------------------------------------------------------ *
 *  Вставка лічильників
 * ------------------------------------------------------------------ */

/** В адмінці й під час входу лічильників не треба. */
function fr_an_skip(): bool {
	return is_admin() || is_user_logged_in() || wp_doing_ajax()
		|| ( defined( 'WP_CLI' ) && WP_CLI );
}

add_action( 'wp_head', static function (): void {
	$verify = fr_an( 'gsc_verify' );
	if ( '' !== $verify ) {
		printf( '<meta name="google-site-verification" content="%s">' . "\n", esc_attr( $verify ) );
	}

	if ( fr_an_skip() ) {
		return;
	}

	$gtm   = fr_an( 'gtm_id' );
	$ga4   = fr_an( 'ga4_id' );
	$pixel = fr_an( 'meta_pixel_id' );

	// dataLayer оголошуємо завжди, навіть без GTM і без згоди:
	// analytics.js штовхає в нього події, масив має існувати до
	// першого push, і сам по собі він нікуди нічого не надсилає.
	echo "<script>window.dataLayer=window.dataLayer||[];</script>\n";

	$load = '';

	if ( '' !== $gtm ) {
		$load .= sprintf(
			"(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','%s');",
			esc_js( $gtm )
		);
	} elseif ( '' !== $ga4 ) {
		// Без GTM вантажимо gtag напряму — інакше подій не буде зовсім.
		$load .= sprintf(
			"(function(d){var j=d.createElement('script');j.async=true;j.src='https://www.googletagmanager.com/gtag/js?id=%s';d.head.appendChild(j);})(document);"
			. "window.gtag=window.gtag||function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','%s');",
			esc_js( rawurlencode( $ga4 ) ),
			esc_js( $ga4 )
		);
	}

	// Clarity вантажимо й поруч із GTM: його зазвичай не заводять тегом,
	// а ставлять прямо в код — так радить і сама Microsoft.
	$clarity = fr_an( 'clarity_id' );
	if ( '' !== $clarity ) {
		$load .= sprintf(
			"(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','%s');",
			esc_js( $clarity )
		);
	}

	if ( '' !== $pixel && '' === $gtm ) {
		$load .= sprintf(
			"!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','%s');fbq('track','PageView');",
			esc_js( $pixel )
		);
	}

	if ( '' === $load ) {
		return;
	}

	// Самі фрагменти стоять у функції, а не виконуються одразу. HTML
	// від цього однаковий для всіх — сторінку можна кешувати цілком, —
	// а до жодного чужого сервера браузер не звертається, доки людина
	// не натисне «Дозволити». Ідентифікатор лічильника в коді нікому
	// не шкодить: без запиту він нікуди не йде.
	//
	// Кукі читаємо тут-таки, а не чекаємо на consent.js: він
	// вантажиться пізніше, і постійний відвідувач інакше втрачав би
	// лічильники на початку кожної сторінки.
	printf(
		"<script>window.FR_AN_LOAD=function(){if(window.FR_AN_ON)return;window.FR_AN_ON=1;%s};"
		. "(function(){var m=document.cookie.match(/(?:^|;\s*)fr_consent=(yes|no)(?:;|$)/);"
		. "if(m&&'yes'===m[1]){window.FR_AN_LOAD();return;}"
		. "document.addEventListener('fr:consent',function(e){if(e.detail&&e.detail.analytics){window.FR_AN_LOAD();}});}());</script>\n",
		$load
	);
}, 1 );

/*
 * Запасного <noscript><iframe> від GTM тут немає навмисно. Він
 * спрацьовує без участі скриптів — тобто й без згоди, — а сховати
 * його від тих, хто ще не відповів, не можна: HTML однаковий для
 * всіх, інакше ламається кеш. Вибір між міркою по людях без
 * JavaScript і згодою, якої ніхто не питав, вирішується на користь
 * згоди.
 */

/* ------------------------------------------------------------------ *
 *  Події
 * ------------------------------------------------------------------ */

/**
 * Невеликий шар подій. Сторінка кличе `frTrack('booking_success', {...})`,
 * а вже він вирішує, куди це віддати: у dataLayer завжди, а в gtag і fbq —
 * лише коли GTM не підключений і теги нікому налаштовувати.
 */
add_action( 'wp_enqueue_scripts', static function (): void {
	if ( fr_an_skip() ) {
		return;
	}

	$path = get_theme_file_path( 'assets/analytics.js' );
	wp_enqueue_script(
		'fr-analytics',
		get_theme_file_uri( 'assets/analytics.js' ),
		[],
		file_exists( $path ) ? (string) filemtime( $path ) : null,
		[ 'strategy' => 'defer', 'in_footer' => false ]
	);

	wp_add_inline_script( 'fr-analytics', 'window.FR_AN=' . wp_json_encode( [
		'gtm'     => '' !== fr_an( 'gtm_id' ),
		'ga4'     => '' !== fr_an( 'ga4_id' ),
		'pixel'   => '' !== fr_an( 'meta_pixel_id' ),
		'clarity' => '' !== fr_an( 'clarity_id' ),
	] ) . ';', 'before' );

	// Перегляд курсу — єдина подія, яку знає сервер, а не браузер.
	if ( is_singular( FR_COURSE ) ) {
		$id = (int) get_the_ID();
		wp_add_inline_script( 'fr-analytics', 'window.FR_AN_VIEW=' . wp_json_encode( [
			'course' => (string) get_field( 'code', $id ),
			'name'   => get_the_title( $id ),
			'value'  => (int) get_field( 'price', $id ),
		] ) . ';', 'before' );
	}
} );

/* ------------------------------------------------------------------ *
 *  Короткі посилання для соцмереж
 * ------------------------------------------------------------------ */

/**
 * Короткі адреси й мережа, яку кожна позначає.
 *
 * Довгий хвіст із мітками в описі профілю виглядає як спам, і частина
 * людей на такий лінк не натискає. Коротку адресу ще й важко зіпсувати
 * при копіюванні, а мітку — легко: досить загубити один амперсанд.
 *
 * Додати мережу — дописати сюди рядок. Слаг має бути вільний: сторінка
 * чи курс із такою назвою переважить, бо WordPress про цей список
 * нічого не знає.
 */
const FR_GO = [
	'ig' => 'instagram',
	'fb' => 'facebook',
	'th' => 'threads',
	'yt' => 'youtube',
	'tt' => 'tiktok',
];

/**
 * Куди ведуть короткі посилання.
 *
 * Завжди на українську сторінку запису, хай яка мова в браузері:
 * короткий лінк живе в описі профілю, а не на сайті, і мови там
 * питати нема в кого.
 */
function fr_go_target(): string {
	$page = get_page_by_path( 'zapys' );

	return $page instanceof WP_Post && 'publish' === $page->post_status
		? (string) get_permalink( $page )
		: home_url( '/' );
}

/**
 * Перехоплення короткої адреси.
 *
 * Робимо це на `init`, а не правилом перезапису: правила доводиться
 * скидати після кожної зміни, і забутий скид виглядає як зламане
 * посилання в чужому профілі. Тут список лежить у коді й починає
 * працювати одразу після розгортання.
 *
 * Відповідь — 302, а не 301. Постійний редирект браузер кешує
 * назавжди, і змінити сторінку призначення потім уже не вийде: у
 * тих, хто колись клікав, лишиться стара.
 */
add_action( 'init', static function (): void {
	$path = strtolower( trim(
		(string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ),
		'/'
	) );
	if ( ! isset( FR_GO[ $path ] ) ) {
		return;
	}

	$args = [
		'utm_source'   => FR_GO[ $path ],
		'utm_medium'   => 'social',
		'utm_campaign' => 'smm',
	];

	// Те, що дописали до короткої адреси, лишається за людиною:
	// `/ig?utm_content=reels-sichen` позначить конкретний допис, не
	// чіпаючи ні цього списку, ні посилання в профілі. Беремо лише
	// мітки: решту параметрів у редирект пускати нема за що.
	foreach ( (array) $_GET as $k => $v ) {
		$k = sanitize_key( (string) $k );
		if ( is_scalar( $v ) && str_starts_with( $k, 'utm_' ) ) {
			$args[ $k ] = mb_substr( sanitize_text_field( wp_unslash( (string) $v ) ), 0, 60 );
		}
	}

	// Кодуємо самі: add_query_arg цього не робить, а в мітці цілком
	// може виявитися пробіл або амперсанд.
	nocache_headers();
	wp_safe_redirect( add_query_arg( array_map( 'rawurlencode', $args ), fr_go_target() ), 302 );
	exit;
}, 0 );

/* ------------------------------------------------------------------ *
 *  Джерело переходу в списках адмінки
 * ------------------------------------------------------------------ */

/**
 * Клітинка «Джерело» у списку записів і заявок.
 *
 * Рядок складає analytics.js у браузері, сервер його лише зберігає.
 * Виглядає він як `instagram · social · smm`: джерело, спосіб,
 * кампанія — рівно те, що стояло в мітках посилання. Без міток туди
 * потрапляє домен, з якого людина прийшла, або «прямий захід».
 *
 * Колонка, а не тільки картка, бо головне питання до цих даних —
 * скільки. На нього відповідають, читаючи список згори вниз, а не
 * відкриваючи кожен запис. Заради цього рядок тут обрізаний: повний
 * лишається в підказці.
 */
function fr_ref_cell( int $id ): void {
	$ref = trim( (string) get_post_meta( $id, 'ref', true ) );
	if ( '' === $ref ) {
		echo '—';
		return;
	}
	printf(
		'<span title="%s">%s</span>',
		esc_attr( $ref ),
		esc_html( mb_strimwidth( $ref, 0, 44, '…' ) )
	);
}
