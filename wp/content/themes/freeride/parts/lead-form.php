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
		<?php
		/*
		 * Приманки. Людина їх не бачить і не заповнює, робот заповнює.
		 *
		 * Підписи навмисно звичайні. Попередній варіант мав підпис
		 * «Не заповнюйте це поле» — для робота це пряма вказівка його
		 * пропустити, а оскільки блок ще й позначений `aria-hidden`,
		 * ознак було аж три. Саме таку приманку спам і обійшов
		 * 11.12.2026.
		 *
		 * Полів два: робот, який заповнює підряд усе, що схоже на
		 * форму зворотного звʼязку, спіткнеться об друге, навіть якщо
		 * перше впізнає за назвою.
		 *
		 * Назви навмисно такі, яких не знає автозаповнення браузера.
		 * Поле з назвою на кшталт `email` Chrome чи Safari цілком може
		 * заповнити самі, не питаючи, — і тоді ми відсікали б живих
		 * людей замість ботів. `autocomplete="off"` від цього не рятує:
		 * браузери його регулярно ігнорують.
		 *
		 * `aria-hidden` лишаємо: без нього зчитувач екрана продиктував
		 * би ці поля незрячому, той міг би їх заповнити — і втратив би
		 * заявку. Так, робота це теж підказка; саме тому приманка тут
		 * не головний захист, а лише найдешевший шар.
		 */
		?>
		<div class="sr" aria-hidden="true">
			<label><?php esc_html_e( 'Тема листа', 'freeride' ); ?><input type="text" name="fr_subject" tabindex="-1" autocomplete="off"></label>
			<label><?php esc_html_e( 'Сайт', 'freeride' ); ?><input type="text" name="fr_website" tabindex="-1" autocomplete="off"></label>
		</div>
		<?php
		/*
		 * Мітка часу: коли саме сторінку з формою показали людині.
		 * Підписана, бо інакше її можна просто переписати.
		 *
		 * Навіщо: людина читає сторінку, набирає імʼя й телефон — це
		 * ніколи не вкладається в три секунди. Робот відправляє форму
		 * одразу, як її розібрав. Nonce цього не ловить: він живе
		 * добу, і бот спокійно бере його зі сторінки разом з усім
		 * іншим — рівно так і сталося.
		 */
		$fr_t = time();
		// Підпис уміє плагін. Без нього форма однаково не працює —
		// приймання теж у плагіні, — але падати сторінкою не варто.
		if ( function_exists( 'fr_lead_stamp' ) ) :
		?>
		<input type="hidden" name="fr_t" value="<?php echo esc_attr( (string) $fr_t ); ?>">
		<input type="hidden" name="fr_ts" value="<?php echo esc_attr( fr_lead_stamp( $fr_t ) ); ?>">
		<?php endif; ?>
		<?php // Звідки людина прийшла на сайт. Заповнює analytics.js; без
		     // JavaScript лишається порожнім, і це нормально. ?>
		<input type="hidden" name="fr_ref" value="">
		<?php // далі звичайні поля ?>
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
