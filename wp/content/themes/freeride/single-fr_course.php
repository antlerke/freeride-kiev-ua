<?php
/**
 * Сторінка курсу.
 *
 * Два блоки тут не заповнюються руками, а рахуються: «із чого складаються
 * години» — зі складу самого курсу, таблиця порівняння — з усіх курсів
 * одразу. Через це вони фізично не можуть розійтися з прайсом, а редактор
 * не мусить памʼятати, що після зміни однієї ціни треба правити ще
 * чотири сторінки.
 */

declare( strict_types = 1 );
get_header();

$types = (array) ( get_field( 'lesson_types', 'option' ) ?: [] );
$byid  = [];
foreach ( $types as $t ) {
	if ( ! empty( $t['id'] ) ) {
		$byid[ $t['id'] ] = $t;
	}
}
// Категорії прав українською пишуть кирилицею: латинська «A» в
// українському рядку виглядає як друкарська помилка. В англійській
// версії вона лишається латинською, як у самому посвідченні.
$doc_label = static function ( string $d ): string {
	if ( ! fr_is_uk() ) {
		return $d;
	}
	return 'A1' === $d ? 'А1' : ( 'A' === $d ? 'А' : $d );
};

while ( have_posts() ) :
	the_post();
	$cid     = get_the_ID();
	$code   = (string) get_field( 'code', $cid );
	$hours  = fr_course_hours( $cid );
	$docs   = (array) ( get_field( 'docs', $cid ) ?: [] );
	$doctxt = implode( __( ' та ', 'freeride' ), array_map( $doc_label, $docs ) );

	// Пробний урок — єдиний курс, що лягає в одну годину календаря,
	// тож лише він записується онлайн. Решта це пакети на кілька занять:
	// їх узгоджують із інструктором, і форма слотів тут тільки збила б.
	$bookable = fr_is_bookable_course( $cid );
	?>
	<section class="chero">
		<div class="chero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
			<?php
			// alt беремо з самого вкладення, а не глушимо порожнім рядком:
			// тут тепер справжні знімки з майданчика, і вони несуть зміст.
			// У кадрів без опису (згенерованих) WordPress однаково віддасть
			// alt="", тож для них нічого не змінюється.
			?>
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero' ) : esc_html__( '[ФОТО курсу: горизонтальний кадр під усю ширину]', 'freeride' ); ?>
		</div>
		<div class="chero-veil"></div>
		<div class="wrap chero-in">
			<?php if ( $k = get_field( 'kicker', $cid ) ) : ?>
				<p class="chero-kicker"><span class="slash"><i></i><i></i></span><?php echo esc_html( $k ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( $code ?: get_the_title() ); ?></h1>
			<?php if ( $sub = get_field( 'summary', $cid ) ) : ?>
				<p class="chero-sub"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>

			<div class="facts">
				<?php if ( $hours ) : ?>
					<div class="fact"><?php echo fr_icon( 'i-clock', 26 ); ?>
						<div><b><?php echo esc_html( (string) $hours ); ?> <?php echo esc_html( fr_plural( $hours, 'година', 'години', 'годин' ) ); ?></b><span><?php esc_html_e( 'практики', 'freeride' ); ?></span></div></div>
				<?php endif; ?>
				<?php foreach ( (array) ( get_field( 'facts', $cid ) ?: [] ) as $f ) : ?>
					<div class="fact"><?php echo fr_icon( (string) ( $f['icon'] ?: 'i-check' ), 26 ); ?>
						<div><b><?php echo esc_html( (string) $f['title'] ); ?></b><span><?php echo esc_html( (string) ( $f['text'] ?? '' ) ); ?></span></div></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	$vp = (int) get_field( 'video_poster', $cid );
	$vu = (string) get_field( 'video_url', $cid );
	// Відео є не в кожного курсу, а поки що взагалі ні в кого. Без нього
	// третя колонка лишалася порожньою, і ряд обривався десь посеред
	// сторінки — тому розкладка знає, скільки в неї плиток.
	?>
	<section class="wrap" style="padding: 40px 24px 48px">
		<div class="top3<?php echo $vu || $vp ? '' : ' no-vid'; ?>">
			<?php if ( $vu || $vp ) : $tag = $vu ? 'a' : 'div'; ?>
				<<?php echo $tag; ?> class="vid" data-rev="left"<?php if ( $vu ) : ?> href="<?php echo esc_url( $vu ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
					<?php echo $vp
						? wp_get_attachment_image( $vp, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] )
						: '<div class="ph">[ВІДЕО: огляд курсу ' . esc_html( $code ) . ']</div>'; ?>
					<span class="vid-play"><?php echo fr_icon( 'i-play', 22 ); ?></span>
					<?php if ( $vl = get_field( 'video_length', $cid ) ) : ?>
						<span class="vid-len"><?php echo esc_html( $vl ); ?></span>
					<?php endif; ?>
				</<?php echo $tag; ?>>
			<?php endif; ?>

			<?php $inc = (array) ( get_field( 'includes', $cid ) ?: [] ); ?>
			<?php if ( $inc ) : ?>
				<div class="plan" data-rev="up">
					<h2 style="margin-bottom: 16px"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Програма курсу', 'freeride' ); ?></h2>
					<ul>
						<?php foreach ( $inc as $row ) : ?>
							<?php if ( empty( $row['text'] ) ) { continue; } ?>
							<li><?php echo fr_icon( 'i-check', 20 ); ?><?php echo esc_html( $row['text'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<aside class="pricebox" data-rev="right">
				<?php /* Стара ціна лише тоді, коли вона справді інша:
				         перекреслене число без знижки спантеличує. */
				$was = fr_course_price_full( $cid );
				if ( $was ) : ?>
					<div class="was"><?php echo esc_html( $was ); ?></div>
				<?php endif; ?>
				<div class="sum"><?php echo esc_html( fr_course_price( $cid ) ); ?></div>
				<p class="sum-note">
					<?php
					// У курсу без фіксованої програми годин немає взагалі:
					// «0 годин практики» тут було б просто неправдою.
					if ( $hours ) {
						echo esc_html( (string) $hours ) . ' ' . esc_html( fr_plural( $hours, 'година', 'години', 'годин' ) ) . ' ' . esc_html__( 'практики', 'freeride' );
					} else {
						esc_html_e( 'Кількість занять — за індивідуальною програмою', 'freeride' );
					}
					/* translators: %s — перелік категорій, наприклад «А та А1». */
					echo $doctxt ? ' · ' . esc_html( sprintf( __( 'документи %s включені', 'freeride' ), $doctxt ) ) : ''; ?>
				</p>
				<?php get_template_part( 'parts/promo-plate', null, [ 'class' => 'is-box', 'target' => (int) $cid ] ); ?>
				<a class="btn btn-go" href="<?php echo $bookable ? '#booking' : '#final'; ?>">
					<?php echo fr_icon( 'i-cal', 19 ); ?><?php echo esc_html( $bookable ? __( 'Вибрати час', 'freeride' ) : __( 'Записатися на курс', 'freeride' ) ); ?>
				</a>
				<?php $calc = get_post( fr_translated_id( (int) ( get_page_by_path( 'kalkulyator' )->ID ?? 0 ) ) ); ?>
				<?php if ( $calc ) : ?>
					<a class="btn btn-ghost" href="<?php echo esc_url( (string) get_permalink( $calc ) ); ?>"><?php echo fr_icon( 'i-calc', 19 ); ?><?php esc_html_e( 'Розрахувати свій курс', 'freeride' ); ?></a>
				<?php endif; ?>
				<?php $banks = (array) ( get_field( 'pay_banks', 'option' ) ?: [] ); ?>
				<?php if ( $banks ) : ?>
					<div class="pay">
						<p class="pay-t"><?php echo esc_html( (string) ( fr_t( (string) get_field( 'pay_title', 'option' ) ) ?: __( 'Оплата частинами', 'freeride' ) ) ); ?></p>
						<div class="pay-row">
							<?php foreach ( $banks as $b ) : ?><span><?php echo esc_html( fr_t( (string) $b['name'] ) ); ?></span><?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</aside>
		</div>
	</section>

	<?php
	$why = (array) ( get_field( 'why', $cid ) ?: [] );
	// Фото в картках — або в усіх, або в жодній. Один кадр серед трьох
	// порожніх прямокутників виглядає як недороблена сторінка, а картка
	// з іконкою, заголовком і текстом самодостатня й без знімка.
	$why_pics = $why && count( array_filter( array_column( $why, 'image' ) ) ) === count( $why );
	?>
	<?php if ( $why ) : ?>
		<section class="wrap" style="padding: 0 24px 48px">
			<h2 data-rev="up" style="margin-bottom: 20px"><span class="slash"><i></i><i></i></span><?php
				/* translators: %s — код курсу, наприклад STREET. */
				printf( esc_html__( 'Чому %s', 'freeride' ), esc_html( $code ) );
				?></h2>
			<?php // Карток буває від двох до чотирьох — колонок рівно стільки ж. ?>
			<div class="why n-<?php echo (int) min( 4, count( $why ) ); ?>" data-rev-group="up">
				<?php foreach ( $why as $w ) : $wi = (int) ( $w['image'] ?? 0 ); ?>
					<div class="why-card">
						<?php if ( $why_pics ) : ?>
							<div class="why-media">
								<?php echo wp_get_attachment_image( $wi, 'fr-card', false, [ 'alt' => '', 'loading' => 'lazy' ] ); ?>
							</div>
						<?php endif; ?>
						<div class="why-body"><?php echo fr_icon( (string) ( $w['icon'] ?: 'i-target' ), 26 ); ?>
							<b><?php echo esc_html( (string) $w['title'] ); ?></b>
							<span><?php echo esc_html( (string) ( $w['text'] ?? '' ) ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Склад годин — той самий mix, із якого рахуються години й калькулятор
	$mix = [];
	foreach ( (array) get_field( 'mix', $cid ) as $row ) {
		if ( empty( $row['type'] ) ) { continue; }
		$mix[ $row['type'] ] = ( $mix[ $row['type'] ] ?? 0 ) + (int) ( $row['hours'] ?? 0 );
	}
	if ( count( $mix ) > 1 ) :
		?>
		<section class="wrap" style="padding: 0 24px 48px">
			<h2 data-rev="up" style="margin-bottom: 20px"><span class="slash"><i></i><i></i></span><?php
				/* translators: 1 — кількість годин, 2 — слово «година» у потрібній формі. */
				printf( esc_html__( 'Із чого складаються %1$s %2$s', 'freeride' ), esc_html( (string) $hours ), esc_html( fr_plural( $hours, 'година', 'години', 'годин' ) ) );
				?></h2>
			<div class="mix" data-rev="up">
				<?php $n = 0; foreach ( $mix as $type => $h ) : $n++; $t = $byid[ $type ] ?? []; ?>
					<?php if ( $n > 1 ) : ?><span class="mix-op" aria-hidden="true">+</span><?php endif; ?>
					<div class="mix-part">
						<span class="pill pill-go"><?php echo esc_html( (string) $h ); ?> <?php esc_html_e( 'год', 'freeride' ); ?></span>
						<?php echo fr_icon( (string) ( $t['icon'] ?? 'i-moto' ), 28 ); ?>
						<b><?php echo esc_html( fr_t( (string) ( $t['label'] ?? $type ) ) ); ?></b>
						<span><?php echo esc_html( fr_t( (string) ( $t['desc'] ?? '' ) ) ); ?></span>
					</div>
				<?php endforeach; ?>
				<?php if ( $mr = get_field( 'mix_result', $cid ) ) : ?>
					<span class="mix-op" aria-hidden="true">=</span>
					<div class="mix-res">
						<b><?php esc_html_e( 'Результат', 'freeride' ); ?><?php
							/* translators: %s — перелік категорій, наприклад «А та А1». */
							echo $doctxt ? esc_html( sprintf( __( ': категорії %s', 'freeride' ), $doctxt ) ) : ''; ?></b>
						<span><?php echo esc_html( $mr ); ?></span>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Таблиця порівняння будується з усіх курсів: вести її руками на пʼятьох
	// сторінках означало б розійтися після першої ж зміни ціни.
	$all = fr_courses( true );
	if ( count( $all ) > 1 ) :
		$mixes = [];
		foreach ( $all as $c ) {
			$m = [];
			foreach ( (array) get_field( 'mix', $c->ID ) as $r ) {
				if ( ! empty( $r['type'] ) ) {
					$m[ $r['type'] ] = ( $m[ $r['type'] ] ?? 0 ) + (int) ( $r['hours'] ?? 0 );
				}
			}
			$mixes[ $c->ID ] = $m;
		}
		?>
		<section class="wrap" style="padding: 0 24px 48px">
			<h2 data-rev="up" style="margin-bottom: 20px"><span class="slash"><i></i><i></i></span><?php
				// Курс без фіксованих годин у таблиці не стоїть, тож
				// «цей курс у порівнянні з іншими» було б неправдою:
				// порівнювати в ній його нема з чим.
				if ( in_array( $cid, array_map( static fn( $c ) => (int) $c->ID, $all ), true ) ) {
					/* translators: %s — код курсу, наприклад STREET. */
					printf( esc_html__( '%s у порівнянні з іншими програмами', 'freeride' ), esc_html( $code ) );
				} else {
					esc_html_e( 'Програми з фіксованою кількістю годин', 'freeride' );
				}
				?></h2>
			<div class="cmp-wrap" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Таблиця порівняння програм, прокручується вбік', 'freeride' ); ?>">
				<table class="cmp">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Що входить', 'freeride' ); ?></th>
							<?php foreach ( $all as $c ) : $ch = fr_course_hours( $c->ID ); ?>
								<th scope="col"<?php echo $c->ID === $cid ? ' class="now" aria-current="true"' : ''; ?>><b><?php echo esc_html( (string) get_field( 'code', $c->ID ) ); ?></b><span><?php echo esc_html( (string) $ch ); ?> <?php esc_html_e( 'год', 'freeride' ); ?></span></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $byid as $tid => $t ) :
							$used = array_filter( $mixes, static fn( $m ) => ! empty( $m[ $tid ] ) );
							if ( ! $used ) { continue; }
							?>
							<tr>
								<th scope="row"><?php echo esc_html( fr_t( (string) ( $t['label'] ?? $tid ) ) ); ?></th>
								<?php foreach ( $all as $c ) : $h = $mixes[ $c->ID ][ $tid ] ?? 0; ?>
									<td class="<?php echo $c->ID === $cid ? ( $h ? 'now yes' : 'now no' ) : ( $h ? '' : 'no' ); ?>"><?php echo $h ? esc_html( $h . ' ' . __( 'год', 'freeride' ) ) : '—'; ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Категорії', 'freeride' ); ?></th>
							<?php foreach ( $all as $c ) :
								$d   = (array) ( get_field( 'docs', $c->ID ) ?: [] );
								$txt = implode( __( ' та ', 'freeride' ), array_map( $doc_label, $d ) ); ?>
								<td class="<?php echo $c->ID === $cid ? ( $txt ? 'now yes' : 'now no' ) : ( $txt ? '' : 'no' ); ?>"><?php echo esc_html( $txt ?: '—' ); ?></td>
							<?php endforeach; ?>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Вартість', 'freeride' ); ?></th>
							<?php foreach ( $all as $c ) : ?>
								<td class="sum<?php echo $c->ID === $cid ? ' now' : ''; ?>"><?php echo esc_html( number_format_i18n( fr_price_due( (int) get_field( 'price', $c->ID ), (int) $c->ID ) ) ); ?> <?php esc_html_e( 'грн', 'freeride' ); ?></td>
							<?php endforeach; ?>
						</tr>
					</tbody>
				</table>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Відгуки саме про цей курс — соціальний доказ там, де ухвалюють рішення
	$crevs = fr_reviews( [ 'course' => $cid, 'kind' => 'text', 'limit' => 2 ] );
	if ( $crevs ) :
		?>
		<section class="wrap" style="padding: 0 24px 48px">
			<h2 data-rev="up" style="margin-bottom: 20px"><span class="slash"><i></i><i></i></span><?php
				/* translators: %s — код курсу, наприклад STREET. */
				printf( esc_html__( 'Відгуки про %s', 'freeride' ), esc_html( $code ) );
				?></h2>
			<div class="revs" data-rev-group="up">
				<?php foreach ( $crevs as $r ) { get_template_part( 'parts/review-card', null, [ 'review' => $r ] ); } ?>
			</div>
		</section>
	<?php endif; ?>

	<?php $res = (array) ( get_field( 'results', $cid ) ?: [] ); ?>
	<?php if ( $res ) : ?>
		<section class="wrap" style="padding: 0 24px 48px">
			<h2 data-rev="up" style="margin-bottom: 20px"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Результат', 'freeride' ); ?></h2>
			<div class="result" data-rev-group="up">
				<?php foreach ( $res as $r ) : ?>
					<div><?php echo fr_icon( (string) ( $r['icon'] ?: 'i-medal' ), 30 ); ?><b><?php echo esc_html( (string) $r['title'] ); ?></b></div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( get_the_content() ) : ?>
		<section class="wrap" style="padding: 0 24px 48px"><div class="entry"><?php the_content(); ?></div></section>
	<?php endif; ?>

	<?php if ( $bookable ) : ?>
		<?php // Форма стоїть просто на сторінці курсу: зайвий перехід на
		      // окрему сторінку втрачає частину людей на рівному місці. ?>
		<section class="wrap" style="padding: 0 24px 56px; max-width: 760px">
			<?php
			// Пробний урок — це рівно одна година, і на цьому все. Решта
			// курсів розтягнута на тижні, тож онлайн бронюється ПЕРШЕ
			// заняття: людина має розуміти це до того, як натисне,
			// а не дізнатися з дзвінка.
			$hours = fr_course_hours( $cid );
			get_template_part( 'parts/booking', null, [
				'course' => get_post_field( 'post_name', $cid ),
				'title'  => __( 'Виберіть час', 'freeride' ),
				'intro'  => $hours > 1
					? __( 'Бронюємо перше заняття — решту годин складете з інструктором. Передоплати немає, платите на місці.', 'freeride' )
					: __( 'Одна година з інструктором. Передоплати немає — платите на місці.', 'freeride' ),
			] );
			?>
		</section>
	<?php endif; ?>

	<section class="final" id="final">
		<?php fr_final_media( $cid ); ?>
		<div class="final-veil"></div>
		<div class="wrap final-in">
			<h2><?php esc_html_e( 'Готові почати?', 'freeride' ); ?></h2>
			<?php if ( $ft = get_field( 'final_text', $cid ) ) : ?>
				<p><?php echo esc_html( $ft ); ?></p>
			<?php endif; ?>
			<?php if ( $bookable ) : ?>
				<?php // На самій сторінці пробного уроку кнопка «Пробний урок»
				      // вела б сама на себе — замість неї дорога до форми вище. ?>
				<a class="btn btn-go btn-xl" href="#booking">
					<?php echo fr_icon( 'i-cal', 21 ); ?>
					<span><b><?php esc_html_e( 'Вибрати час', 'freeride' ); ?></b></span>
					<?php echo fr_icon( 'i-arrow', 20 ); ?>
				</a>
			<?php else : ?>
				<?php get_template_part( 'parts/cta-trial' ); ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
