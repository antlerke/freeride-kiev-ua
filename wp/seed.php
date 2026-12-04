<?php
/**
 * Первинне наповнення: курси, прайс, сторінки, меню.
 *
 * Запуск:  docker-compose exec -T cli wp --allow-root eval-file /var/www/html/seed.php
 * (зручніше через ./seed.sh)
 *
 * Ідемпотентний: шукає запис за слагом і оновлює його, а не плодить дублі.
 * Слаги курсів і сторінок затверджені замовником і звʼязані з картою 301
 * у deploy/redirects/ — міняти їх тут без правки карти не можна.
 *
 * Цифри тимчасові, з макетів. Замовник їх ще не підтвердив.
 */

// Без declare(strict_types): wp eval-file виконує файл через eval(),
// а там ця директива заборонена.

function fr_seed_post( string $type, string $slug, array $data ): int {
	$found = get_posts( [
		'post_type'   => $type,
		'name'        => $slug,
		'post_status' => [ 'publish', 'draft', 'pending' ],
		'numberposts' => 1,
	] );
	// WordPress 7 перевіряє шаблон під час оновлення: якщо файл теми
	// зник, оновити запис не вийде взагалі. Чистимо биту прив'язку.
	if ( $found ) {
		$tpl = (string) get_post_meta( $found[0]->ID, '_wp_page_template', true );
		if ( $tpl && 'default' !== $tpl && ! locate_template( $tpl ) ) {
			delete_post_meta( $found[0]->ID, '_wp_page_template' );
		}
	}
	$base = [
		'post_type'    => $type,
		'post_name'    => $slug,
		'post_status'  => 'publish',
		'post_content' => '',
	];
	if ( $found ) {
		$base['ID'] = $found[0]->ID;
		$id = wp_update_post( array_merge( $base, $data ), true );
	} else {
		$id = wp_insert_post( array_merge( $base, $data ), true );
	}
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $slug . ': ' . $id->get_error_message() );
	}
	return (int) $id;
}

// ── Прайс ───────────────────────────────────────────────────────────
update_field( 'lesson_types', [
	[ 'id' => 'small',   'label' => 'Малокубатурний мотоцикл', 'icon' => 'i-moto',
	  'desc' => 'Основи, маневри, контроль, екстрені ситуації.' ],
	[ 'id' => 'scooter', 'label' => 'Скутер', 'icon' => 'i-scooter',
	  'desc' => 'Окрема підготовка до категорії А1 та реального міста.' ],
	[ 'id' => 'big',     'label' => 'Великий мотоцикл', 'icon' => 'i-moto',
	  'desc' => 'Перехід на важчу техніку під наглядом інструктора.' ],
	[ 'id' => 'city',    'label' => 'Практика в місті', 'icon' => 'i-city',
	  'desc' => 'Реальний трафік, маршрути, прийняття рішень.' ],
], 'option' );
update_field( 'pay_title', 'Оплата частинами', 'option' );
update_field( 'pay_banks', array_map(
	static fn( $n ) => [ 'name' => $n ],
	[ 'monobank', 'ПриватБанк', 'ABank' ]
), 'option' );

update_field( 'extras', [
	[ 'type' => 'big',     'label' => 'Великий мотоцикл',    'rate' => 2500, 'max' => 20 ],
	[ 'type' => 'city',    'label' => 'Виїзд у місто',       'rate' => 3000, 'max' => 20 ],
	[ 'type' => 'scooter', 'label' => 'Практика на скутері', 'rate' => 1500, 'max' => 20 ],
], 'option' );

update_field( 'documents', [
	[ 'id' => 'A1', 'label' => 'Категорія А1', 'price' => 4000,
	  'note' => 'Додаткова підготовка та документи на категорію А1.' ],
], 'option' );

update_field( 'custom_enabled', 1, 'option' );
update_field( 'custom_name',  'Лише окремі заняття', 'option' );
update_field( 'custom_badge', 'БЕЗ ПАКЕТА', 'option' );
update_field( 'custom_cta',   'Записатися на заняття', 'option' );
update_field( 'custom_note',  'Без пакета: платите тільки за ті заняття, які оберете в кроці 2.', 'option' );
update_field( 'compare_enabled', 1, 'option' );
update_field( 'archive_title', 'Програми навчання', 'option' );
update_field( 'archive_intro', 'Чотири рівні — від перших метрів на майданчику до повного контролю в реальному міському русі. Мотоцикл, екіпірування, інструктор і паливо входять у вартість кожної програми.', 'option' );

// ── Контакти ────────────────────────────────────────────────────────
// Телефон, месенджери й соцмережі взяті з ЖИВОГО старого сайту, а не
// з макетів: це ті адреси, на які справді пишуть і дзвонять, і їх
// шкода губити при переїзді. У макетах стояв інший номер
// (+38 067 600 88 00) — він ніде не підтверджений, тож не беремо.
// Той самий номер стоїть у картці Костянтина в Appointer.
update_field( 'phone',     '+38 (099) 757-99-57', 'option' );
update_field( 'phone_raw', '+380997579957', 'option' );
update_field( 'email',     'freerideshkola@gmail.com', 'option' );

// Майданчиків два, і сайт показує той, що працює зараз. Дані від
// замовника 2026-12-04; посилання на карти його ж, перевірені —
// літнє веде на той самий профіль, що й у Google Картах, зимове —
// на сервісний центр МВС № 8044.
update_field( 'season',         'winter', 'option' );
update_field( 'summer_address', 'Броварський проспект, 15, Київ — майданчик 1А, біля м. Лівобережна', 'option' );
update_field( 'summer_hours',   'Вівторок – неділя, 10:00 – 19:00', 'option' );
update_field( 'summer_map',     'https://maps.app.goo.gl/j6JGWzyf7kenwqrx7', 'option' );
update_field( 'winter_address', 'вул. Братиславська, 52, Київ — сервісний центр МВС, 5-й поверх', 'option' );
update_field( 'winter_hours',   'Вівторок, четвер, субота, неділя, 11:00 – 17:00', 'option' );
update_field( 'winter_map',     'https://maps.app.goo.gl/oVoQgctqVrH7rHzeA', 'option' );

// Запасні одиничні поля: на них спирається все, де сезонів немає.
// «Київ, район м. Лісова» був із макета й не підходив жодному з
// майданчиків — літній біля Лівобережної, зимовий узагалі не біля метро.
update_field( 'address',   'Київ, Броварський проспект, 15 — майданчик 1А', 'option' );
update_field( 'footer_about', 'Мотошкола в Києві. Вчимо керувати мотоциклом впевнено, безпечно та з задоволенням — від перших метрів на майданчику до реального міського руху.', 'option' );
update_field( 'messengers', [
	[ 'kind' => 'phone', 'url' => 'tel:+380997579957' ],
	[ 'kind' => 'viber', 'url' => 'viber://chat?number=%2B380997579957' ],
	[ 'kind' => 'wa',    'url' => 'https://wa.me/380997579957' ],
	// Не посилання на номер, а справжній обліковий запис школи.
	[ 'kind' => 'tg',    'url' => 'https://t.me/freeridekyivua' ],
	[ 'kind' => 'mail',  'url' => 'mailto:freerideshkola@gmail.com' ],
], 'option' );

// ── Курси ───────────────────────────────────────────────────────────
// Слаги — зі старого сайту, затверджені замовником.
$courses = [
	[ 'slug' => 'gorod', 'title' => 'Початківець', 'order' => 10, 'calc' => 1,
	  'code' => 'STARTER', 'legacy' => 'EXAM', 'icon' => 'i-cone', 'price' => 13500,
	  'summary' => 'Перші навички, базовий контроль, впевненість на майданчику.',
	  'mix' => [ 'small' => 5 ], 'docs' => [ 'A' ],
	  'includes' => [ '5 індивідуальних занять по 60 хвилин', 'Екзаменаційні вправи та корекція помилок',
	                  'Підготовка до категорії А', 'Документи категорії А — включені' ] ],

	[ 'slug' => 'intensiv', 'title' => 'Інтенсив', 'order' => 20, 'calc' => 1,
	  'code' => 'CONTROL', 'legacy' => 'INTENSIVE', 'icon' => 'i-gauge', 'price' => 23000,
	  'summary' => 'Упевнене керування й контроль мотоцикла на майданчику.',
	  'mix' => [ 'small' => 10 ], 'docs' => [ 'A' ],
	  'includes' => [ '10 індивідуальних занять по 60 хвилин', 'Повний набір вправ на контроль',
	                  'Екстрене гальмування та маневрування', 'Документи категорії А — включені' ] ],

	[ 'slug' => 'bazovyj', 'title' => 'Базовий', 'order' => 30, 'calc' => 1,
	  'code' => 'STREET', 'legacy' => 'BASIC', 'icon' => 'i-road', 'price' => 32200,
	  'summary' => 'Майданчик плюс перший виїзд у реальний міський рух.',
	  'mix' => [ 'small' => 13, 'big' => 1, 'city' => 1 ], 'docs' => [ 'A' ],
	  'includes' => [ '13 занять на малокубатурному мотоциклі', '1 заняття на великому мотоциклі',
	                  '1 виїзд у місто з інструктором', 'Документи категорії А — включені' ] ],

	[ 'slug' => 'polnyj-kurs', 'title' => 'Повний курс', 'order' => 40, 'calc' => 1,
	  'code' => 'ADVANCED', 'legacy' => '', 'icon' => 'i-medal', 'price' => 47200,
	  'summary' => 'Повна програма: майданчик, скутер, великий мотоцикл і місто.',
	  'mix' => [ 'small' => 13, 'scooter' => 2, 'big' => 1, 'city' => 4 ], 'docs' => [ 'A', 'A1' ],
	  'includes' => [ '13 занять на малокубатурному мотоциклі', '2 заняття на скутері',
	                  '1 заняття на великому мотоциклі', '4 виїзди в місто',
	                  'Документи категорій А та А1 — включені' ] ],

	[ 'slug' => 'probnyj', 'title' => 'Пробний урок', 'order' => 5, 'calc' => 0,
	  'code' => 'TRIAL', 'legacy' => '', 'icon' => 'i-target', 'price' => 1500,
	  'summary' => 'Одна година з інструктором, щоб зрозуміти, чи ваше це взагалі.',
	  'mix' => [ 'small' => 1 ], 'docs' => [],
	  'includes' => [ '60 хвилин з інструктором', 'Мотоцикл і екіпірування — наші',
	                  'Оцінка навичок і порада щодо програми' ] ],
];

$ids = [];
foreach ( $courses as $c ) {
	$id = fr_seed_post( 'fr_course', $c['slug'], [
		'post_title'   => $c['title'],
		'menu_order'   => $c['order'],
		'post_excerpt' => $c['summary'],
	] );
	$ids[ $c['slug'] ] = $id;

	update_field( 'code',    $c['code'],    $id );
	update_field( 'legacy',  $c['legacy'],  $id );
	update_field( 'icon',    $c['icon'],    $id );
	update_field( 'price',   $c['price'],   $id );
	update_field( 'summary', $c['summary'], $id );
	update_field( 'docs',    $c['docs'],    $id );
	update_field( 'in_calculator', $c['calc'], $id );
	update_field( 'mix', array_map(
		static fn( $t, $h ) => [ 'type' => $t, 'hours' => $h ],
		array_keys( $c['mix'] ), array_values( $c['mix'] )
	), $id );
	update_field( 'includes', array_map(
		static fn( $t ) => [ 'text' => $t ], $c['includes']
	), $id );
	WP_CLI::log( sprintf( '  курс %-12s → /motocourses/%s/', $c['code'], $c['slug'] ) );
}

update_field( 'compare_target', $ids['polnyj-kurs'], 'option' );

// ── Тексти сторінок курсів ──────────────────────────────────────────
// Взято з макета ADVANCED і перенесено на решту за тією ж логікою.
$pages_for_course = [
	'gorod' => [
		'kicker' => 'Курс · Перший рівень',
		'facts'  => [
			[ 'icon' => 'i-cone', 'title' => 'Майданчик', 'text' => 'без виїзду в місто' ],
			[ 'icon' => 'i-id',   'title' => 'Підготовка', 'text' => 'до категорії А' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'Перші навички',  'text' => 'Посадка, рівновага, рушання й гальмування без страху.' ],
			[ 'icon' => 'i-cone',   'title' => 'Екзаменаційні вправи', 'text' => 'Ті самі, що на іспиті в сервісному центрі.' ],
			[ 'icon' => 'i-shield', 'title' => 'Безпечне середовище', 'text' => 'Закритий майданчик, мотоцикл і екіпірування — наші.' ],
		],
		'mix_result' => 'Упевнений контроль мотоцикла на майданчику й готовність до іспиту.',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'Базовий контроль мотоцикла' ],
			[ 'icon' => 'i-cone',   'title' => 'Відпрацьовані вправи іспиту' ],
			[ 'icon' => 'i-id',     'title' => 'Підготовка до категорії А' ],
		],
		'final' => 'Почніть із пробного уроку — і зрозумійте, чи ваше це взагалі.',
	],
	'intensiv' => [
		'kicker' => 'Курс · Контроль',
		'facts'  => [
			[ 'icon' => 'i-gauge', 'title' => 'Контроль', 'text' => 'у будь-якій ситуації' ],
			[ 'icon' => 'i-id',    'title' => 'Підготовка', 'text' => 'до категорії А' ],
		],
		'why' => [
			[ 'icon' => 'i-gauge',  'title' => 'Удвічі більше практики', 'text' => 'Десять годин замість пʼяти — навички встигають закріпитися.' ],
			[ 'icon' => 'i-target', 'title' => 'Екстрене гальмування', 'text' => 'Те, що рятує життя в місті найчастіше.' ],
			[ 'icon' => 'i-shield', 'title' => 'Повний набір вправ', 'text' => 'Маневрування, контрруління, робота з балансом.' ],
		],
		'mix_result' => 'Упевнене керування й контроль мотоцикла на будь-якій швидкості майданчика.',
		'results' => [
			[ 'icon' => 'i-gauge',  'title' => 'Упевнений контроль мотоцикла' ],
			[ 'icon' => 'i-target', 'title' => 'Екстрені дії на автоматизмі' ],
			[ 'icon' => 'i-id',     'title' => 'Підготовка до категорії А' ],
		],
		'final' => 'Не впевнені, чи вистачить десяти годин? Почніть із пробного уроку.',
	],
	'bazovyj' => [
		'kicker' => 'Курс · Місто',
		'facts'  => [
			[ 'icon' => 'i-road', 'title' => 'Місто', 'text' => 'перший виїзд у потік' ],
			[ 'icon' => 'i-id',   'title' => 'Підготовка', 'text' => 'до категорії А' ],
		],
		'why' => [
			[ 'icon' => 'i-road',   'title' => 'Вихід у реальний рух', 'text' => 'Перший виїзд у місто з інструктором поруч.' ],
			[ 'icon' => 'i-moto',   'title' => 'Велика техніка',  'text' => 'Година на важчому мотоциклі — відчути різницю.' ],
			[ 'icon' => 'i-target', 'title' => 'Повний майданчик', 'text' => 'Тринадцять годин вправ до виїзду.' ],
		],
		'mix_result' => 'Готовність виїхати в місто самостійно й почуватися там спокійно.',
		'results' => [
			[ 'icon' => 'i-city',   'title' => 'Готовність до міста' ],
			[ 'icon' => 'i-helmet', 'title' => 'Упевненість на великому мотоциклі' ],
			[ 'icon' => 'i-id',     'title' => 'Підготовка до категорії А' ],
		],
		'final' => 'Запишіться на пробний урок і почніть із першого впевненого метра.',
	],
	'polnyj-kurs' => [
		'kicker' => 'Курс · Повний рівень',
		'facts'  => [
			[ 'icon' => 'i-road', 'title' => 'Місто', 'text' => '+ контраварійна' ],
			[ 'icon' => 'i-id',   'title' => 'Підготовка', 'text' => 'до категорій А та А1' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'Комплексні навички', 'text' => 'Упевнене керування та складні маневри на мотоциклі.' ],
			[ 'icon' => 'i-city',   'title' => 'Чотири виїзди в місто', 'text' => 'Реальний трафік, маршрути й рішення під тиском.' ],
			[ 'icon' => 'i-scooter','title' => 'Скутер і категорія А1', 'text' => 'Окремий блок підготовки на легкій техніці.' ],
			[ 'icon' => 'i-medal',  'title' => 'Сертифікат FreeRide', 'text' => 'Фінальна оцінка за критеріями Rider Card.' ],
		],
		'mix_result' => 'Упевнене керування мотоциклом і скутером у будь-яких умовах — на майданчику, в місті та на трасі.',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'Вища впевненість на мотоциклі' ],
			[ 'icon' => 'i-city',   'title' => 'Готовність до міста' ],
			[ 'icon' => 'i-id',     'title' => 'Підготовка до категорій А та А1' ],
			[ 'icon' => 'i-medal',  'title' => 'Сертифікат FreeRide' ],
		],
		'final' => 'Готові на повний рівень? Почніть із пробного уроку.',
	],
	'probnyj' => [
		'kicker' => 'Одне заняття',
		'facts'  => [
			// плашка з годинами додається сама, тому тут її немає
			[ 'icon' => 'i-helmet', 'title' => 'Усе наше',  'text' => 'мотоцикл і екіпірування' ],
			[ 'icon' => 'i-people', 'title' => 'Без досвіду','text' => 'можна з нуля' ],
		],
		'why' => [
			[ 'icon' => 'i-target', 'title' => 'Без зобовʼязань', 'text' => 'Спробувати й вирішити, чи це взагалі ваше.' ],
			[ 'icon' => 'i-people', 'title' => 'Оцінка навичок', 'text' => 'Інструктор підкаже, з якої програми починати.' ],
		],
		'mix_result' => '',
		'results' => [
			[ 'icon' => 'i-helmet', 'title' => 'Перше відчуття мотоцикла' ],
			[ 'icon' => 'i-target', 'title' => 'Порада щодо програми' ],
		],
		'final' => 'Одна година, після якої все стає зрозуміло.',
	],
];
foreach ( $pages_for_course as $slug => $d ) {
	$cid = $ids[ $slug ];
	update_field( 'kicker', $d['kicker'], $cid );
	update_field( 'facts', $d['facts'], $cid );
	update_field( 'why', $d['why'], $cid );
	update_field( 'mix_result', $d['mix_result'], $cid );
	update_field( 'results', $d['results'], $cid );
	update_field( 'final_text', $d['final'], $cid );
}

// ── Сторінки ────────────────────────────────────────────────────────
// Слаги звʼязані з картою 301. Ті, що «нове», старого відповідника не мають.
$pages = [
	[ 'home',                      'Головна',                     '' ],
	[ 'pro-nas',                   'Про нас',                     'page-about.php' ],
	[ 'komanda',                   'Команда',                     'page-team.php' ],
	[ 'otzyvy',                    'Відгуки',                     'page-reviews.php' ],
	[ 'galereya',                  'Галерея',                     'page-gallery.php' ],
	[ 'kalkulyator',               'Калькулятор курсу',           'page-calculator.php' ],
	[ 'podbor-motoczikla',         'Підбір мотоцикла',            'page-bikepick.php' ],
	[ 'sertifikat',                'Подарунковий сертифікат',     'page-certificate.php' ],
	[ 'kontakty',                  'Контакти',                    'page-contacts.php' ],
	[ 'zapys',                     'Записатися на заняття',       'page-booking.php' ],
	[ 'polityka-konfidencijnosti', 'Політика конфіденційності',   'page-legal.php' ],
];

$page_ids = [];
foreach ( $pages as [ $slug, $title, $tpl ] ) {
	$id = fr_seed_post( 'page', $slug, [ 'post_title' => $title ] );
	$page_ids[ $slug ] = $id;
	if ( $tpl && locate_template( $tpl ) ) {
		update_post_meta( $id, '_wp_page_template', $tpl );
	} elseif ( $tpl ) {
		WP_CLI::warning( 'шаблону ' . $tpl . ' у темі немає — сторінка піде на page.php' );
	}
	WP_CLI::log( sprintf( '  сторінка %-28s → /%s/', $title, $slug ) );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page_ids['home'] );
update_option( 'page_for_posts', 0 );
update_option( 'wp_page_for_privacy_policy', $page_ids['polityka-konfidencijnosti'] );

// ── Тексти сторінки контактів ───────────────────────────────────────
$kc = $page_ids['kontakty'];
wp_update_post( [
	'ID'           => $kc,
	'post_title'   => 'Контакти FreeRide',
	'post_excerpt' => 'Звʼяжіться з нами, щоб отримати консультацію, обрати курс або записатися на навчання.',
] );
update_field( 'loc_eyebrow', 'Наша локація', $kc );
// Назва без слова «майданчик»: узимку заняття в класі, і заголовок
// має підходити обом адресам.
update_field( 'loc_title',   'Де нас знайти', $kc );
// Метро окремим рядком більше немає: літній майданчик біля
// Лівобережної, зимовий клас на Братиславській ні до якої станції не
// близький, а поле на сторінці одне. Орієнтир тепер у самій адресі —
// він їде разом із нею й не застаріває при зміні сезону.
update_field( 'loc_metro',   '', $kc );
// Адресу більше не ховаємо: обидві точні й є на картах. Про теорію й
// практику сказано окремо, бо «5-й поверх сервісного центру» читається
// як аудиторія, і людина думає, що їздити доведеться кудись іще.
update_field( 'loc_note',    'і теорія, і практика на місці; схему проїзду надсилаємо після запису', $kc );
update_field( 'form_title',  'Звʼяжіться з нами', $kc );
update_field( 'form_button', 'Надіслати запит', $kc );
update_field( 'form_success','Дякуємо! Передзвонимо найближчим часом.', $kc );
update_field( 'form_topics', array_map(
	static fn( $t ) => [ 'topic' => $t ],
	[ 'Обрати курс', 'Пробний урок', 'Подарунковий сертифікат', 'Підбір мотоцикла', 'Інше питання' ]
), $kc );
update_field( 'book_title',  'Найпростіший спосіб — забронювати час онлайн', $kc );
update_field( 'book_text',   'Оберіть зручну дату, курс і одразу оплатіть заняття в системі Appointer.', $kc );
update_field( 'book_button', 'Записатися на заняття', $kc );
update_field( 'book_url',    'https://get.appointer.ua/', $kc );
update_field( 'benefits', [
	[ 'icon' => 'i-pin',    'title' => 'Два майданчики', 'text' => 'літній і зимовий' ],
	[ 'icon' => 'i-moto',   'title' => 'Парковка',       'text' => 'для авто і мотоциклів' ],
	[ 'icon' => 'i-helmet', 'title' => 'Сучасна інфраструктура', 'text' => 'та безпечний майданчик' ],
	[ 'icon' => 'i-shield', 'title' => 'Комфортні умови','text' => 'навчання' ],
], $kc );

// Запасний графік — той самий літній; чинний береться з сезонних полів.
update_field( 'hours', 'Вівторок – неділя, 10:00 – 19:00', 'option' );
update_field( 'map_url', 'https://maps.app.goo.gl/j6JGWzyf7kenwqrx7', 'option' );

// ── Інструктори ─────────────────────────────────────────────────────
// Імена й досвід — із макета «Про нас», замовником ще не підтверджені.
// Останнє число — companyUserId з Appointer: по ньому на картку
// підтягується оцінка учнів. Звʼязок явний, бо збіг імен ненадійний.
// Слаг латиницею задано явно: `sanitize_title` лишає кирилицю, і адреса
// перетворюється на відсоткові коди, які неможливо ні прочитати, ні
// переслати. Решта сайту теж латиницею.
// Олексій, Ігор і Марія були тестовими іменами з макета: вони
// лишаються в CRM, але зі сайту йдуть у чернетки (див. нижче), бо
// видалення забрало б і відгуки, які на них посилаються.
// Досвід Костянтина взято з блоку засновника на «Про нас», не вигадано.
//
// Руслан і Андрій додані 2026-12-02 на прохання замовника. Записів
// вони поки не беруть: у CRM їм не заведено робочого графіка, тож
// вільних годин у них немає й у форму вони не потрапляють. Прізвищ,
// стажу, цитати й фото ми не знаємо — поля лишаються порожніми, і
// шаблон їх просто не малює. Їх має дати замовник.
$mates = [
	[ 'Костянтин Колот', 'Засновник і головний інструктор', '7+ років у навчанні', 10, 29854, 'kostiantyn', 'Костянтина' ],
	[ 'Руслан',          'Інструктор',                      '',                    20, 29881, 'ruslan',     'Руслана' ],
	[ 'Андрій',          'Інструктор',                      '',                    30, 29882, 'andrii',     'Андрія' ],
];
$mate_live = [];
foreach ( $mates as [ $name, $role, $exp, $ord, $apid, $slug, $gen ] ) {
	$mid = fr_seed_post( 'fr_mate', $slug, [
		'post_title' => $name,
		'menu_order' => $ord,
	] );
	update_field( 'role', $role, $mid );
	update_field( 'experience', $exp, $mid );
	update_field( 'appointer_id', $apid, $mid );
	update_field( 'name_gen', $gen, $mid );
	$mate_live[] = $mid;
}

// Хто був у списку раніше, а тепер ні — у чернетки, не у видалення.
// На інструкторів посилаються відгуки; видалити запис означало б
// осиротити їх. А повернути людину — просто дописати рядок вище.
foreach ( get_posts( [
	'post_type'   => 'fr_mate',
	'post_status' => 'publish',
	'numberposts' => -1,
	'fields'      => 'ids',
	'exclude'     => $mate_live,
] ) as $gone ) {
	wp_update_post( [ 'ID' => $gone, 'post_status' => 'draft' ] );
	WP_CLI::log( '  інструктор у чернетки: ' . get_the_title( $gone ) );
}
WP_CLI::log( '  інструкторів: ' . count( $mates ) );

// ── Соцмережі ───────────────────────────────────────────────────────
// Посилання взяті з живого старого сайту, не вигадані.
update_field( 'socials', [
	[ 'kind' => 'ig', 'url' => 'https://www.instagram.com/freeridekievua/' ],
	// Саме kyiv, не kiev: посилання зі старого сайту веде сюди через
	// 301, а freeride.kiev.ua сторінки не віддає взагалі.
	[ 'kind' => 'fb', 'url' => 'https://www.facebook.com/freeride.kyiv.ua/' ],
	[ 'kind' => 'yt', 'url' => 'https://www.youtube.com/channel/UCT4MeFFmHkUqWR6xDjjfBhg' ],
], 'option' );

// ── Тексти сторінки галереї ─────────────────────────────────────────
$gl = $page_ids['galereya'];
wp_update_post( [
	'ID'           => $gl,
	'post_title'   => 'Медіа FreeRide',
	'post_excerpt' => 'Навчання, події, люди та мотоцикли — життя нашої школи в фото і відео.',
] );
update_field( 'eyebrow', 'Фото / Відео / Життя школи', $gl );
update_field( 'featured', [
	[ 'kind' => 'video', 'tag' => 'Тренування', 'title' => 'Тренування в місті', 'length' => '4:36' ],
	[ 'kind' => 'photo', 'tag' => 'Тренування', 'title' => '' ],
	[ 'kind' => 'photo', 'tag' => 'Спільнота',  'title' => '' ],
], $gl );
update_field( 'albums', [
	[ 'title' => 'Навчання',  'tag' => 'Тренування', 'count' => 320 ],
	[ 'title' => 'Подорожі',  'tag' => 'Спільнота',  'count' => 148 ],
	[ 'title' => 'Події',     'tag' => 'Події',      'count' => 97 ],
	[ 'title' => 'За кадром', 'tag' => 'Спільнота',  'count' => 73 ],
	[ 'title' => 'Мотоцикли', 'tag' => 'Тренування', 'count' => 102 ],
], $gl );
update_field( 'cta_title',  'Більше контенту в наших соцмережах', $gl );
update_field( 'cta_button', 'Підписатися на FreeRide', $gl );
update_field( 'cta_url',    'https://www.instagram.com/freeridekievua/', $gl );

// ── Головна ─────────────────────────────────────────────────────────
$fp = $page_ids['home'];
wp_update_post( [ 'ID' => $fp, 'post_title' => 'Головна' ] );
update_field( 'hero_sub',   'Навчись керувати мотоциклом впевнено, безпечно та з задоволенням.', $fp );
update_field( 'hero_motto', 'Якість перемагає кількість', $fp );
update_field( 'video_label','Дивитись відео', $fp );
update_field( 'perks', [
	[ 'icon' => 'i-shield', 'title' => 'Безпека',           'text' => 'на першому місці' ],
	[ 'icon' => 'i-layers', 'title' => 'Системне навчання', 'text' => 'за чіткою методикою' ],
	[ 'icon' => 'i-people', 'title' => 'Досвідчені',        'text' => 'інструктори-практики' ],
], $fp );
update_field( 'rider_lede', 'Твій прогрес у навчанні', $fp );
update_field( 'rider_points', array_map(
	static fn( $t ) => [ 'text' => $t ],
	[ '50 ключових навичок', 'Оцінювання після занять', 'Прозорий результат' ]
), $fp );
update_field( 'rider_text', "Відстежуй свій розвиток,\nпрогрес і наступні цілі.", $fp );
update_field( 'rider_url',  '#rider', $fp );
update_field( 'quote_text',   'Чітка методика, професійний підхід і реальні навички, які працюють у місті. Рекомендую!', $fp );
update_field( 'quote_author', 'Андрій, випускник FreeRide', $fp );
update_field( 'quote_rating', 5, $fp );
update_field( 'final_text',   'Запишись на пробний урок і відчуй, як це — впевнено керувати мотоциклом.', $fp );

// ── Про нас ─────────────────────────────────────────────────────────
$ab = $page_ids['pro-nas'];
wp_update_post( [
	'ID'           => $ab,
	'post_title'   => 'Про нас',
	'post_excerpt' => 'Мотошкола, яка вчить керувати свідомо: від перших метрів на майданчику до впевненого руху в місті.',
] );
update_field( 'founder_name',  'Колот Костянтин', $ab );
update_field( 'founder_role',  'Засновник і керівник мотошколи FreeRide.', $ab );
update_field( 'founder_quote', 'Мотоцикли — це моя пристрасть, шлях розвитку та свободи. Я створив FreeRide, щоб ділитися досвідом, формувати правильну культуру керування та готувати впевнених, уважних і відповідальних мотоциклістів.', $ab );
update_field( 'founder_sign',  'К. Колот', $ab );
update_field( 'founder_facts', [
	[ 'icon' => 'i-moto',   'value' => '15+ років', 'label' => 'досвіду на мотоциклах' ],
	[ 'icon' => 'i-people', 'value' => '7+ років',  'label' => 'досвіду в навчанні' ],
	[ 'icon' => 'i-medal',  'value' => '1 500+',    'label' => 'випускників' ],
	[ 'icon' => 'i-shield', 'value' => 'Ветеран',   'label' => 'російсько-української війни' ],
], $ab );
update_field( 'mission_text', 'Формувати свідомих і безпечних мотоциклістів, які впевнено почуваються на дорозі в місті та за його межами.', $ab );
update_field( 'principles', [
	[ 'icon' => 'i-shield', 'title' => "Безпека\nперш за все" ],
	[ 'icon' => 'i-cap',    'title' => "Якість\nнавчання" ],
	[ 'icon' => 'i-people', 'title' => "Повага\nі партнерство" ],
	[ 'icon' => 'i-target', 'title' => "Реальні\nрезультати" ],
], $ab );
update_field( 'stats', [
	[ 'icon' => 'i-people', 'value' => '1 500+', 'label' => 'випускників' ],
	[ 'icon' => 'i-star',   'value' => '4.9/5',  'label' => 'середня оцінка' ],
	[ 'icon' => 'i-cal',    'value' => '98%',    'label' => 'рекомендують нас' ],
	[ 'icon' => 'i-moto',   'value' => '4',      'label' => 'рівні навчання' ],
	[ 'icon' => 'i-pin',    'value' => 'Київ',   'label' => 'навчальний майданчик' ],
], $ab );
update_field( 'steps', [
	[ 'icon' => 'i-cone',   'title' => 'Поетапна програма',           'text' => 'від базових навичок до впевненого руху в місті' ],
	[ 'icon' => 'i-target', 'title' => 'Практика в реальних умовах',  'text' => 'майданчик, місто, різні сценарії' ],
	[ 'icon' => 'i-chart',  'title' => 'Вимірюваний прогрес',         'text' => 'Rider Card та чіткі критерії оцінювання' ],
	[ 'icon' => 'i-cert',   'title' => 'Результат',                   'text' => 'сертифікат про успішне завершення курсу' ],
], $ab );
update_field( 'gear_chips', [
	[ 'icon' => 'i-helmet', 'text' => 'Сучасні мотоцикли' ],
	[ 'icon' => 'i-jacket', 'text' => 'Повний комплект екіпірування' ],
	[ 'icon' => 'i-wrench', 'text' => 'Регулярне обслуговування' ],
], $ab );
update_field( 'final_text', 'Запишіться на пробний урок — і почніть з першого впевненого метра.', $ab );

// ── Команда ─────────────────────────────────────────────────────────
wp_update_post( [
	'ID'           => $page_ids['komanda'],
	'post_excerpt' => 'Інструктори-практики, які щодня їздять самі й вчать їздити інших.',
] );

// ── Подарунковий сертифікат ─────────────────────────────────────────
// Текст перенесено зі старої сторінки, доповнено тим, чого там бракувало:
// кроками замовлення. Номінали й термін дії замовник ще не назвав.
$ct = $page_ids['sertifikat'];
wp_update_post( [
	'ID'           => $ct,
	'post_excerpt' => 'Подарунок, який запамʼятається: перше заняття або цілий курс у мотошколі. Сертифікат іде в конверті, доставка — у день замовлення.',
] );
update_field( 'card_caption',  'Подарунковий сертифікат', $ct );
update_field( 'card_note',     'Мотошкола FreeRide · Київ', $ct );
update_field( 'card_value',    '5 000 грн', $ct );      // умовний номінал
update_field( 'card_term',     'діє 12 місяців', $ct );  // умовний термін
update_field( 'envelope_note', 'Сертифікат іде в комплекті з конвертом', $ct );
update_field( 'gifts', [
	[ 'title' => 'Пробний урок', 'icon' => 'i-cal',   'course' => $ids['probnyj'],
	  'text' => 'Година з інструктором: мотоцикл, екіпірування й оцінка навичок.' ],
	[ 'title' => 'Будь-який курс', 'icon' => 'i-medal', 'course' => 0,
	  'text' => 'Від перших метрів на майданчику до впевненого руху в місті.',
	  'price_note' => 'від ' . number_format_i18n( (int) get_field( 'price', $ids['gorod'] ) ) . ' грн' ],
	[ 'title' => 'Сертифікат на суму', 'icon' => 'i-cert', 'course' => 0,
	  'text' => 'Номінали 2 000, 5 000 і 10 000 грн — отримувач сам обирає програму.',
	  'price_note' => 'від 2 000 грн' ],
], $ct );
update_field( 'steps', [
	[ 'title' => 'Обираєте подарунок', 'text' => 'Урок, курс або власну суму — підкажемо, що краще для новачка.' ],
	[ 'title' => 'Ми готуємо сертифікат', 'text' => 'Іменний, у фірмовому конверті. Електронний — одразу.' ],
	[ 'title' => 'Вручаєте', 'text' => 'Отримувач телефонує нам і обирає зручну дату першого заняття.' ],
], $ct );
update_field( 'delivery', [
	[ 'icon' => 'i-mail',  'title' => 'Електронний',  'text' => 'Надсилаємо файлом одразу після оплати — встигнете навіть за годину до свята.' ],
	[ 'icon' => 'i-pin',   'title' => 'Самовивіз',    'text' => 'Забираєте на майданчику у Києві.' ],
	[ 'icon' => 'i-ext',   'title' => 'Нова Пошта',   'text' => 'Відправляємо у будь-яке відділення по Україні.' ],
], $ct );
update_field( 'form_intro', 'Залиште номер — передзвонимо, підкажемо номінал і оформимо сертифікат.', $ct );

// ── Підбір мотоцикла ────────────────────────────────────────────────
// Кроки й модель оплати — зі старої сторінки, слово в слово за змістом.
$pk = $page_ids['podbor-motoczikla'];
wp_update_post( [
	'ID'           => $pk,
	'post_excerpt' => 'Підберемо мотоцикл під ваш бюджет і зріст, перевіримо документи, проведемо діагностику й поторгуємося з продавцем.',
] );
update_field( 'intro', 'Команда FreeRide підбере мотоцикл за вашими параметрами — за бюджетом, класом і моделлю. Працюємо в індивідуальному порядку й доводимо справу до кінця.', $pk );
update_field( 'steps', [
	[ 'title' => 'Визначаємося з моделлю',  'text' => 'Клас, кубатура й посадка під ваш зріст і досвід.' ],
	[ 'title' => 'Шукаємо за бюджетом',     'text' => 'Добираємо варіанти, які справді відповідають вашим вимогам.' ],
	[ 'title' => 'Перевіряємо документи',   'text' => 'Легальність і номери транспортного засобу — ще до виїзду до продавця.' ],
	[ 'title' => 'Виїжджаємо на огляд',     'text' => 'Дивимося мотоцикл живцем і складаємо детальний звіт.' ],
	[ 'title' => 'Проводимо діагностику',   'text' => 'Професійний огляд технічного стану.' ],
	[ 'title' => 'Торгуємося з продавцем',  'text' => 'Аргументовано, спираючись на результати діагностики.' ],
	[ 'title' => 'Супроводжуємо купівлю',   'text' => 'До повного завершення оформлення транспортного засобу.' ],
], $pk );
update_field( 'deliverables', [
	[ 'icon' => 'i-doc',    'title' => 'Детальний звіт',     'text' => 'Що з мотоциклом не так і скільки коштує це полагодити.' ],
	[ 'icon' => 'i-shield', 'title' => 'Перевірені документи','text' => 'Номери й папери — до того, як ви віддали гроші.' ],
	[ 'icon' => 'i-wrench', 'title' => 'Діагностика',        'text' => 'Технічний стан очима майстра, а не продавця.' ],
], $pk );
update_field( 'price_first',       '100 $', $pk );
update_field( 'price_first_note',  'Обовʼязкова передоплата за роботу: пошук, перевірку документів і виїзд на огляд.', $pk );
update_field( 'price_second',      'Половина торгу', $pk );
update_field( 'price_second_note', 'Половина суми, яку наш фахівець виторгував у продавця за результатами діагностики.', $pk );
update_field( 'price_logic',       'Не виторгували — не платите другу частину.', $pk );
update_field( 'proof_value', '50%+', $pk );
update_field( 'proof_text',  'клієнтів приходять за рекомендацією', $pk );
update_field( 'form_intro',  'Розкажіть, який мотоцикл шукаєте й на яку суму — передзвонимо й обговоримо.', $pk );

// ── Політика конфіденційності ───────────────────────────────────────
// Текст-риба. Справжній напишемо окремо: стара сторінка — чужий шаблон
// зі згадками liftmarketing і justclick.ru, її зміст брати не можна.
$pl = $page_ids['polityka-konfidencijnosti'];
$fish = '';
$sections = [
	'Які дані ми збираємо',
	'Навіщо нам ці дані',
	'Кому ми їх передаємо',
	'Скільки ми їх зберігаємо',
	'Файли cookie та аналітика',
	'Ваші права',
	'Як із нами звʼязатися',
];
foreach ( $sections as $h ) {
	$fish .= '<h2>' . $h . '</h2>' . "\n";
	$fish .= '<p><em>Текст цього розділу ще не написано.</em> Тут буде опис того, '
		. 'як сайт мотошколи насправді працює з персональними даними: форма заявки, '
		. 'запис через Appointer, кукі та аналітика. Заповнюється перед запуском.</p>' . "\n";
}
wp_update_post( [
	'ID'           => $pl,
	'post_content' => $fish,
	'post_excerpt' => '',
] );
update_field( 'updated', wp_date( 'Y-m-d' ), $pl );
update_field( 'show_toc', 1, $pl );

// ── Відгуки ─────────────────────────────────────────────────────────
// Демонстраційні. Реальні додаються з адмінки або приходять від учнів
// після заняття — для коду різниці немає.
$mate_ids = [];
foreach ( get_posts( [ 'post_type' => 'fr_mate', 'numberposts' => -1 ] ) as $m ) {
	$mate_ids[ $m->post_title ] = $m->ID;
}

$reviews = [
	[ 'Андрій К.',   'text',  5, 'bazovyj',     '',        '2026-10-28', 10,
	  'Дуже системний підхід. Пояснюють зрозуміло, без води, з акцентом на реальні навички. Після 15 годин відчуваю впевненість і на майданчику, і в місті. Рекомендую!' ],
	[ 'Олена М.',    'text',  5, 'polnyj-kurs', '',        '2026-10-14', 20,
	  'Боялася навіть сісти на мотоцикл. За повний курс страх зник, зʼявилося розуміння, що робити в місті. Окреме спасибі за спокій інструктора — жодного тиску.' ],
	[ 'Сергій Б.',   'text',  5, 'intensiv',    '',        '2026-09-30', 30,
	  'Брав інтенсив після довгої перерви в їзді. За десять годин повернув усе, що забув, і навчився гальмувати так, як раніше не вмів.' ],
	[ 'Дмитро Л.',   'text',  4, 'gorod',       '',        '2026-09-12', 40,
	  'Чітка підготовка до іспиту: вправи ті самі, помилки розбирають одразу. Єдине — хотілося б більше годин, пʼяти мені особисто було замало.' ],
	[ 'Вікторія П.', 'text',  5, 'bazovyj',     '',        '2026-08-21', 50,
	  'Найкраще в курсі — виїзд у місто. Один раз проїхати потік з інструктором поруч вартий десяти пояснень на словах.' ],
	[ 'Назар Т.',    'video', 5, 'bazovyj',     '',        '2026-10-05', 10,
	  'Мій шлях від майданчика до впевненого руху в місті' ],
	[ 'Ірина С.',    'video', 5, 'polnyj-kurs', '',        '2026-09-18', 20,
	  'Як я пройшла повний курс і здала на категорію А' ],
	[ 'Юрій В.',     'video', 5, 'intensiv',    '',        '2026-08-02', 30,
	  'Повернувся в сідло після десяти років перерви' ],
];
$vlen = [ 'Назар Т.' => '4:17', 'Ірина С.' => '5:42', 'Юрій В.' => '3:28' ];

foreach ( $reviews as [ $who, $kind, $rate, $course, $mate, $date, $ord, $body ] ) {
	$rid = fr_seed_post( 'fr_review', sanitize_title( $who . '-' . $date ), [
		'post_title'   => $who,
		'post_content' => 'video' === $kind ? '' : $body,
		'menu_order'   => $ord,
	] );
	if ( 'video' === $kind ) {
		wp_update_post( [ 'ID' => $rid, 'post_title' => $body ] );
		update_field( 'video_length', $vlen[ $who ] ?? '', $rid );
	}
	update_field( 'kind',   $kind, $rid );
	update_field( 'rating', $rate, $rid );
	update_field( 'given',  $date, $rid );
	update_field( 'source', 'site', $rid );
	update_field( 'course', $ids[ $course ] ?? 0, $rid );
	update_field( 'mate',   $mate ? ( $mate_ids[ $mate ] ?? 0 ) : 0, $rid );
}
WP_CLI::log( '  відгуків: ' . count( $reviews ) );

// Відеовідгук показує імʼя автора окремо від назви ролика
foreach ( [ 'Назар Т.', 'Ірина С.', 'Юрій В.' ] as $who ) { /* імена лишаються в полі given нижче */ }

// ── Сторінка «Відгуки» ──────────────────────────────────────────────
$rv = $page_ids['otzyvy'];
wp_update_post( [
	'ID'           => $rv,
	'post_title'   => 'Відгуки про FreeRide',
	'post_excerpt' => 'Що кажуть ті, хто вже проїхав свої перші кілометри з нами.',
] );
update_field( 'stats', [
	[ 'icon' => 'i-check',  'value' => '98%',    'label' => 'рекомендують нас' ],
	[ 'icon' => 'i-people', 'value' => '1 500+', 'label' => 'випускників' ],
], $rv );
// Цифри зняті з самого профілю на Картах 2026-12-02, не з макета:
// «500+ відгуків» там стояло з ТЗ і не підтверджувалося нічим.
update_field( 'google_url',    'https://www.google.com/maps/place/?q=place_id:ChIJMdloke7P1EARmA-kUftJsDA', $rv );
update_field( 'google_rating', '4.9', $rv );
update_field( 'google_count',  '161 відгук на Картах', $rv );

// Віджет Elfsight з відгуками Google і Facebook — той самий, що стоїть
// на старому сайті (акаунт замовника, застосунок All-in-One Reviews).
update_field( 'elfsight_app', 'e84b5858-0070-47d8-8109-2be7280e8422', $rv );
update_field( 'press', [
	[ 'name' => 'Motorcycle.ua' ],
	[ 'name' => 'AUTO.RIA' ],
	[ 'name' => 'Ми — ветерани' ],
], $rv );

// ── Yoast ───────────────────────────────────────────────────────────
// Налаштування пошукової видачі, які Yoast з коробки має англійськими
// і однаковими для всіх сайтів: «Курси Archive», «Page not found»,
// порожня організація і жодної картинки для посилань у месенджерах.
//
// Заголовки й описи окремих сторінок тут НЕ чіпаємо: вони складаються
// в `freeride-core/inc/seo.php` з полів курсу чи інструктора, і поле
// в адмінці завжди перемагає код. Два місця з тим самим текстом
// розійшлися б у перший же тиждень.
//
// Зі старого сайту переносити було нічого: опис мали 50 сторінок зі
// 158, майже всі — автоматично зліплені з першого абзацу, з телефоном,
// якого вже немає. Те, що справді треба зберегти, — адреси; вони
// в deploy/redirects/.

// Картка для посилань: 1200×630, бо наші кадри 2.33:1, а месенджери
// чекають 1.91:1 і ріжуть як доведеться.
// Шукаємо за власною позначкою, а не за слагом: слаг вкладення WordPress
// робить із ЗАГОЛОВКА, а не з імені файлу, тож «og-default» там ніколи
// не з'явиться — і сідер на другому запуску заливав копію.
$og_id = 0;
$og_found = get_posts( [
	'post_type' => 'attachment', 'post_status' => 'inherit',
	'numberposts' => 1, 'fields' => 'ids',
	'meta_key' => '_fr_og_default', 'meta_value' => '1',
] );
if ( $og_found ) {
	$og_id = (int) $og_found[0];
} else {
	$og_src = WP_CONTENT_DIR . '/uploads/_in/og-default.jpg';
	if ( file_exists( $og_src ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$tmp = wp_tempnam( 'og-default.jpg' );
		copy( $og_src, $tmp );
		$og_id = media_handle_sideload(
			[ 'name' => 'og-default.jpg', 'tmp_name' => $tmp ],
			0,
			'Мотошкола FreeRide'
		);
		if ( is_wp_error( $og_id ) ) {
			WP_CLI::warning( 'картку для соцмереж не вдалося завантажити: ' . $og_id->get_error_message() );
			$og_id = 0;
		} else {
			update_post_meta( $og_id, '_fr_og_default', '1' );
		}
	}
}

$titles = (array) get_option( 'wpseo_titles', [] );
$titles = array_merge( $titles, [
	'separator'                    => 'sc-pipe',
	'title-home-wpseo'             => 'Мотошкола FreeRide у Києві — навчання на категорію А',
	'title-ptarchive-fr_course'    => 'Курси та ціни мотошколи FreeRide у Києві',
	'social-title-ptarchive-fr_course' => 'Курси мотошколи FreeRide',
	'title-404-wpseo'              => 'Сторінку не знайдено %%sep%% %%sitename%%',
	'title-search-wpseo'           => 'Пошук: %%searchphrase%% %%sep%% %%sitename%%',
	'title-archive-wpseo'          => '%%date%% %%page%% %%sep%% %%sitename%%',

	// Хлібні крихти Yoast показує і в розмітці для Google.
	'breadcrumbs-home'             => 'Головна',
	'breadcrumbs-sep'              => '›',
	'breadcrumbs-404crumb'         => 'Помилка 404: сторінку не знайдено',
	'breadcrumbs-archiveprefix'    => 'Архів',
	'breadcrumbs-searchprefix'     => 'Результати пошуку для',

	// Організація — те, з чого Google складає картку компанії.
	'company_or_person'            => 'company',
	'company_name'                 => 'Мотошкола FreeRide',
	'company_alternate_name'       => 'FreeRide',
] );
if ( $og_id ) {
	$titles['company_logo']    = wp_get_attachment_url( $og_id );
	$titles['company_logo_id'] = $og_id;
}
update_option( 'wpseo_titles', $titles );

$social = (array) get_option( 'wpseo_social', [] );
$social = array_merge( $social, [
	'facebook_site'    => 'https://www.facebook.com/freeride.kyiv.ua/',
	'instagram_url'    => 'https://www.instagram.com/freeridekievua/',
	'youtube_url'      => 'https://www.youtube.com/channel/UCT4MeFFmHkUqWR6xDjjfBhg',
	'twitter_card_type' => 'summary_large_image',
] );
if ( $og_id ) {
	$social['og_default_image']    = wp_get_attachment_url( $og_id );
	$social['og_default_image_id'] = $og_id;
}
update_option( 'wpseo_social', $social );

WP_CLI::log( '  Yoast: налаштовано' . ( $og_id ? ', картка для соцмереж #' . $og_id : ', БЕЗ картки для соцмереж' ) );

// ── Послуги в Appointer ─────────────────────────────────────────────
// Кожному курсу — своя послуга, інакше в CRM не видно, на яку програму
// записалися. Сідер лише звіряє: створює, чого немає, і підтягує ціну,
// якщо її змінили на сайті. Нічого не видаляє — на стару послугу
// можуть посилатися записи.
if ( function_exists( 'fr_services_sync' ) && function_exists( 'fr_ap_ready' ) && fr_ap_ready() ) {
	foreach ( fr_services_sync( true ) as [ $kind, $line ] ) {
		if ( 'ok' !== $kind ) {
			WP_CLI::log( '  послуга ' . $kind . ': ' . $line );
		}
	}
} else {
	WP_CLI::log( '  послуги Appointer: пропущено, немає ключа' );
}

// ── Лічильники ──────────────────────────────────────────────────────
// Ставимо лише як початкове значення: якщо поле вже заповнене в
// «Налаштування → Аналітика», сідер його не чіпає. Інакше кожен
// запуск затирав би те, що маркетолог поміняв сам.
//
// Спершу був UA-169829716-1 — не GA4, хоч його так і передали:
// Universal Analytics Google вимкнув у липні 2023-го, тег вантажився,
// а дані нікуди не йшли. 2026-12-03 замовник дав контейнер Tag Manager
// GTM-PM29C5M5, тож рахує тепер він, а все інше (GA4, Pixel) вішають
// тегами всередині контейнера, не в коді сайту.
foreach ( [
	'gtm_id'     => 'GTM-PM29C5M5',
	'clarity_id' => 'zmbq5joccq',
] as $opt => $value ) {
	if ( '' === trim( (string) get_field( $opt, 'option' ) ) ) {
		update_field( $opt, $value, 'option' );
		WP_CLI::log( '  лічильник ' . $opt . ' = ' . $value );
	}
}

// Мертвий UA прибираємо разово й лише його: поле заповнювали ми, не
// маркетолог, і лишати в налаштуваннях номер, який нічого не рахує,
// означає колись повірити, що аналітика є.
if ( 'UA-169829716-1' === trim( (string) get_field( 'ga4_id', 'option' ) ) ) {
	update_field( 'ga4_id', '', 'option' );
	WP_CLI::log( '  лічильник ga4_id: прибрано мертвий UA-169829716-1' );
}

// ── Меню ────────────────────────────────────────────────────────────
foreach ( [ 'primary' => 'Головне меню', 'footer' => 'Підвал' ] as $loc => $name ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( $name );
	} else {
		$menu_id = (int) $menu->term_id;
		foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $it ) {
			wp_delete_post( $it->ID, true );
		}
	}

	$items = 'primary' === $loc
		? [
			[ 'Навчання',    get_post_type_archive_link( 'fr_course' ) ],
			[ 'Калькулятор', get_permalink( $page_ids['kalkulyator'] ) ],
			[ 'Відгуки',     get_permalink( $page_ids['otzyvy'] ) ],
			[ 'Про нас',     get_permalink( $page_ids['pro-nas'] ) ],
			[ 'Галерея',     get_permalink( $page_ids['galereya'] ) ],
			[ 'Контакти',    get_permalink( $page_ids['kontakty'] ) ],
		]
		: [
			[ 'Усі курси та ціни',       get_post_type_archive_link( 'fr_course' ) ],
			[ 'Калькулятор курсу',       get_permalink( $page_ids['kalkulyator'] ) ],
			[ 'Відгуки',                 get_permalink( $page_ids['otzyvy'] ) ],
			[ 'Команда',                 get_permalink( $page_ids['komanda'] ) ],
			[ 'Подарунковий сертифікат', get_permalink( $page_ids['sertifikat'] ) ],
			[ 'Підбір мотоцикла',        get_permalink( $page_ids['podbor-motoczikla'] ) ],
		];

	foreach ( $items as $i => [ $title, $url ] ) {
		wp_update_nav_menu_item( $menu_id, 0, [
			'menu-item-title'    => $title,
			'menu-item-url'      => $url,
			'menu-item-status'   => 'publish',
			'menu-item-position' => $i + 1,
		] );
	}
	$locations = get_theme_mod( 'nav_menu_locations', [] );
	$locations[ $loc ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

delete_transient( 'fr_pricing_payload' );
flush_rewrite_rules();
WP_CLI::success( 'Наповнено.' );
