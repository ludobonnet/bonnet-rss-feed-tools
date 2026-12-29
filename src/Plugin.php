<?php
/**
 * Entry point.
 *
 * @package RssFeedTools
 */

declare( strict_types=1 );

namespace RssFeedTools;

use RssFeedTools\Admin\Page;
use RssFeedTools\Feed\Pipeline;

/**
 * Connects each part of the plugin to WordPress.
 */
final class Plugin {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function boot(): void {
		( new Pipeline( Settings::load() ) )->register();

		if ( is_admin() ) {
			( new Page() )->register();
		}
	}
}
