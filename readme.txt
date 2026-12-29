=== Beanie RSS Feed Tools ===
Contributors: ludobonnet
Tags: rss, feed, excerpt, featured image, media rss
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shorten the posts in your RSS feed, add featured images and sign them with a link to your site. No tracking, no external requests.

== Description ==

WordPress sends your full posts in its RSS feed, without their featured image. Beanie RSS Feed Tools lets you change that, one option at a time. Every option is off until you turn it on.

= Shorter posts =

Send only the first words of each post, followed by a "Read more" link. Readers come to your site for the rest, and sites that copy feeds do not get your full text.

You choose the number of words and the text of the link. Paragraphs are kept and words are never cut. In languages written without spaces, the length is counted in characters.

= Featured images =

Feed readers, newsletters and news aggregators do not all look for images in the same place. Add the featured image where yours needs it:

* at the start of the content;
* as an enclosure;
* as Media RSS.

You can also choose the image size.

= Signature =

Add a line before or after each post, such as "My post was first published on My site", with links to both. When your feed is republished elsewhere, the link to the original goes with it.

= See the result before your readers do =

The settings screen shows your latest post with the saved settings, both as people see it and as feed readers receive it.

= Made to stay out of the way =

* No upsell, no advertising, no account.
* No tracking and no request to any other site.
* One option in your database, removed when you delete the plugin.
* RSS 2 and Atom feeds are supported. Media RSS is for RSS 2 only.
* Filters for developers, [documented on GitHub](https://github.com/ludobonnet/beanie-rss-feed-tools/blob/main/docs/hooks.md).

== Installation ==

1. In your WordPress admin, go to Plugins > Add Plugin and search for "Beanie RSS Feed Tools".
2. Install and activate the plugin.
3. Go to Settings > Beanie RSS Feed Tools, choose your options and save.
4. Check the preview at the bottom of the screen.

== Frequently Asked Questions ==

= I changed the settings. Why is my feed still the same? =

The feed is probably cached. Empty the cache of your site and of your CDN if you have one, then open the feed again.

Feed readers also keep their own copy. WordPress tells them that a feed has changed when a post is published or updated, not when a setting changes, so some readers only show the new version after your next post.

= Why is there no image in my newsletter? =

Newsletter services read images from different places. Try the enclosure first, then Media RSS, and check the documentation of your service. The post also needs a featured image: Beanie RSS Feed Tools does not use the other images of the post.

Some services only read new posts. Test with a post published after you changed the settings.

= Why are there two signatures? =

Yoast SEO adds its own text to each post of the feed by default. Beanie RSS Feed Tools tells you when that is the case. Keep the one you prefer: turn off the signature here, or empty the RSS fields in the settings of Yoast SEO.

= What is the difference with the "Excerpt" option of WordPress? =

In Settings > Reading, WordPress can send an excerpt instead of the full post: the one you wrote by hand, or the first words of the post without paragraphs.

Beanie RSS Feed Tools keeps the paragraphs, lets you choose the length and adds a link to the post. To use it, choose "Full text" in Settings > Reading. With "Excerpt", shortening has no effect, but the image and the signature still work.

= Do shortened posts keep their links and lists? =

No. Only the text is kept, in paragraphs. Links, lists, headings and images inside the post become plain text or are removed.

= Does it change my posts? =

No. Only the feed is different. Your posts and your pages stay as they are, and the feed goes back to normal when you deactivate the plugin.

= Does it work with podcasts? =

Yes. An episode that already has an audio or video file attached to the feed keeps it, and no image enclosure is added next to it, because many players only read one.

= Can I translate the signature on a multilingual site? =

Yes, with WPML or Polylang: the signature and the text of the link are declared to both. If you leave these fields empty, the default text follows the language of your site.

= Can I exclude some posts? =

Yes, with a few lines of code. See the `beanie_rss_feed_tools_enabled` filter in the [documentation for developers](https://github.com/ludobonnet/beanie-rss-feed-tools/blob/main/docs/hooks.md).

== Screenshots ==

1. The same feed in a reader, before and after: shorter posts, featured image and signature.
2. The settings. Every option is off when you install the plugin.
3. The preview of your latest post, as people see it and as feed readers receive it.

== Changelog ==

= 1.0.1 =
* First public version.
