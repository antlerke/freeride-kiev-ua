<?php
/**
 * Гумка для сіду: перша правка в адмінці назавжди забирає поле з-під нього.
 *
 * Навіщо
 * ------
 * Сід наливає тексти сторінок на кожному деплої. Це добре, поки сайт
 * будують: стенд завжди піднімається з нуля в однаковому вигляді, і
 * англійська не розʼїжджається з українською мовчки.
 *
 * Але для того, хто веде сайт, це означає, що адмінка бреше: поля
 * редагуються, кнопка «Оновити» працює, а наступний деплой кладе все
 * назад. Правка живе до першого `git push` і зникає без попередження.
 *
 * Тому: сід запамʼятовує, що саме він записав у кожне поле. Наступного
 * разу він дивиться, чи значення досі те саме. Якщо ні — поле хтось
 * правив, і сід більше не чіпає його ніколи, а пише про це в лог.
 *
 * Як влаштовано
 * -------------
 * Не через 212 правок по місцях виклику, а однією засувкою на
 * `acf/pre_update_value`: цей фільтр у SCF здатен скасувати запис
 * цілком, якщо повернути з нього не-null.
 *
 * Відбиток беремо не з того, що віддає get_field(), а просто з рядків
 * у базі. Причина в повторювачах: `get_field('albums', $id, false)`
 * повертає кількість рядків, а не самі рядки, — перейменований альбом
 * такої перевірки не зачепив би. Рядки ж у postmeta міняються завжди.
 *
 * Межі
 * ----
 * Перший деплой після появи цього файлу ще перезаписує все: відбитків
 * у базі немає, і відрізнити «правили руками» від «так наливав сід»
 * неможливо. Правки, зроблені до нього, загубляться — після нього вже
 * ні.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Відбитки полів сторінки — в її ж мета-даних. */
const FR_SEED_STAMP_META = '_fr_seed';

/** Відбитки полів екранів налаштувань — окремою опцією. */
const FR_SEED_STAMP_OPTION = 'fr_seed_stamp';

/** ACF віддає 'option' або 'options' замість числа — для екранів налаштувань. */
function fr_seed_is_options( $post_id ): bool {
	return 'option' === $post_id || 'options' === $post_id;
}

function fr_seed_stamp_read( $post_id ): array {
	if ( fr_seed_is_options( $post_id ) ) {
		return (array) get_option( FR_SEED_STAMP_OPTION, [] );
	}
	return (array) get_post_meta( (int) $post_id, FR_SEED_STAMP_META, true );
}

function fr_seed_stamp_write( $post_id, array $stamp ): void {
	if ( fr_seed_is_options( $post_id ) ) {
		update_option( FR_SEED_STAMP_OPTION, $stamp, false );
		return;
	}
	update_post_meta( (int) $post_id, FR_SEED_STAMP_META, $stamp );
}

/**
 * Відбиток поля — з самої бази, повз усі кеші й форматування ACF.
 *
 * Повторювач лежить у базі кількома рядками: сама назва (там число
 * рядків) і `назва_0_підполе` для кожного. Беремо все це разом.
 *
 * Цифра в шаблоні `назва_\d+_` не випадкова: без неї `price` зачепив
 * би `price_note`, і правка однієї підказки виймала б з-під сіду
 * сусіднє поле.
 */
function fr_seed_raw_hash( $post_id, string $name ): string {
	global $wpdb;

	$opts   = fr_seed_is_options( $post_id );
	$prefix = $opts ? 'options_' . $name : $name;

	if ( $opts ) {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name AS k, option_value AS v FROM {$wpdb->options}
				 WHERE option_name = %s OR option_name LIKE %s ORDER BY option_name",
				$prefix,
				$wpdb->esc_like( $prefix . '_' ) . '%'
			),
			ARRAY_A
		);
	} else {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_key AS k, meta_value AS v FROM {$wpdb->postmeta}
				 WHERE post_id = %d AND ( meta_key = %s OR meta_key LIKE %s ) ORDER BY meta_key",
				(int) $post_id,
				$prefix,
				$wpdb->esc_like( $prefix . '_' ) . '%'
			),
			ARRAY_A
		);
	}

	$keep = [];
	foreach ( (array) $rows as $r ) {
		$k = (string) $r['k'];
		if ( $k !== $prefix && ! preg_match( '/^' . preg_quote( $prefix, '/' ) . '_\d+_/', $k ) ) {
			continue;
		}
		$keep[ $k ] = (string) $r['v'];
	}

	return md5( (string) wp_json_encode( $keep ) );
}

/**
 * Вмикає засувку. Викликається сідом, у звичайній роботі сайту не діє.
 */
function fr_seed_guard_on(): void {
	$GLOBALS['fr_seed_guard'] = [
		'skipped' => [],
		'written' => [],
		'titles'  => [],
	];
	add_filter( 'acf/pre_update_value', 'fr_seed_guard_check', 5, 4 );
	add_filter( 'wp_insert_post_data', 'fr_seed_title_filter', 20, 2 );
}

/**
 * @param null|mixed $check Не-null скасовує запис.
 * @param mixed      $value Що намагається записати сід.
 * @param int|string $post_id
 * @param array      $field
 * @return null|mixed
 */
function fr_seed_guard_check( $check, $value, $post_id, $field ) {
	if ( null !== $check ) {
		return $check;
	}

	// Підполя повторювача ACF пише окремими викликами. Стежимо за
	// полем цілком, інакше одна виправлена комірка виймала б з-під
	// сіду тільки себе, а решта рядків далі перезаписувалася б.
	if ( 0 !== strpos( (string) ( $field['parent'] ?? '' ), 'group_' ) ) {
		return $check;
	}

	$name = (string) ( $field['name'] ?? '' );
	if ( '' === $name ) {
		return $check;
	}

	$stamp = fr_seed_stamp_read( $post_id );
	$now   = fr_seed_raw_hash( $post_id, $name );

	if ( isset( $stamp[ $name ] ) && $stamp[ $name ] !== $now ) {
		$GLOBALS['fr_seed_guard']['skipped'][ $post_id . '|' . $name ] = [ $post_id, $name ];
		return true;
	}

	$GLOBALS['fr_seed_guard']['written'][ $post_id . '|' . $name ] = [ $post_id, $name ];
	return $check;
}

/**
 * Вимикає засувку й оновлює відбитки щойно записаного.
 *
 * Відбиток знімаємо саме тут, а не під час запису: ACF перетворює
 * значення дорогою до бази (зображення зводить до номера, повторювач
 * розкладає на рядки), і зняте «до» не збіглося б зі збереженим.
 *
 * @return array<int, array{0:int|string, 1:string}> Поля, які не чіпали.
 */
function fr_seed_guard_off(): array {
	remove_filter( 'acf/pre_update_value', 'fr_seed_guard_check', 5 );
	remove_filter( 'wp_insert_post_data', 'fr_seed_title_filter', 20 );

	$g = $GLOBALS['fr_seed_guard'] ?? [
		'skipped' => [],
		'written' => [],
		'titles'  => [],
	];

	$by_post = [];
	foreach ( $g['written'] as [ $pid, $name ] ) {
		$key                   = fr_seed_is_options( $pid ) ? 'option' : (int) $pid;
		$by_post[ $key ][]     = $name;
	}

	// Заголовок відбиваємо від остаточної назви: сід перейменовує
	// частину сторінок двічі за прогін.
	foreach ( array_keys( $g['titles'] ?? [] ) as $pid ) {
		$by_post[ (int) $pid ][] = 'post_title';
	}

	foreach ( $by_post as $pid => $names ) {
		$stamp = fr_seed_stamp_read( $pid );
		foreach ( array_unique( $names ) as $name ) {
			$stamp[ $name ] = 'post_title' === $name
				? md5( (string) get_post_field( 'post_title', (int) $pid, 'raw' ) )
				: fr_seed_raw_hash( $pid, $name );
		}
		fr_seed_stamp_write( $pid, $stamp );
	}

	unset( $GLOBALS['fr_seed_guard'] );

	return array_values( $g['skipped'] );
}

/**
 * Людський рядок про пропущене поле: «Про нас → final_text».
 */
function fr_seed_skip_label( $post_id, string $name ): string {
	if ( fr_seed_is_options( $post_id ) ) {
		return 'налаштування → ' . $name;
	}
	$title = get_the_title( (int) $post_id );
	if ( 'post_title' === $name ) {
		$name = 'назва сторінки';
	}
	return ( $title ?: '#' . (int) $post_id ) . ' → ' . $name;
}

/**
 * Те саме для заголовка сторінки.
 *
 * Заголовок — не поле ACF, фільтр ACF його не бачить, а перейменовану
 * в адмінці сторінку сід повертав би до своєї назви щодеплою.
 *
 * Чому фільтром, а не перевіркою в місці виклику: сід перейменовує
 * частину сторінок двічі за прогін — спершу загальний помічник дає
 * робочу назву, далі окремий виклик ставить остаточну («Контакти» →
 * «Контакти FreeRide»). Перевірка в одному місці бачила б лише перше
 * перейменування, а відбиток застарівав би вже до кінця того самого
 * прогону — і наступного разу сід вирішив би, що назву правили руками.
 *
 * wp_insert_post_data — єдина точка, крізь яку проходить будь-яка
 * зміна запису, хоч би звідки її зробили.
 */
function fr_seed_title_filter( array $data, array $postarr ): array {
	if ( ! isset( $GLOBALS['fr_seed_guard'] ) ) {
		return $data;
	}

	$id = (int) ( $postarr['ID'] ?? 0 );
	if ( ! $id ) {
		return $data;   // новий запис: правити ще нічого
	}

	// Цю назву сід уже міняв цього прогону — отже вона його, і решту
	// перейменувань пропускаємо без перевірок. Інакше друге
	// перейменування («Відгуки» → «Відгуки про FreeRide») порівнювало б
	// відбиток із назвою, яку сід сам же щойно поставив.
	if ( isset( $GLOBALS['fr_seed_guard']['titles'][ $id ] ) ) {
		return $data;
	}

	$current = (string) get_post_field( 'post_title', $id, 'raw' );
	$stamp   = fr_seed_stamp_read( $id );

	if ( ! isset( $stamp['post_title'] ) || $stamp['post_title'] === md5( $current ) ) {
		// Назва така сама, якою сід її лишив, — хай пише що хоче.
		$GLOBALS['fr_seed_guard']['titles'][ $id ] = true;
		return $data;
	}

	if ( (string) ( $data['post_title'] ?? '' ) === $current ) {
		// Руки збіглися з сідом: нічого не бережемо, знімаємо позначку.
		unset( $GLOBALS['fr_seed_guard']['skipped'][ $id . '|post_title' ] );
		$GLOBALS['fr_seed_guard']['titles'][ $id ] = true;
		return $data;
	}

	$GLOBALS['fr_seed_guard']['skipped'][ $id . '|post_title' ] = [ $id, 'post_title' ];
	$data['post_title']                                         = $current;

	return $data;
}
