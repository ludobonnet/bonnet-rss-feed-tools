#!/usr/bin/env bash
# Downloads WordPress and its test library, and writes the test configuration.
#
# Usage: bin/install-wp-tests.sh <version|latest|trunk> [target directory]
# The database must exist. Its tables are dropped at each run: never use a real one.
# Connection: DB_HOST, DB_USER, DB_PASSWORD, DB_NAME environment variables.
set -euo pipefail

version=${1:-latest}
target=${2:-${TMPDIR:-/tmp}/bonnet-rss-feed-tools-wp-${version}}

if [ "$version" = latest ]; then
	version=$(curl -fsSL https://api.wordpress.org/core/version-check/1.7/ | php -r 'echo json_decode( stream_get_contents( STDIN ) )->offers[0]->version;')
fi

if [ "$version" = trunk ]; then
	core=https://wordpress.org/nightly-builds/wordpress-latest.zip
	tests=https://github.com/WordPress/wordpress-develop/archive/refs/heads/trunk.tar.gz
else
	# "6.8" means the latest 6.8.x release.
	branch=$(echo "$version" | cut -d. -f1,2)
	core="https://github.com/WordPress/WordPress/archive/refs/heads/${branch}-branch.tar.gz"
	tests="https://github.com/WordPress/wordpress-develop/archive/refs/heads/${branch}.tar.gz"
fi

mkdir -p "$target"
if [ ! -f "$target/core/wp-settings.php" ]; then
	mkdir -p "$target/core"
	if [ "$version" = trunk ]; then
		curl -fsSL "$core" -o "$target/core.zip"
		unzip -q "$target/core.zip" -d "$target"
		mv "$target"/wordpress/* "$target/core/"
	else
		curl -fsSL "$core" | tar -xz --strip-components=1 -C "$target/core"
	fi
fi
if [ ! -f "$target/tests/includes/functions.php" ]; then
	mkdir -p "$target/develop" "$target/tests"
	curl -fsSL "$tests" | tar -xz --strip-components=1 -C "$target/develop"
	mv "$target/develop/tests/phpunit/includes" "$target/develop/tests/phpunit/data" "$target/tests/"
	rm -rf "$target/develop"
fi

cat > "$target/tests/wp-tests-config.php" <<PHP
<?php
define( 'ABSPATH', '$target/core/' );
define( 'WP_DEBUG', true );
define( 'DB_NAME', '${DB_NAME:-wordpress_test}' );
define( 'DB_USER', '${DB_USER:-root}' );
define( 'DB_PASSWORD', '${DB_PASSWORD:-root}' );
define( 'DB_HOST', '${DB_HOST:-127.0.0.1}' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
\$table_prefix = 'wptests_';
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', 'php' );
PHP

echo "Ready. Run: WP_TESTS_DIR=$target/tests composer test"
