<?php
/**
 * Plugin Name:       RS CSV Importer Media Add-On
 * Plugin URI:        https://github.com/torounit/rs-csv-importer-media-addon
 * Description:       Really Simple CSV Importer Add-on. Media's URL (Images, Documents... etc) in CSV, Download Media and Convert url to attachment ID.
 * Version:           1.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.2
 * Requires Plugins:  really-simple-csv-importer
 * Author:            Toro_Unit
 * Author URI:        https://torounit.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rs-csv-importer-media-addon
 *
 * @package RS_CSV_Importer_Media_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'really_simple_csv_importer_class', 'really_simple_csv_importer_class' );

/**
 * Replaces the importer class of Really Simple CSV Importer.
 *
 * @param string|null $importer_class The importer class name.
 *
 * @return string|null
 */
function really_simple_csv_importer_class( $importer_class ) {

	if ( ! class_exists( 'RS_CSV_Importer' ) ) {
		return $importer_class;
	}

	require_once __DIR__ . '/includes/class-rs-csv-importer-media-plus.php';
	require_once __DIR__ . '/includes/class-rs-csv-media-cache.php';

	return 'RS_CSV_Importer_Media_Plus';
}
