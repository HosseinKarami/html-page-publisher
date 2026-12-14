<?php
/**
 * Settings API integration: page URLs, tracking code, SEO and AI access.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings API registration and sanitization.
 */
class HTMLPP_Settings {

	const OPTION = 'htmlpp_settings';

	/**
	 * Settings API page ids, one per Settings tab that holds fields. Add-ons
	 * that add sections to the original 'htmlpp_settings' page show on the
	 * General tab.
	 */
	const PAGE_GENERAL  = 'htmlpp_settings';
	const PAGE_TRACKING = 'htmlpp_settings_tracking';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
		// The storage .htaccess redirects legacy links to the prefix URL, so
		// it has to be rewritten whenever that prefix changes.
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'refresh_protection' ) );
	}

	/**
	 * Rewrite the storage protection files after a settings change.
	 */
	public static function refresh_protection() {
		HTMLPP_Storage::ensure_dir();
		delete_transient( HTMLPP_Storage::PROTECTION_TRANSIENT );
	}

	/**
	 * Get settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'url_prefix'     => 'pages',
			'subdomain'      => '',
			'head_snippet'   => '',
			'footer_snippet' => '',
			'canonical'      => true,
			'ai_enabled'     => true,
			'file_delivery'  => 'auto',
			'count_views'    => true,
		);
		$saved    = get_option( self::OPTION, array() );
		return wp_parse_args( (array) $saved, $defaults );
	}

	/**
	 * Whether the site owner lets AI assistants use the plugin's abilities.
	 *
	 * @return bool
	 */
	public static function ai_enabled() {
		$settings = self::get_settings();
		return ! empty( $settings['ai_enabled'] );
	}

	/**
	 * Register the setting + sections + fields.
	 */
	public function register() {
		register_setting(
			'htmlpp_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(
					'url_prefix' => 'pages',
					'subdomain'  => '',
				),
			)
		);

		add_settings_section( 'htmlpp_url_section', __( 'Page addresses', 'html-page-publisher' ), null, self::PAGE_GENERAL );

		add_settings_field(
			'url_prefix',
			__( 'Address prefix', 'html-page-publisher' ),
			array( $this, 'field_prefix' ),
			self::PAGE_GENERAL,
			'htmlpp_url_section',
			array( 'label_for' => 'htmlpp-url_prefix' )
		);

		add_settings_field(
			'subdomain',
			__( 'Subdomain', 'html-page-publisher' ),
			array( $this, 'field_subdomain' ),
			self::PAGE_GENERAL,
			'htmlpp_url_section',
			array( 'label_for' => 'htmlpp-subdomain' )
		);

		add_settings_section( 'htmlpp_files_section', __( 'Page files', 'html-page-publisher' ), null, self::PAGE_GENERAL );

		add_settings_field(
			'file_delivery',
			__( 'Load CSS, JavaScript and images', 'html-page-publisher' ),
			array( $this, 'field_file_delivery' ),
			self::PAGE_GENERAL,
			'htmlpp_files_section',
			array( 'label_for' => 'htmlpp-file_delivery' )
		);

		add_settings_section( 'htmlpp_snippets_section', __( 'Code on every page', 'html-page-publisher' ), null, self::PAGE_TRACKING );

		add_settings_field(
			'head_snippet',
			__( 'Head code', 'html-page-publisher' ),
			array( $this, 'field_head_snippet' ),
			self::PAGE_TRACKING,
			'htmlpp_snippets_section',
			array( 'label_for' => 'htmlpp-head_snippet' )
		);

		add_settings_field(
			'footer_snippet',
			__( 'Footer code', 'html-page-publisher' ),
			array( $this, 'field_footer_snippet' ),
			self::PAGE_TRACKING,
			'htmlpp_snippets_section',
			array( 'label_for' => 'htmlpp-footer_snippet' )
		);

		add_settings_section( 'htmlpp_views_section', __( 'Page views', 'html-page-publisher' ), null, self::PAGE_TRACKING );

		add_settings_field(
			'count_views',
			__( 'Count page views', 'html-page-publisher' ),
			array( $this, 'field_count_views' ),
			self::PAGE_TRACKING,
			'htmlpp_views_section',
			array( 'hide_title' => true )
		);

		add_settings_section( 'htmlpp_seo_section', __( 'Search engines', 'html-page-publisher' ), null, self::PAGE_TRACKING );

		add_settings_field(
			'canonical',
			__( 'Canonical link', 'html-page-publisher' ),
			array( $this, 'field_canonical' ),
			self::PAGE_TRACKING,
			'htmlpp_seo_section',
			array( 'hide_title' => true )
		);
	}

	/**
	 * One-line description shown under a section's title.
	 *
	 * @param string $id Section id.
	 * @return string
	 */
	private static function section_description( $id ) {
		switch ( $id ) {
			case 'htmlpp_url_section':
				return __( 'Where your pages live on this site.', 'html-page-publisher' );
			case 'htmlpp_files_section':
				return __( 'How a page’s own CSS, JavaScript and images reach visitors.', 'html-page-publisher' );
			case 'htmlpp_snippets_section':
				return __( 'Analytics (GA4, GTM, Meta Pixel), fonts, a consent banner or a chat widget, added to every published page. A page can leave them out in its own settings.', 'html-page-publisher' );
			case 'htmlpp_views_section':
				return __( 'A simple count per page, shown in the pages list and the editor.', 'html-page-publisher' );
			case 'htmlpp_seo_section':
				return __( 'How search engines see your pages.', 'html-page-publisher' );
		}
		return '';
	}

	/**
	 * Print a Settings API page's sections, one row per section: its title
	 * and description on the left, its fields on the right.
	 *
	 * Replaces do_settings_sections() so the screen matches the rest of the
	 * plugin, while sections and fields that add-ons register still show.
	 *
	 * @param string     $page  Settings API page id.
	 * @param callable[] $after Optional section id => callback printed after its fields.
	 */
	public static function render_sections( $page, array $after = array() ) {
		global $wp_settings_sections, $wp_settings_fields;

		if ( empty( $wp_settings_sections[ $page ] ) ) {
			return;
		}

		foreach ( (array) $wp_settings_sections[ $page ] as $section ) {
			$description = self::section_description( $section['id'] );
			$fields      = isset( $wp_settings_fields[ $page ][ $section['id'] ] ) ? (array) $wp_settings_fields[ $page ][ $section['id'] ] : array();
			?>
			<section class="hp-sset" id="<?php echo esc_attr( $section['id'] ); ?>">
				<div class="hp-sset__intro">
					<h2><?php echo esc_html( $section['title'] ); ?></h2>
					<?php if ( '' !== $description ) : ?>
						<p><?php echo esc_html( $description ); ?></p>
					<?php endif; ?>
				</div>
				<div class="hp-sset__fields">
					<?php
					if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
						call_user_func( $section['callback'], $section );
					}
					foreach ( $fields as $field ) :
						?>
						<div class="hp-field">
							<?php if ( '' === (string) $field['title'] || ! empty( $field['args']['hide_title'] ) ) : ?>
								<?php // The control carries its own label. ?>
							<?php elseif ( ! empty( $field['args']['label_for'] ) ) : ?>
								<label class="hp-label" for="<?php echo esc_attr( $field['args']['label_for'] ); ?>"><?php echo esc_html( $field['title'] ); ?></label>
							<?php else : ?>
								<p class="hp-label"><?php echo esc_html( $field['title'] ); ?></p>
							<?php endif; ?>
							<?php call_user_func( $field['callback'], $field['args'] ); ?>
						</div>
					<?php endforeach; ?>
					<?php
					if ( isset( $after[ $section['id'] ] ) && is_callable( $after[ $section['id'] ] ) ) {
						call_user_func( $after[ $section['id'] ] );
					}
					?>
				</div>
			</section>
			<?php
		}
	}

	/**
	 * Render a snippet textarea.
	 *
	 * @param string $key   Setting key.
	 * @param string $where Description of where it is inserted.
	 */
	private function snippet_field( $key, $where ) {
		$settings = self::get_settings();
		?>
		<textarea
			name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]"
			id="htmlpp-<?php echo esc_attr( $key ); ?>"
			class="hp-input hp-input--code"
			rows="5"
			spellcheck="false"
			autocomplete="off"
		><?php echo esc_textarea( $settings[ $key ] ); ?></textarea>
		<p class="hp-help"><?php echo esc_html( $where ); ?></p>
		<?php
	}

	/**
	 * Head snippet field.
	 */
	public function field_head_snippet() {
		$this->snippet_field( 'head_snippet', __( 'Added just before </head> on every published page. Paste whole tags, like the GA4 or GTM <script> block.', 'html-page-publisher' ) );
	}

	/**
	 * Footer snippet field.
	 */
	public function field_footer_snippet() {
		$this->snippet_field( 'footer_snippet', __( 'Added just before </body>.', 'html-page-publisher' ) );
	}

	/**
	 * Canonical toggle.
	 */
	public function field_canonical() {
		$settings = self::get_settings();
		?>
		<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[canonical]" value="0" />
		<label class="hp-switchrow">
			<span class="hp-switchrow__text">
				<span><?php esc_html_e( 'Add a canonical link', 'html-page-publisher' ); ?></span>
				<span class="hp-help"><?php esc_html_e( 'To pages that don’t have one, so the pages address, a custom path and a subdomain never compete in search.', 'html-page-publisher' ); ?></span>
			</span>
			<input type="checkbox" class="hp-switch" role="switch" name="<?php echo esc_attr( self::OPTION ); ?>[canonical]" value="1" <?php checked( ! empty( $settings['canonical'] ) ); ?> />
		</label>
		<?php
	}

	/**
	 * Page views toggle.
	 */
	public function field_count_views() {
		$settings = self::get_settings();
		?>
		<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[count_views]" value="0" />
		<label class="hp-switchrow">
			<span class="hp-switchrow__text">
				<span><?php esc_html_e( 'Count how many times each page is opened', 'html-page-publisher' ); ?></span>
				<span class="hp-help"><?php esc_html_e( 'Counted on this site: no cookies, nothing sent anywhere, and nothing about visitors is stored, only the number. Bots, link previews and your own visits while logged in aren’t counted.', 'html-page-publisher' ); ?></span>
			</span>
			<input type="checkbox" class="hp-switch" role="switch" name="<?php echo esc_attr( self::OPTION ); ?>[count_views]" value="1" <?php checked( ! empty( $settings['count_views'] ) ); ?> />
		</label>
		<?php
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * Each Settings tab submits only its own fields, so anything missing from
	 * the input keeps its saved value. Checkboxes send a hidden "0" first,
	 * so an unticked box still arrives.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::get_settings();

		// Snippets are raw markup by design (same trust model as uploading a
		// page). Users without unfiltered_html (multisite site admins) are
		// limited to what wp_kses_post() allows.
		foreach ( array( 'head_snippet', 'footer_snippet' ) as $key ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$raw = (string) $input[ $key ];
			if ( '' !== $raw && ! current_user_can( 'unfiltered_html' ) ) {
				$raw = wp_kses_post( $raw );
				if ( trim( $raw ) !== trim( (string) $input[ $key ] ) ) {
					add_settings_error(
						self::OPTION,
						'htmlpp_snippet_filtered',
						__( 'Some markup was removed from a snippet because your account does not have the unfiltered_html capability (script tags and similar are not allowed).', 'html-page-publisher' )
					);
				}
			}
			$out[ $key ] = trim( $raw );
		}

		foreach ( array( 'canonical', 'ai_enabled', 'count_views' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$out[ $key ] = ! empty( $input[ $key ] );
			}
		}

		if ( array_key_exists( 'file_delivery', $input ) ) {
			$choice               = sanitize_key( (string) $input['file_delivery'] );
			$out['file_delivery'] = in_array( $choice, array( HTMLPP_Delivery::AUTO, HTMLPP_Delivery::PAGE_URL, HTMLPP_Delivery::UPLOADS ), true ) ? $choice : HTMLPP_Delivery::AUTO;
		}

		if ( array_key_exists( 'url_prefix', $input ) ) {
			$prefix = sanitize_title( $input['url_prefix'] );
			if ( '' === $prefix ) {
				$prefix = 'pages';
			}

			// Reserved prefixes that would collide with WordPress core routing.
			$reserved = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'feed', 'comments', 'trackback', 'xmlrpc.php' );
			if ( in_array( $prefix, $reserved, true ) ) {
				add_settings_error(
					self::OPTION,
					'htmlpp_reserved_prefix',
					sprintf(
						/* translators: %s: attempted prefix */
						__( '"%s" is reserved and cannot be used as a URL prefix. Falling back to "pages".', 'html-page-publisher' ),
						$prefix
					)
				);
				$prefix = 'pages';
			}
			$out['url_prefix'] = $prefix;
		}

		if ( array_key_exists( 'subdomain', $input ) ) {
			$sub = strtolower( trim( (string) $input['subdomain'] ) );
			// Strip protocol if user pasted a URL.
			$sub = rtrim( (string) preg_replace( '#^https?://#', '', $sub ), '/' );

			if ( '' === $sub || preg_match( '/^[a-z0-9.\-]+\.[a-z]{2,}$/', $sub ) ) {
				$out['subdomain'] = $sub;
			} else {
				add_settings_error(
					self::OPTION,
					'htmlpp_bad_subdomain',
					__( 'Subdomain must be a valid hostname like sales.example.com.', 'html-page-publisher' )
				);
				$out['subdomain'] = '';
			}
		}

		return $out;
	}

	/**
	 * Render the file-delivery field, with what the automatic check found.
	 */
	public function field_file_delivery() {
		$choice  = HTMLPP_Delivery::choice();
		$record  = HTMLPP_Delivery::status();
		$options = array(
			HTMLPP_Delivery::AUTO     => __( 'Automatically (recommended)', 'html-page-publisher' ),
			HTMLPP_Delivery::PAGE_URL => __( 'At the page’s URL, through WordPress', 'html-page-publisher' ),
			HTMLPP_Delivery::UPLOADS  => __( 'Straight from the uploads folder', 'html-page-publisher' ),
		);
		?>
		<div class="hp-choices" role="radiogroup" id="htmlpp-file_delivery">
			<?php foreach ( $options as $value => $label ) : ?>
				<label class="hp-choice">
					<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[file_delivery]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $choice, $value ); ?> />
					<span class="hp-choice__text">
						<span><?php echo esc_html( $label ); ?></span>
						<?php if ( HTMLPP_Delivery::AUTO === $value ) : ?>
							<span class="hp-help"><?php echo esc_html( self::file_delivery_status_text( $record ) ); ?></span>
						<?php elseif ( HTMLPP_Delivery::UPLOADS === $value ) : ?>
							<span class="hp-help"><?php esc_html_e( 'For hosts like WordPress.com that answer requests for CSS, JavaScript and images themselves, so pages show unstyled. Nothing in your HTML changes.', 'html-page-publisher' ); ?></span>
						<?php endif; ?>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * One sentence describing what the automatic file check found.
	 *
	 * @param array $record HTMLPP_Delivery::status().
	 * @return string
	 */
	public static function file_delivery_status_text( array $record ) {
		$status  = isset( $record['status'] ) ? (string) $record['status'] : '';
		$storage = isset( $record['storage'] ) ? (string) $record['storage'] : '';

		if ( '' === $status ) {
			return __( 'Not checked yet. The check runs in the background, or use “Check again”.', 'html-page-publisher' );
		}
		if ( 'normal' === $status ) {
			return __( 'Checked: page files reach WordPress normally, so they load at the page’s URL.', 'html-page-publisher' );
		}
		if ( 'intercepted' === $status && 'open' === $storage ) {
			return __( 'Checked: this host answers file requests itself, so Automatically loads them from the uploads folder.', 'html-page-publisher' );
		}
		if ( 'intercepted' === $status ) {
			return __( 'Checked: this host answers file requests itself, but its uploads folder is blocked too, so pages can’t load their files. Allow access to the plugin’s uploads folder, then check again.', 'html-page-publisher' );
		}
		return __( 'The automatic check couldn’t tell (this site couldn’t reach itself), so files load at the page’s URL. If pages show without their styles or images, choose “Straight from the uploads folder”.', 'html-page-publisher' );
	}

	/**
	 * Render the URL prefix field.
	 */
	public function field_prefix() {
		$settings = self::get_settings();
		$home     = trailingslashit( home_url() );
		?>
		<div class="hp-input hp-input--affix">
			<span class="hp-affix"><?php echo esc_html( preg_replace( '#^https?://#', '', $home ) ); ?></span>
			<input type="text"
				id="htmlpp-url_prefix"
				name="<?php echo esc_attr( self::OPTION ); ?>[url_prefix]"
				value="<?php echo esc_attr( $settings['url_prefix'] ); ?>"
				pattern="[a-z0-9\-]+"
				spellcheck="false"
				autocomplete="off" />
			<span class="hp-affix">/your-page</span>
		</div>
		<p class="hp-help"><?php esc_html_e( 'Changing it moves every page that uses it.', 'html-page-publisher' ); ?></p>
		<?php
	}

	/**
	 * Render the subdomain field.
	 */
	public function field_subdomain() {
		$settings = self::get_settings();
		?>
		<input type="text"
			id="htmlpp-subdomain"
			name="<?php echo esc_attr( self::OPTION ); ?>[subdomain]"
			value="<?php echo esc_attr( $settings['subdomain'] ); ?>"
			class="hp-input hp-input--mono"
			placeholder="sales.example.com"
			spellcheck="false"
			autocomplete="off" />
		<p class="hp-help"><?php esc_html_e( 'Optional. Also serves every page at the root of another hostname, like sales.example.com/your-page.', 'html-page-publisher' ); ?></p>
		<details class="hp-details">
			<summary><?php esc_html_e( 'How to set up a subdomain', 'html-page-publisher' ); ?></summary>
			<ol>
				<li><?php esc_html_e( 'Create a DNS record that points the subdomain at this server.', 'html-page-publisher' ); ?></li>
				<li><?php esc_html_e( 'In your hosting panel or web server, serve the subdomain from this WordPress install.', 'html-page-publisher' ); ?></li>
				<li><?php esc_html_e( 'Enter the hostname here and save. The URL prefix isn’t used on the subdomain.', 'html-page-publisher' ); ?></li>
			</ol>
		</details>
		<?php
	}
}
