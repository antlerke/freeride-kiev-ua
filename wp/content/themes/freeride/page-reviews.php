<?php
/**
 * Template Name: Відгуки
 *
 * Відгуки — окремий тип запису, а не текст у сторінці: їх додають
 * і адміністратор, і згодом самі учні після заняття. Один відгук може
 * стосуватися курсу, інструктора або обох — і тоді потрапляє в обидва
 * списки, не дублюючись.
 *
 * Середня оцінка й кількість рахуються з самих відгуків: вписана руками
 * цифра розійшлася б із тим, що видно нижче на цій же сторінці.
 */

declare( strict_types = 1 );
get_header();

while ( have_posts() ) :
	the_post();
	$pid    = get_the_ID();
	$score = fr_review_score();
	// Відеовідгук без посилання на саме відео — порожня картка з сірим
	// прямокутником замість кадру. Такі не показуємо: блок зникає цілком,
	// доки не з'явиться хоч одне справжнє відео.
	$vids = array_values( array_filter(
		fr_reviews( [ 'kind' => 'video' ] ),
		static fn( $v ) => (string) get_field( 'video_url', $v->ID ) !== ''
	) );
	$texts = fr_reviews( [ 'kind' => 'text' ] );

	// Курси, про які справді є відгуки — фільтр не має пропонувати порожнечу
	$course_codes = [];
	foreach ( $texts as $t ) {
		$c = (int) get_field( 'course', $t->ID );
		if ( $c ) {
			$course_codes[ (string) get_field( 'code', $c ) ] = true;
		}
	}
	$course_codes = array_keys( $course_codes );
	?>
	<section class="hero hero-page">
		<div class="hero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero', [ 'alt' => '' ] ) : esc_html__( '[ФОТО: мотоцикліст зі спини на тлі Києва]', 'freeride' ); ?>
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

	<section class="wrap" style="padding: 0 24px 26px">
		<div class="stats score" data-rev-group="up">
			<?php if ( $score['count'] ) : ?>
				<div class="stat">
					<div class="score-big"><b><?php echo esc_html( number_format_i18n( $score['avg'], 1 ) ); ?></b><?php echo fr_icon( 'i-star', 22, 'star-on' ); ?></div>
					<div><span><?php
						/* translators: 1 — кількість, 2 — слово «відгук» у потрібній формі. */
						echo esc_html( sprintf( __( '%1$d %2$s на сайті', 'freeride' ), $score['count'], fr_plural( (int) $score['count'], 'відгук', 'відгуки', 'відгуків' ) ) );
						?></span></div>
				</div>
			<?php endif; ?>
			<?php if ( $g = get_field( 'google_rating', $pid ) ) : ?>
				<div class="stat"><?php echo fr_icon( 'i-google', 24 ); ?>
					<div><b style="font-size:19px"><?php echo esc_html( $g ); ?></b><span><?php echo esc_html( (string) get_field( 'google_count', $pid ) ); ?></span></div></div>
			<?php endif; ?>
			<?php foreach ( (array) ( get_field( 'stats', $pid ) ?: [] ) as $s ) : ?>
				<div class="stat"><?php echo fr_icon( (string) ( $s['icon'] ?: 'i-check' ), 26 ); ?>
					<div><b><?php echo esc_html( (string) $s['value'] ); ?></b><span><?php echo esc_html( (string) ( $s['label'] ?? '' ) ); ?></span></div></div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php // Рейка фільтрів потрібна й без відео: вибір за курсом і посилання
	// на Google корисні самі по собі. Перемикачі «відео / текстові»
	// з'являються лише тоді, коли є що перемикати.
	if ( $texts ) : ?>
		<section class="wrap" style="padding: 0 24px 26px">
			<div class="filters" id="filters" data-rev="up">
				<?php if ( $vids ) : ?>
					<button class="pill-btn" type="button" data-show="all" aria-pressed="true"><?php esc_html_e( 'Усі відгуки', 'freeride' ); ?> (<?php echo esc_html( (string) ( count( $vids ) + count( $texts ) ) ); ?>)</button>
					<button class="pill-btn" type="button" data-show="video" aria-pressed="false">
						<?php echo fr_icon( 'i-play', 17 ); ?><?php esc_html_e( 'Відео', 'freeride' ); ?> (<?php echo esc_html( (string) count( $vids ) ); ?>)</button>
					<button class="pill-btn" type="button" data-show="text" aria-pressed="false">
						<?php echo fr_icon( 'i-quote', 17 ); ?><?php esc_html_e( 'Текстові', 'freeride' ); ?> (<?php echo esc_html( (string) count( $texts ) ); ?>)</button>
				<?php endif; ?>
				<?php if ( $gu = get_field( 'google_url', $pid ) ) : ?>
					<a class="pill-btn" href="<?php echo esc_url( $gu ); ?>" target="_blank" rel="noopener">
						<?php echo fr_icon( 'i-google', 17 ); ?><?php esc_html_e( 'На Google', 'freeride' ); ?><?php echo fr_icon( 'i-ext', 15 ); ?></a>
				<?php endif; ?>
				<span class="spacer"></span>
				<?php if ( count( $course_codes ) > 1 ) : ?>
					<label class="pill-btn" style="gap:10px"><?php esc_html_e( 'За курсом', 'freeride' ); ?>
						<select id="by-course" style="font:inherit; font-weight:700; border:0; background:transparent; color:inherit">
							<option value="all"><?php esc_html_e( 'усі', 'freeride' ); ?></option>
							<?php foreach ( $course_codes as $code ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $code ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $vids ) : ?>
		<section class="wrap" id="sec-video" style="padding: 0 24px 48px">
			<div class="head-row" data-rev="up">
				<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Відеовідгуки наших учнів', 'freeride' ); ?></h2>
				<?php if ( count( $vids ) > 2 ) : ?>
					<span class="vid-nav">
						<button type="button" data-scroll="-1" aria-label="<?php esc_attr_e( 'Попередні відео', 'freeride' ); ?>"><?php echo fr_icon( 'i-arrow', 18 ); ?></button>
						<button type="button" data-scroll="1" aria-label="<?php esc_attr_e( 'Наступні відео', 'freeride' ); ?>"><?php echo fr_icon( 'i-arrow', 18 ); ?></button>
					</span>
				<?php endif; ?>
			</div>
			<div class="vids" id="vids" role="region" aria-label="<?php esc_attr_e( 'Відеовідгуки', 'freeride' ); ?>" tabindex="0">
				<?php foreach ( $vids as $v ) :
					$c   = (int) get_field( 'course', $v->ID );
					$url = (string) get_field( 'video_url', $v->ID );
					$tag = $url ? 'a' : 'article';
					?>
					<<?php echo $tag; ?> class="vid"<?php if ( $url ) : ?> href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
						<span class="vid-shot<?php echo has_post_thumbnail( $v->ID ) ? '' : ' ph'; ?>">
							<?php echo has_post_thumbnail( $v->ID )
								? get_the_post_thumbnail( $v->ID, 'fr-card', [ 'alt' => '', 'loading' => 'lazy' ] )
								: ''; ?>
						</span>
						<?php if ( $c ) : ?><span class="vid-tag"><?php echo esc_html( (string) get_field( 'code', $c ) ); ?></span><?php endif; ?>
						<span class="vid-play"><?php echo fr_icon( 'i-play', 22 ); ?></span>
						<b><?php echo esc_html( get_the_title( $v->ID ) ); ?></b>
						<?php if ( $vl = get_field( 'video_length', $v->ID ) ) : ?>
							<span class="vid-time"><?php echo esc_html( $vl ); ?></span>
						<?php endif; ?>
					</<?php echo $tag; ?>>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $texts ) : ?>
		<section class="wrap" id="sec-text" style="padding: 0 24px 48px">
			<div class="head-row" data-rev="up">
				<h2><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Що говорять наші учні', 'freeride' ); ?></h2>
			</div>
			<div class="revs" id="revs" data-rev-group="up">
				<?php foreach ( $texts as $t ) { get_template_part( 'parts/review-card', null, [ 'review' => $t ] ); } ?>
			</div>
			<p class="muted" id="revs-empty" hidden style="text-align:center; margin:18px 0 0"><?php esc_html_e( 'Про цей курс відгуків поки немає.', 'freeride' ); ?></p>
		</section>
	<?php endif; ?>

	<?php
	/*
	 * Відгуки з Google і Facebook. Їх малює Trustindex — чому саме він
	 * і чому цей блок не стоїть за згодою на кукі, розписано в
	 * fr_reviews_html() (inc/template-tags.php).
	 *
	 * Два джерела поспіль, а не одне: гуглові свіжі, фейсбукові — з
	 * 2020–2021 років, коли люди ще писали рекомендації у фейсбуці.
	 * Саме тому в фейсбуковому віджеті вимкнено дати: поставити
	 * «6 років тому» поряд із грудневими означало б натякнути, що
	 * школа затихла, хоча затих лише той спосіб писати відгуки.
	 * Звідки який відгук, видно з піктограми на кожній картці.
	 *
	 * Поки своїх відгуків у базі немає, цей блок і є «що говорять
	 * учні» — інакше він лише доповнює свої, і заголовок інший.
	 */
	$rv_google = fr_reviews_html( 'google' );
	$rv_fb     = fr_reviews_html( 'facebook' );

	// Адреси самих джерел. Гуглова лежить у полі сторінки (те саме
	// поле читає блок «Рейтинг на Google» нижче), фейсбукова — серед
	// посилань на соцмережі в налаштуваннях сайту, звідки її бере й
	// підвал. Окремого поля не заводимо: адреса сторінки школи одна
	// на весь сайт, і двоє полів для неї рано чи пізно розійдуться.
	$rv_gurl = (string) get_field( 'google_url', $pid );
	$rv_furl = '';
	foreach ( fr_contacts()['socials'] as $rv_s ) {
		if ( 'fb' === ( $rv_s['kind'] ?? '' ) && ! empty( $rv_s['url'] ) ) {
			$rv_furl = (string) $rv_s['url'];
			break;
		}
	}

	if ( $rv_google || $rv_fb ) :
		?>
	<section class="wrap" id="sec-outside" style="padding: 0 24px 48px">
		<div class="head-row" data-rev="up">
			<h2><span class="slash"><i></i><i></i></span><?php echo esc_html( $texts ? __( 'Нас оцінюють і поза сайтом', 'freeride' ) : __( 'Що говорять наші учні', 'freeride' ) ); ?></h2>
		</div>
		<div data-rev="up">
			<?php echo $rv_google; ?>
			<?php if ( $rv_google && $rv_gurl ) : ?>
				<p class="revs-src">
					<a class="pill-btn" href="<?php echo esc_url( $rv_gurl ); ?>" target="_blank" rel="noopener">
						<?php echo fr_icon( 'i-google', 18 ); ?>
						<?php esc_html_e( 'Усі відгуки в Google', 'freeride' ); ?>
						<?php echo fr_icon( 'i-ext', 15 ); ?>
					</a>
				</p>
			<?php endif; ?>

			<?php echo $rv_fb; ?>
			<?php if ( $rv_fb && $rv_furl ) : ?>
				<p class="revs-src">
					<a class="pill-btn" href="<?php echo esc_url( $rv_furl ); ?>" target="_blank" rel="noopener">
						<?php echo fr_icon( 'i-fb', 18 ); ?>
						<?php esc_html_e( 'Усі відгуки у Facebook', 'freeride' ); ?>
						<?php echo fr_icon( 'i-ext', 15 ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$press = (array) ( get_field( 'press', $pid ) ?: [] );
	$gu    = get_field( 'google_url', $pid );
	if ( $press || $gu ) :
		?>
		<section class="wrap" style="padding: 0 24px 48px">
			<div class="press" data-rev="up">
				<?php if ( $press ) : ?>
					<div>
						<h3><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Про нас пишуть', 'freeride' ); ?></h3>
						<div class="press-logos">
							<?php foreach ( $press as $p ) :
								$logo = (int) ( $p['logo'] ?? 0 );
								$url  = (string) ( $p['url'] ?? '' );
								$tag  = $url ? 'a' : 'span';
								?>
								<<?php echo $tag; ?> class="<?php echo $logo ? '' : 'press-txt'; ?>"<?php if ( $url ) : ?> href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
									<?php // Без файлу логотипа — назва видання текстом, а не «[ЛОГО: …]».
									echo $logo
										? wp_get_attachment_image( $logo, 'medium', false, [ 'alt' => esc_attr( (string) $p['name'] ), 'loading' => 'lazy' ] )
										: '<span class="press-name">' . esc_html( (string) $p['name'] ) . '</span>'; ?>
								</<?php echo $tag; ?>>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( $gu ) : ?>
					<div>
						<h3><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Рейтинг на Google', 'freeride' ); ?></h3>
						<div class="google-row">
							<?php echo fr_icon( 'i-google', 26 ); ?>
							<span class="score-big"><b style="font-family:'Montserrat',sans-serif; font-weight:800; font-style:italic"><?php echo esc_html( (string) ( get_field( 'google_rating', $pid ) ?: '—' ) ); ?></b>
								<?php echo fr_icon( 'i-star', 20, 'perk-ic' ); ?></span>
							<span class="muted" style="font-size:14.5px"><?php echo esc_html( (string) get_field( 'google_count', $pid ) ); ?></span>
							<a class="pill-btn" href="<?php echo esc_url( $gu ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Переглянути на карті', 'freeride' ); ?><?php echo fr_icon( 'i-ext', 15 ); ?></a>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="final" id="final">
		<?php fr_final_media( $pid ); ?>
		<div class="final-veil"></div>
		<div class="wrap final-in">
			<h2><?php esc_html_e( 'Хочете так само?', 'freeride' ); ?></h2>
			<p><?php esc_html_e( 'Почніть із пробного уроку — і напишіть свій відгук за кілька тижнів.', 'freeride' ); ?></p>
			<?php get_template_part( 'parts/cta-trial' ); ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
