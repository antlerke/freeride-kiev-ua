<?php
/**
 * Запис на заняття. Три кроки на одному екрані: день → година → хто ви.
 *
 * Розмітка навмисно порожня: дні й години малює скрипт із наших
 * ендпоінтів. Без JavaScript людина бачить телефон і форму заявки —
 * це гірше, але працює, і таких одиниці.
 *
 * @var array $args ['title'=>…, 'intro'=>…]
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$title = (string) ( $args['title'] ?? __( 'Записатися на заняття', 'freeride' ) );
$intro = (string) ( $args['intro'] ?? __( 'Виберіть день і час — інструктор чекатиме.', 'freeride' ) );

// Курс, який записують. На сторінці курсу він заданий і не міняється;
// на спільній сторінці запису — порожній, і тоді форма сама малює
// вибір програми з того, що віддав ендпоінт.
$course = (string) ( $args['course'] ?? '' );
if ( '' === $course && isset( $_GET['course'] ) ) {
	$course = sanitize_title( wp_unslash( (string) $_GET['course'] ) );
}
$fixed = ! empty( $args['course'] );
$c     = function_exists( 'fr_contacts' ) ? fr_contacts() : [ 'phone' => '', 'phone_raw' => '' ];
?>
<div class="bk" id="booking"
	data-slots="<?php echo esc_url( rest_url( 'freeride/v1/booking/slots' ) ); ?>"
	data-book="<?php echo esc_url( rest_url( 'freeride/v1/booking' ) ); ?>"
	data-nonce="<?php echo esc_attr( wp_create_nonce( 'fr_booking' ) ); ?>"
	data-lang="<?php echo esc_attr( function_exists( 'fr_lang' ) ? fr_lang() : '' ); ?>"
	data-course="<?php echo esc_attr( $course ); ?>"
	data-fixed="<?php echo $fixed ? '1' : ''; ?>"
	data-opened="<?php echo esc_attr( (string) time() ); ?>">

	<h2 class="eyebrow-h"><span class="slash sm"><i></i><i></i></span><?php echo esc_html( $title ); ?></h2>
	<p class="bk-intro"><?php echo esc_html( $intro ); ?></p>

	<?php // Поки не прийшли години — рядок очікування. Її побачать на мить. ?>
	<p class="bk-wait" role="status"><?php esc_html_e( 'Дивимося вільні години…', 'freeride' ); ?></p>

	<?php
	// Запасний вихід: і для людини без JavaScript, і для хвилини, коли CRM
	// не відповідає. Телефон — єдине, що працює завжди.
	?>
	<noscript>
		<p class="fnote is-err"><?php esc_html_e( 'Щоб вибрати час онлайн, потрібен JavaScript.', 'freeride' ); ?>
			<?php if ( $c['phone'] ) : ?>
				<?php esc_html_e( 'Або просто подзвоніть:', 'freeride' ); ?> <a href="tel:<?php echo esc_attr( $c['phone_raw'] ?: $c['phone'] ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>.
			<?php endif; ?>
		</p>
	</noscript>

	<div class="bk-body" hidden>
		<?php // Вибір програми малює скрипт із того, що віддав ендпоінт:
		      // список курсів і їхні послуги живуть у CRM, не в розмітці. ?>
		<div class="bk-step bk-step-course" hidden>
			<b class="bk-lbl"><?php echo fr_icon( 'i-cap', 18 ); ?> <?php esc_html_e( 'Яка програма', 'freeride' ); ?></b>
			<div class="bk-courses" role="tablist" aria-label="<?php esc_attr_e( 'Програми', 'freeride' ); ?>"></div>
		</div>

		<?php
		// Окремі години. Багато хто приходить не на курс, а потренуватися
		// чи відновити навички після зими (замовник, 2026-12-08). Ставки
		// тут ті самі, що в калькуляторі: і те, й те читає «Курси →
		// Ціни → Додаткові заняття».
		?>
		<div class="bk-step bk-step-extra" hidden>
			<b class="bk-lbl"><?php echo fr_icon( 'i-clock', 18 ); ?> <?php esc_html_e( 'Додаткові заняття', 'freeride' ); ?></b>
			<p class="bk-extra-note"><?php esc_html_e( 'Одна година з інструктором — потренуватися або відновити навички.', 'freeride' ); ?></p>
			<div class="bk-extras bk-courses" role="tablist" aria-label="<?php esc_attr_e( 'Окремі заняття', 'freeride' ); ?>"></div>
		</div>

		<div class="bk-step">
			<b class="bk-lbl"><?php echo fr_icon( 'i-cal', 18 ); ?> <?php esc_html_e( 'Коли вам зручно', 'freeride' ); ?></b>
			<div class="bk-days" role="tablist" aria-label="<?php esc_attr_e( 'Дні', 'freeride' ); ?>"></div>
		</div>

		<div class="bk-step bk-step-time" hidden>
			<b class="bk-lbl"><?php echo fr_icon( 'i-clock', 18 ); ?> <?php esc_html_e( 'Вільні години', 'freeride' ); ?></b>
			<div class="bk-times" role="tablist" aria-label="<?php esc_attr_e( 'Години', 'freeride' ); ?>"></div>
		</div>

		<?php // З'являється лише тоді, коли на обрану годину вільний не один ?>
		<div class="bk-step bk-step-who" hidden>
			<b class="bk-lbl"><?php echo fr_icon( 'i-people', 18 ); ?> <?php esc_html_e( 'Хто проведе заняття', 'freeride' ); ?></b>
			<div class="bk-whos" role="tablist" aria-label="<?php esc_attr_e( 'Інструктори', 'freeride' ); ?>"></div>
		</div>

		<form class="bk-form fform" hidden novalidate>
			<p class="bk-chosen" role="status"></p>

			<?php // Приманка: людина цього поля не бачить, робот заповнює ?>
			<div class="sr" aria-hidden="true">
				<label><?php esc_html_e( 'Не заповнюйте це поле', 'freeride' ); ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label>
			</div>

			<label class="fld">
				<span class="fld-ic"><?php echo fr_icon( 'i-people', 19 ); ?></span>
				<input type="text" name="name" placeholder="<?php esc_attr_e( 'Ваше імʼя', 'freeride' ); ?>" autocomplete="name" maxlength="60" required>
			</label>

			<label class="fld">
				<span class="fld-ic"><?php echo fr_icon( 'i-phone', 19 ); ?></span>
				<?php // Підказка з кодом країни: номер приймаємо будь-який, не лише український. ?>
				<input type="tel" name="phone" placeholder="+380 67 123 45 67" autocomplete="tel" inputmode="tel" required>
			</label>

			<label class="fld fld-area">
				<span class="fld-ic"><?php echo fr_icon( 'i-quote', 19 ); ?></span>
				<textarea name="note" rows="2" maxlength="500" placeholder="<?php esc_attr_e( 'Є досвід? Напишіть кілька слів (за бажанням)', 'freeride' ); ?>"></textarea>
			</label>

			<p class="bk-err fnote is-err" role="alert" hidden></p>

			<button class="btn btn-go btn-xl fform-go" type="submit">
				<?php echo fr_icon( 'i-arrow', 19 ); ?>
				<span><b><?php esc_html_e( 'Записатися', 'freeride' ); ?></b></span>
			</button>

			<p class="bk-small"><?php esc_html_e( 'Передоплати немає — платите на місці. Якщо плани зміняться, попередьте', 'freeride' ); ?>
				<?php if ( $c['phone'] ) : ?><?php esc_html_e( 'за телефоном', 'freeride' ); ?>
					<a href="tel:<?php echo esc_attr( $c['phone_raw'] ?: $c['phone'] ); ?>"><?php echo esc_html( $c['phone'] ); ?></a><?php endif; ?>.</p>
		</form>

		<div class="bk-done" hidden>
			<p class="bk-done-ic"><?php echo fr_icon( 'i-check', 28 ); ?></p>
			<h3 class="bk-done-h"><?php esc_html_e( 'Записали!', 'freeride' ); ?></h3>
			<p class="bk-done-t"></p>
			<?php // Телефонує адміністратор, не інструктор: у цій школі
			      // інструктори клієнтам не дзвонять (замовник, 2026-12-04). ?>
			<p class="bk-small"><?php esc_html_e( 'Адміністратор зателефонує, щоб підтвердити. До зустрічі.', 'freeride' ); ?></p>

			<?php
			// Нагадування надсилає бот Appointer, і Telegram не дозволяє
			// боту написати першим. Поки людина не натисне «Старт» і не
			// поділиться номером, жодне повідомлення до неї не дійде —
			// тому про номер тут сказано прямо, а не дрібним шрифтом.
			$bot = function_exists( 'fr_reminder_bot' ) ? fr_reminder_bot() : '';
			if ( '' !== $bot ) :
				?>
				<div class="bk-bot">
					<p class="bk-bot-h"><?php esc_html_e( 'Нагадати вам про заняття?', 'freeride' ); ?></p>
					<p class="bk-bot-t"><?php
						printf(
							/* translators: %1$s і %2$s — відкривальний і закривальний теги <b>. */
							wp_kses( __( 'Відкрийте бота школи, натисніть %1$sСтарт%2$s і %1$sподіліться номером телефону%2$s — інакше Telegram не дасть йому вам написати. Нагадаємо за добу й за дві години до заняття.', 'freeride' ), [ 'b' => [] ] ),
							'<b>',
							'</b>'
						);
						?></p>
					<a class="btn btn-go bk-bot-b"
						href="https://t.me/<?php echo esc_attr( rawurlencode( $bot ) ); ?>"
						target="_blank" rel="noopener">
						<?php echo fr_icon( 'i-tg', 18 ); ?>
						<?php esc_html_e( 'Підписатися в Telegram', 'freeride' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<p class="bk-dead fnote is-err" hidden>
		<?php esc_html_e( 'Онлайн-запис зараз недоступний.', 'freeride' ); ?>
		<?php if ( $c['phone'] ) : ?>
			<?php esc_html_e( 'Зателефонуйте, будь ласка:', 'freeride' ); ?> <a href="tel:<?php echo esc_attr( $c['phone_raw'] ?: $c['phone'] ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>.
		<?php endif; ?>
	</p>
</div>
