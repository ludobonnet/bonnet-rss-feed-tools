<?php
/**
 * Featured image.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools\Feed;

use WP_Post;

/**
 * An image file, described from the local metadata: no remote request is ever made.
 */
final class Image {

	/**
	 * Describes an image.
	 *
	 * @param int    $id     Attachment ID.
	 * @param string $url    Address of the file.
	 * @param int    $width  Width in pixels.
	 * @param int    $height Height in pixels.
	 * @param string $type   MIME type.
	 * @param int    $length Size in bytes, 0 if unknown.
	 */
	private function __construct(
		private readonly int $id,
		private readonly string $url,
		private readonly int $width,
		private readonly int $height,
		private readonly string $type,
		private readonly int $length,
	) {}

	/**
	 * Finds the image of a post.
	 *
	 * @param WP_Post $post Current post.
	 * @param string  $size Image size.
	 */
	public static function of_post( WP_Post $post, string $size ): ?self {
		if ( post_password_required( $post ) ) {
			return null;
		}

		/**
		 * Filters the image used for a post. Return 0 for no image.
		 *
		 * @since 1.0.0
		 *
		 * @param int     $image_id Attachment ID of the featured image.
		 * @param WP_Post $post     Current post.
		 */
		$id     = (int) apply_filters( 'bonnet_rss_feed_tools_image_id', (int) get_post_thumbnail_id( $post ), $post );
		$source = $id > 0 ? wp_get_attachment_image_src( $id, $size ) : false;
		if ( ! $source ) {
			return null;
		}

		$metadata = wp_get_attachment_metadata( $id );
		$metadata = is_array( $metadata ) ? $metadata : array();
		// The full image is used when the requested size does not exist.
		$file = $source[3] ? ( $metadata['sizes'][ $size ] ?? array() ) : $metadata;
		$path = (string) get_attached_file( $id );
		if ( $source[3] && '' !== $path ) {
			$path = path_join( dirname( $path ), wp_basename( $source[0] ) );
		}
		$length = (int) ( $file['filesize'] ?? 0 );
		if ( 0 === $length && is_file( $path ) ) {
			$length = (int) filesize( $path );
		}

		$type = (string) ( $source[3] && ! empty( $file['mime-type'] ) ? $file['mime-type'] : get_post_mime_type( $id ) );
		if ( ! str_starts_with( $type, 'image/' ) ) {
			return null;
		}

		return new self( $id, $source[0], (int) $source[1], (int) $source[2], $type, $length );
	}

	/**
	 * Whether the content already shows this image.
	 *
	 * @param string $content Content of the feed item.
	 */
	public function is_in( string $content ): bool {
		return 1 === preg_match( '/\bwp-image-' . $this->id . '\b/', $content );
	}

	/**
	 * Image to show in the content.
	 */
	public function html(): string {
		return sprintf(
			'<p><img src="%1$s" alt="%2$s"%3$s /></p>' . "\n",
			esc_url( $this->url ),
			esc_attr( (string) get_post_meta( $this->id, '_wp_attachment_image_alt', true ) ),
			$this->dimensions()
		);
	}

	/**
	 * RSS 2 enclosure.
	 */
	public function rss_enclosure(): string {
		return sprintf( '<enclosure url="%1$s" length="%2$d" type="%3$s" />' . "\n", esc_url( $this->url ), $this->length, esc_attr( $this->type ) );
	}

	/**
	 * Atom enclosure.
	 */
	public function atom_enclosure(): string {
		return sprintf( '<link rel="enclosure" href="%1$s" length="%2$d" type="%3$s" />' . "\n", esc_url( $this->url ), $this->length, esc_attr( $this->type ) );
	}

	/**
	 * Media RSS elements.
	 */
	public function media_rss(): string {
		$thumbnail = wp_get_attachment_image_src( $this->id, 'thumbnail' );
		$title     = get_the_title( $this->id );

		return sprintf(
			'<media:content url="%1$s" type="%2$s" medium="image"%3$s>%4$s%5$s</media:content>' . "\n",
			esc_url( $this->url ),
			esc_attr( $this->type ),
			$this->dimensions(),
			$thumbnail ? '<media:thumbnail url="' . esc_url( $thumbnail[0] ) . '" />' : '',
			'' !== $title ? '<media:title type="plain">' . esc_xml( wp_strip_all_tags( $title ) ) . '</media:title>' : ''
		);
	}

	/**
	 * Width and height attributes, when known.
	 */
	private function dimensions(): string {
		return $this->width > 0 && $this->height > 0 ? sprintf( ' width="%d" height="%d"', $this->width, $this->height ) : '';
	}
}
