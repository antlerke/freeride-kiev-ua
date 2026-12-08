<?php
/**
 * Картка текстового відгуку.
 *
 * @var WP_Post $args['review']
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Увага: у частинах шаблону не можна заводити змінну $id. WordPress
   оголошує її глобальною в load_template(), тож присвоєння тут мовчки
   перезаписує $id у файлі, який цю частину підключив, і там
   «зникають» усі наступні поля. Тому скрізь $rid, $cid, $pid. */
$r = $args['review'] ?? null;
if ( ! $r instanceof WP_Post ) {
	return;
}
$rid     = $r->ID;
$rate   = max( 1, min( 5, (int) get_field( 'rating', $rid ) ) );
$course = (int) get_field( 'course', $rid );
$mate   = (int) get_field( 'mate', $rid );
$given  = (string) get_field( 'given', $rid );
$shot   = (int) get_field( 'photo', $rid );

// Підпис під імʼям: курс, інструктор або обидва
$about = [];
/* translators: %s — код курсу, наприклад STREET. */
if ( $course ) { $about[] = sprintf( __( 'Курс %s', 'freeride' ), (string) get_field( 'code', $course ) ); }
/* translators: %s — імʼя інструктора. */
if ( $mate )   { $about[] = sprintf( __( 'інструктор %s', 'freeride' ), get_the_title( $mate ) ); }
?>
<article class="rev" data-course="<?php echo esc_attr( $course ? (string) get_field( 'code', $course ) : '' ); ?>"
	data-mate="<?php echo esc_attr( (string) $mate ); ?>">
	<div class="rev-who">
		<?php
		// Фото автора є далеко не в кожного відгуку, а порожнє сіре коло
		// виглядає як недовантажена картинка. Замість нього — монограма:
		// перша літера імені, яке й так стоїть поруч.
		$ava = has_post_thumbnail( $rid );
		?>
		<div class="rev-ava<?php echo $ava ? '' : ' mono'; ?>" aria-hidden="true">
			<?php echo $ava
				? get_the_post_thumbnail( $rid, 'thumbnail', [ 'alt' => '', 'loading' => 'lazy' ] )
				: esc_html( mb_strtoupper( mb_substr( wp_strip_all_tags( get_the_title( $rid ) ), 0, 1, 'UTF-8' ), 'UTF-8' ) ); ?>
		</div>
		<div>
			<b><?php echo esc_html( get_the_title( $rid ) ); ?></b>
			<?php if ( $about ) : ?>
				<span class="rev-course"><?php echo esc_html( implode( ', ', $about ) ); ?></span>
			<?php endif; ?>
			<span class="stars" role="img" aria-label="<?php
				/* translators: %d — оцінка від 1 до 5. */
				printf( esc_attr__( 'Оцінка %d з 5', 'freeride' ), (int) $rate );
				?>">
				<?php for ( $i = 0; $i < $rate; $i++ ) { echo fr_icon( 'i-star', 15 ); } ?>
			</span>
			<?php if ( $given ) : ?>
				<span class="rev-date"><?php echo esc_html( mb_strtolower( (string) wp_date( 'j F Y', strtotime( $given ) ), 'UTF-8' ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>
	<div class="rev-text">
		<?php echo fr_icon( 'i-quote', 26 ); ?>
		<p><?php echo esc_html( wp_strip_all_tags( $r->post_content ) ); ?></p>
	</div>
	<?php if ( $shot ) : ?>
		<div class="rev-shot"><?php echo wp_get_attachment_image( $shot, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] ); ?></div>
	<?php endif; ?>
</article>
