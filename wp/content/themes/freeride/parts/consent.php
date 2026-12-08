<?php
/**
 * Смужка згоди на сторонні сервіси.
 *
 * Малюється завжди й завжди однакова — показує або ховає її скрипт,
 * прочитавши кукі. Так HTML сторінки не залежить від відвідувача, і
 * його можна кешувати цілком; варіант «друкувати смужку лише тим, хто
 * ще не вирішив» ламався б на першому ж кеші.
 *
 * Обидві кнопки — справжні кнопки однакового розміру поруч. Відмова
 * має даватися так само легко, як згода: смужка, де «дозволити» —
 * велика зелена, а «відмовитися» — сіре посилання внизу, згоди не
 * збирає, вона її випрошує.
 *
 * Хрестика немає навмисно: закрити смужку, нічого не вирішивши,
 * означає побачити її на наступній сторінці знову.
 */

declare( strict_types = 1 );

$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
if ( $privacy && function_exists( 'fr_translated_id' ) ) {
	$privacy = fr_translated_id( $privacy );
}
?>
<div class="cc" id="cc" role="region" aria-label="<?php esc_attr_e( 'Згода на сторонні сервіси', 'freeride' ); ?>" hidden>
	<div class="cc-in">
		<p class="cc-t"><?php echo fr_icon( 'i-shield', 20 ); ?><?php esc_html_e( 'Кукі й аналітика', 'freeride' ); ?></p>
		<p class="cc-s">
			<?php esc_html_e( 'Сайт працює й без них. Якщо дозволите — підключимо лічильники, які показують, якими сторінками користуються і де люди спотикаються. Це єдине, на що вони потрібні.', 'freeride' ); ?>
			<?php if ( $privacy ) : ?>
				<a href="<?php echo esc_url( (string) get_permalink( $privacy ) ); ?>"><?php esc_html_e( 'Докладніше в політиці конфіденційності', 'freeride' ); ?></a>.
			<?php endif; ?>
		</p>
		<div class="cc-row">
			<button type="button" class="btn btn-ghost" data-cc="no"><?php esc_html_e( 'Лише необхідні', 'freeride' ); ?></button>
			<button type="button" class="btn btn-go" data-cc="yes"><?php esc_html_e( 'Дозволити', 'freeride' ); ?></button>
		</div>
	</div>
</div>
