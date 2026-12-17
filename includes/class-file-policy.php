<?php
/**
 * File policy.
 *
 * @package RS_CSV_Importer_Media_Addon
 */

declare(strict_types=1);

namespace RS_CSV_Importer_Media_Addon;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides which values of a CSV file may be imported as media.
 *
 * A CSV file is untrusted input: it must not make the site download or expose
 * a file that could not be uploaded to the media library by hand.
 */
class File_Policy {

	/**
	 * Returns the URL to download, if the value is one of a file that may be imported.
	 *
	 * @param mixed $value Post meta value.
	 *
	 * @return string|null The URL, or null when the value is not to be downloaded.
	 */
	public function get_remote_url( $value ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['path'] ) ) {
			return null;
		}

		if ( ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) ) {
			return null;
		}

		// The file is saved under the name in the path, so the query string says nothing about its type.
		if ( ! $this->is_allowed_type( wp_basename( $parts['path'] ) ) ) {
			return null;
		}

		return $value;
	}

	/**
	 * Returns the path of the local file, if the value is one of a file that may be imported.
	 *
	 * @param mixed $value Post meta value.
	 *
	 * @return string|null The resolved path, or null when the value is not to be imported.
	 */
	public function get_local_file( $value ): ?string {
		if ( ! is_string( $value ) || '' === $value || str_contains( $value, "\0" ) ) {
			return null;
		}

		// Never hand a stream wrapper (phar://, ftp://, ...) to the filesystem functions.
		if ( wp_is_stream( $value ) || str_contains( $value, '://' ) || ! path_is_absolute( $value ) ) {
			return null;
		}

		// Checked before the filesystem is touched, so most values never reach it.
		if ( ! $this->is_allowed_type( wp_basename( $value ) ) ) {
			return null;
		}

		$file = realpath( $value );
		if ( false === $file || ! is_file( $file ) ) {
			return null;
		}

		// The value may be a symbolic link to a file of another type, or outside the uploads directory.
		if ( ! $this->is_allowed_file( $file ) ) {
			return null;
		}

		return $this->get_path_in_uploads_directory( $file );
	}

	/**
	 * Whether a file of this name may be imported.
	 *
	 * @param string $filename File name.
	 */
	public function is_allowed_type( string $filename ): bool {
		$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( '' === $extension || $this->is_executable_name( $filename ) ) {
			return false;
		}

		/**
		 * Filters the file types the add-on imports, and their extensions.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string[]> $types File types and their extensions, as wp_get_ext_types() returns them.
		 */
		$types = apply_filters( 'really_simple_csv_importer_media_ext2type', wp_get_ext_types() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hook name since 1.0.0.

		$is_listed = false;
		foreach ( (array) $types as $extensions ) {
			if ( in_array( $extension, array_map( 'strtolower', (array) $extensions ), true ) ) {
				$is_listed = true;
				break;
			}
		}

		if ( ! $is_listed ) {
			return false;
		}

		// Only what WordPress lets the current user upload, which leaves out PHP, HTML and JavaScript.
		$filetype = wp_check_filetype( $filename );

		return ! empty( $filetype['ext'] ) && ! empty( $filetype['type'] );
	}

	/**
	 * Whether a file may be imported, going by its name and by its content.
	 *
	 * The same check for a downloaded file and for a local one, and the one
	 * WordPress makes for an upload: the content has to be of the type the
	 * extension says.
	 *
	 * @param string $file Path of the file.
	 */
	public function is_allowed_file( string $file ): bool {
		$filename = wp_basename( $file );

		if ( ! $this->is_allowed_type( $filename ) ) {
			return false;
		}

		$filetype = wp_check_filetype_and_ext( $file, $filename );

		// A proper file name is one WordPress would rename the file to, as its content is of another type.
		if ( empty( $filetype['ext'] ) || empty( $filetype['type'] ) || ! empty( $filetype['proper_filename'] ) ) {
			return false;
		}

		// WordPress reads the content of an image itself, and that of other files with the fileinfo
		// extension. Without it the content cannot be checked, so the file is not imported.
		return str_starts_with( (string) $filetype['type'], 'image/' ) || extension_loaded( 'fileinfo' );
	}

	/**
	 * Whether a web server could run a file of this name as a script.
	 *
	 * Checked whatever the filters and the settings of the site allow: such a
	 * file is never imported. Every extension counts, not only the last, as a
	 * server may run `shell.php.png` as PHP, and so do dot files such as `.htaccess`.
	 *
	 * @param string $filename File name.
	 */
	private function is_executable_name( string $filename ): bool {
		if ( str_starts_with( $filename, '.' ) ) {
			return true;
		}

		return 1 === preg_match( '/\.(?:php\d*|phtml?|pht|phps|phar|pgif|shtml?|cgi|pl|py|rb|sh|asp|aspx|jsp|jspx|cfm|exe|htaccess)(?:\.|$)/i', $filename );
	}

	/**
	 * Returns the path of a file as WordPress writes it, if it is in the uploads directory of the site.
	 *
	 * A file elsewhere would become an attachment without a working URL, as
	 * attachments are registered where they are. For the same reason the path
	 * is returned under the uploads directory as WordPress names it, which is
	 * not the resolved path when that directory is a symbolic link.
	 *
	 * @param string $file Resolved path of the file.
	 *
	 * @return string|null The path, or null when the file is not in the uploads directory of the site.
	 */
	private function get_path_in_uploads_directory( string $file ): ?string {
		$upload_dir = wp_get_upload_dir();
		$directory  = realpath( $upload_dir['basedir'] );

		if ( false === $directory ) {
			return null;
		}

		$file      = wp_normalize_path( $file );
		$directory = trailingslashit( wp_normalize_path( $directory ) );

		if ( ! str_starts_with( $file, $directory ) ) {
			return null;
		}

		$relative_path = substr( $file, strlen( $directory ) );

		// The uploads directory of the main site of a network holds those of the other sites.
		if ( is_multisite() && is_main_site() && str_starts_with( strtolower( $relative_path ), 'sites/' ) ) {
			return null;
		}

		return trailingslashit( $upload_dir['basedir'] ) . $relative_path;
	}
}
