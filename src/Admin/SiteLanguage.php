<?php
/**
 * Language of the site.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Admin;

/**
 * Feeds use the language of the site, screens the language of each user.
 */
final class SiteLanguage {

	/**
	 * Runs a callback in the language of the site.
	 *
	 * @template T
	 * @param callable(): T $callback Code that returns text shown in the feed.
	 * @return T
	 */
	public static function run( callable $callback ): mixed {
		$switched = switch_to_locale( get_locale() );
		try {
			return $callback();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}
}
