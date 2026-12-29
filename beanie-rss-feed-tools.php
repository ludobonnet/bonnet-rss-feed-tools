<?php
/**
 * Plugin Name:       Beanie RSS Feed Tools
 * Plugin URI:        https://github.com/ludobonnet/beanie-rss-feed-tools
 * Description:       Shorten the posts in your RSS feed, add featured images and sign them with a link to your site.
 * Version:           1.0.1
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            Ludo Bonnet
 * Author URI:        https://bonnet.pro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beanie-rss-feed-tools
 * Domain Path:       /languages
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools;

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		if ( ! str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
