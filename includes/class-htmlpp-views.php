<?php
/**
 * Page views: how many times each page was opened, per day.
 *
 * Counted on this site, in its own small table (one row per page per day),
 * when the page is served. Nothing is sent anywhere, no cookie is set, and no
 * IP address or other detail about the visitor is stored: only the number.
 * Bots, link previews, prefetches, previews and the site's own editors are
 * not counted.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * View counting and the numbers shown in the dashboard.
 */
final class HTMLPP_Views {

	/**
	 * Table name without the site prefix.
	 */
	const TABLE = 'htmlpp_views';

	/**
	 * Option holding the table's schema version.
	 */
	const DB_OPTION = 'htmlpp_views_db';

	/**
	 * Schema version.
	 */
	const DB_VERSION = '1';

	/**
	 * Transient that limits the clean-up of old rows to once a day.
	 */
	const PURGE_TRANSIENT = 'htmlpp_views_purged';

	/**
	 * Days kept. The dashboard shows the last 30; a year and a bit leaves
	 * room for longer ranges later without growing forever.
	 */
	const KEEP_DAYS = 400;

	/**
	 * User agents that aren't people: crawlers, link previews, uptime checks,
	 * scripts and headless browsers. An empty user agent counts as a bot.
	 */
	const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|fetch|scan|monitor|curl|wget|python|httpclient|java\/|go-http|headless|lighthouse|pingdom|uptime|facebookexternalhit|whatsapp|telegram|discord|embedly|bitly|^$/i';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'htmlpp_page_renamed', array( __CLASS__, 'renamed' ), 10, 2 );
		add_action( 'htmlpp_page_deleted', array( __CLASS__, 'deleted' ) );
		add_filter( 'htmlpp_list_columns', array( __CLASS__, 'list_column' ), 5 );
		add_action( 'htmlpp_list_cell', array( __CLASS__, 'list_cell' ), 10, 3 );
		// A site whose table couldn't be made on update gets another try.
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
	}

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create or update the table. Safe to run more than once.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				day date NOT NULL,
				slug varchar(190) NOT NULL,
				views int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (day,slug),
				KEY slug (slug)
			) {$charset};"
		);
		update_option( self::DB_OPTION, self::DB_VERSION );
	}

	/**
	 * Install the table if this site doesn't have the current one yet.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Whether the site counts views (Settings → Tracking & SEO).
	 *
	 * @return bool
	 */
	public static function enabled() {
		$settings = HTMLPP_Settings::get_settings();
		return ! empty( $settings['count_views'] );
	}

	/**
	 * Whether the dashboard shows the counts: counting is on, and no add-on
	 * (HTML Page Publisher Pro, with its own stats) shows them instead.
	 *
	 * @return bool
	 */
	public static function show() {
		/**
		 * Filter whether the pages list and the editor show view counts.
		 * HTML Page Publisher Pro shows its own stats instead.
		 *
		 * @since 1.9.0
		 *
		 * @param bool $show Defaults to true unless Pro's stats are active.
		 */
		return self::enabled() && (bool) apply_filters( 'htmlpp_show_view_count', ! class_exists( 'HTMLPP_Pro_Stats' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Counting
	|--------------------------------------------------------------------------
	*/

	/**
	 * Whether a request is a person opening the page. Pure function of its
	 * inputs, so the rules can be tested without a request.
	 *
	 * @param string $method     Request method.
	 * @param string $user_agent User-Agent header.
	 * @param array  $headers    sec_purpose, purpose and sec_fetch_dest headers ('' when absent).
	 * @param bool   $is_editor  The visitor is logged in and can manage pages.
	 * @return bool
	 */
	public static function is_visit( $method, $user_agent, array $headers, $is_editor ) {
		if ( 'GET' !== strtoupper( (string) $method ) || $is_editor ) {
			return false;
		}
		// Browsers mark speculative loads (prefetch, prerender); they aren't visits.
		foreach ( array( 'sec_purpose', 'purpose' ) as $key ) {
			if ( ! empty( $headers[ $key ] ) && false !== stripos( (string) $headers[ $key ], 'prefetch' ) ) {
				return false;
			}
		}
		// When the browser says what the response is for, only a page load or
		// a frame counts; fetch() calls and link checkers say "empty".
		$dest = isset( $headers['sec_fetch_dest'] ) ? strtolower( (string) $headers['sec_fetch_dest'] ) : '';
		if ( '' !== $dest && ! in_array( $dest, array( 'document', 'iframe', 'frame', 'nested-document' ), true ) ) {
			return false;
		}
		return ! preg_match( self::BOT_PATTERN, trim( (string) $user_agent ) );
	}

	/**
	 * Count a view of a page that is being served, if it is one.
	 *
	 * @param string $slug Page slug.
	 */
	public static function maybe_count( $slug ) {
		if ( ! self::enabled() ) {
			return;
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized as read.
		$header = static function ( $key ) {
			return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
		};
		// phpcs:enable
		$visit = self::is_visit(
			$header( 'REQUEST_METHOD' ),
			substr( $header( 'HTTP_USER_AGENT' ), 0, 400 ),
			array(
				'sec_purpose'    => $header( 'HTTP_SEC_PURPOSE' ),
				'purpose'        => $header( 'HTTP_PURPOSE' ),
				'sec_fetch_dest' => $header( 'HTTP_SEC_FETCH_DEST' ),
			),
			is_user_logged_in() && current_user_can( HTMLPP_Plugin::capability() )
		);

		/**
		 * Filter whether this request counts as a view of the page.
		 *
		 * @since 1.9.0
		 *
		 * @param bool   $visit Whether it counts.
		 * @param string $slug  Page slug.
		 */
		if ( ! apply_filters( 'htmlpp_count_view', $visit, $slug ) ) {
			return;
		}
		self::record( $slug );
	}

	/**
	 * Add one view to a page's count for a day.
	 *
	 * @param string $slug Page slug.
	 * @param string $day  Y-m-d in the site's time zone; today when ''.
	 */
	public static function record( $slug, $day = '' ) {
		global $wpdb;
		$day = '' !== $day ? $day : wp_date( 'Y-m-d' );
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}htmlpp_views (day, slug, views) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1", $day, substr( (string) $slug, 0, 190 ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; values are prepared.
	}

	/**
	 * A page was renamed: its counts move with it.
	 *
	 * @param string $from Old slug.
	 * @param string $to   New slug.
	 */
	public static function renamed( $from, $to ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; values are prepared.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT day, views FROM {$wpdb->prefix}htmlpp_views WHERE slug = %s", $from ), ARRAY_A );
		// Added to any rows the new slug already has, so nothing is lost.
		foreach ( $rows as $row ) {
			$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}htmlpp_views (day, slug, views) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE views = views + %d", $row['day'], $to, (int) $row['views'], (int) $row['views'] ) );
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}htmlpp_views WHERE slug = %s", $from ) );
		// phpcs:enable
	}

	/**
	 * A page was deleted: forget its counts.
	 *
	 * @param string $slug Page slug.
	 */
	public static function deleted( $slug ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}htmlpp_views WHERE slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; the value is prepared.
	}

	/**
	 * Delete rows older than KEEP_DAYS, at most once a day.
	 */
	public static function maybe_purge() {
		if ( false !== get_transient( self::PURGE_TRANSIENT ) ) {
			return;
		}
		set_transient( self::PURGE_TRANSIENT, 1, DAY_IN_SECONDS );
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}htmlpp_views WHERE day < %s", wp_date( 'Y-m-d', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; the value is prepared.
	}

	/*
	|--------------------------------------------------------------------------
	| Reading
	|--------------------------------------------------------------------------
	*/

	/**
	 * The first day of the last N days, today included, as Y-m-d.
	 *
	 * @param int $days Number of days.
	 * @param int $now  Unix time.
	 * @return string
	 */
	public static function first_day( $days, $now ) {
		return wp_date( 'Y-m-d', (int) $now - ( max( 1, (int) $days ) - 1 ) * DAY_IN_SECONDS );
	}

	/**
	 * Views per page over the last N days, today included.
	 *
	 * @param int $days Number of days.
	 * @return array slug => views
	 */
	public static function per_page( $days = 30 ) {
		static $cache = array();
		$days         = max( 1, (int) $days );
		if ( ! isset( $cache[ $days ] ) ) {
			global $wpdb;
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT slug, SUM(views) AS views FROM {$wpdb->prefix}htmlpp_views WHERE day >= %s GROUP BY slug", self::first_day( $days, time() ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; the value is prepared.
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$out[ (string) $row['slug'] ] = (int) $row['views'];
			}
			$cache[ $days ] = $out;
		}
		return $cache[ $days ];
	}

	/**
	 * One page's views per day over the last N days, every day present.
	 *
	 * @param string $slug Page slug.
	 * @param int    $days Number of days.
	 * @return array Y-m-d => views, oldest first.
	 */
	public static function series( $slug, $days = 30 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT day, views FROM {$wpdb->prefix}htmlpp_views WHERE slug = %s AND day >= %s", $slug, self::first_day( $days, time() ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; values are prepared.
		return self::fill_days( (array) $rows, $days, time() );
	}

	/**
	 * Rows of { day, views } as every day of the range, oldest first, with
	 * 0 for days without a row.
	 *
	 * @param array $rows Rows with day (Y-m-d) and views.
	 * @param int   $days Number of days.
	 * @param int   $now  Unix time for the last day.
	 * @return array Y-m-d => views
	 */
	public static function fill_days( array $rows, $days, $now ) {
		$by_day = array();
		foreach ( $rows as $row ) {
			if ( isset( $row['day'], $row['views'] ) ) {
				$by_day[ (string) $row['day'] ] = (int) $row['views'];
			}
		}
		$out = array();
		for ( $i = max( 1, (int) $days ) - 1; $i >= 0; $i-- ) {
			$day         = wp_date( 'Y-m-d', (int) $now - $i * DAY_IN_SECONDS );
			$out[ $day ] = isset( $by_day[ $day ] ) ? $by_day[ $day ] : 0;
		}
		return $out;
	}

	/**
	 * Sum of the last N days of a series.
	 *
	 * @param array $series Y-m-d => views, oldest first.
	 * @param int   $days   Number of days, counted back from the last.
	 * @return int
	 */
	public static function sum_last( array $series, $days ) {
		return (int) array_sum( array_slice( array_values( $series ), -max( 1, (int) $days ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Pages list
	|--------------------------------------------------------------------------
	*/

	/**
	 * Add the Views column, first among add-on columns.
	 *
	 * @param array $columns key => label.
	 * @return array
	 */
	public static function list_column( $columns ) {
		if ( ! self::show() ) {
			return $columns;
		}
		self::maybe_purge();
		return array( 'views' => __( 'Views, 30 days', 'html-page-publisher' ) ) + (array) $columns;
	}

	/**
	 * Fill a Views cell.
	 *
	 * @param string $key  Column key.
	 * @param string $slug Page slug.
	 * @param array  $meta Page record.
	 */
	public static function list_cell( $key, $slug, $meta ) {
		if ( 'views' !== $key ) {
			return;
		}
		$counts = self::per_page( 30 );
		$views  = isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0;
		if ( 0 === $views && ! HTMLPP_Meta::is_public( (array) $meta ) ) {
			echo '<span class="hp-muted" aria-label="' . esc_attr__( 'None', 'html-page-publisher' ) . '">–</span>';
			return;
		}
		echo '<span class="hp-num">' . esc_html( number_format_i18n( $views ) ) . '</span>';
	}
}
