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
		<span class="sr">Сторінка інструктора <?php echo esc_html( get_the_title( $m ) ); ?></span>
	</a>
	<div class="mate-photo<?php echo has_post_thumbnail( $m->ID ) ? '' : ' ph'; ?>">
		<?php echo has_post_thumbnail( $m->ID )
			? get_the_post_thumbnail( $m->ID, 'fr-card', [ 'alt' => '', 'loading' => 'lazy' ] )
			: '[ФОТО: інструктор ' . esc_html( get_the_title( $m ) ) . ']'; ?>
	</div>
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
				$word  = ( 1 === $n % 10 && 11 !== $n % 100 ) ? 'відгук'
					: ( ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 10 || $n % 100 >= 20 ) ) ? 'відгуки' : 'відгуків' );
				$full  = (int) round( (float) $rating['rate'] );
				$label = sprintf( 'Оцінка учнів: %s з 5, %d %s', number_format_i18n( $rating['rate'], 1 ), $n, $word );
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
