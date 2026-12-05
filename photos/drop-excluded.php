<?php
/**
 * Видаляє з медіатеки кадри старого сайту, перелічені в exclude.
 * Поле albums після цього перезбирає old-site.php. Ідемпотентний.
 */
$cfg = json_decode( (string) file_get_contents( WP_CONTENT_DIR . '/uploads/_in/old-albums.json' ), true );
$ex  = (array) ( $cfg['exclude'] ?? [] );
if ( ! $ex ) { WP_CLI::error( 'exclude порожній' ); }

$n = 0;
foreach ( $ex as $u ) {
	$f = get_posts( [
		'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1,
		'fields' => 'ids', 'meta_key' => '_fr_old_src', 'meta_value' => $u,
	] );
	foreach ( $f as $id ) { wp_delete_attachment( (int) $id, true ); $n++; }
}
WP_CLI::success( "Видалено вкладень: $n (адрес у exclude: " . count( $ex ) . ')' );
