<?php
/**
 * Картка інструктора. Одна на «Про нас» і на «Команду».
 *
 * @var WP_Post $args['mate']
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$m = $args['mate'] ?? null;
if ( ! $m instanceof WP_Post ) {
	return;
}

// Оцінка з Appointer. Немає звʼязку з CRM, немає відгуків або CRM мовчить —
// просто нічого не показуємо: порожні зірки гірші за їх відсутність.
$apid   = (int) get_field( 'appointer_id', $m->ID );
$rating = ( $apid && function_exists( 'fr_ap_rating' ) ) ? fr_ap_rating( $apid ) : null;
?>
<article class="mate">
	<a class="mate-link" href="<?php echo esc_url( (string) get_permalink( $m ) ); ?>">
		<span class="sr"><?php
			/* translators: %s — імʼя інструктора. */
			printf( esc_html__( 'Сторінка інструктора %s', 'freeride' ), esc_html( get_the_title( $m ) ) );
			?></span>
	</a>
	<?php
	// Кадрів у інструктора буває кілька — тоді замість однієї картинки
	// слайдер. Клік по фото лишається кліком по картці: доріжка
	// вказівник не ловить (див. slider.css), гортають стрілками.
	$shots = function_exists( 'fr_mate_photos' ) ? fr_mate_photos( $m->ID ) : [];
	if ( count( $shots ) > 1 ) :
		get_template_part( 'parts/photo-slider', null, [
			'ids'   => $shots,
			'size'  => 'fr-card',
			'fit'   => 'cover',
			'card'  => true,
			'label' => get_the_title( $m ),
		] );
	else :
		?>
		<div class="mate-photo<?php echo has_post_thumbnail( $m->ID ) ? '' : ' ph'; ?>">
			<?php echo has_post_thumbnail( $m->ID )
				? get_the_post_thumbnail( $m->ID, 'fr-card', [ 'alt' => '', 'loading' => 'lazy' ] )
				/* translators: %s — імʼя інструктора. */
				: sprintf( esc_html__( '[ФОТО: інструктор %s]', 'freeride' ), esc_html( get_the_title( $m ) ) ); ?>
		</div>
		<?php
	endif;
	?>
	<div class="mate-body">
		<div>
			<b><?php echo esc_html( get_the_title( $m ) ); ?></b>
			<span><?php echo esc_html( (string) get_field( 'role', $m->ID ) ); ?></span>
			<?php if ( $e = get_field( 'experience', $m->ID ) ) : ?>
				<span><?php echo esc_html( $e ); ?></span>
			<?php endif; ?>

			<?php if ( $rating ) : ?>
				<?php
				$n     = (int) $rating['count'];
				$word  = fr_plural( $n, 'відгук', 'відгуки', 'відгуків' );
				$full  = (int) round( (float) $rating['rate'] );
				/* translators: 1 — оцінка на кшталт «4,9», 2 — кількість відгуків, 3 — слово «відгук» у потрібній формі. */
				$label = sprintf( __( 'Оцінка учнів: %1$s з 5, %2$d %3$s', 'freeride' ), number_format_i18n( $rating['rate'], 1 ), $n, $word );
				?>
				<p class="mate-rate" title="<?php echo esc_attr( $label ); ?>">
					<span class="mate-stars" role="img" aria-label="<?php echo esc_attr( $label ); ?>">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<i class="<?php echo $i <= $full ? 'is-on' : ''; ?>" aria-hidden="true"><?php echo fr_icon( 'i-star', 13 ); ?></i>
						<?php endfor; ?>
					</span>
					<b aria-hidden="true"><?php echo esc_html( number_format_i18n( $rating['rate'], 1 ) ); ?></b>
					<s aria-hidden="true"><?php echo esc_html( $n . ' ' . $word ); ?></s>
				</p>
			<?php endif; ?>
		</div>
		<span class="mate-go"><?php echo fr_icon( 'i-arrow', 16 ); ?></span>
	</div>
</article>
