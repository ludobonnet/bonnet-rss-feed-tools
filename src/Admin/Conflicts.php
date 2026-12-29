<?php
/**
 * Conflicts with other plugins.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools\Admin;

/**
 * Detects settings of other plugins that duplicate the signature.
 */
final class Conflicts {

	/**
	 * Whether Yoast SEO also adds text to each feed item, which it does by default.
	 */
	public static function yoast_adds_text(): bool {
		$get = array( 'WPSEO_Options', 'get' );
		if ( ! is_callable( $get ) ) {
			return false;
		}

		foreach ( array( 'rssbefore', 'rssafter' ) as $key ) {
			$text = call_user_func( $get, $key, '' );
			if ( is_string( $text ) && '' !== trim( $text ) ) {
				return true;
			}
		}
		return false;
	}
}
