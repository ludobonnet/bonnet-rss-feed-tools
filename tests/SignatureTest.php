<?php
/**
 * Signature: placeholders, position and escaping.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Tests;

use BeanieRssFeedTools\Feed\Signature;
use BeanieRssFeedTools\Position;
use WP_UnitTestCase;

final class SignatureTest extends WP_UnitTestCase {

	public function test_replaces_every_placeholder(): void {
		update_option( 'blogname', 'Tom & Co' );
		$post = self::factory()->post->create_and_get( array( 'post_title' => 'My title' ) );
		$url  = esc_url( get_permalink( $post ) );

		$html = ( new Signature() )->render( '[post_title] on [site_name], [post_url] [site_url]', $post );

		$this->assertSame(
			'<div class="beanie-rss-feed-tools-signature"><p><a href="' . $url . '">My title</a> on <a href="http://example.org">Tom &amp; Co</a>, ' . $url . ' http://example.org</p>' . "\n" . '</div>',
			$html
		);
	}

	public function test_position(): void {
		$post      = self::factory()->post->create_and_get();
		$signature = new Signature();

		$this->assertStringEndsWith( '</div>', $signature->add( '<p>Body</p>', 'Sign', Position::End, $post ) );
		$this->assertStringStartsWith( '<div class="beanie-rss-feed-tools-signature">', $signature->add( '<p>Body</p>', 'Sign', Position::Start, $post ) );
	}

	public function test_empty_text_uses_the_translated_default(): void {
		$post = self::factory()->post->create_and_get( array( 'post_title' => 'My title' ) );

		$this->assertStringContainsString( 'My title</a> was first published on', ( new Signature() )->render( '', $post ) );
	}

	public function test_unsafe_markup_is_removed_even_if_stored(): void {
		$post = self::factory()->post->create_and_get();

		$this->assertStringNotContainsString( '<script', ( new Signature() )->render( 'A<script>alert(1)</script>', $post ) );
	}

	public function test_title_containing_a_placeholder_is_not_expanded_again(): void {
		$post = self::factory()->post->create_and_get( array( 'post_title' => 'About [site_url]' ) );

		$this->assertStringContainsString( 'About [site_url]</a>', ( new Signature() )->render( '[post_title]', $post ) );
	}
}
