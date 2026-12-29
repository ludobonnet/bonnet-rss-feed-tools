<?php
/**
 * Shortened content.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools\Feed;

/**
 * Shortens HTML to a number of words. Keeps paragraphs, drops other markup.
 */
final class Excerpt {

	/** Tags after which a new paragraph starts. */
	private const BLOCK_END = '~</(?:p|h[1-6]|li|blockquote|div|pre|tr|dd|dt)\s*>|<br\s*/?>\s*<br\s*/?>~i';

	/**
	 * Shortens the content and links to the full post.
	 *
	 * Content within the limit, or that is not valid UTF-8, is returned as is.
	 *
	 * @param string $html      Post content.
	 * @param int    $limit     Number of words, or of characters in languages without spaces.
	 * @param string $link_text Text of the link.
	 * @param string $url       Address of the post.
	 */
	public function shorten( string $html, int $limit, string $link_text, string $url ): string {
		$by_characters = str_starts_with( wp_get_word_count_type(), 'characters' );
		// Entities count as one character. Non-breaking spaces are part of words, as in "35 €".
		$pattern = $by_characters ? '/&(?:#\d+|#x[0-9a-f]+|\w+);|\S/iu' : '/[^ ]+/u';

		$kept = array();
		foreach ( $this->paragraphs( $html ) as $paragraph ) {
			$count = preg_match_all( $pattern, $paragraph, $matches, PREG_OFFSET_CAPTURE );
			if ( false === $count ) {
				return $html;
			}
			if ( $count <= $limit ) {
				$kept[] = $paragraph;
				$limit -= $count;
				continue;
			}

			if ( $limit > 0 ) {
				[ $last, $offset ] = $matches[0][ $limit - 1 ];
				$kept[]            = substr( $paragraph, 0, $offset + strlen( $last ) );
			}
			return $this->render( $kept, $link_text, $url );
		}

		return $html;
	}

	/**
	 * Splits HTML into paragraphs of plain text. Entities are kept.
	 *
	 * @param string $html Post content.
	 * @return list<string>
	 */
	private function paragraphs( string $html ): array {
		// Captions and credits make no sense without their image.
		$html = (string) preg_replace( '~<(figcaption|script|style)\b.*?</\1\s*>~is', '', $html );
		$html = (string) preg_replace( '/[ \t\r\n\f]+/', ' ', $html );
		$html = (string) preg_replace( self::BLOCK_END, "\n", $html );
		$text = preg_replace( '/ {2,}/', ' ', wp_strip_all_tags( $html ) );

		return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), static fn( string $line ): bool => '' !== $line ) );
	}

	/**
	 * Builds the final HTML.
	 *
	 * @param string[] $paragraphs Paragraphs of plain text.
	 * @param string   $link_text  Text of the link.
	 * @param string   $url        Address of the post.
	 */
	private function render( array $paragraphs, string $link_text, string $url ): string {
		$html = implode( "</p>\n<p>", array_map( 'esc_html', $paragraphs ) );
		// No punctuation before the ellipsis. The semicolon that ends an entity stays.
		$html = (string) preg_replace( '/(&(?:#\w+|\w+);)?[,;:.]*$/', '$1', $html, 1 );

		return sprintf( '<p>%1$s&hellip; <a href="%2$s">%3$s</a></p>', $html, esc_url( $url ), esc_html( $link_text ) );
	}
}
