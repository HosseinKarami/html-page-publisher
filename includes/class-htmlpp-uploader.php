<?php
/**
 * Admin form handlers: parse the request, call HTMLPP_Page_Service, return a
 * notice. All page logic lives in the service so REST and WP-CLI share it.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form handlers for every admin mutation.
 */
class HTMLPP_Uploader {

	/**
	 * Image types accepted into a page's folder. Images are validated by
	 * wp_handle_upload() (real MIME sniffing); other types are vetted by
	 * extension and content first.
	 *
	 * @return array<string,string> wp_handle_upload() style mimes array.
	 */
	public static function allowed_image_mimes() {
		$mimes = array(
			'png'      => 'image/png',
			'jpg|jpeg' => 'image/jpeg',
			'gif'      => 'image/gif',
			'svg'      => 'image/svg+xml',
			'webp'     => 'image/webp',
			'avif'     => 'image/avif',
			'ico'      => 'image/x-icon',
			'bmp'      => 'image/bmp',
		);

		/**
		 * Filter the image MIME types accepted for page assets.
		 *
		 * @param array $mimes Extension pattern => MIME type.
		 */
		return (array) apply_filters( 'htmlpp_allowed_asset_mimes', $mimes );
	}

	/**
	 * Every extension accepted as a page file (images + CSS/JS/fonts/media).
	 *
	 * @return string[]
	 */
	public static function allowed_asset_extensions() {
		$ext = HTMLPP_Zip::allowed_extensions();
		foreach ( array_keys( self::allowed_image_mimes() ) as $key ) {
			$ext = array_merge( $ext, explode( '|', (string) $key ) );
		}
		return array_values( array_unique( array_map( 'strtolower', $ext ) ) );
	}

	/**
	 * File types that can run script when opened from the site, so adding
	 * them needs permission to write page markup.
	 *
	 * @return string[]
	 */
	public static function markup_extensions() {
		return array( 'html', 'htm', 'xml', 'svg', 'js', 'mjs' );
	}

	/**
	 * Comma-separated accept="" list for file inputs.
	 *
	 * @return string
	 */
	public static function accept_attribute() {
		return '.' . implode( ',.', self::allowed_asset_extensions() );
	}

	/**
	 * Whether in-browser HTML editing is locked down.
	 *
	 * Mirrors WordPress core's file-editor lockdown: if an admin has set
	 * DISALLOW_FILE_EDIT or DISALLOW_FILE_MODS, editing page HTML from the
	 * dashboard is disabled too (same trust surface as the core editor).
	 *
	 * @return bool
	 */
	public static function file_editing_disabled() {
		$disabled = ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT )
			|| ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );

		/**
		 * Filter whether in-dashboard editing of pages is disabled.
		 *
		 * @param bool $disabled Defaults to the DISALLOW_FILE_EDIT / DISALLOW_FILE_MODS state.
		 */
		return (bool) apply_filters( 'htmlpp_editing_disabled', $disabled );
	}

	/**
	 * Human-readable message for a PHP upload error code.
	 *
	 * @param int $code One of the UPLOAD_ERR_* constants.
	 * @return string '' when the code is UPLOAD_ERR_OK.
	 */
	public static function upload_error_message( $code ) {
		switch ( (int) $code ) {
			case UPLOAD_ERR_OK:
				return '';
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				return sprintf(
					/* translators: %s: maximum upload size, e.g. 8 MB */
					__( 'The file is larger than this server allows (%s). Ask your host to raise upload_max_filesize and post_max_size.', 'html-page-publisher' ),
					size_format( wp_max_upload_size() )
				);
			case UPLOAD_ERR_PARTIAL:
				return __( 'The file was only partially uploaded. Please try again.', 'html-page-publisher' );
			case UPLOAD_ERR_NO_FILE:
				return __( 'No file was uploaded.', 'html-page-publisher' );
			case UPLOAD_ERR_NO_TMP_DIR:
			case UPLOAD_ERR_CANT_WRITE:
				return __( 'The server could not store the uploaded file (missing temp folder or disk not writable).', 'html-page-publisher' );
			case UPLOAD_ERR_EXTENSION:
				return __( 'A PHP extension blocked the upload.', 'html-page-publisher' );
			default:
				return __( 'Upload failed.', 'html-page-publisher' );
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Dispatch
	|--------------------------------------------------------------------------
	*/

	/**
	 * Route the request to the appropriate handler. Each handler calls
	 * check_admin_referer() as its first line.
	 *
	 * @return array|null Notice (type, message, raw_html, slug) or null if no action.
	 */
	public static function handle_request() {
		if ( ! current_user_can( HTMLPP_Plugin::capability() ) ) {
			return null;
		}

		// Branches that write raw page markup need the unfiltered_html trust
		// level; managing existing pages (delete, settings, preview) does not.
		$writes_markup = array( 'htmlpp_upload', 'htmlpp_edit', 'htmlpp_restore', 'htmlpp_duplicate', 'htmlpp_fix_ref', 'htmlpp_sample' );

		$handlers = array(
			'htmlpp_delete'         => 'handle_delete',
			'htmlpp_upload'         => 'handle_upload',
			'htmlpp_edit'           => 'handle_edit',
			'htmlpp_restore'        => 'handle_restore',
			'htmlpp_asset_upload'   => 'handle_asset_upload',
			'htmlpp_asset_replace'  => 'handle_asset_replace',
			'htmlpp_asset_delete'   => 'handle_asset_delete',
			'htmlpp_page_settings'  => 'handle_page_settings',
			'htmlpp_page_seo'       => 'handle_page_seo',
			'htmlpp_missing_upload' => 'handle_missing_upload',
			'htmlpp_fix_ref'        => 'handle_fix_reference',
			'htmlpp_duplicate'      => 'handle_duplicate',
			'htmlpp_reset_preview'  => 'handle_reset_preview',
			'htmlpp_save'           => 'handle_save',
			'htmlpp_sample'         => 'handle_sample',
		);

		foreach ( $handlers as $key => $method ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Dispatch only; nonce verified inside each handler.
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			if ( in_array( $key, $writes_markup, true ) && ! HTMLPP_Plugin::can_write_markup() ) {
				return array(
					'type'    => 'error',
					'message' => HTMLPP_Plugin::markup_denied_message(),
				);
			}
			return call_user_func( array( __CLASS__, $method ) );
		}

		return null;
	}

	/**
	 * Service instance.
	 *
	 * @return HTMLPP_Page_Service
	 */
	private static function service() {
		return htmlpp()->pages;
	}

	/**
	 * Notice from a WP_Error.
	 *
	 * @param WP_Error $error Error.
	 * @return array
	 */
	private static function error_notice( $error ) {
		return array(
			'type'    => 'error',
			'message' => $error->get_error_message(),
		);
	}

	/**
	 * Read a slug from a POST field.
	 *
	 * @param string $key POST key.
	 * @return string Sanitized slug or ''.
	 */
	private static function post_slug( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		if ( ! isset( $_POST[ $key ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		return HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
	}

	/**
	 * Read a relative file reference ("assets/hero.png") from POST.
	 *
	 * @return string
	 */
	private static function post_reference() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		if ( isset( $_POST['htmlpp_asset_ref'] ) ) {
			return sanitize_text_field( wp_unslash( $_POST['htmlpp_asset_ref'] ) );
		}
		if ( isset( $_POST['htmlpp_asset_name'] ) ) {
			return 'assets/' . sanitize_file_name( wp_unslash( $_POST['htmlpp_asset_name'] ) );
		}
		// phpcs:enable
		return '';
	}

	/**
	 * Link markup for a page URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function link( $url ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>';
	}

	/*
	|--------------------------------------------------------------------------
	| Handlers
	|--------------------------------------------------------------------------
	*/

	/**
	 * Delete handler.
	 *
	 * @return array
	 */
	private static function handle_delete() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug   = self::post_slug( 'htmlpp_delete' );
		$result = self::service()->delete( $slug );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: page slug */
				__( 'Deleted "%s".', 'html-page-publisher' ),
				$slug
			),
		);
	}

	/**
	 * Edit handler — save hand-edited HTML back to a page's index.html.
	 *
	 * @return array
	 */
	private static function handle_edit() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_edit' );

		if ( ! isset( $_POST['htmlpp_content'] ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Nothing was saved: the submitted HTML was missing.', 'html-page-publisher' ),
			);
		}

		// The payload is raw page markup (same trust model as an uploaded
		// .html file: only manage_options users reach this). The service
		// passes it through HTMLPP_Sanitizer before writing, exactly like uploads.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw HTML is the payload; sanitized via HTMLPP_Sanitizer in the service.
		$result = self::service()->update_html( $slug, (string) wp_unslash( $_POST['htmlpp_content'] ) );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}

		return array(
			'type'     => 'success',
			'message'  => sprintf(
				/* translators: %s: HTML anchor to the published page */
				__( 'Saved! The previous version was backed up. %s', 'html-page-publisher' ),
				self::link( $result['url'] )
			),
			'raw_html' => true,
		);
	}

	/**
	 * Restore handler — reinstate a previous backup as the live page.
	 *
	 * @return array
	 */
	private static function handle_restore() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug   = self::post_slug( 'htmlpp_restore' );
		$backup = isset( $_POST['htmlpp_backup'] ) ? sanitize_file_name( wp_unslash( $_POST['htmlpp_backup'] ) ) : '';
		$result = self::service()->restore( $slug, $backup );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => __( 'Restored a previous version. The version it replaced was backed up.', 'html-page-publisher' ),
		);
	}

	/**
	 * Save status, custom path, SEO flags and (optionally) a new slug.
	 *
	 * @return array
	 */
	private static function handle_page_settings() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_page_settings' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$fields   = array(
			'status'      => isset( $_POST['htmlpp_status'] ) && 'draft' === sanitize_key( wp_unslash( $_POST['htmlpp_status'] ) ) ? 'draft' : 'published',
			'path'        => isset( $_POST['htmlpp_path'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_path'] ) ) : '',
			'noindex'     => ! empty( $_POST['htmlpp_noindex'] ),
			'no_snippets' => ! empty( $_POST['htmlpp_no_snippets'] ),
		);
		$new_slug = isset( $_POST['htmlpp_new_slug'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_POST['htmlpp_new_slug'] ) ) ) : '';
		// phpcs:enable

		$messages = array();

		// Rename first so metadata lands on the new slug.
		if ( '' !== $new_slug && $new_slug !== $slug ) {
			$result = self::service()->rename( $slug, $new_slug );
			if ( is_wp_error( $result ) ) {
				return self::error_notice( $result );
			}
			$messages[] = sprintf(
				/* translators: 1: old slug, 2: new slug */
				__( 'Renamed "%1$s" to "%2$s"; the old URL now redirects to the new one.', 'html-page-publisher' ),
				$slug,
				$new_slug
			);
			$slug = $new_slug;
		}

		$result = self::service()->set_meta( $slug, $fields );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		$messages   = array_merge( $messages, $result['messages'] );
		$messages[] = 'draft' === $result['status']
			? __( 'Settings saved. The page is a draft: only administrators and anyone with the preview link can see it.', 'html-page-publisher' )
			: __( 'Settings saved.', 'html-page-publisher' );

		return array(
			'type'    => 'success',
			'message' => implode( ' ', $messages ),
			'slug'    => $slug,
		);
	}

	/**
	 * Save a page's link preview fields (title, description, image).
	 *
	 * @return array
	 */
	private static function handle_page_seo() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_page_seo' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$fields = array(
			'seo_title'       => isset( $_POST['htmlpp_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_seo_title'] ) ) : '',
			'seo_description' => isset( $_POST['htmlpp_seo_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['htmlpp_seo_description'] ) ) : '',
			'seo_image'       => isset( $_POST['htmlpp_seo_image'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_seo_image'] ) ) : '',
		);
		// phpcs:enable

		$result = self::service()->set_meta( $slug, $fields );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => __( 'Link preview saved. Apps that already showed this link may keep their old preview for a while.', 'html-page-publisher' ),
		);
	}

	/**
	 * Upload a file the page refers to, stored at exactly that path.
	 *
	 * @return array
	 */
	private static function handle_missing_upload() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_missing_upload' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$reference = isset( $_POST['htmlpp_missing_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_missing_ref'] ) ) : '';
		if ( ! isset( $_FILES['htmlpp_missing_file']['name'] ) || '' === $_FILES['htmlpp_missing_file']['name'] ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Please choose a file to upload.', 'html-page-publisher' ),
			);
		}
		$single = self::normalize_file( $_FILES['htmlpp_missing_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field-by-field in normalize_file().
		// phpcs:enable

		$error = self::upload_error_message( $single['error'] );
		if ( '' !== $error ) {
			return array(
				'type'    => 'error',
				'message' => $error,
			);
		}

		$stored = self::service()->store_file_at( $slug, $single, $reference, 'upload' );
		if ( is_wp_error( $stored ) ) {
			return self::error_notice( $stored );
		}
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: file path, e.g. images/hero.png */
				__( 'Uploaded %s. The page now finds it.', 'html-page-publisher' ),
				$stored
			),
		);
	}

	/**
	 * Point a missing reference at a file that is in the page's folder.
	 *
	 * @return array
	 */
	private static function handle_fix_reference() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_fix_ref' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$from = isset( $_POST['htmlpp_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_ref'] ) ) : '';
		$to   = isset( $_POST['htmlpp_ref_to'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_ref_to'] ) ) : '';
		// phpcs:enable

		$result = self::service()->fix_reference( $slug, $from, $to );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: 1: old file path, 2: new file path */
				__( 'The page now uses %2$s instead of %1$s. The previous version was saved to the page’s history.', 'html-page-publisher' ),
				$from,
				$to
			),
		);
	}

	/**
	 * Invalidate a page's preview link.
	 *
	 * @return array
	 */
	private static function handle_reset_preview() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug   = self::post_slug( 'htmlpp_reset_preview' );
		$result = self::service()->reset_preview( $slug );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => __( 'The old preview link no longer works. Share the new one from the Preview button.', 'html-page-publisher' ),
			'slug'    => $slug,
		);
	}

	/**
	 * Duplicate a page (files only) to a new slug as a draft.
	 *
	 * @return array
	 */
	private static function handle_duplicate() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$from     = self::post_slug( 'htmlpp_duplicate' );
		$new_slug = self::post_slug( 'htmlpp_new_slug' );
		if ( '' === $new_slug && '' !== $from ) {
			$new_slug = self::free_slug( $from . '-copy' );
		}
		$result = self::service()->duplicate( $from, $new_slug );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: new page slug */
				__( 'Copied to “%s” as a draft. Switch its status to Live when it’s ready.', 'html-page-publisher' ),
				$result['slug']
			),
			'slug'    => $result['slug'],
			'pro_tip' => 'ab',
		);
	}

	/**
	 * The editor's single Save: the HTML (when it changed), the page's
	 * settings and its link preview, in that order, so a rename lands last.
	 *
	 * @return array
	 */
	private static function handle_save() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = self::post_slug( 'htmlpp_save' );
		if ( '' === $slug || ! HTMLPP_Storage::page_exists( $slug ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'That page could not be found.', 'html-page-publisher' ),
			);
		}

		$messages = array();
		$tip      = '';

		// 1. The HTML, only when it differs from what is saved. Browsers send
		// textarea line endings as CRLF, so compare without them.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['htmlpp_content'] ) && ! self::file_editing_disabled() ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw HTML is the payload; sanitized via HTMLPP_Sanitizer in the service.
			$posted  = (string) wp_unslash( $_POST['htmlpp_content'] );
			$current = HTMLPP_Storage::read_page( $slug );
			if ( false !== $current && str_replace( "\r\n", "\n", $posted ) !== str_replace( "\r\n", "\n", $current ) ) {
				if ( ! HTMLPP_Plugin::can_write_markup() ) {
					return array(
						'type'    => 'error',
						'message' => HTMLPP_Plugin::markup_denied_message(),
					);
				}
				$result = self::service()->update_html( $slug, $posted );
				if ( is_wp_error( $result ) ) {
					return self::error_notice( $result );
				}
				$messages[] = __( 'Saved. The previous version is in History.', 'html-page-publisher' );
			}
		}

		// 2. Rename, before the settings, so they land on the new slug.
		$new_slug = isset( $_POST['htmlpp_new_slug'] ) ? HTMLPP_Storage::sanitize_slug( sanitize_text_field( wp_unslash( $_POST['htmlpp_new_slug'] ) ) ) : '';
		if ( '' !== $new_slug && $new_slug !== $slug && ! self::file_editing_disabled() ) {
			$result = self::service()->rename( $slug, $new_slug );
			if ( is_wp_error( $result ) ) {
				return self::error_notice( $result );
			}
			$messages[] = sprintf(
				/* translators: 1: old slug, 2: new slug */
				__( 'Moved from “%1$s” to “%2$s”. The old address redirects here.', 'html-page-publisher' ),
				$slug,
				$new_slug
			);
			$slug = $new_slug;
		}

		// 3. Status, address and link preview. Fields not on the form keep
		// their saved values.
		$before = HTMLPP_Meta::get( $slug );
		$fields = array();
		if ( isset( $_POST['htmlpp_status'] ) ) {
			$fields['status'] = 'draft' === sanitize_key( wp_unslash( $_POST['htmlpp_status'] ) ) ? 'draft' : 'published';
		}
		if ( isset( $_POST['htmlpp_address'] ) ) {
			$address = sanitize_key( wp_unslash( $_POST['htmlpp_address'] ) );
			$path    = isset( $_POST['htmlpp_path'] ) ? sanitize_text_field( wp_unslash( $_POST['htmlpp_path'] ) ) : '';
			if ( 'home' === $address ) {
				$fields['path'] = '/';
			} elseif ( 'path' === $address ) {
				$fields['path'] = $path;
			} else {
				$fields['path'] = '';
			}
		}
		if ( isset( $_POST['htmlpp_flags'] ) ) {
			// Toggles phrased positively on the form: "show in search results"
			// and "add site-wide code".
			$fields['noindex']     = empty( $_POST['htmlpp_indexed'] );
			$fields['no_snippets'] = empty( $_POST['htmlpp_snippets'] );
		}
		foreach ( array( 'seo_title', 'seo_image' ) as $key ) {
			if ( isset( $_POST[ 'htmlpp_' . $key ] ) ) {
				$fields[ $key ] = sanitize_text_field( wp_unslash( $_POST[ 'htmlpp_' . $key ] ) );
			}
		}
		if ( isset( $_POST['htmlpp_seo_description'] ) ) {
			$fields['seo_description'] = sanitize_textarea_field( wp_unslash( $_POST['htmlpp_seo_description'] ) );
		}
		// phpcs:enable

		if ( ! empty( $fields ) ) {
			$result = self::service()->set_meta( $slug, $fields );
			if ( is_wp_error( $result ) ) {
				return self::error_notice( $result );
			}
			$messages = array_merge( $messages, $result['messages'] );

			$after = HTMLPP_Meta::get( $slug );
			if ( $before['status'] !== $after['status'] ) {
				$messages[] = 'draft' === $after['status']
					? __( 'It’s a draft now: only administrators and people with the preview link can see it.', 'html-page-publisher' )
					: __( 'It’s live now.', 'html-page-publisher' );
				if ( 'draft' === $after['status'] ) {
					$tip = 'schedule';
				}
			}
		}

		/**
		 * Save an add-on's fields from the editor's single Save. The nonce is
		 * already checked; read the add-on's own fields from $_POST. Return
		 * messages to show, or a WP_Error to stop and show its message.
		 *
		 * @since 1.8.0
		 *
		 * @param string[] $messages Messages so far.
		 * @param string   $slug     Page slug, after any rename.
		 */
		$messages = apply_filters( 'htmlpp_save_page', $messages, $slug );
		if ( is_wp_error( $messages ) ) {
			return self::error_notice( $messages );
		}
		$messages = (array) $messages;

		if ( empty( $messages ) ) {
			$messages[] = __( 'Changes saved.', 'html-page-publisher' );
		}

		$notice = array(
			'type'    => 'success',
			'message' => implode( ' ', array_unique( $messages ) ),
			'slug'    => $slug,
		);
		if ( '' !== $tip ) {
			$notice['pro_tip'] = $tip;
		}
		return $notice;
	}

	/**
	 * Publish the bundled sample page as a draft, to try the plugin.
	 *
	 * @return array
	 */
	private static function handle_sample() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$html = HTMLPP_Storage::get_contents( HTMLPP_PLUGIN_DIR . 'assets/sample/index.html' );
		if ( false === $html ) {
			return array(
				'type'    => 'error',
				'message' => __( 'The sample page is missing from the plugin folder.', 'html-page-publisher' ),
			);
		}

		$page = self::service()->create(
			self::free_slug( 'sample-page' ),
			array(
				'html'   => $html,
				'status' => 'draft',
				'mode'   => 'upload',
			)
		);
		if ( is_wp_error( $page ) ) {
			return self::error_notice( $page );
		}
		return array(
			'type'    => 'success',
			'message' => __( 'The sample page is saved as a draft. Open it, change it, then make it live or delete it.', 'html-page-publisher' ),
			'slug'    => $page['slug'],
		);
	}

	/**
	 * A slug no page uses yet: the one given, or it with -2, -3… added.
	 *
	 * @param string $base Wanted slug.
	 * @return string
	 */
	private static function free_slug( $base ) {
		$base = HTMLPP_Storage::sanitize_slug( $base );
		$slug = $base;
		$n    = 2;
		while ( HTMLPP_Storage::page_exists( $slug ) && $n < 100 ) {
			$slug = $base . '-' . $n;
			++$n;
		}
		return $slug;
	}

	/**
	 * Add file(s) to an existing page's assets folder.
	 *
	 * @return array
	 */
	private static function handle_asset_upload() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug  = self::post_slug( 'htmlpp_asset_upload' );
		$batch = self::posted_files();
		if ( empty( $batch ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Please choose at least one file to upload.', 'html-page-publisher' ),
			);
		}

		$result = self::store_batch( $slug, $batch );
		return self::files_notice( $result, __( 'Files uploaded to the page’s assets folder.', 'html-page-publisher' ) );
	}

	/**
	 * Replace one existing file in place (same name), so the HTML's
	 * existing references keep resolving.
	 *
	 * @return array
	 */
	private static function handle_asset_replace() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		if ( self::file_editing_disabled() ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Editing is disabled by the DISALLOW_FILE_EDIT / DISALLOW_FILE_MODS constant.', 'html-page-publisher' ),
			);
		}

		$slug      = self::post_slug( 'htmlpp_asset_replace' );
		$reference = self::post_reference();

		$target = ( '' !== $slug && '' !== $reference ) ? HTMLPP_Storage::file_path( $slug, $reference ) : '';
		if ( '' === $target ) {
			return array(
				'type'    => 'error',
				'message' => __( 'That file could not be found.', 'html-page-publisher' ),
			);
		}

		if ( ! isset( $_FILES['htmlpp_asset_file']['name'] ) || '' === $_FILES['htmlpp_asset_file']['name'] ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Please choose a replacement file.', 'html-page-publisher' ),
			);
		}

		$single = self::normalize_file( $_FILES['htmlpp_asset_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field-by-field in normalize_file().

		$error = self::upload_error_message( $single['error'] );
		if ( '' !== $error ) {
			return array(
				'type'    => 'error',
				'message' => $error,
			);
		}

		if ( self::normalize_ext( pathinfo( $target, PATHINFO_EXTENSION ) ) !== self::normalize_ext( pathinfo( $single['name'], PATHINFO_EXTENSION ) ) ) {
			return array(
				'type'    => 'error',
				'message' => sprintf(
					/* translators: %s: required file extension, e.g. .png */
					__( 'The replacement must be the same file type (%s) so existing references keep working.', 'html-page-publisher' ),
					'.' . strtolower( pathinfo( $target, PATHINFO_EXTENSION ) )
				),
			);
		}

		$moved = self::move_asset( $single, dirname( $target ), 'upload' );
		if ( isset( $moved['error'] ) || empty( $moved['file'] ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'The replacement file was rejected (unsupported or invalid file).', 'html-page-publisher' ) . ( ! empty( $moved['error'] ) ? ' ' . $moved['error'] : '' ),
			);
		}

		// The upload landed under a uniquified name; move it onto the
		// original filename so the page's existing references keep resolving.
		if ( $target !== $moved['file'] && ! HTMLPP_Storage::move( $moved['file'], $target ) ) {
			wp_delete_file( $moved['file'] );
			return array(
				'type'    => 'error',
				'message' => __( 'Could not overwrite the original file.', 'html-page-publisher' ),
			);
		}

		/**
		 * Fires after a page file was replaced in place.
		 *
		 * @param string $slug      Page slug.
		 * @param string $reference Relative file path.
		 */
		do_action( 'htmlpp_asset_replaced', $slug, $reference );

		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: file reference */
				__( 'Replaced “%s”. If you still see the old file, clear your browser or CDN cache.', 'html-page-publisher' ),
				$reference
			),
		);
	}

	/**
	 * Delete one file from a page's folder.
	 *
	 * @return array
	 */
	private static function handle_asset_delete() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$reference = self::post_reference();
		$result    = self::service()->delete_file( self::post_slug( 'htmlpp_asset_delete' ), $reference );
		if ( is_wp_error( $result ) ) {
			return self::error_notice( $result );
		}
		if ( $result['still_referenced'] ) {
			return array(
				'type'    => 'error',
				'message' => sprintf(
					/* translators: %s: file reference */
					__( 'Deleted “%s”, but it is still referenced in the page HTML — that file will be missing until you update the HTML.', 'html-page-publisher' ),
					$reference
				),
			);
		}
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: file reference */
				__( 'Deleted “%s”.', 'html-page-publisher' ),
				$reference
			),
		);
	}

	/**
	 * Upload handler: HTML file or ZIP bundle, optional files, draft flag.
	 *
	 * @return array
	 */
	private static function handle_upload() {
		check_admin_referer( 'htmlpp_action', 'htmlpp_nonce' );

		$slug = isset( $_POST['page_slug'] ) ? sanitize_title( wp_unslash( $_POST['page_slug'] ) ) : '';

		if ( ! isset( $_FILES['html_file'] ) || ! is_array( $_FILES['html_file'] ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Please upload an HTML file or a ZIP bundle.', 'html-page-publisher' ),
			);
		}

		$file  = self::normalize_file( $_FILES['html_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field-by-field in normalize_file().
		$error = self::upload_error_message( $file['error'] );
		if ( '' !== $error ) {
			return array(
				'type'    => 'error',
				'message' => $error,
			);
		}
		if ( '' === $file['name'] || '' === $file['tmp_name'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return array(
				'type'    => 'error',
				'message' => __( 'Please upload an HTML file or a ZIP bundle.', 'html-page-publisher' ),
			);
		}

		$ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$args = array(
			'status'    => empty( $_POST['htmlpp_draft'] ) ? 'published' : 'draft',
			'overwrite' => ! empty( $_POST['htmlpp_overwrite'] ),
			'files'     => self::posted_files(),
			'mode'      => 'upload',
		);
		if ( 'zip' === $ext ) {
			$args['zip'] = $file['tmp_name'];
		} elseif ( in_array( $ext, array( 'html', 'htm' ), true ) ) {
			$html = HTMLPP_Storage::get_contents( $file['tmp_name'] );
			if ( false === $html ) {
				return array(
					'type'    => 'error',
					'message' => __( 'Could not read uploaded HTML.', 'html-page-publisher' ),
				);
			}
			$args['html'] = $html;
		} else {
			return array(
				'type'    => 'error',
				'message' => __( 'Only .html, .htm or .zip files are allowed.', 'html-page-publisher' ),
			);
		}

		$page = self::service()->create( $slug, $args );
		if ( ! is_wp_error( $page ) ) {
			$placed = self::store_reference_files( $page['slug'] );
			if ( ! empty( $placed ) ) {
				$page['file_errors'] = array_merge( $page['file_errors'], $placed );
			}
		}
		if ( is_wp_error( $page ) ) {
			$notice = self::error_notice( $page );
			if ( 'htmlpp_exists' === $page->get_error_code() ) {
				$notice['message'] = sprintf(
					/* translators: %s: page slug */
					__( 'A page with the slug %s already exists. Tick “Replace the existing page” to overwrite it (the current version is kept in its history), or choose a different slug.', 'html-page-publisher' ),
					'<code>' . esc_html( $slug ) . '</code>'
				);
				$notice['raw_html'] = true;
			}
			return $notice;
		}

		return self::published_notice( $page );
	}

	/**
	 * The notice after a page is published, saved as a draft or replaced.
	 *
	 * 'others' carries the problems apart from missing files, for the New
	 * page screen, whose published card lists missing files itself.
	 *
	 * @param array $page Result of HTMLPP_Page_Service::create().
	 * @return array Notice.
	 */
	private static function published_notice( array $page ) {
		$link = self::link( 'draft' === $page['status'] ? $page['preview_url'] : $page['url'] );
		if ( 'draft' === $page['status'] ) {
			/* translators: %s: HTML anchor to the preview URL */
			$message = sprintf( __( 'Saved as a draft. Preview it here (the link works without logging in): %s', 'html-page-publisher' ), $link );
		} elseif ( ! $page['created'] ) {
			/* translators: %s: HTML anchor to the published page */
			$message = sprintf( __( 'Replaced! The previous version was saved to the page’s history. %s', 'html-page-publisher' ), $link );
		} else {
			/* translators: %s: HTML anchor to the published page */
			$message = sprintf( __( 'Published! %s', 'html-page-publisher' ), $link );
		}

		$problems = array();
		if ( ! empty( $page['skipped'] ) ) {
			$more       = count( $page['skipped'] ) - 10;
			$problems[] = sprintf(
				/* translators: %d: number of files skipped while unpacking a ZIP */
				_n( '%d file in the ZIP was skipped:', '%d files in the ZIP were skipped:', count( $page['skipped'] ), 'html-page-publisher' ),
				count( $page['skipped'] )
			) . ' ' . implode( ', ', array_slice( $page['skipped'], 0, 10 ) ) . ( $more > 0 ? ' ' . sprintf(
				/* translators: %d: number of additional skipped files */
				__( '… and %d more.', 'html-page-publisher' ),
				$more
			) : '' );
		}
		if ( ! empty( $page['file_errors'] ) ) {
			$problems[] = sprintf(
				/* translators: %d: number of files that failed */
				_n( 'However, %d file could not be uploaded:', 'However, %d files could not be uploaded:', count( $page['file_errors'] ), 'html-page-publisher' ),
				count( $page['file_errors'] )
			) . ' ' . implode( ' ', $page['file_errors'] );
		}

		$others = $problems;

		// Files the page refers to but nobody uploaded: send the user to the
		// edit screen, which lists them with a way to add each one.
		$missing = self::service()->missing_files( $page['slug'] );
		$missing = is_wp_error( $missing ) ? array() : $missing;
		if ( ! empty( $missing ) ) {
			$problems[] = sprintf(
				/* translators: %d: number of missing files */
				_n(
					'%d file the page uses wasn’t uploaded, so it shows as missing until you add it from the page’s Files tab.',
					'%d files the page uses weren’t uploaded, so they show as missing until you add them from the page’s Files tab.',
					count( $missing ),
					'html-page-publisher'
				),
				count( $missing )
			);
		}

		$type = 'success';
		if ( ! empty( $page['file_errors'] ) ) {
			$type = 'error'; // Skipped ZIP entries are informational; failed uploads are errors.
		} elseif ( ! empty( $missing ) ) {
			$type = 'warning';
		}

		return array(
			'type'     => $type,
			'message'  => $message . ( $problems ? ' ' . esc_html( implode( ' ', $problems ) ) : '' ),
			'raw_html' => true,
			'slug'     => $page['slug'],
			'missing'  => count( $missing ),
			'others'   => $others ? esc_html( implode( ' ', $others ) ) : '',
		);
	}

	/*
	|--------------------------------------------------------------------------
	| File helpers (shared with HTMLPP_Page_Service)
	|--------------------------------------------------------------------------
	*/

	/**
	 * Store the files the New page screen collected for specific references
	 * (htmlpp_ref_files[N] with htmlpp_ref_paths[N]) exactly where the page
	 * looks for them.
	 *
	 * @param string $slug Page slug.
	 * @return string[] Error messages.
	 */
	private static function store_reference_files( $slug ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Callers verify the nonce first; each file is sanitized in normalize_file(), each path below.
		if ( ! isset( $_POST['htmlpp_ref_paths'], $_FILES['htmlpp_ref_files']['name'] ) || ! is_array( $_POST['htmlpp_ref_paths'] ) || ! is_array( $_FILES['htmlpp_ref_files']['name'] ) ) {
			return array();
		}
		$paths  = array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['htmlpp_ref_paths'] ) );
		$files  = $_FILES['htmlpp_ref_files'];
		$errors = array();
		foreach ( $paths as $key => $reference ) {
			if ( empty( $files['name'][ $key ] ) ) {
				continue;
			}
			$single = self::normalize_file(
				array(
					'name'     => $files['name'][ $key ],
					'type'     => isset( $files['type'][ $key ] ) ? $files['type'][ $key ] : '',
					'tmp_name' => isset( $files['tmp_name'][ $key ] ) ? $files['tmp_name'][ $key ] : '',
					'error'    => isset( $files['error'][ $key ] ) ? $files['error'][ $key ] : UPLOAD_ERR_NO_FILE,
					'size'     => isset( $files['size'][ $key ] ) ? $files['size'][ $key ] : 0,
				)
			);
			$error  = self::upload_error_message( $single['error'] );
			if ( '' !== $error ) {
				$errors[] = $single['name'] . ': ' . $error;
				continue;
			}
			$stored = self::service()->store_file_at( $slug, $single, $reference, 'upload' );
			if ( is_wp_error( $stored ) ) {
				$errors[] = $single['name'] . ': ' . $stored->get_error_message();
			}
		}
		// phpcs:enable
		return $errors;
	}

	/**
	 * The image_files[] input as a list of single-file arrays.
	 *
	 * @return array[]
	 */
	private static function posted_files() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Callers verify the nonce first; each entry is sanitized in normalize_file().
		if ( ! isset( $_FILES['image_files']['name'] ) || ! is_array( $_FILES['image_files']['name'] ) ) {
			return array();
		}
		$names = (array) $_FILES['image_files']['name'];
		$types = isset( $_FILES['image_files']['type'] ) ? (array) $_FILES['image_files']['type'] : array();
		$tmps  = isset( $_FILES['image_files']['tmp_name'] ) ? (array) $_FILES['image_files']['tmp_name'] : array();
		$errs  = isset( $_FILES['image_files']['error'] ) ? (array) $_FILES['image_files']['error'] : array();
		$sizes = isset( $_FILES['image_files']['size'] ) ? (array) $_FILES['image_files']['size'] : array();
		// phpcs:enable

		$batch = array();
		foreach ( $names as $i => $name ) {
			if ( '' === (string) $name ) {
				continue;
			}
			$batch[] = array(
				'name'     => $name,
				'type'     => isset( $types[ $i ] ) ? $types[ $i ] : '',
				'tmp_name' => isset( $tmps[ $i ] ) ? $tmps[ $i ] : '',
				'error'    => isset( $errs[ $i ] ) ? $errs[ $i ] : UPLOAD_ERR_NO_FILE,
				'size'     => isset( $sizes[ $i ] ) ? $sizes[ $i ] : 0,
			);
		}
		return $batch;
	}

	/**
	 * Store a batch of uploaded files on a page.
	 *
	 * @param string  $slug  Page slug.
	 * @param array[] $batch Single-file arrays.
	 * @return array{ok:string[],errors:string[]}
	 */
	private static function store_batch( $slug, array $batch ) {
		$result = array(
			'ok'     => array(),
			'errors' => array(),
		);
		foreach ( $batch as $file ) {
			$single = self::normalize_file( $file );
			$error  = self::upload_error_message( $single['error'] );
			if ( '' !== $error ) {
				$result['errors'][] = $single['name'] . ': ' . $error;
				continue;
			}
			$stored = self::service()->store_file( $slug, $single, 'upload' );
			if ( is_wp_error( $stored ) ) {
				$result['errors'][] = $single['name'] . ': ' . $stored->get_error_message();
			} else {
				$result['ok'][] = $stored;
			}
		}
		return $result;
	}

	/**
	 * Build a notice from a store_batch() result.
	 *
	 * @param array  $result  { ok: string[], errors: string[] }.
	 * @param string $success Message when everything succeeded.
	 * @return array
	 */
	private static function files_notice( $result, $success ) {
		if ( empty( $result['errors'] ) ) {
			return array(
				'type'    => 'success',
				'message' => $success,
			);
		}
		$message = empty( $result['ok'] )
			? __( 'No files were uploaded:', 'html-page-publisher' )
			: sprintf(
				/* translators: %d: number of files that uploaded fine */
				_n( '%d file uploaded, but there was a problem:', '%d files uploaded, but there were problems:', count( $result['ok'] ), 'html-page-publisher' ),
				count( $result['ok'] )
			);
		return array(
			'type'    => 'error',
			'message' => $message . ' ' . implode( ' ', $result['errors'] ),
		);
	}

	/**
	 * Lowercase an extension, folding jpeg → jpg.
	 *
	 * @param string $ext Extension.
	 * @return string
	 */
	private static function normalize_ext( $ext ) {
		$ext = strtolower( (string) $ext );
		return 'jpeg' === $ext ? 'jpg' : $ext;
	}

	/**
	 * Normalize one $_FILES entry into a sanitized single-file array.
	 *
	 * The tmp_name is deliberately NOT passed through wp_unslash(): it is a
	 * server-generated path (which contains backslashes on Windows), and it
	 * is validated with is_uploaded_file() (or is_readable() for sideloads)
	 * before use.
	 *
	 * @param array $raw One $_FILES entry (single file).
	 * @return array{name:string,type:string,tmp_name:string,error:int,size:int}
	 */
	public static function normalize_file( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'name'     => isset( $raw['name'] ) ? sanitize_file_name( wp_unslash( (string) $raw['name'] ) ) : '',
			'type'     => isset( $raw['type'] ) ? sanitize_text_field( wp_unslash( (string) $raw['type'] ) ) : '',
			'tmp_name' => isset( $raw['tmp_name'] ) && is_string( $raw['tmp_name'] ) ? $raw['tmp_name'] : '',
			'error'    => isset( $raw['error'] ) ? (int) $raw['error'] : 0,
			'size'     => isset( $raw['size'] ) ? (int) $raw['size'] : 0,
		);
	}

	/**
	 * Move a file into a page directory. Images are validated by WordPress
	 * itself (real MIME sniffing); other whitelisted types are vetted by
	 * extension and scanned for PHP first. Blocked extensions are refused
	 * whatever a filter says.
	 *
	 * @param array  $single Normalized file array.
	 * @param string $dir    Absolute destination directory.
	 * @param string $mode   'upload' (browser upload, is_uploaded_file) or 'sideload' (local file).
	 * @return array wp_handle_upload() style result: 'file' or 'error'.
	 */
	public static function move_asset( $single, $dir, $mode = 'upload' ) {
		$ext = strtolower( pathinfo( $single['name'], PATHINFO_EXTENSION ) );

		if ( '' === $single['name'] || '' === $single['tmp_name'] ) {
			return array( 'error' => __( 'No file was uploaded.', 'html-page-publisher' ) );
		}
		if ( 'upload' === $mode && ! is_uploaded_file( $single['tmp_name'] ) ) {
			return array( 'error' => __( 'Upload failed (no valid temp file).', 'html-page-publisher' ) );
		}
		if ( 'sideload' === $mode && ! is_readable( $single['tmp_name'] ) ) {
			return array( 'error' => __( 'The file could not be read.', 'html-page-publisher' ) );
		}
		if ( HTMLPP_Renderer::is_blocked_extension( $ext ) || HTMLPP_Renderer::has_blocked_extension_part( $single['name'] ) ) {
			return array( 'error' => __( 'Sorry, this file type is not allowed.', 'html-page-publisher' ) );
		}

		// HTML, XML, SVG and JavaScript run in visitors' browsers on the
		// site's own address, so adding them needs the same trust as
		// writing page HTML (on multisite, site admins lack unfiltered_html).
		// REST and abilities check this up front; WP-CLI is trusted.
		if ( in_array( $ext, self::markup_extensions(), true ) && did_action( 'admin_init' ) && ! HTMLPP_Plugin::can_write_markup() ) {
			return array( 'error' => HTMLPP_Plugin::markup_denied_message() );
		}

		// SVG is markup, not a picture: it is sanitized, then stored. Every
		// entry point (admin, REST, WP-CLI, replace-in-place) arrives here.
		if ( 'svg' === $ext ) {
			// The file array already has an 'error' key (PHP's upload error
			// code), so a failure is signalled by a string, not by that key.
			$sanitized = self::sanitize_svg_file( $single );
			if ( is_string( $sanitized ) ) {
				return array( 'error' => $sanitized );
			}
			return self::store_via_core( $sanitized, $dir, $mode, array( 'svg' => 'image/svg+xml' ), 'svg' );
		}

		$image_exts = array();
		foreach ( array_keys( self::allowed_image_mimes() ) as $key ) {
			$image_exts = array_merge( $image_exts, explode( '|', (string) $key ) );
		}
		$is_image = in_array( $ext, $image_exts, true );

		if ( $is_image ) {
			// Images go through core's own validation, which sniffs the real
			// MIME type and re-checks it against the extension.
			$mimes = self::allowed_image_mimes();
		} else {
			$check = self::vet_plain_asset( $single, $ext );
			if ( is_array( $check ) ) {
				return $check;
			}
			$mimes = array( $ext => $check );
		}

		return self::store_via_core( $single, $dir, $mode, $mimes, $is_image ? '' : $ext );
	}

	/**
	 * Replace an uploaded SVG's temporary file with its sanitized version.
	 *
	 * @param array $single Normalized file array.
	 * @return array|string The file array (size updated), or an error message.
	 */
	private static function sanitize_svg_file( array $single ) {
		$raw = HTMLPP_Storage::get_contents( $single['tmp_name'] );
		if ( false === $raw ) {
			return __( 'The file could not be read.', 'html-page-publisher' );
		}

		$clean = HTMLPP_Svg::sanitize( $raw );
		if ( ! $clean['ok'] ) {
			return $clean['error'];
		}

		// Rewriting the temp file keeps it registered as an upload, so
		// core's handler still moves it with its own checks.
		if ( ! HTMLPP_Storage::put_contents( $single['tmp_name'], $clean['svg'] ) ) {
			return __( 'The SVG image could not be processed.', 'html-page-publisher' );
		}
		$single['size'] = strlen( $clean['svg'] );

		return $single;
	}

	/**
	 * Validate a non-image asset before it is stored.
	 *
	 * Core cannot sniff a real MIME type for CSS, JS or fonts (they are all
	 * text/plain or application/octet-stream on disk), so the extension
	 * whitelist plus a scan for PHP open tags is the check that matters.
	 *
	 * @param array  $single Normalized file array.
	 * @param string $ext    Lowercase extension.
	 * @return string|array MIME type to declare, or an error array.
	 */
	private static function vet_plain_asset( $single, $ext ) {
		if ( ! in_array( $ext, HTMLPP_Zip::allowed_extensions(), true ) ) {
			return array( 'error' => __( 'Sorry, this file type is not allowed.', 'html-page-publisher' ) );
		}

		$content = HTMLPP_Storage::get_contents( $single['tmp_name'] );
		if ( false === $content || HTMLPP_Zip::looks_like_php( $content ) ) {
			return array( 'error' => __( 'The file contains PHP code and was refused.', 'html-page-publisher' ) );
		}
		unset( $content );

		$map  = HTMLPP_Renderer::mime_map();
		$mime = isset( $map[ $ext ] ) ? $map[ $ext ] : 'application/octet-stream';

		// The mimes map wants a bare type, not the charset the renderer sends.
		return trim( explode( ';', $mime )[0] );
	}

	/**
	 * Hand the file to WordPress to store, pointed at the page's folder.
	 *
	 * Core performs the move, and assigns the unique filename and
	 * permissions, so the plugin never handles the temporary file itself.
	 *
	 * @param array  $single    Normalized file array.
	 * @param string $dir       Absolute destination directory.
	 * @param string $mode      'upload' or 'sideload'.
	 * @param array  $mimes     Extension => MIME map to accept.
	 * @param string $trust_ext Non-image extension whose type the plugin has
	 *                          already vetted ('' for images).
	 * @return array 'file' or 'error'.
	 */
	private static function store_via_core( $single, $dir, $mode, array $mimes, $trust_ext = '' ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! wp_mkdir_p( $dir ) ) {
			return array( 'error' => __( 'The destination folder could not be created.', 'html-page-publisher' ) );
		}

		$to_dir = static function ( $dirs ) use ( $dir ) {
			$dirs['path']   = $dir;
			$dirs['url']    = '';
			$dirs['subdir'] = '';
			return $dirs;
		};

		// CSS, JS and fonts have no distinguishing bytes, so core's sniffing
		// returns nothing for them. The extension is already whitelisted and
		// the contents already scanned, so supply the type it could not find.
		$trust = static function ( $data, $file, $filename, $file_mimes ) use ( $trust_ext, $mimes ) {
			unset( $file, $file_mimes );
			if ( '' !== $trust_ext && empty( $data['ext'] ) && 0 === substr_compare( strtolower( (string) $filename ), '.' . $trust_ext, -strlen( $trust_ext ) - 1 ) ) {
				$data['ext']  = $trust_ext;
				$data['type'] = isset( $mimes[ $trust_ext ] ) ? $mimes[ $trust_ext ] : 'application/octet-stream';
			}
			return $data;
		};

		// Last, so another plugin's upload_dir filter can't send the file elsewhere.
		add_filter( 'upload_dir', $to_dir, PHP_INT_MAX );
		if ( '' !== $trust_ext ) {
			add_filter( 'wp_check_filetype_and_ext', $trust, 10, 4 );
		}

		$overrides = array(
			'test_form' => false,
			'mimes'     => $mimes,
		);
		$result    = 'sideload' === $mode ? wp_handle_sideload( $single, $overrides ) : wp_handle_upload( $single, $overrides );

		if ( '' !== $trust_ext ) {
			remove_filter( 'wp_check_filetype_and_ext', $trust, 10 );
		}
		remove_filter( 'upload_dir', $to_dir, PHP_INT_MAX );

		return is_array( $result ) ? $result : array( 'error' => __( 'Upload failed.', 'html-page-publisher' ) );
	}
}
