<?php
/**
 * Форма заявки. Одна на всі сторінки, де щось замовляють.
 *
 * @var array $args ['title'=>..., 'intro'=>..., 'button'=>..., 'topic'=>фіксована тема, 'topics'=>масив тем]
 */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

$title  = (string) ( $args['title']  ?? __( 'Звʼяжіться з нами', 'freeride' ) );
$intro  = (string) ( $args['intro']  ?? '' );
$button = (string) ( $args['button'] ?? __( 'Надіслати запит', 'freeride' ) );
$fixed  = (string) ( $args['topic']  ?? '' );
$topics = (array)  ( $args['topics'] ?? [] );
$ok     = (string) ( $args['success'] ?? __( 'Дякуємо! Передзвонимо найближчим часом.', 'freeride' ) );
$msg    = isset( $_GET['fr'] ) ? sanitize_key( (string) $_GET['fr'] ) : '';
?>
<div class="fcard" id="form">
	<h2 class="eyebrow-h"><span class="slash sm"><i></i><i></i></span><?php echo esc_html( $title ); ?></h2>
	<?php if ( $intro ) : ?>
		<p class="fcard-intro"><?php echo esc_html( $intro ); ?></p>
	<?php endif; ?>

	<?php if ( 'ok' === $msg ) : ?>
		<p class="fnote is-ok" role="status"><?php echo esc_html( $ok ); ?></p>
	<?php elseif ( 'phone' === $msg ) : ?>
		<p class="fnote is-err" role="alert"><?php esc_html_e( 'Перевірте номер телефону — без нього ми не зможемо передзвонити.', 'freeride' ); ?></p>
	<?php elseif ( 'error' === $msg ) : ?>
		<p class="fnote is-err" role="alert"><?php esc_html_e( 'Не вдалося надіслати. Спробуйте ще раз або подзвоніть нам.', 'freeride' ); ?></p>
	<?php endif; ?>

	<form class="fform" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="fr_lead">
		<?php wp_nonce_field( 'fr_lead', 'fr_nonce' ); ?>
		<?php // Приманка для роботів: людина цього поля не бачить ?>
		<div class="sr" aria-hidden="true">
			<label><?php esc_html_e( 'Не заповнюйте це поле', 'freeride' ); ?><input type="text" name="fr_website" tabindex="-1" autocomplete="off"></label>
		</div>
		<?php if ( $fixed ) : ?>
			<input type="hidden" name="fr_topic" value="<?php echo esc_attr( $fixed ); ?>">
		<?php endif; ?>

		<label class="fld">
			<span class="fld-ic"><?php echo fr_icon( 'i-people', 19 ); ?></span>
			<input type="text" name="fr_name" placeholder="<?php esc_attr_e( 'Ваше імʼя', 'freeride' ); ?>" autocomplete="name">
		</label>

		<label class="fld">
			<span class="fld-ic"><?php echo fr_icon( 'i-phone', 19 ); ?></span>
			<?php // Підказка з кодом країни: номер приймаємо будь-який, не лише український. ?>
			<input type="tel" name="fr_phone" placeholder="+380 67 123 45 67" required autocomplete="tel" inputmode="tel">
		</label>

		<?php if ( ! $fixed && $topics ) : ?>
			<label class="fld">
				<span class="fld-ic"><?php echo fr_icon( 'i-moto', 19 ); ?></span>
				<select name="fr_topic">
					<option value=""><?php esc_html_e( 'Тема запиту', 'freeride' ); ?></option>
					<?php foreach ( $topics as $t ) : ?>
						<?php $t = is_array( $t ) ? ( $t['topic'] ?? '' ) : $t; ?>
						<?php if ( ! $t ) { continue; } ?>
						<option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( $t ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="fld-caret" aria-hidden="true">▾</span>
			</label>
		<?php endif; ?>

		<label class="fld fld-area">
			<span class="fld-ic"><?php echo fr_icon( 'i-quote', 19 ); ?></span>
			<textarea name="fr_message" rows="3" placeholder="<?php esc_attr_e( 'Ваше повідомлення (за бажанням)', 'freeride' ); ?>"></textarea>
		</label>

		<button class="btn btn-go btn-xl fform-go" type="submit">
			<?php echo fr_icon( 'i-arrow', 19 ); ?>
			<span><b><?php echo esc_html( $button ); ?></b></span>
		</button>
	</form>
</div>
