<?php
/**
 * Small building blocks the admin screens share: icons, the plugin header,
 * notices, status badges, addresses and page thumbnails.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI helpers. Everything returns or prints escaped markup.
 */
class HTMLPP_Admin_UI {

	/**
	 * Icon paths, drawn on a 24-unit grid with a 1.75 stroke.
	 *
	 * @var array<string,string>
	 */
	const ICONS = array(
		'upload'       => '<path d="M12 15V4"/><path d="m7.5 8.5 4.5-4.5 4.5 4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
		'page'         => '<path d="M6.5 3h7.5l4.5 4.5V20a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v4.5h4.5"/>',
		'url'          => '<rect x="2.5" y="7.5" width="19" height="9" rx="4.5"/><path d="m13.2 9.6-2.4 4.8"/>',
		'split'        => '<rect x="3" y="5" width="6.5" height="14" rx="1.5"/><rect x="14.5" y="5" width="6.5" height="14" rx="1.5"/><path d="m13.2 3.5-2.4 17"/>',
		'lock'         => '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>',
		'clock'        => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>',
		'history'      => '<path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1"/><path d="M3.5 4.5v4h4"/><path d="M12 8v4l2.5 1.5"/>',
		'spark'        => '<path d="m12 3.5 1.7 4.8 4.8 1.7-4.8 1.7L12 16.5l-1.7-4.8L5.5 10l4.8-1.7Z"/><path d="m18.5 15.5.6 1.6 1.6.6-1.6.6-.6 1.6-.6-1.6-1.6-.6 1.6-.6Z"/>',
		'eye'          => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
		'eyeoff'       => '<path d="m3.5 3.5 17 17"/><path d="M10.4 5.7c.5-.1 1-.2 1.6-.2 6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-2.7 3.5"/><path d="M6.7 6.7C4 8.5 2.5 12 2.5 12S6 18.5 12 18.5c1.8 0 3.4-.6 4.7-1.3"/><path d="M9.9 9.9a2.8 2.8 0 0 0 4.2 4.2"/>',
		'copy'         => '<rect x="8.5" y="8.5" width="11.5" height="11.5" rx="2"/><path d="M15.5 8.5V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7.5a2 2 0 0 0 2 2h2.5"/>',
		'external'     => '<path d="M14 4h6v6"/><path d="m20 4-8.5 8.5"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
		'check'        => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'plus'         => '<path d="M12 5v14"/><path d="M5 12h14"/>',
		'more'         => '<circle cx="5.5" cy="12" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/><circle cx="18.5" cy="12" r="1.2" fill="currentColor"/>',
		'home'         => '<path d="M4 11 12 4l8 7"/><path d="M6.5 9.5V20h11V9.5"/>',
		'trash'        => '<path d="M4 7h16"/><path d="M9.5 7V4.5h5V7"/><path d="m6 7 1 12.5A1.5 1.5 0 0 0 8.5 21h7a1.5 1.5 0 0 0 1.5-1.5L18 7"/>',
		'folder'       => '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5h4.2l2 2.5h8.8A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5Z"/>',
		'code'         => '<path d="m8 7.5-5 4.5 5 4.5"/><path d="m16 7.5 5 4.5-5 4.5"/><path d="m14.6 5.5-5.2 13"/>',
		'terminal'     => '<rect x="3" y="4.5" width="18" height="15" rx="2"/><path d="m7 9.5 3 2.5-3 2.5"/><path d="M12.5 15H17"/>',
		'chevronright' => '<path d="m9 6 6 6-6 6"/>',
		'chevron'      => '<path d="m6 9 6 6 6-6"/>',
		'image'        => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9.5" r="1.8"/><path d="m21 15.5-5-5L7 20"/>',
		'link'         => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'help'         => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.2-2.4 3.6"/><circle cx="12" cy="17" r=".9" fill="currentColor"/>',
		'search'       => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
		'x'            => '<path d="m6 6 12 12"/><path d="M18 6 6 18"/>',
		'warn'         => '<path d="M10.3 4.6a2 2 0 0 1 3.4 0l7.4 12.8a2 2 0 0 1-1.7 3H4.6a2 2 0 0 1-1.7-3Z"/><path d="M12 9.5v4"/><circle cx="12" cy="16.6" r=".9" fill="currentColor"/>',
		'refresh'      => '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4.5V9h-4.5"/>',
		'desktop'      => '<rect x="3" y="4.5" width="18" height="12" rx="1.5"/><path d="M9 20h6"/><path d="M12 16.5V20"/>',
		'phone'        => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
		'key'          => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8.5-8.5"/><path d="m16 7 2.5 2.5"/><path d="m13.5 9.5 2 2"/>',
		'plug'         => '<path d="M9 3v4"/><path d="M15 3v4"/><path d="M6.5 7h11v3.5a5.5 5.5 0 0 1-11 0Z"/><path d="M12 16v5"/>',
		'chat'         => '<path d="M4 5.5h16v11H9.5L4 20.5Z"/>',
		'diff'         => '<path d="M8 4v10"/><path d="M3 9h10"/><path d="M11 20h10"/><path d="M16 4v6"/>',
		'globe'        => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/>',
		'info'         => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5"/><circle cx="12" cy="7.8" r=".9" fill="currentColor"/>',
		'save'         => '<path d="M5 4h11l3 3v12a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1Z"/><path d="M8 4v5h7V4"/><path d="M8 20v-6h8v6"/>',
	);

	/**
	 * The mark's geometry on a 64-unit grid: a page leaning at the angle of a
	 * slash, with its corner folded over.
	 */
	const MARK_PAGE = '10,56 30,8 42,8 49,20 34,56';
	const MARK_FOLD = '42,8 49,20 36.1,18.44';

	/**
	 * An inline SVG icon.
	 *
	 * @param string $name   Icon name.
	 * @param int    $size   Pixel size.
	 * @param float  $stroke Stroke width.
	 * @return string
	 */
	public static function icon( $name, $size = 18, $stroke = 1.75 ) {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return '';
		}
		return sprintf(
			'<svg class="hp-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="%2$s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			(int) $size,
			esc_attr( (string) $stroke ),
			self::ICONS[ $name ]
		);
	}

	/**
	 * Print an icon.
	 *
	 * @param string $name   Icon name.
	 * @param int    $size   Pixel size.
	 * @param float  $stroke Stroke width.
	 */
	public static function e_icon( $name, $size = 18, $stroke = 1.75 ) {
		echo self::icon( $name, $size, $stroke ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG from the ICONS constant.
	}

	/**
	 * The app icon: the mark in white on ink, with a blue fold.
	 *
	 * @param int $size Pixel size.
	 * @return string
	 */
	public static function app_icon( $size = 28 ) {
		$scale = 0.74;
		$shift = static function ( $points ) use ( $scale ) {
			$out = array();
			foreach ( explode( ' ', $points ) as $pair ) {
				list( $x, $y ) = array_map( 'floatval', explode( ',', $pair ) );
				$out[]         = round( 32 + ( $x - 32 ) * $scale + 0.6, 2 ) . ',' . round( 32 + ( $y - 32 ) * $scale, 2 );
			}
			return implode( ' ', $out );
		};
		return sprintf(
			'<svg class="hp-appicon" width="%1$d" height="%1$d" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><rect width="64" height="64" rx="14.5" fill="#0B0C0F"/><polygon points="%2$s" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="1.3" stroke-linejoin="round"/><polygon points="%3$s" fill="#2D46FF" stroke="#2D46FF" stroke-width="1.3" stroke-linejoin="round"/></svg>',
			(int) $size,
			$shift( self::MARK_PAGE ),
			$shift( self::MARK_FOLD )
		);
	}

	/**
	 * The WordPress menu icon: the mark as one shape with its notch, as a
	 * data URI WordPress recolours to match the admin colour scheme.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$points = array();
		foreach ( explode( ' ', self::MARK_PAGE ) as $pair ) {
			list( $x, $y ) = array_map( 'floatval', explode( ',', $pair ) );
			$points[]      = round( 32 + ( $x - 32 ) * 1.12, 2 ) . ',' . round( 32 + ( $y - 32 ) * 1.12, 2 );
		}
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><polygon fill="black" points="' . implode( ' ', $points ) . '"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress menu icons are base64 data URIs.
	}

	/**
	 * The empty page waiting for a file: the mark outlined, with a blue fold
	 * and an arrow inside.
	 *
	 * @param int $size Pixel size.
	 * @return string
	 */
	public static function drop_mark( $size = 132 ) {
		return sprintf(
			'<svg class="hp-dropmark" width="%1$d" height="%1$d" viewBox="0 0 64 64" fill="none" aria-hidden="true" focusable="false"><polygon points="%2$s" fill="#FFFFFF" stroke="#8D939D" stroke-width="0.9" stroke-dasharray="2.4 1.6" stroke-linejoin="round"/><polygon points="%3$s" fill="#2D46FF" stroke="#2D46FF" stroke-width="0.9" stroke-linejoin="round"/><path d="M30.4 43V30.5M26.4 34.3l4-4 4 4" stroke="#2D46FF" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			(int) $size,
			self::MARK_PAGE,
			self::MARK_FOLD
		);
	}

	/**
	 * Print the plugin header that sits under the WordPress toolbar.
	 *
	 * @param string $active pages, ai or settings.
	 */
	public static function header( $active ) {
		$items = array(
			'pages'    => array( HTMLPP_Admin::list_url(), __( 'Pages', 'html-page-publisher' ) ),
			'ai'       => array( HTMLPP_Admin::ai_url(), __( 'AI assistants', 'html-page-publisher' ) ),
			'settings' => array( HTMLPP_Admin::settings_url(), __( 'Settings', 'html-page-publisher' ) ),
		);
		?>
		<header class="hp-header">
			<a class="hp-header__brand" href="<?php echo esc_url( HTMLPP_Admin::list_url() ); ?>">
				<?php echo self::app_icon( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				<span><?php esc_html_e( 'HTML Page Publisher', 'html-page-publisher' ); ?></span>
			</a>
			<nav class="hp-header__nav" aria-label="<?php esc_attr_e( 'HTML Page Publisher', 'html-page-publisher' ); ?>">
				<?php foreach ( $items as $key => $item ) : ?>
					<a href="<?php echo esc_url( $item[0] ); ?>"<?php echo $key === $active ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $item[1] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="hp-header__end">
				<button type="button" class="hp-header__link" data-hp-help aria-expanded="false">
					<?php self::e_icon( 'help', 16, 1.9 ); ?>
					<span><?php esc_html_e( 'Help', 'html-page-publisher' ); ?></span>
				</button>
				<?php
				/**
				 * Filter whether the header links to HTML Page Publisher Pro.
				 * Pro turns it off.
				 *
				 * @param bool $show Defaults to true.
				 */
				if ( apply_filters( 'htmlpp_show_pro_link', true ) ) :
					?>
					<a class="hp-header__pro" href="<?php echo esc_url( self::pro_url( 'header' ) ); ?>" target="_blank" rel="noopener">
						<?php self::e_icon( 'spark', 15, 2 ); ?>
						<span><?php esc_html_e( 'Get Pro', 'html-page-publisher' ); ?></span>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</header>
		<?php
	}

	/**
	 * A small bar chart of views per day, for the editor's sidebar. Each bar
	 * names its day and count on hover; a screen reader gets one summary.
	 *
	 * @param array $series Y-m-d => views, oldest first.
	 * @return string SVG markup.
	 */
	public static function views_bars( array $series ) {
		$count = count( $series );
		if ( 0 === $count ) {
			return '';
		}
		$max    = max( 1, (int) max( $series ) );
		$width  = 4;
		$gap    = 1;
		$height = 32;
		$total  = $count * ( $width + $gap ) - $gap;
		$bars   = '';
		$i      = 0;
		foreach ( $series as $day => $views ) {
			$views = (int) $views;
			$h     = $views > 0 ? max( 2, round( $views / $max * $height, 1 ) ) : 1;
			$label = sprintf(
				/* translators: 1: date, 2: number of views */
				_n( '%1$s: %2$s view', '%1$s: %2$s views', $views, 'html-page-publisher' ),
				wp_date( get_option( 'date_format' ), strtotime( $day . ' 12:00:00' ) ),
				number_format_i18n( $views )
			);
			$bars .= sprintf(
				'<rect x="%1$d" y="%2$s" width="%3$d" height="%4$s" rx="1" class="%5$s"><title>%6$s</title></rect>',
				$i * ( $width + $gap ),
				$height - $h,
				$width,
				$h,
				$views > 0 ? 'hp-views__bar' : 'hp-views__bar is-zero',
				esc_html( $label )
			);
			++$i;
		}
		return sprintf(
			'<svg class="hp-views__bars" viewBox="0 0 %1$d %2$d" preserveAspectRatio="none" role="img" aria-label="%3$s">%4$s</svg>',
			$total,
			$height,
			esc_attr(
				sprintf(
					/* translators: %d: number of days */
					__( 'Views per day over the last %d days', 'html-page-publisher' ),
					$count
				)
			),
			$bars
		);
	}

	/**
	 * Link to HTML Page Publisher Pro, tagged with where it was clicked.
	 *
	 * @param string $content utm_content.
	 * @return string
	 */
	public static function pro_url( $content = 'admin' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'html-page-publisher',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'pro',
				'utm_content'  => $content,
			),
			'https://plugins.hosseinkarami.com/html-page-publisher/'
		);
	}

	/**
	 * A notice: white card, the status colour only in a tile behind the icon.
	 *
	 * @param string $tone    ok, warn, error or info.
	 * @param string $body    Escaped HTML for the message.
	 * @param string $actions Escaped HTML for buttons or links on the right.
	 * @param array  $args    icon (name), big (bool), class, id, dismiss (bool).
	 * @return string
	 */
	public static function notice( $tone, $body, $actions = '', array $args = array() ) {
		$icons = array(
			'ok'    => 'check',
			'warn'  => 'warn',
			'error' => 'warn',
			'info'  => 'info',
		);
		$tone  = isset( $icons[ $tone ] ) ? $tone : 'info';
		$args  = wp_parse_args(
			$args,
			array(
				'icon'    => $icons[ $tone ],
				'big'     => false,
				'class'   => '',
				'id'      => '',
				'dismiss' => false,
				'role'    => 'error' === $tone ? 'alert' : '',
			)
		);
		$class = trim( 'hp-notice hp-notice--' . $tone . ( $args['big'] ? ' hp-notice--big' : '' ) . ' ' . $args['class'] );
		$out   = '<div class="' . esc_attr( $class ) . '"' . ( '' !== $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : '' ) . ( '' !== $args['role'] ? ' role="' . esc_attr( $args['role'] ) . '"' : '' ) . '>';
		$out  .= '<span class="hp-notice__tile">' . self::icon( $args['icon'], $args['big'] ? 20 : 17, $args['big'] ? 1.9 : 2 ) . '</span>';
		$out  .= '<div class="hp-notice__body">' . $body . '</div>';
		if ( '' !== $actions ) {
			$out .= '<div class="hp-notice__actions">' . $actions . '</div>';
		}
		if ( $args['dismiss'] ) {
			$out .= '<button type="button" class="hp-iconbtn hp-notice__close" data-hp-dismiss aria-label="' . esc_attr__( 'Dismiss this notice', 'html-page-publisher' ) . '">' . self::icon( 'x', 16, 2 ) . '</button>';
		}
		return $out . '</div>';
	}

	/**
	 * Print the notice a form handler left for this page load.
	 *
	 * @param array|null $notice Notice from HTMLPP_Admin::take_notice().
	 */
	public static function print_flash( $notice ) {
		if ( ! $notice || empty( $notice['message'] ) ) {
			return;
		}
		$tones = array(
			'success' => 'ok',
			'warning' => 'warn',
			'error'   => 'error',
			'info'    => 'info',
		);
		$tone  = isset( $tones[ $notice['type'] ] ) ? $tones[ $notice['type'] ] : 'error';
		$body  = ! empty( $notice['raw_html'] ) ? wp_kses_post( $notice['message'] ) : esc_html( $notice['message'] );
		// A tip about the Pro feature that fits what was just done.
		$tip = ! empty( $notice['pro_tip'] ) && 'ok' === $tone ? HTMLPP_Admin::pro_tip( (string) $notice['pro_tip'] ) : '';
		echo self::notice( $tone, '<p>' . $body . '</p>' . $tip, '', array( 'dismiss' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}

	/**
	 * Print the Settings API's messages ("Settings saved.", validation
	 * errors) as plugin notices.
	 */
	public static function print_settings_errors() {
		$tones = array(
			'success' => 'ok',
			'updated' => 'ok',
			'warning' => 'warn',
			'error'   => 'error',
			'info'    => 'info',
		);
		foreach ( (array) get_settings_errors() as $error ) {
			$type = isset( $error['type'] ) && isset( $tones[ $error['type'] ] ) ? $tones[ $error['type'] ] : 'error';
			echo self::notice( $type, '<p>' . wp_kses_post( $error['message'] ) . '</p>', '', array( 'dismiss' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
	}

	/**
	 * A status badge.
	 *
	 * @param string $kind live or draft.
	 * @return string
	 */
	public static function badge( $kind ) {
		if ( 'draft' === $kind ) {
			return '<span class="hp-badge hp-badge--draft"><i aria-hidden="true"></i>' . esc_html__( 'Draft', 'html-page-publisher' ) . '</span>';
		}
		return '<span class="hp-badge hp-badge--live"><i aria-hidden="true"></i>' . esc_html__( 'Live', 'html-page-publisher' ) . '</span>';
	}

	/**
	 * A page's status badge. Add-ons can show their own state here
	 * (scheduled, private, under test).
	 *
	 * @param string $slug      Page slug.
	 * @param array  $meta      Page metadata.
	 * @param bool   $is_public Whether visitors can see it.
	 * @return string
	 */
	public static function status_badge( $slug, array $meta, $is_public ) {
		/**
		 * Filter a page's status badge in the pages list and the editor.
		 *
		 * @since 1.8.0
		 *
		 * @param string $html   Badge markup.
		 * @param string $slug   Page slug.
		 * @param array  $meta   Page metadata.
		 * @param bool   $public Whether visitors can see it.
		 */
		return (string) apply_filters( 'htmlpp_status_badge', self::badge( $is_public ? 'live' : 'draft' ), $slug, $meta, $is_public );
	}

	/**
	 * An address with the part after the last slash in focus.
	 *
	 * @param string $url       Absolute URL.
	 * @param string $css_class Extra class.
	 * @return string
	 */
	public static function address( $url, $css_class = '' ) {
		$parts = self::split_address( $url );
		return '<span class="hp-url ' . esc_attr( $css_class ) . '"><span class="hp-url__pre">' . esc_html( $parts[0] ) . '</span><span class="hp-url__slug">' . esc_html( $parts[1] ) . '</span></span>';
	}

	/**
	 * Split an address into everything up to the last slash, and the rest.
	 *
	 * @param string $url Absolute URL.
	 * @return array{0:string,1:string}
	 */
	public static function split_address( $url ) {
		$bare = (string) preg_replace( '#^https?://#i', '', (string) $url );
		$bare = rtrim( $bare, '/' );
		$cut  = strrpos( $bare, '/' );
		if ( false === $cut ) {
			return array( $bare . '/', '' );
		}
		return array( substr( $bare, 0, $cut + 1 ), substr( $bare, $cut + 1 ) );
	}

	/**
	 * "12 min ago", "Yesterday", or a date.
	 *
	 * @param int $time Timestamp.
	 * @return string
	 */
	public static function when( $time ) {
		$time = (int) $time;
		$diff = time() - $time;
		if ( $diff < MINUTE_IN_SECONDS ) {
			return __( 'Just now', 'html-page-publisher' );
		}
		if ( $diff < HOUR_IN_SECONDS ) {
			/* translators: %d: number of minutes */
			return sprintf( _n( '%d min ago', '%d min ago', (int) floor( $diff / MINUTE_IN_SECONDS ), 'html-page-publisher' ), (int) floor( $diff / MINUTE_IN_SECONDS ) );
		}
		if ( wp_date( 'Y-m-d', $time ) === wp_date( 'Y-m-d' ) ) {
			/* translators: %d: number of hours */
			return sprintf( _n( '%d hour ago', '%d hours ago', (int) floor( $diff / HOUR_IN_SECONDS ), 'html-page-publisher' ), (int) floor( $diff / HOUR_IN_SECONDS ) );
		}
		if ( wp_date( 'Y-m-d', $time ) === wp_date( 'Y-m-d', strtotime( '-1 day', time() ) ) ) {
			return __( 'Yesterday', 'html-page-publisher' );
		}
		/* translators: short date format, see https://www.php.net/manual/datetime.format.php */
		$format = wp_date( 'Y' ) === wp_date( 'Y', $time ) ? __( 'M j', 'html-page-publisher' ) : __( 'M j, Y', 'html-page-publisher' );
		return wp_date( $format, $time );
	}

	/**
	 * A page thumbnail: its link preview image when it has one, otherwise
	 * the page itself, shrunk, in a frame that never runs its scripts.
	 *
	 * @param string $slug      Page slug.
	 * @param string $image_url Link preview image URL ('' for none).
	 * @param string $frame_url URL to show in the frame.
	 * @return string
	 */
	public static function thumb( $slug, $image_url, $frame_url ) {
		$fold = '<b class="hp-thumb__fold" aria-hidden="true"></b>';
		if ( '' !== $image_url ) {
			return '<span class="hp-thumb"><img src="' . esc_url( $image_url ) . '" alt="" loading="lazy" decoding="async" />' . $fold . '</span>';
		}
		return '<span class="hp-thumb hp-thumb--frame" data-slug="' . esc_attr( $slug ) . '"><iframe src="' . esc_url( add_query_arg( 'htmlpp_frame', '1', $frame_url ) ) . '" loading="lazy" sandbox="" tabindex="-1" aria-hidden="true" title=""></iframe>' . $fold . '</span>';
	}

	/**
	 * Print the Desktop / Mobile switch above a preview.
	 *
	 * @param bool $labels Show the words next to the icons.
	 */
	public static function device_switch( $labels = false ) {
		?>
		<div class="hp-seg hp-seg--sm" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'html-page-publisher' ); ?>" data-hp-device>
			<button type="button" class="is-on" aria-pressed="true" data-device="desktop" title="<?php esc_attr_e( 'Desktop', 'html-page-publisher' ); ?>">
				<?php self::e_icon( 'desktop', 16, 1.9 ); ?>
				<span class="<?php echo $labels ? '' : 'screen-reader-text'; ?>"><?php esc_html_e( 'Desktop', 'html-page-publisher' ); ?></span>
			</button>
			<button type="button" aria-pressed="false" data-device="mobile" title="<?php esc_attr_e( 'Mobile', 'html-page-publisher' ); ?>">
				<?php self::e_icon( 'phone', 16, 1.9 ); ?>
				<span class="<?php echo $labels ? '' : 'screen-reader-text'; ?>"><?php esc_html_e( 'Mobile', 'html-page-publisher' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * Allowed markup for the SVG icons inside wp_kses() output.
	 *
	 * @return array
	 */
	public static function kses_icons() {
		$svg = array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
		);
		return array(
			'svg'    => $svg,
			'path'   => array(
				'd'    => true,
				'fill' => true,
			),
			'circle' => array(
				'cx'   => true,
				'cy'   => true,
				'r'    => true,
				'fill' => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
			),
		);
	}
}
