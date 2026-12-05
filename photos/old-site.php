<?php
/**
 * Переносить альбоми старого сайту в галерею нового.
 *
 * Старий freeride.kiev.ua тримав 19 альбомів вкладками JetTabs: у HTML
 * сторінки їх немає, вміст вантажився запитом до
 * `/wp-json/jet-tabs-api/v1/elementor-template?id=<шаблон>`. Звідти й
 * узятий `old-albums.json` — назви й склад альбомів їхні, не вигадані.
 *
 * Запускається через `wp eval-file`, тому без declare(strict_types) —
 * як і seed.php. Ідемпотентний двічі: вкладення шукається за метою
 * `_fr_old_src` (адреса на старому сайті), а поле `albums` збирається
 * наново з того, що вже є в медіатеці.
 *
 * Кадри качаються з живого старого сайту. Коли він вимкнеться, скрипт
 * більше нічого не докачає — але вже завантажене нікуди не дінеться.
 */

$in  = WP_CONTENT_DIR . '/uploads/_in';
$map = $in . '/old-albums.json';

if ( ! file_exists( $map ) ) {
	WP_CLI::error( "Немає $map" );
}
$cfg = json_decode( (string) file_get_contents( $map ), true );
if ( ! is_array( $cfg ) || empty( $cfg['albums'] ) ) {
	WP_CLI::error( 'old-albums.json не читається' );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

// Старий сайт за Wordfence і віддає 429 вже на другому десятку
// запитів поспіль. Тому пауза між кадрами й кілька спроб із
// наростанням: 228 знімків качаються хвилин п'ять, і це нормально.
add_filter( 'http_headers_useragent', static function () {
	return 'Mozilla/5.0 (compatible; FreeRideMigrate/1.0)';
} );

/** Вкладення для адреси на старому сайті. Повертає ID або 0. */
function fr_old_photo( $url ) {
	$found = get_posts( [
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_key'    => '_fr_old_src',
		'meta_value'  => $url,
	] );
	if ( $found ) {
		return (int) $found[0];
	}

	$tmp  = null;
	$wait = 3;
	for ( $try = 1; $try <= 5; $try++ ) {
		$tmp = download_url( $url, 60 );
		if ( ! is_wp_error( $tmp ) ) {
			break;
		}
		if ( 5 === $try ) {
			WP_CLI::warning( '  не завантажилося: ' . basename( $url ) . ' — ' . $tmp->get_error_message() );
			return 0;
		}
		sleep( $wait );
		$wait *= 2;
	}
	// Рівний темп між кадрами: без нього обмежувач спрацьовує знову
	// через десяток запитів, і половина альбому лишається порожньою.
	usleep( 700000 );
	$id = media_handle_sideload(
		[ 'name' => basename( parse_url( $url, PHP_URL_PATH ) ), 'tmp_name' => $tmp ],
		0
	);
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		WP_CLI::warning( '  не прийнялося: ' . basename( $url ) . ' — ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_fr_old_src', $url );
	return (int) $id;
}

$gid = get_posts( [ 'post_type' => 'page', 'name' => 'galereya', 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'any' ] );
$gid = $gid ? (int) $gid[0] : 0;
if ( ! $gid ) {
	WP_CLI::error( 'Сторінки galereya немає — спершу seed.php' );
}

// Кадри, які на новий сайт не беремо: люди, що більше не мають
// стосунку до школи. Список у самому old-albums.json, щоб його було
// видно поруч з альбомами, а не десь у коді.
$skip = array_flip( (array) ( $cfg['exclude'] ?? [] ) );

$albums = [];
$new    = 0;
$old    = 0;
foreach ( $cfg['albums'] as $a ) {
	$ids = [];
	foreach ( (array) $a['urls'] as $u ) {
		if ( isset( $skip[ $u ] ) ) {
			continue;
		}
		$before = get_posts( [
			'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1,
			'fields' => 'ids', 'meta_key' => '_fr_old_src', 'meta_value' => $u,
		] );
		$id = fr_old_photo( $u );
		if ( ! $id ) {
			continue;
		}
		$before ? $old++ : $new++;
		$ids[] = $id;
	}
	if ( ! $ids ) {
		WP_CLI::warning( '  альбом без кадрів: ' . $a['title'] );
		continue;
	}
	$albums[] = [
		'image'  => $ids[0],
		'title'  => $a['title'],
		'count'  => 0,          // порахується з самих знімків
		'url'    => '',
		'photos' => $ids,
	];
	WP_CLI::log( sprintf( '  %-28s %d кадрів', $a['title'], count( $ids ) ) );
}

// Порожній результат не записуємо: якщо старий сайт недоступний або
// відрізав нас обмежувачем, краще лишити галерею такою, як була,
// ніж стерти її до порожнього місця.
if ( ! $albums ) {
	WP_CLI::error( 'Жодного кадру не завантажилося — поле albums не чіпаю.' );
}
update_field( 'field_fr_gp_alb', $albums, $gid ); // за ключем: назву ACF може звести на чуже поле
WP_CLI::success( sprintf(
	'Альбомів: %d, кадрів нових %d, уже було %d.',
	count( $albums ), $new, $old
) );
