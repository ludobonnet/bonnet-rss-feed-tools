# Beanie RSS Feed Tools

[![Tests](https://github.com/ludobonnet/beanie-rss-feed-tools/actions/workflows/tests.yml/badge.svg)](https://github.com/ludobonnet/beanie-rss-feed-tools/actions/workflows/tests.yml)

A WordPress plugin that shortens the posts in your RSS feed, adds featured images and signs each post with a link to your site.

![The same feed in a reader: full posts without images on the left, short posts with an image and a signature on the right](.wordpress-org/screenshot-1.png)

## What it does

WordPress sends your full posts in its feed, without their featured image. Beanie RSS Feed Tools lets you change that, one option at a time. Everything is off until you turn it on.

| Option | Result |
|---|---|
| Shorter posts | The first words of each post, then a "Read more" link. Paragraphs are kept and words are never cut. |
| Featured image | In the content, as an enclosure, as Media RSS, or any combination. |
| Signature | A line before or after each post, with links to the post and to your site. |

The settings screen shows your latest post as people see it, and the XML that feed readers receive.

There is no upsell, no tracking and no external request. The plugin stores one option and removes it when you delete the plugin.

## Requirements

- WordPress 6.8 or later
- PHP 8.1 or later

## Installation

The plugin is not in the WordPress.org directory yet. To install it from this repository, put it in a folder named `beanie-rss-feed-tools`:

```bash
cd wp-content/plugins
git clone https://github.com/ludobonnet/beanie-rss-feed-tools.git
```

Activate it, then go to **Settings > Beanie RSS Feed Tools**. There is nothing to build: Composer is only used for development.

## What changes in the feed

| | RSS 2 | Atom |
|---|---|---|
| Shorter posts | `content:encoded` | `content` |
| Image in the content | `<img>` | `<img>` |
| Enclosure | `<enclosure>` | `<link rel="enclosure">` |
| Media RSS | `media:content`, `media:thumbnail`, `media:title` | not available |
| Signature | end or start of the content | end or start of the content |

- The `description` stays as it is, unless your site only sends excerpts (**Settings > Reading**). The image and the signature are then added to the excerpt.
- A shortened post keeps its paragraphs as plain text. Links, lists and images inside the text are removed.
- A post that already has an enclosure, such as a podcast episode, keeps it. No second one is added.
- Password-protected posts never expose their image.
- Comment feeds are not changed.

## For developers

Five filters let you exclude posts, choose another image, change the length or the signature, and move the settings screen. For example, to leave sponsored posts untouched:

```php
add_filter(
	'beanie_rss_feed_tools_enabled',
	static fn( bool $enabled, WP_Post $post ): bool => $enabled && ! has_category( 'sponsored', $post ),
	10,
	2
);
```

See [docs/hooks.md](docs/hooks.md) for all of them.

## Contributing

Bug reports, translations and pull requests are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md). To report a security issue, see [SECURITY.md](SECURITY.md).

## License

[GPL-2.0-or-later](LICENSE)
