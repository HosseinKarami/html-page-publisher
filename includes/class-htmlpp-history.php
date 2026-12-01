<?php
/**
 * Version history: who made each version of a page, and what changed.
 *
 * Versions themselves are the backup snapshots HTMLPP_Storage already keeps.
 * This class adds a small log next to them (history.json in the page's
 * backups folder) that remembers, for every HTML write, who made it and how
 * (in the editor, by upload, through an AI assistant, the REST API or
 * WP-CLI). Entries are keyed by the content's hash, so a snapshot finds its
 * author however the snapshots are pruned or renamed.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Records and describes page versions.
 */
class HTMLPP_History {

	/**
	 * Log file name inside a page's backups folder.
	 */
	const FILE = 'history.json';

	/**
	 * Log entries kept per page.
	 */
	const MAX_ENTRIES = 60;

	/**
	 * Largest file (bytes) the line counts and compare view are worked out for.
	 */
	const DIFF_MAX_BYTES = 1048576;

	/**
	 * What the current request is doing, set just before a write.
	 *
	 * @var array
	 */
	private static $context = array();

	/**
	 * Name of the plugin ability an AI assistant is running, if any.
	 *
	 * @var string
	 */
	private static $ability = '';

	/**
	 * Wire hooks.
	 */
	public function __construct() {
		add_action( 'htmlpp_page_created', array( __CLASS__, 'on_created' ), 5, 3 );
		add_action( 'htmlpp_page_updated', array( __CLASS__, 'on_updated' ), 5, 2 );
		add_action( 'htmlpp_page_duplicated', array( __CLASS__, 'on_duplicated' ), 5, 2 );
		add_action( 'wp_before_execute_ability', array( __CLASS__, 'ability_started' ), 10, 1 );
		add_action( 'wp_after_execute_ability', array( __CLASS__, 'ability_finished' ), 10, 1 );
	}

	/**
	 * Say what the next write is (edit, upload, restore, fix_ref, ...).
	 *
	 * The next write uses it up.
	 *
	 * @param string $action  Action key.
	 * @param array  $extra   Extra details stored with the entry.
	 * @param bool   $replace False to keep a context a caller already set.
	 */
	public static function set_context( $action, array $extra = array(), $replace = true ) {
		if ( ! $replace && ! empty( self::$context ) ) {
			return;
		}
		self::$context = array_merge( array( 'action' => (string) $action ), $extra );
	}

	/**
	 * Forget the context once the write is done.
	 */
	public static function clear_context() {
		self::$context = array();
	}

	/**
	 * An AI assistant started one of this plugin's abilities.
	 *
	 * @param string $name Ability name.
	 */
	public static function ability_started( $name ) {
		if ( 0 === strpos( (string) $name, 'html-page-publisher/' ) ) {
			self::$ability = (string) $name;
		}
	}

	/**
	 * The ability finished.
	 *
	 * @param string $name Ability name.
	 */
	public static function ability_finished( $name ) {
		if ( (string) $name === self::$ability ) {
			self::$ability = '';
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Recording
	|--------------------------------------------------------------------------
	*/

	/**
	 * A new page was published or saved as a draft.
	 *
	 * @param string $slug   Page slug.
	 * @param string $html   Its HTML.
	 * @param string $status published or draft.
	 */
	public static function on_created( $slug, $html, $status = 'published' ) {
		self::clear_context();
		self::record( $slug, (string) $html, 'create', array( 'status' => 'draft' === $status ? 'draft' : 'published' ) );
	}

	/**
	 * A page's HTML was rewritten.
	 *
	 * @param string $slug Page slug.
	 * @param string $html The HTML written.
	 */
	public static function on_updated( $slug, $html ) {
		$action = isset( self::$context['action'] ) ? self::$context['action'] : 'update';
		$extra  = self::$context;
		unset( $extra['action'] );
		self::clear_context();
		self::record( $slug, (string) $html, $action, $extra );
	}

	/**
	 * A page was copied to a new slug.
	 *
	 * @param string $from Source slug.
	 * @param string $to   New slug.
	 */
	public static function on_duplicated( $from, $to ) {
		$html = HTMLPP_Storage::read_page( $to );
		if ( false !== $html ) {
			self::record( $to, $html, 'duplicate', array( 'from' => (string) $from ) );
		}
	}

	/**
	 * Add an entry to a page's log.
	 *
	 * @param string $slug   Page slug.
	 * @param string $html   The HTML that was written.
	 * @param string $action Action key.
	 * @param array  $extra  Extra details.
	 */
	public static function record( $slug, $html, $action, array $extra = array() ) {
		$slug = HTMLPP_Storage::sanitize_slug( $slug );
		if ( '' === $slug ) {
			return;
		}
		$user  = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
		$entry = array_merge(
			array(
				'hash'   => md5( $html ),
				't'      => time(),
				'user'   => $user ? (int) $user->ID : 0,
				'name'   => $user && $user->exists() ? (string) $user->display_name : '',
				'via'    => self::via(),
				'app'    => self::app_name(),
				'action' => sanitize_key( $action ),
			),
			array_map( 'sanitize_text_field', array_filter( $extra, 'is_scalar' ) )
		);
		if ( '' !== self::$ability ) {
			$entry['ability'] = substr( self::$ability, strlen( 'html-page-publisher/' ) );
		}

		$log   = self::read( $slug );
		$log[] = $entry;
		if ( count( $log ) > self::MAX_ENTRIES ) {
			$log = array_slice( $log, -self::MAX_ENTRIES );
		}
		self::write( $slug, $log );
	}

	/**
	 * How the current request reached the plugin.
	 *
	 * @return string admin, ai, rest or cli.
	 */
	private static function via() {
		if ( '' !== self::$ability ) {
			return 'ai';
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return 'cli';
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) ) {
			return 'rest';
		}
		return 'admin';
	}

	/**
	 * Name of the application password this request signed in with, without
	 * the " (HTML Page Publisher, date)" suffix the AI assistants screen adds.
	 * An assistant set up there is named after its app, e.g. "Claude Code".
	 *
	 * @return string
	 */
	private static function app_name() {
		if ( ! function_exists( 'rest_get_authenticated_app_password' ) || ! class_exists( 'WP_Application_Passwords' ) ) {
			return '';
		}
		$uuid = rest_get_authenticated_app_password();
		if ( ! $uuid ) {
			return '';
		}
		$item = WP_Application_Passwords::get_user_application_password( get_current_user_id(), $uuid );
		if ( ! is_array( $item ) || empty( $item['name'] ) ) {
			return '';
		}
		$name = (string) preg_replace( '/\s*\(HTML Page Publisher[^)]*\)\s*$/', '', (string) $item['name'] );
		return sanitize_text_field( $name );
	}

	/**
	 * Path of a page's log file.
	 *
	 * @param string $slug Sanitized slug.
	 * @return string
	 */
	private static function file( $slug ) {
		return trailingslashit( HTMLPP_Storage::backups_dir( $slug ) ) . self::FILE;
	}

	/**
	 * Read a page's log.
	 *
	 * @param string $slug Sanitized slug.
	 * @return array[]
	 */
	public static function read( $slug ) {
		$file = self::file( $slug );
		if ( ! is_readable( $file ) ) {
			return array();
		}
		$json = HTMLPP_Storage::get_contents( $file );
		$log  = is_string( $json ) ? json_decode( $json, true ) : null;
		return is_array( $log ) ? array_values( array_filter( $log, 'is_array' ) ) : array();
	}

	/**
	 * Write a page's log, creating its protected backups folder if needed.
	 *
	 * @param string  $slug Sanitized slug.
	 * @param array[] $log  Entries.
	 */
	private static function write( $slug, array $log ) {
		HTMLPP_Storage::protect_dir( HTMLPP_Storage::backups_base_dir() );
		if ( ! HTMLPP_Storage::protect_dir( HTMLPP_Storage::backups_dir( $slug ) ) ) {
			return;
		}
		HTMLPP_Storage::put_contents( self::file( $slug ), (string) wp_json_encode( array_values( $log ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Reading
	|--------------------------------------------------------------------------
	*/

	/**
	 * Every version of a page, newest first: the live one, then each snapshot.
	 *
	 * @param string $slug Page slug.
	 * @return array<int, array{name:string,current:bool,time:int,size:int,label:string,who:string,ai:bool,added:int|null,removed:int|null}>
	 */
	public static function versions( $slug ) {
		$slug    = HTMLPP_Storage::sanitize_slug( $slug );
		$index   = HTMLPP_Storage::index_file( $slug );
		$current = '' !== $index ? HTMLPP_Storage::get_contents( $index ) : false;
		if ( false === $current ) {
			return array();
		}

		$list = array(
			array(
				'name'     => '',
				'current'  => true,
				'replaced' => 0,
				'size'     => strlen( $current ),
				'content'  => $current,
			),
		);
		$dir  = HTMLPP_Storage::backups_dir( $slug );
		foreach ( HTMLPP_Storage::list_backups( $slug ) as $backup ) {
			$content = HTMLPP_Storage::get_contents( trailingslashit( $dir ) . $backup['name'] );
			$list[]  = array(
				'name'     => $backup['name'],
				'current'  => false,
				'replaced' => (int) $backup['modified'],
				'size'     => (int) $backup['size'],
				'content'  => false === $content ? '' : $content,
			);
		}

		$log   = self::read( $slug );
		$count = count( $list );
		$out   = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$version = $list[ $i ];
			$entry   = self::find_entry( $log, md5( $version['content'] ), $version['current'] ? PHP_INT_MAX : $version['replaced'] );

			// When it was made: from the log, else when the version before it
			// was set aside (that is the moment this one was written).
			if ( $entry ) {
				$time = (int) $entry['t'];
			} elseif ( isset( $list[ $i + 1 ] ) ) {
				$time = $list[ $i + 1 ]['replaced'];
			} elseif ( $version['current'] && '' !== $index ) {
				$time = (int) filemtime( $index );
			} else {
				$time = $version['replaced'];
			}

			$counts = isset( $list[ $i + 1 ] ) ? self::line_counts( $list[ $i + 1 ]['content'], $version['content'] ) : null;
			$about  = self::describe( $entry );

			$out[] = array(
				'name'    => $version['name'],
				'current' => $version['current'],
				'time'    => $time,
				'size'    => $version['size'],
				'label'   => $about['label'],
				'who'     => $about['who'],
				'ai'      => $about['ai'],
				'added'   => $counts ? $counts[0] : null,
				'removed' => $counts ? $counts[1] : null,
			);
		}
		return $out;
	}

	/**
	 * When a snapshot's content was written: from the log, or failing that
	 * when it was set aside (the time in its file name).
	 *
	 * @param string $slug Page slug.
	 * @param string $name Snapshot file name.
	 * @return int Timestamp, 0 if unknown.
	 */
	public static function written_time( $slug, $name ) {
		$slug = HTMLPP_Storage::sanitize_slug( $slug );
		$name = basename( (string) $name );
		$path = trailingslashit( HTMLPP_Storage::backups_dir( $slug ) ) . $name;
		if ( '' === $slug || ! preg_match( '/^[A-Za-z0-9._-]+\.html$/', $name ) || ! is_file( $path ) ) {
			return 0;
		}
		$content = HTMLPP_Storage::get_contents( $path );
		$entry   = false === $content ? null : self::find_entry( self::read( $slug ), md5( $content ), (int) filemtime( $path ) );
		return $entry ? (int) $entry['t'] : self::time_from_name( $name );
	}

	/**
	 * The log entry that wrote this content: the latest one before the
	 * version was set aside (a restored version shares its hash with the
	 * snapshot it came from, so time tells them apart).
	 *
	 * @param array[] $log    Log entries, oldest first.
	 * @param string  $hash   Content hash.
	 * @param int     $before Only entries written at or before this time.
	 * @return array|null
	 */
	private static function find_entry( array $log, $hash, $before ) {
		$found = null;
		foreach ( $log as $entry ) {
			if ( isset( $entry['hash'], $entry['t'] ) && $entry['hash'] === $hash && (int) $entry['t'] <= $before ) {
				$found = $entry;
			}
		}
		return $found;
	}

	/**
	 * Lines added and removed going from one version to the next.
	 *
	 * @param string $older Older HTML.
	 * @param string $newer Newer HTML.
	 * @return array{0:int,1:int}|null Null when the files are too large to compare.
	 */
	public static function line_counts( $older, $newer ) {
		if ( strlen( $older ) > self::DIFF_MAX_BYTES || strlen( $newer ) > self::DIFF_MAX_BYTES ) {
			return null;
		}
		if ( $older === $newer ) {
			return array( 0, 0 );
		}
		if ( ! self::load_diff() ) {
			return null;
		}
		$diff = new Text_Diff( 'auto', array( self::lines( $older ), self::lines( $newer ) ) );
		return array( (int) $diff->countAddedLines(), (int) $diff->countDeletedLines() );
	}

	/**
	 * Side-by-side comparison of a snapshot and the live version.
	 *
	 * @param string $slug Page slug.
	 * @param string $name Snapshot file name.
	 * @param string $left Heading for the snapshot's column.
	 * @return string Table markup, or '' if it can't be compared.
	 */
	public static function compare( $slug, $name, $left ) {
		$slug   = HTMLPP_Storage::sanitize_slug( $slug );
		$name   = basename( (string) $name );
		$backup = trailingslashit( HTMLPP_Storage::backups_dir( $slug ) ) . $name;
		if ( '' === $slug || ! preg_match( '/^[A-Za-z0-9._-]+\.html$/', $name ) || ! is_file( $backup ) ) {
			return '';
		}
		$old = HTMLPP_Storage::get_contents( $backup );
		$new = HTMLPP_Storage::read_page( $slug );
		if ( false === $old || false === $new || strlen( $old ) > self::DIFF_MAX_BYTES || strlen( $new ) > self::DIFF_MAX_BYTES ) {
			return '';
		}
		if ( ! class_exists( 'WP_Text_Diff_Renderer_Table', false ) ) {
			require_once ABSPATH . WPINC . '/wp-diff.php';
		}
		require_once __DIR__ . '/class-htmlpp-diff-renderer.php';

		// The same steps as wp_text_diff(), with a renderer that hides unchanged lines.
		$older                 = explode( "\n", normalize_whitespace( $old ) );
		$newer                 = explode( "\n", normalize_whitespace( $new ) );
		$renderer              = new HTMLPP_Diff_Renderer();
		$renderer->total_lines = count( $newer );
		$rows                  = $renderer->render( new Text_Diff( $older, $newer ) );
		if ( '' === $rows ) {
			return '';
		}
		return "<table class='diff is-split-view'>\n<thead><tr class='diff-sub-title'>\n"
			. "\t<th>" . esc_html( $left ) . "</th>\n"
			. "\t<th>" . esc_html__( 'Current version', 'html-page-publisher' ) . "</th>\n"
			. "</tr></thead>\n<tbody>\n" . $rows . "\n</tbody>\n</table>";
	}

	/**
	 * What a log entry says about its version: a sentence and who made it.
	 *
	 * @param array|null $entry Log entry.
	 * @return array{label:string,who:string,ai:bool}
	 */
	public static function describe( $entry ) {
		if ( ! is_array( $entry ) ) {
			return array(
				'label' => __( 'Earlier version', 'html-page-publisher' ),
				'who'   => '',
				'ai'    => false,
			);
		}

		$via  = isset( $entry['via'] ) ? (string) $entry['via'] : 'admin';
		$app  = isset( $entry['app'] ) ? (string) $entry['app'] : '';
		$name = isset( $entry['name'] ) ? (string) $entry['name'] : '';
		$ai   = 'ai' === $via;

		if ( $ai ) {
			$who = '' !== $app ? $app : __( 'AI assistant', 'html-page-publisher' );
		} elseif ( 'cli' === $via ) {
			$who = 'WP-CLI';
		} elseif ( 'rest' === $via ) {
			/* translators: %s: name of the application or user that used the REST API */
			$who = sprintf( __( '%s, through the API', 'html-page-publisher' ), '' !== $app ? $app : $name );
		} else {
			$who = $name;
		}

		$action = isset( $entry['action'] ) ? (string) $entry['action'] : 'update';
		switch ( $action ) {
			case 'create':
				$label = isset( $entry['status'] ) && 'draft' === $entry['status'] ? __( 'Saved as a draft', 'html-page-publisher' ) : __( 'First published', 'html-page-publisher' );
				break;
			case 'upload':
				$label = 'admin' === $via ? __( 'Uploaded a new version', 'html-page-publisher' ) : __( 'Replaced the page', 'html-page-publisher' );
				break;
			case 'html':
				$label = 'admin' === $via ? __( 'Edited in the HTML tab', 'html-page-publisher' ) : __( 'Replaced the HTML', 'html-page-publisher' );
				break;
			case 'edit':
				$label = __( 'Changed part of the page', 'html-page-publisher' );
				break;
			case 'restore':
				$stamp = ! empty( $entry['from_t'] ) ? (int) $entry['from_t'] : ( isset( $entry['from'] ) ? self::time_from_name( (string) $entry['from'] ) : 0 );
				$label = $stamp
					/* translators: %s: date and time of the version that was restored */
					? sprintf( __( 'Restored the version from %s', 'html-page-publisher' ), self::format_time( $stamp ) )
					: __( 'Restored an earlier version', 'html-page-publisher' );
				break;
			case 'fix_ref':
				$label = __( 'Pointed a file reference at another file', 'html-page-publisher' );
				break;
			case 'duplicate':
				/* translators: %s: slug of the page it was copied from */
				$label = isset( $entry['from'] ) ? sprintf( __( 'Copied from %s', 'html-page-publisher' ), $entry['from'] ) : __( 'Copied from another page', 'html-page-publisher' );
				break;
			default:
				$label = __( 'Changed the page', 'html-page-publisher' );
		}

		/**
		 * Filter how History describes a version, for actions an add-on records.
		 *
		 * @since 1.8.0
		 *
		 * @param array $description { label, who, ai }.
		 * @param array $entry       The log entry.
		 */
		return (array) apply_filters(
			'htmlpp_history_describe',
			array(
				'label' => $label,
				'who'   => $who,
				'ai'    => $ai,
			),
			$entry
		);
	}

	/**
	 * Who last changed each page, for the pages list.
	 *
	 * @param string $slug Page slug.
	 * @return array{who:string,ai:bool}|null Null when the log is empty.
	 */
	public static function last_change( $slug ) {
		$log = self::read( HTMLPP_Storage::sanitize_slug( $slug ) );
		if ( empty( $log ) ) {
			return null;
		}
		$about = self::describe( end( $log ) );
		return array(
			'who' => $about['who'],
			'ai'  => $about['ai'],
		);
	}

	/**
	 * A date and time in the site's format, short.
	 *
	 * @param int $time Timestamp.
	 * @return string
	 */
	public static function format_time( $time ) {
		$time = (int) $time;
		if ( $time <= 0 ) {
			return '';
		}
		$today = wp_date( 'Y-m-d' );
		$day   = wp_date( 'Y-m-d', $time );
		/* translators: time format for today's versions, see https://www.php.net/manual/datetime.format.php */
		$clock = wp_date( __( 'H:i', 'html-page-publisher' ), $time );
		if ( $day === $today ) {
			/* translators: %s: time of day */
			return sprintf( __( 'Today, %s', 'html-page-publisher' ), $clock );
		}
		if ( wp_date( 'Y-m-d', strtotime( '-1 day', time() ) ) === $day ) {
			/* translators: %s: time of day */
			return sprintf( __( 'Yesterday, %s', 'html-page-publisher' ), $clock );
		}
		/* translators: date and time format for older versions, see https://www.php.net/manual/datetime.format.php */
		return wp_date( __( 'M j, H:i', 'html-page-publisher' ), $time );
	}

	/**
	 * Timestamp from a snapshot name (Ymd-His-token.html, written in UTC).
	 *
	 * @param string $name Snapshot file name.
	 * @return int 0 if the name has no date.
	 */
	private static function time_from_name( $name ) {
		if ( ! preg_match( '/^(\d{8})-(\d{6})/', basename( $name ), $m ) ) {
			return 0;
		}
		$time = strtotime( $m[1] . 'T' . $m[2] . 'Z' );
		return false === $time ? 0 : (int) $time;
	}

	/**
	 * Split HTML into lines for the diff engine.
	 *
	 * @param string $html HTML.
	 * @return string[]
	 */
	private static function lines( $html ) {
		return explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $html ) );
	}

	/**
	 * Load WordPress's bundled diff engine.
	 *
	 * @return bool
	 */
	private static function load_diff() {
		if ( class_exists( 'Text_Diff', false ) ) {
			return true;
		}
		if ( ! defined( 'WPINC' ) || ! is_readable( ABSPATH . WPINC . '/wp-diff.php' ) ) {
			return false;
		}
		require_once ABSPATH . WPINC . '/wp-diff.php';
		return class_exists( 'Text_Diff', false );
	}
}
