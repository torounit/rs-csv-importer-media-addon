<?php
/**
 * Tests the import of a CSV file.
 *
 * @package RS_CSV_Importer_Media_Addon\Tests
 */

namespace RS_CSV_Importer_Media_Addon\Tests\Integration;

use RS_CSV_Importer;
use WP_Post;
use WP_UnitTestCase;

/**
 * Tests the import of a CSV file.
 */
class Import_Test extends WP_UnitTestCase {

	private const PAGE_URL    = 'https://example.com/wapuu/';
	private const PNG_URL     = 'https://example.com/wapuu/wapuu-original.png';
	private const SVG_URL     = 'https://example.com/wapuu/wapuu-original.svg';
	private const PHP_URL     = 'https://example.com/wapuu/shell.php';
	private const MISSING_URL = 'https://example.com/wapuu/missing.png';

	/**
	 * Directory outside the uploads directory, for the CSV file and local files.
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
	 * Prepares the directories and the HTTP mock.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->dir = get_temp_dir() . 'rs-csv-importer-media-addon-' . wp_generate_password( 8, false );
		mkdir( $this->dir );

		add_filter( 'pre_http_request', array( $this, 'mock_http_request' ), 10, 3 );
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

		$found = in_array( strtok( $url, '?' ), array( self::PNG_URL, self::PHP_URL ), true );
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
	 * Copies a fixture, and returns the path of the copy.
	 *
	 * @param string $fixture   File name of the fixture.
	 * @param string $directory Directory to copy it to.
	 * @param string $name      File name of the copy. Defaults to the name of the fixture.
	 */
	private function copy_fixture( string $fixture, string $directory, string $name = '' ): string {
		$path = trailingslashit( $directory ) . ( $name ? $name : $fixture );
		copy( dirname( __DIR__ ) . '/fixtures/' . $fixture, $path );

		return $path;
	}

	/**
	 * Copies a fixture into the uploads directory, the only place local files are imported from.
	 *
	 * @param string $fixture File name of the fixture.
	 */
	private function copy_fixture_to_uploads( string $fixture ): string {
		$upload_dir = wp_upload_dir();

		return $this->copy_fixture( $fixture, $upload_dir['path'], 'local-' . $fixture );
	}

	/**
	 * Imports posts with the given post meta, one post per row.
	 *
	 * @param array<int, array<string, string>> $rows Post meta of each post, with the same keys.
	 *
	 * @return WP_Post[] The imported posts, in the order of the rows.
	 */
	private function import( array $rows ): array {
		$file   = $this->dir . '/import.csv';
		$handle = fopen( $file, 'w' );

		fputcsv( $handle, array_merge( array( 'post_type', 'post_status', 'post_title' ), array_keys( $rows[0] ) ), ',', '"', '\\' );
		foreach ( $rows as $index => $row ) {
			fputcsv( $handle, array_merge( array( 'post', 'publish', 'Post ' . $index ), array_values( $row ) ), ',', '"', '\\' );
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

		$posts = get_posts(
			array(
				'post_type' => 'post',
				'orderby'   => 'ID',
				'order'     => 'ASC',
			)
		);
		$this->assertCount( count( $rows ), $posts, $this->output );

		return $posts;
	}

	/**
	 * Asserts that a post meta value is the ID of an attachment, and returns the attachment.
	 *
	 * @param WP_Post $post Imported post.
	 * @param string  $key  Post meta key.
	 */
	private function assert_attachment( WP_Post $post, string $key ): WP_Post {
		$attachment = get_post( (int) get_post_meta( $post->ID, $key, true ) );

		$this->assertInstanceOf( WP_Post::class, $attachment, wp_strip_all_tags( $this->output ) );
		$this->assertSame( 'attachment', $attachment->post_type );
		$this->assertSame( 'image/png', $attachment->post_mime_type );

		return $attachment;
	}

	/**
	 * The add-on works through the hooks of the importer, and leaves its class alone.
	 */
	public function test_importer_class_is_not_replaced(): void {
		$this->assertNull( apply_filters( 'really_simple_csv_importer_class', null ) );
	}

	/**
	 * A URL of an allowed file type is downloaded and replaced with the attachment ID.
	 */
	public function test_url_is_converted(): void {
		list( $post ) = $this->import( array( array( 'png' => self::PNG_URL ) ) );

		$attachment = $this->assert_attachment( $post, 'png' );

		$this->assertSame( $post->ID, $attachment->post_parent );
		$this->assertFileExists( (string) get_attached_file( $attachment->ID ) );
		$this->assertSame( array( self::PNG_URL ), $this->requested_urls );
	}

	/**
	 * The file type of a URL is that of its path, whatever its query string.
	 */
	public function test_url_with_query_string_is_converted(): void {
		list( $post ) = $this->import( array( array( 'png' => self::PNG_URL . '?v=1.php' ) ) );

		$this->assert_attachment( $post, 'png' );
	}

	/**
	 * The same value is imported once, also across rows.
	 */
	public function test_same_url_is_imported_once(): void {
		$row = array(
			'first'  => self::PNG_URL,
			'second' => self::PNG_URL,
		);

		$posts = $this->import( array( $row, $row ) );

		$attachment_id = (int) get_post_meta( $posts[0]->ID, 'first', true );

		$this->assert_attachment( $posts[0], 'first' );
		$this->assertSame( $attachment_id, (int) get_post_meta( $posts[0]->ID, 'second', true ) );
		$this->assertSame( $attachment_id, (int) get_post_meta( $posts[1]->ID, 'first', true ) );
		$this->assertSame( array( self::PNG_URL ), $this->requested_urls );
	}

	/**
	 * A local file in the uploads directory is replaced with the attachment ID.
	 */
	public function test_local_file_in_uploads_is_converted(): void {
		$path = $this->copy_fixture_to_uploads( 'wapuu-original.png' );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$this->assert_attachment( $post, 'png' );
	}

	/**
	 * A local file outside the uploads directory is left alone.
	 */
	public function test_local_file_outside_uploads_is_kept(): void {
		$path = $this->copy_fixture( 'wapuu-original.png', $this->dir );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$this->assertSame( $path, get_post_meta( $post->ID, 'png', true ) );
	}

	/**
	 * The uploads directory cannot be left with "..".
	 */
	public function test_local_file_reached_through_uploads_is_kept(): void {
		$upload_dir = wp_upload_dir();
		$real_path  = $this->copy_fixture( 'wapuu-original.png', $this->dir );
		$path       = $upload_dir['path'] . '/' . str_repeat( '../', substr_count( $upload_dir['path'], '/' ) ) . ltrim( $real_path, '/' );

		$this->assertFileExists( $path );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$this->assertSame( $path, get_post_meta( $post->ID, 'png', true ) );
	}

	/**
	 * When the uploads directory is a symbolic link, the attachment is still
	 * registered with a path relative to it, so that it has a working URL.
	 */
	public function test_local_file_in_symlinked_uploads_is_converted(): void {
		$real = $this->dir . '/real-uploads';
		$link = $this->dir . '/uploads';
		mkdir( $real );
		symlink( $real, $link );

		$filter = function ( array $upload_dir ) use ( $link ): array {
			$upload_dir['basedir'] = $link;
			$upload_dir['path']    = $link;
			$upload_dir['baseurl'] = 'https://example.org/uploads';
			$upload_dir['url']     = 'https://example.org/uploads';

			return $upload_dir;
		};
		add_filter( 'upload_dir', $filter );

		$path = $this->copy_fixture( 'wapuu-original.png', $link );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$attachment = $this->assert_attachment( $post, 'png' );

		$this->assertSame( 'wapuu-original.png', get_post_meta( $attachment->ID, '_wp_attached_file', true ) );
		$this->assertSame( 'https://example.org/uploads/wapuu-original.png', wp_get_attachment_url( $attachment->ID ) );

		// Before the filter goes, so the files are removed from the right directory.
		wp_delete_attachment( $attachment->ID, true );
		remove_filter( 'upload_dir', $filter );
		unlink( $link );
		$this->rmdir( $real );
		rmdir( $real );
	}

	/**
	 * On the main site of a network, the files of the other sites are in its
	 * uploads directory, and are not its own.
	 *
	 * @group ms-required
	 */
	public function test_local_file_of_another_site_is_kept(): void {
		if ( ! is_multisite() || ! is_main_site() ) {
			$this->markTestSkipped( 'Needs the main site of a multisite network.' );
		}

		$directory = wp_get_upload_dir()['basedir'] . '/sites/2';
		wp_mkdir_p( $directory );
		$path = $this->copy_fixture( 'wapuu-original.png', $directory );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$this->assertSame( $path, get_post_meta( $post->ID, 'png', true ) );

		unlink( $path );
	}

	/**
	 * A local file whose content is not of the type its extension says is left
	 * alone, as an upload of it would be refused.
	 */
	public function test_local_file_with_other_content_is_kept(): void {
		$path  = $this->copy_fixture( 'wapuu-original.svg', wp_upload_dir()['path'], 'local-not-an-image.png' );
		$image = $this->copy_fixture_to_uploads( 'wapuu-original.png' );

		$policy = new \RS_CSV_Importer_Media_Addon\File_Policy();
		$this->assertFalse( $policy->is_allowed_file( $path ) );
		$this->assertTrue( $policy->is_allowed_file( $image ) );

		list( $post ) = $this->import( array( array( 'png' => $path ) ) );

		$this->assertSame( $path, get_post_meta( $post->ID, 'png', true ) );
		$this->assertCount( 0, get_posts( array( 'post_type' => 'attachment' ) ) );
	}

	/**
	 * Stream wrappers and relative paths are never treated as local files.
	 */
	public function test_stream_wrappers_are_kept(): void {
		$path   = $this->copy_fixture_to_uploads( 'wapuu-original.png' );
		$values = array(
			'file'     => 'file://' . $path,
			'phar'     => 'phar://' . $path . '/image.png',
			'ftp'      => 'ftp://example.com/wapuu-original.png',
			'relative' => 'wapuu-original.png',
		);

		list( $post ) = $this->import( array( $values ) );

		foreach ( $values as $key => $value ) {
			$this->assertSame( $value, get_post_meta( $post->ID, $key, true ), $key );
		}
		$this->assertSame( array(), $this->requested_urls );
	}

	/**
	 * Values that are not files of an allowed type are kept, without a request.
	 */
	public function test_other_values_are_kept(): void {
		$values = array(
			'url'       => self::PAGE_URL,
			'svg'       => self::SVG_URL,
			'local_svg' => $this->copy_fixture_to_uploads( 'wapuu-original.svg' ),
			'text'      => 'wapuu-original.png is a file name',
		);

		list( $post ) = $this->import( array( $values ) );

		foreach ( $values as $key => $value ) {
			$this->assertSame( $value, get_post_meta( $post->ID, $key, true ), $key );
		}
		$this->assertSame( array(), $this->requested_urls );
	}

	/**
	 * A file type WordPress does not let users upload is never downloaded, even
	 * when the filter of the add-on lists it.
	 */
	public function test_disallowed_file_type_is_not_downloaded(): void {
		$local = $this->copy_fixture( 'wapuu-original.png', wp_upload_dir()['path'], 'local-shell.php' );

		list( $post ) = $this->import(
			array(
				array(
					'php'       => self::PHP_URL,
					'local_php' => $local,
				),
			)
		);

		$this->assertSame( self::PHP_URL, get_post_meta( $post->ID, 'php', true ) );
		$this->assertSame( $local, get_post_meta( $post->ID, 'local_php', true ) );
		$this->assertSame( array(), $this->requested_urls );
		$this->assertFileDoesNotExist( wp_upload_dir()['path'] . '/shell.php' );
		$this->assertCount( 0, get_posts( array( 'post_type' => 'attachment' ) ) );
	}

	/**
	 * A PHP file is never imported, even when the site is set up to allow its
	 * type, and neither is a file with a PHP extension before its last one.
	 */
	public function test_php_is_never_imported(): void {
		add_filter(
			'upload_mimes',
			function ( array $mimes ): array {
				$mimes['php'] = 'text/plain';

				return $mimes;
			}
		);

		$double_url = 'https://example.com/wapuu/shell.php.png';
		$local      = $this->copy_fixture( 'wapuu-original.png', wp_upload_dir()['path'], 'local-shell.php' );
		$double     = $this->copy_fixture( 'wapuu-original.png', wp_upload_dir()['path'], 'local-shell.php.png' );

		list( $post ) = $this->import(
			array(
				array(
					'php'          => self::PHP_URL,
					'double'       => $double_url,
					'local_php'    => $local,
					'local_double' => $double,
				),
			)
		);

		$this->assertSame( self::PHP_URL, get_post_meta( $post->ID, 'php', true ) );
		$this->assertSame( $double_url, get_post_meta( $post->ID, 'double', true ) );
		$this->assertSame( $local, get_post_meta( $post->ID, 'local_php', true ) );
		$this->assertSame( $double, get_post_meta( $post->ID, 'local_double', true ) );
		$this->assertSame( array(), $this->requested_urls );
		$this->assertCount( 0, get_posts( array( 'post_type' => 'attachment' ) ) );
	}

	/**
	 * The query string of a URL never becomes part of the name of the downloaded
	 * file, whatever the version of Really Simple CSV Importer.
	 */
	public function test_query_string_is_not_in_the_file_name(): void {
		list( $post ) = $this->import( array( array( 'png' => self::PNG_URL . '?x=.php' ) ) );

		$file = (string) get_attached_file( $this->assert_attachment( $post, 'png' )->ID );

		$this->assertStringEndsWith( '.png', $file );
		$this->assertSame( array(), glob( wp_upload_dir()['path'] . '/*.php' ) );
	}

	/**
	 * The file types can be narrowed with the filter of the add-on.
	 */
	public function test_file_types_can_be_filtered(): void {
		add_filter(
			'really_simple_csv_importer_media_ext2type',
			function (): array {
				return array( 'image' => array( 'jpg' ) );
			}
		);

		list( $post ) = $this->import( array( array( 'png' => self::PNG_URL ) ) );

		$this->assertSame( self::PNG_URL, get_post_meta( $post->ID, 'png', true ) );
		$this->assertSame( array(), $this->requested_urls );
	}

	/**
	 * A failed download keeps the value and reports the error, and is not cached.
	 */
	public function test_failed_download_keeps_the_value(): void {
		$row = array( 'png' => self::MISSING_URL );

		$posts = $this->import( array( $row, $row ) );

		$this->assertSame( self::MISSING_URL, get_post_meta( $posts[0]->ID, 'png', true ) );
		$this->assertSame( self::MISSING_URL, get_post_meta( $posts[1]->ID, 'png', true ) );
		$this->assertSame( array( self::MISSING_URL, self::MISSING_URL ), $this->requested_urls );
		$this->assertStringContainsString( 'Not Found', $this->output );
		$this->assertCount( 0, get_posts( array( 'post_type' => 'attachment' ) ) );
	}

	/**
	 * Nothing is downloaded for a dry run.
	 */
	public function test_dry_run_downloads_nothing(): void {
		add_filter( 'really_simple_csv_importer_dry_run', '__return_true' );

		$file   = $this->dir . '/import.csv';
		$handle = fopen( $file, 'w' );
		fputcsv( $handle, array( 'post_type', 'post_status', 'post_title', 'png' ), ',', '"', '\\' );
		fputcsv( $handle, array( 'post', 'publish', 'Post', self::PNG_URL ), ',', '"', '\\' );
		fclose( $handle );

		$importer       = new RS_CSV_Importer();
		$importer->id   = 0;
		$importer->file = $file;

		$_POST['replace-by-title'] = '0';
		ob_start();
		$importer->process_posts();
		ob_end_clean();
		unset( $_POST['replace-by-title'] );

		$this->assertSame( array(), $this->requested_urls );
		$this->assertCount( 0, get_posts( array( 'post_type' => 'post' ) ) );
	}
}
