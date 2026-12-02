<?php
/**
 * Settings: page addresses, page files, code on every page, search engines.
 *
 * @package HTMLPP
 *
 * @var array|null $notice      Notice from the last form submission.
 * @var array      $protection  HTMLPP_Storage::direct_access_status().
 * @var string     $recheck_url URL that runs the storage protection check again.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htmlpp_protect = static function () use ( $protection, $recheck_url ) {
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Every notice below is built from escaped parts.
	$status  = isset( $protection['status'] ) ? $protection['status'] : 'unknown';
	$code    = isset( $protection['code'] ) ? (int) $protection['code'] : 0;
	$uploads = HTMLPP_Delivery::UPLOADS === HTMLPP_Delivery::mode();
	$again   = '<a class="hp-link hp-nowrap" href="' . esc_url( $recheck_url ) . '">' . HTMLPP_Admin_UI::icon( 'refresh', 14, 2 ) . esc_html__( 'Check again', 'html-page-publisher' ) . '</a>';

	if ( 'blocked' === $status ) {
		$body = '<p><strong>' . esc_html__( 'Page files are protected.', 'html-page-publisher' ) . '</strong> ' . esc_html(
			sprintf(
				/* translators: %d: HTTP status code */
				__( 'Requests straight to the uploads folder are refused (HTTP %d), so pages open only at their address.', 'html-page-publisher' ),
				$code ? $code : 403
			)
		) . '</p>';
		echo HTMLPP_Admin_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			'ok',
			$body,
			$again,
			array(
				'icon'  => 'lock',
				'class' => 'hp-notice--inline',
			)
		);
		return;
	}
	if ( 'open' === $status && $uploads ) {
		$body = '<p><strong>' . esc_html__( 'Pages load their files from the uploads folder.', 'html-page-publisher' ) . '</strong> ' . esc_html__( 'This host answers requests for CSS, JavaScript and images itself, so keep the plugin’s uploads folder reachable. Anyone who guesses a page’s folder can open its files, drafts included.', 'html-page-publisher' ) . '</p>';
		echo HTMLPP_Admin_UI::notice( 'info', $body, $again, array( 'class' => 'hp-notice--inline' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		return;
	}
	if ( 'open' === $status ) {
		$body = '<p><strong>' . esc_html__( 'Page files can be opened directly.', 'html-page-publisher' ) . '</strong> ' . esc_html__( 'Your web server doesn’t apply the .htaccess rules the plugin writes (usual on nginx, and on Apache set to AllowOverride None). Pages still work, but anyone who guesses a page’s folder can open its files, drafts included. On nginx, add this to your server block and reload:', 'html-page-publisher' ) . '</p>';
	} else {
		if ( 0 === $code ) {
			$why = __( 'The site couldn’t reach its own uploads folder; this host seems to block requests a site makes to itself.', 'html-page-publisher' );
		} elseif ( 401 === $code ) {
			$why = __( 'The uploads folder is behind a password (HTTP 401).', 'html-page-publisher' );
		} elseif ( 404 === $code ) {
			$why = __( 'The uploads address returned HTTP 404. It may not point at this site’s uploads folder (a custom upload path, a CDN or an offload plugin).', 'html-page-publisher' );
		} else {
			/* translators: %d: HTTP status code */
			$why = sprintf( __( 'The uploads address returned HTTP %d.', 'html-page-publisher' ), $code );
		}
		$body = '<p><strong>' . esc_html__( 'Couldn’t check whether page files are protected.', 'html-page-publisher' ) . '</strong> ' . esc_html( $why ) . ' ' . esc_html__( 'On Apache and LiteSpeed the plugin’s .htaccess rules apply by themselves. On nginx, add this to your server block:', 'html-page-publisher' ) . '</p>';
	}
	ob_start();
	HTMLPP_Admin::code_block( __( 'nginx', 'html-page-publisher' ), HTMLPP_Storage::nginx_rule(), 'htmlpp-nginx-rule' );
	$body .= (string) ob_get_clean();
	echo HTMLPP_Admin_UI::notice( 'open' === $status ? 'warn' : 'info', $body, $again, array( 'class' => 'hp-notice--inline' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	// phpcs:enable
};
?>
<div class="wrap hp hp--settings">
	<?php HTMLPP_Admin_UI::header( 'settings' ); ?>

	<div class="hp-content">
		<?php HTMLPP_Admin::print_notices(); ?>
		<div class="wp-header-end"></div>
		<?php HTMLPP_Admin_UI::print_settings_errors(); ?>
		<?php HTMLPP_Admin_UI::print_flash( $notice ); ?>

		<div class="hp-titlebar">
			<div>
				<h1 class="hp-h1"><?php esc_html_e( 'Settings', 'html-page-publisher' ); ?></h1>
				<p class="hp-sub"><?php esc_html_e( 'Addresses, page files and code for every page.', 'html-page-publisher' ); ?></p>
			</div>
		</div>

		<?php
		/**
		 * Fires above the settings form, for an add-on's own card (a licence,
		 * for example). Use your own form; this one posts to options.php.
		 *
		 * @since 1.8.0
		 */
		do_action( 'htmlpp_settings_before' );
		?>

		<form method="post" action="options.php" class="hp-settingsform" data-hp-settings>
			<?php settings_fields( 'htmlpp_settings_group' ); ?>
			<div class="hp-card hp-settings">
				<?php
				HTMLPP_Settings::render_sections( HTMLPP_Settings::PAGE_GENERAL, array( 'htmlpp_files_section' => $htmlpp_protect ) );
				HTMLPP_Settings::render_sections( HTMLPP_Settings::PAGE_TRACKING );
				?>
			</div>
			<div class="hp-savebar">
				<span class="hp-muted"><?php esc_html_e( 'Changes apply to every page.', 'html-page-publisher' ); ?></span>
				<button type="submit" class="hp-btn hp-btn--primary"><?php esc_html_e( 'Save settings', 'html-page-publisher' ); ?></button>
			</div>
		</form>
	</div>
</div>
