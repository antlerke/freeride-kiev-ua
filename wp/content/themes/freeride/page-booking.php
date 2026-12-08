<?php
/**
 * Template Name: Запис на заняття
 *
 * Сторінка з одним ділом: вибрати день, годину й залишити телефон.
 * Нічого іншого тут немає навмисно — усе, що відволікає, знижує запис.
 */

declare( strict_types = 1 );
get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="hero hero-page">
		<div class="hero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero', [ 'alt' => '' ] ) : esc_html__( '[ФОТО: інструктор і учень перед заняттям]', 'freeride' ); ?>
		</div>
		<div class="hero-veil"></div>
		<div class="wrap hero-in">
			<?php fr_breadcrumbs(); ?>
			<h1><span class="slash"><i></i><i></i></span><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="wrap" style="padding: 36px 24px 56px; max-width: 760px">
		<?php if ( get_the_content() ) : ?>
			<div class="prose" style="margin-bottom: 24px"><?php the_content(); ?></div>
		<?php endif; ?>
		<?php get_template_part( 'parts/booking' ); ?>
	</section>
<?php
endwhile;
get_footer();
