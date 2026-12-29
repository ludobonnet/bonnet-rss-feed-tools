<?php
/**
 * Feed changes, in order.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Feed;

use BeanieRssFeedTools\Settings;
use WP_Post;
use WP_Query;

/**
 * Applies the settings to feeds.
 *
 * The excerpt runs first (5), before other plugins (10), so that it cannot remove
 * what they add. The image (20) and the signature (30) come last.
 */
final class Pipeline {

	/**
	 * Builds the pipeline.
	 *
	 * @param Settings $settings Active settings.
	 */
	public function __construct( private readonly Settings $settings ) {}

	/**
	 * Connects the active features. Does nothing when all of them are off.
	 */
	public function register(): void {
		if ( $this->settings->excerpt_enabled ) {
			add_filter( 'the_content_feed', array( $this, 'shorten' ), 5, 2 );
		}
		if ( $this->settings->image_in_content ) {
			add_filter( 'the_content_feed', array( $this, 'add_image' ), 20, 2 );
			add_filter( 'the_excerpt_rss', array( $this, 'add_image_to_summary' ), 20 );
		}
		if ( $this->settings->signature_enabled ) {
			add_filter( 'the_content_feed', array( $this, 'add_signature' ), 30, 2 );
			add_filter( 'the_excerpt_rss', array( $this, 'add_signature_to_summary' ), 30 );
		}
		if ( $this->settings->uses_image() ) {
			add_action( 'rss2_head', array( $this, 'load_images' ) );
			add_action( 'atom_head', array( $this, 'load_images' ) );
			add_action( 'rss2_item', array( $this, 'print_rss_elements' ) );
			add_action( 'atom_entry', array( $this, 'print_atom_elements' ) );
		}
		if ( $this->settings->media_rss ) {
			add_action( 'rss2_ns', array( $this, 'open_namespaces' ), PHP_INT_MIN );
			add_action( 'rss2_ns', array( $this, 'close_namespaces' ), PHP_INT_MAX );
		}
	}

	/**
	 * Text of the link used when the setting is empty, in the language of the site.
	 */
	public static function default_link_text(): string {
		return __( 'Read more', 'beanie-rss-feed-tools' );
	}

	/**
	 * Shortens the content.
	 *
	 * @param string $content   Content of the feed item.
	 * @param string $feed_type Type of feed.
	 */
	public function shorten( string $content, string $feed_type = 'rss2' ): string {
		$post = $this->current_post( $feed_type );
		if ( ! $post ) {
			return $content;
		}

		/**
		 * Filters the number of words kept for a post.
		 *
		 * @since 1.0.0
		 *
		 * @param int     $words Number of words.
		 * @param WP_Post $post  Current post.
		 */
		$words = max( 1, (int) apply_filters( 'beanie_rss_feed_tools_excerpt_words', $this->settings->excerpt_words, $post ) );
		$text  = '' !== $this->settings->excerpt_link_text ? $this->settings->excerpt_link_text : self::default_link_text();

		return ( new Excerpt() )->shorten( $content, $words, $text, (string) get_permalink( $post ) );
	}

	/**
	 * Adds the image to the content, unless it is already there.
	 *
	 * @param string $content   Content of the feed item.
	 * @param string $feed_type Type of feed.
	 */
	public function add_image( string $content, string $feed_type = 'rss2' ): string {
		$image = $this->current_image( $feed_type );

		return $image && ! $image->is_in( $content ) ? $image->html() . $content : $content;
	}

	/**
	 * Adds the signature to the content.
	 *
	 * @param string $content   Content of the feed item.
	 * @param string $feed_type Type of feed.
	 */
	public function add_signature( string $content, string $feed_type = 'rss2' ): string {
		$post = $this->current_post( $feed_type );
		if ( ! $post ) {
			return $content;
		}

		// "]]>" would close the CDATA section that surrounds the content.
		return str_replace( ']]>', ']]&gt;', ( new Signature() )->add( $content, $this->settings->signature_text, $this->settings->signature_position, $post ) );
	}

	/**
	 * Adds the image to the summary, when the feed has no full text.
	 *
	 * @param string $summary Summary of the feed item.
	 */
	public function add_image_to_summary( string $summary ): string {
		return $this->is_summary_feed() ? $this->add_image( $summary, $this->feed_type() ) : $summary;
	}

	/**
	 * Adds the signature to the summary, when the feed has no full text.
	 *
	 * @param string $summary Summary of the feed item.
	 */
	public function add_signature_to_summary( string $summary ): string {
		return $this->is_summary_feed() ? $this->add_signature( $summary, $this->feed_type() ) : $summary;
	}

	/**
	 * Prints the enclosure and the Media RSS elements of an RSS 2 item.
	 */
	public function print_rss_elements(): void {
		echo $this->rss_elements(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Image.
	}

	/**
	 * Builds the enclosure and the Media RSS elements of an RSS 2 item.
	 */
	public function rss_elements(): string {
		$image = $this->current_image( 'rss2' );
		if ( ! $image ) {
			return '';
		}

		return ( $this->can_add_enclosure() ? $image->rss_enclosure() : '' ) . ( $this->settings->media_rss ? $image->media_rss() : '' );
	}

	/**
	 * Prints the enclosure of an Atom entry.
	 */
	public function print_atom_elements(): void {
		$image = $this->can_add_enclosure() ? $this->current_image( 'atom' ) : null;
		if ( $image ) {
			echo $image->atom_enclosure(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Image.
		}
	}

	/**
	 * Loads all the images at once rather than one by one.
	 */
	public function load_images(): void {
		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			update_post_thumbnail_cache( $wp_query );
		}
	}

	/**
	 * Starts recording the namespaces declared by other plugins.
	 */
	public function open_namespaces(): void {
		ob_start();
	}

	/**
	 * Declares the Media RSS namespace, unless another plugin already did.
	 *
	 * Declaring it twice makes the whole feed invalid.
	 */
	public function close_namespaces(): void {
		$namespaces = (string) ob_get_clean();
		echo $namespaces; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed by other plugins.
		if ( ! str_contains( $namespaces, 'xmlns:media' ) ) {
			echo ' xmlns:media="http://search.yahoo.com/mrss/" ';
		}
	}

	/**
	 * Applies every content change to the current post, for the preview.
	 *
	 * @param string $content Content or summary of the current post.
	 * @param bool   $summary Whether the feed only has a summary.
	 */
	public function preview( string $content, bool $summary ): string {
		$content = $this->settings->excerpt_enabled && ! $summary ? $this->shorten( $content ) : $content;
		$content = $this->settings->image_in_content ? $this->add_image( $content ) : $content;

		return $this->settings->signature_enabled ? $this->add_signature( $content ) : $content;
	}

	/**
	 * Current post, unless it is excluded.
	 *
	 * @param string $feed_type Type of feed.
	 */
	private function current_post( string $feed_type ): ?WP_Post {
		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		/**
		 * Filters whether Beanie RSS Feed Tools changes a post in a feed.
		 *
		 * @since 1.0.0
		 *
		 * @param bool    $enabled   Whether to change the post.
		 * @param WP_Post $post      Current post.
		 * @param string  $feed_type Type of feed: "rss2", "atom", "rdf"…
		 */
		return apply_filters( 'beanie_rss_feed_tools_enabled', true, $post, $feed_type ) ? $post : null;
	}

	/**
	 * Image of the current post.
	 *
	 * @param string $feed_type Type of feed.
	 */
	private function current_image( string $feed_type ): ?Image {
		$post = $this->current_post( $feed_type );

		return $post ? Image::of_post( $post, $this->settings->image_size ) : null;
	}

	/**
	 * Whether an enclosure can be added. Many readers only support one: podcasts keep theirs.
	 */
	private function can_add_enclosure(): bool {
		return $this->settings->enclosure && ! get_post_meta( (int) get_the_ID(), 'enclosure', true );
	}

	/**
	 * Whether the current request is a feed without full text (Settings > Reading).
	 */
	private function is_summary_feed(): bool {
		return is_feed() && get_option( 'rss_use_excerpt' );
	}

	/**
	 * Type of the current feed.
	 */
	private function feed_type(): string {
		$type = (string) get_query_var( 'feed' );

		return '' === $type || 'feed' === $type ? get_default_feed() : $type;
	}
}
