<?php
/**
 * Template Name: Контакти
 *
 * Сторінка, заради якої існують усі інші: тут людина пише або дзвонить.
 * Тому телефон і месенджери стоять вище за форму — більшість не хоче
 * заповнювати поля, якщо можна натиснути одну кнопку.
 */

declare( strict_types = 1 );
get_header();

$c      = fr_contacts();
$labels = fr_channel_labels();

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

	<!-- Швидкі контакти: один клік, без форми -->
	<?php
	// Кожен канал — окреме посилання. Доти картка була одна на всіх
	// і вела в перший канал зі списку: людина тиснула на значок
	// Telegram, а відкривався WhatsApp. Пошта тут же, поруч із
	// месенджерами: окрема картка під неї забирала чверть ряду, щоб
	// показати адресу, яку однаково видно в підвалі. Канали беремо
	// з «Контакти сайту», тож додати ще один можна з адмінки.
	$chat = array_values( array_filter(
		$c['messengers'],
		static fn( $m ) => in_array( $m['kind'] ?? '', [ 'viber', 'wa', 'tg', 'mail' ], true ) && ! empty( $m['url'] )
	) );
	$has_mail = (bool) array_filter( $chat, static fn( $m ) => 'mail' === $m['kind'] );

	// Карток у ряду буває різна кількість — колонок рівно стільки ж.
	$qn = (int) (bool) $c['phone'] + (int) (bool) $chat + (int) (bool) $c['hours'];
	?>
	<section class="wrap" style="padding: 0 24px 40px">
		<div class="qcon n-<?php echo (int) max( 1, $qn ); ?>" data-rev-group="up">
			<?php if ( $c['phone'] ) : ?>
				<?php
				// Шеврона тут більше немає: він обіцяв перехід, якого
				// не відбувається. На телефоні tel: відкриває набір, а
				// на компʼютері не робить нічого — там замість стрілки
				// стоїть «Скопіювати», і клік справді копіює номер.
				?>
				<a class="qcon-card is-tel" href="tel:<?php echo esc_attr( $c['phone_raw'] ?: $c['phone'] ); ?>">
					<span class="qcon-ic"><?php echo fr_icon( 'i-phone', 21 ); ?></span>
					<span class="qcon-txt"><s><?php esc_html_e( 'Телефон', 'freeride' ); ?></s><b><?php echo esc_html( $c['phone'] ); ?></b></span>
					<span class="qcon-copy" aria-live="polite"><?php esc_html_e( 'Скопіювати', 'freeride' ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $chat ) : ?>
				<div class="qcon-card is-chat">
					<span class="qcon-txt">
						<s><?php echo esc_html( $has_mail ? __( 'Месенджери і пошта', 'freeride' ) : __( 'Месенджери', 'freeride' ) ); ?></s>
						<b><?php esc_html_e( 'Написати зараз', 'freeride' ); ?></b>
					</span>
					<span class="qcon-chans">
						<?php foreach ( $chat as $m ) :
							// Для пошти підказкою ставимо саму адресу: окремої
							// картки з нею більше немає, а людина часом хоче
							// не натиснути, а скопіювати.
							$tip = 'mail' === $m['kind'] && $c['email'] ? $c['email'] : $labels[ $m['kind'] ][1];
							?>
							<a class="qcon-chan ch-<?php echo esc_attr( $m['kind'] ); ?>"
							   href="<?php echo esc_url( $m['url'] ); ?>"<?php echo str_starts_with( $m['url'], 'http' ) ? ' target="_blank" rel="noopener"' : ''; ?>
							   aria-label="<?php echo esc_attr( $labels[ $m['kind'] ][1] ); ?>"
							   title="<?php echo esc_attr( $tip ); ?>">
								<?php echo fr_icon( $labels[ $m['kind'] ][0], 21 ); ?>
							</a>
						<?php endforeach; ?>
					</span>
				</div>
			<?php endif; ?>

			<?php if ( $c['hours'] ) : ?>
				<div class="qcon-card is-static">
					<span class="qcon-ic"><?php echo fr_icon( 'i-clock', 21 ); ?></span>
					<span class="qcon-txt">
						<s><?php esc_html_e( 'Графік роботи', 'freeride' ); ?><?php echo $c['other'] ? ', ' . esc_html( mb_strtolower( $c['label'] ) ) : ''; ?></s>
						<b><?php echo esc_html( $c['hours'] ); ?></b>
						<?php if ( $c['other'] && $c['other']['hours'] ) : ?>
							<s><?php echo esc_html( $c['other']['label'] . ' — ' . $c['other']['hours'] ); ?></s>
						<?php endif; ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- Локація -->
	<?php
	$map   = (int) get_field( 'loc_map', $pid );
	$photo = (int) get_field( 'loc_photo', $pid );
	if ( $map || $photo || $c['address'] ) :
		?>
		<section class="wrap" style="padding: 0 24px 40px">
			<div class="loc" data-rev-group="up">
				<div class="loc-map">
					<?php if ( $map ) : ?>
						<?php echo wp_get_attachment_image( $map, 'large', false, [ 'alt' => esc_attr__( 'Карта проїзду', 'freeride' ), 'loading' => 'lazy' ] ); ?>
					<?php elseif ( $c['geo'] ) : ?>
						<?php
						// Знімка карти немає, а місце показати треба.
						// OpenStreetMap вбудовується вільно — потрібне лише
						// посилання на джерело; Google для цього хоче ключ
						// і згоду на свої куки. Вантажиться, коли доїде
						// до екрана.
						[ $lat, $lon ] = $c['geo'];
						$d   = 0.006;
						$box = sprintf( '%F,%F,%F,%F', $lon - $d, $lat - $d / 2, $lon + $d, $lat + $d / 2 );
						?>
						<iframe class="loc-osm" loading="lazy" title="<?php esc_attr_e( 'Карта: де нас знайти', 'freeride' ); ?>"
							src="<?php echo esc_url( 'https://www.openstreetmap.org/export/embed.html?bbox=' . $box . '&layer=mapnik&marker=' . $lat . ',' . $lon ); ?>"></iframe>
					<?php else : ?>
						<div class="ph" style="aspect-ratio: 16/11">[КАРТА: статичний знімок]</div>
					<?php endif; ?>
					<?php if ( $c['map_url'] ) : ?>
						<a class="loc-ext" href="<?php echo esc_url( $c['map_url'] ); ?>" target="_blank" rel="noopener"
						   aria-label="<?php esc_attr_e( 'Відкрити карту в новій вкладці', 'freeride' ); ?>"><?php echo fr_icon( 'i-ext', 18 ); ?></a>
					<?php endif; ?>
				</div>

				<div class="loc-txt">
					<?php if ( $e = get_field( 'loc_eyebrow', $pid ) ) : ?>
						<p class="eyebrow"><i></i><?php echo esc_html( $e ); ?></p>
					<?php endif; ?>
					<h2><?php echo esc_html( (string) ( get_field( 'loc_title', $pid ) ?: __( 'Наш майданчик', 'freeride' ) ) ); ?></h2>
					<?php if ( $m = get_field( 'loc_metro', $pid ) ) : ?>
						<p class="loc-row"><?php echo fr_icon( 'i-pin', 21 ); ?><b><?php echo esc_html( $m ); ?></b></p>
					<?php endif; ?>
					<?php
					// Адреса веде просто в маршрут Google Карт: сюди приходять
					// за тим, щоб доїхати, а не щоб прочитати назву вулиці.
					$route = $c['address'] ? fr_route_url() : '';
					if ( $c['address'] ) : ?>
						<p class="loc-row"><?php echo fr_icon( 'i-moto', 21 ); ?><span>
							<?php if ( $route ) : ?>
								<b><a class="loc-adr" href="<?php echo esc_url( $route ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $c['address'] ); ?><?php echo fr_icon( 'i-ext', 15 ); ?></a></b>
							<?php else : ?>
								<b><?php echo esc_html( $c['address'] ); ?></b>
							<?php endif; ?>
							<?php
							$note = array_filter( [
								/* translators: %s — «узимку» або «улітку». */
								$c['other'] ? sprintf( __( '%s ми тут', 'freeride' ), mb_strtolower( $c['label'] ) ) : '',
								(string) ( get_field( 'loc_note', $pid ) ?: '' ),
							] );
							if ( $note ) :
								?>
								<s><?php echo esc_html( implode( ' · ', $note ) ); ?></s>
							<?php endif; ?>
						</span></p>
					<?php endif; ?>

					<?php
					// Другий майданчик. Людина має знати про переїзд
					// заздалегідь: вона планує навчання на місяці вперед,
					// і «а де ви будете влітку» — питання, яке інакше
					// прилетить менеджеру телефоном.
					if ( $c['other'] && $c['other']['address'] ) :
						?>
						<p class="loc-row loc-alt"><?php echo fr_icon( 'i-cal', 21 ); ?><span>
							<b><?php echo esc_html( $c['other']['label'] ); ?> — <?php echo esc_html( $c['other']['address'] ); ?></b>
							<s><?php
								echo esc_html( $c['other']['hours'] ?: '' );
								if ( $c['other']['map_url'] ) {
									echo $c['other']['hours'] ? ' · ' : '';
									printf(
										'<a href="%s" target="_blank" rel="noopener">%s</a>',
										esc_url( $c['other']['map_url'] ),
										esc_html__( 'на карті', 'freeride' )
									);
								}
							?></s>
						</span></p>
					<?php endif; ?>
				</div>

				<div class="loc-photo<?php echo $photo ? '' : ' ph'; ?>">
					<?php
					// Тут кадр не декоративний: він показує те саме місце,
					// адресу якого читач щойно прочитав поруч, — тож alt
					// беремо з вкладення (див. single-fr_course.php).
					echo $photo
						? wp_get_attachment_image( $photo, 'fr-card', false, [ 'loading' => 'lazy' ] )
						: esc_html__( '[ФОТО: майданчик із конусами]', 'freeride' ); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Форма і онлайн-запис -->
	<section class="wrap" style="padding: 0 24px 40px">
		<div class="duo-form" data-rev-group="up">

			<?php
			get_template_part( 'parts/lead-form', null, [
				'title'   => (string) ( get_field( 'form_title', $pid ) ?: __( 'Звʼяжіться з нами', 'freeride' ) ),
				'button'  => (string) ( get_field( 'form_button', $pid ) ?: __( 'Надіслати запит', 'freeride' ) ),
				'success' => (string) ( get_field( 'form_success', $pid ) ?: __( 'Дякуємо! Передзвонимо найближчим часом.', 'freeride' ) ),
				'topics'  => (array) ( get_field( 'form_topics', $pid ) ?: [] ),
			] );
			?>

			<?php
			// Порожнє поле — ведемо на власну сторінку запису, а не
			// в зовнішній кабінет Appointer. Заповнене — працює як
			// ручне перевизначення.
			$bu = (string) ( get_field( 'book_url', $pid ) ?: fr_booking_url() );
			if ( $bu ) :
				?>
				<div class="bookcard">
					<div class="bookcard-txt">
						<?php echo fr_icon( 'i-cal', 28, 'bookcard-ic' ); ?>
						<h2><?php echo esc_html( (string) get_field( 'book_title', $pid ) ); ?></h2>
						<?php if ( $bt = get_field( 'book_text', $pid ) ) : ?>
							<p><?php echo esc_html( $bt ); ?></p>
						<?php endif; ?>
						<a class="btn btn-go btn-xl" href="<?php echo esc_url( $bu ); ?>">
							<span><b><?php echo esc_html( (string) ( get_field( 'book_button', $pid ) ?: __( 'Записатися', 'freeride' ) ) ); ?></b></span>
							<?php echo fr_icon( 'i-arrow', 20 ); ?></a>
					</div>
					<?php
					// Без зображення картка стає в одну колонку. Порожній
					// прямокутник замість нього нічого не додає: заголовок,
					// текст і кнопка самодостатні.
					$bi = (int) get_field( 'book_image', $pid );
					if ( $bi ) :
						?>
						<div class="bookcard-img">
							<?php echo wp_get_attachment_image( $bi, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php $bene = (array) ( get_field( 'benefits', $pid ) ?: [] ); ?>
	<?php if ( $bene ) : ?>
		<section class="wrap" style="padding: 0 24px 56px">
			<div class="wins" data-rev-group="up">
				<?php foreach ( $bene as $b ) : ?>
					<div>
						<?php echo fr_icon( (string) ( $b['icon'] ?: 'i-check' ), 28 ); ?>
						<b><?php echo esc_html( (string) $b['title'] ); ?>
							<?php if ( ! empty( $b['text'] ) ) : ?><s><?php echo esc_html( $b['text'] ); ?></s><?php endif; ?>
						</b>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( get_the_content() ) : ?>
		<section class="wrap" style="padding: 0 24px 56px">
			<div class="entry"><?php the_content(); ?></div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
