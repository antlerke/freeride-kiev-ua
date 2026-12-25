<?php
/**
 * Каталог курсів: /motocourses/
 *
 * Адреса успадкована зі старого сайту й затверджена замовником.
 */
declare( strict_types = 1 );
get_header();

$intro = fr_t( (string) get_field( 'archive_intro', 'option' ) );
?>
<section class="hero hero-page">
	<?php $ah = (int) get_field( 'courses_hero', 'option' ); ?>
	<div class="hero-media<?php echo $ah ? '' : ' ph'; ?>">
		<?php // alt — з вкладення, див. single-fr_course.php ?>
		<?php echo $ah ? wp_get_attachment_image( $ah, 'fr-hero' ) : esc_html__( '[ФОТО: шолом крупним планом]', 'freeride' ); ?>
	</div>
	<div class="hero-veil"></div>
	<div class="wrap hero-in">
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Навігація сторінками', 'freeride' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Головна', 'freeride' ); ?></a><span>›</span><?php esc_html_e( 'Курси', 'freeride' ); ?>
		</nav>
		<h1><span class="slash"><i></i><i></i></span><?php echo esc_html( (string) ( fr_t( (string) get_field( 'archive_title', 'option' ) ) ?: __( 'Програми навчання', 'freeride' ) ) ); ?></h1>
		<?php if ( $intro ) : ?>
			<p class="lede"><?php echo esc_html( $intro ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php /* Акції над каталогом, а не в кожній картці: у списку з
         десяти курсів та сама плашка десять разів — шум. */ ?>
<section class="wrap" style="padding: 0 24px">
	<?php get_template_part( 'parts/promo-plate', null, [ 'class' => 'is-wide' ] ); ?>
</section>

<section class="wrap" id="levels" style="padding: 0 24px 48px">
	<?php if ( have_posts() ) : ?>
		<div class="progs" data-rev-group="up">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'parts/course-card' ); ?>
			<?php endwhile; ?>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'Курсів поки немає. Додайте їх у розділі «Курси» в адмінці.', 'freeride' ); ?></p>
	<?php endif; ?>
</section>

<?php get_template_part( 'parts/extras' ); ?>

<?php get_footer();
