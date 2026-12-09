<?php
/**
 * Слайдер фотографій. Один на сторінку інструктора і на його картку.
 *
 * Доріжка — звичайний горизонтальний скрол зі snap. Тому гортання
 * пальцем працює без жодного рядка JS, а стрілки й крапки лише
 * доповнюють його. Вимкнули JS — слайдер не зник, його просто
 * гортають, як гортали б.
 *
 * @var int[]  $args['ids']   ID вкладень, у порядку показу.
 * @var string $args['size']  Розмір зображення.
 * @var string $args['fit']   'cover' ріже кадр під рамку, 'contain' вписує цілком.
 * @var bool   $args['card']  Картка: доріжка не ловить вказівник, щоб
 *                            клік по фото лишився кліком по картці.
 * @var string $args['label'] Чиї це фото — для озвучення з екранного читача.
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$ids = array_values( array_filter( array_map( 'intval', (array) ( $args['ids'] ?? [] ) ) ) );
if ( count( $ids ) < 2 ) {
	return;   // один кадр — це не слайдер, а картинка
}

$size  = (string) ( $args['size'] ?? 'fr-card' );
$fit   = 'contain' === ( $args['fit'] ?? 'cover' ) ? 'contain' : 'cover';
$card  = ! empty( $args['card'] );
$label = (string) ( $args['label'] ?? '' );
$n     = count( $ids );

// Унікальний на сторінці: карток інструкторів у ряду кілька, і без
// цього крапки однієї керували б доріжкою іншої.
$uid = wp_unique_id( 'ps-' );

// Якщо ВСІ кадри вертикальні — рамку теж робимо вертикальною. Інакше
// телефонний портрет 9:20 стоїть вузькою смужкою посеред широкої
// рамки, і розмитого тла виходить більше, ніж самого знімка.
// Мішані набори лишаються в широкій рамці: під неї добре лягає
// горизонтальний кадр, а вертикальний у ній хоч і вужчий, зате всі
// кадри одного інструктора однакового розміру.
$tall = 0;
$ar   = [];
foreach ( $ids as $id ) {
	// Розміри беремо того файлу, який справді піде в розмітку, а не
	// оригіналу: `fr-card` — обрізаний розмір, і в нього пропорції свої.
	// `wp_get_attachment_image_src()` сам відкотиться до повного, якщо
	// потрібного розміру не згенеровано.
	$src = wp_get_attachment_image_src( $id, $size );
	$w   = (int) ( $src[1] ?? 0 );
	$h   = (int) ( $src[2] ?? 0 );
	// Пропорції кадру віддаємо розмітці: за ними скрипт підганяє висоту
	// рамки під той знімок, що зараз на екрані, і сірих смуг не лишається.
	// Беремо їх тут, а не з `naturalWidth` у браузері: решта кадрів
	// вантажиться ліниво, і до їхнього завантаження розміру ще немає.
	$ar[ $id ] = ( $w && $h ) ? $w . '/' . $h : '';
	if ( $w && $h && $h > $w ) {
		$tall++;
	}
}
$tallset = $tall === $n;

$aria = $label
	/* translators: %s — імʼя інструктора. */
	? sprintf( __( 'Фотографії: %s', 'freeride' ), $label )
	: __( 'Фотографії', 'freeride' );
?>
<div class="pslide is-<?php echo esc_attr( $fit ); ?><?php echo $card ? ' is-card' : ''; ?><?php echo $tallset ? ' is-tallset' : ''; ?>"
	data-pslide role="group" aria-roledescription="<?php esc_attr_e( 'слайдер', 'freeride' ); ?>"
	aria-label="<?php echo esc_attr( $aria ); ?>">

	<div class="pslide-track" id="<?php echo esc_attr( $uid ); ?>" tabindex="0">
		<?php foreach ( $ids as $i => $id ) : ?>
			<div class="pslide-item" role="group" aria-roledescription="<?php esc_attr_e( 'слайд', 'freeride' ); ?>"
				<?php echo $ar[ $id ] ? 'style="--ar:' . esc_attr( $ar[ $id ] ) . '"' : ''; ?>
				aria-label="<?php
					/* translators: 1 — номер кадру, 2 — скільки їх усього. */
					echo esc_attr( sprintf( __( '%1$d з %2$d', 'freeride' ), $i + 1, $n ) );
					?>">
				<?php
				// Перший кадр вантажиться одразу, решта — ліниво: інакше
				// картка інструктора тягла б за собою три знімки, яких
				// ніхто не побачить, доки не натисне стрілку.
				$attr = [
					'alt'      => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
					'loading'  => $i ? 'lazy' : 'eager',
					'decoding' => 'async',
				];

				// Кадри в одного інструктора різних пропорцій: вертикальний
				// портрет у широкій рамці лишає по боках дві порожні смуги
				// завширшки з сам знімок. Замість них — той самий кадр,
				// розмитий і розтягнутий на всю рамку. Це та сама картинка,
				// не друга: браузер бере її з кешу, зайвого запиту немає.
				if ( 'contain' === $fit ) {
					echo wp_get_attachment_image( $id, $size, false, $attr + [
						'class'       => 'pslide-blur',
						'alt'         => '',
						'aria-hidden' => 'true',
					] );
				}

				echo wp_get_attachment_image( $id, $size, false, $attr );
				?>
			</div>
		<?php endforeach; ?>
	</div>

	<button class="pslide-nav pslide-prev" type="button" hidden
		aria-controls="<?php echo esc_attr( $uid ); ?>"
		aria-label="<?php esc_attr_e( 'Попереднє фото', 'freeride' ); ?>">
		<?php echo fr_icon( 'i-chev', 20 ); ?>
	</button>
	<button class="pslide-nav pslide-next" type="button" hidden
		aria-controls="<?php echo esc_attr( $uid ); ?>"
		aria-label="<?php esc_attr_e( 'Наступне фото', 'freeride' ); ?>">
		<?php echo fr_icon( 'i-chev', 20 ); ?>
	</button>

	<div class="pslide-dots">
		<?php foreach ( $ids as $i => $id ) : ?>
			<button type="button" data-go="<?php echo (int) $i; ?>"
				aria-controls="<?php echo esc_attr( $uid ); ?>"
				<?php echo $i ? '' : 'aria-current="true"'; ?>
				aria-label="<?php
					/* translators: %d — номер кадру. */
					echo esc_attr( sprintf( __( 'Фото %d', 'freeride' ), $i + 1 ) );
					?>"><i></i></button>
		<?php endforeach; ?>
	</div>
</div>
