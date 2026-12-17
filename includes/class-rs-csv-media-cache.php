<?php
/**
 * Media cache.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class RS_CSV_Media_Cache
 *
 * Media Cache Manager. Singleton.
 */
class RS_CSV_Media_Cache {

	/**
	 * The instance.
	 *
	 * @var null|RS_CSV_Media_Cache
	 */
	private static $instance = null;

	/**
	 * Attachment IDs, keyed by the hash of the imported value.
	 *
	 * @var array<string, int>
	 */
	private $media_keys = array();

	/**
	 * Constructor.
	 */
	private function __construct() {}

	/**
	 * Returns the instance.
	 *
	 * @return RS_CSV_Media_Cache
	 */
	public static function get_instance() {

		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Whether an attachment is cached for the key.
	 *
	 * @param string $key Imported value.
	 *
	 * @return bool
	 */
	public function is_cached( $key ) {
		return isset( $this->media_keys[ md5( $key ) ] );
	}

	/**
	 * Returns the attachment ID cached for the key.
	 *
	 * @param string $key Imported value.
	 *
	 * @return int
	 */
	public function get( $key ) {
		return $this->media_keys[ md5( $key ) ];
	}

	/**
	 * Caches an attachment ID for the key.
	 *
	 * @param string $key Imported value.
	 * @param int    $id  Attachment ID.
	 *
	 * @return void
	 */
	public function set( $key, $id ) {
		$this->media_keys[ md5( $key ) ] = $id;
	}
}
