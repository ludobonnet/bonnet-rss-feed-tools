<?php
/**
 * Settings: defaults and sanitization.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Tests;

use BeanieRssFeedTools\Position;
use BeanieRssFeedTools\Settings;
use WP_UnitTestCase;

final class SettingsTest extends WP_UnitTestCase {

	public function test_nothing_is_active_by_default(): void {
		$settings = Settings::load();

		$this->assertFalse( $settings->modifies_feed() );
		$this->assertSame( 'large', $settings->image_size );
		$this->assertSame( 100, $settings->excerpt_words );
		$this->assertSame( Position::End, $settings->signature_position );
	}

	/** @dataProvider corrupted_values */
	public function test_corrupted_option_falls_back_to_defaults( mixed $value ): void {
		update_option( Settings::OPTION, $value );

		$this->assertFalse( Settings::load()->modifies_feed() );
	}

	/** @return array<string, array{mixed}> */
	public static function corrupted_values(): array {
		return array(
			'string'       => array( 'nope' ),
			'nested array' => array(
				array(
					'signature_text' => array( 'x' ),
					'excerpt_words'  => array( 1 ),
					'image_size'     => array(),
				),
			),
		);
	}

	public function test_sanitize_keeps_only_known_keys(): void {
		$clean = Settings::sanitize(
			array(
				'evil'      => 1,
				'enclosure' => '1',
			)
		);

		$this->assertArrayNotHasKey( 'evil', $clean );
		$this->assertTrue( $clean['enclosure'] );
		$this->assertSame( Settings::SCHEMA, $clean['schema'] );
	}

	public function test_sanitize_strips_scripts_and_unknown_values(): void {
		$clean = Settings::sanitize(
			array(
				'signature_text'     => '<a href="javascript:alert(1)" onclick="x()">A</a><script>alert(1)</script>',
				'excerpt_link_text'  => '<b>More</b>',
				'signature_position' => 'middle',
				'image_size'         => 'no-such-size',
			)
		);

		$this->assertStringNotContainsString( '<script', $clean['signature_text'] );
		$this->assertStringNotContainsString( 'javascript:', $clean['signature_text'] );
		$this->assertStringNotContainsString( 'onclick', $clean['signature_text'] );
		$this->assertSame( 'More', $clean['excerpt_link_text'] );
		$this->assertSame( 'end', $clean['signature_position'] );
		$this->assertSame( 'large', $clean['image_size'] );
	}

	/** @dataProvider word_counts */
	public function test_word_count_is_bounded( mixed $given, int $expected ): void {
		$this->assertSame( $expected, Settings::sanitize( array( 'excerpt_words' => $given ) )['excerpt_words'] );
	}

	/** @return array<string, array{mixed, int}> */
	public static function word_counts(): array {
		return array(
			'normal'    => array( '55', 55 ),
			'empty'     => array( '', 100 ),
			'zero'      => array( '0', 100 ),
			'negative'  => array( '-5', 100 ),
			'too large' => array( '99999', 1000 ),
			'text'      => array( 'abc', 100 ),
		);
	}

	public function test_sanitize_is_idempotent(): void {
		$once = Settings::sanitize(
			array(
				'signature_enabled' => '1',
				'signature_text'    => 'Tom & "Jerry" [post_url]',
				'excerpt_words'     => '20',
			)
		);

		$this->assertSame( $once, Settings::sanitize( $once ) );
	}
}
