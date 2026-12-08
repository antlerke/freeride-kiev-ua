<?php
/**
 * Template Name: Галерея
 *
 * Сторінка — це альбоми зі старого сайту, і нічого крім них. Власної
 * «добірки» й розділів тут свідомо немає: вигадана рубрикація поверх
 * чужих альбомів нічого не пояснює, а рейка «Слідкуйте за нами»
 * дублювала заклик, який і так стоїть унизу сторінки.
 */

declare( strict_types = 1 );
get_header();

$c      = fr_contacts();
$labels = fr_channel_labels();

while ( have_posts() ) :
	the_post();
	$pid    = get_the_ID();
	$albums = (array) ( get_field( 'albums', $pid ) ?: [] );
	?>
	<section class="hero hero-page">
		<div class="hero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero', [ 'alt' => '' ] ) : esc_html__( '[ФОТО: мотоцикліст на тлі Києва]', 'freeride' ); ?>
		</div>
		<div class="hero-veil"></div>
		<div class="wrap hero-in">
			<?php fr_breadcrumbs(); ?>
			<?php if ( $e = get_field( 'eyebrow', $pid ) ) : ?>
				<p class="gl-eyebrow"><?php echo esc_html( $e ); ?></p>
			<?php endif; ?>
			<h1><span class="slash"><i></i><i></i></span><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
			<?php if ( $v = get_field( 'hero_video', $pid ) ) : ?>
				<a class="gl-play" href="<?php echo esc_url( $v ); ?>" target="_blank" rel="noopener">
					<span class="gl-play-btn"><?php echo fr_icon( 'i-play', 22 ); ?></span>
					<span><?php
					/* translators: %s — тег <br>, що переносить напис на другий рядок. */
					printf( esc_html__( 'Дивитися%sвідео про FreeRide', 'freeride' ), '<br>' );
					?></span>
				</a>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $albums ) : ?>
		<section class="wrap" style="padding: 0 24px 40px">
			<h2 class="eyebrow-h"><span class="slash sm"><i></i><i></i></span><?php esc_html_e( 'Галерея', 'freeride' ); ?></h2>
			<?php $album_data = []; ?>
			<div class="gl-albums" data-rev-group="up">
				<?php foreach ( $albums as $ai => $a ) :
					// Знімки альбому лежать у самому полі, тож альбом
					// відкривається тут же, без окремої сторінки. Обкладинка
					// за замовчуванням — перший кадр: ставити її окремо
					// означає завести ще одне місце, яке треба не забути.
					$shots = array_values( array_filter( array_map( 'intval', (array) ( $a['photos'] ?? [] ) ) ) );
					$img   = (int) ( $a['image'] ?? 0 ) ?: ( $shots[0] ?? 0 );
					$url   = (string) ( $a['url'] ?? '' );
					$n     = (int) ( $a['count'] ?? 0 ) ?: count( $shots );
					$el    = $shots ? 'button' : ( $url ? 'a' : 'div' ); ?>
					<<?php echo $el; ?> class="gl-album"
						<?php if ( $shots ) : ?>type="button" data-album="<?php echo (int) $ai; ?>"<?php endif; ?>
						<?php if ( ! $shots && $url ) : ?>href="<?php echo esc_url( $url ); ?>"<?php endif; ?>>
						<span class="gl-album-img">
							<?php echo $img
								? wp_get_attachment_image( $img, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] )
								: '<span class="gl-ph" style="aspect-ratio:4/3">' . esc_html__( '[ФОТО]', 'freeride' ) . '</span>'; ?>
							<?php if ( $n ) : ?>
								<span class="gl-kind"><?php echo fr_icon( 'i-ext', 15 ); ?><?php echo esc_html( (string) $n ); ?></span>
							<?php endif; ?>
						</span>
						<span class="gl-album-foot">
							<b><?php echo esc_html( (string) $a['title'] ); ?></b>
							<?php echo fr_icon( 'i-arrow', 18 ); ?>
						</span>
					</<?php echo $el; ?>>

					<?php
					if ( $shots ) {
						$album_data[ $ai ] = [
							'title' => (string) $a['title'],
							'shots' => array_map(
								static function ( int $id ): array {
									$full = wp_get_attachment_image_src( $id, 'fr-hero' );
									return [
										'src' => $full ? $full[0] : '',
										'w'   => $full ? (int) $full[1] : 0,
										'h'   => $full ? (int) $full[2] : 0,
										'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
									];
								},
								$shots
							),
						];
					}
					?>
				<?php endforeach; ?>
			</div>

			<?php if ( $album_data ) : ?>
				<?php // Поза сіткою: все, що лежить усередині .gl-albums, скрипт
					  // появи вважає карткою й роздає йому чергу на анімацію. ?>
				<script type="application/json" id="gl-albums-data"><?php echo wp_json_encode( $album_data ); ?></script>

				<!-- Перегляд альбому. Порожній до першого кліку: розмітку
				     малює gallery.js, бо до кліку вона нікому не потрібна. -->
				<div class="gl-view" id="gl-view" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Перегляд альбому', 'freeride' ); ?>"></div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $ct = get_field( 'cta_title', $pid ) ) : ?>
		<section class="wrap" style="padding: 0 24px 56px">
			<div class="gl-cta">
				<?php $ci = (int) get_field( 'cta_image', $pid ); ?>
				<div class="gl-cta-media<?php echo $ci ? '' : ' ph'; ?>">
					<?php echo $ci ? wp_get_attachment_image( $ci, 'fr-hero', false, [ 'alt' => '', 'loading' => 'lazy' ] ) : esc_html__( '[ФОТО: мотоцикліст на серпантині]', 'freeride' ); ?>
				</div>
				<div class="gl-cta-veil"></div>
				<div class="gl-cta-in">
					<h2><span class="slash sm"><i></i><i></i></span><?php echo esc_html( $ct ); ?></h2>
					<?php if ( $c['socials'] ) : ?>
						<div class="gl-cta-soc">
							<?php foreach ( $c['socials'] as $s ) :
								$kind = (string) ( $s['kind'] ?? '' );
								if ( empty( $s['url'] ) || ! isset( $labels[ $kind ] ) ) { continue; } ?>
								<a href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener"
								   aria-label="<?php echo esc_attr( $labels[ $kind ][1] ); ?>"><?php echo fr_icon( $labels[ $kind ][0], 22 ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( $cu = get_field( 'cta_url', $pid ) ) : ?>
						<a class="btn btn-go btn-xl" href="<?php echo esc_url( $cu ); ?>" target="_blank" rel="noopener">
							<span><b><?php echo esc_html( (string) ( get_field( 'cta_button', $pid ) ?: __( 'Підписатися', 'freeride' ) ) ); ?></b></span>
							<?php echo fr_icon( 'i-arrow', 20 ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
