<?php
/**
 * Прибирає кадр із медіатеки: спершу з галерей інструкторів, потім саме
 * вкладення разом із файлами. Кадр шукається за метою _fr_shot, яку
 * ставить photos/import.php. Ідемпотентний: другий запуск нічого не
 * знаходить і мовчки завершується.
 *
 *   wp eval-file fr-drop-shot.php <shot> [dry]
 */
$shot = $args[0] ?? '';
$dry  = in_array( 'dry', (array) $args, true );
if ( ! $shot ) {
	WP_CLI::error( 'Вкажіть ключ кадру.' );
}

$ids = get_posts( [
	'post_type'   => 'attachment',
	'post_status' => 'inherit',
	'numberposts' => -1,
	'fields'      => 'ids',
	'meta_key'    => '_fr_shot',
	'meta_value'  => $shot,
] );
if ( ! $ids ) {
	WP_CLI::success( "Кадру $shot у медіатеці немає — нічого робити." );
	return;
}

foreach ( $ids as $aid ) {
	$aid  = (int) $aid;
	$file = get_attached_file( $aid );
	WP_CLI::log( sprintf( '#%d %s', $aid, $file ? basename( $file ) : '—' ) );

	foreach ( get_posts( [ 'post_type' => 'fr_mate', 'numberposts' => -1, 'post_status' => 'any' ] ) as $m ) {
		$gal = array_map( 'intval', (array) ( get_field( 'photos', $m->ID, false ) ?: [] ) );
		if ( ! in_array( $aid, $gal, true ) ) {
			continue;
		}
		$left = array_values( array_diff( $gal, [ $aid ] ) );
		WP_CLI::log( sprintf( '   галерея #%d (%s): %d → %d', $m->ID, $m->post_name, count( $gal ), count( $left ) ) );
		if ( ! $dry ) {
			update_field( 'photos', $left, $m->ID );
		}
	}

	if ( (int) get_post_thumbnail_id( $aid ) === $aid ) {
		WP_CLI::warning( '   він ще й обкладинка — перевірте вручну' );
	}

	if ( $dry ) {
		WP_CLI::log( '   видалення: пропущено (dry)' );
	} else {
		wp_delete_attachment( $aid, true );
		WP_CLI::log( '   вкладення видалено разом із файлами' );
	}
}
WP_CLI::success( $dry ? 'Пробний прогін.' : 'Готово.' );
