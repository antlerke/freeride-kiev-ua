<?php
/**
 * Template Name: Про нас
 *
 * Інструктори беруться з розділу «Інструктори», а не переписуються
 * тут руками: той самий список показується на сторінці «Команда».
 */

declare( strict_types = 1 );
get_header();

while ( have_posts() ) :
	the_post();
	$pid = get_the_ID();
	?>
	<section class="hero hero-page">
		<div class="hero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero', [ 'alt' => '' ] ) : esc_html__( '[ФОТО: мотоцикліст на тлі Києва]', 'freeride' ); ?>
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

	<?php if ( $fname = get_field( 'founder_name', $pid ) ) : ?>
		<section class="wrap" style="padding: 0 24px 48px">
			<div class="founder" data-rev="up">
				<?php $fp = (int) get_field( 'founder_photo', $pid ); ?>
				<div class="founder-photo<?php echo $fp ? '' : ' ph'; ?>">
					<?php
					// medium_large, а не fr-card: рамка тут вузька й висока, а
					// fr-card — обрізаний горизонтальний кадр 760x520. Його
					// довелося б різати вдруге, уже в браузері, і від портрета
					// лишалася б смужка. Некадрований розмір лягає як треба.
					echo $fp ? wp_get_attachment_image( $fp, 'medium_large', false, [ 'alt' => esc_attr( (string) $fname ), 'loading' => 'lazy' ] ) : esc_html__( '[ФОТО: вертикальний портрет засновника]', 'freeride' ); ?>
				</div>
				<div class="founder-body">
					<p class="kicker-sm"><?php esc_html_e( 'Звернення засновника', 'freeride' ); ?></p>
					<h2><?php echo esc_html( (string) $fname ); ?></h2>
					<?php if ( $fr = get_field( 'founder_role', $pid ) ) : ?>
						<p class="founder-role"><?php echo esc_html( $fr ); ?></p>
					<?php endif; ?>
					<?php if ( $fq = get_field( 'founder_quote', $pid ) ) : ?>
						<blockquote>
							<?php
							// Тут не одна репліка, а звернення на кілька абзаців.
							// Поле — textarea з new_lines => '', тобто віддає переноси
							// як є, і esc_html злив би все в суцільний блок. Тож ділимо
							// по порожніх рядках самі: wpautop не підходить, бо ліпить
							// <br> на кожен одинарний перенос.
							foreach ( preg_split( '/\R{2,}/u', trim( (string) $fq ) ) as $para ) :
								$para = trim( (string) $para );
								if ( '' === $para ) {
									continue;
								}
								?>
								<p><?php echo esc_html( $para ); ?></p>
							<?php endforeach; ?>
						</blockquote>
					<?php endif; ?>
					<?php if ( $fs = get_field( 'founder_sign', $pid ) ) : ?>
						<div class="founder-sign"><span><?php echo esc_html( $fs ); ?></span></div>
					<?php endif; ?>
				</div>
				<?php $facts = (array) ( get_field( 'founder_facts', $pid ) ?: [] ); ?>
				<?php if ( $facts ) : ?>
					<div class="founder-facts">
						<?php foreach ( $facts as $f ) : ?>
							<div class="fact"><?php echo fr_icon( (string) ( $f['icon'] ?: 'i-check' ), 26 ); ?>
								<div><b><?php echo esc_html( (string) $f['value'] ); ?></b><span><?php echo esc_html( (string) ( $f['label'] ?? '' ) ); ?></span></div></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$mtxt  = get_field( 'mission_text', $pid );
	$prin  = (array) ( get_field( 'principles', $pid ) ?: [] );
	if ( $mtxt || $prin ) :
		$mi = (int) get_field( 'mission_image', $pid );
		?>
		<section class="mission">
			<div class="mission-media<?php echo $mi ? '' : ' ph'; ?>">
				<?php echo $mi ? wp_get_attachment_image( $mi, 'fr-hero', false, [ 'alt' => '', 'loading' => 'lazy' ] ) : esc_html__( '[ФОТО: гірська дорога]', 'freeride' ); ?>
			</div>
			<div class="mission-veil"></div>
			<div class="wrap mission-in">
				<div class="mission-txt" data-rev="left">
					<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Наша місія', 'freeride' ); ?></h2>
					<?php if ( $mtxt ) : ?><p><?php echo esc_html( $mtxt ); ?></p><?php endif; ?>
				</div>
				<?php if ( $prin ) : ?>
					<div data-rev="right">
						<h3 style="margin:0"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Наші принципи', 'freeride' ); ?></h3>
						<div class="principles">
							<?php foreach ( $prin as $p ) : ?>
								<div class="principle"><?php echo fr_icon( (string) ( $p['icon'] ?: 'i-check' ), 34 ); ?>
									<b><?php echo wp_kses( nl2br( esc_html( (string) $p['title'] ) ), [ 'br' => [] ] ); ?></b></div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Показуємо всіх: замовник просив 10.12.2026. Посилання «Уся
	// команда →» лишається — воно веде на сторінку з біографіями.
	$mates = fr_mates(); ?>
	<?php if ( $mates ) : ?>
		<section class="wrap" style="padding: 48px 24px">
			<div class="head-row" data-rev="up">
				<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Команда інструкторів', 'freeride' ); ?></h2>
				<?php
				$team = get_post( fr_translated_id( (int) ( get_page_by_path( 'komanda' )->ID ?? 0 ) ) );
				if ( $team ) :
					?>
					<a href="<?php echo esc_url( (string) get_permalink( $team ) ); ?>" style="font-weight:700; font-size:15px"><?php esc_html_e( 'Уся команда →', 'freeride' ); ?></a>
				<?php endif; ?>
			</div>
			<div class="team" data-rev-group="up">
				<?php foreach ( $mates as $m ) { get_template_part( 'parts/mate-card', null, [ 'mate' => $m ] ); } ?>
			</div>
		</section>
	<?php endif; ?>

	<?php $stats = (array) ( get_field( 'stats', $pid ) ?: [] ); ?>
	<?php if ( $stats ) : ?>
		<section class="wrap" style="padding: 0 24px 48px">
			<div class="stats" data-rev-group="up">
				<?php foreach ( $stats as $s ) : ?>
					<div class="stat"><?php echo fr_icon( (string) ( $s['icon'] ?: 'i-check' ), 26 ); ?>
						<div><b><?php echo esc_html( (string) $s['value'] ); ?></b><span><?php echo esc_html( (string) ( $s['label'] ?? '' ) ); ?></span></div></div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$steps = (array) ( get_field( 'steps', $pid ) ?: [] );
	$chips = (array) ( get_field( 'gear_chips', $pid ) ?: [] );
	if ( $steps || $chips ) :
		?>
		<section class="wrap" style="padding: 0 24px 48px">
			<div class="duo">
				<?php if ( $steps ) : ?>
					<div class="duo-col" data-rev="left">
						<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Як ми навчаємо', 'freeride' ); ?></h2>
						<div class="duo-split">
							<div class="steps">
								<?php foreach ( $steps as $s ) : ?>
									<div class="step"><?php echo fr_icon( (string) ( $s['icon'] ?: 'i-check' ), 24 ); ?>
										<div><b><?php echo esc_html( (string) $s['title'] ); ?></b><span><?php echo esc_html( (string) ( $s['text'] ?? '' ) ); ?></span></div></div>
								<?php endforeach; ?>
							</div>
							<?php $si = (int) get_field( 'steps_image', $pid ); ?>
							<div class="duo-photo<?php echo $si ? '' : ' ph'; ?>">
								<?php echo $si ? wp_get_attachment_image( $si, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] ) : esc_html__( '[ФОТО: мотоцикл у русі]', 'freeride' ); ?>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $chips ) : ?>
					<div class="duo-col" data-rev="right">
						<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Наша техніка та екіпірування', 'freeride' ); ?></h2>
						<?php $gi = (int) get_field( 'gear_image', $pid ); ?>
						<div class="duo-wide<?php echo $gi ? '' : ' ph'; ?>">
							<?php echo $gi ? wp_get_attachment_image( $gi, 'fr-hero', false, [ 'alt' => '', 'loading' => 'lazy' ] ) : esc_html__( '[ФОТО: мотоцикли школи в ряд]', 'freeride' ); ?>
						</div>
						<div class="chips">
							<?php foreach ( $chips as $ch ) : ?>
								<span class="chip"><?php echo fr_icon( (string) ( $ch['icon'] ?: 'i-check' ), 20 ); ?><?php echo esc_html( (string) $ch['text'] ); ?></span>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( get_the_content() ) : ?>
		<section class="wrap" style="padding: 0 24px 48px"><div class="entry"><?php the_content(); ?></div></section>
	<?php endif; ?>

	<section class="final" id="final">
		<?php fr_final_media( $pid ); ?>
		<div class="final-veil"></div>
		<div class="wrap final-in">
			<h2><?php esc_html_e( 'Приєднуйтесь до спільноти FreeRide!', 'freeride' ); ?></h2>
			<?php if ( $ft = get_field( 'final_text', $pid ) ) : ?>
				<p><?php echo esc_html( $ft ); ?></p>
			<?php endif; ?>
			<?php get_template_part( 'parts/cta-trial' ); ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
