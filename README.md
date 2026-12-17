# RS CSV Importer Media Add-On

Contributors: Toro_Unit  
Donate link: https://www.paypal.me/torounit  
Tags: importer, csv, rscsv  
Requires at least: 7.0  
Tested up to: 7.2  
Stable tag: 1.1.0  
Requires PHP: 8.2  
License: GPLv2 or later  
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Really Simple CSV Importer Add-on. Media's URL (Images, Documents... etc) in CSV, Download Media and Convert url to attachment ID.

## Description

[Really Simple CSV Importer](https://wordpress.org/plugins/really-simple-csv-importer/) Add-on.

Media's URL (Images, Documents... etc) in CSV, Download Media and Convert url to attachment ID.

GitHub: [https://github.com/torounit/rs-csv-importer-media-addon](https://github.com/torounit/rs-csv-importer-media-addon)

## Installation

1. Install and activate [Really Simple CSV Importer](https://wordpress.org/plugins/really-simple-csv-importer/).
2. Upload the plugin files to the `/wp-content/plugins/rs-csv-importer-media-addon` directory, or install the plugin through the WordPress plugins screen directly.
3. Activate the plugin through the **Plugins** screen in WordPress.

## Frequently Asked Questions

### Is it possible to change the file type that allows the upload?

Use `really_simple_csv_importer_media_ext2type` for change file extension to allowed.

```php
add_filter( 'really_simple_csv_importer_media_ext2type', 'really_simple_csv_importer_media_ext2type' );

function really_simple_csv_importer_media_ext2type( $types ) {
	return array(
		'image'       => array( 'jpg', 'jpeg', 'jpe', 'gif', 'png' ),
		'audio'       => array( 'mp3', 'ogg', 'wav', 'wma' ),
		'video'       => array( 'mov', 'mp4', 'mpeg', 'mpg', 'ogm', 'ogv', 'wmv' ),
		'document'    => array( 'doc', 'docx', 'odt', 'pages', 'pdf', 'psd' ),
		'spreadsheet' => array( 'ods', 'xls', 'xlsx' ),
		'interactive' => array( 'swf', 'key', 'ppt', 'pptx', 'odp' ),
		'text'        => array( 'asc', 'csv', 'tsv', 'txt' ),
		'archive'     => array( 'dmg', 'gz', 'rar', 'tar', 'tgz', 'zip' ),
		'code'        => array( 'css', 'htm', 'html', 'php', 'js' ),
	);
}
```

## Changelog

### Unreleased

- Fix a fatal error on import with recent versions of WordPress.
- Require WordPress 7.0 and PHP 8.2.

### 1.1.0

- Support Local File Path.
- Add Unit Test.

### 1.0.0

- First Release.
