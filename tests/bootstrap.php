<?php
/**
 * PHPUnit bootstrap: loads WordPress, then the plugin.
 *
 * @package RssFeedTools
 */

declare( strict_types=1 );

$rss_feed_tools_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $rss_feed_tools_tests_dir || ! is_readable( $rss_feed_tools_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Set WP_TESTS_DIR. See bin/install-wp-tests.sh.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );

require_once $rss_feed_tools_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require dirname( __DIR__ ) . '/rss-feed-tools.php';
	}
);

require $rss_feed_tools_tests_dir . '/includes/bootstrap.php';
