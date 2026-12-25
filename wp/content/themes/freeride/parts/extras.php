<?php
/**
 * Разові заняття — блок під курсами, на головній і в каталозі.
 *
 * Навіщо. Курси школа продає пакетами, але половина людей приходить не
 * по пакет: хтось хоче одну годину на великому мотоциклі, хтось —
 * виїзд у місто перед сезоном. Такі заняття в прайсі були завжди, а на
 * сайті їх не було видно ніде, крім калькулятора: щоб знайти, треба
 * було здогадатися зайти в калькулятор і зняти пакет. Замовник
 * попросив показати їх так само помітно, як курси (2026-12-18).
 *
 * Показуємо лише ті, під які в CRM справді є послуга: саме це
 * перевіряє fr_bookable_extras(). Інакше картка вела б на форму, яка
 * не має куди записати, — гірше, ніж не показати зовсім.
 *
 * Опис, іконка й ціна беруться з прайсу та списку типів занять, нічого
 * не вписано в шаблон: ціни тут міняються частіше за розмітку.
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$fr_extras = function_exists( 'fr_bookable_extras' )
	? fr_bookable_extras( function_exists( 'fr_lang' ) ? (string) fr_lang() : '' )
	: [];

if ( ! $fr_extras ) {
	return;
}

$fr_book = function_exists( 'fr_booking_url' ) ? fr_booking_url() : home_url( '/' );
?>
<section class="wrap" id="extras" style="padding: 0 24px 48px">
	<div data-rev="up" style="display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: baseline; margin-bottom: 8px">
		<h2 style="margin: 0; flex-grow: 1"><span class="slash"><i></i><i></i></span><?php esc_html_e( 'Разові заняття', 'freeride' ); ?></h2>
	</div>
	<p data-rev="up" class="xtra-lede"><?php
		esc_html_e( 'Без пакета й без зобовʼязань: платите тільки за ту годину, яку обрали. Мотоцикл, екіпірування та паливо — наші.', 'freeride' );
	?></p>

	<div class="xtra" data-rev-group="up">
		<?php foreach ( $fr_extras as $fr_e ) : ?>
			<a class="xtra-i" href="<?php echo esc_url( add_query_arg( 'course', $fr_e['slug'], $fr_book ) ); ?>">
				<?php /* «грн/год» уже є в перекладі — не плодимо ще один рядок на те саме. */ ?>
				<span class="pill pill-go"><?php
					echo esc_html( number_format_i18n( fr_price_due( (int) $fr_e['rate'], (string) $fr_e['id'] ) ) );
				?>&nbsp;<?php esc_html_e( 'грн/год', 'freeride' ); ?></span>
				<?php echo fr_icon( (string) $fr_e['icon'], 28 ); ?>
				<b><?php echo esc_html( (string) $fr_e['label'] ); ?></b>
				<?php if ( '' !== (string) $fr_e['desc'] ) : ?>
					<span class="xtra-d"><?php echo esc_html( (string) $fr_e['desc'] ); ?></span>
				<?php endif; ?>
				<em><?php esc_html_e( 'Вибрати час', 'freeride' ); ?><?php echo fr_icon( 'i-arrow', 17 ); ?></em>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
	/* Знижка за документом діє й на разові заняття, тож згадати про
	   неї треба там, де стоять їхні ціни, а не лише біля курсів. */
	get_template_part( 'parts/promo-plate', null, [
		'class'  => 'is-wide',
		'target' => array_values( array_column( $fr_extras, 'id' ) ),
	] );
	?>
</section>
