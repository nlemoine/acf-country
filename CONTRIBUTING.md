# Contributing

## Requirements

- PHP 8.4+ (development only, the plugin itself supports PHP 8.2+)
- [Composer](https://getcomposer.org/)
- Node.js with [Corepack](https://github.com/nodejs/corepack) enabled, which provides the pnpm version pinned in `package.json`

## Setup

Clone the repository

```bash
git clone git@github.com:nlemoine/acf-country.git
```

Install dependencies

```bash
composer install
pnpm install
```

## Development

Watch assets

```bash
pnpm start
```

Build for production/release (built assets in `assets/dist` are committed)

```bash
pnpm build
```

## Tests

Tests use [Mantle Testkit](https://mantle.alley.com/docs/testing) and run against WordPress and ACF with SQLite, so no database is needed. WordPress is downloaded to `tmp/` on the first run. Each integration runs in its own PHP process, so the plugins it loads cannot affect the other tests: `composer test:core` runs the `unit` and `core` suites with ACF only, `composer test:wpgraphql` and `composer test:admin-columns` load their plugin (the bootstrap reads `ACF_COUNTRY_TEST_INTEGRATION`), and `composer test` runs all three. `composer test:coverage` covers the core run only. The `unit` suite needs no database fixtures but still runs with the WordPress test bootstrap, so WordPress functions such as `add_filter` are available.

```bash
composer test
```

Tests of ACF PRO fields (repeater rows in WPGraphQL) are skipped with the free ACF. ACF PRO comes from the [WP Engine Composer repository](https://www.advancedcustomfields.com/resources/installing-acf-pro-with-composer/), declared in `composer.json` but not required, so installs without a license keep working. With a license, add your credentials to `COMPOSER_AUTH` (or an `auth.json` file, ignored by Git), install ACF PRO without committing the change, and run the tests with it:

```bash
export COMPOSER_AUTH='{"http-basic": {"connect.advancedcustomfields.com": {"username": "<license key>", "password": "<site URL>"}}}'
composer require --dev --no-update wpengine/advanced-custom-fields-pro:^6 && composer update wpengine/advanced-custom-fields-pro
composer test:acf-pro
```

In CI, the "Tests (ACF PRO)" job does the same when the `COMPOSER_AUTH` secret is set, and is skipped otherwise.

## Coding standards

PHP code follows the [Syde](https://github.com/inpsyde/phpcs) coding standards. PHPCompatibility also checks that the plugin runs on PHP 8.2.

```bash
composer cs      # check
composer cs:fix  # fix what can be fixed automatically
```

## Country data

Country names in `data/` are generated from [Unicode CLDR](https://cldr.unicode.org/) through [symfony/intl](https://github.com/symfony/intl). They are not regenerated automatically on `composer install` or `composer update`. To regenerate or check them:

```bash
composer sync-country-data
php bin/sync-country-data.php --check
```

Commit the changes in `data/` along with any `symfony/intl` update. CI fails when `data/` is out of date.

## Translations

After changing translatable strings, regenerate the POT file:

```bash
composer i18n:pot
```

## Commits

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/). [Release Please](https://github.com/googleapis/release-please) uses them to generate the changelog and releases, so use `feat:` and `fix:` for user-facing changes.
