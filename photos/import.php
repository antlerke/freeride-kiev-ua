<?php
/**
 * Заливає кадри в медіатеку й розставляє за wp-map.json.
 * Запускається через `wp eval-file`, тому без declare(strict_types) — як і seed.php.
 * Ідемпотентний: вкладення шукається за метою _fr_shot, повторно не створюється.
 *
 * Очікує файли в /var/www/html/wp-content/uploads/_in/<shot>.jpg
 * і сам wp-map.json поруч із ними.
 */

$in  = WP_CONTENT_DIR . '/uploads/_in';
$map = $in . '/wp-map.json';

if ( ! file_exists( $map ) ) {
	WP_CLI::error( "Немає $map" );
}
$cfg = json_decode( (string) file_get_contents( $map ), true );
if ( ! is_array( $cfg ) ) {
	WP_CLI::error( 'wp-map.json не читається' );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

/** Знаходить або створює вкладення для кадру. Повертає ID або 0. */
function fr_photo_id( $shot ) {
	static $cache = [];
	if ( isset( $cache[ $shot ] ) ) {
		return $cache[ $shot ];
	}
	$src = WP_CONTENT_DIR . '/uploads/_in/' . $shot . '.jpg';
	if ( ! file_exists( $src ) ) {
		return $cache[ $shot ] = 0;
	}
	$hash = md5_file( $src );

	$found = get_posts( [
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_key'    => '_fr_shot',
		'meta_value'  => $shot,
	] );
	if ( $found ) {
		$id  = (int) $found[0];
		$old = get_post_meta( $id, '_fr_shot_hash', true );
		if ( $old === $hash ) {
			return $cache[ $shot ] = $id;
		}
		// Кадр перезняли: підміняємо файл на місці, щоб не плодити вкладення
		// й не відвʼязувати його від сторінок, які на нього посилаються.
		$path = get_attached_file( $id );
		if ( $path && copy( $src, $path ) ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $path ) );
			update_post_meta( $id, '_fr_shot_hash', $hash );
			WP_CLI::log( "  оновлено файл $shot (#$id)" );
			return $cache[ $shot ] = $id;
		}
		WP_CLI::warning( "  не вдалося підмінити файл $shot (#$id)" );
		return $cache[ $shot ] = $id;
	}

	$up = wp_upload_dir();
	$name = wp_unique_filename( $up['path'], $shot . '.jpg' );
	$dest = $up['path'] . '/' . $name;
	if ( ! copy( $src, $dest ) ) {
		return $cache[ $shot ] = 0;
	}

	$id = wp_insert_attachment( [
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $shot,
		'post_name'      => $shot,
		'post_status'    => 'inherit',
	], $dest );
	if ( is_wp_error( $id ) || ! $id ) {
		return $cache[ $shot ] = 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
	update_post_meta( $id, '_fr_shot', $shot );
	update_post_meta( $id, '_fr_shot_hash', $hash );
	return $cache[ $shot ] = (int) $id;
}

/** Ставить одне поле. $field === 'thumbnail' → головне зображення запису. */
function fr_photo_set( $post_id, $field, $shot ) {
	if ( ! $post_id ) {
		WP_CLI::log( "  пропуск $field ($shot): запису немає" );
		return;
	}
	$aid = fr_photo_id( $shot );
	if ( ! $aid ) {
		WP_CLI::log( "  пропуск $field ($shot): файлу немає" );
		return;
	}
	if ( 'thumbnail' === $field ) {
		set_post_thumbnail( $post_id, $aid );
	} elseif ( function_exists( 'update_field' ) ) {
		update_field( $field, $aid, $post_id );
	} else {
		update_post_meta( $post_id, $field, $aid );
	}
	WP_CLI::log( "  #$post_id · $field ← $shot (#$aid)" );
}

function fr_by_slug( $type, $slug ) {
	$p = get_posts( [
		'post_type'   => $type,
		'name'        => $slug,
		'numberposts' => 1,
		'fields'      => 'ids',
		'post_status' => 'any',
	] );
	return $p ? (int) $p[0] : 0;
}

WP_CLI::log( 'Загальні зображення:' );
foreach ( (array) ( $cfg['options'] ?? [] ) as $field => $shot ) {
	if ( '_' === $field ) {
		continue;
	}
	$aid = fr_photo_id( $shot );
	if ( ! $aid ) {
		WP_CLI::log( "  пропуск $field ($shot): файлу немає" );
		continue;
	}
	update_field( $field, $aid, 'option' );
	WP_CLI::log( "  option · $field ← $shot (#$aid)" );
}

WP_CLI::log( 'Головна:' );
$front = (int) get_option( 'page_on_front' );
foreach ( (array) ( $cfg['front_page'] ?? [] ) as $field => $shot ) {
	fr_photo_set( $front, $field, $shot );
}

WP_CLI::log( 'Сторінки:' );
foreach ( (array) ( $cfg['pages'] ?? [] ) as $slug => $fields ) {
	$pid = fr_by_slug( 'page', $slug );
	foreach ( (array) $fields as $field => $shot ) {
		fr_photo_set( $pid, $field, $shot );
	}
}

WP_CLI::log( 'Курси:' );
foreach ( (array) ( $cfg['courses'] ?? [] ) as $slug => $fields ) {
	$cid = fr_by_slug( 'fr_course', $slug );
	foreach ( (array) $fields as $field => $shot ) {
		fr_photo_set( $cid, $field, $shot );
	}
}

WP_CLI::log( 'Інструктори:' );
foreach ( (array) ( $cfg['mates'] ?? [] ) as $slug => $d ) {
	if ( '_' === $slug || ! is_array( $d ) ) {
		continue;
	}
	$mid = fr_by_slug( 'fr_mate', $slug );
	if ( ! $mid ) {
		WP_CLI::log( "  пропуск $slug: інструктора немає" );
		continue;
	}

	// Опис кадру ставимо до того, як його кудись підставити: alt живе
	// на самому вкладенні, тож один раз на файл, а не на кожне місце,
	// де він показується.
	foreach ( (array) ( $d['alt'] ?? [] ) as $shot => $alt ) {
		$aid = fr_photo_id( $shot );
		if ( $aid ) {
			update_post_meta( $aid, '_wp_attachment_image_alt', $alt );
		}
	}

	if ( ! empty( $d['thumbnail'] ) ) {
		fr_photo_set( $mid, 'thumbnail', $d['thumbnail'] );
	}

	$gal = [];
	foreach ( (array) ( $d['photos'] ?? [] ) as $shot ) {
		$aid = fr_photo_id( $shot );
		if ( $aid ) {
			$gal[] = $aid;
		} else {
			WP_CLI::log( "  пропуск photos ($shot): файлу немає" );
		}
	}
	if ( $gal ) {
		update_field( 'photos', $gal, $mid );
		WP_CLI::log( "  #$mid · photos ← " . count( $gal ) . ' кадр(и)' );
	}

	// Англійський двійник показує ті самі фото: знімок мови не має,
	// а копіює їх зазвичай seed-en.php — але він ганяється до імпорту,
	// і без цього рядка галерея англійською лишалася б порожньою
	// до наступного деплою.
	$en = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $mid, 'en' ) : 0;
	if ( $en && get_post( $en ) ) {
		$thumb = (int) get_post_thumbnail_id( $mid );
		if ( $thumb ) {
			set_post_thumbnail( $en, $thumb );
		}
		if ( $gal ) {
			update_field( 'photos', $gal, $en );
		}
		WP_CLI::log( "  #$en · те саме англійською" );
	}
}

// Галерею наповнює photos/old-site.php — альбомами зі старого сайту.
// Власної «добірки» на сторінці більше немає, тож і ставити сюди нічого.

WP_CLI::success( 'Фото розставлено.' );
