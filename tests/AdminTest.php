<?php
/**
 * Settings screen and uninstallation.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Tests;

use BeanieRssFeedTools\Admin\Page;
use BeanieRssFeedTools\Settings;
use WP_UnitTestCase;

final class AdminTest extends WP_UnitTestCase {

	/** @param array<string, mixed> $settings Stored settings. */
	private function screen( array $settings = array(), string $role = 'administrator' ): string {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		$page = new Page();
		$page->register_settings();
		ob_start();
		$page->render();
		return (string) ob_get_clean();
	}

	public function test_says_when_the_feed_is_not_modified(): void {
		$this->assertStringContainsString( 'Your feed is not modified', $this->screen() );
		$this->assertStringNotContainsString( 'Your feed is not modified', $this->screen( array( 'enclosure' => 1 ) ) );
	}

	public function test_editors_see_nothing(): void {
		$this->assertSame( '', $this->screen( array(), 'editor' ) );
	}

	public function test_form_is_protected(): void {
		$html = $this->screen();

		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertStringContainsString( 'action="options.php"', $html );
	}

	public function test_stored_text_is_escaped(): void {
		$html = $this->screen( array( 'signature_text' => '</textarea><b>x</b>' ) );

		$this->assertStringNotContainsString( '</textarea><b>', $html );
	}

	public function test_preview_uses_saved_settings_and_restores_the_post(): void {
		self::factory()->post->create(
			array(
				'post_title'   => 'Latest',
				'post_content' => 'Hello feed',
			)
		);
		$GLOBALS['post'] = null;
		$html            = $this->screen(
			array(
				'signature_enabled' => 1,
				'signature_text'    => 'Signed here',
			)
		);

		$this->assertStringContainsString( 'Signed here', $html );
		$this->assertStringContainsString( '&lt;content:encoded&gt;', $html );
		$this->assertNull( $GLOBALS['post'] );
	}

	public function test_preview_uses_the_language_of_the_site(): void {
		self::factory()->post->create();
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		update_user_meta( $user, 'locale', 'fr_FR' );
		wp_set_current_user( $user );
		set_current_screen( 'options-general' );
		load_textdomain( 'beanie-rss-feed-tools', dirname( __DIR__ ) . '/languages/beanie-rss-feed-tools-fr_FR.mo', 'fr_FR' );
		update_option( Settings::OPTION, Settings::sanitize( array( 'signature_enabled' => 1 ) ) );
		$page = new Page();
		$page->register_settings();
		ob_start();
		$page->render();
		$html = (string) ob_get_clean();
		unload_textdomain( 'beanie-rss-feed-tools', true );

		$this->assertStringContainsString( 'Adresse du flux', $html );
		$this->assertStringContainsString( '</a> was first published on', $html );
		$this->assertStringContainsString( 'placeholder="Read more"', $html );
	}

	public function test_preview_without_any_post(): void {
		$this->assertStringContainsString( 'Publish a post', $this->screen() );
	}

	public function test_warns_when_the_excerpt_has_no_effect(): void {
		update_option( 'rss_use_excerpt', 1 );

		$this->assertStringContainsString( 'has no effect', $this->screen( array( 'excerpt_enabled' => 1 ) ) );
	}

	public function test_warns_about_a_second_signature(): void {
		$yoast = static fn(): string => 'The post appeared first on';
		add_filter( 'beanie_rss_feed_tools_test_yoast', $yoast );
		if ( ! class_exists( 'WPSEO_Options' ) ) {
			eval( 'class WPSEO_Options { public static function get( $key, $default = null ) { return "rssafter" === $key ? apply_filters( "beanie_rss_feed_tools_test_yoast", "" ) : ""; } }' ); // phpcs:ignore Squiz.PHP.Eval
		}

		$this->assertStringContainsString( 'Yoast SEO', $this->screen( array( 'signature_enabled' => 1 ) ) );
		$this->assertStringNotContainsString( 'Yoast SEO', $this->screen( array() ) );
		remove_filter( 'beanie_rss_feed_tools_test_yoast', $yoast );
		$this->assertStringNotContainsString( 'Yoast SEO', $this->screen( array( 'signature_enabled' => 1 ) ) );
	}

	public function test_menu_parent_can_be_changed(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'beanie_rss_feed_tools_admin_parent', static fn(): string => 'tools.php' );
		( new Page() )->add_menu();

		$this->assertContains( 'beanie-rss-feed-tools', wp_list_pluck( $GLOBALS['submenu']['tools.php'], 2 ) );
	}

	public function test_large_images_stay_inside_the_preview(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		( new Page() )->add_menu();
		do_action( 'admin_print_styles-' . get_plugin_page_hookname( 'beanie-rss-feed-tools', 'options-general.php' ) ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Core hook.

		$this->assertStringContainsString( '.beanie-rss-feed-tools-preview img{max-width:100%', implode( '', (array) wp_styles()->get_data( 'common', 'after' ) ) );
	}

	public function test_uninstall_removes_the_option(): void {
		update_option( Settings::OPTION, Settings::sanitize( array() ) );
		define( 'WP_UNINSTALL_PLUGIN', 'beanie-rss-feed-tools/beanie-rss-feed-tools.php' );
		require dirname( __DIR__ ) . '/uninstall.php';

		$this->assertFalse( get_option( Settings::OPTION ) );
	}
}
