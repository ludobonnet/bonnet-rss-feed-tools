# Contributing

Thank you for your help. For anything larger than a small fix, please open an issue first, so that we can agree on the idea before you write the code.

## What fits in this plugin

Bonnet RSS Feed Tools changes the feeds WordPress already has. It does not import feeds, create new ones, or contact other sites. New options must be off by default.

## Set up

You need PHP 8.1 or later, Composer, and an **empty** MySQL or MariaDB database. The tests erase its content.

```bash
composer install
bin/install-wp-tests.sh latest /tmp/bonnet-rss-feed-tools-wp
```

See the top of `bin/install-wp-tests.sh` for the database settings.

## Check your changes

```bash
WP_TESTS_DIR=/tmp/bonnet-rss-feed-tools-wp/tests composer test
composer lint
composer analyse
```

GitHub runs the same checks on PHP 8.1 to 8.5, on multisite, and with Plugin Check.

## Code

- WordPress coding standards, except for file names, which follow PSR-4.
- Strict types, and no dependency at run time.
- Sanitize on input, escape on output.
- A test for each bug fixed and each behavior added. Tests that read a feed check that it is valid XML.

## Texts and translations

Write texts in English, as full sentences, with the `bonnet-rss-feed-tools` text domain. If you add or change one, update the template with [WP-CLI](https://wp-cli.org/), then the French translation:

```bash
wp i18n make-pot . languages/bonnet-rss-feed-tools.pot --domain=bonnet-rss-feed-tools --exclude=vendor,tests,build
wp i18n update-po languages/bonnet-rss-feed-tools.pot languages/bonnet-rss-feed-tools-fr_FR.po
wp i18n make-mo languages
```

If you do not speak French, say so in your pull request and leave this file to the maintainer.
