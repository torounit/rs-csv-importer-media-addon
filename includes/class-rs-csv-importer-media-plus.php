<?php
/**
 * Importer class.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class RS_CSV_Importer_Media_Plus
 *
 * @uses RS_CSV_Importer
 */
class RS_CSV_Importer_Media_Plus extends RS_CSV_Importer {

	/**
	 * Media cache.
	 *
	 * @var RS_CSV_Media_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// WP_Importer has no constructor in recent versions of WordPress.
		if ( method_exists( parent::class, '__construct' ) ) {
			parent::__construct();
		}

		add_filter( 'ext2type', array( $this, 'ext2type' ) );

		$this->cache = RS_CSV_Media_Cache::get_instance();
	}

	/**
	 * Insert post and postmeta using `RSCSV_Import_Post_Helper` class.
	 *
	 * @param array<string, mixed> $post      Post data.
	 * @param array<string, mixed> $meta      Post meta.
	 * @param array<string, mixed> $terms     Terms.
	 * @param string               $thumbnail The uri or path of thumbnail image.
	 * @param bool                 $is_update Whether the post is updated.
	 *
	 * @return RSCSV_Import_Post_Helper
	 */
	public function save_post( $post, $meta, $terms, $thumbnail, $is_update ) {

		$h = parent::save_post( $post, $meta, $terms, $thumbnail, $is_update );

		$meta = $this->migrate_meta_to_media( $h, $meta );
		$h->setMeta( $meta );

		return $h;
	}

	/**
	 * Allowed File Types.
	 *
	 * ```
	 * array(
	 *    'image'       => array( 'jpg', 'jpeg', 'jpe',  'gif',  'png',  'bmp',   'tif',  'tiff', 'ico' ),
	 *    'audio'       => array( 'aac', 'ac3',  'aif',  'aiff', 'm3a',  'm4a',   'm4b',  'mka',  'mp1',  'mp2',  'mp3', 'ogg', 'oga', 'ram', 'wav', 'wma' ),
	 *    'video'       => array( '3g2',  '3gp', '3gpp', 'asf', 'avi',  'divx', 'dv',   'flv',  'm4v',   'mkv',  'mov',  'mp4',  'mpeg', 'mpg', 'mpv', 'ogm', 'ogv', 'qt',  'rm', 'vob', 'wmv' ),
	 *    'document'    => array( 'doc', 'docx', 'docm', 'dotm', 'odt',  'pages', 'pdf',  'xps',  'oxps', 'rtf',  'wp', 'wpd', 'psd' ),
	 *    'spreadsheet' => array( 'numbers',     'ods',  'xls',  'xlsx', 'xlsm',  'xlsb' ),
	 *    'interactive' => array( 'swf', 'key',  'ppt',  'pptx', 'pptm', 'pps',   'ppsx', 'ppsm', 'sldx', 'sldm', 'odp' ),
	 *    'text'        => array( 'asc', 'csv',  'tsv',  'txt' ),
	 *    'archive'     => array( 'bz2', 'cab',  'dmg',  'gz',   'rar',  'sea',   'sit',  'sqx',  'tar',  'tgz',  'zip', '7z' ),
	 *    'code'        => array( 'css', 'htm',  'html', 'php',  'js' ),
	 * );
	 * ```
	 *
	 * @param array<string, string[]> $types File types and their extensions.
	 *
	 * @return array<string, string[]>
	 */
	public function ext2type( array $types ) {
		return apply_filters( 'really_simple_csv_importer_media_ext2type', $types ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hook name since 1.0.0.
	}

	/**
	 * Converts the media URLs and paths in the post meta to attachment IDs.
	 *
	 * @param RSCSV_Import_Post_Helper $h    Post helper.
	 * @param array<string, mixed>     $meta Post meta.
	 *
	 * @return array<string, mixed>
	 */
	public function migrate_meta_to_media( RSCSV_Import_Post_Helper $h, $meta ) {

		foreach ( $meta as $key => $value ) {

			// Reuse the attachment for a value that was already imported.
			if ( $this->cache->is_cached( $value ) ) {
				$meta[ $key ] = $this->cache->get( $value );
			} elseif ( $this->is_media_uri( $value ) ) {
				$file         = $h->remoteGet( $value );
				$attachment   = $h->setAttachment( $file );
				$meta[ $key ] = $attachment;
				$this->cache->set( $value, $attachment );
			} elseif ( file_exists( $value ) && $this->is_valid_type( $value ) ) {
				$attachment   = $h->setAttachment( $value );
				$meta[ $key ] = $attachment;
				$this->cache->set( $value, $attachment );
			}
		}

		return $meta;
	}

	/**
	 * Whether the value is a URL of an allowed file type.
	 *
	 * @param mixed $value Post meta value.
	 *
	 * @return bool
	 */
	public function is_media_uri( $value ) {
		if ( ! is_string( $value ) ) {
			return false;
		}

		if ( wp_parse_url( $value, PHP_URL_SCHEME ) ) {
			return $this->is_valid_type( $value );
		}
		return false;
	}

	/**
	 * Whether the extension of the path is an allowed file type.
	 *
	 * @param string $path File path or URL.
	 *
	 * @return bool
	 */
	public function is_valid_type( $path ) {
		$path_arr = explode( '.', $path );
		$ext      = array_pop( $path_arr );
		if ( wp_ext2type( $ext ) ) {
			return true;
		}
		return false;
	}
}
