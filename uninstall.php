<?php
/**
 * Removes the settings, on every site of a network.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_multisite() ) {
	delete_option( 'bonnet_rss_feed_tools_settings' );
	return;
}

$bonnet_rss_feed_tools_offset = 0;
do {
	$bonnet_rss_feed_tools_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 100,
			'offset' => $bonnet_rss_feed_tools_offset,
		)
	);
	foreach ( $bonnet_rss_feed_tools_sites as $bonnet_rss_feed_tools_site ) {
		delete_blog_option( $bonnet_rss_feed_tools_site, 'bonnet_rss_feed_tools_settings' );
	}
	$bonnet_rss_feed_tools_offset += 100;
} while ( $bonnet_rss_feed_tools_sites );
