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

<?php
// Акції стоять перед цінами, а не після: знижку треба побачити до
// того, як прочитаєш суму, інакше блок перетворюється на втіху
// заднім числом. Прострочене відсіює fr_promos().
// Акції читає плагін: там же описані й самі поля. Без нього
// сторінка має жити далі, а не падати.
$promos = function_exists( 'fr_promos' ) ? fr_promos( $fid ) : [];
if ( $promos ) :
	$pr_note = trim( (string) get_field( 'promos_note', $fid ) );
	?>
	<section class="wrap" id="promos" style="padding: 40px 24px 0">
		<div class="promos" data-rev="up">
			<h2 class="promos-h"><span class="slash"><i></i><i></i></span><?php echo esc_html( (string) ( get_field( 'promos_title', $fid ) ?: __( 'Акції та знижки', 'freeride' ) ) ); ?></h2>
			<div class="promo-grid">
				<?php foreach ( $promos as $p ) : ?>
					<div class="promo">
						<div class="promo-top">
							<?php echo fr_icon( (string) ( $p['icon'] ?: 'i-piggy' ), 26, 'promo-ic' ); ?>
							<b class="promo-val"><?php echo esc_html( (string) $p['value'] ); ?></b>
						</div>
						<b class="promo-t"><?php echo esc_html( (string) $p['title'] ); ?></b>
						<?php if ( $pt = (string) ( $p['text'] ?? '' ) ) : ?>
							<span class="promo-d"><?php echo esc_html( $pt ); ?></span>
						<?php endif; ?>
						<?php
						// Акція може діяти не на все — тоді мовчати про це
						// означає пообіцяти більше, ніж дають.
						$scope = function_exists( 'fr_promo_scope_text' ) ? fr_promo_scope_text( $p ) : '';
						$until = fr_promo_until( (string) ( $p['until'] ?? '' ) );
						?>
						<em class="promo-u"><?php echo esc_html( trim( $scope . ( $scope && $until ? ' · ' : '' ) . $until ) ); ?></em>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			// Примітка пояснює, як акції поєднуються між собою. Коли
			// чинна лишилася одна, поєднувати нема з чим — і рядок
			// зникає разом із простроченою акцією, сам.
			if ( $pr_note && count( $promos ) > 1 ) :
				?>
				<p class="promo-note"><?php echo fr_icon( 'i-check', 19 ); ?><span><?php echo esc_html( $pr_note ); ?></span></p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php
// Сходинка навчання й окремі програми — це різні речі, тож і блоки
// різні. Ділить їх поле «місце на головній», а не прапорець
// калькулятора: ADVANCED CONTROL у калькуляторі не потрібен (годин
// у нього немає), але на головній потрібен.
$courses = fr_courses();
$by_kind = [ 'level' => [], 'special' => [] ];
foreach ( $courses as $c ) {
	$k = (string) ( get_field( 'kind', $c->ID ) ?: 'level' );
	if ( isset( $by_kind[ $k ] ) ) {
		$by_kind[ $k ][] = $c;
	}
}
?>
<?php if ( $by_kind['level'] ) : ?>
	<section class="wrap" id="levels" style="padding: 44px 24px 48px">
		<div data-rev="up" style="display: flex; flex-wrap: wrap; gap: 16px; align-items: baseline; margin-bottom: 26px">
			<h2 style="margin: 0; flex-grow: 1"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Оберіть свій рівень навчання', 'freeride' ); ?></h2>
			<a href="<?php echo esc_url( (string) get_post_type_archive_link( FR_COURSE ) ); ?>" style="font-weight: 700; font-size: 15px"><?php esc_html_e( 'Усі курси та ціни →', 'freeride' ); ?></a>
		</div>
		<div class="levels" data-rev-group="up">
			<?php foreach ( $by_kind['level'] as $c ) : ?>
				<?php get_template_part( 'parts/level-card', null, [ 'course' => $c ] ); ?>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $by_kind['special'] ) : ?>
	<section class="wrap" id="special" style="padding: 0 24px 48px">
		<h2 data-rev="up" style="margin-bottom: 26px"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Курси', 'freeride' ); ?></h2>
		<div class="levels<?php echo 3 === count( $by_kind['special'] ) ? ' levels-3' : ''; ?>" data-rev-group="up">
			<?php foreach ( $by_kind['special'] as $c ) : ?>
				<?php get_template_part( 'parts/level-card', null, [ 'course' => $c ] ); ?>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php get_template_part( 'parts/extras' ); ?>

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
 * Відгуки на головній — ті самі, що й на сторінці відгуків, і той
 * самий віджет: безкоштовний тариф Trustindex дозволяє один віджет
 * на плагін, окремого «короткого» не налаштувати. Тому тут лише
 * гуглові (вони свіжі) і лише перший ряд — решту ховає клас
 * is-short у revs.css, а поруч із заголовком стоїть посилання на
 * повну сторінку.
 *
 * Чому Trustindex і чому без згоди на кукі — у fr_reviews_html()
 * (inc/template-tags.php).
 */
$rv_google = fr_reviews_html( 'google', 'is-short' );
if ( $rv_google ) :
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
		<?php echo $rv_google; ?>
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
