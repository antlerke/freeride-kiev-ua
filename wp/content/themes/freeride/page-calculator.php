<?php
/**
 * Template Name: Калькулятор курсу
 *
 * Розмітка без жодного числа: склад курсів, ставки й назви приходять
 * із адмінки через /wp-json/freeride/v1/pricing тією самою схемою,
 * якою раніше віддавався статичний pricing.json. Через це перехід
 * на адмінку не зачепив жодного рядка в calc.js.
 */

declare( strict_types = 1 );
get_header();
?>
<section class="hero hero-page">
	<div class="hero-media<?php echo has_post_thumbnail() ? '' : ' ph'; ?>">
		<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'fr-hero', [ 'alt' => '' ] ) : esc_html__( '[ФОТО: мотоцикл на майданчику між конусами]', 'freeride' ); ?>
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

<section class="wrap" style="padding: 0 24px 48px">
  <div class="calc" id="calc">

    <p class="calc-err" id="calc-error" hidden></p>

    <!-- ЛІВОРУЧ: ВИБІР -->
    <div class="calc-col">
      <div class="step">
        <div class="step-head"><span class="num">1</span><h2><?php esc_html_e( 'Оберіть курс', 'freeride' ); ?></h2><s><?php esc_html_e( 'або лише окремі заняття', 'freeride' ); ?></s></div>
        <fieldset style="border:0; margin:0; padding:0">
          <legend class="sr"><?php esc_html_e( 'Курс або окремі заняття', 'freeride' ); ?></legend>
          <div class="courses" id="courses"></div>
        </fieldset>
      </div>

      <div class="step">
        <div class="step-head"><span class="num">2</span><h2 id="step2-head"><?php esc_html_e( 'Додайте додаткові заняття', 'freeride' ); ?></h2><s id="step2-note"><?php esc_html_e( 'за потреби', 'freeride' ); ?></s></div>
        <div id="extras"></div>
      </div>

      <div class="step" id="step-docs">
        <div class="step-head"><span class="num">3</span><h2><?php esc_html_e( 'Додаткові документи', 'freeride' ); ?></h2></div>
        <div id="docs"></div>
      </div>

      <p class="hint" id="mix-hint"></p>
    </div>

    <!-- ПРАВОРУЧ: ПІДСУМОК -->
    <div class="calc-col" aria-live="polite">
      <div class="sum-head">
        <h2><?php esc_html_e( 'Ваша програма', 'freeride' ); ?></h2>
        <span class="badge" id="sum-badge"></span>
      </div>
      <div id="mix"></div>

      <h3 class="sum-sub"><?php esc_html_e( 'Вартість програми', 'freeride' ); ?></h3>
      <p class="cost-cap" id="cost-base-cap"><?php esc_html_e( 'Базовий пакет', 'freeride' ); ?></p>
      <div id="cost-base"></div>
      <div id="cost-add-wrap" hidden>
        <p class="cost-cap is-add" id="cost-add-cap"><?php esc_html_e( 'Додано вручну', 'freeride' ); ?></p>
        <div id="cost-add"></div>
      </div>
      <div class="total">
        <?php /* Чек, а не одна цифра: коли діє знижка, видно і повну
                 суму, і скільки з неї зняли. Ціни в рядках вище
                 лишаються повними — такими ж, як на сторінках курсів,
                 щоб людина не шукала, чому числа різні. */ ?>
        <div class="total-sub" id="total-sub" hidden>
          <span><?php esc_html_e( 'Разом', 'freeride' ); ?></span><b id="total-sub-val"></b>
        </div>
        <?php /* Рядків знижки може бути кілька: акція може діяти лише
                 на частину курсів, і тоді кожна віднімається своїм
                 рядком — як у звичайному чеку. */ ?>
        <div class="total-cuts" id="total-cuts"></div>
        <span id="total-cap"><?php esc_html_e( 'Разом', 'freeride' ); ?></span>
        <b id="total"></b>
        <small id="total-split" hidden></small>
      </div>
      <p class="promo-more" id="promo-more" hidden></p>
      <p class="upsell" id="upsell" hidden></p>

      <div class="vs" id="vs" hidden>
        <h3 class="sum-sub" style="margin-bottom:6px"><?php esc_html_e( 'Порівняння пакетів', 'freeride' ); ?></h3>
        <p class="vs-rule"><?php esc_html_e( 'Скільки коштувало б зібрати склад повного курсу з меншого пакета плюс окремі заняття. Розрахунок не залежить від того, що ви додали вручну вище.', 'freeride' ); ?></p>
        <div class="vs-grid">
          <div class="vs-card">
            <b id="vs-a-name"></b>
            <span id="vs-a-note"></span>
            <strong id="vs-a-sum"></strong>
          </div>
          <span class="vs-mid" aria-hidden="true">VS</span>
          <div class="vs-card win">
            <b id="vs-b-name"></b>
            <span><?php esc_html_e( 'повна програма', 'freeride' ); ?></span>
            <strong id="vs-b-sum"></strong>
          </div>
        </div>
        <p class="save" id="save" hidden>
          <svg width="26" height="26" viewBox="0 0 28 28" aria-hidden="true"><use href="#i-piggy"/></svg>
          <?php esc_html_e( 'Економія:', 'freeride' ); ?> <span id="save-sum"></span>
        </p>
        <p class="save" id="vs-equal" hidden style="color: var(--ink-2); font-size:15px">
          <?php esc_html_e( 'Різниці у вартості немає', 'freeride' ); ?>
        </p>
      </div>

      <?php // Кнопка веде на сторінку запису з уже обраною програмою:
            // людина щойно зібрала свій курс, і повторювати вибір
            // у формі було б знущанням. ?>
      <a class="btn btn-go btn-xl calc-cta" id="calc-cta"
         data-book="<?php echo esc_url( fr_booking_url() ); ?>"
         href="<?php echo esc_url( fr_booking_url() ); ?>">
        <svg width="21" height="21" viewBox="0 0 24 24"><use href="#i-cal"/></svg>
        <span><b id="cta-label"><?php esc_html_e( 'Записатися на курс', 'freeride' ); ?></b></span>
        <svg width="20" height="20" viewBox="0 0 20 20"><use href="#i-arrow"/></svg></a>
    </div>
  </div>

  <p class="calc-err" style="margin-top:20px" id="nojs">
    <?php
    printf(
      /* translators: 1 і 2 — відкривальний і закривальний теги посилання на сторінку курсів. */
      esc_html__( 'Для розрахунку потрібен JavaScript. Повний прайс курсів і окремих занять — на %1$sсторінці курсів%2$s.', 'freeride' ),
      '<a href="' . esc_url( (string) get_post_type_archive_link( FR_COURSE ) ) . '">',
      '</a>'
    );
    ?>
  </p>
</section>

<section class="wrap" style="padding: 0 24px 48px">
  <div class="bene" data-rev-group="up">
    <div><svg width="28" height="28" viewBox="0 0 28 28"><use href="#i-target"/></svg><b><?php
      /* translators: %s — тег <br>, що переносить напис на другий рядок. */
      printf( esc_html__( 'Прозорий%sрозрахунок', 'freeride' ), '<br>' );
      ?></b></div>
    <div><svg width="28" height="28" viewBox="0 0 28 28"><use href="#i-layers"/></svg><b><?php
      /* translators: %s — тег <br>, що переносить напис на другий рядок. */
      printf( esc_html__( 'Реальні пакети%sта економія', 'freeride' ), '<br>' );
      ?></b></div>
    <div><svg width="28" height="28" viewBox="0 0 28 28"><use href="#i-bolt"/></svg><b><?php
      /* translators: %s — тег <br>, що переносить напис на другий рядок. */
      printf( esc_html__( 'Можливість%sдодати практику', 'freeride' ), '<br>' );
      ?></b></div>
    <div><svg width="28" height="28" viewBox="0 0 24 24"><use href="#i-cal"/></svg><b><?php
      /* translators: %s — тег <br>, що переносить напис на другий рядок. */
      printf( esc_html__( 'Оплата%sчастинами', 'freeride' ), '<br>' );
      ?></b></div>
    <div><svg width="28" height="28" viewBox="0 0 28 28"><use href="#i-headset"/></svg><b><?php
      /* translators: %s — тег <br>, що переносить напис на другий рядок. */
      printf( esc_html__( 'Допомога у виборі%sвід інструктора', 'freeride' ), '<br>' );
      ?></b></div>
  </div>
</section>
<section class="final" id="final">
	<?php fr_final_media(); ?>
	<div class="final-veil"></div>
	<div class="wrap final-in">
		<h2><?php esc_html_e( 'Не впевнені, який варіант ваш?', 'freeride' ); ?></h2>
		<p><?php esc_html_e( 'Запишіться на пробний урок — інструктор оцінить навички та підкаже програму.', 'freeride' ); ?></p>
		<?php
		$trial = get_posts( [ 'post_type' => FR_COURSE, 'name' => 'probnyj', 'numberposts' => 1 ] );
		if ( $trial ) :
			$price = fr_price_due( (int) get_field( 'price', $trial[0]->ID ), (int) $trial[0]->ID );
			?>
			<a class="btn btn-go btn-xl" href="<?php echo esc_url( get_permalink( $trial[0] ) ); ?>">
				<?php echo fr_icon( 'i-cal', 21 ); ?>
				<span><b><?php esc_html_e( 'Пробний урок', 'freeride' ); ?></b><s><?php echo esc_html( number_format_i18n( $price ) ); ?> <?php esc_html_e( 'грн/год', 'freeride' ); ?></s></span>
				<?php echo fr_icon( 'i-arrow', 20 ); ?></a>
		<?php endif; ?>
	</div>
</section>

<?php get_footer();
