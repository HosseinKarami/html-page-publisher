<?php
/**
 * Minimal, WordPress-free bootstrap for unit tests.
 *
 * Only the handful of WordPress functions the pure-logic classes call are
 * stubbed here, so the sanitizer and the request router can be tested in
 * milliseconds without a database or a WordPress install.
 *
 * @package HTMLPP
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HTMLPP_VERSION', 'test' );
define( 'HTMLPP_STORAGE_DIRNAME', 'html-page-publisher' );
define( 'HTMLPP_BACKUPS_DIRNAME', 'html-page-publisher-backups' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

/**
 * Registered test filters: hook => callable[].
 *
 * @var array
 */
$GLOBALS['htmlpp_test_filters'] = array();

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['htmlpp_test_filters'][ $hook ][] = $callback;
	return true;
}

function remove_all_test_filters() {
	$GLOBALS['htmlpp_test_filters'] = array();
}

function apply_filters( $hook, $value ) {
	$args = func_get_args();
	array_shift( $args );
	if ( empty( $GLOBALS['htmlpp_test_filters'][ $hook ] ) ) {
		return $value;
	}
	foreach ( $GLOBALS['htmlpp_test_filters'][ $hook ] as $callback ) {
		$args[0] = call_user_func_array( $callback, $args );
	}
	return $args[0];
}

function do_action( $hook ) {}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
}

function trailingslashit( $value ) {
	return rtrim( $value, '/\\' ) . '/';
}

function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}

function current_user_can( $capability ) {
	return ! empty( $GLOBALS['htmlpp_test_caps'][ $capability ] );
}

function did_action( $hook ) {
	return $GLOBALS['htmlpp_test_did'][ $hook ] ?? 0;
}

function home_url( $path = '' ) {
	return rtrim( $GLOBALS['htmlpp_test_home'] ?? 'https://example.com', '/' ) . $path;
}

function wp_upload_dir() {
	return array(
		'basedir' => sys_get_temp_dir() . '/htmlpp-tests/uploads',
		'baseurl' => home_url( '/wp-content/uploads' ),
	);
}

/**
 * ASCII-path port of WordPress core's sanitize_title_with_dashes() so the
 * router is tested with the same slug rules production uses (dots become
 * dashes, stray '%' is dropped, escaped octets survive).
 *
 * @param string $title Raw slug.
 * @return string
 */
function sanitize_title( $title ) {
	$title = strip_tags( (string) $title );
	$title = preg_replace( '|%([a-fA-F0-9][a-fA-F0-9])|', '---$1---', $title );
	$title = str_replace( '%', '', $title );
	$title = preg_replace( '|---([a-fA-F0-9][a-fA-F0-9])---|', '%$1', $title );
	$title = strtolower( $title );
	$title = preg_replace( '/&.+?;/', '', $title );
	$title = str_replace( '.', '-', $title );
	$title = preg_replace( '/[^%a-z0-9 _-]/', '', $title );
	$title = preg_replace( '/\s+/', '-', $title );
	$title = preg_replace( '|-+|', '-', $title );
	return trim( $title, '-' );
}

function get_option( $name, $default_value = false ) {
	return $GLOBALS['htmlpp_test_options'][ $name ] ?? $default_value;
}

function has_action( $hook ) {
	return ! empty( $GLOBALS['htmlpp_test_filters'][ $hook ] );
}

function wp_strip_all_tags( $string ) {
	return trim( strip_tags( (string) $string ) );
}

function is_ssl() {
	return true;
}

define( 'MB_IN_BYTES', 1048576 );

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['htmlpp_test_options'][ $name ] = $value;
	return true;
}

function wp_generate_password( $length = 12, $special = true ) {
	return substr( str_repeat( 'abc123', 10 ), 0, $length );
}

function add_query_arg( $key, $value = '', $url = '' ) {
	if ( is_array( $key ) ) {
		$url = $value;
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $key );
	}
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( $text, $domain = null ) { // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	return esc_html( $text );
}

function size_format( $bytes ) {
	return round( $bytes / MB_IN_BYTES ) . ' MB';
}

function _n( $single, $plural, $number, $domain = null ) {
	return 1 === (int) $number ? $single : $plural;
}

function __( $text, $domain = null ) { // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	return $text;
}

function wp_mkdir_p( $dir ) {
	return is_dir( $dir ) || mkdir( $dir, 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
}

function wp_delete_file( $file ) {
	@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
}

function wp_parse_args( $args, $defaults = array() ) {
	return array_merge( (array) $defaults, (array) $args );
}

function wp_salt( $scheme = 'auth' ) {
	return 'test-salt-' . $scheme;
}

function get_post_types( $args = array(), $output = 'names' ) {
	return array();
}

function wp_json_encode( $data, $options = 0 ) {
	return json_encode( $data, $options ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
}

function add_settings_error( $setting, $code, $message, $type = 'error' ) {
	$GLOBALS['htmlpp_test_settings_errors'][] = $code;
}

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal WP_Error stand-in.
	 */
	class WP_Error { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound, Generic.Classes.DuplicateClassName.Found
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
		public function get_error_data() {
			return $this->data;
		}
	}
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

function get_current_user_id() {
	return 7;
}

function url_to_postid( $url ) {
	return isset( $GLOBALS['htmlpp_test_post_urls'][ $url ] ) ? $GLOBALS['htmlpp_test_post_urls'][ $url ] : 0;
}

function get_the_title( $post_id ) {
	return 'Post ' . $post_id;
}

function admin_url( $path = '' ) {
	return home_url( '/wp-admin/' . ltrim( $path, '/' ) );
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

/**
 * Records actions as hook => list of [ callback, priority ], so tests can
 * check what was hooked where. Actions never run.
 */
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['htmlpp_test_actions'][ $hook ][] = array( $callback, $priority );
	return true;
}

function add_menu_page( $page_title, $menu_title, $capability, $menu_slug ) {
	return 'toplevel_page_' . $menu_slug;
}

function add_submenu_page( $parent_slug, $page_title, $menu_title, $capability, $menu_slug ) {
	return 'html-pages_page_' . $menu_slug;
}

/**
 * Stand-in for core's upload handlers: honours the upload_dir filter, the
 * mimes whitelist and unique filenames, then moves the file.
 *
 * @param array $file      Single-file array.
 * @param array $overrides wp_handle_upload() overrides.
 * @return array
 */
function htmlpp_test_handle_upload( $file, $overrides ) {
	$dirs = apply_filters( 'upload_dir', array( 'path' => sys_get_temp_dir(), 'url' => '', 'subdir' => '' ) );
	$dir  = $dirs['path'];
	$ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

	$allowed = array();
	foreach ( array_keys( isset( $overrides['mimes'] ) ? $overrides['mimes'] : array() ) as $key ) {
		$allowed = array_merge( $allowed, explode( '|', (string) $key ) );
	}
	if ( ! in_array( $ext, $allowed, true ) ) {
		return array( 'error' => 'Sorry, you are not allowed to upload this file type.' );
	}
	if ( ! is_readable( $file['tmp_name'] ) ) {
		return array( 'error' => 'The file could not be read.' );
	}
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
	}
	$dest = rtrim( $dir, '/' ) . '/' . wp_unique_filename( $dir, $file['name'] );
	if ( ! @rename( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
		return array( 'error' => 'The file could not be moved.' );
	}
	return array( 'file' => $dest );
}

function wp_handle_upload( $file, $overrides = array() ) {
	return htmlpp_test_handle_upload( $file, $overrides );
}

function wp_handle_sideload( $file, $overrides = array() ) {
	return htmlpp_test_handle_upload( $file, $overrides );
}

function remove_filter( $hook, $callback, $priority = 10 ) {
	if ( empty( $GLOBALS['htmlpp_test_filters'][ $hook ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['htmlpp_test_filters'][ $hook ] as $i => $registered ) {
		if ( $registered === $callback ) {
			unset( $GLOBALS['htmlpp_test_filters'][ $hook ][ $i ] );
			return true;
		}
	}
	return false;
}

function wp_unique_filename( $dir, $filename ) {
	$name = $filename;
	$i    = 1;
	while ( file_exists( rtrim( $dir, '/' ) . '/' . $name ) ) {
		$name = preg_replace( '/(\.[^.]+)$/', '-' . $i . '$1', $filename );
		++$i;
	}
	return $name;
}

function sanitize_file_name( $name ) {
	return preg_replace( '/[^A-Za-z0-9._-]/', '-', (string) $name );
}

function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) );
}

function wp_unslash( $value ) {
	return $value;
}

function wp_upload_dir_base() {
	return sys_get_temp_dir() . '/htmlpp-tests/uploads';
}

function htmlpp() {
	static $plugin = null;
	if ( null === $plugin ) {
		$plugin        = new stdClass();
		$plugin->pages = new HTMLPP_Page_Service();
	}
	return $plugin;
}

/**
 * Abilities API stand-ins: registrations are recorded, never run.
 */
function wp_register_ability( $name, $args ) {
	$GLOBALS['htmlpp_test_abilities'][ $name ] = $args;
	return true;
}

function wp_register_ability_category( $slug, $args ) {
	$GLOBALS['htmlpp_test_ability_categories'][ $slug ] = $args;
	return true;
}

function rest_sanitize_boolean( $value ) {
	if ( is_string( $value ) ) {
		$value = strtolower( $value );
		if ( in_array( $value, array( 'false', '0' ), true ) ) {
			$value = false;
		}
	}
	return (bool) $value;
}

function wp_max_upload_size() {
	return $GLOBALS['htmlpp_test_max_upload'] ?? 8 * MB_IN_BYTES;
}

function wp_tempnam( $filename = '' ) {
	return tempnam( sys_get_temp_dir(), 'htmlpp' );
}

function wp_date( $format, $timestamp = null ) {
	return gmdate( $format, null === $timestamp ? time() : (int) $timestamp );
}

function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) {
	return 1;
}

function sanitize_textarea_field( $value ) {
	return trim( (string) $value );
}

define( 'HTMLPP_PLUGIN_FILE', dirname( __DIR__ ) . '/html-page-publisher.php' );

require_once dirname( __DIR__ ) . '/includes/class-htmlpp-plugin.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-meta.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-storage.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-sanitizer.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-references.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-seo.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-delivery.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-renderer.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-svg.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-zip.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-uploader.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-history.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-views.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-admin-ui.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-admin.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-page-service.php';
require_once dirname( __DIR__ ) . '/includes/class-htmlpp-abilities.php';
