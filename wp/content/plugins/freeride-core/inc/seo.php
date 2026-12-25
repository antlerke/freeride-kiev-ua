<?php
/**
 * SEO.
 *
 * Робочий інструмент сеошника — Yoast, ми його не підміняємо. Тут лише
 * те, чого Yoast сам про цей сайт не знає: змінні курсу для шаблонів
 * заголовків і розмітка Course для сніпетів.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Загальна кількість годин курсу — рахується, ніде не зберігається. */
function fr_course_hours( int $post_id ): int {
	$sum = 0;
	foreach ( (array) get_field( 'mix', $post_id ) as $row ) {
		$sum += (int) ( $row['hours'] ?? 0 );
	}
	return $sum;
}

/**
 * Ціна курсу рядком. Пакетні курси мають тверду суму, а в курсів
 * без фіксованої програми години набираються індивідуально — там
 * сума пакета просто не існує, і показувати треба ставку за годину.
 */
function fr_course_price( int $post_id ): string {
	return fr_price_label( fr_price_due( (int) get_field( 'price', $post_id ), $post_id ), (bool) get_field( 'hourly', $post_id ) );
}

/**
 * Ціна до знижки — щоб показати її перекресленою поруч.
 *
 * Порожній рядок означає «знижки немає»: виклик зверху так і
 * перевіряє, без окремого прапорця. Формат той самий, що й у
 * зниженої: два по-різному оформлені числа поруч читалися б як
 * різні речі, а не як «було — стало».
 */
function fr_course_price_full( int $post_id ): string {
	$sum = (int) get_field( 'price', $post_id );
	return fr_price_due( $sum, $post_id ) === $sum
		? ''
		: fr_price_label( $sum, (bool) get_field( 'hourly', $post_id ) );
}

/** Сума словами: пакетна чи погодинна. */
function fr_price_label( int $sum, bool $hourly ): string {
	$n = number_format_i18n( $sum );
	return $hourly
		/* translators: %s — сума, наприклад «1 500». */
		? sprintf( __( 'від %s грн/год', 'freeride' ), $n )
		/* translators: %s — сума, наприклад «13 500». */
		: sprintf( __( '%s грн', 'freeride' ), $n );
}

/**
 * Змінні для шаблонів Yoast: сеошник ставить їх у «SEO → Вигляд пошуку →
 * Типи записів → Курси» один раз, і всі курси отримують заголовок
 * і опис автоматично, без ручного заповнення кожного.
 *
 * Приклад шаблону: %%title%% — %%fr_hours%% год, %%fr_price%% грн | %%sitename%%
 */
add_action( 'wpseo_register_extra_replacements', static function (): void {
	if ( ! function_exists( 'wpseo_register_var_replacement' ) ) {
		return;
	}
	wpseo_register_var_replacement( '%%fr_price%%', static function () {
		$id = get_the_ID();
		return $id ? fr_seo_money( fr_price_due( (int) get_field( 'price', $id ), $id ) ) : '';
	}, 'advanced', 'Ціна курсу, грн' );

	wpseo_register_var_replacement( '%%fr_hours%%', static function () {
		$id = get_the_ID();
		return $id ? (string) fr_course_hours( $id ) : '';
	}, 'advanced', 'Кількість годин у курсі' );

	wpseo_register_var_replacement( '%%fr_code%%', static function () {
		$id = get_the_ID();
		return $id ? (string) get_field( 'code', $id ) : '';
	}, 'advanced', 'Код курсу (STARTER, STREET…)' );
} );

/**
 * Розмітка Course. Дає Google зрозуміти, що це навчальна програма,
 * а не просто сторінка: назва, провайдер, ціна, тривалість.
 */
add_filter( 'wpseo_schema_graph', static function ( $graph, $context ) {
	if ( ! is_singular( FR_COURSE ) || ! is_array( $graph ) ) {
		return $graph;
	}
	$id    = get_the_ID();
	$hours = fr_course_hours( $id );
	// Пошук має бачити те саме число, що й людина на сторінці:
	// розбіжність між розміткою й текстом Google вважає помилкою.
	$price = fr_price_due( (int) get_field( 'price', $id ), $id );

	$node = [
		'@type'       => 'Course',
		'@id'         => get_permalink( $id ) . '#course',
		'name'        => get_the_title( $id ),
		'description' => (string) ( get_field( 'summary', $id ) ?: get_the_excerpt( $id ) ),
		'url'         => get_permalink( $id ),
		'provider'    => [
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		],
	];

	if ( $hours > 0 || $price > 0 ) {
		$instance = [
			'@type'              => 'CourseInstance',
			'courseMode'         => 'onsite',
			'courseWorkload'     => $hours > 0 ? 'PT' . $hours . 'H' : null,
		];
		$node['hasCourseInstance'] = [ array_filter( $instance ) ];
	}

	if ( $price > 0 ) {
		$offer = [
			'@type'         => 'Offer',
			'price'         => (string) $price,
			'priceCurrency' => 'UAH',
			'category'      => 'Paid',
			'availability'  => 'https://schema.org/InStock',
			'url'           => get_permalink( $id ),
		];

		// Поки діє знижка, кажемо пошуку, доки ціна дійсна: інакше він
		// триматиме її в індексі й після кінця акції.
		$auto = function_exists( 'fr_promo_auto' ) ? fr_promo_auto() : [];
		if ( ! empty( $auto['until'] ) ) {
			$end = DateTimeImmutable::createFromFormat( 'Ymd', $auto['until'], wp_timezone() );
			if ( $end ) {
				$offer['priceValidUntil'] = $end->format( 'Y-m-d' );
			}
		}

		$node['offers'] = [ $offer ];
	}

	$graph[] = $node;
	return $graph;
}, 10, 2 );

/* ------------------------------------------------------------------ *
 *  Таблиця сеошника
 * ------------------------------------------------------------------ */

/**
 * Готові тайтли й описи від сеошника, отримано 10.12.2026. Таблиця-
 * джерело лежить у `brief/seo-titles.xlsx` — це тека з матеріалами
 * замовника, вона під `.gitignore`, бо репозиторій публічний.
 *
 * Чому в коді, а не в полях Yoast: поля живуть лише в базі, тобто на
 * чистій базі сайт підніметься без них, а переїзд між серверами
 * залежатиме від того, чи встигли перенести ще й `wp_postmeta`.
 * У коді вони версіоновані й їдуть разом із деплоєм. Пріоритет при
 * цьому не змінився: заповнене в адмінці поле однаково перемагає
 * (див. фільтри нижче) — просто тепер запасний варіант не наш, а
 * сеошників.
 *
 * **Лише українською.** Англійських відповідників у таблиці немає,
 * тож `/en/` лишається на тому, що складає код: динамічний заголовок
 * із годинами й ціною та перекладені описи. Якщо сеошник пришле
 * англійську частину, її місце — у `.po`, а не тут.
 *
 * Ключі — слаги українських сторінок і курсів. У таблиці курси названі
 * кодами (TRIAL, STARTER, CONTROL, STREET, ADVANCED) — це поле `code`
 * із сіду, і саме воно стоїть у заголовку сторінки курсу. Слаги ж
 * дісталися від старого сайту й давно не збігаються з назвами: `gorod`
 * — це STARTER «Початківець», `bazovyj` — STREET, `intensiv` —
 * CONTROL. Тому при звірці таблиці з кодом орієнтуйтеся на код, а не
 * на слаг.
 *
 * Перша версія таблиці (ранок 10.12.2026) була написана ще під набір
 * курсів старого сайту — зі «Скутером», «Круїзером» і
 * «Перепідготовкою». Її замінила ця; якщо десь спливе та, це не
 * оновлення, а попередня редакція.
 *
 * @return array<string, array{title?: string, desc?: string}>
 */
function fr_seo_sheet(): array {
	return [
		'home' => [
			'title' => 'Мотошкола FreeRide у Києві — категорія А, отримати права на мотоцикл',
			'desc'  => 'Мотошкола FreeRide у Києві. Навчання їзди на мотоциклі з нуля, підготовка до категорії А та супровід на іспиті. Мотоцикл, пальне й екіпірування входять у вартість курсу.',
		],
		// Архів курсів — не запис, тож слага в нього немає; ключ наш,
		// за адресою /motocourses/.
		'motocourses' => [
			'title' => 'Мотокурси в Києві на категорії А та А1 | FreeRide',
			'desc'  => 'Порівняйте програми FreeRide у Києві: від пробного уроку до 20 годин практики з виїздами в місто. Мотоцикл, екіпірування, інструктор і пальне входять у вартість.',
		],
		// TRIAL
		'probnyj' => [
			'title' => 'TRIAL — пробний урок їзди на мотоциклі в Києві | FreeRide',
			'desc'  => 'Спробуйте керувати мотоциклом за 60 хвилин з інструктором FreeRide у Києві. Мотоцикл та екіпірування включені. Інструктор оцінить ваші навички й порадить курс.',
		],
		// STARTER
		'gorod' => [
			'title' => 'STARTER — мотокурс для початківців у Києві | FreeRide',
			'desc'  => '5 індивідуальних занять по 60 хвилин у Києві. Опануйте базове керування мотоциклом, відпрацюйте екзаменаційні вправи й підготуйтеся до категорії А.',
		],
		// CONTROL
		'intensiv' => [
			'title' => 'CONTROL — інтенсивний мотокурс у Києві | FreeRide',
			'desc'  => '10 годин практики на майданчику FreeRide у Києві. Відпрацюйте маневрування й екстрене гальмування. Оформлення документів для категорії А включено.',
		],
		// STREET
		'bazovyj' => [
			'title' => 'STREET — базовий мотокурс із виїздом у місто | FreeRide Київ',
			'desc'  => '15 годин навчання в Києві. Практика на майданчику на мотоциклах різної кубатури та перший виїзд у місто з інструктором. Документи для категорії А включено.',
		],
		// URBAN DEFENSE
		'zahysne-vodinnya' => [
			'title' => 'URBAN DEFENSE — курс захисного водіння мотоцикла | FreeRide',
			'desc'  => '5 індивідуальних занять у реальному міському русі в Києві. Прогнозування небезпеки, дорожня стратегія, звʼязок із інструктором у шоломах. Потрібні права категорії А або А1.',
		],
		// SCOOTER A1
		'povyshenie-kvalifikacii' => [
			'title' => 'ADVANCED CONTROL — контраварійна підготовка мотоциклістів | FreeRide',
			'desc'  => 'Індивідуальні тренування для досвідчених мотоциклістів у Києві: діагностика навичок, повільне маневрування, гальмування, повороти, важка техніка та їзда з пасажиром. Від 1 500 грн/год.',
		],
		'scooter' => [
			'title' => 'SCOOTER A1 — курс на скутері та підготовка до іспиту | FreeRide',
			'desc'  => '5 індивідуальних занять по 60 хвилин на скутері в Києві. Повільне маневрування, баланс та екзаменаційні вправи. Оформлення документів категорії А1 включено.',
		],
		// ADVANCED
		'polnyj-kurs' => [
			'title' => 'ADVANCED — повний мотокурс на категорії А та А1 | FreeRide',
			'desc'  => '20 годин практики в Києві на мотоциклах різної кубатури й скутері. Програма включає 4 виїзди в місто та оформлення документів для категорій А і А1.',
		],
	];
}

/**
 * Чи застосовувати таблицю на цій сторінці.
 *
 * Тексти українські, тож на англійській копії вони були б гіршими за
 * те, що вже є. Перевірка та сама, що й для налаштувань Yoast нижче.
 */
function fr_seo_sheet_on(): bool {
	return str_starts_with( get_locale(), 'uk' );
}

/** Рядок таблиці для запису — за слагом. Порожньо, якщо його там немає. */
function fr_seo_sheet_for( int $id, string $what ): string {
	if ( ! $id || ! fr_seo_sheet_on() ) {
		return '';
	}

	$slug = (string) get_post_field( 'post_name', $id );

	return (string) ( fr_seo_sheet()[ $slug ][ $what ] ?? '' );
}

/* ------------------------------------------------------------------ *
 *  Описи сторінок
 * ------------------------------------------------------------------ */

/**
 * Yoast навмисно не придумує опис, коли поле порожнє: краще хай Google
 * складе сніпет сам, ніж із першого абзацу вийде нісенітниця. Для
 * комерційного сайту це погана угода — опис однаково буде і в пошуку,
 * і в месенджері, тільки не наш.
 *
 * Тому даємо свій — як запас, а не як заміну: поле в Yoast, якщо
 * сеошник його заповнить, завжди перемагає.
 *
 * Зі старого сайту переносити було нічого: опис мали 50 сторінок зі
 * 158, і майже всі — автоматично зліплені з першого абзацу, з
 * телефоном, якого вже немає, і цінами 2021 року.
 */
function fr_seo_page_desc(): array {
	return [
		'pro-nas' => __( 'Мотошкола, яка вчить керувати свідомо: методика, інструктори-практики і власний майданчик у Києві. Про засновника, підхід до навчання та мотопарк FreeRide.', 'freeride-core' ),
		'komanda' => __( 'Інструктори мотошколи FreeRide: хто навчає, скільки років практики та на чому спеціалізується кожен. У кожного — сторінка з відгуками учнів.', 'freeride-core' ),
		'otzyvy' => __( 'Відгуки учнів мотошколи FreeRide: відео й текстові історії за кожним курсом — від пробного уроку до повної програми.', 'freeride-core' ),
		'galereya' => __( 'Фото й відео мотошколи FreeRide у Києві: заняття на майданчику, міські виїзди, події та життя школи.', 'freeride-core' ),
		'kalkulyator' => __( 'Порахуйте вартість навчання в мотошколі FreeRide: оберіть курс, додайте окремі заняття й документи — калькулятор покаже підсумок і економію.', 'freeride-core' ),
		'podbor-motoczikla' => __( 'Підбір мотоцикла в Києві під ваш бюджет і зріст: перевірка документів, діагностика технічного стану, торг із продавцем і детальний звіт.', 'freeride-core' ),
		'sertifikat' => __( 'Подарунковий сертифікат мотошколи FreeRide: пробний урок або цілий курс. Діє 12 місяців, доставка в день замовлення.', 'freeride-core' ),
		// Без орієнтира на метро: майданчиків два й вони міняються за
		// сезоном, а опис у видачі живе довше за сезон.
		'kontakty' => __( 'Контакти мотошколи FreeRide у Києві: +38 (099) 757-99-57, freerideshkola@gmail.com. Літній майданчик і зимовий клас, графік і карти проїзду.', 'freeride-core' ),
		'zapys' => __( 'Запис на заняття в мотошколі FreeRide онлайн: оберіть вільну годину й інструктора. Передоплати немає — оплата на місці.', 'freeride-core' ),
		'polityka-konfidencijnosti' => __( 'Як мотошкола FreeRide збирає, зберігає та використовує персональні дані відвідувачів сайту й учнів.', 'freeride-core' ),
	];
}

/**
 * Слаг українського оригіналу сторінки.
 *
 * Описи вище складені під українські сторінки й ключовані їхніми
 * слагами. В англійської копії слаг власний (`about`, `contacts`),
 * тому питаємо Polylang, чий це переклад, і беремо слаг оригіналу.
 */
function fr_seo_uk_slug( int $id ): string {
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$uk = (int) pll_get_post( $id, (string) pll_default_language( 'slug' ) );
		if ( $uk ) {
			$id = $uk;
		}
	}

	return (string) get_post_field( 'post_name', $id );
}

/**
 * Ціна для заголовка й опису. Навмисно не `number_format_i18n`: в
 * українській локалі WordPress розділник тисяч — `&nbsp;`, тобто
 * HTML-сутність усередині meta. Браузер і Google її розберуть,
 * а сліпуватий збирач посилань у месенджері покаже «32&nbsp;200».
 */
function fr_seo_money( int $price ): string {
	// Англійською розділник тисяч — кома: так само, як його малює
	// сама сторінка, і два написання однієї ціни не розходяться.
	$thousands = str_starts_with( get_locale(), 'uk' ) ? ' ' : ',';

	return number_format( $price, 0, '.', $thousands );
}

/** 1 година, 2–4 години, 5 і більше — годин. Плюс 11–14, які виняток. */
function fr_seo_hours_word( int $n ): string {
	// Інша мова — інші правила множини: віддаємо їх gettext.
	if ( ! str_starts_with( get_locale(), 'uk' ) ) {
		return _n( 'година', 'годин', $n, 'freeride-core' );
	}

	$hundred = $n % 100;
	if ( $hundred >= 11 && $hundred <= 14 ) {
		return 'годин';
	}
	$ten = $n % 10;
	if ( 1 === $ten ) {
		return 'година';
	}
	if ( $ten >= 2 && $ten <= 4 ) {
		return 'години';
	}
	return 'годин';
}

/** Опис курсу складаємо з його ж полів, щоб він не розійшовся з прайсом. */
function fr_seo_course_desc( int $id ): string {
	$summary = trim( (string) get_field( 'summary', $id ) );
	$hours   = fr_course_hours( $id );
	$price   = fr_price_due( (int) get_field( 'price', $id ), $id );

	$bits = [];
	if ( '' !== $summary ) {
		$bits[] = rtrim( $summary, '.' ) . '.';
	}
	if ( $hours ) {
		$bits[] = trim( sprintf(
			/* translators: 1: кількість годин зі словом, 2: ціна з гривнями або порожньо. */
			__( '%1$s практики%2$s.', 'freeride-core' ),
			$hours . ' ' . fr_seo_hours_word( $hours ),
			$price ? ', ' . fr_seo_money( $price ) . ' ' . __( 'грн', 'freeride-core' ) : ''
		) );
	}
	$bits[] = __( 'Мотошкола FreeRide у Києві.', 'freeride-core' );

	return implode( ' ', $bits );
}

/**
 * Посада з малої літери: вона йде всередину речення. lcfirst тут не
 * годиться — він байтовий, а «Г» у UTF-8 займає два байти.
 */
function fr_seo_role( int $id ): string {
	$role = trim( (string) get_field( 'role', $id ) );
	if ( '' === $role ) {
		return __( 'інструктор', 'freeride-core' );
	}
	return mb_strtolower( mb_substr( $role, 0, 1 ) ) . mb_substr( $role, 1 );
}

/** Опис інструктора — теж із полів: посада й досвід. */
function fr_seo_mate_desc( int $id ): string {
	$exp = trim( (string) get_field( 'experience', $id ) );

	/* translators: 1: імʼя інструктора, 2: посада з малої літери. */
	return sprintf( __( '%1$s, %2$s у мотошколі FreeRide.', 'freeride-core' ), get_the_title( $id ), fr_seo_role( $id ) )
		. ( '' !== $exp ? ' ' . rtrim( $exp, '.' ) . '.' : '' )
		// Не «відгуки учнів»: у нового інструктора їх ще немає,
		// і опис обіцяв би те, чого на сторінці не буде.
		. ' ' . __( 'Досвід, спеціалізація та запис на заняття онлайн.', 'freeride-core' );
}

/**
 * Запасний опис. Головну й архів курсів Yoast питає не за записом,
 * тому їх ловимо за типом сторінки.
 */
add_filter( 'wpseo_metadesc', static function ( $desc ) {
	if ( is_string( $desc ) && '' !== trim( $desc ) ) {
		return $desc;   // Поле заповнене в адмінці — не чіпаємо.
	}

	if ( is_front_page() ) {
		// Опис головної довго лишався той самий, що й на старому сайті:
		// він уже був у видачі, і сеошник просив його не міняти. У
		// таблиці від 10.12.2026 він сам прислав новий — тобто те
		// прохання знято ним же, і старий тут лишається тільки для
		// англійської, де нового немає.
		$sheet = fr_seo_sheet_on() ? (string) ( fr_seo_sheet()['home']['desc'] ?? '' ) : '';

		return $sheet ?: __( 'Мотошкола в Києві FreeRide - якісне навчання на права кат. А ☎+38 (099) 757-99-57', 'freeride-core' );
	}
	if ( is_post_type_archive( FR_COURSE ) ) {
		$sheet = fr_seo_sheet_on() ? (string) ( fr_seo_sheet()['motocourses']['desc'] ?? '' ) : '';

		return $sheet ?: __( 'Курси мотошколи FreeRide у Києві: чотири програми від майданчика до міського руху, від 5 до 20 годин практики. Мотоцикл і екіпірування входять у ціну.', 'freeride-core' );
	}
	if ( is_singular( FR_COURSE ) ) {
		$id = (int) get_the_ID();

		return fr_seo_sheet_for( $id, 'desc' ) ?: fr_seo_course_desc( $id );
	}
	if ( is_singular( FR_MATE ) ) {
		return fr_seo_mate_desc( (int) get_the_ID() );
	}
	if ( is_page() ) {
		return fr_seo_page_desc()[ fr_seo_uk_slug( (int) get_the_ID() ) ] ?? $desc;
	}

	return $desc;
}, 10, 1 );

/**
 * Той самий опис — у соцмережі. Без цього месенджер показує або
 * початок тексту сторінки, або нічого.
 */
add_filter( 'wpseo_opengraph_desc', static function ( $desc ) {
	return is_string( $desc ) && '' !== trim( $desc )
		? $desc
		: (string) apply_filters( 'wpseo_metadesc', '' );
}, 10, 1 );

add_filter( 'wpseo_twitter_description', static function ( $desc ) {
	return is_string( $desc ) && '' !== trim( $desc )
		? $desc
		: (string) apply_filters( 'wpseo_metadesc', '' );
}, 10, 1 );

/* ------------------------------------------------------------------ *
 *  Заголовки курсів та інструкторів
 * ------------------------------------------------------------------ */

/**
 * Шаблон Yoast тут не витягує: «Початківець | FreeRide — мотошкола»
 * нічого не каже ні людині, ні пошуку, а дописати в шаблон години й
 * ціну однаково для всіх не вийде — пробний урок не курс, і «Повний
 * курс» уже містить слово «курс».
 *
 * Тому складаємо самі, але лише коли поле заголовка в Yoast порожнє:
 * якщо сеошник щось прописав руками, його слово головне.
 */
function fr_seo_course_title( int $id ): string {
	$name  = get_the_title( $id );
	$hours = fr_course_hours( $id );
	$price = fr_price_due( (int) get_field( 'price', $id ), $id );
	$money = $price ? fr_seo_money( $price ) . ' ' . __( 'грн', 'freeride-core' ) : '';

	if ( 'TRIAL' === (string) get_field( 'code', $id ) ) {
		/* translators: %s — назва пробного уроку. */
		return trim( sprintf( __( '%s на мотоциклі в Києві', 'freeride-core' ), $name )
			. ( $money ? ' — ' . $money : '' ) ) . ' | FreeRide';
	}

	// «Повний курс» уже зі словом «курс» — удруге його не треба.
	// Слово для перевірки перекладається разом із шаблоном: англійською
	// це «course», і «Full course» так само не треба подвоювати.
	$word = __( 'курс', 'freeride-core' );
	/* translators: %s — назва курсу. */
	$head = false !== mb_stripos( $name, $word ) ? $name : sprintf( __( 'Курс «%s»', 'freeride-core' ), $name );

	$tail = array_filter( [
		$hours ? $hours . ' ' . fr_seo_hours_word( $hours ) : '',
		$money,
	] );

	return $head . ( $tail ? ' — ' . implode( ', ', $tail ) : '' ) . ' | FreeRide';
}

function fr_seo_mate_title( int $id ): string {
	// Коротка назва бренду навмисно: «Костянтин Колот — засновник
	// і головний інструктор | Мотошкола FreeRide» — це 70 символів,
	// а Google показує близько шістдесяти.
	return get_the_title( $id ) . ' — ' . fr_seo_role( $id ) . ' | FreeRide';
}

/**
 * Наш заголовок або порожній рядок, якщо для цієї сторінки нам
 * немає чого додати до того, що вже склав Yoast.
 */
function fr_seo_auto_title(): string {
	$id = (int) get_the_ID();

	// Головна — статична сторінка, тож Yoast бере шаблон сторінки, а не
	// «title-home-wpseo» з налаштувань. Виходило «Головна | FreeRide —
	// мотошкола»: слово, яке нічого не означає, на найважливішій адресі.
	if ( is_front_page() ) {
		$sheet = fr_seo_sheet_on() ? (string) ( fr_seo_sheet()['home']['title'] ?? '' ) : '';

		return $sheet ?: __( 'Мотошкола FreeRide у Києві — навчання на категорію А', 'freeride-core' );
	}

	if ( $id && is_singular( FR_COURSE ) ) {
		return fr_seo_sheet_for( $id, 'title' ) ?: fr_seo_course_title( $id );
	}
	if ( $id && is_singular( FR_MATE ) ) {
		return fr_seo_mate_title( $id );
	}

	// «Контакти FreeRide | FreeRide — мотошкола»: назва сайту вдруге
	// зʼїдає ті 60 символів, які показує Google. Коли бренд уже є
	// в назві сторінки, дописуємо замість нього те, чого бракує.
	if ( $id && is_page() && false !== mb_stripos( (string) get_the_title( $id ), 'FreeRide' ) ) {
		/* translators: %s — назва сторінки, у якій уже є слово FreeRide. */
		return sprintf( __( '%s — мотошкола у Києві', 'freeride-core' ), get_the_title( $id ) );
	}

	return '';
}

/**
 * Заголовок у пошуку й заголовок у соцмережах — у Yoast це два різні
 * поля з двома різними шаблонами. Без другого месенджер показував би
 * «Марія | FreeRide — мотошкола» там, де має бути посада.
 *
 * У кожного своє поле для ручного перекриття, тому перевіряємо їх
 * окремо: прописане в адмінці завжди головніше за код.
 */
foreach ( [
	'wpseo_title'             => '_yoast_wpseo_title',
	'wpseo_opengraph_title'   => '_yoast_wpseo_opengraph-title',
	'wpseo_twitter_title'     => '_yoast_wpseo_twitter-title',
] as $fr_hook => $fr_meta ) {
	add_filter( $fr_hook, static function ( $title ) use ( $fr_meta ) {
		$id = (int) get_the_ID();
		if ( $id && '' !== trim( (string) get_post_meta( $id, $fr_meta, true ) ) ) {
			return $title;
		}
		return fr_seo_auto_title() ?: $title;
	}, 10, 1 );
}
unset( $fr_hook, $fr_meta );

/* ------------------------------------------------------------------ *
 *  Налаштування Yoast іншою мовою
 * ------------------------------------------------------------------ */

/**
 * Налаштування Yoast одні на весь сайт, а тексти в них видимі: назва
 * архіву курсів, хлібні крихти, назва організації в розмітці. Без
 * перекладу англійська сторінка показувала «Головна › Курси».
 *
 * Перекладаємо лише те, що сід сам і поставив: якщо сеошник змінив
 * значення в адмінці, воно вже не наше — лишаємо як є. І лише на
 * фронті, щоб у полях адмінки стояв той самий текст, який там ввели.
 *
 * @return array<string, string> ключ налаштування → наш типовий текст.
 */
function fr_seo_yoast_defaults(): array {
	return [
		'title-ptarchive-fr_course'        => 'Мотокурси в Києві на категорії А та А1 | FreeRide',
		'social-title-ptarchive-fr_course' => 'Курси мотошколи FreeRide',
		'bctitle-ptarchive-fr_course'     => 'Курси',
		'breadcrumbs-home'                => 'Головна',
		'breadcrumbs-404crumb'            => 'Помилка 404: сторінку не знайдено',
		'breadcrumbs-archiveprefix'       => 'Архів',
		'breadcrumbs-searchprefix'        => 'Результати пошуку для',
		'company_name'                    => 'Мотошкола FreeRide',
	];
}

/** Переклади тих самих рядків. Окремо, щоб make-pot їх побачив. */
function fr_seo_yoast_translated(): array {
	return [
		'title-ptarchive-fr_course'        => __( 'Мотокурси в Києві на категорії А та А1 | FreeRide', 'freeride-core' ),
		'social-title-ptarchive-fr_course' => __( 'Курси мотошколи FreeRide', 'freeride-core' ),
		'bctitle-ptarchive-fr_course'     => __( 'Курси', 'freeride-core' ),
		'breadcrumbs-home'                => __( 'Головна', 'freeride-core' ),
		'breadcrumbs-404crumb'            => __( 'Помилка 404: сторінку не знайдено', 'freeride-core' ),
		'breadcrumbs-archiveprefix'       => __( 'Архів', 'freeride-core' ),
		'breadcrumbs-searchprefix'        => __( 'Результати пошуку для', 'freeride-core' ),
		'company_name'                    => __( 'Мотошкола FreeRide', 'freeride-core' ),
	];
}

add_filter( 'option_wpseo_titles', static function ( $value ) {
	if ( ! is_array( $value ) || is_admin() || str_starts_with( get_locale(), 'uk' ) ) {
		return $value;
	}
	$defaults = fr_seo_yoast_defaults();
	$ours     = fr_seo_yoast_translated();
	foreach ( $defaults as $key => $default ) {
		if ( ( $value[ $key ] ?? '' ) === $default ) {
			$value[ $key ] = $ours[ $key ];
		}
	}

	return $value;
}, 10, 1 );
