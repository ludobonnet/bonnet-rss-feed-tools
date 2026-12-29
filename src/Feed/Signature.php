<?php
/**
 * Signature.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Feed;

use BeanieRssFeedTools\Position;
use WP_Post;

/**
 * Text added before or after each post.
 */
final class Signature {

	/**
	 * Adds the signature to the content.
	 *
	 * @param string   $content  Content of the feed item.
	 * @param string   $template Text with placeholders. Empty: translated default.
	 * @param Position $position Where to add it.
	 * @param WP_Post  $post     Current post.
	 */
	public function add( string $content, string $template, Position $position, WP_Post $post ): string {
		$signature = $this->render( $template, $post );

		return Position::Start === $position ? $signature . $content : $content . $signature;
	}

	/**
	 * Text used when the setting is empty, in the language of the site.
	 */
	public static function default_text(): string {
		/* translators: Do not translate [post_title] and [site_name]: they are replaced by links. */
		return __( '[post_title] was first published on [site_name].', 'beanie-rss-feed-tools' );
	}

	/**
	 * Builds the signature of a post.
	 *
	 * @param string  $template Text with placeholders.
	 * @param WP_Post $post     Current post.
	 */
	public function render( string $template, WP_Post $post ): string {
		$post_url = esc_url( (string) get_permalink( $post ) );
		$site_url = esc_url( home_url() );

		// strtr() makes a single pass: a title that contains a placeholder stays as it is.
		$html = strtr(
			wpautop( wp_kses_post( '' !== $template ? $template : self::default_text() ) ),
			array(
				'[post_title]' => '<a href="' . $post_url . '">' . wp_kses_post( get_the_title( $post ) ) . '</a>',
				'[site_name]'  => '<a href="' . $site_url . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>',
				'[post_url]'   => $post_url,
				'[site_url]'   => $site_url,
			)
		);

		/**
		 * Filters the signature of a post.
		 *
		 * @since 1.0.0
		 *
		 * @param string  $html Signature.
		 * @param WP_Post $post Current post.
		 */
		return (string) apply_filters( 'beanie_rss_feed_tools_signature', '<div class="beanie-rss-feed-tools-signature">' . $html . '</div>', $post );
	}
}
