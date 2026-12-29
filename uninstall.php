<?php
/**
 * Removes the settings, on every site of a network.
 *
 * @package RssFeedTools
 */

declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_multisite() ) {
	delete_option( 'rss_feed_tools_settings' );
	return;
}

$rss_feed_tools_offset = 0;
do {
	$rss_feed_tools_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 100,
			'offset' => $rss_feed_tools_offset,
		)
	);
	foreach ( $rss_feed_tools_sites as $rss_feed_tools_site ) {
		delete_blog_option( $rss_feed_tools_site, 'rss_feed_tools_settings' );
	}
	$rss_feed_tools_offset += 100;
} while ( $rss_feed_tools_sites );
