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

// Та сама засувка, що й в українському сіді: англійські сторінки
// редагуються нарівні з українськими, і стежити за тим, щоб версії не
// розʼїхалися, — робота контент-менеджера, а не скрипта.
fr_seed_guard_on();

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
		'post_status' => FR_SEED_LOOKUP_STATUS,
		'numberposts' => 1,
	] );
	if ( ! $uk ) {
		WP_CLI::error( $type . ' ' . $uk_slug . ': українського оригіналу немає' );
	}
	$uk_id = (int) $uk[0]->ID;

	// Двійника шукаємо за звʼязком Polylang, а не за слагом: слаг може
	// змінитися — у курсів він мусить дорівнювати адресі зі старого
	// сайту, — і пошук за слагом тоді нічого не знаходить, а сід
	// створює другу англійську сторінку замість перейменування першої.
	$linked = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $uk_id, 'en' ) : 0;
	if ( $linked && get_post( $linked ) ) {
		$found = [ get_post( $linked ) ];
	} else {
		$found = get_posts( [
			'post_type'   => $type,
			'name'        => $en_slug,
			'post_status' => FR_SEED_LOOKUP_STATUS,
			'numberposts' => 1,
		] );
	}

	$base = [
		'post_type'   => $type,
		'post_name'   => $en_slug,
		'post_status' => get_post_status( $uk_id ),
		'menu_order'  => (int) get_post_field( 'menu_order', $uk_id ),
	];
	if ( $found ) {
		$base['ID'] = (int) $found[0]->ID;
		$en_id = wp_update_post( array_merge( $base, $data ), true );
	} else {
		// Вміст порожній лише в нового двійника: сторінки малюються
		// з полів. У старого не чіпаємо — інакше кожен прогін
		// стирав би текст політики конфіденційності.
		$base['post_content'] = '';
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
	'home'                     => [ 'home-en',             'Home' ],
	'pro-nas'                  => [ 'about',               'About us' ],
	'komanda'                  => [ 'team',                'Team' ],
	'otzyvy'                   => [ 'reviews',             'FreeRide reviews' ],
	'galereya'                 => [ 'gallery',             'FreeRide media' ],
	'kalkulyator'              => [ 'calculator',          'Course calculator' ],
	'podbor-motoczikla'        => [ 'motorcycle-selection','Choosing a motorcycle' ],
	'sertifikat'               => [ 'gift-certificate',    'Gift certificate' ],
	'kontakty'                 => [ 'contacts',            'FreeRide contacts' ],
	'zapys'                    => [ 'booking',             'Book a lesson' ],
	'polityka-konfidencijnosti'=> [ 'privacy-policy',      'Privacy policy' ],
];
$excerpts = [
	'pro-nas'           => 'A school that teaches riding with awareness: from the first metres on the training ground to confident city traffic.',
	'otzyvy'            => 'What the people who have already ridden their first kilometres with us have to say.',
	'galereya'          => 'Training, events, people and motorcycles — life at our school in photos and video.',
	'sertifikat'        => 'A present to remember: a first lesson or a whole course at the motorcycle school. The certificate comes in an envelope, delivered the same day.',
	'podbor-motoczikla' => 'We will find a motorcycle for your budget and height, check the paperwork, run a diagnostic and bargain with the seller.',
	'kontakty'          => 'Get in touch to ask a question, choose a course or book your first lesson.',
	'zapys'             => 'Pick a free hour — your instructor will be waiting at the training ground.',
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
	'code', 'legacy', 'icon', 'field_fr_price', 'hourly', 'docs', 'in_calculator', 'kind', 'mix',
	'field_fr_vurl', 'video_poster', 'video_length', 'field_fr_fimg',
];

$courses_en = [
	'gorod' => [
		'slug'  => 'city',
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
		'slug'  => 'intensive',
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
		'slug'  => 'basic-course',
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
		'slug'  => 'full-course',
		'title' => 'Full course',
		'summary' => 'The whole course: training ground, scooter, big motorcycle and city.',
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
	// Ключ — слаг українського курсу, а він тепер scooter: саме за
	// ним сид шукає оригінал, до якого чіпляє англійського двійника.
	'scooter' => [
		// Не `scooter`: ця адреса дісталася українській сторінці, бо на
		// старому сайті вона була головною. Сид шукає курс за слагом і
		// без огляду на мову, тож два однакові слаги він сплутав би й
		// переписав англійську сторінку українським текстом. Стара
		// англійська адреса /en/motocourses/scooter/ веде сюди 301-м.
		'slug'  => 'scooter-a1',
		'title' => 'Scooter A1',
		'summary' => 'Learn to ride a scooter with confidence and get ready for the practical test at the MVS service centre.',
		'includes' => [
			'5 one-to-one lessons of 60 minutes',
			'Basic scooter control',
			'Slow-speed manoeuvring and balance',
			'Practice of the test exercises',
			'Analysis and correction of mistakes',
			'School completion documents for category A1 — included',
		],
		'kicker' => 'Preparation for the category A1 test',
		'facts'  => [
			[ 'icon' => 'i-id',   'title' => 'A1 documents', 'text' => 'included in the price' ],
			[ 'icon' => 'i-cert', 'title' => 'The MVS test',  'text' => 'this is what we prepare you for' ],
		],
		'why' => [
			[ 'icon' => 'i-gauge',  'title' => 'Confident control',  'text' => 'Correct seating, balance, smooth starts, manoeuvring and braking.' ],
			[ 'icon' => 'i-cone',   'title' => 'The test exercises', 'text' => 'Focused preparation for the practical test, with mistakes analysed and corrected.' ],
			[ 'icon' => 'i-shield', 'title' => 'A safe place to learn', 'text' => 'A closed training ground; the scooter and the protective gear are ours.' ],
		],
		'mix_result' => 'Confident control of a scooter on the training ground and readiness for the practical test.',
		'results' => [
			[ 'icon' => 'i-scooter', 'title' => 'Confident scooter control on the training ground' ],
			[ 'icon' => 'i-cone',    'title' => 'The test exercises practised' ],
			[ 'icon' => 'i-id',      'title' => 'Preparation for the category A1 test' ],
		],
		'final' => 'An individual approach, professional instructors and systematic training that follows your own level.',
	],
	'povyshenie-kvalifikacii' => [
		// Адреса англійської копії на старому сайті — /en/motocourses/advanced-training/.
		'slug'  => 'advanced-training',
		'title' => 'Advanced Control',
		'summary' => 'Sharpen your riding technique, whatever your experience and however long you have ridden.',
		'includes' => [
			'Assessment of your skills and correction of mistakes',
			'A training programme built for you',
			'Refining your riding technique',
			'Practising what to do in critical situations',
			'Training on your own motorcycle or on one of ours',
		],
		'kicker' => 'Emergency-avoidance training and advanced riding',
		'facts'  => [
			[ 'icon' => 'i-moto',  'title' => 'Your own bike', 'text' => 'or one of ours' ],
			[ 'icon' => 'i-chart', 'title' => 'A programme for you', 'text' => 'built from the assessment' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'The assessment comes first', 'text' => 'We watch how you actually ride and work on what truly needs work, rather than on everything at once.' ],
			[ 'icon' => 'i-gauge',  'title' => 'Any amount of experience', 'text' => 'The programme is built from your own skills, so it works after your first season and after your twentieth.' ],
			[ 'icon' => 'i-shield', 'title' => 'Critical situations', 'text' => 'We practise what happens without warning on the road: emergency braking, swerving around an obstacle, losing grip.' ],
		],
		'results' => [
			[ 'icon' => 'i-gauge',  'title' => 'More precise control' ],
			[ 'icon' => 'i-shield', 'title' => 'Readiness for critical situations' ],
			[ 'icon' => 'i-moto',   'title' => 'Confidence on a heavy machine' ],
			[ 'icon' => 'i-chart',  'title' => 'Progress recorded in your Ride Card' ],
		],
		'final' => 'Not the number of lessons, but the quality of the result.',
		'content' => '<p>Advanced Control is emergency-avoidance training and advanced riding for people who already ride. The programme is built around you: first we look at how you handle the motorcycle, then we work on what actually needs work.</p>'
		           . '<h2>Areas of training</h2>'
		           . '<p>You can pick a particular area, or leave the programme to your instructor.</p>'
		           . '<ul>'
		           . '<li><strong>RIDER ASSESSMENT</strong> — assessing and grading your skills</li>'
		           . '<li><strong>SLOW CONTROL</strong> — slow-speed manoeuvring and balance</li>'
		           . '<li><strong>BRAKING</strong> — braking and swerving around obstacles</li>'
		           . '<li><strong>CORNERING</strong> — corners, countersteering and lines</li>'
		           . '<li><strong>SEASON READY</strong> — getting your skills back after a break</li>'
		           . '<li><strong>BIG BIKE CONTROL</strong> — handling heavy motorcycles</li>'
		           . '<li><strong>TWO-UP RIDING</strong> — riding with a passenger</li>'
		           . '<li><strong>PROFESSIONAL RIDER</strong> — preparing professional motorcycle riders</li>'
		           . '</ul>'
		           . '<p>What you achieve is recorded in your FreeRide Ride Card.</p>',
	],
	'zahysne-vodinnya' => [
		'slug'  => 'urban-defense',
		'title' => 'Urban Defense',
		'summary' => 'This course teaches you not to get into emergencies, rather than how to get out of them.',
		'includes' => [
			'Reading the traffic situation and anticipating danger',
			'Strategic planning of your ride',
			'Choosing a safe speed and lane position',
			'Going through junctions safely',
			'Reading traffic lights and riding without needless stops',
			'Keeping following distance and side clearance',
			'Working with other vehicles’ blind spots',
			'Planning escape routes and ways around danger',
			'Analysis and correction of your own mistakes',
		],
		'kicker' => 'Defensive riding and road strategy',
		'facts'  => [
			[ 'icon' => 'i-id',      'title' => 'Licence required', 'text' => 'category A or A1' ],
			[ 'icon' => 'i-headset', 'title' => 'Headsets in the helmets', 'text' => 'advice while you ride' ],
		],
		'why' => [
			[ 'icon' => 'i-layers', 'title' => 'Road strategy', 'text' => 'Read traffic as a game of chess: study the position and anticipate what other drivers will do several moves ahead.' ],
			[ 'icon' => 'i-target', 'title' => 'Anticipating instead of reacting', 'text' => 'Learn to recognise threats early and keep critical situations from developing at all.' ],
			[ 'icon' => 'i-gauge',  'title' => 'Smoothness and efficiency', 'text' => 'Plan your speed and your line, avoiding needless acceleration, hard braking and unnecessary stops.' ],
		],
		'mix_result' => 'A deliberate riding style and the ability to read the road several moves ahead.',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'A deliberate riding style' ],
			[ 'icon' => 'i-layers', 'title' => 'Road sense and strategic thinking' ],
			[ 'icon' => 'i-city',   'title' => 'Confidence in city traffic' ],
			[ 'icon' => 'i-shield', 'title' => 'Lower risk of emergencies' ],
		],
		'final' => 'Learn to read the traffic situation, anticipate danger and make the right decision before anything becomes critical.',
		'content' => '<p>Riding a motorcycle well is not only a matter of technique. It is the ability to see more, to think ahead, to anticipate what other road users will do and to decide in time.</p>'
		           . '<p>Urban Defense is a one-to-one course in defensive riding. Its aim is a safe, deliberate and strategic way of riding a motorcycle in the city.</p>'
		           . '<h2>How the course runs</h2>'
		           . '<p>5 one-to-one lessons of 60 minutes each, in real city traffic.</p>'
		           . '<p>The instructor rides with you on a separate motorcycle, ahead of you or behind you, or rides pillion on your own machine.</p>'
		           . '<p>You talk through headsets in the helmets, so the instructor’s advice reaches you while you are riding.</p>'
		           . '<p><strong>A driving licence of category A or A1 is required.</strong></p>',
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
			[ 'icon' => 'i-people', 'title' => 'A skills assessment','text' => 'The instructor will tell you which course to start with.' ],
		],
		'mix_result' => '',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'A first feel of the motorcycle' ],
			[ 'icon' => 'i-target', 'title' => 'Advice on the course' ],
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
	// Блок «із чого складаються години» є не в кожного курсу.
	update_field( 'mix_result', $d['mix_result'] ?? '', $en_id );
	update_field( 'results',    $d['results'], $en_id );
	update_field( 'field_fr_ftxt', $d['final'], $en_id );

	// Як і в українській версії: вміст сторінки пишемо лише раз, далі
	// його правлять з адмінки, і сид туди не лізе.
	if ( ! empty( $d['content'] ) && '' === trim( (string) get_post_field( 'post_content', $en_id ) ) ) {
		wp_update_post( [ 'ID' => $en_id, 'post_content' => $d['content'] ] );
	}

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
		'role'  => 'Founder and chief instructor',
		'exp'   => 'Instructor since 2011',
		'gen'   => 'Kostiantyn',
		// «Контраварійна підготовка» англійською тут і в курсах —
		// defensive riding: термін уже стоїть в описі повного курсу,
		// і два різні переклади одного й того ж читалися б як два
		// різні предмети.
		'bio'   => "Founder and director of the FreeRide motorcycle school, chief instructor, author of the defensive riding method for riders of motorcycles, ATVs and buggies. A veteran of the Russo-Ukrainian war.\n\nScooter rider since 2003, motorcyclist since 2008, riding instructor since 2011. Holds a university degree in education.\n\nA former athlete and coach in ITF taekwon-do, holder of a 2nd dan, taught by his older brother Ruslan.\n\nFounded the FreeRide motorcycle school in 2015.\n\nA prize-winner in supermoto racing and holder of two Iron Butt Association awards (1,000 miles in 24 hours and 1,500 miles in 36 hours). He has trained and taken professional development courses in Poland, Spain and Italy.\n\nYears of work with the MotoHelp team, analysing the causes of road accidents, together with his sporting, teaching and international experience, became the foundation of the FreeRide training method.",
		'tags'  => [ 'Defensive riding', 'ATVs and buggies' ],
	],
	'ruslan' => [
		'slug'  => 'ruslan-instructor',
		'name'  => 'Ruslan',
		'role'  => 'Defensive riding instructor',
		'exp'   => 'Instructor since 2017',
		'gen'   => 'Ruslan',
		'bio'   => "A riding and defensive riding instructor. A sports coach since 2000. A veteran of the Russo-Ukrainian war.\n\nA Candidate Master of Sport in taekwon-do and karate, holder of a 2nd dan in ITF taekwon-do, winner of the Ukrainian Cup and a repeat medallist at the Ukrainian championships. He has coached world championship medallists and four Candidate Masters of Sport.\n\nHe has held a category A licence since 2015 and has taught at the FreeRide motorcycle school since 2017.\n\nWhen the full-scale invasion began he joined the defence of Ukraine and continues to serve. He combines his service with teaching at the school, running lessons at weekends.\n\nHis teaching brings together years of coaching experience, sporting discipline and a personal approach. He pays particular attention to coordination, mental preparation, self-control and building the right riding habits.",
		'tags'  => [ 'Defensive riding', 'Coordination', 'Mental preparation' ],
	],
	'andrii' => [
		'slug'  => 'andrii-instructor',
		'name'  => 'Andrii',
		'role'  => 'Instructor, founder of 105 Garage',
		'exp'   => 'Instructor since 2011',
		'gen'   => 'Andrii',
		'bio'   => "A riding and defensive riding instructor. Founder of the 105 Garage motorcycle school.\n\nAn experienced motorcyclist and teacher who has been training riders professionally since 2011.\n\nWhen the full-scale invasion began, Andrii wound up his own school, 105 Garage, and handed its motorcycles over to Ukraine's defence forces. Today he goes on teaching as part of the FreeRide team.\n\nStudents value Andrii for his professionalism, his patience, his individual approach and his knack for explaining difficult things in plain words.\n\nBringing our professional experience together, we work towards one shared goal: turning out competent, confident and responsible motorcyclists.",
		'tags'  => [ 'Motorcycle control', 'Defensive riding', 'Individual approach' ],
	],
	'yurii' => [
		'slug'  => 'yurii-instructor',
		'name'  => 'Yurii',
		'role'  => 'Instructor, motogymkhana competitor',
		'exp'   => 'Instructor from 2018 to 2022',
		'gen'   => 'Yurii',
		'bio'   => "A riding and defensive riding instructor. A motogymkhana competitor.\n\nAn experienced motorcyclist, he taught at the FreeRide motorcycle school from 2018 to 2022. He has competed in and won prizes at many motogymkhana events.\n\nHe has ridden extensively abroad, among other places through India, Nepal and Vietnam, where he gained first-hand experience of handling a motorcycle in heavy and unpredictable traffic.\n\nHe is known for his calm temper, his unfailing courtesy, his patience and the close attention he gives every student.\n\nWhen the full-scale invasion began in 2022 he joined the defence of Ukraine and is currently serving.\n\nYurii remains part of the FreeRide team. We are proud of him and we are waiting for him to come back.",
		'tags'  => [ 'Motogymkhana', 'Defensive riding', 'Long-distance travel' ],
	],
	'ivan' => [
		'slug'  => 'ivan-instructor',
		'name'  => 'Ivan',
		'role'  => 'Instructor, supermoto competitor',
		'exp'   => 'Instructor, serving since 2022',
		'gen'   => 'Ivan',
		'bio'   => "A riding and defensive riding instructor. A supermoto competitor.\n\nAn experienced motorcyclist and an instructor at the FreeRide motorcycle school. He has competed in and won prizes at supermoto races on pit bikes.\n\nHe is keen on motorcycle travel and on racing. He brings together real road experience and sporting training, paying particular attention to riding technique, manoeuvring and machine control.\n\nSince April 2022 he has been defending Ukraine with the country's defence forces.\n\nIvan remains part of the FreeRide team. We value what he has given us as a professional and as a person, we are proud of him, and we are waiting for him to come back to teaching.",
		'tags'  => [ 'Supermoto', 'Defensive riding', 'Riding technique' ],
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
	// Галерея — ті самі кадри: фотографія не має мови. Копіюємо сирі
	// номери вкладень, інакше ACF віддасть масиви з усіма розмірами.
	update_field( 'photos', (array) ( get_field( 'photos', $uk_id, false ) ?: [] ), $en_id );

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
	'Програми навчання' => 'Training courses',
	'Чотири рівні — від перших метрів на майданчику до повного контролю в реальному міському русі. Мотоцикл, екіпірування, інструктор і паливо входять у вартість кожної програми.'
		=> 'Four levels — from your first metres on the training ground to full control in real city traffic. The motorcycle, the gear, the instructor and the fuel are included in the price of every course.',
	'Оплата частинами' => 'Pay in instalments',
	'ПриватБанк' => 'PrivatBank',
	'monobank' => 'monobank',
	'ABank' => 'ABank',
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

	// Назва сайту й гасло — теж рядки, тільки реєструє їх сам
	// Polylang, у групі «WordPress». Без них англійська сторінка
	// лишалася з «FreeRide — мотошкола» в <title> і з українським
	// гаслом у шапці та підвалі.
	$site_en = [
		'FreeRide — мотошкола'      => 'FreeRide — riding school',
		'Якість перемагає кількість' => 'Quality beats quantity',
	];
	foreach ( [ 'blogname', 'blogdescription' ] as $opt ) {
		$value = (string) get_option( $opt );
		if ( isset( $site_en[ $value ] ) ) {
			$mo->add_entry( $mo->make_entry( $value, $site_en[ $value ] ) );
		} else {
			WP_CLI::warning( $opt . ' без перекладу: ' . $value );
		}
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

// ── Тексти сторінок ─────────────────────────────────────────────────
// Поля, назви яких повторюються в кількох групях (`steps`, `stats`,
// `final_text`, `form_intro`), пишемо за ключем:
// update_field() за назвою сам вибирає групу й може влучити не в ту.
//
// Зображення не перекладаються — беремо ті самі, що українською.
// Якщо замовник поставить інше фото в українській версії, після
// наступного сіду англійська підхопить його сама.

/** Копіює значення полів-картинок з українського двійника. */
$copy_img = static function ( array $fields, int $uk_id, int $en_id ): void {
	foreach ( $fields as $f ) {
		$v = get_field( $f, $uk_id, false );
		update_field( $f, $v ?: '', $en_id );
	}
};

// Головна ────────────────────────────────────────────────────────────
$fp_uk = get_page_by_path( 'home' )->ID;
$fp    = $en_pages['home'];
update_field( 'hero_sub',   'Learn to ride a motorcycle confidently, safely and with pleasure.', $fp );
// Останнє слово підсвічується зеленим — хай ним буде «quantity».
update_field( 'hero_motto', 'Quality beats quantity', $fp );
update_field( 'video_label', 'Watch the video', $fp );
// За ключем: `video_url` є і в курсі, і на головній.
update_field( 'field_fr_fp_vurl', (string) get_field( 'field_fr_fp_vurl', $fp_uk, false ), $fp );
update_field( 'perks', [
	[ 'icon' => 'i-shield', 'title' => 'Safety',              'text' => 'comes first' ],
	[ 'icon' => 'i-layers', 'title' => 'Systematic training', 'text' => 'to a clear method' ],
	[ 'icon' => 'i-people', 'title' => 'Experienced',         'text' => 'hands-on instructors' ],
], $fp );

// Акції. Строки й відсотки не перекладаються — беремо дати з
// української версії, щоб вони не розійшлися: редактор правитиме
// знижку в одному місці, а обидві мови мають гаснути одночасно.
update_field( 'promos_title', 'Deals and discounts', $fp );
$uk_promos = (array) ( get_field( 'promos', $fp_uk ) ?: [] );
$en_promos = [
	[ 'title' => 'Winter discount',   'text' => 'On all courses and lessons.' ],
	[ 'title' => 'For service members','text' => 'On presenting a combat veteran certificate.' ],
];
foreach ( $uk_promos as $i => $row ) {
	if ( isset( $en_promos[ $i ] ) ) {
		$uk_promos[ $i ]['title'] = $en_promos[ $i ]['title'];
		$uk_promos[ $i ]['text']  = $en_promos[ $i ]['text'];
	}
}
update_field( 'field_fr_fp_prs', $uk_promos, $fp );
update_field( 'promos_note', 'The discounts stack: service members get −20% on any course or lesson for as long as the winter offer runs.', $fp );
update_field( 'rider_lede', 'Your progress in training', $fp );
update_field( 'rider_points', array_map(
	static fn( $t ) => [ 'text' => $t ],
	[ '50 key skills', 'An assessment after every lesson', 'A result you can see' ]
), $fp );
// Порожньо, як і українською: блок Rider Card прихований, доки
// самої картки немає.
update_field( 'rider_text', '', $fp );
update_field( 'rider_url',  '#rider', $fp );
update_field( 'reviews_title', 'What people say about us', $fp );
update_field( 'reviews_link',  get_permalink( $en_pages['otzyvy'] ), $fp );
update_field( 'field_fr_fp_ftxt', 'Book a trial lesson and feel what it is like to ride with confidence.', $fp );
$copy_img( [ 'field_fr_fp_fimg' ], $fp_uk, $fp );

// Про нас ────────────────────────────────────────────────────────────
$ab_uk = get_page_by_path( 'pro-nas' )->ID;
$ab    = $en_pages['pro-nas'];
update_field( 'founder_name',  'Kostiantyn Kolot', $ab );
update_field( 'founder_role',  'Founder and head of the FreeRide motorcycle school.', $ab );
$fquote_en = <<<'TXT'
Our goal is to teach riders to understand the physics of control, to anticipate danger, to make the right decisions and to stay in command of the motorcycle.

I am convinced that real freedom on the road begins with knowledge, skill and responsibility.

That is why at FreeRide we make no compromises on the quality of our teaching.

It does not matter who was right if you ended up in an ambulance. So learn responsibly.

Quality beats quantity.
TXT;
update_field( 'founder_quote', $fquote_en, $ab );
update_field( 'founder_sign',  'K. Kolot', $ab );
update_field( 'founder_facts', [
	[ 'icon' => 'i-moto',   'value' => '15+ years', 'label' => 'riding motorcycles' ],
	[ 'icon' => 'i-people', 'value' => '7+ years',  'label' => 'teaching' ],
	[ 'icon' => 'i-medal',  'value' => '1,500+',    'label' => 'graduates' ],
	[ 'icon' => 'i-shield', 'value' => 'Veteran',   'label' => 'of the Russo-Ukrainian war' ],
], $ab );
update_field( 'mission_text', 'To shape aware and safe motorcyclists who feel confident on the road, in the city and beyond it.', $ab );
update_field( 'principles', [
	[ 'icon' => 'i-shield', 'title' => "Safety\nfirst of all" ],
	[ 'icon' => 'i-cap',    'title' => "Quality\nof teaching" ],
	[ 'icon' => 'i-people', 'title' => "Respect\nand partnership" ],
	[ 'icon' => 'i-target', 'title' => "Real\nresults" ],
], $ab );
update_field( 'field_fr_ab_stats', [
	[ 'icon' => 'i-people', 'value' => '1,500+', 'label' => 'graduates' ],
	[ 'icon' => 'i-star',   'value' => '4.9/5',  'label' => 'average rating' ],
	[ 'icon' => 'i-cal',    'value' => '98%',    'label' => 'recommend us' ],
	[ 'icon' => 'i-moto',   'value' => '4',      'label' => 'levels of training' ],
	[ 'icon' => 'i-pin',    'value' => 'Kyiv',   'label' => 'training ground' ],
], $ab );
update_field( 'field_fr_ab_steps', [
	[ 'icon' => 'i-cone',   'title' => 'A step-by-step course',    'text' => 'from basic skills to confident riding in the city' ],
	[ 'icon' => 'i-target', 'title' => 'Practice in real conditions', 'text' => 'the training ground, the city, different scenarios' ],
	[ 'icon' => 'i-chart',  'title' => 'Measurable progress',         'text' => 'a Rider Card and clear assessment criteria' ],
	[ 'icon' => 'i-cert',   'title' => 'The result',                  'text' => 'a certificate of successful course completion' ],
], $ab );
update_field( 'gear_chips', [
	[ 'icon' => 'i-helmet', 'text' => 'Modern motorcycles' ],
	[ 'icon' => 'i-jacket', 'text' => 'A full set of riding gear' ],
	[ 'icon' => 'i-wrench', 'text' => 'Regular servicing' ],
], $ab );
update_field( 'field_fr_ab_ftxt', 'Book a trial lesson — and start with your first confident metre.', $ab );
$copy_img( [ 'founder_photo', 'mission_image', 'steps_image', 'gear_image', 'field_fr_ab_fimg' ], $ab_uk, $ab );

// Контакти ───────────────────────────────────────────────────────────
$kc_uk = get_page_by_path( 'kontakty' )->ID;
$kc    = $en_pages['kontakty'];
update_field( 'loc_eyebrow', 'Our location', $kc );
update_field( 'loc_title',   'Where to find us', $kc );
update_field( 'loc_metro',   '', $kc );
update_field( 'loc_note',    'theory and practice both on site; we send directions once you have booked', $kc );
update_field( 'form_title',  'Get in touch', $kc );
update_field( 'form_button', 'Send the request', $kc );
update_field( 'form_success','Thank you! We will call you back shortly.', $kc );
update_field( 'form_topics', array_map(
	static fn( $t ) => [ 'topic' => $t ],
	[ 'Choosing a course', 'Trial lesson', 'Gift certificate', 'Choosing a motorcycle', 'Another question' ]
), $kc );
update_field( 'book_title',  'The simplest way is to book a time online', $kc );
update_field( 'book_text',   'Pick a free hour, a course and an instructor. No deposit — you pay on site.', $kc );
update_field( 'book_button', 'Book a lesson', $kc );
// Порожньо: кнопка веде на /en/booking/, а не в кабінет Appointer.
update_field( 'field_fr_cp_burl', '', $kc );
update_field( 'benefits', [
	[ 'icon' => 'i-pin',    'title' => 'Two training grounds',  'text' => 'summer and winter' ],
	[ 'icon' => 'i-moto',   'title' => 'Parking',               'text' => 'for cars and motorcycles' ],
	[ 'icon' => 'i-helmet', 'title' => 'Modern facilities',     'text' => 'and a safe training ground' ],
	[ 'icon' => 'i-shield', 'title' => 'Comfortable conditions','text' => 'for learning' ],
], $kc );
$copy_img( [ 'loc_map', 'loc_photo', 'book_image' ], $kc_uk, $kc );

// Медіа ──────────────────────────────────────────────────────────────
// Альбоми наповнює `photos/old-site.php` справжніми кадрами зі
// старого сайту, тож англійською беремо ті самі знімки, а назви
// проводимо через словник. Чого в словнику немає (BMW GS Trophy,
// Geon OpenDay) лишається як є — це власні назви.
$gl_uk = get_page_by_path( 'galereya' )->ID;
$gl    = $en_pages['galereya'];
update_field( 'eyebrow',    'Photo / Video / Life at the school', $gl );
update_field( 'cta_title',  'More from us on social media', $gl );
update_field( 'cta_button', 'Follow FreeRide', $gl );
update_field( 'cta_url',    (string) get_field( 'cta_url', $gl_uk, false ), $gl );
update_field( 'hero_video', (string) get_field( 'hero_video', $gl_uk, false ), $gl );
$album_titles = [
	'Тренування'              => 'Training',
	'Відкритий урок'          => 'An open lesson',
	'Мотоцикли учнів'         => 'Students’ motorcycles',
	'МРЕО'                    => 'At the licensing centre',
	'Майданчик біля МВЦ'      => 'The ground by the test centre',
	'Діти'                    => 'Kids',
	'Іспанія'                 => 'Spain',
	'Наша участь у перегонах' => 'Our team at the races',
	'Cossacks CUP 2019, етап 1' => 'Cossacks CUP 2019, round 1',
	'Cossacks CUP 2019, етап 3' => 'Cossacks CUP 2019, round 3',
	'Мотобайк 2018'           => 'Motobike 2018',
	'Мотобайк 2015'           => 'Motobike 2015',
	'Геон'                    => 'Geon',
];
// Форматоване значення, не сире: get_field() із format_value=false
// повертає на повторювачі лише кількість рядків, а не самі рядки.
// Зображення й галерея віддаються як ID — саме те, що треба на запис.
$albums_uk = get_field( 'albums', $gl_uk );
if ( is_array( $albums_uk ) ) {
	foreach ( $albums_uk as &$row ) {
		$t = (string) ( $row['title'] ?? '' );
		$row['title'] = $album_titles[ $t ] ?? $t;
	}
	unset( $row );
	update_field( 'albums', $albums_uk, $gl );
}
$copy_img( [ 'cta_image' ], $gl_uk, $gl );

// Подарунковий сертифікат ────────────────────────────────────────────
$ct_uk = get_page_by_path( 'sertifikat' )->ID;
$ct    = $en_pages['sertifikat'];
update_field( 'card_caption',  'Gift certificate', $ct );
update_field( 'card_note',     'FreeRide motorcycle school · Kyiv', $ct );
update_field( 'card_value',    '5,000 UAH', $ct );
update_field( 'card_term',     'valid for 12 months', $ct );
update_field( 'envelope_note', 'The certificate comes with an envelope', $ct );
// Курс у подарунку вказуємо англійський: інакше картка поведе
// читача на українську сторінку програми.
$en_course = static fn( string $uk_slug ): int => (int) pll_get_post( (int) get_posts( [
	'post_type'   => FR_COURSE,
	'name'        => $uk_slug,
	'numberposts' => 1,
	'fields'      => 'ids',
] )[0], 'en' );
update_field( 'gifts', [
	[ 'title' => 'Trial lesson', 'icon' => 'i-cal', 'course' => $en_course( 'probnyj' ),
	  'text' => 'An hour with an instructor: the motorcycle, the gear and an assessment of your skills.' ],
	[ 'title' => 'Any course', 'icon' => 'i-medal', 'course' => 0,
	  'text' => 'From the first metres on the training ground to confident riding in the city.',
	  'price_note' => 'from 13,500 UAH' ],
	[ 'title' => 'A certificate for an amount', 'icon' => 'i-cert', 'course' => 0,
	  'text' => 'Values of 2,000, 5,000 and 10,000 UAH — the recipient picks the course.',
	  'price_note' => 'from 2,000 UAH' ],
], $ct );
update_field( 'field_fr_ct_steps', [
	[ 'title' => 'You choose the gift',       'text' => 'A lesson, a course or an amount of your own — we will suggest what suits a beginner.' ],
	[ 'title' => 'We prepare the certificate','text' => 'Personalised, in a branded envelope. The electronic one is ready at once.' ],
	[ 'title' => 'You hand it over',          'text' => 'The recipient calls us and picks a convenient date for the first lesson.' ],
], $ct );
update_field( 'delivery', [
	[ 'icon' => 'i-mail', 'title' => 'By email',    'text' => 'We send the file right after payment — it will arrive even an hour before the celebration.' ],
	[ 'icon' => 'i-pin',  'title' => 'Pick-up',     'text' => 'Collect it at the training ground in Kyiv.' ],
	[ 'icon' => 'i-ext',  'title' => 'Nova Poshta', 'text' => 'We ship to any branch in Ukraine.' ],
], $ct );
update_field( 'field_fr_ct_ftxt', 'Leave your number — we will call back, suggest an amount and issue the certificate.', $ct );

// Підбір мотоцикла ───────────────────────────────────────────────────
$pk_uk = get_page_by_path( 'podbor-motoczikla' )->ID;
$pk    = $en_pages['podbor-motoczikla'];
update_field( 'intro', 'The FreeRide team will find a motorcycle to your brief — budget, class and model. We work one on one and see the deal through to the end.', $pk );
update_field( 'field_fr_pk_steps', [
	[ 'title' => 'We settle on a model',        'text' => 'Class, engine size and riding position to suit your height and experience.' ],
	[ 'title' => 'We search within the budget', 'text' => 'We pick options that genuinely match what you asked for.' ],
	[ 'title' => 'We check the paperwork',      'text' => 'The legal status and the numbers of the vehicle — before we even drive to the seller.' ],
	[ 'title' => 'We go and look at it',        'text' => 'We see the motorcycle in the flesh and write a detailed report.' ],
	[ 'title' => 'We run a diagnostic',         'text' => 'A professional inspection of the mechanical condition.' ],
	[ 'title' => 'We bargain with the seller',  'text' => 'With arguments, based on what the diagnostic found.' ],
	[ 'title' => 'We see the purchase through', 'text' => 'Until the registration of the vehicle is fully complete.' ],
], $pk );
update_field( 'deliverables', [
	[ 'icon' => 'i-doc',    'title' => 'A detailed report', 'text' => 'What is wrong with the motorcycle and what it costs to put right.' ],
	[ 'icon' => 'i-shield', 'title' => 'Checked paperwork', 'text' => 'Numbers and documents — before you hand over any money.' ],
	[ 'icon' => 'i-wrench', 'title' => 'A diagnostic',      'text' => 'The mechanical condition through a mechanic\'s eyes, not the seller\'s.' ],
], $pk );
update_field( 'price_first',       '100 $', $pk );
update_field( 'price_first_note',  'A required advance for the work: the search, the paperwork check and the trip to inspect the bike.', $pk );
update_field( 'price_second',      'Half of what we knock off', $pk );
update_field( 'price_second_note', 'Half of the sum our specialist talked the seller down by on the strength of the diagnostic.', $pk );
update_field( 'price_logic',       'Nothing knocked off — you do not pay the second part.', $pk );
update_field( 'proof_value', '50%+', $pk );
update_field( 'proof_text',  'of our clients come by recommendation', $pk );
update_field( 'field_fr_pk_ftxt',  'Tell us what motorcycle you are after and for how much — we will call and talk it through.', $pk );
$copy_img( [ 'proof_image' ], $pk_uk, $pk );

// Відгуки ────────────────────────────────────────────────────────────
// Самі відгуки не перекладаємо: їх пишуть справжні люди, і машинний
// переклад чужої прямої мови — це вже не їхні слова. Віджет
// Trustindex показує те саме, що українською.
$rv_uk = get_page_by_path( 'otzyvy' )->ID;
$rv    = $en_pages['otzyvy'];
update_field( 'field_fr_rp_stats', [
	[ 'icon' => 'i-check',  'value' => '98%',    'label' => 'recommend us' ],
	[ 'icon' => 'i-people', 'value' => '1,500+', 'label' => 'graduates' ],
], $rv );
update_field( 'google_url',    (string) get_field( 'google_url', $rv_uk, false ), $rv );
update_field( 'google_rating', (string) get_field( 'google_rating', $rv_uk, false ), $rv );
update_field( 'google_count',  '161 reviews on Maps', $rv );
update_field( 'field_fr_rp_elf', (string) get_field( 'field_fr_rp_elf', $rv_uk, false ), $rv );
$press_names = [ 'Ми — ветерани' => 'We Are Veterans' ];
$press_uk    = get_field( 'press', $rv_uk );
if ( is_array( $press_uk ) ) {
	foreach ( $press_uk as &$row ) {
		$n = (string) ( $row['name'] ?? '' );
		$row['name'] = $press_names[ $n ] ?? $n;
	}
	unset( $row );
	update_field( 'press', $press_uk, $rv );
}

// Політика конфіденційності ──────────────────────────────────────────
// Повноцінний переклад, а не переказ: документ однаково зобовʼязує
// школу обома мовами, тож розходження в ньому — це не стилістика,
// а дві різні обіцянки.

/**
 * Кладе юридичний текст на сторінку — і більше його не чіпає.
 *
 * Політику правитиме юрист, а не ми, і правитиме в адмінці. Тому сід
 * запамʼятовує відбиток того, що поклав; наступного разу він порівнює
 * його з тим, що на сторінці зараз. Відрізняється — хтось редагував,
 * і переписувати чужу роботу ми не маємо права.
 *
 * Щоб викотити нову редакцію з репозиторію після правок в адмінці,
 * треба прибрати в сторінки поле `_fr_legal_seed`.
 */
if ( ! function_exists( 'fr_seed_legal' ) ) :
function fr_seed_legal( int $pid, string $file, string $updated ): string {
	if ( ! $pid ) {
		return 'сторінки немає';
	}
	if ( ! is_readable( $file ) ) {
		return 'немає файлу ' . basename( $file );
	}
	$html = trim( (string) file_get_contents( $file ) );
	$was  = (string) get_post_meta( $pid, '_fr_legal_seed', true );
	$now  = md5( (string) get_post_field( 'post_content', $pid ) );

	if ( '' !== $was && $was !== $now ) {
		return 'редагували в адмінці, не чіпаю';
	}
	if ( md5( $html ) === $now ) {
		return 'без змін';
	}

	wp_update_post( [ 'ID' => $pid, 'post_content' => $html ] );
	update_post_meta( $pid, '_fr_legal_seed', md5( (string) get_post_field( 'post_content', $pid ) ) );
	update_field( 'updated', $updated, $pid );
	update_field( 'show_toc', 1, $pid );

	return 'оновлено';
}
endif;

$pl = $en_pages['polityka-konfidencijnosti'];
$uk_pl = (int) get_page_by_path( 'polityka-konfidencijnosti' )->ID;
WP_CLI::log( '  політика (en): ' . fr_seed_legal(
	$pl,
	'/tmp/fr-privacy-en.html',
	(string) get_field( 'updated', $uk_pl, false )
) );

WP_CLI::log( '  тексти сторінок: 8' );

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


// ── Звіт засувки ────────────────────────────────────────────────────
$fr_skipped = fr_seed_guard_off();
if ( $fr_skipped ) {
	WP_CLI::log( '  не чіпав (правлено в адмінці): ' . count( $fr_skipped ) );
	foreach ( $fr_skipped as [ $pid, $name ] ) {
		WP_CLI::log( '    ' . fr_seed_skip_label( $pid, $name ) );
	}
}

WP_CLI::success( 'Англійські сторінки створено.' );
