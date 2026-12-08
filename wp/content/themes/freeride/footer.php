<?php declare( strict_types = 1 ); $c = fr_contacts(); $labels = fr_channel_labels(); ?>
</main>

<?php fr_contact_widget(); ?>

<footer class="slab sfoot">
  <div class="wrap sfoot-in">
    <div class="sfoot-brand">
      <?php fr_logo(); ?>
      <?php if ( $about = fr_t( (string) get_field( 'footer_about', 'option' ) ) ) : ?>
        <p><?php echo esc_html( $about ); ?></p>
      <?php endif; ?>
      <?php if ( $motto = get_bloginfo( 'description' ) ) : ?>
        <p class="sfoot-motto"><?php echo esc_html( $motto ); ?></p>
      <?php endif; ?>
    </div>

    <?php if ( has_nav_menu( 'footer' ) ) : ?>
      <nav class="sfoot-col" aria-label="<?php esc_attr_e( 'Навчання', 'freeride' ); ?>">
        <h3><?php esc_html_e( 'Навчання', 'freeride' ); ?></h3>
        <?php wp_nav_menu( [
          'theme_location' => 'footer',
          'container'      => false,
          'items_wrap'     => '%3$s',
          'depth'          => 1,
          'fallback_cb'    => false,
          'walker'         => new FR_Plain_Walker(),
        ] ); ?>
      </nav>
    <?php endif; ?>

    <div class="sfoot-col">
      <h3><?php esc_html_e( 'Контакти', 'freeride' ); ?></h3>
      <?php if ( $c['phone'] ) : ?>
        <a class="sfoot-tel" href="tel:<?php echo esc_attr( $c['phone_raw'] ?: $c['phone'] ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>
      <?php endif; ?>
      <?php if ( $c['email'] ) : ?>
        <a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a>
      <?php endif; ?>
      <?php
      // Адреса — посилання на готовий маршрут у Картах. Людина, яка
      // дочитала до підвалу, зазвичай уже вирішила приїхати: копіювати
      // рядок і вставляти його в навігатор їй більше не треба.
      $route = $c['address'] ? fr_route_url() : '';
      if ( $route ) : ?>
        <a class="sfoot-adr" href="<?php echo esc_url( $route ); ?>" target="_blank" rel="noopener">
          <?php echo esc_html( $c['address'] ); ?><?php echo fr_icon( 'i-ext', 14 ); ?>
        </a>
      <?php elseif ( $c['address'] ) : ?>
        <span><?php echo esc_html( $c['address'] ); ?></span>
      <?php endif; ?>
      <?php if ( $c['hours'] ) : ?><span><?php echo esc_html( $c['hours'] ); ?></span><?php endif; ?>
    </div>

    <?php if ( $c['socials'] ) : ?>
      <div class="sfoot-col">
        <h3><?php esc_html_e( 'Ми в мережах', 'freeride' ); ?></h3>
        <div class="sfoot-soc">
          <?php foreach ( $c['socials'] as $s ) :
            $kind = (string) ( $s['kind'] ?? '' );
            if ( empty( $s['url'] ) || ! isset( $labels[ $kind ] ) ) { continue; }
            [ $icon, $label ] = $labels[ $kind ]; ?>
            <a href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo fr_icon( $icon, 21 ); ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="wrap sfoot-bottom">
    <span>© <?php echo esc_html( (string) wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
    <?php
    // Сторінка політики в кожної мови своя: з англійської не можна
    // відправляти читача на українську.
    $privacy = (int) get_option( 'wp_page_for_privacy_policy' );
    if ( $privacy ) {
      $privacy = fr_translated_id( $privacy );
    }
    if ( $privacy ) :
      ?><a href="<?php echo esc_url( (string) get_permalink( $privacy ) ); ?>"><?php esc_html_e( 'Політика конфіденційності', 'freeride' ); ?></a><?php
    endif;
    ?>
    <button type="button" class="cc-reopen" data-cc-open><?php esc_html_e( 'Налаштування кукі', 'freeride' ); ?></button>

    <?php
    /*
     * Підпис агенції. Напис однаковий обома мовами: це підпис, а не
     * текст сторінки, — як клеймо на рамі мотоцикла.
     *
     * Сердечко намальоване тут, а не взяте зі спрайта: спрайт
     * збирається з макетів у docs/ (див. tools/build-sprite.py), а цей
     * значок до системи знаків сайту не належить і в макетах його
     * немає. Дописувати його туди заради одного рядка в підвалі —
     * більше мороки, ніж користі.
     */
    ?>
    <span class="sfoot-made">made with <svg width="12" height="12" viewBox="0 0 16 16" aria-label="love" role="img"><path d="M8 14.2 2.5 8.9a3.5 3.5 0 0 1 5-4.9l.5.5.5-.5a3.5 3.5 0 0 1 5 4.9L8 14.2Z" fill="currentColor"/></svg> by <a href="https://siteshine.net" target="_blank" rel="noopener">SiteShine.net</a></span>
  </div>
</footer>

<?php get_template_part( 'parts/consent' ); ?>
<?php wp_footer(); ?>
</body>
</html>
