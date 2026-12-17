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

A custom field value is imported as an attachment when it is:

- an `http://` or `https://` URL of a file, or
- the absolute path of a file in the uploads directory of the site,

and the file is of a type that WordPress allows to be uploaded to the media library. Other values are kept as they are, and so is a value whose file could not be imported.

GitHub: [https://github.com/torounit/rs-csv-importer-media-addon](https://github.com/torounit/rs-csv-importer-media-addon)

## Installation

1. Install and activate [Really Simple CSV Importer](https://wordpress.org/plugins/really-simple-csv-importer/).
2. Upload the plugin files to the `/wp-content/plugins/rs-csv-importer-media-addon` directory, or install the plugin through the WordPress plugins screen directly.
3. Activate the plugin through the **Plugins** screen in WordPress.

## Frequently Asked Questions

### Is it possible to change the file types that are imported?

Use the `really_simple_csv_importer_media_ext2type` filter to change the file extensions that are imported.

```php
add_filter(
	'really_simple_csv_importer_media_ext2type',
	function ( $types ) {
		return array(
			'image'    => array( 'jpg', 'jpeg', 'jpe', 'gif', 'png' ),
			'document' => array( 'pdf' ),
		);
	}
);
```

The filter can only narrow the file types: a file type that WordPress does not allow to be uploaded, such as PHP or HTML, is never imported. Use the `upload_mimes` filter of WordPress to allow more file types.

### Is it possible to import local files?

Yes, when the file is in the uploads directory of the site. Write its absolute path in the CSV file. The file is registered where it is.

Files in other directories are not imported, as they would become attachments without a working URL.

## Changelog

### Unreleased

- Security: only import files of a type that WordPress allows to be uploaded, and whose content is of that type.
- Security: only import local files from the uploads directory of the site, by their absolute path. Files elsewhere became attachments without a working URL. On a multisite network, the main site cannot import the files of the other sites.
- Security: only download `http://` and `https://` URLs, and never read local files through a stream wrapper.
- Security: never import a PHP file or another script, whatever the site allows, also with an older version of Really Simple CSV Importer.
- Keep the value, instead of replacing it with `0`, when its file could not be imported.
- The file type of a URL is that of its path, so a URL with a query string is imported.
- Fix a fatal error on import with recent versions of WordPress.
- Fix an error on PHP 8 when a custom field value is not a string.
- Work through the hooks of Really Simple CSV Importer, which leaves the `really_simple_csv_importer_class` filter to other add-ons. The `RS_CSV_Importer_Media_Plus` and `RS_CSV_Media_Cache` classes are removed.
- Require WordPress 7.0, PHP 8.2 and Really Simple CSV Importer 1.3.1.

### 1.1.0

- Support Local File Path.
- Add Unit Test.

### 1.0.0

- First Release.
