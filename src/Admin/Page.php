<?php
/**
 * Settings screen.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools\Admin;

use BeanieRssFeedTools\Feed\Pipeline;
use BeanieRssFeedTools\Feed\Signature;
use BeanieRssFeedTools\Position;
use BeanieRssFeedTools\Settings;

/**
 * Settings > Beanie RSS Feed Tools, built with the Settings API.
 */
final class Page {

	private const SLUG = 'beanie-rss-feed-tools';

	/**
	 * Current settings, read when the screen is displayed.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Connects the screen to WordPress.
	 */
	public function register(): void {
		// Late, so that a menu added by another plugin can be used as parent.
		add_action( 'admin_menu', array( $this, 'add_menu' ), 50 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__, 2 ) . '/beanie-rss-feed-tools.php' ), array( $this, 'add_link' ) );
	}

	/**
	 * Adds the screen to the menu.
	 */
	public function add_menu(): void {
		$screen = add_submenu_page( self::parent_menu(), __( 'Beanie RSS Feed Tools', 'beanie-rss-feed-tools' ), __( 'Beanie RSS Feed Tools', 'beanie-rss-feed-tools' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
		if ( $screen ) {
			add_action( 'admin_print_styles-' . $screen, array( $this, 'add_styles' ) );
		}
	}

	/**
	 * Keeps large images inside the preview.
	 */
	public function add_styles(): void {
		wp_add_inline_style( 'common', '.beanie-rss-feed-tools-preview img{max-width:100%;height:auto}' );
	}

	/**
	 * Adds a link to the screen in the list of plugins.
	 *
	 * @param array<int|string, string> $links Existing links.
	 * @return array<int|string, string>
	 */
	public function add_link( array $links ): array {
		$link = sprintf( '<a href="%1$s">%2$s</a>', esc_url( menu_page_url( self::SLUG, false ) ), esc_html__( 'Settings', 'beanie-rss-feed-tools' ) );

		return array( 'settings' => $link ) + $links;
	}

	/**
	 * Declares the option and its fields.
	 */
	public function register_settings(): void {
		register_setting(
			self::SLUG,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'excerpt', __( 'Post length', 'beanie-rss-feed-tools' ), '__return_null', self::SLUG );
		add_settings_field( 'excerpt', __( 'Shorten posts', 'beanie-rss-feed-tools' ), array( $this, 'excerpt_field' ), self::SLUG, 'excerpt' );
		add_settings_field( 'excerpt_words', __( 'Number of words', 'beanie-rss-feed-tools' ), array( $this, 'excerpt_words_field' ), self::SLUG, 'excerpt', array( 'label_for' => 'beanie-rss-feed-tools-excerpt_words' ) );
		add_settings_field( 'excerpt_link_text', __( 'Link text', 'beanie-rss-feed-tools' ), array( $this, 'excerpt_link_field' ), self::SLUG, 'excerpt', array( 'label_for' => 'beanie-rss-feed-tools-excerpt_link_text' ) );

		add_settings_section( 'image', __( 'Featured image', 'beanie-rss-feed-tools' ), '__return_null', self::SLUG );
		add_settings_field( 'image', __( 'Add the image', 'beanie-rss-feed-tools' ), array( $this, 'image_fields' ), self::SLUG, 'image' );
		add_settings_field( 'image_size', __( 'Image size', 'beanie-rss-feed-tools' ), array( $this, 'image_size_field' ), self::SLUG, 'image', array( 'label_for' => 'beanie-rss-feed-tools-image_size' ) );

		add_settings_section( 'signature', __( 'Signature', 'beanie-rss-feed-tools' ), '__return_null', self::SLUG );
		add_settings_field( 'signature', __( 'Sign posts', 'beanie-rss-feed-tools' ), array( $this, 'signature_field' ), self::SLUG, 'signature' );
		add_settings_field( 'signature_position', __( 'Position', 'beanie-rss-feed-tools' ), array( $this, 'signature_position_field' ), self::SLUG, 'signature' );
		add_settings_field( 'signature_text', __( 'Text', 'beanie-rss-feed-tools' ), array( $this, 'signature_text_field' ), self::SLUG, 'signature', array( 'label_for' => 'beanie-rss-feed-tools-signature_text' ) );
	}

	/**
	 * Prints the screen.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$this->settings = Settings::load();
		$feed_url       = get_feed_link( 'rss2' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Beanie RSS Feed Tools', 'beanie-rss-feed-tools' ); ?></h1>
			<?php
			// WordPress only prints these messages by itself under Settings.
			if ( 'options-general.php' !== self::parent_menu() ) {
				settings_errors();
			}
			$this->notices();
			?>
			<p>
				<?php esc_html_e( 'Feed address:', 'beanie-rss-feed-tools' ); ?>
				<a href="<?php echo esc_url( $feed_url ); ?>"><?php echo esc_html( $feed_url ); ?></a>
			</p>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::SLUG );
				do_settings_sections( self::SLUG );
				submit_button();
				?>
			</form>
			<?php Preview::render(); ?>
			<p class="description"><?php esc_html_e( 'Feed readers and caches can take a few hours to show your changes.', 'beanie-rss-feed-tools' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Prints the image options.
	 */
	public function image_fields(): void {
		echo '<fieldset><legend class="screen-reader-text"><span>' . esc_html__( 'Add the image', 'beanie-rss-feed-tools' ) . '</span></legend>';
		$this->checkbox( 'image_in_content', $this->settings->image_in_content, __( 'At the start of the content, for people', 'beanie-rss-feed-tools' ) );
		echo '<br>';
		$this->checkbox( 'enclosure', $this->settings->enclosure, __( 'As an enclosure, for newsletters and most feed readers', 'beanie-rss-feed-tools' ) );
		echo '<br>';
		$this->checkbox( 'media_rss', $this->settings->media_rss, __( 'As Media RSS, for news aggregators', 'beanie-rss-feed-tools' ) );
		echo '</fieldset>';
	}

	/**
	 * Prints the image size.
	 */
	public function image_size_field(): void {
		$sizes = wp_get_registered_image_subsizes();
		echo '<select id="beanie-rss-feed-tools-image_size" name="' . esc_attr( self::name( 'image_size' ) ) . '">';
		foreach ( Settings::image_sizes() as $size ) {
			$label = __( 'Original image', 'beanie-rss-feed-tools' );
			if ( isset( $sizes[ $size ] ) ) {
				/* translators: 1: name of an image size, 2: maximum width, 3: maximum height, in pixels. */
				$label = sprintf( __( '%1$s (%2$d × %3$d)', 'beanie-rss-feed-tools' ), $size, $sizes[ $size ]['width'], $sizes[ $size ]['height'] );
			}
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $size ), selected( $this->settings->image_size, $size, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Prints the excerpt option.
	 */
	public function excerpt_field(): void {
		$this->checkbox( 'excerpt_enabled', $this->settings->excerpt_enabled, __( 'Shorten posts and add a “Read more” link', 'beanie-rss-feed-tools' ) );
	}

	/**
	 * Prints the number of words.
	 */
	public function excerpt_words_field(): void {
		printf(
			'<input type="number" class="small-text" id="beanie-rss-feed-tools-excerpt_words" name="%1$s" value="%2$d" min="1" max="%3$d" step="1" aria-describedby="beanie-rss-feed-tools-words-help">',
			esc_attr( self::name( 'excerpt_words' ) ),
			(int) $this->settings->excerpt_words,
			(int) Settings::MAX_WORDS
		);
		echo '<p class="description" id="beanie-rss-feed-tools-words-help">' . esc_html__( 'Counted in characters for languages written without spaces.', 'beanie-rss-feed-tools' ) . '</p>';
	}

	/**
	 * Prints the text of the link.
	 */
	public function excerpt_link_field(): void {
		printf(
			'<input type="text" class="regular-text" id="beanie-rss-feed-tools-excerpt_link_text" name="%1$s" value="%2$s" placeholder="%3$s">',
			esc_attr( self::name( 'excerpt_link_text' ) ),
			esc_attr( $this->settings->excerpt_link_text ),
			esc_attr( SiteLanguage::run( static fn(): string => Pipeline::default_link_text() ) )
		);
	}

	/**
	 * Prints the signature option.
	 */
	public function signature_field(): void {
		$this->checkbox( 'signature_enabled', $this->settings->signature_enabled, __( 'Add a signature to each post', 'beanie-rss-feed-tools' ) );
	}

	/**
	 * Prints the position of the signature.
	 */
	public function signature_position_field(): void {
		$labels = array(
			Position::End->value   => __( 'After the content', 'beanie-rss-feed-tools' ),
			Position::Start->value => __( 'Before the content', 'beanie-rss-feed-tools' ),
		);
		echo '<fieldset><legend class="screen-reader-text"><span>' . esc_html__( 'Position', 'beanie-rss-feed-tools' ) . '</span></legend>';
		foreach ( $labels as $value => $label ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label><br>',
				esc_attr( self::name( 'signature_position' ) ),
				esc_attr( $value ),
				checked( $this->settings->signature_position->value, $value, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Prints the text of the signature.
	 */
	public function signature_text_field(): void {
		printf(
			'<textarea class="large-text" rows="3" id="beanie-rss-feed-tools-signature_text" name="%1$s" placeholder="%2$s" aria-describedby="beanie-rss-feed-tools-signature-help">%3$s</textarea>',
			esc_attr( self::name( 'signature_text' ) ),
			esc_attr( SiteLanguage::run( static fn(): string => Signature::default_text() ) ),
			esc_textarea( $this->settings->signature_text )
		);
		echo '<p class="description" id="beanie-rss-feed-tools-signature-help">';
		printf(
			/* translators: 1 to 4: placeholders, such as [post_title]. */
			esc_html__( 'Available: %1$s and %2$s (links), %3$s and %4$s (addresses). Basic HTML is allowed.', 'beanie-rss-feed-tools' ),
			'<code>[post_title]</code>',
			'<code>[site_name]</code>',
			'<code>[post_url]</code>',
			'<code>[site_url]</code>'
		);
		echo '</p>';
	}

	/**
	 * Prints what the user should know about the current settings.
	 */
	private function notices(): void {
		if ( ! $this->settings->modifies_feed() ) {
			$this->notice( 'info', __( 'Your feed is not modified: no option is active yet.', 'beanie-rss-feed-tools' ) );
		}
		if ( $this->settings->signature_enabled && Conflicts::yoast_adds_text() ) {
			$this->notice( 'warning', __( 'Yoast SEO also adds text to each post of your feed. Empty its RSS settings to avoid a double signature.', 'beanie-rss-feed-tools' ) );
		}
		if ( $this->settings->excerpt_enabled && get_option( 'rss_use_excerpt' ) ) {
			$this->notice( 'warning', __( 'Shortening posts has no effect: WordPress already sends summaries only (Settings > Reading).', 'beanie-rss-feed-tools' ) );
		}
	}

	/**
	 * Prints a message.
	 *
	 * @param string $type    Type of notice.
	 * @param string $message Message.
	 */
	private function notice( string $type, string $message ): void {
		wp_admin_notice(
			esc_html( $message ),
			array(
				'type'               => $type,
				'additional_classes' => array( 'inline' ),
			)
		);
	}

	/**
	 * Prints a checkbox.
	 *
	 * @param string $key     Setting.
	 * @param bool   $checked Whether it is checked.
	 * @param string $label   Label.
	 */
	private function checkbox( string $key, bool $checked, string $label ): void {
		printf( '<label><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label>', esc_attr( self::name( $key ) ), checked( $checked, true, false ), esc_html( $label ) );
	}

	/**
	 * Name of a form field.
	 *
	 * @param string $key Setting.
	 */
	private static function name( string $key ): string {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Menu that contains the screen.
	 */
	private static function parent_menu(): string {
		/**
		 * Filters the parent menu of the settings screen.
		 *
		 * @since 1.0.0
		 *
		 * @param string $parent Slug of the parent menu.
		 */
		return (string) apply_filters( 'beanie_rss_feed_tools_admin_parent', 'options-general.php' );
	}
}
