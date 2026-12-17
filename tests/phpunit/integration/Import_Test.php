<?php
/**
 * Tests the import of a CSV file.
 *
 * @package RS_CSV_Importer_Media_Addon\Tests
 */

namespace RS_CSV_Importer_Media_Addon\Tests\Integration;

use ReflectionProperty;
use RS_CSV_Importer;
use RS_CSV_Media_Cache;
use WP_Post;
use WP_UnitTestCase;

/**
 * Tests the import of a CSV file.
 */
class Import_Test extends WP_UnitTestCase {

	private const PAGE_URL = 'https://example.com/wapuu/';
	private const PNG_URL  = 'https://example.com/wapuu/wapuu-original.png';
	private const SVG_URL  = 'https://example.com/wapuu/wapuu-original.svg';

	/**
	 * Directory of the local files and the CSV file.
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * What the importer printed, which includes its errors.
	 *
	 * @var string
	 */
	private $output = '';

	/**
	 * URLs requested during the import.
	 *
	 * @var string[]
	 */
	private $requested_urls = array();

	/**
	 * Imports the CSV file.
	 */
	public function set_up(): void {
		parent::set_up();

		// The cache is a singleton, and would return attachments of earlier tests.
		// Its class is only loaded by the first import.
		if ( class_exists( RS_CSV_Media_Cache::class, false ) ) {
			$instance = new ReflectionProperty( RS_CSV_Media_Cache::class, 'instance' );
			$instance->setAccessible( true );
			$instance->setValue( null, null );
		}

		$this->dir = get_temp_dir() . 'rs-csv-importer-media-addon-' . wp_generate_password( 8, false );
		mkdir( $this->dir );
		copy( dirname( __DIR__ ) . '/fixtures/wapuu-original.png', $this->dir . '/wapuu-original.png' );
		copy( dirname( __DIR__ ) . '/fixtures/wapuu-original.svg', $this->dir . '/wapuu-original.svg' );

		add_filter( 'pre_http_request', array( $this, 'mock_http_request' ), 10, 3 );

		// The importer saves downloads with WP_Filesystem, which is not "direct" when the
		// files of WordPress belong to another user than the one running the tests.
		add_filter( 'filesystem_method', array( $this, 'use_direct_filesystem' ) );

		$this->import_csv(
			array(
				array( 'post_type', 'post_status', 'post_title', 'url', 'png', 'local_png', 'svg', 'local_svg' ),
				array(
					'post',
					'publish',
					'wapuu',
					self::PAGE_URL,
					self::PNG_URL,
					$this->dir . '/wapuu-original.png',
					self::SVG_URL,
					$this->dir . '/wapuu-original.svg',
				),
			)
		);
	}

	/**
	 * Removes the imported files.
	 */
	public function tear_down(): void {
		$this->remove_added_uploads();
		$this->rmdir( $this->dir );
		rmdir( $this->dir );

		parent::tear_down();
	}

	/**
	 * Answers the HTTP requests of the import, so that no test depends on the network.
	 *
	 * @param false|array<string, mixed> $response    Response to return, or false.
	 * @param array<string, mixed>       $parsed_args Request arguments.
	 * @param string                     $url         Request URL.
	 *
	 * @return array<string, mixed>
	 */
	public function mock_http_request( $response, array $parsed_args, string $url ): array {
		$this->requested_urls[] = $url;

		$found = self::PNG_URL === $url;
		$body  = $found ? (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/wapuu-original.png' ) : '';

		// A streamed request, as download_url() makes, expects the body in a file.
		if ( ! empty( $parsed_args['stream'] ) && ! empty( $parsed_args['filename'] ) ) {
			file_put_contents( $parsed_args['filename'], $body );
		}

		return array(
			'headers'  => array(),
			'body'     => $body,
			'response' => array(
				'code'    => $found ? 200 : 404,
				'message' => $found ? 'OK' : 'Not Found',
			),
			'cookies'  => array(),
			'filename' => $parsed_args['filename'] ?? null,
		);
	}

	/**
	 * Makes WP_Filesystem write files directly.
	 */
	public function use_direct_filesystem(): string {
		return 'direct';
	}

	/**
	 * Imports rows as a CSV file.
	 *
	 * @param array<int, string[]> $rows Rows, the header first.
	 */
	private function import_csv( array $rows ): void {
		$file   = $this->dir . '/import.csv';
		$handle = fopen( $file, 'w' );
		foreach ( $rows as $row ) {
			fputcsv( $handle, $row, ',', '"', '\\' );
		}
		fclose( $handle );

		$importer       = new RS_CSV_Importer();
		$importer->id   = 0;
		$importer->file = $file;

		// The importer reads this field of its upload form without checking that it is set.
		$_POST['replace-by-title'] = '0';

		ob_start();
		$importer->process_posts();
		$this->output = (string) ob_get_clean();

		unset( $_POST['replace-by-title'] );
	}

	/**
	 * Describes the import, to explain a failed assertion.
	 */
	private function get_import_report(): string {
		$upload_dir = wp_upload_dir();

		return sprintf(
			"Importer output: %s\nUpload directory: %s (%s)\nUser: %d",
			wp_strip_all_tags( $this->output ),
			$upload_dir['path'],
			$upload_dir['error'] ? $upload_dir['error'] : ( wp_is_writable( $upload_dir['path'] ) ? 'writable' : 'not writable' ),
			function_exists( 'posix_geteuid' ) ? posix_geteuid() : -1
		);
	}

	/**
	 * Returns the imported post.
	 */
	private function get_imported_post(): WP_Post {
		$posts = get_posts( array( 'post_type' => 'post' ) );
		$this->assertCount( 1, $posts );

		return $posts[0];
	}

	/**
	 * A URL of an allowed file type is downloaded and replaced with the attachment ID.
	 */
	public function test_url_convert(): void {
		$post       = $this->get_imported_post();
		$attachment = get_post( (int) get_post_meta( $post->ID, 'png', true ) );

		$this->assertInstanceOf( WP_Post::class, $attachment, $this->get_import_report() );
		$this->assertSame( 'attachment', $attachment->post_type );
		$this->assertSame( 'image/png', $attachment->post_mime_type );
		$this->assertSame( $post->ID, $attachment->post_parent );
		$this->assertFileExists( (string) get_attached_file( $attachment->ID ) );
	}

	/**
	 * A local path of an allowed file type is replaced with the attachment ID.
	 */
	public function test_local_path_convert(): void {
		$post       = $this->get_imported_post();
		$attachment = get_post( (int) get_post_meta( $post->ID, 'local_png', true ) );

		$this->assertInstanceOf( WP_Post::class, $attachment, $this->get_import_report() );
		$this->assertSame( 'attachment', $attachment->post_type );
		$this->assertSame( 'image/png', $attachment->post_mime_type );
	}

	/**
	 * Other values are kept as they are.
	 */
	public function test_url_no_convert(): void {
		$post = $this->get_imported_post();

		$this->assertSame( self::PAGE_URL, get_post_meta( $post->ID, 'url', true ) );
		$this->assertSame( self::SVG_URL, get_post_meta( $post->ID, 'svg', true ) );
		$this->assertSame( $this->dir . '/wapuu-original.svg', get_post_meta( $post->ID, 'local_svg', true ) );
		$this->assertSame( array( self::PNG_URL ), $this->requested_urls );
	}
}
