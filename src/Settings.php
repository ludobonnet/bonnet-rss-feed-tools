<?php
/**
 * Plugin settings.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools;

/**
 * Immutable settings, stored in a single option. Everything is off by default.
 */
final class Settings {

	public const OPTION = 'bonnet_rss_feed_tools_settings';

	/** Version of the stored structure, for future migrations. */
	public const SCHEMA = 1;

	public const DEFAULT_WORDS = 100;
	public const MAX_WORDS     = 1000;

	/**
	 * Builds the settings.
	 *
	 * @param bool     $image_in_content   Whether to add the featured image to the content.
	 * @param bool     $enclosure          Whether to add the featured image as an enclosure.
	 * @param bool     $media_rss          Whether to add the featured image as Media RSS elements.
	 * @param string   $image_size         Registered image size, or "full".
	 * @param bool     $excerpt_enabled    Whether to shorten the content.
	 * @param int      $excerpt_words      Number of words to keep.
	 * @param string   $excerpt_link_text  Text of the link to the post. Empty: translated default.
	 * @param bool     $signature_enabled  Whether to add the signature.
	 * @param Position $signature_position Position of the signature.
	 * @param string   $signature_text     Signature. Empty: translated default.
	 */
	public function __construct(
		public readonly bool $image_in_content = false,
		public readonly bool $enclosure = false,
		public readonly bool $media_rss = false,
		public readonly string $image_size = 'large',
		public readonly bool $excerpt_enabled = false,
		public readonly int $excerpt_words = self::DEFAULT_WORDS,
		public readonly string $excerpt_link_text = '',
		public readonly bool $signature_enabled = false,
		public readonly Position $signature_position = Position::End,
		public readonly string $signature_text = '',
	) {}

	/**
	 * Reads the stored settings.
	 */
	public static function load(): self {
		return self::from_array( get_option( self::OPTION, array() ) );
	}

	/**
	 * Builds settings from untrusted data. Anything unexpected gives the default value.
	 *
	 * @param mixed $data Stored option.
	 */
	public static function from_array( mixed $data ): self {
		$data = is_array( $data ) ? $data : array();
		$text = static fn( string $key ): string => is_scalar( $data[ $key ] ?? null ) ? trim( (string) $data[ $key ] ) : '';
		$flag = static fn( string $key ): bool => is_scalar( $data[ $key ] ?? null ) && (bool) $data[ $key ];
		$size = $text( 'image_size' );
		// Zero and negative numbers are mistakes: use the default instead of an empty excerpt.
		$words = (int) $text( 'excerpt_words' );

		return new self(
			image_in_content: $flag( 'image_in_content' ),
			enclosure: $flag( 'enclosure' ),
			media_rss: $flag( 'media_rss' ),
			image_size: '' !== $size ? $size : 'large',
			excerpt_enabled: $flag( 'excerpt_enabled' ),
			excerpt_words: $words > 0 ? min( $words, self::MAX_WORDS ) : self::DEFAULT_WORDS,
			excerpt_link_text: $text( 'excerpt_link_text' ),
			signature_enabled: $flag( 'signature_enabled' ),
			signature_position: Position::tryFrom( $text( 'signature_position' ) ) ?? Position::End,
			signature_text: $text( 'signature_text' ),
		);
	}

	/**
	 * Cleans submitted settings before they are stored.
	 *
	 * @param mixed $input Submitted value, already unslashed by options.php.
	 * @return array<string, bool|int|string>
	 */
	public static function sanitize( mixed $input ): array {
		$settings = self::from_array( $input );

		return array(
			'schema'             => self::SCHEMA,
			'image_in_content'   => $settings->image_in_content,
			'enclosure'          => $settings->enclosure,
			'media_rss'          => $settings->media_rss,
			'image_size'         => in_array( $settings->image_size, self::image_sizes(), true ) ? $settings->image_size : 'large',
			'excerpt_enabled'    => $settings->excerpt_enabled,
			'excerpt_words'      => $settings->excerpt_words,
			'excerpt_link_text'  => sanitize_text_field( $settings->excerpt_link_text ),
			'signature_enabled'  => $settings->signature_enabled,
			'signature_position' => $settings->signature_position->value,
			'signature_text'     => trim( wp_kses_post( $settings->signature_text ) ),
		);
	}

	/**
	 * Image sizes available on this site.
	 *
	 * @return list<string>
	 */
	public static function image_sizes(): array {
		return array( ...array_map( 'strval', array_keys( wp_get_registered_image_subsizes() ) ), 'full' );
	}

	/**
	 * Whether the featured image is used anywhere.
	 */
	public function uses_image(): bool {
		return $this->image_in_content || $this->enclosure || $this->media_rss;
	}

	/**
	 * Whether these settings change the feed at all.
	 */
	public function modifies_feed(): bool {
		return $this->uses_image() || $this->excerpt_enabled || $this->signature_enabled;
	}
}
