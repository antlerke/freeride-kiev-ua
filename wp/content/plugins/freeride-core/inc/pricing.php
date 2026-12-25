<?php
/**
 * Прайс одним масивом.
 *
 * Калькулятор на сайті вже вміє читати цю схему — вона один в один
 * повторює `docs/data/pricing.json`, з якого його будували. Тому
 * перехід на адмінку не потребує жодної правки в JS: міняється лише
 * адреса, звідки беруться дані.
 *
 * Жодне число тут не прописане. Усе приходить із типу запису «Курс»
 * і зі сторінки «Курси → Ціни».
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FR_PRICING_CACHE = 'fr_pricing_payload';

function fr_pricing_payload( string $lang = '' ): array {
	// Кеш окремий на кожну мову: назви занять і документів у ньому
	// вже перекладені, і один спільний віддавав би англійцеві
	// українські підписи або навпаки.
	$lang  = $lang ?: fr_lang();
	$cache = FR_PRICING_CACHE . ( $lang ? '_' . $lang : '' );

	$cached = get_transient( $cache );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$types = [];
	foreach ( (array) get_field( 'lesson_types', 'option' ) as $row ) {
		if ( empty( $row['id'] ) ) {
			continue;
		}
		$types[] = [
			'id'    => (string) $row['id'],
			'label' => fr_t( (string) ( $row['label'] ?? $row['id'] ), $lang ),
			'desc'  => fr_t( (string) ( $row['desc'] ?? '' ), $lang ),
			'icon'  => (string) ( $row['icon'] ?? 'i-moto' ),
		];
	}

	$courses = [];
	// Слаг → запис: за слагом курс знають і прайс, і браузер, а права
	// на знижку питаються в запису.
	$course_ids = [];
	foreach ( fr_courses( true, $lang ) as $post ) {
		$mix = [];
		foreach ( (array) get_field( 'mix', $post->ID ) as $row ) {
			if ( empty( $row['type'] ) ) {
				continue;
			}
			// Один тип може трапитися двічі — підсумовуємо, а не затираємо
			$mix[ $row['type'] ] = ( $mix[ $row['type'] ] ?? 0 ) + (int) ( $row['hours'] ?? 0 );
		}
		$course_ids[ $post->post_name ] = (int) $post->ID;
		$courses[] = [
			'id'     => $post->post_name,
			'name'   => (string) ( get_field( 'code', $post->ID ) ?: $post->post_title ),
			'legacy' => (string) ( get_field( 'legacy', $post->ID ) ?: '' ),
			'icon'   => (string) ( get_field( 'icon', $post->ID ) ?: 'i-cone' ),
			'price'  => (int) get_field( 'price', $post->ID ),
			'mix'    => (object) $mix,
			'docs'   => array_values( (array) ( get_field( 'docs', $post->ID ) ?: [] ) ),
			'url'    => get_permalink( $post ),
		];
	}

	$extras = [];
	foreach ( (array) get_field( 'extras', 'option' ) as $row ) {
		if ( empty( $row['type'] ) ) {
			continue;
		}
		$extras[] = [
			'id'    => (string) $row['type'],
			'type'  => (string) $row['type'],
			'label' => fr_t( (string) ( $row['label'] ?? '' ), $lang ),
			'rate'  => (int) ( $row['rate'] ?? 0 ),
			'max'   => (int) ( $row['max'] ?? 20 ),
		];
	}

	$documents = [];
	// Категорії прав українською пишуть кирилицею, англійською — ні.
	$doc_labels = str_starts_with( (string) $lang, 'uk' ) || '' === $lang
		? [ 'A' => 'А', 'A1' => 'А1' ]
		: [ 'A' => 'A', 'A1' => 'A1' ];
	foreach ( (array) get_field( 'documents', 'option' ) as $row ) {
		if ( empty( $row['id'] ) ) {
			continue;
		}
		$documents[] = [
			'id'    => (string) $row['id'],
			'label' => fr_t( (string) ( $row['label'] ?? '' ), $lang ),
			'price' => (int) ( $row['price'] ?? 0 ),
			'note'  => fr_t( (string) ( $row['note'] ?? '' ), $lang ),
		];
		$doc_labels[ (string) $row['id'] ] = fr_t( (string) ( $row['label'] ?? $row['id'] ), $lang );
	}

	// Порівняння посилається на курс слагом, а не числовим ID: у JSON
	// він має збігатися з courses[].id, інакше калькулятор його не знайде.
	// Налаштування одне на сайт і вказує на український курс. У
	// payload має потрапити слаг тієї мовної копії, яка в ньому ж і
	// перелічена, інакше калькулятор шукає курс, якого в списку немає.
	$target_id = (int) get_field( 'compare_target', 'option' );
	if ( $target_id && $lang && function_exists( 'pll_get_post' ) ) {
		$target_id = (int) ( pll_get_post( $target_id, $lang ) ?: $target_id );
	}
	$target    = $target_id ? get_post( $target_id ) : null;

	// Знижка, яку рахують автоматично. Мовна копія головної своя:
	// назва акції має прийти тією ж мовою, що й решта прайсу.
	$fp_id = (int) get_option( 'page_on_front' );
	if ( $fp_id && $lang && function_exists( 'pll_get_post' ) ) {
		$fp_id = (int) ( pll_get_post( $fp_id, $lang ) ?: $fp_id );
	}
	$auto = function_exists( 'fr_promo_auto' ) ? fr_promo_auto( $fp_id ) : [];

	// Хто під яку акцію підпадає, вирішує PHP і віддає готовим
	// переліком. Інакше ті самі правила довелося б повторити в
	// браузері — і одного дня вони розійшлися б.
	$items  = [];
	$manual = [];
	foreach ( function_exists( 'fr_promos' ) ? fr_promos( $fp_id ) : [] as $p ) {
		if ( (int) ( $p['percent'] ?? 0 ) <= 0 ) {
			$manual[] = [
				'title' => (string) $p['title'],
				'value' => (string) $p['value'],
				'text'  => (string) ( $p['text'] ?? '' ),
			];
			continue;
		}

		$hit_c = [];
		foreach ( $courses as $c ) {
			if ( fr_promo_covers( $p, (int) ( $course_ids[ $c['id'] ] ?? 0 ) ) ) {
				$hit_c[] = $c['id'];
			}
		}
		$hit_x = [];
		foreach ( $extras as $x ) {
			if ( fr_promo_covers( $p, (string) $x['id'] ) ) {
				$hit_x[] = $x['id'];
			}
		}

		$items[] = [
			'percent' => (int) $p['percent'],
			'label'   => (string) $p['title'],
			'courses' => $hit_c,
			'extras'  => $hit_x,
			// Оформлення документів — не курс і не заняття, тож його
			// дістає лише знижка «на все».
			'docs'    => 'all' === ( $p['scope'] ?? 'all' ),
		];
	}

	$payload = [
		'_'           => 'Згенеровано FreeRide Core з даних адмінки. Редагувати тут нічого не треба.',
		'version'     => (string) get_option( 'fr_pricing_version', '1' ),
		'currency'    => __( 'грн', 'freeride-core' ),
		'unit'        => __( 'год', 'freeride-core' ),
		'lessonTypes' => $types,
		'courses'     => $courses,
		'extras'      => $extras,
		'documents'   => $documents,
		'docLabels'   => (object) $doc_labels,
		'compare'     => [
			'enabled' => (bool) get_field( 'compare_enabled', 'option' ) && $target instanceof WP_Post,
			'target'  => $target instanceof WP_Post ? $target->post_name : '',
		],
		// Крок округлення. Віддаємо в даних, щоб JS не тримав у собі
		// умову замовника; саме число — у FR_PRICE_ROUND.
		//
		// Акції йдуть переліком, а не одним відсотком: кожна може
		// діяти лише на частину позицій, і калькулятор віднімає їх
		// порядково, а не від загальної суми.
		'discount'    => $items ? [
			'round' => FR_PRICE_ROUND,
			'due'   => __( 'До сплати', 'freeride-core' ),
			'items' => $items,
		] : null,
		// Знижки, яких калькулятор не віднімає, бо їх дають за
		// документом. Промовчати про них не можна: військовий інакше
		// вирішить, що −10% — це все, на що він може розраховувати.
		'promosManual' => $manual,
		'custom'      => [
			'enabled' => (bool) get_field( 'custom_enabled', 'option' ),
			'id'      => 'custom',
			'name'    => fr_t( (string) ( get_field( 'custom_name', 'option' ) ?: __( 'Лише окремі заняття', 'freeride-core' ) ), $lang ),
			'badge'   => fr_t( (string) ( get_field( 'custom_badge', 'option' ) ?: __( 'БЕЗ ПАКЕТА', 'freeride-core' ) ), $lang ),
			'note'    => fr_t( (string) ( get_field( 'custom_note', 'option' ) ?: '' ), $lang ),
			'cta'     => fr_t( (string) ( get_field( 'custom_cta', 'option' ) ?: __( 'Записатися на заняття', 'freeride-core' ) ), $lang ),
			'icon'    => 'i-layers',
		],
	];

	// Кеш не має пережити саму акцію: інакше наступного дня після її
	// кінця калькулятор ще добу віднімав би знижку, якої вже немає.
	// Доба — стеля, а не строк.
	$ttl = DAY_IN_SECONDS;
	if ( ! empty( $auto['until'] ) ) {
		$end = DateTimeImmutable::createFromFormat(
			'Ymd H:i:s',
			$auto['until'] . ' 23:59:59',
			wp_timezone()
		);
		if ( $end ) {
			$left = $end->getTimestamp() - time();
			if ( $left > 0 && $left < $ttl ) {
				$ttl = $left;
			}
		}
	}

	set_transient( $cache, $payload, $ttl );
	return $payload;
}

/** Будь-яка правка курсу чи прайсу скидає кеш — інакше ціни розійдуться. */
function fr_flush_pricing(): void {
	delete_transient( FR_PRICING_CACHE );
	if ( function_exists( 'pll_languages_list' ) ) {
		foreach ( (array) pll_languages_list( [ 'fields' => 'slug' ] ) as $l ) {
			delete_transient( FR_PRICING_CACHE . '_' . $l );
		}
	}
	update_option( 'fr_pricing_version', (string) time(), false );
}
add_action( 'save_post_' . FR_COURSE, 'fr_flush_pricing' );
add_action( 'deleted_post', 'fr_flush_pricing' );
add_action( 'acf/save_post', static function ( $id ): void {
	if ( 'options' === $id || get_post_type( $id ) === FR_COURSE ) {
		fr_flush_pricing();
		return;
	}

	// Акції лежать на головній, а знижка входить у прайс. Без цього
	// змінений в адмінці відсоток добу не доходив би до калькулятора.
	// Мовних копій головної стільки ж, скільки мов.
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) {
		return;
	}
	$fronts = [ $front ];
	if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_get_post' ) ) {
		foreach ( (array) pll_languages_list( [ 'fields' => 'slug' ] ) as $l ) {
			$fronts[] = (int) pll_get_post( $front, $l );
		}
	}
	if ( in_array( (int) $id, $fronts, true ) ) {
		fr_flush_pricing();
	}
}, 20 );

add_action( 'rest_api_init', static function (): void {
	register_rest_route( 'freeride/v1', '/pricing', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => static function ( WP_REST_Request $req ) {
			$lang = fr_rest_lang( $req );
			fr_use_lang( $lang );
			$r = new WP_REST_Response( fr_pricing_payload( $lang ) );
			// Версія в адресі міняється при кожній правці, тож кешувати
			// можна надовго і не боятися застарілих цін.
			$r->header( 'Cache-Control', 'public, max-age=300' );
			return $r;
		},
	] );
} );
