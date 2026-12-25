<?php
/**
 * Опис полів.
 *
 * Поля оголошені кодом, а не накликані в адмінці. Це навмисно:
 * опис лежить у git, їде на бойовий сервер разом із релізом і не
 * потребує переносу бази. Редактор у адмінці бачить звичайні поля
 * й нічого про це не знає, зате випадково зламати схему не може.
 *
 * Плагін — Secure Custom Fields (форк ACF від Automattic, безкоштовний).
 * Функції лишилися з префіксом acf_, тож код сумісний і з ACF Pro,
 * якщо колись знадобиться перейти.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Іконки зі спрайта теми. Ключ — id у <defs>, значення — підпис у списку. */
function fr_icon_choices(): array {
	return [
		'i-cone'    => 'Конус (майданчик)',
		'i-gauge'   => 'Спідометр (контроль)',
		'i-road'    => 'Дорога (місто)',
		'i-medal'   => 'Медаль (повний курс)',
		'i-moto'    => 'Мотоцикл',
		'i-scooter' => 'Скутер',
		'i-city'    => 'Місто',
		'i-target'  => 'Мішень',
		'i-layers'  => 'Шари',
		'i-bolt'    => 'Блискавка',
		'i-shield'  => 'Щит',
	];
}

/**
 * `viber://` у білому списку протоколів.
 *
 * WordPress пропускає лише свій перелік, і `esc_url` мовчки віддає
 * порожній рядок для всього іншого. Через це посилання на Viber
 * на всьому сайті виходило як `<a href="">` — тобто вело на ту саму
 * сторінку. Без перевірки коду таке майже не помітно: іконка на місці,
 * натискається, нічого не відбувається.
 */
add_filter( 'kses_allowed_protocols', static function ( array $protocols ): array {
	$protocols[] = 'viber';
	return $protocols;
} );

add_action( 'acf/init', static function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	// ── Сторінки налаштувань ────────────────────────────────────────
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page( [
			'page_title' => 'Ціни та калькулятор',
			'menu_title' => 'Ціни',
			'menu_slug'  => 'fr-pricing',
			'parent_slug'=> 'edit.php?post_type=' . FR_COURSE,
			'capability' => 'edit_pages',
			'autoload'   => true,
		] );
		acf_add_options_page( [
			'page_title' => 'Контакти та реквізити',
			'menu_title' => 'Контакти сайту',
			'menu_slug'  => 'fr-contacts',
			'icon_url'   => 'dashicons-phone',
			'position'   => 22,
			'capability' => 'edit_pages',
			'autoload'   => true,
		] );
	}

	// ── Курс ────────────────────────────────────────────────────────
	acf_add_local_field_group( [
		'key'      => 'group_fr_course',
		'title'    => 'Дані курсу',
		'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => FR_COURSE ] ] ],
		'position' => 'normal',
		'style'    => 'default',
		'fields'   => [
			[
				'key' => 'field_fr_code', 'name' => 'code', 'label' => 'Код курсу',
				'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 25 ],
				'instructions' => 'STARTER, CONTROL, STREET, ADVANCED. Показується великими літерами на картках.',
			],
			[
				'key' => 'field_fr_legacy', 'name' => 'legacy', 'label' => 'Стара назва',
				'type' => 'text', 'wrapper' => [ 'width' => 25 ],
				'instructions' => 'EXAM, INTENSIVE, BASIC. Дрібним під кодом, щоб давні учні впізнали курс. Порожньо — не показується.',
			],
			[
				'key' => 'field_fr_icon', 'name' => 'icon', 'label' => 'Іконка',
				'type' => 'select', 'choices' => fr_icon_choices(),
				'default_value' => 'i-cone', 'wrapper' => [ 'width' => 25 ],
			],
			[
				'key' => 'field_fr_price', 'name' => 'price', 'label' => 'Ціна, грн',
				'type' => 'number', 'required' => 1, 'min' => 0, 'step' => 100,
				'wrapper' => [ 'width' => 25 ],
				'instructions' => 'Ціна всього пакета. Кількість годин сайт рахує сам зі складу нижче. Якщо програма складається індивідуально — увімкніть «ціну за годину» поруч.',
			],
			[
				'key' => 'field_fr_hourly', 'name' => 'hourly', 'label' => 'Ціна за годину',
				'type' => 'true_false', 'ui' => 1, 'default_value' => 0,
				'wrapper' => [ 'width' => 25 ],
				'instructions' => 'Увімкніть для курсів без фіксованої програми: ціна покажеться як «від N грн/год», а не як вартість пакета.',
			],
			[
				'key' => 'field_fr_summary', 'name' => 'summary', 'label' => 'Короткий опис',
				'type' => 'textarea', 'rows' => 2, 'new_lines' => '',
				'instructions' => 'Один рядок під назвою на картці курсу. До ~90 символів.',
			],
			[
				'key' => 'field_fr_mix', 'name' => 'mix', 'label' => 'Склад годин',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати тип занять',
				'instructions' => 'З цього сайт рахує загальну кількість годин і будує калькулятор. Типи занять задаються в «Курси → Ціни».',
				'sub_fields' => [
					[
						'key' => 'field_fr_mix_type', 'name' => 'type', 'label' => 'Тип занять',
						'type' => 'select', 'choices' => [], 'required' => 1, 'wrapper' => [ 'width' => 60 ],
					],
					[
						'key' => 'field_fr_mix_hours', 'name' => 'hours', 'label' => 'Годин',
						'type' => 'number', 'min' => 0, 'required' => 1, 'wrapper' => [ 'width' => 40 ],
					],
				],
			],
			[
				'key' => 'field_fr_docs', 'name' => 'docs', 'label' => 'Категорії в ціні',
				'type' => 'checkbox', 'choices' => [ 'A' => 'А', 'A1' => 'А1' ],
				'default_value' => [ 'A' ], 'layout' => 'horizontal',
				'instructions' => 'Які категорії вже входять у вартість курсу. Калькулятор не продасть їх удруге.',
			],
			[
				'key' => 'field_fr_includes', 'name' => 'includes', 'label' => 'Що входить',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати пункт',
				'sub_fields' => [
					[ 'key' => 'field_fr_inc_text', 'name' => 'text', 'label' => 'Пункт', 'type' => 'text', 'required' => 1 ],
				],
			],
			[
				'key' => 'field_fr_for', 'name' => 'for_whom', 'label' => 'Для кого',
				'type' => 'textarea', 'rows' => 3,
			],
			[ 'key' => 'field_fr_tabA', 'label' => 'Сторінка курсу', 'type' => 'tab' ],
			[ 'key' => 'field_fr_kicker', 'name' => 'kicker', 'label' => 'Надзаголовок', 'type' => 'text', 'wrapper' => [ 'width' => 40 ], 'instructions' => 'Наприклад: Курс · Повний рівень' ],
			[
				'key' => 'field_fr_facts', 'name' => 'facts', 'label' => 'Плашки в шапці',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати плашку',
				'instructions' => 'Перша плашка з годинами додається сама — тут тільки решта.',
				'sub_fields' => [
					[ 'key' => 'field_fr_fa_i', 'name' => 'icon',  'label' => 'Іконка', 'type' => 'select', 'choices' => fr_icon_choices(), 'wrapper' => [ 'width' => 22 ] ],
					[ 'key' => 'field_fr_fa_t', 'name' => 'title', 'label' => 'Головне', 'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 33 ] ],
					[ 'key' => 'field_fr_fa_s', 'name' => 'text',  'label' => 'Уточнення', 'type' => 'text', 'wrapper' => [ 'width' => 45 ] ],
				],
			],
			[ 'key' => 'field_fr_vurl', 'name' => 'video_url',   'label' => 'Відео про курс', 'type' => 'url', 'wrapper' => [ 'width' => 45 ] ],
			[ 'key' => 'field_fr_vlen', 'name' => 'video_length','label' => 'Тривалість', 'type' => 'text', 'wrapper' => [ 'width' => 15 ] ],
			[ 'key' => 'field_fr_vimg', 'name' => 'video_poster','label' => 'Кадр з відео', 'type' => 'image', 'return_format' => 'id', 'wrapper' => [ 'width' => 40 ] ],
			[
				'key' => 'field_fr_why', 'name' => 'why', 'label' => 'Чому саме цей курс',
				'type' => 'repeater', 'layout' => 'block', 'button_label' => 'Додати причину',
				'sub_fields' => [
					[ 'key' => 'field_fr_w_img', 'name' => 'image', 'label' => 'Фото', 'type' => 'image', 'return_format' => 'id', 'wrapper' => [ 'width' => 30 ] ],
					[ 'key' => 'field_fr_w_i',   'name' => 'icon',  'label' => 'Іконка', 'type' => 'select', 'choices' => fr_icon_choices(), 'wrapper' => [ 'width' => 20 ] ],
					[ 'key' => 'field_fr_w_t',   'name' => 'title', 'label' => 'Назва', 'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 50 ] ],
					[ 'key' => 'field_fr_w_s',   'name' => 'text',  'label' => 'Пояснення', 'type' => 'text' ],
				],
			],
			[ 'key' => 'field_fr_mixres', 'name' => 'mix_result', 'label' => 'Підсумок складу годин', 'type' => 'textarea', 'rows' => 2, 'new_lines' => '', 'instructions' => 'Рядок у кінці блоку «із чого складаються години». Самі години рахуються зі складу вище.' ],
			[
				'key' => 'field_fr_res', 'name' => 'results', 'label' => 'Результат курсу',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати',
				'sub_fields' => [
					[ 'key' => 'field_fr_r_i', 'name' => 'icon',  'label' => 'Іконка', 'type' => 'select', 'choices' => fr_icon_choices(), 'wrapper' => [ 'width' => 25 ] ],
					[ 'key' => 'field_fr_r_t', 'name' => 'title', 'label' => 'Результат', 'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 75 ] ],
				],
			],
			[ 'key' => 'field_fr_ftxt', 'name' => 'final_text', 'label' => 'Текст у фінальному заклику', 'type' => 'text' ],
			[
				'key' => 'field_fr_nopromo', 'name' => 'no_promo', 'label' => 'Акції не знижують ціну',
				'type' => 'true_false', 'default_value' => 0, 'ui' => 1,
				'instructions' => 'Ціну цього курсу автоматичні акції не чіпають. Для пробного уроку та програм, де знижка вже закладена. Знижки за документом це не стосується: її дають на касі на будь-яку послугу, і на сторінці вона лишається.',
			],
			[
				'key' => 'field_fr_in_calc', 'name' => 'in_calculator', 'label' => 'Показувати в калькуляторі',
				'type' => 'true_false', 'default_value' => 1, 'ui' => 1,
				'instructions' => 'Пробний урок, наприклад, у калькуляторі не потрібен.',
			],
			[
				'key' => 'field_fr_kind', 'name' => 'kind', 'label' => 'Місце на головній',
				'type' => 'select', 'default_value' => 'level',
				'choices' => [
					'level'   => 'Сходинка навчання',
					'special' => 'Спеціальна програма',
					'trial'   => 'Пробний урок (окремий блок)',
				],
				'instructions' => 'Сходинки стоять у блоці «Оберіть свій рівень навчання», спеціальні програми — у блоці під ним. Пробний урок має власний блок і в списках не повторюється.',
			],
		],
	] );

	// ── Ціни та калькулятор ─────────────────────────────────────────
	acf_add_local_field_group( [
		'key'      => 'group_fr_pricing',
		'title'    => 'Прайс і калькулятор',
		'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'fr-pricing' ] ] ],
		'fields'   => [
			[
				'key' => 'field_fr_tab_cat', 'label' => 'Каталог курсів', 'type' => 'tab',
			],
			[
				'key' => 'field_fr_arch_title', 'name' => 'archive_title', 'label' => 'Заголовок каталогу',
				'type' => 'text', 'default_value' => 'Програми навчання',
				'instructions' => 'Великий заголовок на сторінці /motocourses/.',
			],
			[
				'key' => 'field_fr_arch_intro', 'name' => 'archive_intro', 'label' => 'Вступний абзац каталогу',
				'type' => 'textarea', 'rows' => 3, 'new_lines' => '',
			],
			[
				'key' => 'field_fr_tab_types', 'label' => 'Типи занять', 'type' => 'tab',
			],
			[
				'key' => 'field_fr_types', 'name' => 'lesson_types', 'label' => 'Типи занять',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати тип',
				'instructions' => 'Словник, з якого складаються курси. Ідентифікатор міняти не можна — на нього посилаються курси.',
				'sub_fields' => [
					[ 'key' => 'field_fr_t_id',   'name' => 'id',    'label' => 'Ідентифікатор', 'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 22 ] ],
					[ 'key' => 'field_fr_t_lbl',  'name' => 'label', 'label' => 'Назва',         'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 48 ] ],
					[ 'key' => 'field_fr_t_icon', 'name' => 'icon',  'label' => 'Іконка',        'type' => 'select', 'choices' => fr_icon_choices(), 'wrapper' => [ 'width' => 30 ] ],
					[ 'key' => 'field_fr_t_desc', 'name' => 'desc',  'label' => 'Що це дає', 'type' => 'text', 'instructions' => 'Один рядок для блоку «із чого складається курс» на сторінці курсу.' ],
				],
			],
			[
				'key' => 'field_fr_tab_extras', 'label' => 'Окремі заняття', 'type' => 'tab',
			],
			[
				'key' => 'field_fr_extras', 'name' => 'extras', 'label' => 'Заняття поштучно',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати позицію',
				'instructions' => 'Те, що людина може докупити годинами в калькуляторі.',
				'sub_fields' => [
					[ 'key' => 'field_fr_x_type', 'name' => 'type',  'label' => 'Тип занять', 'type' => 'select', 'choices' => [], 'required' => 1, 'wrapper' => [ 'width' => 30 ] ],
					[ 'key' => 'field_fr_x_lbl',  'name' => 'label', 'label' => 'Назва',      'type' => 'text',   'required' => 1, 'wrapper' => [ 'width' => 36 ] ],
					[ 'key' => 'field_fr_x_rate', 'name' => 'rate',  'label' => 'Грн/год',    'type' => 'number', 'required' => 1, 'min' => 0, 'wrapper' => [ 'width' => 17 ] ],
					[ 'key' => 'field_fr_x_max',  'name' => 'max',   'label' => 'Макс. годин','type' => 'number', 'default_value' => 20, 'min' => 1, 'wrapper' => [ 'width' => 17 ] ],
				],
			],
			[
				'key' => 'field_fr_docs_list', 'name' => 'documents', 'label' => 'Документи поштучно',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати документ',
				'sub_fields' => [
					[ 'key' => 'field_fr_d_id',    'name' => 'id',    'label' => 'Код',     'type' => 'text',   'required' => 1, 'wrapper' => [ 'width' => 15 ] ],
					[ 'key' => 'field_fr_d_lbl',   'name' => 'label', 'label' => 'Назва',   'type' => 'text',   'required' => 1, 'wrapper' => [ 'width' => 30 ] ],
					[ 'key' => 'field_fr_d_price', 'name' => 'price', 'label' => 'Грн',     'type' => 'number', 'required' => 1, 'min' => 0, 'wrapper' => [ 'width' => 15 ] ],
					[ 'key' => 'field_fr_d_note',  'name' => 'note',  'label' => 'Пояснення','type' => 'text',  'wrapper' => [ 'width' => 40 ] ],
				],
			],
			[
				'key' => 'field_fr_tab_custom', 'label' => 'Без пакета', 'type' => 'tab',
			],
			[
				'key' => 'field_fr_c_on', 'name' => 'custom_enabled', 'label' => 'Пропонувати збірку без пакета',
				'type' => 'true_false', 'default_value' => 1, 'ui' => 1,
				'instructions' => 'Пʼятий варіант у калькуляторі: людина платить тільки за окремі заняття.',
			],
			[ 'key' => 'field_fr_c_name',  'name' => 'custom_name',  'label' => 'Назва',   'type' => 'text', 'default_value' => 'Лише окремі заняття', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_c_badge', 'name' => 'custom_badge', 'label' => 'Плашка',  'type' => 'text', 'default_value' => 'БЕЗ ПАКЕТА', 'wrapper' => [ 'width' => 25 ] ],
			[ 'key' => 'field_fr_c_cta',   'name' => 'custom_cta',   'label' => 'Кнопка',  'type' => 'text', 'default_value' => 'Записатися на заняття', 'wrapper' => [ 'width' => 25 ] ],
			[ 'key' => 'field_fr_c_note',  'name' => 'custom_note',  'label' => 'Пояснення', 'type' => 'text', 'default_value' => 'Без пакета: платите тільки за ті заняття, які оберете в кроці 2.' ],
			[
				'key' => 'field_fr_tab_pay', 'label' => 'Оплата частинами', 'type' => 'tab',
			],
			[ 'key' => 'field_fr_pay_t', 'name' => 'pay_title', 'label' => 'Заголовок', 'type' => 'text', 'default_value' => 'Оплата частинами' ],
			[
				'key' => 'field_fr_pay_b', 'name' => 'pay_banks', 'label' => 'Банки',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати банк',
				'instructions' => 'Показується на сторінці кожного курсу. Порожньо — блоку немає.',
				'sub_fields' => [ [ 'key' => 'field_fr_pay_n', 'name' => 'name', 'label' => 'Назва', 'type' => 'text', 'required' => 1 ] ],
			],
			[
				'key' => 'field_fr_tab_cmp', 'label' => 'Порівняння', 'type' => 'tab',
			],
			[
				'key' => 'field_fr_cmp_on', 'name' => 'compare_enabled', 'label' => 'Показувати порівняння пакетів',
				'type' => 'true_false', 'default_value' => 1, 'ui' => 1,
			],
			[
				'key' => 'field_fr_cmp_target', 'name' => 'compare_target', 'label' => 'З чим порівнювати',
				'type' => 'post_object', 'post_type' => [ FR_COURSE ], 'return_format' => 'id',
				'instructions' => 'Повний курс, до складу якого добудовується менший пакет.',
			],
		],
	] );

	// ── Зображення за замовчуванням ─────────────────────────────────
	// Три сторінки — «Команда», «Калькулятор», «Відгуки» — закінчуються
	// тим самим широким блоком із фото, і каталог курсів має таку саму
	// шапку, як сторінки. Свого поля в них не було взагалі: шаблон малював
	// текстову заглушку, яку нічим не можна було замінити з адмінки.
	// Замість чотирьох окремих полів — два загальні: сторінка бере своє
	// зображення, якщо воно є, інакше це.
	acf_add_local_field_group( [
		'key'      => 'group_fr_media',
		'title'    => 'Зображення за замовчуванням',
		'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'fr-contacts' ] ] ],
		'menu_order' => 20,
		'fields'   => [
			[
				'key' => 'field_fr_final_bg', 'name' => 'final_image_default',
				'label' => 'Тло фінального блока', 'type' => 'image', 'return_format' => 'id',
				'instructions' => 'Широкий кадр під блоком «запишіться» на сторінках, де свого фото не задано.',
			],
			[
				'key' => 'field_fr_courses_hero', 'name' => 'courses_hero',
				'label' => 'Шапка каталогу курсів', 'type' => 'image', 'return_format' => 'id',
				'instructions' => 'Фото у шапці сторінки /motocourses/. Своєї сторінки в каталогу немає, тому зображення живе тут.',
			],
		],
	] );

	// ── Контакти ────────────────────────────────────────────────────
	acf_add_local_field_group( [
		'key'      => 'group_fr_contacts',
		'title'    => 'Контакти',
		'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'fr-contacts' ] ] ],
		'fields'   => [
			[ 'key' => 'field_fr_phone',  'name' => 'phone',  'label' => 'Телефон',        'type' => 'text', 'wrapper' => [ 'width' => 34 ], 'instructions' => 'Як показувати: +38 (099) 757-99-57' ],
			[ 'key' => 'field_fr_tel',    'name' => 'phone_raw','label' => 'Телефон для tel:', 'type' => 'text', 'wrapper' => [ 'width' => 33 ], 'instructions' => 'Самі цифри з плюсом: +380997579957' ],
			[ 'key' => 'field_fr_email',  'name' => 'email',  'label' => 'Пошта',          'type' => 'email','wrapper' => [ 'width' => 33 ] ],
			// Школа переїжджає двічі на рік: улітку майданчик, узимку
			// клас у приміщенні. Тому не одна адреса, а дві, і перемикач,
			// який із майданчиків працює зараз. Сайт скрізь — у підвалі,
			// в контактах, у розмітці для пошуку — показує чинний, а
			// другий лишається на сторінці контактів як «а влітку/взимку».
			// Одна галочка двічі на рік замість правки трьох полів і
			// втрати того, що буде за пів року.
			[
				'key' => 'field_fr_season', 'name' => 'season', 'label' => 'Який майданчик працює зараз',
				'type' => 'select', 'choices' => [ 'summer' => 'Літній', 'winter' => 'Зимовий' ],
				'default_value' => 'summer', 'allow_null' => 0, 'wrapper' => [ 'width' => 100 ],
			],
			[ 'key' => 'field_fr_s_addr', 'name' => 'summer_address', 'label' => 'Літо: адреса', 'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_s_hrs',  'name' => 'summer_hours',   'label' => 'Літо: години',  'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_s_map',  'name' => 'summer_map',     'label' => 'Літо: карта',   'type' => 'url', 'wrapper' => [ 'width' => 65 ] ],
			[ 'key' => 'field_fr_s_geo',  'name' => 'summer_geo',     'label' => 'Літо: координати', 'type' => 'text', 'wrapper' => [ 'width' => 35 ], 'placeholder' => '50.4512, 30.5901' ],
			[ 'key' => 'field_fr_w_addr', 'name' => 'winter_address', 'label' => 'Зима: адреса', 'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_w_hrs',  'name' => 'winter_hours',   'label' => 'Зима: години',  'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_w_map',  'name' => 'winter_map',     'label' => 'Зима: карта',   'type' => 'url', 'wrapper' => [ 'width' => 65 ] ],
			// Координати — щоб намалювати карту прямо на сторінці, коли
			// знімка карти немає. Беруться з адресного рядка Google Карт
			// (`@50.4916,30.6105,17z`) або з OpenStreetMap.
			[ 'key' => 'field_fr_w_geo',  'name' => 'winter_geo',     'label' => 'Зима: координати', 'type' => 'text', 'wrapper' => [ 'width' => 35 ], 'placeholder' => '50.4916, 30.6105' ],
			// Запасні поля на випадок, коли сезонні порожні: ними
			// користувалися до появи двох майданчиків.
			[ 'key' => 'field_fr_addr',   'name' => 'address','label' => 'Адреса (якщо майданчик один)',  'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_hours',  'name' => 'hours',  'label' => 'Години (якщо майданчик один)',  'type' => 'text', 'wrapper' => [ 'width' => 50 ] ],
			[ 'key' => 'field_fr_map',    'name' => 'map_url','label' => 'Карта (якщо майданчик один)', 'type' => 'url', 'wrapper' => [ 'width' => 65 ] ],
			[ 'key' => 'field_fr_geo',    'name' => 'geo',    'label' => 'Координати (якщо майданчик один)', 'type' => 'text', 'wrapper' => [ 'width' => 35 ] ],
			[
				'key' => 'field_fr_rbot', 'name' => 'reminder_bot', 'label' => 'Бот нагадувань (Appointer)',
				'type' => 'text', 'placeholder' => 'FreeRideAppointer_bot',
				'instructions' => 'Імʼя бота з налаштувань Appointer — того, що надсилає клієнтові підтвердження, нагадування й прохання про відгук. На нього веде кнопка після успішного запису. Порожньо — береться FreeRideAppointer_bot.',
			],
			[
				'key' => 'field_fr_foot_about', 'name' => 'footer_about', 'label' => 'Абзац про школу в підвалі',
				'type' => 'textarea', 'rows' => 3, 'new_lines' => '',
				'instructions' => 'Два-три рядки. Порожньо — абзац не показується.',
			],
			[
				'key' => 'field_fr_msg', 'name' => 'messengers', 'label' => 'Месенджери',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати',
				'instructions' => 'Порядок тут задає порядок іконок у віджеті звʼязку.',
				'sub_fields' => [
					[
						'key' => 'field_fr_msg_kind', 'name' => 'kind', 'label' => 'Канал', 'type' => 'select',
						'choices' => [ 'tg' => 'Telegram', 'wa' => 'WhatsApp', 'viber' => 'Viber', 'phone' => 'Телефон', 'mail' => 'Пошта' ],
						'required' => 1, 'wrapper' => [ 'width' => 30 ],
					],
					[ 'key' => 'field_fr_msg_url', 'name' => 'url', 'label' => 'Посилання', 'type' => 'url', 'required' => 1, 'wrapper' => [ 'width' => 70 ] ],
				],
			],
			[
				'key' => 'field_fr_social', 'name' => 'socials', 'label' => 'Соцмережі',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати',
				'sub_fields' => [
					[
						'key' => 'field_fr_soc_kind', 'name' => 'kind', 'label' => 'Мережа', 'type' => 'select',
						'choices' => [ 'ig' => 'Instagram', 'fb' => 'Facebook', 'x' => 'X', 'yt' => 'YouTube', 'tt' => 'TikTok' ],
						'required' => 1, 'wrapper' => [ 'width' => 30 ],
					],
					[ 'key' => 'field_fr_soc_url', 'name' => 'url', 'label' => 'Посилання', 'type' => 'url', 'required' => 1, 'wrapper' => [ 'width' => 70 ] ],
				],
			],
		],
	] );
} );

/**
 * Списки типів занять підставляються з прайсу, а не дублюються в коді.
 * Додали тип у «Курси → Ціни» — він одразу зʼявився і в складі курсу,
 * і в окремих заняттях.
 */
function fr_lesson_type_choices( array $field ): array {
	$out = [];
	if ( function_exists( 'get_field' ) ) {
		foreach ( (array) get_field( 'lesson_types', 'option' ) as $row ) {
			if ( ! empty( $row['id'] ) ) {
				$out[ $row['id'] ] = ( $row['label'] ?? $row['id'] ) . ' (' . $row['id'] . ')';
			}
		}
	}
	$field['choices'] = $out;
	return $field;
}
add_filter( 'acf/load_field/key=field_fr_mix_type', 'fr_lesson_type_choices' );
add_filter( 'acf/load_field/key=field_fr_x_type', 'fr_lesson_type_choices' );
// Вибір занять, на які діє акція, — із того самого прайсу.
add_filter( 'acf/load_field/key=field_fr_fp_pr_sc_x', 'fr_lesson_type_choices' );
