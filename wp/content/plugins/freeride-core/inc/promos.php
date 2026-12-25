<?php
/**
 * Акції та знижки.
 *
 * Живуть у полях головної (вкладка «Акції»), а читають їх двоє: блок
 * на самій головній і калькулятор. Тому функції тут, у плагіні, поруч
 * із описом полів, — тема лише малює те, що вони віддали.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Чинні акції.
 *
 * Дата «діє до» — останній день, коли знижка працює, тож порівняння
 * нестроге: 1 березня акція ще видна, 2-го вже ні. Прострочене
 * відпадає саме, і сайт не обіцяє того, чого вже немає, — стежити
 * за датами руками однаково ніхто не буде.
 *
 * Порожня дата означає «безстроково», а не «вчора»: у військової
 * знижки кінця немає.
 */
function fr_promos( ?int $fid = null ): array {
	$fid = $fid ?: (int) get_option( 'page_on_front' );
	if ( ! $fid ) {
		return [];
	}

	// Ціни питають про знижку на кожній картці, а на архіві курсів їх
	// десяток. Поля однакові весь запит — читаємо раз.
	static $memo = [];
	if ( isset( $memo[ $fid ] ) ) {
		return $memo[ $fid ];
	}

	$today = (int) current_time( 'Ymd' );
	$live  = [];

	foreach ( (array) ( get_field( 'promos', $fid ) ?: [] ) as $p ) {
		$until = (string) ( $p['until'] ?? '' );
		if ( '' !== $until && (int) $until < $today ) {
			continue;
		}
		$live[] = $p;
	}

	$memo[ $fid ] = $live;
	return $live;
}

/**
 * Знижка, яку можна порахувати без людини.
 *
 * У калькулятор іде не всяка акція. Військова вимагає посвідчення, і
 * якби калькулятор віднімав її всім підряд, він брехав би кожному,
 * хто не військовий. Тому вирішує не код, а поле «Відсоток»: заповнене
 * — знижка застосовується автоматично, порожнє — лише згадується.
 *
 * Відсотки складаються, а не множаться: замовник рахує «−10% і −10%
 * це −20%», і калькулятор має рахувати так само, інакше розбіжність
 * знайдеться на касі.
 *
 * Повертає порожнечу, коли рахувати нічого, — виклик зверху так і
 * перевіряє, без окремого прапорця.
 */
function fr_promo_auto( ?int $fid = null ): array {
	static $memo = [];
	$key = (string) ( $fid ?: 'front' );
	if ( isset( $memo[ $key ] ) ) {
		return $memo[ $key ];
	}

	$percent = 0;
	$titles  = [];
	$until   = '';

	foreach ( fr_promos( $fid ) as $p ) {
		$pct = (int) ( $p['percent'] ?? 0 );
		if ( $pct <= 0 ) {
			continue;
		}
		$percent += $pct;
		$titles[] = (string) $p['title'];

		// Найближчий кінець із автоматичних знижок: по ньому ставлять
		// строк кешу, щоб прайс не пережив саму акцію.
		$u = (string) ( $p['until'] ?? '' );
		if ( '' !== $u && ( '' === $until || $u < $until ) ) {
			$until = $u;
		}
	}

	// Понад сто відсотків — помилка в полі, а не подарунок.
	$memo[ $key ] = $percent > 0
		? [ 'percent' => min( $percent, 100 ), 'titles' => $titles, 'until' => $until ]
		: [];

	return $memo[ $key ];
}

/**
 * Крок, до якого округлюють знижену ціну.
 *
 * Умова замовника, а не властивість коду, тож лежить окремо: її читає
 * і сайт, і прайс для калькулятора, і міняється вона в одному місці.
 */
const FR_PRICE_ROUND = 10;

/**
 * Запис у мові-джерелі.
 *
 * Акція вказує на український курс, а ціну малює англійська сторінка
 * з іншим ID. Звіряти напряму не можна — зводимо обидва боки до
 * однієї мови, і порівняння знову має сенс.
 */
function fr_post_base_lang( int $id ): int {
	if ( ! $id || ! function_exists( 'pll_get_post' ) || ! function_exists( 'pll_default_language' ) ) {
		return $id;
	}
	$def = pll_default_language( 'slug' );
	if ( ! is_string( $def ) || '' === $def ) {
		return $id;
	}
	return (int) ( pll_get_post( $id, $def ) ?: $id );
}

/**
 * Чи поширюється акція на цю позицію.
 *
 * `$target` — ID курсу числом або код заняття рядком («small»,
 * «city»). `null` означає «позиція невідома»: тоді вибіркова знижка
 * не застосовується. Так безпечніше — краще не відняти там, де було
 * можна, ніж відняти там, де не можна.
 */
function fr_promo_covers( array $promo, $target = null ): bool {
	// Курс може відмовитися від автоматичних знижок: у пробного уроку
	// та програм із закладеною знижкою своя ціна.
	//
	// Знижок за документом це не стосується. Їх дають на касі, ціни
	// на сайті вони не міняють, і діють вони на все — тож мовчати про
	// них на сторінці пробного уроку означало б збрехати.
	if ( (int) ( $promo['percent'] ?? 0 ) > 0
		&& is_int( $target ) && $target && get_field( 'no_promo', $target ) ) {
		return false;
	}

	$scope = $promo['scope'] ?? 'all';

	if ( 'all' === $scope ) {
		return true;
	}
	// «На всі курси» — це курси й ніщо більше: ні разові заняття,
	// ні оформлення документів.
	if ( 'courses' === $scope ) {
		return is_int( $target );
	}
	if ( null === $target ) {
		return false;
	}

	if ( is_int( $target ) ) {
		$want = fr_post_base_lang( $target );
		foreach ( (array) ( $promo['scope_courses'] ?: [] ) as $c ) {
			$id = is_object( $c ) ? (int) $c->ID : (int) $c;
			if ( $id && fr_post_base_lang( $id ) === $want ) {
				return true;
			}
		}
		return false;
	}

	return in_array( (string) $target, (array) ( $promo['scope_extras'] ?: [] ), true );
}

/**
 * Сумарний відсоток автоматичних знижок на цю позицію.
 *
 * Відсотки складаються, а не множаться: замовник рахує «−10% і −10%
 * це −20%», і сайт має рахувати так само, інакше розбіжність
 * знайдеться на касі.
 */
function fr_promo_percent( $target = null, ?int $fid = null ): int {
	$percent = 0;
	foreach ( fr_promos( $fid ) as $p ) {
		$pct = (int) ( $p['percent'] ?? 0 );
		if ( $pct > 0 && fr_promo_covers( $p, $target ) ) {
			$percent += $pct;
		}
	}
	// Понад сто відсотків — помилка в полі, а не подарунок.
	return min( $percent, 100 );
}

/**
 * Ціна з урахуванням знижки, яку дають усім.
 *
 * Округлюємо кінцеву суму, а не знижку: округлена знижка дає до сплати
 * число, яке не ділиться, і в чеку рядки перестають сходитися.
 *
 * Знижка за документом сюди не входить — її не можна перевірити, а
 * показана всім вона стає обіцянкою, якої школа не давала.
 */
function fr_price_due( int $sum, $target = null, ?int $fid = null ): int {
	$pct = fr_promo_percent( $target, $fid );
	if ( $pct <= 0 || $sum <= 0 ) {
		return $sum;
	}

	$due = (int) ( round( $sum * ( 100 - $pct ) / 100 / FR_PRICE_ROUND ) * FR_PRICE_ROUND );

	// Знижка, що робить ціну більшою або нульовою, — помилка в полях.
	// Краще показати звичайну ціну, ніж дивну.
	return ( $due > 0 && $due < $sum ) ? $due : $sum;
}

/**
 * Перелік того, на що діє вибіркова акція, — людськими назвами.
 *
 * Порожньо для акції «на все»: писати «діє на всі курси» там, де це
 * і так зрозуміло, означає вчити читача не читати дрібний шрифт.
 */
function fr_promo_scope_text( array $promo ): string {
	if ( 'pick' !== ( $promo['scope'] ?? 'all' ) ) {
		return '';
	}

	$names = [];
	foreach ( (array) ( $promo['scope_courses'] ?: [] ) as $c ) {
		$id = is_object( $c ) ? (int) $c->ID : (int) $c;
		if ( $id ) {
			$names[] = get_the_title( $id );
		}
	}

	$labels = [];
	foreach ( (array) get_field( 'extras', 'option' ) as $row ) {
		if ( ! empty( $row['type'] ) ) {
			$labels[ (string) $row['type'] ] = (string) ( $row['label'] ?? $row['type'] );
		}
	}
	foreach ( (array) ( $promo['scope_extras'] ?: [] ) as $x ) {
		$names[] = fr_t( $labels[ (string) $x ] ?? (string) $x );
	}

	if ( ! $names ) {
		return '';
	}

	/* translators: %s — перелік курсів і занять через кому. */
	return sprintf( __( 'лише: %s', 'freeride-core' ), implode( ', ', $names ) );
}
