<?php
/**
 * Сторінка інструктора.
 *
 * Людина обирає не школу, а того, з ким поїде. Тому тут усе про одного:
 * фото, хто він, скільки років у сідлі — і відгуки тих, хто вже з ним їздив.
 * Оцінки й тексти приходять із Appointer, де їх лишають після заняття:
 * вигадати такий відгук ніхто не може, він привʼязаний до оплаченого уроку.
 */

declare( strict_types = 1 );
get_header();

while ( have_posts() ) :
	the_post();
	$mid    = get_the_ID();
	$role   = (string) get_field( 'role', $mid );
	$exp    = (string) get_field( 'experience', $mid );
	$quote  = (string) get_field( 'quote', $mid );
	$tags   = (array) ( get_field( 'specialties', $mid ) ?: [] );
	$gen    = (string) get_field( 'name_gen', $mid );
	$apid   = (int) get_field( 'appointer_id', $mid );
	$rating = ( $apid && function_exists( 'fr_ap_rating' ) ) ? fr_ap_rating( $apid ) : null;
	$fb     = ( $apid && function_exists( 'fr_ap_feedback' ) ) ? fr_ap_feedback( $apid ) : [];
	$own    = function_exists( 'fr_reviews' ) ? fr_reviews( [ 'mate' => $mid, 'kind' => 'text' ] ) : [];

	// Кнопка веде на пробний урок із уже обраним інструктором:
	// людина прийшла по конкретну людину, не треба змушувати її шукати
	// це саме імʼя ще раз у списку.
	// Іменна кнопка — лише тому, у кого справді є робочий графік.
	// Інструктор може бути в команді й на сайті, але поки не брати
	// записів (нові, відпустка): тоді кнопка загальна, бо «Записатися
	// до Руслана» привело б на форму з порожнім календарем.
	$trial = get_posts( [ 'post_type' => FR_COURSE, 'name' => 'probnyj', 'numberposts' => 1 ] );
	$own_book = $trial && function_exists( 'fr_ap_takes_booking' ) && fr_ap_takes_booking( $apid );
	$book  = $own_book
		? add_query_arg( 'instructor', $apid, (string) get_permalink( $trial[0] ) ) . '#booking'
		: ( function_exists( 'fr_booking_url' ) ? fr_booking_url() : '' );
	?>
	<?php
	// Шапка — широка смуга 1.92:1, а фото інструкторів майже завжди
	// з телефона, вертикальні. При звичайному кадруванні по центру
	// у смугу потрапляє пояс, а не обличчя. Тому у вертикального
	// кадру зсуваємо видиме вікно вгору — там, де в портреті голова.
	$cover = (int) get_post_thumbnail_id( $mid );
	// Якщо є кадр, зібраний саме під смугу, беремо його: обкладинку тут
	// ріже по центру, і обличчя потрапляє під завісу з імʼям. Широкий
	// кадр ще й притискаємо вправо (is-wide) — на вузькому екрані смуга
	// вужча за нього, і без цього в кадр лізла б сама заливка.
	$band  = (int) ( get_field( 'hero_image' ) ?: 0 );
	$shot  = $band ?: $cover;
	$meta  = $shot ? (array) wp_get_attachment_metadata( $shot ) : [];
	$mw    = (int) ( $meta['width'] ?? 0 );
	$mh    = (int) ( $meta['height'] ?? 0 );
	$tall  = $mw && $mh && $mh > $mw;
	$wide  = $mw && $mh && ( $mw / $mh ) >= 2.4;
	$cls   = $shot ? '' : ' ph';
	$cls  .= $tall ? ' is-tall' : '';
	$cls  .= $wide ? ' is-wide' : '';
	?>
	<section class="hero hero-page">
		<div class="hero-media<?php echo esc_attr( $cls ); ?>">
			<?php echo $shot
				? wp_get_attachment_image( $shot, $band ? 'full' : 'fr-hero' )
				/* translators: %s — імʼя інструктора. */
				: sprintf( esc_html__( '[ФОТО: інструктор %s]', 'freeride' ), esc_html( get_the_title() ) ); ?>
		</div>
		<div class="hero-veil"></div>
		<div class="wrap hero-in">
			<?php fr_breadcrumbs(); ?>
			<h1><span class="slash"><i></i><i></i></span><?php the_title(); ?></h1>
			<?php if ( $role ) : ?>
				<p class="lede"><?php echo esc_html( $role ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="wrap mate-page" style="padding: 36px 24px 48px">
		<div class="mate-head">
			<?php if ( $rating ) : ?>
				<?php
				$n    = (int) $rating['count'];
				$word = fr_plural( $n, 'відгук', 'відгуки', 'відгуків' );
				$full = (int) round( (float) $rating['rate'] );
				?>
				<p class="mate-score">
					<b><?php echo esc_html( number_format_i18n( $rating['rate'], 1 ) ); ?></b>
					<span class="mate-stars" role="img" aria-label="<?php
						/* translators: %s — оцінка на кшталт «4,9». */
						echo esc_attr( sprintf( __( 'Оцінка %s з 5', 'freeride' ), number_format_i18n( $rating['rate'], 1 ) ) );
						?>">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<i class="<?php echo $i <= $full ? 'is-on' : ''; ?>" aria-hidden="true"><?php echo fr_icon( 'i-star', 17 ); ?></i>
						<?php endfor; ?>
					</span>
					<s><?php
						/* translators: 1 — кількість, 2 — слово «відгук» у потрібній формі. */
						echo esc_html( sprintf( __( '%1$d %2$s після занять', 'freeride' ), $n, $word ) );
						?></s>
				</p>
			<?php endif; ?>

			<?php if ( $exp ) : ?>
				<p class="mate-exp"><?php echo fr_icon( 'i-medal', 18 ); ?><?php echo esc_html( $exp ); ?></p>
			<?php endif; ?>

			<?php if ( $tags ) : ?>
				<ul class="mate-tags">
					<?php foreach ( $tags as $t ) : ?>
						<?php $t = is_array( $t ) ? ( $t['tag'] ?? '' ) : (string) $t; ?>
						<?php if ( $t ) : ?><li><?php echo esc_html( $t ); ?></li><?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php if ( get_the_content() ) : ?>
			<div class="entry mate-text"><?php the_content(); ?></div>
		<?php elseif ( $quote ) : ?>
			<p class="mate-text mate-quote"><?php echo esc_html( $quote ); ?></p>
		<?php endif; ?>

		<?php if ( $book ) : ?>
			<p class="mate-cta">
				<a class="btn btn-go btn-xl" href="<?php echo esc_url( $book ); ?>">
					<?php echo fr_icon( 'i-cal', 21 ); ?>
					<span><b><?php
						/* translators: %s — імʼя інструктора в родовому відмінку. */
						echo esc_html( $own_book && $gen ? sprintf( __( 'Записатися до %s', 'freeride' ), $gen ) : __( 'Записатися на заняття', 'freeride' ) );
						?></b></span>
					<?php echo fr_icon( 'i-arrow', 20 ); ?>
				</a>
			</p>
		<?php endif; ?>
	</section>

	<?php
	// Фото окремим блоком, а не в шапці: у шапці кадр ріжеться під
	// широку смугу, і вертикальному портретові там зрізало б голову.
	// Перший кадр — той самий, що вгорі: він обкладинка, і починати
	// галерею не з нього означало б загубити його в кінці.
	$shots = function_exists( 'fr_mate_photos' ) ? fr_mate_photos( $mid ) : [];
	if ( count( $shots ) > 1 ) :
		?>
		<section class="wrap mate-page" style="padding: 0 24px 48px">
			<h2 class="eyebrow-h"><span class="slash sm"><i></i><i></i></span><?php esc_html_e( 'Фото', 'freeride' ); ?></h2>
			<?php
			get_template_part( 'parts/photo-slider', null, [
				'ids'   => $shots,
				'size'  => 'large',
				'fit'   => 'contain',
				'label' => get_the_title(),
			] );
			?>
		</section>
	<?php endif; ?>

	<?php if ( $fb || $own ) : ?>
		<section class="wrap mate-page" style="padding: 0 24px 56px">
			<h2 class="eyebrow-h"><span class="slash sm"><i></i><i></i></span><?php esc_html_e( 'Що кажуть учні', 'freeride' ); ?></h2>

			<?php if ( $fb ) : ?>
				<?php if ( $own ) : ?>
					<h3 class="fb-group"><?php esc_html_e( 'Після занять', 'freeride' ); ?></h3>
				<?php endif; ?>
				<div class="fbs">
					<?php foreach ( $fb as $f ) : ?>
						<article class="fb">
							<div class="fb-head">
								<p class="fb-stars" role="img" aria-label="<?php
									/* translators: %d — оцінка від 1 до 5. */
									echo esc_attr( sprintf( __( '%d з 5', 'freeride' ), (int) $f['rate'] ) );
									?>">
									<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
										<i class="<?php echo $i <= (int) $f['rate'] ? 'is-on' : ''; ?>" aria-hidden="true"><?php echo fr_icon( 'i-star', 14 ); ?></i>
									<?php endfor; ?>
								</p>
								<?php // Не прикраса: це єдине, що пояснює відсутність імені ?>
								<span class="fb-ok"><?php echo fr_icon( 'i-shield', 14 ); ?><?php esc_html_e( 'Перевірений', 'freeride' ); ?></span>
							</div>
							<?php if ( $f['text'] ) : ?>
								<p class="fb-text"><?php echo esc_html( $f['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( $f['date'] ) : ?>
								<p class="fb-date"><?php echo esc_html( mb_strtolower( date_i18n( 'j F Y', (int) strtotime( $f['date'] ) ) ) ); ?></p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
				<p class="fb-note"><?php esc_html_e( 'Запрошення лишити відгук приходить лише тому, хто був на занятті. Тому ці оцінки без імен — і тому їх неможливо написати збоку.', 'freeride' ); ?></p>
			<?php endif; ?>

			<?php if ( $own ) : ?>
				<?php if ( $fb ) : ?>
					<h3 class="fb-group"><?php esc_html_e( 'Історії випускників', 'freeride' ); ?></h3>
				<?php endif; ?>
				<div class="revs">
					<?php foreach ( $own as $r ) { get_template_part( 'parts/review-card', null, [ 'review' => $r ] ); } ?>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>
<?php
endwhile;

get_footer();
