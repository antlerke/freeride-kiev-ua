<?php
/**
 * Курси як послуги Appointer.
 *
 * Онлайн записують не «годину взагалі», а конкретну програму: людина
 * обирає курс на сайті, і в CRM має бути видно, на що саме вона
 * прийшла. Тому кожному курсу відповідає послуга в Appointer.
 *
 * Тривалість послуги — одна година, бо бронюється ПЕРШЕ заняття:
 * курс на 5–20 годин розтягнутий на тижні, і покласти його одним
 * записом у календар неможливо. Решту годин ставить інструктор.
 *
 * Ціна — повна вартість курсу. Оплата проходить поза сайтом, тож це
 * інформація, а не рахунок: і менеджер, і клієнт бачать у картці
 * запису, про яку суму йдеться (рішення замовника 2026-12-01).
 *
 * Звʼязок тримається полем `code` послуги: туди пишемо код курсу
 * (TRIAL, STARTER…), а в курс — `appointer_service` з productId.
 * Шукати за назвою не можна: назву в кабінеті перейменують, і
 * синхронізація почне плодити дублі.
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Скільки триває заняття в календарі, хвилин. */
const FR_LESSON_MINUTES = 60;

/** Послуга Appointer, прив'язана до курсу. 0 — не прив'язана. */
function fr_course_service( int $course_id ): int {
	return (int) get_post_meta( $course_id, 'appointer_service', true );
}

/**
 * Курси, на які можна записатися онлайн: опубліковані й з прив'язаною
 * послугою. Порядок — той самий, що в каталозі.
 */
function fr_bookable_courses(): array {
	$found = get_posts( [
		'post_type'      => FR_COURSE,
		'post_status'    => 'publish',
		'numberposts'    => -1,
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
		'meta_key'       => 'appointer_service',
		'meta_compare'   => 'EXISTS',
	] );

	$out = [];
	foreach ( $found as $p ) {
		$pid = fr_course_service( $p->ID );
		if ( $pid ) {
			$out[ $p->post_name ] = [
				'id'      => $p->ID,
				'slug'    => $p->post_name,
				'title'   => get_the_title( $p ),
				// Код курсу — те саме, що написано в каталозі й у
				// заголовку сторінки курсу (STARTER, ADVANCED…). Форма
				// підписує програми ним, щоб людина, яка прийшла з
				// каталогу, побачила знайоме слово, а не друге ім'я.
				'code'    => (string) get_field( 'code', $p->ID ),
				'hours'   => function_exists( 'fr_course_hours' ) ? (int) fr_course_hours( $p->ID ) : 0,
				'service' => $pid,
			];
		}
	}
	return $out;
}

/** Назва послуги в Appointer: коротка, бо її видно в клітинці календаря. */
function fr_service_name( int $course_id ): string {
	$title = get_the_title( $course_id );
	$hours = function_exists( 'fr_course_hours' ) ? fr_course_hours( $course_id ) : 0;

	// У пробного одна година — дописувати «— 1 год» ні до чого.
	return $hours > 1 ? $title . ' — ' . $hours . ' год' : $title;
}

/**
 * Зводить послуги Appointer з курсами сайту.
 *
 * Нічого не видаляє: послуга, якої більше немає серед курсів, лишається
 * в CRM — на неї можуть посилатися старі записи. Прибирають вручну.
 */
function fr_services_sync( bool $apply ): array {
	$report = [];

	$remote = fr_ap( 'GET', '/services' );
	if ( is_wp_error( $remote ) ) {
		return [ [ 'error', 'CRM не відповідає: ' . $remote->get_error_message() ] ];
	}

	$by_code = [];
	foreach ( (array) $remote as $s ) {
		$code = trim( (string) ( $s['code'] ?? '' ) );
		if ( '' !== $code ) {
			$by_code[ $code ] = $s;
		}
	}

	$courses = get_posts( [
		'post_type'   => FR_COURSE,
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => 'menu_order',
		'order'       => 'ASC',
	] );

	foreach ( $courses as $c ) {
		$code = trim( (string) get_field( 'code', $c->ID ) );
		if ( '' === $code ) {
			$report[] = [ 'skip', $c->post_name . ': немає коду курсу' ];
			continue;
		}

		$name  = fr_service_name( $c->ID );
		$price = (float) get_field( 'price', $c->ID );
		$known = $by_code[ $code ] ?? null;

		// Послугу могли прив'язати раніше, ще без коду — тоді беремо її
		// за збереженим productId і дописуємо код.
		if ( ! $known ) {
			$saved = fr_course_service( $c->ID );
			foreach ( (array) $remote as $s ) {
				if ( $saved && $saved === (int) ( $s['productId'] ?? 0 ) ) {
					$known = $s;
					break;
				}
			}
		}

		$body = [
			'nameML'   => [ 'nameUk' => $name ],
			'duration' => FR_LESSON_MINUTES,
			'workCost' => 0,
			'price'    => $price,
			'code'     => $code,
			'isActive' => true,
		];

		if ( $known ) {
			$pid  = (int) $known['productId'];
			$same = $name === (string) ( $known['nameML']['nameUk'] ?? '' )
				&& abs( $price - (float) ( $known['price'] ?? 0 ) ) < 0.01
				&& $code === trim( (string) ( $known['code'] ?? '' ) )
				&& FR_LESSON_MINUTES === (int) ( $known['duration'] ?? 0 );

			if ( $same ) {
				$report[] = [ 'ok', sprintf( '%s → #%d «%s», без змін', $code, $pid, $name ) ];
			} else {
				$report[] = [ 'patch', sprintf( '%s → #%d «%s», %s грн', $code, $pid, $name, (int) $price ) ];
				if ( $apply ) {
					$res = fr_ap( 'PATCH', '/services/' . $pid, $body );
					if ( is_wp_error( $res ) ) {
						$report[] = [ 'error', $code . ': ' . $res->get_error_message() ];
						continue;
					}
				}
			}
			if ( $apply ) {
				update_post_meta( $c->ID, 'appointer_service', $pid );
			}
			continue;
		}

		$report[] = [ 'create', sprintf( '%s «%s», %s грн', $code, $name, (int) $price ) ];
		if ( ! $apply ) {
			continue;
		}

		$res = fr_ap( 'POST', '/services', $body );
		if ( is_wp_error( $res ) ) {
			$report[] = [ 'error', $code . ': ' . $res->get_error_message() ];
			continue;
		}
		$pid = (int) ( $res['productId'] ?? 0 );
		if ( $pid ) {
			update_post_meta( $c->ID, 'appointer_service', $pid );
			$report[] = [ 'ok', $code . ' → #' . $pid ];
		}
	}

	if ( $apply ) {
		delete_transient( 'fr_ap_services' );
	}
	return $report;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'fr services', static function ( $args ): void {
		$apply = in_array( 'yes', (array) $args, true );
		if ( ! fr_ap_ready() ) {
			WP_CLI::error( 'Немає ключа Appointer у оточенні контейнера.' );
		}
		foreach ( fr_services_sync( $apply ) as [ $kind, $line ] ) {
			$kind === 'error' ? WP_CLI::warning( $line ) : WP_CLI::log( '  ' . $kind . ': ' . $line );
		}
		$apply
			? WP_CLI::success( 'Зведено.' )
			: WP_CLI::log( "\n  Це лише перегляд. Щоб виконати — додати аргумент yes" );
	} );
}
