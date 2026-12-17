<?php
/**
 * PHPUnit bootstrap file
 *
 * @package RS_CSV_Importer_Media_Addon\Tests
 */

// Require composer dependencies.
require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

// Really Simple CSV Importer only loads its classes for importers.
if ( ! defined( 'WP_LOAD_IMPORTERS' ) ) {
	define( 'WP_LOAD_IMPORTERS', true );
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );

// See temp dir.
if ( ! $_tests_dir ) {
	$_try_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
	if ( file_exists( $_try_tests_dir . '/includes/functions.php' ) ) {
		$_tests_dir = $_try_tests_dir;
	}
	unset( $_try_tests_dir );
}

// Next, try the WP_PHPUNIT composer package.
if ( ! $_tests_dir ) {
	$_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

// See if we're installed inside an existing WP dev instance.
if ( ! $_tests_dir ) {
	$_try_tests_dir = __DIR__ . '/../../../../../tests/phpunit';
	if ( file_exists( $_try_tests_dir . '/includes/functions.php' ) ) {
		$_tests_dir = $_try_tests_dir;
	}
}
// Fallback.
if ( ! $_tests_dir ) {
	$_tests_dir = '/tmp/wordpress-tests-lib';
}


if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find $_tests_dir/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function (): void {
		// The add-on extends the importer of Really Simple CSV Importer.
		$importer = WP_PLUGIN_DIR . '/really-simple-csv-importer/rs-csv-importer.php';
		if ( ! file_exists( $importer ) ) {
			echo "Could not find $importer, is Really Simple CSV Importer installed?" . PHP_EOL; // phpcs:ignore
			exit( 1 );
		}
		require $importer;

		require dirname( __DIR__, 2 ) . '/rs-csv-importer-media-addon.php';
	}
);

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';
