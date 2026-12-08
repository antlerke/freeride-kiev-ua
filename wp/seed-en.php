<?php
/**
 * Англійська версія сайту. Запускається ПІСЛЯ seed.php.
 *
 * Запуск:  ./seed.sh  (сам викликає цей файл третім)
 *
 * Українська лишається оригіналом: тут тільки переклади й звʼязки
 * між ними. Якщо якоїсь сторінки тут немає — Polylang просто не
 * покаже її в перемикачі, а не зламає сайт.
 *
 * Слаги англійських сторінок власні, не транслітерація українських:
 * Polylang безкоштовної версії вимагає унікальний слаг на весь сайт,
 * та й /en/contacts/ читається краще, ніж /en/kontakty/.
 *
 * Ідемпотентний, як і решта сидів.
 */

// Без declare(strict_types): wp eval-file виконує файл через eval().

if ( ! function_exists( 'pll_set_post_language' ) ) {
	WP_CLI::error( 'Polylang не активний. Спершу ./init.sh' );
}

/**
 * Англійський двійник українського запису.
 *
 * Знаходить оригінал за слагом, створює або оновлює переклад і
 * звʼязує їх. Обкладинку й порядок копіюємо явно: автоматична
 * синхронізація Polylang працює лише на збереженні з адмінки.
 */
function fr_en_twin( string $type, string $uk_slug, string $en_slug, array $data ): int {
	$uk = get_posts( [
		'post_type'   => $type,
		'name'        => $uk_slug,
		'post_status' => [ 'publish', 'draft', 'pending' ],
		'numberposts' => 1,
	] );
	if ( ! $uk ) {
		WP_CLI::error( $type . ' ' . $uk_slug . ': українського оригіналу немає' );
	}
	$uk_id = (int) $uk[0]->ID;

	$found = get_posts( [
		'post_type'   => $type,
		'name'        => $en_slug,
		'post_status' => [ 'publish', 'draft', 'pending' ],
		'numberposts' => 1,
	] );

	$base = [
		'post_type'    => $type,
		'post_name'    => $en_slug,
		'post_status'  => get_post_status( $uk_id ),
		'menu_order'   => (int) get_post_field( 'menu_order', $uk_id ),
		'post_content' => '',
	];
	if ( $found ) {
		$base['ID'] = (int) $found[0]->ID;
		$en_id = wp_update_post( array_merge( $base, $data ), true );
	} else {
		$en_id = wp_insert_post( array_merge( $base, $data ), true );
	}
	if ( is_wp_error( $en_id ) ) {
		WP_CLI::error( $en_slug . ': ' . $en_id->get_error_message() );
	}
	$en_id = (int) $en_id;

	pll_set_post_language( $en_id, 'en' );
	pll_save_post_translations( [ 'uk' => $uk_id, 'en' => $en_id ] );

	$thumb = (int) get_post_thumbnail_id( $uk_id );
	if ( $thumb ) {
		set_post_thumbnail( $en_id, $thumb );
	}
	$tpl = (string) get_post_meta( $uk_id, '_wp_page_template', true );
	if ( $tpl ) {
		update_post_meta( $en_id, '_wp_page_template', $tpl );
	}

	return $en_id;
}

/** Копіює поле-картинку з оригіналу: зображення в обох мовах ті самі. */
function fr_en_copy_media( int $uk_id, int $en_id, array $fields ): void {
	foreach ( $fields as $f ) {
		$v = get_field( $f, $uk_id, false );
		if ( $v ) {
			update_field( $f, $v, $en_id );
		}
	}
}

// ── Сторінки ────────────────────────────────────────────────────────
// Слаг головної ніде не видно — вона живе за адресою /en/, — тому
// йому досить бути унікальним.
$pages = [
	'home'                      => [ 'home-en',           'Home' ],
	'pro-nas'                   => [ 'about',             'About us' ],
	'komanda'                   => [ 'team',              'Team' ],
	'otzyvy'                    => [ 'reviews',           'Reviews' ],
	'galereya'                  => [ 'gallery',           'Gallery' ],
	'kalkulyator'               => [ 'calculator',        'Course calculator' ],
	'podbor-motoczikla'         => [ 'choosing-a-bike',   'Choosing a motorcycle' ],
	'sertifikat'                => [ 'gift-certificate',  'Gift certificate' ],
	'kontakty'                  => [ 'contacts',          'FreeRide contacts' ],
	'zapys'                     => [ 'booking',           'Book a lesson' ],
	'polityka-konfidencijnosti' => [ 'privacy-policy',    'Privacy policy' ],
];
$excerpts = [
	'kontakty' => 'Get in touch to ask a question, choose a course or book your first lesson.',
	'zapys'    => 'Pick a free hour — your instructor will be waiting at the training ground.',
];

$en_pages = [];
foreach ( $pages as $uk_slug => [ $en_slug, $title ] ) {
	$en_pages[ $uk_slug ] = fr_en_twin( 'page', $uk_slug, $en_slug, [
		'post_title'   => $title,
		'post_excerpt' => $excerpts[ $uk_slug ] ?? '',
	] );
	WP_CLI::log( sprintf( '  сторінка %-24s → /en/%s/', $title, $en_slug ) );
}

// ── Курси ───────────────────────────────────────────────────────────
// Ціна, склад годин, категорії та звʼязок із послугою CRM не
// перекладаються — їх копіюємо з оригіналу. Так прайс лишається в
// одному місці: змінили українською, англійська підхопила сама.
$copy_raw = [
	'code', 'legacy', 'icon', 'field_fr_price', 'docs', 'in_calculator', 'mix',
	'video_url', 'video_poster', 'video_length', 'field_fr_fimg',
];

$courses_en = [
	'gorod' => [
		'slug'  => 'starter',
		'title' => 'Beginner',
		'summary' => 'First skills, basic control, confidence on the training ground.',
		'includes' => [
			'5 one-to-one lessons of 60 minutes',
			'Exam exercises and correction of mistakes',
			'Preparation for category A',
			'Category A paperwork included',
		],
		'kicker' => 'Course · First level',
		'facts'  => [
			[ 'icon' => 'i-cone', 'title' => 'Training ground', 'text' => 'no city riding yet' ],
			[ 'icon' => 'i-id',   'title' => 'Preparation',     'text' => 'for category A' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'First skills',     'text' => 'Seating, balance, moving off and braking without fear.' ],
			[ 'icon' => 'i-cone',   'title' => 'Exam exercises',   'text' => 'The same ones you will face at the test centre.' ],
			[ 'icon' => 'i-shield', 'title' => 'A safe setting',   'text' => 'A closed training ground; the bike and the gear are ours.' ],
		],
		'mix_result' => 'Confident control of the motorcycle on the training ground and readiness for the test.',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'Basic motorcycle control' ],
			[ 'icon' => 'i-cone',   'title' => 'Exam exercises practised' ],
			[ 'icon' => 'i-id',     'title' => 'Preparation for category A' ],
		],
		'final' => 'Start with a trial lesson — and find out whether this is for you at all.',
	],
	'intensiv' => [
		'slug'  => 'control',
		'title' => 'Intensive',
		'summary' => 'Confident handling and full control of the motorcycle on the training ground.',
		'includes' => [
			'10 one-to-one lessons of 60 minutes',
			'The full set of control exercises',
			'Emergency braking and manoeuvring',
			'Category A paperwork included',
		],
		'kicker' => 'Course · Control',
		'facts'  => [
			[ 'icon' => 'i-gauge', 'title' => 'Control',     'text' => 'in any situation' ],
			[ 'icon' => 'i-id',    'title' => 'Preparation', 'text' => 'for category A' ],
		],
		'why' => [
			[ 'icon' => 'i-gauge',  'title' => 'Twice the practice',      'text' => 'Ten hours instead of five — the skills have time to settle.' ],
			[ 'icon' => 'i-target', 'title' => 'Emergency braking',       'text' => 'The thing that saves lives in the city most often.' ],
			[ 'icon' => 'i-shield', 'title' => 'The full set of drills',  'text' => 'Manoeuvring, countersteering, working with balance.' ],
		],
		'mix_result' => 'Confident handling and control of the motorcycle at any speed the training ground allows.',
		'results' => [
			[ 'icon' => 'i-gauge',  'title' => 'Confident motorcycle control' ],
			[ 'icon' => 'i-target', 'title' => 'Emergency actions on autopilot' ],
			[ 'icon' => 'i-id',     'title' => 'Preparation for category A' ],
		],
		'final' => 'Not sure ten hours will be enough? Start with a trial lesson.',
	],
	'bazovyj' => [
		'slug'  => 'street',
		'title' => 'Basic',
		'summary' => 'The training ground plus a first ride in real city traffic.',
		'includes' => [
			'13 lessons on a small-capacity motorcycle',
			'1 lesson on a big motorcycle',
			'1 ride into the city with an instructor',
			'Category A paperwork included',
		],
		'kicker' => 'Course · City',
		'facts'  => [
			[ 'icon' => 'i-road', 'title' => 'City',        'text' => 'first ride in traffic' ],
			[ 'icon' => 'i-id',   'title' => 'Preparation', 'text' => 'for category A' ],
		],
		'why' => [
			[ 'icon' => 'i-road',   'title' => 'Out into real traffic', 'text' => 'A first ride into the city with the instructor alongside.' ],
			[ 'icon' => 'i-moto',   'title' => 'A bigger machine',      'text' => 'An hour on a heavier motorcycle — to feel the difference.' ],
			[ 'icon' => 'i-target', 'title' => 'The whole ground',      'text' => 'Thirteen hours of exercises before you ride out.' ],
		],
		'mix_result' => 'Readiness to ride into the city on your own and to feel calm there.',
		'results' => [
			[ 'icon' => 'i-city',   'title' => 'Ready for the city' ],
			[ 'icon' => 'i-helmet', 'title' => 'Confidence on a big motorcycle' ],
			[ 'icon' => 'i-id',     'title' => 'Preparation for category A' ],
		],
		'final' => 'Book a trial lesson and start with your first confident metre.',
	],
	'polnyj-kurs' => [
		'slug'  => 'advanced',
		'title' => 'Full course',
		'summary' => 'The whole programme: training ground, scooter, big motorcycle and city.',
		'includes' => [
			'13 lessons on a small-capacity motorcycle',
			'2 lessons on a scooter',
			'1 lesson on a big motorcycle',
			'4 rides into the city',
			'Category A and A1 paperwork included',
		],
		'kicker' => 'Course · Full level',
		'facts'  => [
			[ 'icon' => 'i-road', 'title' => 'City',        'text' => '+ hazard avoidance' ],
			[ 'icon' => 'i-id',   'title' => 'Preparation', 'text' => 'for categories A and A1' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'All-round skills',      'text' => 'Confident handling and complex manoeuvres on a motorcycle.' ],
			[ 'icon' => 'i-city',   'title' => 'Four rides in the city','text' => 'Real traffic, real routes and decisions under pressure.' ],
			[ 'icon' => 'i-scooter','title' => 'Scooter and category A1','text' => 'A separate block of training on light machines.' ],
			[ 'icon' => 'i-medal',  'title' => 'FreeRide certificate',  'text' => 'A final assessment against the Rider Card criteria.' ],
		],
		'mix_result' => 'Confident control of a motorcycle and a scooter in any conditions — on the training ground, in the city and on the open road.',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'The highest confidence on a motorcycle' ],
			[ 'icon' => 'i-city',   'title' => 'Ready for the city' ],
			[ 'icon' => 'i-id',     'title' => 'Preparation for categories A and A1' ],
			[ 'icon' => 'i-medal',  'title' => 'FreeRide certificate' ],
		],
		'final' => 'Ready for the full level? Start with a trial lesson.',
	],
	'probnyj' => [
		'slug'  => 'trial',
		'title' => 'Trial lesson',
		'summary' => 'One hour with an instructor, to find out whether this is for you at all.',
		'includes' => [
			'60 minutes with an instructor',
			'The motorcycle and the gear are ours',
			'A skills assessment and advice on where to start',
		],
		'kicker' => 'A single lesson',
		'facts'  => [
			[ 'icon' => 'i-helmet', 'title' => 'Everything is ours', 'text' => 'motorcycle and gear' ],
			[ 'icon' => 'i-people', 'title' => 'No experience',      'text' => 'you can start from zero' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'No commitment',      'text' => 'Try it and decide whether it is for you at all.' ],
			[ 'icon' => 'i-people', 'title' => 'A skills assessment','text' => 'The instructor will tell you which programme to start with.' ],
		],
		'mix_result' => '',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'A first feel of the motorcycle' ],
			[ 'icon' => 'i-target', 'title' => 'Advice on the programme' ],
		],
		'final' => 'One hour, after which everything becomes clear.',
	],
];

foreach ( $courses_en as $uk_slug => $d ) {
	$uk = get_posts( [ 'post_type' => 'fr_course', 'name' => $uk_slug, 'numberposts' => 1 ] );
	$uk_id = $uk ? (int) $uk[0]->ID : 0;

	$en_id = fr_en_twin( 'fr_course', $uk_slug, $d['slug'], [
		'post_title'   => $d['title'],
		'post_excerpt' => $d['summary'],
	] );

	foreach ( $copy_raw as $f ) {
		$v = get_field( $f, $uk_id, false );
		if ( null !== $v && '' !== $v ) {
			update_field( $f, $v, $en_id );
		}
	}
	// Послуга в CRM — звичайна мета, не поле ACF.
	$svc = get_post_meta( $uk_id, 'appointer_service', true );
	if ( '' !== $svc ) {
		update_post_meta( $en_id, 'appointer_service', $svc );
	}

	update_field( 'summary',    $d['summary'], $en_id );
	update_field( 'includes',   array_map( static fn( $t ) => [ 'text' => $t ], $d['includes'] ), $en_id );
	update_field( 'kicker',     $d['kicker'], $en_id );
	update_field( 'facts',      $d['facts'], $en_id );
	update_field( 'why',        $d['why'], $en_id );
	update_field( 'mix_result', $d['mix_result'], $en_id );
	update_field( 'results',    $d['results'], $en_id );
	update_field( 'field_fr_ftxt', $d['final'], $en_id );

	WP_CLI::log( sprintf( '  курс %-12s → /en/motocourses/%s/', $d['title'], $d['slug'] ) );
}

// ── Інструктори ─────────────────────────────────────────────────────
// Імена не перекладаються — у них транслітерація, а не переклад.
// Звʼязок із CRM (appointer_id) копіюємо: оцінка учнів одна на людину,
// а не на мову сторінки.
$mates_en = [
	'kostiantyn' => [
		'slug'  => 'kostiantyn-kolot',
		'name'  => 'Kostiantyn Kolot',
		'role'  => 'Founder and head instructor',
		'exp'   => '7+ years of teaching',
		'gen'   => 'Kostiantyn',
		'bio'   => '',
		'tags'  => [],
	],
	'ruslan' => [
		'slug'  => 'ruslan-instructor',
		'name'  => 'Ruslan',
		'role'  => 'Instructor',
		'exp'   => '',
		'gen'   => 'Ruslan',
		'bio'   => "Ruslan is an instructor who combines a calm manner, an eye for detail and a personal approach to every student. He helps you get past your doubts quickly, explains every control in plain words and supports you at each stage of the training.\n\nIn his lessons he pays particular attention to correct riding technique, working with balance, manoeuvring, and the skills you will need both on the training ground and in real traffic. Thanks to his patience and his coaching background in taekwondo and kickboxing, even people who have never sat on a motorcycle make fast progress.",
		'tags'  => [ 'Beginners', 'Riding technique', 'Balance and manoeuvring' ],
	],
];

foreach ( $mates_en as $uk_slug => $d ) {
	$uk = get_posts( [ 'post_type' => 'fr_mate', 'name' => $uk_slug, 'numberposts' => 1 ] );
	if ( ! $uk ) {
		continue;
	}
	$uk_id = (int) $uk[0]->ID;

	$en_id = fr_en_twin( 'fr_mate', $uk_slug, $d['slug'], [
		'post_title'   => $d['name'],
		'post_content' => $d['bio'],
	] );

	update_field( 'role',         $d['role'], $en_id );
	update_field( 'experience',   $d['exp'], $en_id );
	update_field( 'appointer_id', get_field( 'appointer_id', $uk_id, false ), $en_id );
	update_field( 'name_gen',     $d['gen'], $en_id );
	update_field( 'specialties',  array_map( static fn( $t ) => [ 'tag' => $t ], $d['tags'] ), $en_id );

	WP_CLI::log( sprintf( '  інструктор %-18s → /en/instruktor/%s/', $d['name'], $d['slug'] ) );
}

// ── Глобальні поля ──────────────────────────────────────────────────
// «Курси → Ціни» й «Контакти сайту» — налаштування, одні на весь сайт,
// тож копій під кожну мову в них немає. Polylang перекладає такі
// значення рядками; тут ми просто кладемо переклад у його сховище,
// щоб стенд піднімався однаково, а не чекав на ручне заповнення.
//
// Ключ — українське значення, як воно стоїть у полі. Змінили поле —
// додайте сюди новий рядок, інакше англійська сторінка покаже
// українське (і це краще, ніж порожнє місце).
$strings_en = [
	'Малокубатурний мотоцикл' => 'Small-capacity motorcycle',
	'Основи, маневри, контроль, екстрені ситуації.' => 'Basics, manoeuvres, control, emergency situations.',
	'Скутер' => 'Scooter',
	'Окрема підготовка до категорії А1 та реального міста.' => 'Separate preparation for category A1 and for real city riding.',
	'Великий мотоцикл' => 'Big motorcycle',
	'Перехід на важчу техніку під наглядом інструктора.' => 'Moving up to a heavier machine under an instructor’s eye.',
	'Практика в місті' => 'City practice',
	'Реальний трафік, маршрути, прийняття рішень.' => 'Real traffic, real routes, real decisions.',
	'Виїзд у місто' => 'Ride into the city',
	'Практика на скутері' => 'Scooter practice',
	'Категорія А1' => 'Category A1',
	'Додаткова підготовка та документи на категорію А1.' => 'Extra training and the paperwork for category A1.',
	'Лише окремі заняття' => 'Single lessons only',
	'БЕЗ ПАКЕТА' => 'NO PACKAGE',
	'Без пакета: платите тільки за ті заняття, які оберете в кроці 2.' => 'No package: you pay only for the lessons you pick in step 2.',
	'Записатися на заняття' => 'Book a lesson',
	'Програми навчання' => 'Training programmes',
	'Чотири рівні — від перших метрів на майданчику до повного контролю в реальному міському русі. Мотоцикл, екіпірування, інструктор і паливо входять у вартість кожної програми.'
		=> 'Four levels — from your first metres on the training ground to full control in real city traffic. The motorcycle, the gear, the instructor and the fuel are included in the price of every programme.',
	'Оплата частинами' => 'Pay in instalments',
	'Мотошкола в Києві. Вчимо керувати мотоциклом впевнено, безпечно та з задоволенням — від перших метрів на майданчику до реального міського руху.'
		=> 'A motorcycle school in Kyiv. We teach you to ride confidently, safely and with pleasure — from your first metres on the training ground to real city traffic.',
	'Броварський проспект, 15, Київ — майданчик 1А, біля м. Лівобережна'
		=> '15 Brovarskyi Avenue, Kyiv — ground 1A, by Livoberezhna metro station',
	'вул. Братиславська, 52, Київ — сервісний центр МВС, 5-й поверх'
		=> '52 Bratyslavska Street, Kyiv — Ministry of Internal Affairs service centre, 5th floor',
	'Київ, Броварський проспект, 15 — майданчик 1А' => '15 Brovarskyi Avenue, Kyiv — ground 1A',
	'Вівторок – неділя, 10:00 – 19:00' => 'Tuesday to Sunday, 10:00 – 19:00',
	'Вівторок, четвер, субота, неділя, 11:00 – 17:00' => 'Tuesday, Thursday, Saturday and Sunday, 11:00 – 17:00',
	'і теорія, і практика на місці; схему проїзду надсилаємо після запису'
		=> 'both theory and practice on site; we send directions once you have booked',
];

if ( class_exists( 'PLL_MO' ) ) {
	$mo = new PLL_MO();
	$mo->import_from_db( PLL()->model->get_language( 'en' ) );

	// Реєструємо тут-таки: сид ганяють через wp-cli, а реєстрація в
	// плагіні ввімкнена лише в адмінці. Без неї рядок перекладеться,
	// але не зʼявиться у списку, і замовник його не знайде.
	$known = fr_translatable_strings();
	foreach ( $known as $name => $value ) {
		pll_register_string( $name, $value, FR_STR_GROUP, mb_strlen( $value ) > 80 );
	}

	$done = 0;
	$miss = [];
	foreach ( array_unique( array_values( $known ) ) as $value ) {
		if ( isset( $strings_en[ $value ] ) ) {
			$mo->add_entry( $mo->make_entry( $value, $strings_en[ $value ] ) );
			$done++;
		} else {
			$miss[] = $value;
		}
	}
	$mo->export_to_db( PLL()->model->get_language( 'en' ) );

	WP_CLI::log( '  глобальні рядки: перекладено ' . $done );
	foreach ( $miss as $m ) {
		WP_CLI::warning( 'без перекладу: ' . mb_substr( $m, 0, 60 ) );
	}
}

// ── Меню ────────────────────────────────────────────────────────────
// Polylang тримає по меню на мову й запамʼятовує, яке з них стоїть
// у якій позиції теми: nav_menus[тема][позиція][мова].
$archive_en = trailingslashit( pll_home_url( 'en' ) ) . 'motocourses/';

$menus_en = [
	'primary' => [
		'name'  => 'Main menu',
		'items' => [
			[ 'Training',    $archive_en ],
			[ 'Calculator',  get_permalink( $en_pages['kalkulyator'] ) ],
			[ 'Reviews',     get_permalink( $en_pages['otzyvy'] ) ],
			[ 'About us',    get_permalink( $en_pages['pro-nas'] ) ],
			[ 'Gallery',     get_permalink( $en_pages['galereya'] ) ],
			[ 'Contact',     get_permalink( $en_pages['kontakty'] ) ],
		],
	],
	'footer' => [
		'name'  => 'Footer menu',
		'items' => [
			[ 'All courses and prices', $archive_en ],
			[ 'Course calculator',      get_permalink( $en_pages['kalkulyator'] ) ],
			[ 'Reviews',                get_permalink( $en_pages['otzyvy'] ) ],
			[ 'Team',                   get_permalink( $en_pages['komanda'] ) ],
			[ 'Gift certificate',       get_permalink( $en_pages['sertifikat'] ) ],
			[ 'Choosing a motorcycle',  get_permalink( $en_pages['podbor-motoczikla'] ) ],
		],
	],
];

$theme   = get_option( 'stylesheet' );
$o       = PLL()->options;
$nav     = (array) $o['nav_menus'];
$uk_locs = (array) get_theme_mod( 'nav_menu_locations', [] );

foreach ( $menus_en as $loc => $m ) {
	$menu = wp_get_nav_menu_object( $m['name'] );
	if ( ! $menu ) {
		$menu_id = (int) wp_create_nav_menu( $m['name'] );
	} else {
		$menu_id = (int) $menu->term_id;
		foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $it ) {
			wp_delete_post( $it->ID, true );
		}
	}
	pll_set_term_language( $menu_id, 'en' );

	foreach ( $m['items'] as $i => [ $title, $url ] ) {
		wp_update_nav_menu_item( $menu_id, 0, [
			'menu-item-title'    => $title,
			'menu-item-url'      => $url,
			'menu-item-status'   => 'publish',
			'menu-item-position' => $i + 1,
		] );
	}

	$nav[ $theme ][ $loc ]['uk'] = (int) ( $uk_locs[ $loc ] ?? 0 );
	$nav[ $theme ][ $loc ]['en'] = $menu_id;
	WP_CLI::log( sprintf( '  меню %-12s → %s', $loc, $m['name'] ) );
}

$o['nav_menus'] = $nav;
$o->save();

WP_CLI::success( 'Англійські сторінки створено.' );
