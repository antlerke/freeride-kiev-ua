<?php
/**
 * Інструктори.
 *
 * Окремий тип запису з тієї ж причини, що й курси: вони показуються
 * і на «Про нас», і на «Команді», а редагуватися мають в одному місці.
 * Інакше два списки неминуче розійдуться.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_MATE = 'fr_mate';

add_action( 'init', static function (): void {
	register_post_type( FR_MATE, [
		'labels' => [
			'name'          => 'Інструктори',
			'singular_name' => 'Інструктор',
			'add_new'       => 'Додати інструктора',
			'add_new_item'  => 'Новий інструктор',
			'edit_item'     => 'Редагувати інструктора',
			'all_items'     => 'Усі інструктори',
			'menu_name'     => 'Інструктори',
			'not_found'     => 'Інструкторів немає',
		],
		// Публічний: у кожного інструктора є своя сторінка з відгуками.
		// Архіву немає навмисно — перелік уже є на «Команді», другий
		// список із тим самим вмістом лише розмив би пошукову видачу.
		'public'          => true,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => true,
		'menu_icon'       => 'dashicons-groups',
		'menu_position'   => 22,
		'supports'        => [ 'title', 'editor', 'thumbnail', 'page-attributes', 'excerpt' ],
		'capability_type' => 'post',
		'has_archive'     => false,
		'rewrite'         => [ 'slug' => 'instruktor', 'with_front' => false ],
	] );
} );

/**
 * Інструктори в порядку показу.
 *
 * @return WP_Post[]
 */
function fr_mates( int $limit = -1 ): array {
	return get_posts( [
		'post_type'      => FR_MATE,
		'posts_per_page' => $limit,
		'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
		'post_status'    => 'publish',
	] );
}

add_action( 'acf/init', static function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( [
		'key'      => 'group_fr_mate',
		'title'    => 'Дані інструктора',
		'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => FR_MATE ] ] ],
		'fields'   => [
			[ 'key' => 'field_fr_m_role', 'name' => 'role', 'label' => 'Посада', 'type' => 'text', 'required' => 1, 'wrapper' => [ 'width' => 50 ], 'instructions' => 'Наприклад: Головний інструктор' ],
			[ 'key' => 'field_fr_m_exp',  'name' => 'experience', 'label' => 'Досвід', 'type' => 'text', 'wrapper' => [ 'width' => 50 ], 'instructions' => 'Наприклад: 10+ років у навчанні' ],
			[
				'key' => 'field_fr_m_gen', 'name' => 'name_gen', 'label' => 'Імʼя у родовому відмінку',
				'type' => 'text', 'wrapper' => [ 'width' => 50 ],
				// Без цього кнопка каже «Записатися до Андрій». Автоматично
				// відмінювати українські імена — спосіб помилитися на Ігорі
				// чи Олексії, тож просто питаємо форму в людини.
				'instructions' => 'До кого записатися: «Андрія», «Олексія», «Марії». Порожньо — кнопка буде без імені.',
			],
			[ 'key' => 'field_fr_m_quote','name' => 'quote', 'label' => 'Коротко про себе', 'type' => 'textarea', 'rows' => 3, 'new_lines' => '' ],
			[
				'key' => 'field_fr_m_apid', 'name' => 'appointer_id', 'label' => 'Номер у CRM',
				'type' => 'number', 'min' => 0, 'wrapper' => [ 'width' => 50 ],
				// Звʼязок із Appointer навмисно явний, а не за збігом імені:
				// двох Андріїв достатньо, щоб оцінки роз'їхалися по чужих картках.
				'instructions' => 'companyUserId з Appointer. Потрібен, щоб на картці показувалася оцінка учнів. Порожньо — оцінки не буде.',
			],
			[
				'key' => 'field_fr_m_hero', 'name' => 'hero_image', 'label' => 'Кадр для шапки',
				'type' => 'image', 'return_format' => 'id', 'mime_types' => 'jpg,jpeg,png,webp',
				'preview_size' => 'medium',
				// Шапка сторінки — смуга приблизно 3.7:1, і ліві дві третини
				// її глушить завіса, бо на ній стоять імʼя й посада. Звичайна
				// обкладинка там обрізається по центру, тож обличчя майже
				// завжди опиняється в заглушеній частині. Для цього поля
				// кадри збирає photos/hero/build.py: людина праворуч, решта
				// полотна — розмита заливка під завісу.
				'instructions' => 'Широкий кадр (приблизно 3.5:1) із людиною в правій третині. Порожньо — у шапці буде обкладинка, і тоді обличчя може зрізати.',
			],
			[
				'key' => 'field_fr_m_photos', 'name' => 'photos', 'label' => 'Фотографії',
				'type' => 'gallery', 'mime_types' => 'jpg,jpeg,png,webp',
				'insert' => 'append', 'preview_size' => 'medium',
				// Головне зображення запису лишається обкладинкою — воно
				// стоїть у шапці сторінки й у картці на «Про нас». Сюди
				// кладуть решту кадрів; слайдер показує обкладинку першою,
				// а далі ці. Один кадр — слайдера немає взагалі.
				'instructions' => 'Додаткові кадри для слайдера: на сторінці інструктора і в його картці. Обкладинка (головне зображення запису) показується першою й сюди не потрібна. Поки кадр один — слайдера немає.',
			],
			[
				'key' => 'field_fr_m_tags', 'name' => 'specialties', 'label' => 'Спеціалізація',
				'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Додати',
				'sub_fields' => [ [ 'key' => 'field_fr_m_tag', 'name' => 'tag', 'label' => 'Напрям', 'type' => 'text', 'required' => 1 ] ],
			],
		],
	] );
} );

add_filter( 'manage_' . FR_MATE . '_posts_columns', static function ( array $c ): array {
	$new = [];
	foreach ( $c as $k => $v ) {
		if ( 'date' === $k ) {
			$new['fr_role'] = 'Посада';
			$new['fr_exp']  = 'Досвід';
			$new['fr_ord']  = 'Порядок';
		}
		$new[ $k ] = $v;
	}
	return $new;
} );

add_action( 'manage_' . FR_MATE . '_posts_custom_column', static function ( string $col, int $id ): void {
	if ( 'fr_role' === $col ) { echo esc_html( (string) get_field( 'role', $id ) ); }
	if ( 'fr_exp'  === $col ) { echo esc_html( (string) get_field( 'experience', $id ) ); }
	if ( 'fr_ord'  === $col ) { echo (int) get_post_field( 'menu_order', $id ); }
}, 10, 2 );

/**
 * Усі кадри інструктора, в порядку показу.
 *
 * Обкладинка завжди перша: саме її людина бачила в картці, перш ніж
 * натиснути, — і перескакувати на чуже фото після переходу було б
 * підміною. Далі йде галерея; якщо обкладинку поклали і в неї, другий
 * раз вона не зʼявиться.
 *
 * @return int[] ID вкладень.
 */
function fr_mate_photos( int $mate_id ): array {
	$ids = [];
	$thumb = (int) get_post_thumbnail_id( $mate_id );
	if ( $thumb ) {
		$ids[] = $thumb;
	}
	// `false` третім аргументом — сирі значення: галерея інакше віддає
	// масиви з усіма розмірами, а потрібні лише номери.
	foreach ( (array) ( get_field( 'photos', $mate_id, false ) ?: [] ) as $id ) {
		$id = (int) $id;
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}
