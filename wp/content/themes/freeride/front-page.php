<?php
/**
 * Головна.
 *
 * Чотири рівні внизу — не окремий список, а ті самі курси з розділу
 * «Курси». Додали курс або змінили ціну — головна оновилася сама.
 */

declare( strict_types = 1 );
get_header();

$fid = (int) get_option( 'page_on_front' );
?>
<section class="hero">
	<div class="hero-media<?php echo has_post_thumbnail( $fid ) ? '' : ' ph'; ?>">
		<?php echo has_post_thumbnail( $fid )
			? get_the_post_thumbnail( $fid, 'fr-hero', [ 'alt' => '' ] )
			: esc_html__( '[ФОТО: мотоцикліст на трасі, вечірнє світло]', 'freeride' ); ?>
	</div>
	<div class="hero-veil"></div>
	<div class="wrap hero-in">
		<h1><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Мотошкола', 'freeride' ); ?><br>Free<span class="ride">Ride</span></h1>
		<?php if ( $sub = get_field( 'hero_sub', $fid ) ) : ?>
			<p class="hero-sub"><?php echo esc_html( $sub ); ?></p>
		<?php endif; ?>
		<?php
		if ( $motto = get_field( 'hero_motto', $fid ) ) :
			// Останнє слово підсвічується — так у макеті, і так воно
			// лишається підсвіченим, хоч би яке гасло поставили
			$words = preg_split( '/\s+/u', trim( (string) $motto ) );
			$last  = array_pop( $words );
			?>
			<p class="hero-motto"><?php
				echo esc_html( implode( ' ', $words ) );
				echo $words ? ' ' : '';
				?><span><?php echo esc_html( (string) $last ); ?></span></p>
		<?php endif; ?>

		<div class="hero-cta">
			<?php get_template_part( 'parts/cta-trial' ); ?>
			<?php if ( $v = get_field( 'video_url', $fid ) ) : ?>
				<a class="btn btn-ghost btn-xl" href="<?php echo esc_url( $v ); ?>" target="_blank" rel="noopener">
					<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M3 1.6 15.5 9 3 16.4V1.6Z" fill="currentColor"/></svg>
					<span><b><?php echo esc_html( (string) ( get_field( 'video_label', $fid ) ?: __( 'Дивитись відео', 'freeride' ) ) ); ?></b><s class="muted"><?php esc_html_e( 'про навчання', 'freeride' ); ?></s></span></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php $perks = (array) ( get_field( 'perks', $fid ) ?: [] ); ?>
<?php if ( $perks ) : ?>
	<section class="wrap" style="padding: 0 24px">
		<div class="perks" data-rev-group="up">
			<?php foreach ( $perks as $p ) : ?>
				<div class="perk">
					<?php echo fr_icon( (string) ( $p['icon'] ?: 'i-check' ), 30, 'perk-ic' ); ?>
					<div><b><?php echo esc_html( (string) $p['title'] ); ?></b><span><?php echo esc_html( (string) ( $p['text'] ?? '' ) ); ?></span></div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php $courses = fr_courses( true ); ?>
<?php if ( $courses ) : ?>
	<section class="wrap" id="levels" style="padding: 44px 24px 48px">
		<div data-rev="up" style="display: flex; flex-wrap: wrap; gap: 16px; align-items: baseline; margin-bottom: 26px">
			<h2 style="margin: 0; flex-grow: 1"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Оберіть свій рівень навчання', 'freeride' ); ?></h2>
			<a href="<?php echo esc_url( (string) get_post_type_archive_link( FR_COURSE ) ); ?>" style="font-weight: 700; font-size: 15px"><?php esc_html_e( 'Усі курси та ціни →', 'freeride' ); ?></a>
		</div>
		<div class="levels" data-rev-group="up">
			<?php foreach ( $courses as $c ) : $h = fr_course_hours( $c->ID ); ?>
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
						<span class="lvl-hrs"><?php echo fr_icon( 'i-clock', 19 ); ?><?php echo esc_html( (string) $h ); ?> <?php echo esc_html( fr_plural( $h, 'година', 'години', 'годин' ) ); ?></span>
						<span class="lvl-go"><?php echo fr_icon( 'i-arrow', 17 ); ?></span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $rt = get_field( 'rider_text', $fid ) ) : ?>
	<section class="wrap" id="rider" style="padding: 0 24px 48px">
		<div class="rider" data-rev="up">
			<div>
				<h2><span class="slash"><i></i><i></i></span>Rider&nbsp;Card<sup style="font-size:.5em; vertical-align:super">®</sup></h2>
				<?php if ( $rl = get_field( 'rider_lede', $fid ) ) : ?>
					<p class="rider-lede"><?php echo esc_html( $rl ); ?></p>
				<?php endif; ?>
				<?php $pts = (array) ( get_field( 'rider_points', $fid ) ?: [] ); ?>
				<?php if ( $pts ) : ?>
					<ul>
						<?php foreach ( $pts as $pt ) : ?>
							<li><?php echo fr_icon( 'i-check', 21, 'perk-ic' ); ?><?php echo esc_html( (string) $pt['text'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<?php get_template_part( 'parts/rider-phone' ); ?>
			<div class="rider-side">
				<p><?php echo wp_kses( (string) $rt, [ 'br' => [] ] ); ?></p>
				<?php if ( $ru = get_field( 'rider_url', $fid ) ) : ?>
					<a class="btn btn-ghost" href="<?php echo esc_url( $ru ); ?>"><?php esc_html_e( 'Детальніше про Rider Card', 'freeride' ); ?>
						<?php echo fr_icon( 'i-arrow', 19 ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * Відгуки на головній — справжні, з Google, тим самим Elfsight, що й на
 * сторінці відгуків, але окремим віджетом: він скорочений (кілька карток
 * каруселлю, без фільтрів і форми), і покази двох віджетів рахуються
 * нарізно, тож головна не з'їдає місячний ліміт сторінки відгуків.
 *
 * Самі тексти до нас не потрапляють і в базі не зберігаються — умови
 * Google це прямо забороняють.
 */
$elf = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) get_field( 'elfsight_app', $fid ) ) );
if ( $elf ) :
	wp_enqueue_script(
		'elfsight',
		'https://elfsightcdn.com/platform.js',
		[],
		null,
		[ 'strategy' => 'async', 'in_footer' => true ]
	);
	$rv_link = (string) get_field( 'reviews_link', $fid );
	?>
	<section class="wrap" id="review" style="padding: 0 24px 40px">
		<div data-rev="up" style="display: flex; flex-wrap: wrap; gap: 16px; align-items: baseline; margin-bottom: 22px">
			<h2 style="margin: 0; flex-grow: 1"><span class="slash"><i></i><i></i></span><?php echo esc_html( (string) ( get_field( 'reviews_title', $fid ) ?: __( 'Що про нас кажуть', 'freeride' ) ) ); ?></h2>
			<?php if ( $rv_link ) : ?>
				<a href="<?php echo esc_url( $rv_link ); ?>" style="font-weight: 700; font-size: 15px"><?php esc_html_e( 'Усі відгуки', 'freeride' ); ?> &rarr;</a>
			<?php endif; ?>
		</div>
		<div data-rev="up">
			<div class="elfsight-app-<?php echo esc_attr( $elf ); ?>" data-elfsight-app-lazy></div>
		</div>
	</section>
<?php endif; ?>

<section class="final" id="final">
	<?php fr_final_media( $fid ); ?>
	<div class="final-veil"></div>
	<div class="wrap final-in">
		<h2><?php esc_html_e( 'Готовий(а) розпочати?', 'freeride' ); ?></h2>
		<?php if ( $ft = get_field( 'final_text', $fid ) ) : ?>
			<p><?php echo esc_html( $ft ); ?></p>
		<?php endif; ?>
		<?php get_template_part( 'parts/cta-trial' ); ?>
	</div>
</section>

<?php get_footer();
