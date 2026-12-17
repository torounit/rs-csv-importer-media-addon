<?php
/**
 * Stubs for Really Simple CSV Importer, which is not a Composer dependency.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

class RSCSV_Import_Post_Helper {

	/**
	 * @param int $post_id
	 *
	 * @return RSCSV_Import_Post_Helper
	 */
	public static function getByID( $post_id ) {}

	/**
	 * @return WP_Error
	 */
	public function getError() {}

	/**
	 * @param array<string, mixed> $data
	 *
	 * @return void
	 */
	public function setMeta( $data ) {}

	/**
	 * @param string               $file
	 * @param array<string, mixed> $data
	 *
	 * @return int
	 */
	public function setAttachment( $file, $data = array() ) {}

	/**
	 * @param string|int $code
	 * @param string     $message
	 * @param mixed      $data
	 *
	 * @return void
	 */
	public function addError( $code, $message, $data = '' ) {}
}
