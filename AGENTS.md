# AGENTS.md

Add-on for [Really Simple CSV Importer](https://wordpress.org/plugins/really-simple-csv-importer/): media URLs and local paths in the post meta columns of a CSV file are imported as attachments, and replaced with the attachment IDs.

## How it works

The add-on works through the hooks of Really Simple CSV Importer, and calls its `RSCSV_Import_Post_Helper` to download files and create attachments. It does not replace the importer class (`really_simple_csv_importer_class`), which only one plugin can do.

- `rs-csv-importer-media-addon.php` loads the classes and runs `Plugin::init()` on `plugins_loaded`.
- `includes/class-plugin.php` is the composition root: it creates the components and registers the hooks.
- `includes/class-media-importer.php` keeps the post meta of a row on `really_simple_csv_importer_save_meta` (the post has no ID yet), and imports its media on `really_simple_csv_importer_post_saved`. The latter does not fire for a dry run or a row with errors. Imported values are cached per request, so the same file is imported once.
- `includes/class-file-policy.php` decides which values may be imported. All security rules live here.

## Security

A CSV file is untrusted input, also when an administrator uploads it: it often comes from someone else, and on multisite a site administrator is not a super admin. It must not make the site download or expose a file that could not be uploaded to the media library by hand.

- File types: listed by `really_simple_csv_importer_media_ext2type` **and** allowed by WordPress for upload (`wp_check_filetype()`). The filter can only narrow them. The content is checked too, with `wp_check_filetype_and_ext()` as for an upload, in the same way for a downloaded file and a local one (`File_Policy::is_allowed_file()`). When in doubt the file is not imported: content of another type is refused rather than renamed, the check also applies to users with `unfiltered_upload`, and a file that is not an image is refused when the fileinfo extension is missing, as its content cannot be read.
- URLs: `http` and `https` only, and the file type is that of the path. The add-on downloads with `download_url()`, which refuses internal addresses, and saves the file with `wp_handle_sideload()`, so its name never comes from the query string. It does not use `remoteGet()` of Really Simple CSV Importer, whose older versions name the file after the whole URL.
- Executable files: a file whose name has a script extension anywhere (`shell.php`, `shell.php.png`, `.htaccess`) is never imported, whatever the filters and `upload_mimes` allow. A downloaded file is checked again under its final name, and removed if it fails.
- Local files: absolute paths only, never a stream wrapper, resolved with `realpath()` and inside the uploads directory of the site, which on the main site of a network leaves out `sites/` (the uploads of the other sites). The path handed to WordPress is the one under the uploads directory as WordPress names it, so a symlinked uploads directory works. Attachments are registered where the file is, so a file elsewhere would have no working URL. The file type is checked before the filesystem is touched.
- A value that is not imported, or whose import fails, is kept as it is.

Add a test to `tests/phpunit/integration/Import_Test.php` for every change to these rules.

The filter name is public API: other code may reference it.

## Commands

```bash
composer install          # Install PHP dependencies
pnpm install              # Install wp-env and the formatters
composer lint             # Run PHPCS (uses phpcs.xml.dist)
composer format           # Auto-fix with PHPCBF
composer phpstan          # Run PHPStan (uses phpstan.neon.dist)
pnpm run test:php         # Run PHPUnit tests on wp-env
pnpm run format           # Format JSON and YAML files
pnpm run plugin-check     # Run Plugin Check on wp-env
```

## Tests

`tests/phpunit/integration` runs against WordPress with Really Simple CSV Importer installed (wp-env installs it, see `.wp-env.test.json`). It is listed before the add-on there, since wp-env activates the plugins in order and the add-on requires it. HTTP requests are answered by a `pre_http_request` filter: tests must not depend on the network.

Really Simple CSV Importer is not a Composer dependency, so PHPStan reads the signatures the add-on uses from `tests/phpstan/stubs/really-simple-csv-importer.php`.

## Coding Standards

Follows WordPress Coding Standards (see `phpcs.xml.dist`).
