<?php
/**
 * Plugin class.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

declare(strict_types=1);

namespace RS_CSV_Importer_Media_Addon;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Composition root: creates the components and registers their hooks.
 */
class Plugin {

	/**
	 * Registers the hooks of Really Simple CSV Importer.
	 */
	public function init(): void {
		$importer = new Media_Importer( new File_Policy() );

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hooks of Really Simple CSV Importer.
		add_filter( 'really_simple_csv_importer_save_meta', array( $importer, 'remember_meta' ), PHP_INT_MAX );
		add_action( 'really_simple_csv_importer_post_saved', array( $importer, 'import_media' ) );
		// phpcs:enable
	}
}
