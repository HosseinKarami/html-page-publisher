<?php
/**
 * Admin menus, request handling and page renderers.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menus, request handling (post/redirect/get) and screen renderers.
 */
class HTMLPP_Admin {

	/**
	 * Author website URL (linked from the admin footer attribution).
	 */
	const AUTHOR_URL = 'https://hosseinkarami.com/';

	/**
	 * Support / contact form URL used throughout the plugin.
	 */
	const SUPPORT_URL = 'https://hosseinkarami.com/contact';

	/**
	 * WordPress.org review URL.
	 */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/html-page-publisher/reviews/#new-post';

	/**
	 * Top-level menu slug.
	 */
	const PAGE_SLUG = 'html-page-publisher';

	/**
	 * User meta key storing the review-notice state.
	 */
	const REVIEW_META = 'htmlpp_review_notice';

	/**
	 * How long someone uses the plugin before being asked for a review.
	 */
	const REVIEW_DELAY = 3 * DAY_IN_SECONDS;

	/**
	 * Option: when this site updated to 1.9.0, which starts the "what's new"
	 * notice. Only sites that update from an earlier version have it.
	 */
	const NEWS_OPTION = 'htmlpp_news_since';

	/**
	 * User meta key storing that the "what's new" notice was dismissed.
	 */
	const NEWS_META = 'htmlpp_news_notice';

	/**
	 * How long the "what's new" notice shows before it goes away by itself.
	 */
	const NEWS_DAYS = 30;

	/**
	 * User meta key storing the Pro tips state: 'off', or when each tip last
	 * showed.
	 */
	const TIPS_META = 'htmlpp_pro_tips';

	/**
	 * Days before the same Pro tip shows again.
	 */
	const TIP_GAP_DAYS = 30;

	/**
	 * Hook suffixes (screen IDs) of the screens this class renders.
	 *
	 * @var string[]
	 */
	private $screens = array();

	/**
	 * Output-buffer level the notice capture started at.
	 *
	 * @var int
	 */
	private $notice_buffer_level = 0;

	/**
	 * Admin notices captured on this plugin's screens, waiting for the view
	 * to print them below the hero. Null when there is nothing to print.
	 *
	 * @var string|null
	 */
	private static $notices = null;

	/**
	 * Wire admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'current_screen', array( $this, 'maybe_capture_notices' ) );
		add_action( 'current_screen', array( $this, 'maybe_filter_footer' ) );
		add_action( 'admin_notices', array( $this, 'maybe_review_notice' ) );
		add_action( 'admin_notices', array( $this, 'maybe_news_notice' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( HTMLPP_PLUGIN_FILE ), array( $this, 'plugin_action_links' ) );
		add_filter( 'site_status_tests', array( $this, 'site_status_tests' ) );
	}

	/**
	 * Build a Buy Me a Coffee donate URL with location-specific UTM tracking.
	 *
	 * @deprecated 1.9.0 The plugin no longer links to donations; kept for code that called it.
	 *
	 * @param string $content utm_content tag identifying click source.
	 * @return string
	 */
	public static function donate_url( $content = 'admin' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'html-page-publisher',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'donate',
				'utm_content'  => $content,
			),
			'https://buymeacoffee.com/hosseinkarami'
		);
	}

	/**
	 * Build a support / contact URL with location-specific UTM tracking.
	 *
	 * @param string $content utm_content tag identifying click source.
	 * @return string
	 */
	public static function support_url( $content = 'admin' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'html-page-publisher',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'support',
				'utm_content'  => $content,
			),
			self::SUPPORT_URL
		);
	}

	/**
	 * Admin URL of the pages list.
	 *
	 * @return string
	 */
	public static function list_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Admin URL of a page's editor screen.
	 *
	 * @param string $slug Page slug.
	 * @param string $tab  Optional editor tab: preview, html, files, link or history.
	 * @return string
	 */
	public static function edit_url( $slug, $tab = '' ) {
		$args = array(
			'page'   => self::PAGE_SLUG,
			'action' => 'edit',
			'slug'   => $slug,
		);
		if ( '' !== $tab && in_array( $tab, self::editor_tabs(), true ) ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * The editor's tabs, in order.
	 *
	 * @return string[]
	 */
	public static function editor_tabs() {
		return array_keys( self::editor_tab_labels() );
	}

	/**
	 * The editor's tabs, key => label.
	 *
	 * @param string $slug Page slug, when known.
	 * @return array
	 */
	public static function editor_tab_labels( $slug = '' ) {
		$tabs = array(
			'preview' => __( 'Preview', 'html-page-publisher' ),
			'html'    => __( 'HTML', 'html-page-publisher' ),
			'files'   => __( 'Files', 'html-page-publisher' ),
			'link'    => __( 'Link preview', 'html-page-publisher' ),
			'history' => __( 'History', 'html-page-publisher' ),
		);
		/**
		 * Filter the page editor's tabs. Draw an added tab's panel on
		 * htmlpp_editor_panels as <section class="hp-panel" data-hp-panel="key">.
		 * Add the same keys whatever the slug, so links to them stay valid.
		 *
		 * @since 1.8.0
		 *
		 * @param array  $tabs Key => label.
		 * @param string $slug Page slug ('' when only the keys are needed).
		 */
		$tabs = (array) apply_filters( 'htmlpp_editor_tabs', $tabs, (string) $slug );
		return array_map( 'strval', $tabs );
	}

	/**
	 * Admin URL of the New page screen.
	 *
	 * @return string
	 */
	public static function new_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-new' );
	}

	/**
	 * Admin URL of the AI assistants screen.
	 *
	 * @return string
	 */
	public static function ai_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-ai' );
	}

	/**
	 * Admin URL of the settings screen.
	 *
	 * Settings is one page now. The tab argument is kept for old links:
	 * "ai" goes to the AI assistants screen, anything else to Settings.
	 *
	 * @param string $tab Optional legacy tab: general, tracking or ai.
	 * @return string
	 */
	public static function settings_url( $tab = '' ) {
		if ( 'ai' === $tab ) {
			return self::ai_url();
		}
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-settings' );
	}

	/**
	 * Settings sections that used to be tabs: slug => label. Kept for
	 * add-ons that read it.
	 *
	 * @return array<string,string>
	 */
	public static function settings_tabs() {
		return array(
			'general'  => __( 'General', 'html-page-publisher' ),
			'tracking' => __( 'Tracking & SEO', 'html-page-publisher' ),
			'ai'       => __( 'AI assistants', 'html-page-publisher' ),
		);
	}

	/**
	 * Admin page slugs this plugin renders.
	 *
	 * @return string[]
	 */
	private static function own_pages() {
		return array( self::PAGE_SLUG, self::PAGE_SLUG . '-new', self::PAGE_SLUG . '-ai', self::PAGE_SLUG . '-settings' );
	}

	/*
	|--------------------------------------------------------------------------
	| Request handling (Post → Redirect → Get)
	|--------------------------------------------------------------------------
	*/

	/**
	 * Process form submissions and one-click actions on admin_init — before
	 * any output — then redirect so a browser refresh never re-submits.
	 */
	public function handle_actions() {
		if ( ! current_user_can( HTMLPP_Plugin::capability() ) ) {
			return;
		}

		// "What's new" notice dismissed (it also shows on the Dashboard).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
		if ( isset( $_GET['htmlpp_news'] ) ) {
			check_admin_referer( 'htmlpp_news' );
			update_user_meta( get_current_user_id(), self::NEWS_META, 'dismissed' );
			wp_safe_redirect( remove_query_arg( array( 'htmlpp_news', '_wpnonce' ) ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen selector only; each action verifies its own nonce.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, self::own_pages(), true ) ) {
			return;
		}

		// Pro tips turned off.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
		if ( isset( $_GET['htmlpp_pro_tips'] ) ) {
			check_admin_referer( 'htmlpp_pro_tips' );
			update_user_meta( get_current_user_id(), self::TIPS_META, 'off' );
			wp_safe_redirect( remove_query_arg( array( 'htmlpp_pro_tips', '_wpnonce' ) ) );
			exit;
		}

		// Review-notice choices.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
		if ( isset( $_GET['htmlpp_review'] ) ) {
			check_admin_referer( 'htmlpp_review' );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above.
			$choice = sanitize_key( wp_unslash( $_GET['htmlpp_review'] ) );
			$value  = 'later' === $choice ? (string) ( time() + 30 * DAY_IN_SECONDS ) : 'dismissed';
			update_user_meta( get_current_user_id(), self::REVIEW_META, $value );
			wp_safe_redirect( remove_query_arg( array( 'htmlpp_review', '_wpnonce' ) ) );
			exit;
		}

		// Re-run the direct-access protection probe.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
		if ( isset( $_GET['htmlpp_recheck'] ) ) {
			check_admin_referer( 'htmlpp_recheck' );
			HTMLPP_Delivery::run_check();
			wp_safe_redirect( remove_query_arg( array( 'htmlpp_recheck', '_wpnonce' ) ) );
			exit;
		}

		// A body larger than post_max_size reaches PHP with $_POST and $_FILES
		// already emptied (nonce included), so no handler could run and the
		// edit or upload would silently vanish. Detect it from Content-Length.
		if ( $this->post_body_was_dropped() ) {
			self::set_notice(
				array(
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %s: maximum POST size, e.g. 8 MB */
						__( 'Nothing was saved: the submission was larger than this server’s post_max_size (%s) and PHP discarded it. Ask your host to raise post_max_size and upload_max_filesize, or upload a smaller file.', 'html-page-publisher' ),
						size_format( wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) ) )
					),
				)
			);
			wp_safe_redirect( $this->current_screen_url() );
			exit;
		}

		// Mutations: every form carries htmlpp_nonce; handlers verify it.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Dispatch only; verified inside HTMLPP_Uploader handlers.
		if ( ! isset( $_POST['htmlpp_nonce'] ) ) {
			return;
		}

		$notice = HTMLPP_Uploader::handle_request();
		if ( ! $notice ) {
			return;
		}

		self::set_notice( $notice );

		if ( headers_sent() ) {
			// Extremely unlikely on admin_init; fall through and let the
			// screen render the notice from the transient.
			return;
		}

		wp_safe_redirect( $this->redirect_target( $notice ) );
		exit;
	}

	/**
	 * Whether this is a POST whose body PHP discarded for exceeding
	 * post_max_size (the same check core's media uploader performs).
	 *
	 * @return bool
	 */
	private function post_body_was_dropped() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method || ! empty( $_POST ) || ! empty( $_FILES ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Presence check only.
			return false;
		}
		$length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
		$max    = wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );
		return $length > 0 && $max > 0 && $length > $max;
	}

	/**
	 * URL of the plugin screen the current request targets (page/action/slug).
	 *
	 * @return string
	 */
	private function current_screen_url() {
		$args = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		foreach ( array( 'page', 'action', 'slug' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) {
				$args[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
			}
		}
		// phpcs:enable
		if ( empty( $args['page'] ) ) {
			$args['page'] = self::PAGE_SLUG;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Where to send the browser after a mutation.
	 *
	 * @param array $notice The notice produced by the handler.
	 * @return string
	 */
	private function redirect_target( $notice ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read-only routing; the mutation was already nonce-verified.
		$tab    = isset( $_POST['htmlpp_tab'] ) ? sanitize_key( wp_unslash( $_POST['htmlpp_tab'] ) ) : '';
		$return = isset( $_POST['htmlpp_return'] ) ? sanitize_key( wp_unslash( $_POST['htmlpp_return'] ) ) : '';
		$ok     = in_array( $notice['type'], array( 'success', 'warning' ), true );

		// Publishing from New page (or the sample page) lands on the
		// "it's live" state of that screen. A new version uploaded from the
		// editor goes back to the editor.
		if ( ( isset( $_POST['htmlpp_upload'] ) || isset( $_POST['htmlpp_sample'] ) ) && $ok && ! empty( $notice['slug'] ) ) {
			if ( 'edit' === $return ) {
				return self::edit_url( $notice['slug'], $tab );
			}
			return add_query_arg( 'published', rawurlencode( $notice['slug'] ), self::new_url() );
		}

		// A failed upload goes back where it came from, slug filled in, so
		// only the file needs choosing again.
		if ( isset( $_POST['htmlpp_upload'] ) && ! $ok ) {
			$slug = isset( $_POST['page_slug'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_POST['page_slug'] ) ) ) : '';
			if ( 'edit' === $return && '' !== $slug ) {
				return self::edit_url( $slug, $tab );
			}
			return '' !== $slug ? add_query_arg( 'prefill_slug', $slug, self::new_url() ) : self::new_url();
		}

		// Quick actions from the pages list (switch to draft, make live) stay there.
		if ( 'list' === $return ) {
			return self::list_url();
		}

		// Handlers that moved or created a page tell us where it lives now.
		if ( ! empty( $notice['slug'] ) && $ok ) {
			return self::edit_url( $notice['slug'], $tab );
		}

		foreach ( array( 'htmlpp_save', 'htmlpp_edit', 'htmlpp_restore', 'htmlpp_asset_upload', 'htmlpp_asset_replace', 'htmlpp_asset_delete', 'htmlpp_page_settings', 'htmlpp_page_seo', 'htmlpp_missing_upload', 'htmlpp_fix_ref', 'htmlpp_duplicate', 'htmlpp_reset_preview' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$slug = HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
				return '' !== $slug && HTMLPP_Storage::page_exists( $slug ) ? self::edit_url( $slug, $tab ) : self::list_url();
			}
		}
		// phpcs:enable

		return self::list_url();
	}

	/**
	 * Stash a notice for the current user until the next page load.
	 *
	 * @param array $notice Notice (type, message, raw_html).
	 */
	public static function set_notice( $notice ) {
		set_transient( 'htmlpp_notice_' . get_current_user_id(), $notice, 2 * MINUTE_IN_SECONDS );
	}

	/**
	 * Retrieve and clear the stashed notice for the current user.
	 *
	 * @return array|null
	 */
	public static function take_notice() {
		$key    = 'htmlpp_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( false !== $notice ) {
			delete_transient( $key );
		}
		return is_array( $notice ) ? $notice : null;
	}

	/*
	|--------------------------------------------------------------------------
	| Review prompt
	|--------------------------------------------------------------------------
	*/

	/**
	 * A single, dismissible "leave a review" notice — shown only on the
	 * plugin's own screens, once the site has a public page and has used
	 * the plugin for a few days, and never again once dismissed.
	 */
	public function maybe_review_notice() {
		// Only on the pages list: it's the screen people return to once a
		// page is live, and it keeps the editor and settings quiet.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! current_user_can( HTMLPP_Plugin::capability() ) || ! $screen || 'toplevel_page_' . self::PAGE_SLUG !== $screen->id || $this->is_edit_request() ) {
			return;
		}

		if ( ! $this->review_notice_due( HTMLPP_Storage::page_stats() ) ) {
			return;
		}

		$done_url  = wp_nonce_url( add_query_arg( 'htmlpp_review', 'done' ), 'htmlpp_review' );
		$later_url = wp_nonce_url( add_query_arg( 'htmlpp_review', 'later' ), 'htmlpp_review' );
		?>
		<div class="notice htmlpp-review-notice hp-review" data-htmlpp-later="<?php echo esc_url( $later_url ); ?>">
			<?php echo HTMLPP_Admin_UI::app_icon( 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
			<p class="hp-review__text">
				<strong><?php esc_html_e( 'Is HTML Page Publisher saving you time?', 'html-page-publisher' ); ?></strong>
				<?php esc_html_e( 'A short review on WordPress.org helps others find it.', 'html-page-publisher' ); ?>
			</p>
			<div class="hp-review__actions">
				<a class="hp-btn hp-btn--secondary hp-btn--sm" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener" data-htmlpp-dismiss="<?php echo esc_url( $done_url ); ?>">
					<?php HTMLPP_Admin_UI::e_icon( 'external', 14, 2 ); ?>
					<?php esc_html_e( 'Leave a review', 'html-page-publisher' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span>
				</a>
				<a class="hp-link-quiet" href="<?php echo esc_url( $later_url ); ?>"><?php esc_html_e( 'Not now', 'html-page-publisher' ); ?></a>
				<a class="hp-link-quiet" href="<?php echo esc_url( $done_url ); ?>"><?php esc_html_e( 'Don’t ask again', 'html-page-publisher' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether the review request is due for the current user.
	 *
	 * @param array $stats HTMLPP_Storage::page_stats().
	 * @return bool
	 */
	private function review_notice_due( array $stats ) {
		// "Using the plugin since": the earlier of the install date and the
		// oldest page, so someone upgrading with pages from 1.2.x is not made
		// to wait as if they had just installed.
		$first_use = (int) get_option( 'htmlpp_installed_at', 0 );
		if ( $stats['oldest'] > 0 && ( 0 === $first_use || $stats['oldest'] < $first_use ) ) {
			$first_use = $stats['oldest'];
		}

		$state = get_user_meta( get_current_user_id(), self::REVIEW_META, true );

		return self::review_due( $stats['public'], $first_use, time(), $state );
	}

	/**
	 * Whether the review request should show.
	 *
	 * Asks only once the site has a live page — the moment the plugin has
	 * done its job — and has been in use for a few days. Never again once
	 * dismissed; "Maybe later" snoozes it.
	 *
	 * @param int   $public_pages Published (non-draft) pages.
	 * @param int   $first_use    Timestamp the plugin was first used (0 if unknown).
	 * @param int   $now          Current timestamp.
	 * @param mixed $state        The user's stored choice: '', 'dismissed', or a snooze-until timestamp.
	 * @return bool
	 */
	public static function review_due( $public_pages, $first_use, $now, $state ) {
		if ( (int) $public_pages < 1 ) {
			return false;
		}
		if ( (int) $first_use > 0 && ( (int) $now - (int) $first_use ) < self::REVIEW_DELAY ) {
			return false;
		}
		if ( 'dismissed' === $state ) {
			return false;
		}
		if ( is_numeric( $state ) && (int) $now < (int) $state ) {
			return false;
		}
		return true;
	}

	/*
	|--------------------------------------------------------------------------
	| What's new (1.9.0)
	|--------------------------------------------------------------------------
	*/

	/**
	 * One notice, for sites that updated to 1.9.0: pages now show their
	 * views, and Pro exists. On the Dashboard and the pages list, for 30 days
	 * at most, only on sites with a live page, and never again once
	 * dismissed. Never next to the review request, and never with Pro active.
	 */
	public function maybe_news_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! current_user_can( HTMLPP_Plugin::capability() ) ) {
			return;
		}
		$on_list = 'toplevel_page_' . self::PAGE_SLUG === $screen->id && ! $this->is_edit_request();
		if ( 'dashboard' !== $screen->id && ! $on_list ) {
			return;
		}

		$stats = HTMLPP_Storage::page_stats();
		$due   = self::news_due(
			(int) get_option( self::NEWS_OPTION, 0 ),
			time(),
			$stats['public'],
			get_user_meta( get_current_user_id(), self::NEWS_META, true ),
			/** This filter is documented in includes/class-htmlpp-admin-ui.php */
			(bool) apply_filters( 'htmlpp_show_pro_link', true )
		);
		if ( ! $due || ( $on_list && $this->review_notice_due( $stats ) ) ) {
			return;
		}

		$dismiss = wp_nonce_url( add_query_arg( 'htmlpp_news', 'dismiss' ), 'htmlpp_news' );
		$pro     = HTMLPP_Admin_UI::pro_url( $on_list ? 'news-list' : 'news-dashboard' );
		$title   = HTMLPP_Views::enabled()
			? __( 'HTML Page Publisher now shows how many views each page gets.', 'html-page-publisher' )
			: __( 'New for HTML Page Publisher: Pro.', 'html-page-publisher' );
		$body    = __( 'Want to know which version of a page works better? HTML Page Publisher Pro adds A/B tests, visitor sources, scheduling and password pages. Everything you use today stays free.', 'html-page-publisher' );

		// The Dashboard doesn't load the plugin's stylesheet: a few rules give
		// the notice the same card look as on the plugin's own screens.
		if ( ! $on_list ) {
			echo '<style>.htmlpp-news-notice.notice{display:flex;align-items:center;gap:16px;padding:12px 16px;margin:16px 0;background:#fff;border:1px solid #dcdcde;border-radius:10px;box-shadow:none}.htmlpp-news-notice .hp-review__text{flex:1;min-width:0;margin:0;color:#3c434a}.htmlpp-news-notice .hp-review__text strong{color:#1d2327}.htmlpp-news-notice .hp-review__actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px}.htmlpp-news-notice .hp-review__actions .button{margin:0}.htmlpp-news-notice svg{flex:none}@media (max-width:782px){.htmlpp-news-notice.notice{flex-wrap:wrap}}</style>';
		}
		?>
		<div class="notice htmlpp-news-notice hp-review">
			<?php echo HTMLPP_Admin_UI::app_icon( 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
			<p class="hp-review__text"><strong><?php echo esc_html( $title ); ?></strong> <?php echo esc_html( $body ); ?></p>
			<div class="hp-review__actions">
				<a class="<?php echo $on_list ? 'hp-btn hp-btn--secondary hp-btn--sm' : 'button'; ?>" href="<?php echo esc_url( $pro ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'See what Pro adds', 'html-page-publisher' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span>
				</a>
				<?php if ( ! $on_list ) : ?>
					<a href="<?php echo esc_url( self::list_url() ); ?>"><?php esc_html_e( 'Your pages', 'html-page-publisher' ); ?></a>
				<?php endif; ?>
				<a class="hp-link-quiet" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'html-page-publisher' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether the "what's new" notice should show.
	 *
	 * @param int   $since        When the site updated to 1.9.0 (0: it didn't; a new install).
	 * @param int   $now          Current timestamp.
	 * @param int   $public_pages Live pages.
	 * @param mixed $state        The user's stored choice: '' or 'dismissed'.
	 * @param bool  $pro_link     Whether links to Pro show (false once Pro is active).
	 * @return bool
	 */
	public static function news_due( $since, $now, $public_pages, $state, $pro_link ) {
		if ( ! $pro_link || (int) $since <= 0 || (int) $public_pages < 1 || 'dismissed' === $state ) {
			return false;
		}
		return (int) $now - (int) $since < self::NEWS_DAYS * DAY_IN_SECONDS;
	}

	/*
	|--------------------------------------------------------------------------
	| Pro tips
	|--------------------------------------------------------------------------
	*/

	/**
	 * Whether a Pro tip may show: tips aren't turned off, and this one
	 * hasn't shown in the last TIP_GAP_DAYS.
	 *
	 * @param mixed  $state 'off', or tip => last shown timestamp.
	 * @param string $tip   Tip key.
	 * @param int    $now   Current timestamp.
	 * @return bool
	 */
	public static function tip_due( $state, $tip, $now ) {
		if ( 'off' === $state ) {
			return false;
		}
		$last = is_array( $state ) && isset( $state[ $tip ] ) ? (int) $state[ $tip ] : 0;
		return (int) $now - $last >= self::TIP_GAP_DAYS * DAY_IN_SECONDS;
	}

	/**
	 * The line under a notice suggesting the Pro feature that fits what the
	 * user just did, if it's due; records that it showed.
	 *
	 * @param string $tip ab (after Duplicate) or schedule (after switching to Draft).
	 * @return string HTML, or '' when no tip shows.
	 */
	public static function pro_tip( $tip ) {
		$tips = array(
			'ab'       => __( 'Making a second version to compare? HTML Page Publisher Pro sends visitors to both and tells you which one works better.', 'html-page-publisher' ),
			'schedule' => __( 'Taking a page down for a while? With HTML Page Publisher Pro you can set when a page goes live and when it ends.', 'html-page-publisher' ),
		);
		/** This filter is documented in includes/class-htmlpp-admin-ui.php */
		if ( ! isset( $tips[ $tip ] ) || ! apply_filters( 'htmlpp_show_pro_link', true ) ) {
			return '';
		}
		$user  = get_current_user_id();
		$state = get_user_meta( $user, self::TIPS_META, true );
		if ( ! self::tip_due( $state, $tip, time() ) ) {
			return '';
		}
		$state         = is_array( $state ) ? $state : array();
		$state[ $tip ] = time();
		update_user_meta( $user, self::TIPS_META, $state );

		return sprintf(
			'<p class="hp-notice__tip">%1$s <a href="%2$s" target="_blank" rel="noopener">%3$s<span class="screen-reader-text"> %4$s</span></a><a class="hp-link-quiet" href="%5$s">%6$s</a></p>',
			esc_html( $tips[ $tip ] ),
			esc_url( HTMLPP_Admin_UI::pro_url( 'tip-' . $tip ) ),
			esc_html__( 'See how', 'html-page-publisher' ),
			esc_html__( '(opens in a new tab)', 'html-page-publisher' ),
			esc_url( wp_nonce_url( add_query_arg( 'htmlpp_pro_tips', 'off' ), 'htmlpp_pro_tips' ) ),
			esc_html__( 'Don’t show tips about Pro', 'html-page-publisher' )
		);
	}

	/**
	 * Whether the current screen belongs to this plugin.
	 *
	 * @return bool
	 */
	private function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, self::PAGE_SLUG );
	}

	/*
	|--------------------------------------------------------------------------
	| Admin notices
	|--------------------------------------------------------------------------
	*/

	/**
	 * On this plugin's screens, capture every admin notice so the view can
	 * print it below the hero.
	 *
	 * WordPress prints notices above the page, and its script then moves
	 * only standard, non-inline ones below `.wp-header-end`. The rest (the
	 * "WordPress X is available" nag, inline notices, other plugins' custom
	 * banners) would stay above the full-bleed hero and get squashed.
	 *
	 * @param WP_Screen|null $screen Current screen.
	 */
	public function maybe_capture_notices( $screen ) {
		if ( ! $screen || ! in_array( $screen->id, array_filter( $this->screens ), true ) ) {
			return;
		}
		add_action( 'admin_notices', array( $this, 'start_notice_capture' ), PHP_INT_MIN );
		add_action( 'all_admin_notices', array( $this, 'end_notice_capture' ), PHP_INT_MAX );
		// Fallback for a screen that never prints them: a notice is never lost.
		add_action( 'in_admin_footer', array( __CLASS__, 'print_notices' ) );
	}

	/**
	 * Start buffering notice output (first admin_notices callback).
	 */
	public function start_notice_capture() {
		ob_start();
		$this->notice_buffer_level = ob_get_level();
	}

	/**
	 * Stop buffering notice output (last all_admin_notices callback).
	 */
	public function end_notice_capture() {
		if ( ! $this->notice_buffer_level || ob_get_level() < $this->notice_buffer_level ) {
			return; // Capture never started, or a notice closed our buffer and its output already went out.
		}
		while ( ob_get_level() > $this->notice_buffer_level ) {
			ob_end_flush(); // Fold buffers a notice left open into ours.
		}
		$captured                  = ob_get_clean();
		$this->notice_buffer_level = 0;
		self::$notices             = '' !== trim( (string) $captured ) ? (string) $captured : null;
	}

	/**
	 * Print the notices captured on this screen, once. Views call it just
	 * before `.wp-header-end`.
	 */
	public static function print_notices() {
		if ( null === self::$notices ) {
			return;
		}
		$notices       = self::$notices;
		self::$notices = null;
		echo $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Notices already rendered by WordPress and other plugins on admin_notices.
	}

	/*
	|--------------------------------------------------------------------------
	| Footer, help tabs, plugin-list links
	|--------------------------------------------------------------------------
	*/

	/**
	 * On plugin admin screens: replace WP's default admin footer
	 * and register contextual help tabs (Overview / FAQ / Support).
	 */
	public function maybe_filter_footer() {
		if ( ! $this->is_plugin_screen() ) {
			return;
		}
		add_filter( 'admin_footer_text', array( $this, 'footer_text' ) );
		add_filter( 'update_footer', array( $this, 'footer_version' ), 11 );
		$this->register_help_tabs( get_current_screen() );
	}

	/**
	 * Register WP help tabs (the slide-down panel under the screen title).
	 *
	 * @param WP_Screen $screen Current admin screen.
	 */
	private function register_help_tabs( $screen ) {
		$base_url    = HTMLPP_Storage::public_page_url( 'your-slug' );
		$storage     = ltrim( wp_make_link_relative( HTMLPP_Storage::base_url() ), '/' );
		$support_url = self::support_url( 'help-tab-support' );

		$screen->add_help_tab(
			array(
				'id'      => 'htmlpp-overview',
				'title'   => __( 'Overview', 'html-page-publisher' ),
				'content' =>
					'<p>' . esc_html__( 'HTML Page Publisher serves standalone HTML files (pages made with Claude or ChatGPT, or written by hand) at clean addresses on your own site, outside your theme. Upload a single file or a ZIP of its folder, keep drafts private with a preview link, and give any page its own path or make it the front page.', 'html-page-publisher' ) . '</p>' .
					'<p><strong>' . esc_html__( 'Publish in three steps:', 'html-page-publisher' ) . '</strong></p>' .
					'<ol>' .
					'<li>' . esc_html__( 'Open New page and drop your HTML file, or a ZIP of its folder. Markup that Claude adds to its exports is cleaned up automatically.', 'html-page-publisher' ) . '</li>' .
					'<li>' . esc_html__( 'Check the address. It comes from the page title, and you can change it.', 'html-page-publisher' ) . '</li>' .
					'<li>' . esc_html__( 'Add any image or file the page uses that wasn’t in the upload, then publish it live or as a draft.', 'html-page-publisher' ) . '</li>' .
					'</ol>' .
					'<p>' . sprintf(
						/* translators: %s: example URL */
						esc_html__( 'Your page will be served at %s. Change the prefix or wire up a subdomain in Settings.', 'html-page-publisher' ),
						'<code>' . esc_html( $base_url ) . '</code>'
					) . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'htmlpp-faq',
				'title'   => __( 'FAQ', 'html-page-publisher' ),
				'content' =>
					'<p><strong>' . esc_html__( 'Where are uploaded pages stored?', 'html-page-publisher' ) . '</strong><br>' .
					sprintf(
						/* translators: %s: storage directory path */
						esc_html__( 'In %s. Each page has its own folder with an index.html and an assets/ subfolder. The plugin blocks direct access to that folder so pages are only served at their public URL — Settings shows whether your web server honours it (nginx needs one extra rule).', 'html-page-publisher' ),
						'<code>/' . esc_html( $storage ) . '/&lt;slug&gt;/</code>'
					) . '</p>' .
					'<p><strong>' . esc_html__( 'How does the subdomain feature work?', 'html-page-publisher' ) . '</strong><br>' .
					esc_html__( 'Point a subdomain at the same server (DNS + host config), then enter the hostname in Settings → Subdomain. Pages will also be served at https://your-subdomain/your-slug/.', 'html-page-publisher' ) . '</p>' .
					'<p><strong>' . esc_html__( 'Is it safe to upload arbitrary HTML?', 'html-page-publisher' ) . '</strong><br>' .
					esc_html__( 'Only administrators can upload. Page HTML is served as-is, including any <script> tags, so only upload HTML you trust. SVG files are different: every SVG is sanitized on upload (scripts, event handlers and unsafe links are removed) and served in a sandbox, so an SVG can never run script on your site.', 'html-page-publisher' ) . '</p>' .
					'<p><strong>' . esc_html__( 'Will uninstalling delete my pages?', 'html-page-publisher' ) . '</strong><br>' .
					esc_html__( 'No. Uninstall removes the plugin’s settings but keeps your pages, their version history, and each page’s metadata (so a reinstall never republishes a former draft). Delete the two uploads folders manually if you want everything gone.', 'html-page-publisher' ) . '</p>' .
					'<p><strong>' . esc_html__( 'Can Claude, ChatGPT or a script publish for me?', 'html-page-publisher' ) . '</strong><br>' .
					sprintf(
						/* translators: %s: link to the AI assistants settings tab */
						esc_html__( 'Yes. On WordPress 6.9 or later, AI assistants connect through an MCP plugin: %s walks you through it. Scripts can use the REST API at /wp-json/htmlpp/v1 with an application password, or WP-CLI commands under "wp htmlpp".', 'html-page-publisher' ),
						'<a href="' . esc_url( self::ai_url() ) . '">' . esc_html__( 'AI assistants', 'html-page-publisher' ) . '</a>'
					) . '</p>' .
					'<p><strong>' . esc_html__( 'Does it work with caching / CDNs?', 'html-page-publisher' ) . '</strong><br>' .
					esc_html__( 'Yes. Pages are served with ETag and Last-Modified headers and answer conditional requests with 304, so browsers and CDNs revalidate cheaply. Edits show immediately. Use the htmlpp_cache_max_age filter to let CDNs cache the HTML itself.', 'html-page-publisher' ) . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'htmlpp-support',
				'title'   => __( 'Support', 'html-page-publisher' ),
				'content' =>
					'<p>' . esc_html__( 'Found a bug, have a feature request, or just need a hand? I read every message.', 'html-page-publisher' ) . '</p>' .
					'<p>' .
						'<strong>' . esc_html__( 'Contact:', 'html-page-publisher' ) . '</strong> ' .
						'<a href="' . esc_url( $support_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open contact form', 'html-page-publisher' ) . '</a>' .
					'</p>' .
					'<p>' . esc_html__( 'When reaching out, please include:', 'html-page-publisher' ) . '</p>' .
					'<ul style="list-style:disc;padding-left:20px;">' .
					'<li>' . esc_html__( 'WordPress version and PHP version', 'html-page-publisher' ) . '</li>' .
					'<li>' . sprintf(
						/* translators: %s: plugin version number */
						esc_html__( 'Plugin version (%s)', 'html-page-publisher' ),
						esc_html( HTMLPP_VERSION )
					) . '</li>' .
					'<li>' . esc_html__( 'Steps to reproduce the issue', 'html-page-publisher' ) . '</li>' .
					'<li>' . esc_html__( 'Any error messages or screenshots', 'html-page-publisher' ) . '</li>' .
					'</ul>' .
					'<p>' . sprintf(
						/* translators: 1: opening <a> for the review link, 2: closing </a> */
						esc_html__( 'Enjoying the plugin? %1$sA review on WordPress.org%2$s helps other people find it.', 'html-page-publisher' ),
						'<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener">',
						'</a>'
					) . '</p>',
			)
		);

		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__( 'For more information', 'html-page-publisher' ) . '</strong></p>' .
			'<p><a href="https://wordpress.org/plugins/html-page-publisher/" target="_blank" rel="noopener">' . esc_html__( 'Plugin homepage', 'html-page-publisher' ) . '</a></p>' .
			'<p><a href="https://wordpress.org/support/plugin/html-page-publisher/" target="_blank" rel="noopener">' . esc_html__( 'Community forum', 'html-page-publisher' ) . '</a></p>' .
			'<p><a href="' . esc_url( self::support_url( 'help-sidebar-support' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Contact support', 'html-page-publisher' ) . '</a></p>' .
			'<p><a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Leave a review', 'html-page-publisher' ) . '</a></p>'
		);
	}

	/**
	 * Left-side admin footer text — attribution, support and a review link.
	 *
	 * @param string $text Default footer text.
	 * @return string
	 */
	public function footer_text( $text ) {
		$author_link  = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( self::AUTHOR_URL ),
			esc_html__( 'Hossein Karami', 'html-page-publisher' )
		);
		$support_link = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( self::support_url( 'admin-footer-support' ) ),
			esc_html__( 'Contact support', 'html-page-publisher' )
		);
		$review_link  = sprintf(
			'<a class="htmlpp-footer-review" href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( self::REVIEW_URL ),
			esc_html__( 'Leave a review', 'html-page-publisher' )
		);

		return sprintf(
			/* translators: 1: author link (Hossein Karami), 2: support link, 3: review link */
			__( 'HTML Page Publisher plugin developed by %1$s. Need help? %2$s. Enjoying the plugin? %3$s.', 'html-page-publisher' ),
			$author_link,
			$support_link,
			$review_link
		);
	}

	/**
	 * Right-side admin footer text — plugin version (overrides WP version).
	 *
	 * @param string $text Default version text.
	 * @return string
	 */
	public function footer_version( $text ) {
		return sprintf(
			/* translators: %s: plugin version number */
			esc_html__( 'Version %s', 'html-page-publisher' ),
			esc_html( HTMLPP_VERSION )
		);
	}

	/**
	 * Add Settings and Get Pro to the plugin's action links.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::settings_url() ),
			esc_html__( 'Settings', 'html-page-publisher' )
		);
		array_unshift( $links, $settings );
		/** This filter is documented in includes/class-htmlpp-admin-ui.php */
		if ( apply_filters( 'htmlpp_show_pro_link', true ) ) {
			$links['htmlpp-pro'] = sprintf(
				'<a href="%s" target="_blank" rel="noopener" style="color:#2d46ff;font-weight:600;">%s<span class="screen-reader-text"> %s</span></a>',
				esc_url( HTMLPP_Admin_UI::pro_url( 'plugin-action' ) ),
				esc_html__( 'Get Pro', 'html-page-publisher' ),
				esc_html__( '(opens in a new tab)', 'html-page-publisher' )
			);
		}
		return $links;
	}

	/**
	 * Add a Support link to this plugin's row in the WP plugins list.
	 *
	 * @param array  $links Existing meta links.
	 * @param string $file  Plugin file path being filtered.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( plugin_basename( HTMLPP_PLUGIN_FILE ) !== $file ) {
			return $links;
		}
		$extra = array(
			'htmlpp-support' => sprintf(
				'<a href="%s" target="_blank" rel="noopener">%s</a>',
				esc_url( self::support_url( 'plugin-row-support' ) ),
				esc_html__( 'Support', 'html-page-publisher' )
			),
		);
		return array_merge( $links, $extra );
	}

	/**
	 * Print the install / activate control for an MCP plugin on the AI
	 * assistants tab.
	 *
	 * @param string $file Plugin file, e.g. mcp-adapter/mcp-adapter.php.
	 * @param string $slug WordPress.org slug.
	 * @param string $name Plugin name.
	 * @param array  $ai   HTMLPP_Abilities::status().
	 */
	public static function mcp_plugin_action( $file, $slug, $name, $ai ) {
		if ( in_array( $file, $ai['active'], true ) ) {
			echo '<span class="htmlpp-pill htmlpp-pill--ready">' . esc_html__( 'Active', 'html-page-publisher' ) . '</span>';
			return;
		}
		if ( in_array( $file, $ai['installed'], true ) ) {
			if ( current_user_can( 'activate_plugins' ) ) {
				printf(
					'<a class="htmlpp-button-ghost htmlpp-button--sm" href="%s">%s</a>',
					esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ),
					/* translators: %s: plugin name */
					esc_html( sprintf( __( 'Activate %s', 'html-page-publisher' ), $name ) )
				);
				return;
			}
		} elseif ( current_user_can( 'install_plugins' ) ) {
			printf(
				'<a class="htmlpp-button-ghost htmlpp-button--sm thickbox open-plugin-details-modal" href="%s">%s</a>',
				esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=600' ) ),
				/* translators: %s: plugin name */
				esc_html( sprintf( __( 'Install %s', 'html-page-publisher' ), $name ) )
			);
			return;
		}
		/* translators: %s: plugin name */
		echo '<span class="htmlpp-muted">' . esc_html( sprintf( __( 'Ask an administrator to install %s.', 'html-page-publisher' ), $name ) ) . '</span>';
	}

	/**
	 * Print a dark code block with a Copy button. {{AUTH}} and {{PASSWORD}}
	 * become placeholders that the AI assistants screen fills in.
	 *
	 * @param string $label Shown in the block's top bar, e.g. Terminal.
	 * @param string $code  The code.
	 * @param string $id    Unique element id.
	 */
	public static function code_block( $label, $code, $id ) {
		$html    = str_replace(
			array( '{{AUTH}}', '{{PASSWORD}}' ),
			array(
				'<span class="htmlpp-token" data-htmlpp-token="auth">' . esc_html__( 'CREATE-A-PASSWORD-IN-THE-STEP-ABOVE', 'html-page-publisher' ) . '</span>',
				'<span class="htmlpp-token" data-htmlpp-token="password">' . esc_html__( 'CREATE-A-PASSWORD-IN-THE-STEP-ABOVE', 'html-page-publisher' ) . '</span>',
			),
			esc_html( $code )
		);
		$allowed = array(
			'span' => array(
				'class'             => true,
				'data-htmlpp-token' => true,
			),
		);
		?>
		<div class="htmlpp-codeblock">
			<div class="htmlpp-codeblock__bar">
				<span class="htmlpp-codeblock__label"><?php echo esc_html( $label ); ?></span>
				<?php self::copy_button( '#' . $id ); ?>
			</div>
			<pre class="htmlpp-codeblock__code"><code id="<?php echo esc_attr( $id ); ?>"><?php echo wp_kses( $html, $allowed ); ?></code></pre>
		</div>
		<?php
	}

	/**
	 * Print a small Copy button.
	 *
	 * @param string $target CSS selector of the element whose text it copies.
	 * @param string $text   Or the text itself, when there is no element.
	 */
	public static function copy_button( $target, $text = '' ) {
		?>
		<button type="button" class="htmlpp-copy" <?php echo '' !== $target ? 'data-htmlpp-copy="' . esc_attr( $target ) . '"' : 'data-htmlpp-copy-text="' . esc_attr( $text ) . '"'; ?>>
			<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
				<path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
			</svg>
			<span class="htmlpp-copy__label"><?php esc_html_e( 'Copy', 'html-page-publisher' ); ?></span>
		</button>
		<?php
	}

	/**
	 * Add the storage protection check to Tools → Site Health.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public function site_status_tests( $tests ) {
		$tests['direct']['htmlpp_storage_protection'] = array(
			'label' => __( 'HTML Page Publisher storage protection', 'html-page-publisher' ),
			'test'  => array( $this, 'site_health_protection' ),
		);
		return $tests;
	}

	/**
	 * Site Health result for the storage protection check.
	 *
	 * @return array
	 */
	public function site_health_protection() {
		$result = HTMLPP_Storage::direct_access_status();
		$status = isset( $result['status'] ) ? $result['status'] : 'unknown';
		$rule   = '<pre><code>' . esc_html( HTMLPP_Storage::nginx_rule() ) . '</code></pre>';
		$action = sprintf(
			'<p><a href="%s">%s</a></p>',
			esc_url( wp_nonce_url( add_query_arg( 'htmlpp_recheck', '1', self::settings_url( 'general' ) ), 'htmlpp_recheck' ) ),
			esc_html__( 'Check again', 'html-page-publisher' )
		);
		$badge  = array(
			'label' => __( 'Security', 'html-page-publisher' ),
			'color' => 'blue',
		);

		if ( 'blocked' === $status ) {
			return array(
				'label'       => __( 'HTML Page Publisher’s page files are protected', 'html-page-publisher' ),
				'status'      => 'good',
				'badge'       => $badge,
				'description' => '<p>' . esc_html__( 'Pages open only at their public URL. Requests straight to the plugin’s uploads folder are refused, so drafts stay private.', 'html-page-publisher' ) . '</p>',
				'actions'     => '',
				'test'        => 'htmlpp_storage_protection',
			);
		}

		if ( 'open' === $status && HTMLPP_Delivery::UPLOADS === HTMLPP_Delivery::mode() ) {
			return array(
				'label'       => __( 'HTML Page Publisher’s pages load their files from the uploads folder', 'html-page-publisher' ),
				'status'      => 'good',
				'badge'       => $badge,
				'description' => '<p>' . esc_html__( 'This host answers requests for CSS, JavaScript and image files itself, so pages load those files straight from the plugin’s uploads folder. Keep that folder reachable: blocking it breaks your pages. Anyone who guesses a page’s folder can open its files, drafts included.', 'html-page-publisher' ) . '</p>',
				'actions'     => $action,
				'test'        => 'htmlpp_storage_protection',
			);
		}

		if ( 'open' === $status ) {
			return array(
				'label'       => __( 'HTML Page Publisher’s page files can be opened directly', 'html-page-publisher' ),
				'status'      => 'recommended',
				'badge'       => $badge,
				'description' => '<p>' . esc_html__( 'Your web server doesn’t apply the .htaccess rules the plugin writes (usual on nginx, or Apache with AllowOverride None). Pages still work, but anyone who guesses a page’s folder can open its files directly, drafts included. On nginx, add this to your server block and reload:', 'html-page-publisher' ) . '</p>' . $rule,
				'actions'     => $action,
				'test'        => 'htmlpp_storage_protection',
			);
		}

		return array(
			'label'       => __( 'HTML Page Publisher couldn’t check its storage protection', 'html-page-publisher' ),
			'status'      => 'recommended',
			'badge'       => $badge,
			'description' => '<p>' . esc_html__( 'The site couldn’t request its own uploads folder, so the plugin can’t tell whether page files are protected. On Apache and LiteSpeed its .htaccess rules apply by themselves. On nginx, add this to your server block:', 'html-page-publisher' ) . '</p>' . $rule,
			'actions'     => $action,
			'test'        => 'htmlpp_storage_protection',
		);
	}

	/*
	|--------------------------------------------------------------------------
	| Assets and menus
	|--------------------------------------------------------------------------
	*/

	/**
	 * Enqueue admin CSS/JS — only on this plugin's pages.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}

		add_filter( 'admin_body_class', array( $this, 'add_body_class' ) );

		wp_enqueue_style(
			'htmlpp-admin',
			HTMLPP_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			self::asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			'htmlpp-admin',
			HTMLPP_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			self::asset_version( 'assets/js/admin.js' ),
			true
		);

		// The AI assistants screen opens MCP plugins' details in core's plugin modal.
		$is_ai = false !== strpos( (string) $hook_suffix, self::PAGE_SLUG . '-ai' );
		if ( $is_ai && current_user_can( 'install_plugins' ) ) {
			add_thickbox();
			wp_enqueue_script( 'plugin-install' );
		}

		wp_localize_script(
			'htmlpp-admin',
			'htmlppL10n',
			array(
				'copied'      => __( 'Copied', 'html-page-publisher' ),
				'unsaved'     => __( 'You have unsaved changes to this page.', 'html-page-publisher' ),
				/* translators: %s: search text */
				'noMatches'   => __( 'No pages match “%s”', 'html-page-publisher' ),
				'cancel'      => __( 'Cancel', 'html-page-publisher' ),
				'confirm'     => __( 'Confirm', 'html-page-publisher' ),
				'readError'   => __( 'This file couldn’t be read. Choose it again.', 'html-page-publisher' ),
				'wrongType'   => __( 'Choose an .html or .htm file, or a .zip of the page’s folder.', 'html-page-publisher' ),
				'zipNoIndex'  => __( 'The ZIP has no index.html at its top level, so it can’t be published. Put index.html in the folder’s root and zip it again.', 'html-page-publisher' ),
				'noZip'       => __( 'This server can’t open ZIP files. Upload the HTML file and add its other files separately.', 'html-page-publisher' ),
				/* translators: 1: number of files in a ZIP, 2: total size, e.g. 2.4 MB */
				'zipSummary'  => __( 'index.html and %1$d files, %2$s', 'html-page-publisher' ),
				/* translators: %s: file size, e.g. 48 KB */
				'htmlSummary' => __( 'HTML file, %s', 'html-page-publisher' ),
				'pasteEmpty'  => __( 'Paste the page’s HTML code first.', 'html-page-publisher' ),
				'pasteFailed' => __( 'This browser can’t use pasted code. Save it as an .html file and upload that instead.', 'html-page-publisher' ),
				'pastedName'  => __( 'Pasted code', 'html-page-publisher' ),
				'missing'     => __( 'Missing', 'html-page-publisher' ),
				'added'       => __( 'Added', 'html-page-publisher' ),
				/* translators: %s: file name, e.g. lamp.png */
				'dropMissing' => __( 'Drop %s here, or', 'html-page-publisher' ),
				'chooseIt'    => __( 'choose it', 'html-page-publisher' ),
				'noRefs'      => __( 'The page doesn’t use any other files.', 'html-page-publisher' ),
				'zipFiles'    => __( 'Files in the ZIP are checked after you publish.', 'html-page-publisher' ),
				'liveHelp'    => __( 'Live pages are public and listed for search engines.', 'html-page-publisher' ),
				'draftHelp'   => __( 'Hidden until you publish it. You get a private preview link.', 'html-page-publisher' ),
				/* translators: %s: page slug */
				'taken'       => __( '%s is already a page. Publishing replaces it, and its current version is kept in its history.', 'html-page-publisher' ),
				'replaceIt'   => __( 'Replace it', 'html-page-publisher' ),
				'takenLocked' => __( 'That address is already a page, and replacing pages is turned off on this site. Choose another address.', 'html-page-publisher' ),
				'noPreview'   => __( 'The preview appears once you choose a file.', 'html-page-publisher' ),
				'zipPreview'  => __( 'A ZIP’s preview appears after you publish it.', 'html-page-publisher' ),
			)
		);

		if ( $is_ai ) {
			wp_localize_script(
				'htmlpp-admin',
				'htmlppConnect',
				array(
					'restUrl'  => rest_url( 'wp/v2/users/me/application-passwords' ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'username' => wp_get_current_user()->user_login,
					/* translators: 1: AI app name, e.g. Claude Code, 2: date and time */
					'appName'  => __( '%1$s (HTML Page Publisher, %2$s)', 'html-page-publisher' ),
					'creating' => __( 'Creating…', 'html-page-publisher' ),
					/* translators: %s: application password name */
					'created'  => __( 'Created “%s”. It’s filled in below. WordPress won’t show this password again, so copy the setup text now.', 'html-page-publisher' ),
					'pasted'   => __( 'Filled in below.', 'html-page-publisher' ),
					'failed'   => __( 'WordPress couldn’t create a password:', 'html-page-publisher' ),
				)
			);
		}

		// On the editor screen, layer WordPress' built-in CodeMirror over
		// the textarea. wp_enqueue_code_editor() loads its own assets and
		// returns the settings (or false if the user disabled syntax
		// highlighting in their profile — the plain textarea still works).
		if ( $this->is_edit_request() && ! HTMLPP_Uploader::file_editing_disabled() ) {
			$cm = wp_enqueue_code_editor(
				array(
					'type'       => 'text/html',
					'codemirror' => array(
						'lineNumbers'       => true,
						'indentUnit'        => 2,
						'tabSize'           => 2,
						'lineWrapping'      => false,
						'matchBrackets'     => false,
						'autoCloseBrackets' => false,
						'autoCloseTags'     => false,
						'matchTags'         => false,
						'lint'              => false,
						'gutters'           => array( 'CodeMirror-linenumbers' ),
					),
				)
			);
			if ( false !== $cm ) {
				wp_add_inline_script(
					'htmlpp-admin',
					'window.htmlppCodeEditorSettings = ' . wp_json_encode( $cm ) . ';',
					'before'
				);
			}
		}
	}

	/**
	 * Version string for an admin asset: the plugin version plus the file's
	 * modification time, so browsers never keep an old copy after an update.
	 *
	 * @param string $file Path relative to the plugin folder.
	 * @return string
	 */
	private static function asset_version( $file ) {
		$mtime = @filemtime( HTMLPP_PLUGIN_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file just means no suffix.
		return HTMLPP_VERSION . ( $mtime ? '.' . $mtime : '' );
	}

	/**
	 * Add a scoping class to <body> on plugin pages.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function add_body_class( $classes ) {
		return $classes . ' htmlpp-active';
	}

	/**
	 * Register the admin menu + submenus.
	 */
	public function menu() {
		$this->screens[] = add_menu_page(
			__( 'HTML Page Publisher', 'html-page-publisher' ),
			__( 'HTML Pages', 'html-page-publisher' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_upload_page' ),
			HTMLPP_Admin_UI::menu_icon(),
			30
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'HTML Pages', 'html-page-publisher' ),
			__( 'All pages', 'html-page-publisher' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_upload_page' )
		);

		$this->screens[] = add_submenu_page(
			self::PAGE_SLUG,
			__( 'New page', 'html-page-publisher' ),
			__( 'New page', 'html-page-publisher' ),
			'manage_options',
			self::PAGE_SLUG . '-new',
			array( $this, 'render_new_page' )
		);

		$this->screens[] = add_submenu_page(
			self::PAGE_SLUG,
			__( 'AI assistants', 'html-page-publisher' ),
			__( 'AI assistants', 'html-page-publisher' ),
			'manage_options',
			self::PAGE_SLUG . '-ai',
			array( $this, 'render_ai_page' )
		);

		$this->screens[] = add_submenu_page(
			self::PAGE_SLUG,
			__( 'HTML Page Publisher Settings', 'html-page-publisher' ),
			__( 'Settings', 'html-page-publisher' ),
			'manage_options',
			self::PAGE_SLUG . '-settings',
			array( $this, 'render_settings_page' )
		);

		// The editor is *not* a separate menu page. It's served by the
		// top-level page via ?action=edit so it reuses that page's
		// already-registered capability.
	}

	/**
	 * Whether the current request targets the contextual editor screen.
	 *
	 * @return bool
	 */
	private function is_edit_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen selector only; mutations are nonce-verified in HTMLPP_Uploader.
		return isset( $_GET['action'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['action'] ) );
	}

	/**
	 * Stop unless the current user may manage pages.
	 */
	private function require_capability() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'html-page-publisher' ) );
		}
	}

	/**
	 * Render the pages list (or the editor, for ?action=edit).
	 */
	public function render_upload_page() {
		$this->require_capability();

		$notice = self::take_notice();

		if ( $this->is_edit_request() ) {
			$this->render_edit_screen( $notice );
			return;
		}

		if ( HTMLPP_Delivery::check_is_stale() ) {
			HTMLPP_Delivery::schedule_check();
		}

		$rows = self::list_rows( HTMLPP_Storage::list_pages() );

		include HTMLPP_PLUGIN_DIR . 'views/admin-list.php';
	}

	/**
	 * What the pages list shows for each page.
	 *
	 * @param array $pages HTMLPP_Storage::list_pages().
	 * @return array[]
	 */
	private static function list_rows( array $pages ) {
		$rows = array();
		foreach ( $pages as $page ) {
			$meta   = ! empty( $page['meta'] ) ? $page['meta'] : HTMLPP_Meta::get( $page['slug'] );
			$public = HTMLPP_Meta::is_public( $meta );
			$change = HTMLPP_History::last_change( $page['slug'] );
			$rows[] = array(
				'slug'     => $page['slug'],
				'title'    => '' !== $page['title'] ? $page['title'] : $page['slug'],
				'url'      => $page['url'],
				'public'   => $public,
				'home'     => HTMLPP_Meta::HOME === $meta['path'],
				'noindex'  => ! empty( $meta['noindex'] ),
				'modified' => (int) $page['modified'],
				'who'      => $change ? $change['who'] : '',
				'ai'       => $change ? $change['ai'] : false,
				'image'    => '' !== $meta['seo_image'] ? HTMLPP_Renderer::seo_image_url( $page['slug'], $meta['seo_image'] ) : '',
				'frame'    => $public ? $page['url'] : HTMLPP_Meta::preview_url( $page['slug'] ),
				'meta'     => $meta,
				/**
				 * Filter extra filter keys a page matches in the pages list
				 * (see htmlpp_list_filters), such as "testing".
				 *
				 * @since 1.8.0
				 *
				 * @param string[] $tags Keys.
				 * @param string   $slug Page slug.
				 * @param array    $meta Page metadata.
				 */
				'tags'     => array_map( 'sanitize_key', (array) apply_filters( 'htmlpp_list_row_tags', array(), $page['slug'], $meta ) ),
			);
		}
		return $rows;
	}

	/**
	 * Render the New page screen (and, after publishing, its "it's live" state).
	 */
	public function render_new_page() {
		$this->require_capability();

		$notice = self::take_notice();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen state.
		$published = isset( $_GET['published'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_GET['published'] ) ) ) : '';
		$prefill   = isset( $_GET['prefill_slug'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_GET['prefill_slug'] ) ) ) : '';
		// phpcs:enable

		$page    = null;
		$missing = array();
		if ( '' !== $published && HTMLPP_Storage::page_exists( $published ) ) {
			$page    = htmlpp()->pages->describe( $published );
			$missing = htmlpp()->pages->missing_files( $published );
			$missing = is_wp_error( $missing ) ? array() : $missing;
		}

		$address   = HTMLPP_Admin_UI::split_address( HTMLPP_Storage::public_page_url( 'your-page' ) );
		$slugs     = wp_list_pluck( HTMLPP_Storage::list_pages(), 'slug' );
		$zip_ok    = class_exists( 'ZipArchive' );
		$locked    = HTMLPP_Uploader::file_editing_disabled();
		$accept    = HTMLPP_Uploader::accept_attribute();
		$max_bytes = wp_max_upload_size();

		include HTMLPP_PLUGIN_DIR . 'views/admin-new.php';
	}

	/**
	 * Render the AI assistants screen.
	 */
	public function render_ai_page() {
		$this->require_capability();

		$notice = self::take_notice();
		$ai     = HTMLPP_Abilities::status();

		include HTMLPP_PLUGIN_DIR . 'views/admin-ai.php';
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		$this->require_capability();

		if ( HTMLPP_Delivery::check_is_stale() ) {
			HTMLPP_Delivery::run_check();
		}
		$notice      = self::take_notice();
		$protection  = HTMLPP_Storage::direct_access_status();
		$recheck_url = wp_nonce_url( add_query_arg( 'htmlpp_recheck', '1', self::settings_url() ), 'htmlpp_recheck' );

		include HTMLPP_PLUGIN_DIR . 'views/admin-settings.php';
	}

	/**
	 * Render the per-page editor screen.
	 *
	 * @param array|null $notice Notice stashed by handle_actions().
	 */
	private function render_edit_screen( $notice ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen selectors; mutations are verified in HTMLPP_Uploader.
		$slug    = isset( $_GET['slug'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_GET['slug'] ) ) ) : '';
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'preview';
		$compare = isset( $_GET['compare'] ) ? sanitize_file_name( wp_unslash( $_GET['compare'] ) ) : '';
		// phpcs:enable
		$tab = in_array( $tab, self::editor_tabs(), true ) ? $tab : 'preview';

		$content = '' !== $slug ? HTMLPP_Storage::read_page( $slug ) : false;

		// Unknown / missing page: back to the list with an error notice.
		if ( '' === $slug || false === $content ) {
			if ( ! $notice ) {
				$notice = array(
					'type'    => 'error',
					'message' => __( 'That page could not be found.', 'html-page-publisher' ),
				);
			}
			$rows = self::list_rows( HTMLPP_Storage::list_pages() );
			include HTMLPP_PLUGIN_DIR . 'views/admin-list.php';
			return;
		}

		$editing_disabled = HTMLPP_Uploader::file_editing_disabled();
		$assets           = HTMLPP_Storage::list_files( $slug );
		$page_url         = HTMLPP_Storage::public_page_url( $slug );
		$meta             = HTMLPP_Meta::get( $slug );
		$public           = HTMLPP_Meta::is_public( $meta );
		$preview_url      = HTMLPP_Meta::preview_url( $slug );
		$accept           = HTMLPP_Uploader::accept_attribute();
		$missing          = htmlpp()->pages->missing_files( $slug );
		$missing          = is_wp_error( $missing ) ? array() : $missing;
		$seo_own          = HTMLPP_Seo::page_values( $content, HTMLPP_Storage::public_file_url( $slug, '' ) );
		$seo_image_url    = HTMLPP_Renderer::seo_image_url( $slug, $meta['seo_image'] );
		$title            = HTMLPP_Storage::extract_title( HTMLPP_Storage::index_file( $slug ) );
		$versions         = HTMLPP_History::versions( $slug );
		$used             = self::used_files( $slug, $content, $assets );
		$compare_html     = '';
		$compare_label    = '';
		if ( '' !== $compare ) {
			foreach ( $versions as $version ) {
				if ( $version['name'] === $compare ) {
					$compare_label = HTMLPP_History::format_time( $version['time'] );
					$compare_html  = HTMLPP_History::compare( $slug, $compare, $compare_label );
					$tab           = 'history';
				}
			}
		}

		include HTMLPP_PLUGIN_DIR . 'views/admin-edit.php';
	}

	/**
	 * Which of a page's files its HTML (or its CSS) refers to.
	 *
	 * @param string $slug    Page slug.
	 * @param string $content The page's HTML.
	 * @param array  $assets  HTMLPP_Storage::list_files().
	 * @return array<string,bool> Reference => used.
	 */
	private static function used_files( $slug, $content, array $assets ) {
		$existing = array_column( $assets, 'reference' );
		$read_css = static function ( $reference ) use ( $slug ) {
			$path = HTMLPP_Storage::file_path( $slug, $reference );
			return '' === $path ? false : HTMLPP_Storage::get_contents( $path );
		};
		$refs     = HTMLPP_References::referenced(
			$content,
			$existing,
			$read_css,
			array(
				'extensions' => HTMLPP_Uploader::allowed_asset_extensions(),
				'roots'      => array(
					HTMLPP_Storage::public_page_url( $slug ),
					HTMLPP_Storage::public_page_url( $slug, true ),
					HTMLPP_Delivery::files_url( $slug ),
				),
			)
		);
		$refs     = array_fill_keys( $refs, true );
		$used     = array();
		foreach ( $existing as $reference ) {
			$used[ $reference ] = isset( $refs[ $reference ] );
		}
		return $used;
	}
}
