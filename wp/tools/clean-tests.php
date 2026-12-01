<?php
/**
 * Прибрати з сайту сліди тестування.
 *
 * Запускається через `wp eval-file`, тому без declare(strict_types) —
 * як і seed.php. Без аргументу yes лише показує, що буде вилучено.
 *
 *   docker compose exec -T cli wp --allow-root eval-file /tmp/clean-tests.php
 *   ... eval-file /tmp/clean-tests.php --yes
 *
 * Чіпає тільки те, що породило тестування:
 *   fr_booking — усі локальні записи (справжніх ще не було);
 *   fr_mate у чернетках — тестові інструктори та старі дублі слагів.
 *
 * Курсів, сторінок, відгуків і налаштувань не торкається. Усе, що
 * прибирається, відновлюється сідером або приходить із CRM наново.
 */

// Саме позиційне «yes», а не «--yes»: wp-cli перевіряє прапорці до
// запуску файлу й на незнайомий лається, а позиційні аргументи
// віддає скрипту в $args.
$do = in_array( 'yes', (array) ( $args ?? [] ), true );

$targets = [
	'Записи (fr_booking)' => get_posts( [
		'post_type'   => 'fr_booking',
		'post_status' => 'any',
		'numberposts' => -1,
	] ),
	'Інструктори в чернетках (fr_mate)' => get_posts( [
		'post_type'   => 'fr_mate',
		'post_status' => 'draft',
		'numberposts' => -1,
	] ),
];

$total = 0;
foreach ( $targets as $label => $posts ) {
	WP_CLI::log( $label . ': ' . count( $posts ) );
	foreach ( $posts as $p ) {
		WP_CLI::log( sprintf( '    #%-5d %s', $p->ID, $p->post_title ?: '(без назви)' ) );
		$total++;
	}
}

if ( ! $total ) {
	WP_CLI::success( 'Нічого прибирати.' );
	return;
}

if ( ! $do ) {
	WP_CLI::log( '' );
	WP_CLI::warning( 'Це лише перегляд. Щоб виконати — додати аргумент yes' );
	return;
}

$gone = 0;
foreach ( $targets as $posts ) {
	foreach ( $posts as $p ) {
		// true — повз кошик: у кошику вони все одно нікому не потрібні,
		// а наступний перегляд показував би їх знову.
		if ( wp_delete_post( $p->ID, true ) ) {
			$gone++;
		}
	}
}

// Кеш слотів тримає імена інструкторів — хай перечитає.
if ( function_exists( 'fr_ap_slots_forget' ) ) {
	fr_ap_slots_forget();
}
delete_transient( 'fr_ap_users' );

WP_CLI::success( 'Вилучено: ' . $gone . ' із ' . $total );
