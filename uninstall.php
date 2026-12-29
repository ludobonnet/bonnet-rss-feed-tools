<?php
/**
 * Removes the settings, on every site of a network.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_multisite() ) {
	delete_option( 'beanie_rss_feed_tools_settings' );
	return;
}

$beanie_rss_feed_tools_offset = 0;
do {
	$beanie_rss_feed_tools_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 100,
			'offset' => $beanie_rss_feed_tools_offset,
		)
	);
	foreach ( $beanie_rss_feed_tools_sites as $beanie_rss_feed_tools_site ) {
		delete_blog_option( $beanie_rss_feed_tools_site, 'beanie_rss_feed_tools_settings' );
	}
	$beanie_rss_feed_tools_offset += 100;
} while ( $beanie_rss_feed_tools_sites );
