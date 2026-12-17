<?php
/**
 * Stubs for Really Simple CSV Importer, which is not a Composer dependency.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

class RS_CSV_Importer extends WP_Importer {

	/** @var int */
	public $id;

	/** @var string */
	public $file;

	/**
	 * @param array<string, mixed> $post
	 * @param array<string, mixed> $meta
	 * @param array<string, mixed> $terms
	 * @param string               $thumbnail
	 * @param bool                 $is_update
	 *
	 * @return RSCSV_Import_Post_Helper
	 */
	public function save_post( $post, $meta, $terms, $thumbnail, $is_update ) {}

	/**
	 * @return void|false
	 */
	public function process_posts() {}
}

class RSCSV_Import_Post_Helper {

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
	 * @param string               $url
	 * @param array<string, mixed> $args
	 *
	 * @return string
	 */
	public function remoteGet( $url, $args = array() ) {}
}
