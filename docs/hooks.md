# Hooks

Bonnet RSS Feed Tools has five filters. Put your code in a small plugin or in the `functions.php` file of your theme.

| Filter | Use it to |
|---|---|
| [`bonnet_rss_feed_tools_enabled`](#bonnet_rss_feed_tools_enabled) | leave some posts or some feeds untouched |
| [`bonnet_rss_feed_tools_excerpt_words`](#bonnet_rss_feed_tools_excerpt_words) | change the length of a post |
| [`bonnet_rss_feed_tools_image_id`](#bonnet_rss_feed_tools_image_id) | choose another image |
| [`bonnet_rss_feed_tools_signature`](#bonnet_rss_feed_tools_signature) | change the signature |
| [`bonnet_rss_feed_tools_admin_parent`](#bonnet_rss_feed_tools_admin_parent) | move the settings screen to another menu |

A filter only runs when its option is on: `bonnet_rss_feed_tools_excerpt_words` does nothing if posts are not shortened. The preview on the settings screen uses these filters too.

## `bonnet_rss_feed_tools_enabled`

Whether Bonnet RSS Feed Tools changes a post. Return `false` to leave it as WordPress made it.

| Parameter | Type | |
|---|---|---|
| `$enabled` | `bool` | `true` by default |
| `$post` | `WP_Post` | current post |
| `$feed_type` | `string` | type of feed, such as `rss2` or `atom` |

Send full posts in the Atom feed only:

```php
add_filter(
	'bonnet_rss_feed_tools_enabled',
	static fn( bool $enabled, WP_Post $post, string $feed_type ): bool => $enabled && 'atom' !== $feed_type,
	10,
	3
);
```

This filter can run several times for the same post, once for each option. Keep it fast.

## `bonnet_rss_feed_tools_excerpt_words`

Number of words kept. Counted in characters for languages written without spaces. Values below 1 are treated as 1.

| Parameter | Type | |
|---|---|---|
| `$words` | `int` | number of words in the settings |
| `$post` | `WP_Post` | current post |

Keep more text for reviews:

```php
add_filter(
	'bonnet_rss_feed_tools_excerpt_words',
	static fn( int $words, WP_Post $post ): int => has_category( 'reviews', $post ) ? 200 : $words,
	10,
	2
);
```

## `bonnet_rss_feed_tools_image_id`

ID of the image, in the media library. Return `0` for no image.

| Parameter | Type | |
|---|---|---|
| `$image_id` | `int` | ID of the featured image, `0` if there is none |
| `$post` | `WP_Post` | current post |

Use a default image for posts without a featured image:

```php
add_filter(
	'bonnet_rss_feed_tools_image_id',
	static fn( int $image_id ): int => $image_id > 0 ? $image_id : 123 // ID of your image.
);
```

This filter does not run for posts protected by a password: they never have an image.

## `bonnet_rss_feed_tools_signature`

HTML of the signature, with its links already in place.

| Parameter | Type | |
|---|---|---|
| `$html` | `string` | signature, in a `div` with the class `bonnet-rss-feed-tools-signature` |
| `$post` | `WP_Post` | current post |

Add the name of the author:

```php
add_filter(
	'bonnet_rss_feed_tools_signature',
	static function ( string $html, WP_Post $post ): string {
		$author = get_the_author_meta( 'display_name', (int) $post->post_author );

		return $html . '<p>' . esc_html( $author ) . '</p>';
	},
	10,
	2
);
```

The result is sent as it is: escape what you add.

## `bonnet_rss_feed_tools_admin_parent`

Slug of the menu that contains the settings screen. `options-general.php` (Settings) by default.

| Parameter | Type | |
|---|---|---|
| `$parent` | `string` | slug of the menu |

Move the screen to the Tools menu:

```php
add_filter( 'bonnet_rss_feed_tools_admin_parent', static fn(): string => 'tools.php' );
```

The screen is added at priority 50 of `admin_menu`. If you use your own menu, add it before.
