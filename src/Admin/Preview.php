<?php
/**
 * Preview of the feed.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools\Admin;

use BonnetRssFeedTools\Feed\Pipeline;
use BonnetRssFeedTools\Settings;
use WP_Post;

/**
 * Shows the latest post as it appears in the feed, with the saved settings.
 */
final class Preview {

	/**
	 * Prints the preview.
	 */
	public static function render(): void {
		$posts = get_posts(
			array(
				'numberposts'  => 1,
				'has_password' => false,
			)
		);

		echo '<h2>' . esc_html__( 'Preview of the latest post', 'bonnet-rss-feed-tools' ) . '</h2>';
		if ( ! $posts ) {
			echo '<p>' . esc_html__( 'Publish a post to see the preview.', 'bonnet-rss-feed-tools' ) . '</p>';
			return;
		}

		[ $html, $xml ] = SiteLanguage::run( static fn(): array => self::build( $posts[0] ) );
		?>
		<p><?php esc_html_e( 'With the saved settings, without the changes made by other plugins.', 'bonnet-rss-feed-tools' ); ?></p>
		<h3><?php esc_html_e( 'What people see', 'bonnet-rss-feed-tools' ); ?></h3>
		<div class="card bonnet-rss-feed-tools-preview" style="max-width:60em"><?php echo wp_kses_post( $html ); ?></div>
		<h3 id="bonnet-rss-feed-tools-xml"><?php esc_html_e( 'What feed readers receive', 'bonnet-rss-feed-tools' ); ?></h3>
		<pre class="card" style="max-width:60em;max-height:24em;overflow:auto;white-space:pre-wrap" dir="ltr" tabindex="0" role="region" aria-labelledby="bonnet-rss-feed-tools-xml"><code><?php echo esc_html( $xml ); ?></code></pre>
		<?php
	}

	/**
	 * Builds both views of a post.
	 *
	 * @param WP_Post $latest Post to show.
	 * @return array{string, string} HTML content, then XML.
	 */
	private static function build( WP_Post $latest ): array {
		global $post;
		$previous = $post;
		$post     = $latest; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		setup_postdata( $post );

		$pipeline = new Pipeline( Settings::load() );
		$summary  = (bool) get_option( 'rss_use_excerpt' );
		// Same steps as get_the_content_feed(), without the other plugins that filter feeds.
		$content = $summary ? get_the_excerpt() : (string) apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
		$html    = $pipeline->preview( str_replace( ']]>', ']]&gt;', $content ), $summary );
		$tag     = $summary ? 'description' : 'content:encoded';
		$xml     = "<$tag><![CDATA[$html]]></$tag>\n" . $pipeline->rss_elements();

		$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the original post.
		if ( $post instanceof WP_Post ) {
			setup_postdata( $post );
		}

		return array( $html, $xml );
	}
}
