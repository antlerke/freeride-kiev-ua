<?php
/**
 * Картка курсу на головній. Однакова у двох блоках — сходинок
 * навчання і спеціальних програм, — тож лежить окремо.
 *
 * @var array $args ['course' => WP_Post]
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$c = $args['course'] ?? null;
if ( ! $c instanceof WP_Post ) { return; }

$h = fr_course_hours( $c->ID );
?>
<a class="lvl" href="<?php echo esc_url( (string) get_permalink( $c ) ); ?>">
	<div class="lvl-head"><i></i><span>
		<b><?php echo esc_html( (string) get_field( 'code', $c->ID ) ); ?></b>
		<em><?php echo esc_html( get_the_title( $c ) ); ?></em>
	</span></div>
	<div class="lvl-media<?php echo has_post_thumbnail( $c->ID ) ? '' : ' ph'; ?>">
		<?php echo has_post_thumbnail( $c->ID )
			? get_the_post_thumbnail( $c->ID, 'fr-card', [ 'alt' => '', 'loading' => 'lazy' ] )
			: esc_html__( '[ФОТО не додано]', 'freeride' ); ?>
	</div>
	<div class="lvl-foot">
		<span class="lvl-hrs">
			<?php
			// У курсу без фіксованої програми годин немає, тож показуємо
			// те, що там справді є, — ставку за годину.
			if ( $h ) {
				echo fr_icon( 'i-clock', 19 );
				echo esc_html( (string) $h ) . ' ' . esc_html( fr_plural( $h, 'година', 'години', 'годин' ) );
			} else {
				echo fr_icon( 'i-piggy', 19 );
				echo esc_html( fr_course_price( $c->ID ) );
			}
			?>
		</span>
		<span class="lvl-go"><?php echo fr_icon( 'i-arrow', 17 ); ?></span>
	</div>
</a>
