<?php
/**
 * Media importer.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

declare(strict_types=1);

namespace RS_CSV_Importer_Media_Addon;

use RSCSV_Import_Post_Helper;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imports the media in the post meta of each row, and replaces them with the attachment IDs.
 */
class Media_Importer {

	/**
	 * File policy.
	 *
	 * @var File_Policy
	 */
	private File_Policy $policy;

	/**
	 * Post meta of the row being imported, until its post is saved.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $pending_meta = null;

	/**
	 * Attachment IDs by the value they were imported from, so the same file is imported once per request.
	 *
	 * @var array<string, int>
	 */
	private array $attachment_ids = array();

	/**
	 * Constructor.
	 *
	 * @param File_Policy $policy File policy.
	 */
	public function __construct( File_Policy $policy ) {
		$this->policy = $policy;
	}

	/**
	 * Keeps the post meta of the row, as the post has no ID yet.
	 *
	 * Callback of the `really_simple_csv_importer_save_meta` filter.
	 *
	 * @param mixed $meta Post meta of the row.
	 *
	 * @return mixed The post meta, unchanged.
	 */
	public function remember_meta( $meta ) {
		$this->pending_meta = is_array( $meta ) ? $meta : null;

		return $meta;
	}

	/**
	 * Imports the media of the saved post.
	 *
	 * Callback of the `really_simple_csv_importer_post_saved` action. It does not
	 * run for a dry run, or when the row could not be saved.
	 *
	 * @param mixed $post The saved post.
	 */
	public function import_media( $post ): void {
		$meta               = $this->pending_meta;
		$this->pending_meta = null;

		if ( ! $post instanceof WP_Post || ! $meta || ! class_exists( RSCSV_Import_Post_Helper::class ) ) {
			return;
		}

		$helper   = RSCSV_Import_Post_Helper::getByID( $post->ID );
		$imported = false;

		foreach ( $meta as $key => $value ) {
			$attachment_id = $this->get_attachment_id( $helper, $value );
			if ( $attachment_id ) {
				$meta[ $key ] = $attachment_id;
				$imported     = true;
			}
		}

		if ( $imported ) {
			$helper->setMeta( $meta );
		}

		// The importer has already printed the errors of the row, so print those of the media.
		foreach ( $helper->getError()->get_error_messages() as $message ) {
			echo esc_html( $message ) . '<br>';
		}
	}

	/**
	 * Returns the attachment ID for a post meta value, importing its file if needed.
	 *
	 * @param RSCSV_Import_Post_Helper $helper Helper of the saved post.
	 * @param mixed                    $value  Post meta value.
	 *
	 * @return int The attachment ID, or 0 when the value is not a file to import or the import failed.
	 */
	private function get_attachment_id( RSCSV_Import_Post_Helper $helper, $value ): int {
		if ( ! is_string( $value ) || '' === $value ) {
			return 0;
		}

		// An attachment may have been deleted since it was imported.
		if ( isset( $this->attachment_ids[ $value ] ) && 'attachment' === get_post_type( $this->attachment_ids[ $value ] ) ) {
			return $this->attachment_ids[ $value ];
		}

		$attachment_id = 0;
		$url           = $this->policy->get_remote_url( $value );

		if ( null !== $url ) {
			$file = $this->download( $helper, $url );
			if ( null !== $file ) {
				$attachment_id = (int) $helper->setAttachment( $file );

				// Do not leave a download behind that did not become an attachment.
				if ( ! $attachment_id ) {
					wp_delete_file( $file );
				}
			}
		} else {
			$file = $this->policy->get_local_file( $value );
			if ( null !== $file ) {
				$attachment_id = (int) $helper->setAttachment( $file );
			}
		}

		if ( $attachment_id ) {
			$this->attachment_ids[ $value ] = $attachment_id;
		}

		return $attachment_id;
	}

	/**
	 * Downloads a file into the uploads directory, and returns its path.
	 *
	 * The download does not go through Really Simple CSV Importer, whose older
	 * versions name the file after the whole URL. WordPress names and checks it
	 * as an upload, and the file is removed again unless its final name is one
	 * that may be imported: no download may leave an executable file behind.
	 *
	 * @param RSCSV_Import_Post_Helper $helper Helper of the saved post, which collects the errors.
	 * @param string                   $url    URL the file policy allowed.
	 *
	 * @return string|null The path of the file, or null when the download failed.
	 */
	private function download( RSCSV_Import_Post_Helper $helper, string $url ): ?string {
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$temporary_file = download_url( $url );
		if ( is_wp_error( $temporary_file ) ) {
			$helper->addError( (string) $temporary_file->get_error_code(), $temporary_file->get_error_message() );

			return null;
		}

		$upload = array(
			'name'     => wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ),
			'tmp_name' => $temporary_file,
		);

		$sideloaded = wp_handle_sideload( $upload, array( 'test_form' => false ) );

		if ( ! empty( $sideloaded['error'] ) || empty( $sideloaded['file'] ) ) {
			wp_delete_file( $temporary_file );
			$helper->addError( 'media_download_failed', (string) ( $sideloaded['error'] ?? __( 'The file could not be saved.', 'rs-csv-importer-media-addon' ) ) );

			return null;
		}

		$file = (string) $sideloaded['file'];

		if ( ! $this->policy->is_allowed_type( wp_basename( $file ) ) ) {
			wp_delete_file( $file );
			$helper->addError( 'media_type_not_allowed', __( 'The file is of a type that is not imported.', 'rs-csv-importer-media-addon' ) );

			return null;
		}

		return $file;
	}
}
