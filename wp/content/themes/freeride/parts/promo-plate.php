<?php
/**
 * Плашка з чинними акціями.
 *
 * Той самий перелік, що й на головній, але вузьким рядком: тут вона
 * стоїть поруч із ціною й має пояснити, чому число саме таке, а не
 * продати знижку вдруге.
 *
 * Показує всі чинні акції, і ті, що вже враховані в ціні, і ті, що
 * дають за документом. Інакше людина бачила б знижену ціну й не
 * знала, звідки вона, — або навпаки, не дізналася б, що їй належить
 * ще одна.
 *
 * Аргумент `target` звужує перелік до тих акцій, що справді діють на
 * цю позицію: ID курсу числом або код заняття рядком. Масив означає
 * «будь-що з цього» — так потрібно над блоком разових занять, де
 * послуг кілька. Без аргументу показуємо всі: так над каталогом.
 *
 * Аргумент `class` дозволяє підсунути місцеві відступи, не плодячи
 * варіантів самої плашки.
 */

declare( strict_types = 1 );

if ( ! function_exists( 'fr_promos' ) ) {
	return;
}

$fr_target = $args['target'] ?? null;
$fr_pl     = fr_promos();

if ( null !== $fr_target ) {
	$fr_list = is_array( $fr_target ) ? $fr_target : [ $fr_target ];
	$fr_pl   = array_values( array_filter(
		$fr_pl,
		static function ( $p ) use ( $fr_list ) {
			foreach ( $fr_list as $t ) {
				if ( fr_promo_covers( $p, $t ) ) {
					return true;
				}
			}
			return false;
		}
	) );
}

if ( ! $fr_pl ) {
	return;
}
?>
<div class="promo-plate <?php echo esc_attr( (string) ( $args['class'] ?? '' ) ); ?>">
	<?php foreach ( $fr_pl as $fr_p ) :
		$fr_until = fr_promo_until( (string) ( $fr_p['until'] ?? '' ) );
		?>
		<p>
			<?php echo fr_icon( (string) ( $fr_p['icon'] ?: 'i-piggy' ), 18 ); ?>
			<span>
				<b><?php echo esc_html( trim( $fr_p['value'] . ' ' . $fr_p['title'] ) ); ?></b>
				<?php /* Тире перед умовою і дужки навколо строку — щоб
				         рядок читався незалежно від того, якою крапкою
				         закінчив речення редактор і якою мовою пише. */ ?>
				<?php if ( $fr_t = trim( (string) ( $fr_p['text'] ?? '' ) ) ) : ?>
					&mdash; <?php echo esc_html( $fr_t ); ?>
				<?php endif; ?>
				<?php
				/* Умови — однією дужкою, а не кількома поспіль.
				   Коли позиція відома, перелік не потрібен: людина вже
				   дивиться на те, на що знижка діє. Над каталогом —
				   навпаки, без переліку акція виглядала б загальною. */
				$fr_notes = array_filter( [
					null === $fr_target || is_array( $fr_target ) ? fr_promo_scope_text( $fr_p ) : '',
					$fr_until,
				] );
				if ( $fr_notes ) :
					?>
					<em>(<?php echo esc_html( implode( ' · ', $fr_notes ) ); ?>)</em>
				<?php endif; ?>
			</span>
		</p>
	<?php endforeach; ?>
</div>
