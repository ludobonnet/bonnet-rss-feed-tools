<?php
/**
 * Real feeds, rendered by WordPress and parsed as XML.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Tests;

use DOMDocument;
use DOMXPath;
use BeanieRssFeedTools\Feed\Pipeline;
use BeanieRssFeedTools\Settings;
use WP_UnitTestCase;

final class FeedTest extends WP_UnitTestCase {

	private ?Pipeline $pipeline = null;

	private int $post_id;

	private int $image_id;

	public function set_up(): void {
		parent::set_up();
		$this->post_id  = self::factory()->post->create(
			array(
				'post_title'   => 'Title & "quotes"',
				'post_content' => '<!-- wp:paragraph --><p>One two three four five six seven.</p><!-- /wp:paragraph -->',
				'post_excerpt' => 'Handmade summary',
			)
		);
		$this->image_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $this->post_id );
		wp_update_post(
			array(
				'ID'         => $this->image_id,
				'post_title' => 'Canola & <fields>',
			)
		);
		update_post_meta( $this->image_id, '_wp_attachment_image_alt', 'A "field"' );
		set_post_thumbnail( $this->post_id, $this->image_id );
	}

	public function tear_down(): void {
		wp_delete_attachment( $this->image_id, true );
		parent::tear_down();
	}

	/** @param array<string, mixed> $settings Active settings. */
	private function feed( array $settings, string $type = 'rss2' ): string {
		$this->pipeline = new Pipeline( Settings::from_array( $settings ) );
		$this->pipeline->register();
		$this->go_to( '/?feed=' . $type );

		ob_start();
		// The template sends headers, which PHPUnit already did.
		@require ABSPATH . WPINC . '/feed-' . $type . '.php'; // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPressVIPMinimum
		return (string) ob_get_clean();
	}

	private function parse( string $xml ): DOMXPath {
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$valid    = $document->loadXML( $xml );
		$errors   = array_map( static fn( $error ): string => trim( $error->message ), libxml_get_errors() );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$this->assertTrue( $valid && array() === $errors, implode( "\n", $errors ) . "\n" . $xml );

		$xpath = new DOMXPath( $document );
		$xpath->registerNamespace( 'content', 'http://purl.org/rss/1.0/modules/content/' );
		$xpath->registerNamespace( 'media', 'http://search.yahoo.com/mrss/' );
		$xpath->registerNamespace( 'a', 'http://www.w3.org/2005/Atom' );
		return $xpath;
	}

	private const ALL = array(
		'image_in_content'  => true,
		'enclosure'         => true,
		'media_rss'         => true,
		'image_size'        => 'medium',
		'excerpt_enabled'   => true,
		'excerpt_words'     => 3,
		'signature_enabled' => true,
		'signature_text'    => 'From [site_name] ]]> end',
	);

	public function test_inactive_settings_do_not_change_the_feed(): void {
		$this->go_to( '/?feed=rss2' );
		ob_start();
		@require ABSPATH . WPINC . '/feed-rss2.php'; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$untouched = ob_get_clean();

		$this->assertSame( $untouched, $this->feed( array() ) );
	}

	/** @dataProvider feed_types */
	public function test_everything_on_gives_valid_xml( string $type ): void {
		$this->parse( $this->feed( self::ALL, $type ) );
	}

	/** @return array<string, array{string}> */
	public static function feed_types(): array {
		return array(
			'RSS 2' => array( 'rss2' ),
			'Atom'  => array( 'atom' ),
			'RDF'   => array( 'rdf' ),
		);
	}

	public function test_excerpt_does_not_remove_the_image_or_the_signature(): void {
		$content = $this->parse( $this->feed( self::ALL ) )->evaluate( 'string(//item/content:encoded)' );

		$this->assertStringStartsWith( '<p><img ', $content );
		$this->assertStringContainsString( 'One two three&hellip;', $content );
		$this->assertStringNotContainsString( 'four', $content );
		$this->assertStringEndsWith( '</div>', trim( $content ) );
	}

	public function test_description_is_untouched_in_full_text_mode(): void {
		$this->assertSame( 'Handmade summary', trim( $this->parse( $this->feed( self::ALL ) )->evaluate( 'string(//item/description)' ) ) );
	}

	public function test_image_and_signature_apply_to_the_description_in_summary_mode(): void {
		update_option( 'rss_use_excerpt', 1 );
		$xpath       = $this->parse( $this->feed( self::ALL ) );
		$description = $xpath->evaluate( 'string(//item/description)' );

		$this->assertSame( 0, $xpath->query( '//item/content:encoded' )->length );
		$this->assertStringContainsString( '<img ', $description );
		$this->assertStringContainsString( 'Handmade summary', $description );
		$this->assertStringContainsString( 'beanie-rss-feed-tools-signature', $description );
	}

	public function test_enclosure_describes_the_real_file(): void {
		$enclosure = $this->parse( $this->feed( self::ALL ) )->query( '//item/enclosure' );

		$this->assertSame( 1, $enclosure->length );
		$file = image_get_intermediate_size( $this->image_id, 'medium' );
		$this->assertSame( $file['url'], $enclosure->item( 0 )->getAttribute( 'url' ) );
		$this->assertSame( 'image/jpeg', $enclosure->item( 0 )->getAttribute( 'type' ) );
		$this->assertSame( (string) filesize( wp_upload_dir()['basedir'] . '/' . $file['path'] ), $enclosure->item( 0 )->getAttribute( 'length' ) );
	}

	public function test_enclosure_uses_the_mime_type_of_the_attachment(): void {
		wp_update_post(
			array(
				'ID'             => $this->image_id,
				'post_mime_type' => 'image/webp',
			)
		);
		$settings = array(
			'enclosure'  => true,
			'image_size' => 'full',
		);

		$this->assertSame( 'image/webp', $this->parse( $this->feed( $settings ) )->evaluate( 'string(//item/enclosure/@type)' ) );
	}

	public function test_missing_file_gives_a_zero_length(): void {
		wp_update_attachment_metadata(
			$this->image_id,
			array(
				'width'  => 10,
				'height' => 10,
				'file'   => 'gone.jpg',
			)
		);
		update_attached_file( $this->image_id, '/nowhere/gone.jpg' );

		$this->assertSame( '0', $this->parse( $this->feed( array( 'enclosure' => true ) ) )->evaluate( 'string(//item/enclosure/@length)' ) );
	}

	public function test_podcast_enclosure_is_not_doubled(): void {
		add_post_meta( $this->post_id, 'enclosure', "https://example.org/a.mp3\n123\naudio/mpeg\n" );

		$enclosures = $this->parse( $this->feed( self::ALL ) )->query( '//item/enclosure' );
		$this->assertSame( 1, $enclosures->length );
		$this->assertSame( 'audio/mpeg', $enclosures->item( 0 )->getAttribute( 'type' ) );
	}

	public function test_media_rss_elements_are_written(): void {
		$xpath = $this->parse( $this->feed( self::ALL ) );

		$this->assertSame( 'image', $xpath->evaluate( 'string(//item/media:content/@medium)' ) );
		$this->assertNotSame( '', $xpath->evaluate( 'string(//item/media:content/media:thumbnail/@url)' ) );
		$this->assertStringContainsString( 'Canola &', $xpath->evaluate( 'string(//item/media:content/media:title)' ) );
	}

	/** @dataProvider other_plugin_priorities */
	public function test_media_namespace_is_declared_once( int $priority ): void {
		add_action(
			'rss2_ns',
			static function (): void {
				echo 'xmlns:media="http://search.yahoo.com/mrss/" ';
			},
			$priority
		);

		$xml = $this->feed( self::ALL );
		$this->parse( $xml );
		$this->assertSame( 1, substr_count( $xml, 'xmlns:media=' ) );
	}

	/** @return array<string, array{int}> */
	public static function other_plugin_priorities(): array {
		return array(
			'early'  => array( 1 ),
			'normal' => array( 10 ),
			'late'   => array( 9999 ),
		);
	}

	public function test_atom_gets_an_enclosure_link(): void {
		$xpath = $this->parse( $this->feed( self::ALL, 'atom' ) );

		$this->assertSame( 'image/jpeg', $xpath->evaluate( 'string(//a:entry/a:link[@rel="enclosure"]/@type)' ) );
	}

	public function test_protected_post_exposes_no_image(): void {
		wp_update_post(
			array(
				'ID'            => $this->post_id,
				'post_password' => 'secret',
			)
		);
		$xml = $this->feed( self::ALL );

		$this->parse( $xml );
		$this->assertStringNotContainsString( 'canola', $xml );
		$this->assertStringNotContainsString( '<enclosure', $xml );
	}

	public function test_image_already_in_the_content_is_not_repeated(): void {
		wp_update_post(
			array(
				'ID'           => $this->post_id,
				'post_content' => '<p>Intro</p><img class="wp-image-' . $this->image_id . '" src="x.jpg" alt="">',
			)
		);

		$this->assertSame( 1, substr_count( $this->feed( array( 'image_in_content' => true ) ), '<img' ) );
	}

	public function test_similar_image_id_is_not_mistaken_for_the_same_image(): void {
		wp_update_post(
			array(
				'ID'           => $this->post_id,
				'post_content' => '<img class="wp-image-' . $this->image_id . '9" src="x.jpg" alt="">',
			)
		);

		$this->assertSame( 2, substr_count( $this->feed( array( 'image_in_content' => true ) ), '<img' ) );
	}

	public function test_post_without_image_is_fine(): void {
		delete_post_thumbnail( $this->post_id );
		$xml = $this->feed( self::ALL );

		$this->parse( $xml );
		$this->assertStringNotContainsString( '<enclosure', $xml );
	}

	public function test_text_added_by_other_plugins_survives_the_excerpt(): void {
		add_filter( 'the_content_feed', static fn( string $content ): string => $content . '<p>Added by another plugin</p>' );

		$this->assertStringContainsString( 'Added by another plugin', $this->feed( self::ALL ) );
	}

	public function test_public_filters(): void {
		add_filter( 'beanie_rss_feed_tools_excerpt_words', static fn(): int => 1 );
		add_filter( 'beanie_rss_feed_tools_signature', static fn( string $html ): string => $html . '<!-- signed -->' );
		add_filter( 'beanie_rss_feed_tools_image_id', '__return_zero' );
		$xml = $this->feed( self::ALL );

		$this->assertStringContainsString( '<p>One&hellip;', $xml );
		$this->assertStringContainsString( '<!-- signed -->', $xml );
		$this->assertStringNotContainsString( '<enclosure', $xml );
	}

	public function test_a_post_can_be_excluded(): void {
		add_filter( 'beanie_rss_feed_tools_enabled', static fn( bool $enabled, \WP_Post $post, string $type ): bool => 'rss2' !== $type, 10, 3 );
		$xml = $this->feed( self::ALL );

		$this->assertStringNotContainsString( 'beanie-rss-feed-tools-signature', $xml );
		$this->assertStringNotContainsString( '<enclosure', $xml );
	}

	public function test_normal_pages_are_not_affected(): void {
		( new Pipeline( Settings::from_array( self::ALL ) ) )->register();
		update_option( 'rss_use_excerpt', 1 );
		$this->go_to( get_permalink( $this->post_id ) );

		ob_start();
		the_excerpt_rss();
		$this->assertStringNotContainsString( 'beanie-rss-feed-tools', (string) ob_get_clean() );
	}

	public function test_thumbnails_are_loaded_in_one_go(): void {
		$count = function ( int $posts ): int {
			for ( $i = 0; $i < $posts; $i++ ) {
				$image = self::factory()->attachment->create_object( "i$i.jpg", 0, array( 'post_mime_type' => 'image/jpeg' ) );
				set_post_thumbnail( self::factory()->post->create(), $image );
			}
			wp_cache_flush();
			$before = get_num_queries();
			$this->feed( array( 'enclosure' => true ) );
			return get_num_queries() - $before;
		};

		$this->assertLessThanOrEqual( $count( 1 ) + 1, $count( 6 ) );
	}
}
