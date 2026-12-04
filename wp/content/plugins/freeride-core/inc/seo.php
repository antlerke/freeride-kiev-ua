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
		return $id ? fr_seo_money( (int) get_field( 'price', $id ) ) : '';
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
	$price = (int) get_field( 'price', $id );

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
		$node['offers'] = [ [
			'@type'         => 'Offer',
			'price'         => (string) $price,
			'priceCurrency' => 'UAH',
			'category'      => 'Paid',
			'availability'  => 'https://schema.org/InStock',
			'url'           => get_permalink( $id ),
		] ];
	}

	$graph[] = $node;
	return $graph;
}, 10, 2 );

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
		'pro-nas' => 'Мотошкола, яка вчить керувати свідомо: методика, інструктори-практики і власний майданчик у Києві. Про засновника, підхід до навчання та мотопарк FreeRide.',
		'komanda' => 'Інструктори мотошколи FreeRide: хто навчає, скільки років практики та на чому спеціалізується кожен. У кожного — сторінка з відгуками учнів.',
		'otzyvy' => 'Відгуки учнів мотошколи FreeRide: відео й текстові історії за кожним курсом — від пробного уроку до повної програми.',
		'galereya' => 'Фото й відео мотошколи FreeRide у Києві: заняття на майданчику, міські виїзди, події та життя школи.',
		'kalkulyator' => 'Порахуйте вартість навчання в мотошколі FreeRide: оберіть курс, додайте окремі заняття й документи — калькулятор покаже підсумок і економію.',
		'podbor-motoczikla' => 'Підбір мотоцикла в Києві під ваш бюджет і зріст: перевірка документів, діагностика технічного стану, торг із продавцем і детальний звіт.',
		'sertifikat' => 'Подарунковий сертифікат мотошколи FreeRide: пробний урок або цілий курс. Діє 12 місяців, доставка в день замовлення.',
		// Без орієнтира на метро: майданчиків два й вони міняються за
		// сезоном, а опис у видачі живе довше за сезон.
		'kontakty' => 'Контакти мотошколи FreeRide у Києві: +38 (099) 757-99-57, freerideshkola@gmail.com. Літній майданчик і зимовий клас, графік і карти проїзду.',
		'zapys' => 'Запис на заняття в мотошколі FreeRide онлайн: оберіть вільну годину й інструктора. Передоплати немає — оплата на місці.',
		'polityka-konfidencijnosti' => 'Як мотошкола FreeRide збирає, зберігає та використовує персональні дані відвідувачів сайту й учнів.',
	];
}

/**
 * Ціна для заголовка й опису. Навмисно не `number_format_i18n`: в
 * українській локалі WordPress розділник тисяч — `&nbsp;`, тобто
 * HTML-сутність усередині meta. Браузер і Google її розберуть,
 * а сліпуватий збирач посилань у месенджері покаже «32&nbsp;200».
 */
function fr_seo_money( int $price ): string {
	return number_format( $price, 0, ',', ' ' );
}

/** 1 година, 2–4 години, 5 і більше — годин. Плюс 11–14, які виняток. */
function fr_seo_hours_word( int $n ): string {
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
	$price   = (int) get_field( 'price', $id );

	$bits = [];
	if ( '' !== $summary ) {
		$bits[] = rtrim( $summary, '.' ) . '.';
	}
	if ( $hours ) {
		$bits[] = $hours . ' ' . fr_seo_hours_word( $hours ) . ' практики'
			. ( $price ? ', ' . fr_seo_money( $price ) . ' грн' : '' ) . '.';
	}
	$bits[] = 'Мотошкола FreeRide у Києві.';

	return implode( ' ', $bits );
}

/**
 * Посада з малої літери: вона йде всередину речення. lcfirst тут не
 * годиться — він байтовий, а «Г» у UTF-8 займає два байти.
 */
function fr_seo_role( int $id ): string {
	$role = trim( (string) get_field( 'role', $id ) );
	if ( '' === $role ) {
		return 'інструктор';
	}
	return mb_strtolower( mb_substr( $role, 0, 1 ) ) . mb_substr( $role, 1 );
}

/** Опис інструктора — теж із полів: посада й досвід. */
function fr_seo_mate_desc( int $id ): string {
	$exp = trim( (string) get_field( 'experience', $id ) );

	return get_the_title( $id ) . ', ' . fr_seo_role( $id ) . ' у мотошколі FreeRide.'
		. ( '' !== $exp ? ' ' . rtrim( $exp, '.' ) . '.' : '' )
		// Не «відгуки учнів»: у нового інструктора їх ще немає,
		// і опис обіцяв би те, чого на сторінці не буде.
		. ' Досвід, спеціалізація та запис на заняття онлайн.';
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
		return 'Мотошкола FreeRide у Києві: навчання керуванню мотоциклом від майданчика до реального міського руху. Чотири програми, мотоцикл і екіпірування наші.';
	}
	if ( is_post_type_archive( FR_COURSE ) ) {
		return 'Курси мотошколи FreeRide у Києві: чотири програми від майданчика до міського руху, від 5 до 20 годин практики. Мотоцикл і екіпірування входять у ціну.';
	}
	if ( is_singular( FR_COURSE ) ) {
		return fr_seo_course_desc( (int) get_the_ID() );
	}
	if ( is_singular( FR_MATE ) ) {
		return fr_seo_mate_desc( (int) get_the_ID() );
	}
	if ( is_page() ) {
		$slug = (string) get_post_field( 'post_name', (int) get_the_ID() );
		return fr_seo_page_desc()[ $slug ] ?? $desc;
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
	$price = (int) get_field( 'price', $id );
	$money = $price ? fr_seo_money( $price ) . ' грн' : '';

	if ( 'TRIAL' === (string) get_field( 'code', $id ) ) {
		return trim( $name . ' на мотоциклі в Києві'
			. ( $money ? ' — ' . $money : '' ) ) . ' | FreeRide';
	}

	// «Повний курс» уже зі словом «курс» — удруге його не треба.
	$head = false !== mb_stripos( $name, 'курс' ) ? $name : 'Курс «' . $name . '»';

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
		return 'Мотошкола FreeRide у Києві — навчання на категорію А';
	}

	if ( $id && is_singular( FR_COURSE ) ) {
		return fr_seo_course_title( $id );
	}
	if ( $id && is_singular( FR_MATE ) ) {
		return fr_seo_mate_title( $id );
	}

	// «Контакти FreeRide | FreeRide — мотошкола»: назва сайту вдруге
	// зʼїдає ті 60 символів, які показує Google. Коли бренд уже є
	// в назві сторінки, дописуємо замість нього те, чого бракує.
	if ( $id && is_page() && false !== mb_stripos( (string) get_the_title( $id ), 'FreeRide' ) ) {
		return get_the_title( $id ) . ' — мотошкола у Києві';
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
