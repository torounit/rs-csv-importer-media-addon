<?php
/**
 * Plugin Name:       RS CSV Importer Media Add-On
 * Plugin URI:        https://github.com/torounit/rs-csv-importer-media-addon
 * Description:       Really Simple CSV Importer Add-on. Media's URL (Images, Documents... etc) in CSV, Download Media and Convert url to attachment ID.
 * Version:           2.0.0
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

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-file-policy.php';
require_once __DIR__ . '/includes/class-media-importer.php';
require_once __DIR__ . '/includes/class-plugin.php';

add_action(
	'plugins_loaded',
	function (): void {
		( new RS_CSV_Importer_Media_Addon\Plugin() )->init();
	}
);
