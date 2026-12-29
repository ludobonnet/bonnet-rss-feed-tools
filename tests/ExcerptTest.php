<?php
/**
 * Excerpt: shortening rules.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools\Tests;

use BonnetRssFeedTools\Feed\Excerpt;
use WP_UnitTestCase;

final class ExcerptTest extends WP_UnitTestCase {

	private function shorten( string $html, int $words ): string {
		return ( new Excerpt() )->shorten( $html, $words, 'Read more', 'https://example.org/post/' );
	}

	public function test_short_content_is_left_untouched(): void {
		$html = '<p>One <strong>two</strong> three.</p><ul><li>Four</li></ul>';

		$this->assertSame( $html, $this->shorten( $html, 4 ) );
	}

	public function test_keeps_paragraphs_and_adds_the_link(): void {
		$this->assertSame(
			'<p>One two three.</p>' . "\n" . '<p>Four five&hellip; <a href="https://example.org/post/">Read more</a></p>',
			$this->shorten( '<p>One <em>two</em> three.</p><p>Four five six.</p>', 5 )
		);
	}

	public function test_accents_and_non_breaking_spaces_survive(): void {
		$result = $this->shorten( "<p>Élève à 35\u{00A0}M\$ déjà vendu hier soir</p>", 4 );

		$this->assertStringContainsString( "Élève à 35\u{00A0}M\$ déjà&hellip;", $result );
	}

	public function test_scripts_styles_and_captions_do_not_leak(): void {
		$html   = '<script>var a=1;</script><style>p{}</style><figure><img src="a.jpg"><figcaption>Photo credit</figcaption></figure><p>One two three four</p>';
		$result = $this->shorten( $html, 2 );

		$this->assertStringStartsWith( '<p>One two&hellip;', $result );
		$this->assertStringNotContainsString( 'credit', $result );
	}

	public function test_unclosed_markup_gives_balanced_output(): void {
		$result = $this->shorten( '<div><p>One <a href="x">two three <strong>four</p>five six', 3 );

		$this->assertSame( $result, force_balance_tags( $result ) );
		$this->assertStringContainsString( 'One two three&hellip;', $result );
	}

	public function test_existing_entities_are_not_escaped_twice(): void {
		$this->assertStringContainsString( 'Tom &amp; Jerry&hellip;', $this->shorten( '<p>Tom &amp; Jerry run away</p>', 3 ) );
	}

	public function test_counts_characters_for_languages_without_spaces(): void {
		$locale                                = $GLOBALS['wp_locale'];
		$GLOBALS['wp_locale']                  = clone $locale;
		$GLOBALS['wp_locale']->word_count_type = 'characters_excluding_spaces';

		$result               = $this->shorten( '<p>日本語の文章です。</p>', 3 );
		$GLOBALS['wp_locale'] = $locale;

		$this->assertStringStartsWith( '<p>日本語&hellip;', $result );
	}

	/** @dataProvider endings */
	public function test_punctuation_before_the_ellipsis_is_removed( string $html, string $expected ): void {
		$this->assertStringStartsWith( $expected . '&hellip;', $this->shorten( $html, 2 ) );
	}

	/** @return array<string, array{string, string}> */
	public static function endings(): array {
		return array(
			'comma'     => array( '<p>A garden, a room</p>', '<p>A garden' ),
			'full stop' => array( '<p>The end. More text</p>', '<p>The end' ),
			'entity'    => array( '<p>Tom &amp; Jerry run</p>', '<p>Tom &amp;' ),
			'semicolon' => array( '<p>First part; second part</p>', '<p>First part' ),
		);
	}

	public function test_invalid_utf8_is_left_untouched(): void {
		$html = "<p>One \xC3\x28 two three four</p>";

		$this->assertSame( $html, $this->shorten( $html, 2 ) );
	}
}
