# AGENTS.md

Add-on for [Really Simple CSV Importer](https://wordpress.org/plugins/really-simple-csv-importer/): media URLs and local paths in the post meta columns of a CSV file are imported as attachments, and replaced with the attachment IDs.

## How it works

- `rs-csv-importer-media-addon.php` hooks `really_simple_csv_importer_class`, so the importer saves each row with `RS_CSV_Importer_Media_Plus` instead of its own class. The importer creates a new instance per row.
- `includes/class-rs-csv-importer-media-plus.php` extends `RS_CSV_Importer`. After the post is saved, each meta value that is a URL or an existing path of an allowed file type becomes an attachment.
- `includes/class-rs-csv-media-cache.php` is a singleton that maps imported values to attachment IDs, so the same file is imported once per request.
- The allowed file types are those of `wp_ext2type()`, filterable with `really_simple_csv_importer_media_ext2type`.

The class names and the filter name are public API: other code may reference them.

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
