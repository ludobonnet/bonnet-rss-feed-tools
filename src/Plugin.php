<?php
/**
 * Entry point.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools;

use BonnetRssFeedTools\Admin\Page;
use BonnetRssFeedTools\Feed\Pipeline;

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
