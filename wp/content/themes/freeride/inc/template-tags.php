<?php
/**
 * Допоміжні функції шаблонів.
 *
 * Усе, що повторюється на кількох сторінках: іконка, контакти, віджет
 * звʼязку, підвал. Жодного тексту тут не зашито — усе з адмінки,
 * з запасним значенням на випадок порожнього поля.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Чи працює сторінка українською. Polylang виставляє локаль сам;
 * без нього сайт одномовний і завжди український.
 */
function fr_is_uk(): bool {
	return str_starts_with( get_locale(), 'uk' );
}

/**
 * Форми множини, які вміє перекладати gettext.
 *
 * Потрібна лише заради make-pot: у fr_plural() слова приходять
 * змінними, а зі змінної msgid не витягнеш, тож у шаблоні перекладу
 * цих рядків просто не було б. Тут вони записані явно.
 */
function fr_plural_forms(): array {
	return [
		'година' => _n_noop( 'година', 'годин', 'freeride' ),
		'відгук' => _n_noop( 'відгук', 'відгуків', 'freeride' ),
	];
}

/**
 * Множина. Українська рахується тут, англійська — через gettext.
 *
 * Стандартне правило WordPress для неперекладених рядків — «n не 1»,
 * тобто дві форми. Українській потрібні три, і без них виходило
 * «2 годин» замість «2 години». Оскільки оригінал у коді український
 * (msgid'и українські), порахувати довелося самим.
 *
 * Для решти мов віддаємо рядок у _n(): у freeride-en_US.mo двох форм
 * досить, і правило множини бере на себе gettext.
 */
function fr_plural( int $n, string $one, string $few, string $many ): string {
	if ( ! fr_is_uk() ) {
		$forms = fr_plural_forms();
		return isset( $forms[ $one ] )
			? translate_nooped_plural( $forms[ $one ], $n, 'freeride' )
			: _n( $one, $many, $n, 'freeride' );
	}
	$mod10  = $n % 10;
	$mod100 = $n % 100;
	if ( 1 === $mod10 && 11 !== $mod100 ) {
		return $one;
	}
	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 10 || $mod100 >= 20 ) ) {
		return $few;
	}
	return $many;
}

/**
 * Іконка зі спрайта.
 *
 * viewBox береться з карти, а не задається тут одним числом: іконки
 * намальовані в різних сітках, і в чужій сітці та сама картинка виходить
 * або крихітною, або обрізаною. Непрямокутні (логотип) зберігають
 * пропорції — висота рахується з самого viewBox.
 */
function fr_icon( string $id, int $size = 22, string $class = '' ): string {
	$boxes = fr_icon_boxes();
	$box   = $boxes[ $id ] ?? '0 0 28 28';

	$h = $size;
	$n = array_map( 'floatval', preg_split( '/[\s,]+/', $box ) );
	if ( 4 === count( $n ) && $n[2] > 0 && abs( $n[2] - $n[3] ) > 0.01 ) {
		$h = (int) round( $size * $n[3] / $n[2] );
	}

	return sprintf(
		'<svg width="%1$d" height="%2$d" viewBox="%3$s" aria-hidden="true" focusable="false"%4$s><use href="#%5$s"/></svg>',
		$size,
		$h,
		esc_attr( $box ),
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		esc_attr( $id )
	);
}

/**
 * Контакти з адмінки одним масивом.
 *
 * Майданчиків два — літній і зимовий, — і `address`/`hours`/`map_url`
 * завжди означають той, який працює зараз: підвал, розмітка для пошуку
 * й усі інші місця далі нічого про сезони не знають. Другий майданчик
 * лежить поруч у `other`, і показує його лише сторінка контактів.
 */
function fr_contacts(): array {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}

	// Адреси й графік — поля налаштувань, одні на весь сайт, тож
	// копій під кожну мову в них немає. Англійський варіант лежить у
	// «Переклади рядків» Polylang, звідки його й бере fr_t().
	$f = static function ( string $k ): string {
		$v = (string) ( get_field( $k, 'option' ) ?: '' );
		return function_exists( 'fr_t' ) ? fr_t( $v ) : $v;
	};

	$now  = 'winter' === $f( 'season' ) ? 'winter' : 'summer';
	$then = 'winter' === $now ? 'summer' : 'winter';

	// «50.4916, 30.6105» → [50.4916, 30.6105]. Порожнє або сміття — null:
	// карта тоді просто не малюється.
	$geo = static function ( string $raw ): ?array {
		if ( ! preg_match( '/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/', $raw, $m ) ) {
			return null;
		}
		return [ (float) $m[1], (float) $m[2] ];
	};

	$pick = static function ( string $season ) use ( $f, $geo ): array {
		return [
			'season'  => $season,
			'label'   => 'winter' === $season ? __( 'Узимку', 'freeride' ) : __( 'Улітку', 'freeride' ),
			'address' => $f( $season . '_address' ),
			'hours'   => $f( $season . '_hours' ),
			'map_url' => $f( $season . '_map' ),
			'geo'     => $geo( $f( $season . '_geo' ) ),
		];
	};

	$here  = $pick( $now );
	$there = $pick( $then );

	$c = [
		'phone'     => $f( 'phone' ),
		'phone_raw' => $f( 'phone_raw' ),
		'email'     => $f( 'email' ),
		// Сезонні поля можуть бути порожні — тоді працюють старі
		// одиничні, як і до появи двох майданчиків.
		'address'   => $here['address'] ?: $f( 'address' ),
		'hours'     => $here['hours'] ?: $f( 'hours' ),
		'map_url'   => $here['map_url'] ?: $f( 'map_url' ),
		'geo'       => $here['geo'] ?: $geo( $f( 'geo' ) ),
		'season'    => $here['season'],
		'label'     => $here['label'],
		// Другий майданчик — лише якщо його справді заповнили.
		'other'     => ( $there['address'] || $there['hours'] ) ? $there : null,
		'messengers'=> (array) ( get_field( 'messengers', 'option' ) ?: [] ),
		'socials'   => (array) ( get_field( 'socials', 'option' ) ?: [] ),
	];
	return $c;
}

/**
 * Тло фінального блока «запишіться».
 *
 * Спершу зображення самої сторінки, далі загальне з «Контакти сайту →
 * Зображення за замовчуванням». Сторінки «Команда», «Калькулятор» і
 * «Відгуки» власного поля не мають узагалі: там малювалася текстова
 * заглушка, замінити яку з адмінки було нічим.
 */
function fr_final_media( int $pid = 0 ): void {
	$id = $pid ? (int) get_field( 'final_image', $pid ) : 0;
	$id = $id ?: (int) get_field( 'final_image_default', 'option' );
	printf( '<div class="final-media%s">', $id ? '' : ' ph' );
	echo $id
		? wp_get_attachment_image( $id, 'fr-hero', false, [ 'alt' => '', 'loading' => 'lazy' ] )
		: esc_html__( '[ФОТО: мотоцикліст на серпантині, захід сонця]', 'freeride' );
	echo '</div>';
}

/**
 * Посилання «прокласти маршрут» у Google Картах.
 *
 * Ведемо на координати, а не на текст адреси: «вул. Братиславська, 52,
 * Київ — сервісний центр МВС, 5-й поверх» Google розбирає як завгодно
 * і може привести до під'їзду з іншого боку кварталу, а пара чисел —
 * рівно на ворота майданчика. Координат немає — лишається адреса:
 * приблизний маршрут усе ж кращий за жодного.
 *
 * `api=1` — це документована форма посилання, вона не потребує ключа
 * й однаково працює в браузері та в застосунку Карт на телефоні.
 *
 * @param array|null $place Майданчик із fr_contacts(); null — поточний.
 */
function fr_route_url( ?array $place = null ): string {
	$place = $place ?: fr_contacts();
	$geo   = $place['geo'] ?? null;
	$adr   = (string) ( $place['address'] ?? '' );

	if ( is_array( $geo ) && 2 === count( $geo ) ) {
		$dest = $geo[0] . ',' . $geo[1];
	} elseif ( $adr ) {
		$dest = $adr;
	} else {
		return '';
	}

	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $dest );
}

/** Підписи каналів — в одному місці, бо потрібні і у віджеті, і в контактах. */
function fr_channel_labels(): array {
	return [
		'phone' => [ 'i-phone', __( 'Подзвонити', 'freeride' ) ],
		'viber' => [ 'i-viber', 'Viber' ],
		'wa'    => [ 'i-wa',    'WhatsApp' ],
		'tg'    => [ 'i-tg',    'Telegram' ],
		'mail'  => [ 'i-mail',  __( 'Написати на пошту', 'freeride' ) ],
		'ig'    => [ 'i-ig',    'Instagram' ],
		'fb'    => [ 'i-fb',    'Facebook' ],
		'x'     => [ 'i-x',     'X' ],
		'yt'    => [ 'i-yt',    'YouTube' ],
		'tt'    => [ 'i-play',  'TikTok' ],
	];
}

/**
 * Віджет звʼязку — рейка праворуч, вужче 1380px згортається в кнопку.
 * Порожній список месенджерів ховає віджет цілком: краще нічого,
 * ніж кнопка, яка нікуди не веде.
 *
 * Клас `ch-<канал>` на кожному посиланні потрібен стилям: вони
 * фарбують піктограму у фірмовий колір месенджера. Підпис показує
 * лише наведення, а на телефоні наведення немає — і два однакові
 * сірі контури слухавки в кружечку (Viber і WhatsApp) розрізнити
 * нічим. Колір тут не прикраса, а єдина підказка.
 */
function fr_contact_widget(): void {
	$c = fr_contacts();
	if ( ! $c['messengers'] ) {
		return;
	}
	$labels = fr_channel_labels();
	?>
	<div class="callme" id="callme">
		<button class="callme-toggle" type="button" aria-expanded="false" aria-controls="callme-list">
			<?php echo fr_icon( 'i-phone', 22 ); ?>
			<span class="sr"><?php esc_html_e( 'Звʼязатися з нами', 'freeride' ); ?></span>
		</button>
		<div class="callme-list" id="callme-list">
			<?php foreach ( $c['messengers'] as $m ) :
				$kind = (string) ( $m['kind'] ?? '' );
				$url  = (string) ( $m['url'] ?? '' );
				if ( ! $url || ! isset( $labels[ $kind ] ) ) {
					continue;
				}
				[ $icon, $label ] = $labels[ $kind ];
				$external = str_starts_with( $url, 'http' );
				?>
				<a class="ch-<?php echo esc_attr( $kind ); ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $external ? ' target="_blank" rel="noopener"' : ''; ?>>
					<?php echo fr_icon( $icon, 21 ); ?><span><?php echo esc_html( $label ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/** Логотип. Девіз — опис сайту, редагується в «Налаштування → Загальні». */
function fr_logo( string $class = 'logo' ): void {
	printf(
		'<a class="%s" href="%s"><span><b>%s</b><s>%s</s></span></a>',
		esc_attr( $class ),
		esc_url( home_url( '/' ) ),
		esc_html( get_bloginfo( 'name' ) === 'FreeRide — мотошкола' ? 'FreeRide®' : get_bloginfo( 'name' ) ),
		esc_html__( 'мотошкола', 'freeride' )
	);
}

/** Хлібні крихти. Віддаємо Yoast, якщо він увімкнув свої. */
function fr_breadcrumbs(): void {
	if ( is_front_page() ) {
		return;
	}
	echo '<nav class="crumbs" aria-label="' . esc_attr__( 'Навігація сторінками', 'freeride' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Головна', 'freeride' ) . '</a><span>›</span>';
	if ( is_singular( FR_COURSE ) ) {
		$archive = get_post_type_archive_link( FR_COURSE );
		if ( $archive ) {
			echo '<a href="' . esc_url( $archive ) . '">' . esc_html__( 'Курси', 'freeride' ) . '</a><span>›</span>';
		}
	}
	echo esc_html( wp_strip_all_tags( get_the_title() ) );
	echo '</nav>';
}

/**
 * Рядки калькулятора для JS.
 *
 * Те саме, що й у форми запису: сам скрипт мов не знає, а бере готові
 * рядки зі словника. Ціни й підписи занять приходять окремо, прайсом
 * із REST, — той уже віддає потрібну мову сам.
 *
 * Запасні значення лишаються і в calc.js: без словника калькулятор
 * має говорити хоч якось, а не порожнечею.
 */
function fr_calc_i18n(): array {
	return [
		// Формат чисел: англійською розряди відділяють комою, а не
		// нерозривним пробілом, і Intl це знає сам.
		'locale'       => str_replace( '_', '-', get_locale() ),

		/* translators: 1 — назва курсу, 2 — години, напр. «20 год». */
		'pack'         => __( 'Пакет %1$s · %2$s', 'freeride' ),
		/* translators: %s — перелік категорій, напр. «А та А1». */
		'docs'         => __( 'Документи %s', 'freeride' ),
		// Сполучник окремо: у переліку категорій його ставить JS.
		'docsAnd'      => __( ' та ', 'freeride' ),
		'included'     => __( 'включено', 'freeride' ),

		/* translators: %s — назва заняття. Підпис кнопки для читача екрана. */
		'less'         => __( 'Менше: %s', 'freeride' ),
		/* translators: %s — назва заняття. */
		'more'         => __( 'Більше: %s', 'freeride' ),
		'mixHint'      => __( 'Розподіл годин у курсах:', 'freeride' ),

		'pickLessons'  => __( 'Оберіть заняття', 'freeride' ),
		'addLessons'   => __( 'Додайте додаткові заняття', 'freeride' ),
		'pickNote'     => __( 'з них складається програма', 'freeride' ),
		'addNote'      => __( 'за потреби', 'freeride' ),
		'chosenCap'    => __( 'Обрані заняття', 'freeride' ),
		'manualCap'    => __( 'Додано вручну', 'freeride' ),

		'emptyHint'    => __( 'Оберіть години в кроці 2 — вартість зʼявиться тут.', 'freeride' ),
		/* translators: 1 — ціна пакета, 2 — ціна доданого вручну. */
		'split'        => __( 'пакет %1$s  +  додано вручну %2$s', 'freeride' ),

		'bookLesson'   => __( 'Записатися на заняття', 'freeride' ),
		'bookCourse'   => __( 'Записатися на курс', 'freeride' ),

		/* translators: 1 — назва курсу в теґах <b>, 2 — його ціна, 3 — різниця. */
		'upsell'       => __( 'Ваша збірка вже дорожча за повний курс <b>%1$s</b> (%2$s) на %3$s.', 'freeride' ),
		/* translators: %s — перелік занять через кому. */
		'needBuy'      => __( 'треба докупити: %s', 'freeride' ),
		'needNothing'  => __( 'докуповувати нічого', 'freeride' ),
		'noDiff'       => __( 'Різниці у вартості немає', 'freeride' ),
		/* translators: %s — сума. */
		'cheaperApart' => __( 'Окремими заняттями вийде дешевше на %s', 'freeride' ),
		/* translators: %s — назва курсу. */
		'inCourse'     => __( 'У курсі %s — вже включено', 'freeride' ),
		/* translators: %s — текст помилки від браузера. */
		'loadFailed'   => __( 'Не вдалося завантажити прайс (%s). Ціни — на сторінці курсів.', 'freeride' ),
	];
}

/**
 * Підписи, які малює booking.js.
 *
 * Скрипт будує день, години й підтвердження вже в браузері, тому
 * тексти йому треба передати — самому йому мову сторінки взяти
 * нізвідки. Нумеровані `%1$s` навмисно: інша мова ставить ті самі
 * частини в іншому порядку.
 *
 * @return array<string, string>
 */
function fr_booking_i18n(): array {
	return [
		'locale'         => str_replace( '_', '-', get_locale() ),
		'today'          => __( 'Сьогодні', 'freeride' ),
		'tomorrow'       => __( 'Завтра', 'freeride' ),
		// Через fr_plural(), а не через __(): форми години вже
		// оголошені як множина, і окремий однинний рядок із тим
		// самим текстом gettext не знайшов би.
		'hourOne'        => fr_plural( 1, 'година', 'години', 'годин' ),
		'hourFew'        => fr_plural( 2, 'година', 'години', 'годин' ),
		'hourMany'       => fr_plural( 5, 'година', 'години', 'годин' ),
		/* translators: %s — ставка за годину. */
		'extraRate'      => __( '1 година · %s грн', 'freeride' ),
		'thatInstructor' => __( 'обраного інструктора', 'freeride' ),
		/* translators: %s — імʼя інструктора. */
		'noneFree'       => __( 'У %s вільних годин поки немає. ', 'freeride' ),
		/* translators: %s — імʼя інструктора, уже в теґах <b>. */
		'onlyFree'       => __( 'Показано вільні години: <b>%s</b>. ', 'freeride' ),
		'showAll'        => __( 'показати всіх', 'freeride' ),
		'pickAnother'    => __( 'Виберіть, будь ласка, іншу годину.', 'freeride' ),
		'instructor'     => __( 'інструктор', 'freeride' ),
		'anyInstructor'  => __( 'будь-хто з вільних інструкторів', 'freeride' ),
		/* translators: 1: день словом, 2: дата, 3: час, 4: інструктор. */
		'chosenLine'     => __( '%1$s, %2$s о %3$s — %4$s', 'freeride' ),
		'instructorCap'  => __( 'Інструктор', 'freeride' ),
		'anyone'         => __( 'Будь-хто', 'freeride' ),
		'badPhone'       => __( 'Перевірте номер. Український — 067 123 45 67, закордонний — з кодом країни: +48 601 234 567.', 'freeride' ),
		/* translators: 1: дата, 2: час, 3: імʼя інструктора. */
		'doneLine'       => __( 'Чекаємо вас %1$s о %2$s. Інструктор — %3$s', 'freeride' ),
		'failed'         => __( 'Не вдалося записати. Спробуйте ще раз.', 'freeride' ),
		'offline'        => __( 'Немає звʼязку. Спробуйте ще раз.', 'freeride' ),
	];
}

/**
 * Рядок «діє до …» для картки акції.
 *
 * Дату складає date_i18n, а не sprintf із числами: українською місяць
 * має стояти в родовому відмінку («1 березня», не «1 Березень»), і
 * WordPress це вміє сам — у кожної мови по-своєму.
 */
function fr_promo_until( string $until ): string {
	if ( '' === $until ) {
		return __( 'безстроково', 'freeride' );
	}

	$ts = strtotime( $until );
	if ( ! $ts ) {
		return '';
	}

	$date = date_i18n( 'j F Y', $ts );

	// WordPress віддає місяць із великої літери — так написано в його
	// українському перекладі. Всередині речення назва місяця має бути
	// з малої, тож українською опускаємо регістр. Англійською «March»
	// з великої правильно, і там нічого не чіпаємо.
	if ( fr_is_uk() ) {
		$date = function_exists( 'mb_strtolower' ) ? mb_strtolower( $date, 'UTF-8' ) : strtolower( $date );
	}

	/* translators: %s — дата, до якої діє знижка. */
	return sprintf( __( 'діє до %s', 'freeride' ), $date );
}

/*
 * Відгуки з Google і Facebook. Малює їх Trustindex — двома плагінами
 * зі спільним ядром, тому шорткод у них один, а джерело задає
 * атрибут.
 *
 * Головне, задля чого все й затівалося: плагін тримає копію
 * відгуків у таблицях сайту й віддає готову розмітку з PHP. Тексти
 * стоять у сторінці — їх бачить пошук і читає той, у кого не
 * виконався JavaScript. У попереднього рішення картки домальовував
 * чужий скрипт, і для пошуку їх не існувало.
 *
 * Друге: у плагінах увімкнено режим GDPR, і скрипт, стилі, шрифти,
 * іконки й навіть фото авторів віддає наш сервер. Браузер
 * відвідувача не звертається ні до Trustindex, ні до Google чи
 * Facebook. Саме тому цей блок не висить за згодою на кукі:
 * ховати нічого, чужих запитів немає.
 *
 * Безкоштовний тариф зберігає десять відгуків на джерело й дозволяє
 * один віджет на плагін. Через це вигляд на головній і на сторінці
 * відгуків той самий, а коротший варіант для головної доводиться
 * робити своїм CSS (.revs-emb.is-short у revs.css), а не
 * налаштуванням у плагіні.
 *
 * Повертає рядок, а не друкує: шаблон має спершу подивитися, чи
 * взагалі є що показувати, і лише тоді малювати секцію із
 * заголовком. Інакше вимкнений плагін лишив би на сторінці
 * заголовок над порожнечею.
 */
function fr_reviews_html( string $platform, string $class = '' ): string {
	// Плагін можуть вимкнути в адмінці. Тоді шорткод лишився б
	// текстом посеред сторінки — це гірше за порожнє місце.
	if ( ! shortcode_exists( 'trustindex' ) ) {
		return '';
	}

	$platform = (string) preg_replace( '/[^a-z]/', '', strtolower( $platform ) );
	if ( ! in_array( $platform, [ 'google', 'facebook' ], true ) ) {
		return '';
	}

	$html = do_shortcode( sprintf( '[trustindex no-registration=%s]', $platform ) );

	// Джерел два, а плагіни окремі: якщо котрийсь вимкнули або його
	// віджет ще не налаштували, шорткод віддає порожнечу чи підказку
	// для адміністратора. Показуємо блок лише тоді, коли в ньому
	// справді є віджет.
	if ( false === strpos( $html, 'ti-widget' ) ) {
		return '';
	}

	return '<div class="revs-emb ' . esc_attr( $class ) . '">' . $html . '</div>';
}

