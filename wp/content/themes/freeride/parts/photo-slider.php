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
// Пропорції беремо того файлу, який справді піде в розмітку, а не
// оригіналу: `fr-card` — обрізаний розмір, і пропорції в нього свої.
//
// Поріг 1.3, а не «вище за ширше». Рамка буває 3/2, 4/3 і 4/5 — яка
// саме, вирішує ширина екрана, і PHP про це не знає. Тож кадр, який
// помітно ширший за будь-яку з них, заповнює рамку цілком, а решта —
// вертикальні й квадратні — вписується. Квадрат важливий окремо:
// `cover` зрізав би йому третину висоти.
$tall  = 0;
$whole = [];
foreach ( $ids as $id ) {
	$src           = wp_get_attachment_image_src( $id, $size );
	$w             = (int) ( $src[1] ?? 0 );
	$h             = (int) ( $src[2] ?? 0 );
	$whole[ $id ]  = ! $w || ! $h || ( $w / $h ) < 1.3;
	$tall         += ( $w && $h && $h > $w ) ? 1 : 0;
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
			<div class="pslide-item<?php echo $whole[ $id ] ? ' is-whole' : ''; ?>" role="group" aria-roledescription="<?php esc_attr_e( 'слайд', 'freeride' ); ?>"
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

				// Розмите тло — лише під вертикальним кадром. Горизонтальний
				// рамку заповнює сам (див. slider.css), і тло під ним ніде
				// не визирає; вертикальний же лишає по боках дві порожні
				// смуги завширшки з сам знімок, і замість них стоїть той
				// самий кадр, розмитий і розтягнутий на всю рамку. Це та
				// сама картинка, не друга: браузер бере її з кешу.
				if ( 'contain' === $fit && $whole[ $id ] ) {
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
