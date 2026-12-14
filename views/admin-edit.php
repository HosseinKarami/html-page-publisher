<?php
/**
 * The page editor: Preview, HTML, Files, Link preview and History tabs,
 * with the page's settings in a sidebar and one Save button.
 *
 * Every field that Save sends lives in its panel but belongs to the empty
 * #hp-save form through form="hp-save", so the Files and History tabs can
 * keep their own forms (upload, replace, restore) without nesting.
 *
 * @package HTMLPP
 *
 * @var array|null $notice           Notice from the last form submission.
 * @var string     $slug             Page slug.
 * @var string     $tab              Tab to open: preview, html, files, link or history.
 * @var string     $content          index.html contents.
 * @var string     $title            The page's <title> ('' for none).
 * @var bool       $editing_disabled DISALLOW_FILE_EDIT/MODS is set.
 * @var array      $assets           HTMLPP_Storage::list_files().
 * @var array      $used             Reference => whether the page uses it.
 * @var string     $page_url         Public URL.
 * @var array      $meta             HTMLPP_Meta::get().
 * @var bool       $public           Whether the page is live.
 * @var string     $preview_url      Shareable preview URL.
 * @var string     $accept           accept="" list for file inputs.
 * @var array      $missing          Files the page uses that are missing.
 * @var array      $seo_own          The page's own title, description and image.
 * @var string     $seo_image_url    URL of the chosen link preview image.
 * @var array      $versions         HTMLPP_History::versions().
 * @var string     $compare          Snapshot being compared ('' for none).
 * @var string     $compare_html     The comparison table.
 * @var string     $compare_label    When the compared snapshot was made.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htmlpp_title    = '' !== $title ? $title : $slug;
$htmlpp_view     = $public ? $page_url : $preview_url;
$htmlpp_settings = HTMLPP_Settings::get_settings();
$htmlpp_prefix   = trailingslashit( home_url( trim( (string) $htmlpp_settings['url_prefix'], '/' ) ) ) . $slug;
$htmlpp_address  = '' === $meta['path'] ? 'prefix' : ( HTMLPP_Meta::HOME === $meta['path'] ? 'home' : 'path' );
$htmlpp_images   = array_values( wp_list_filter( $assets, array( 'is_image' => true ) ) );
$htmlpp_size     = array_sum( wp_list_pluck( $assets, 'size' ) );
$htmlpp_tabs     = HTMLPP_Admin::editor_tab_labels( $slug );
// The saved status, for the Live/Draft switch. $public can differ when an
// add-on hides a live page for now (a schedule, for example).
$htmlpp_live    = 'draft' !== $meta['status'];
$htmlpp_counts  = array(
	'files'   => count( $assets ),
	'history' => count( $versions ),
);
$htmlpp_folders = array();
foreach ( $assets as $htmlpp_asset ) {
	$htmlpp_dir                      = dirname( $htmlpp_asset['reference'] );
	$htmlpp_folders[ $htmlpp_dir ][] = $htmlpp_asset;
}
ksort( $htmlpp_folders );
?>
<form id="hp-save" method="post" data-hp-saveform>
	<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
	<input type="hidden" name="htmlpp_save" value="<?php echo esc_attr( $slug ); ?>" />
	<input type="hidden" name="htmlpp_flags" value="1" />
	<input type="hidden" name="htmlpp_tab" value="<?php echo esc_attr( $tab ); ?>" data-hp-tabfield />
</form>

<div class="wrap hp hp--edit" data-hp-editor data-tab="<?php echo esc_attr( $tab ); ?>">
	<?php HTMLPP_Admin_UI::header( 'pages' ); ?>

	<div class="hp-content">
		<?php HTMLPP_Admin::print_notices(); ?>
		<div class="wp-header-end"></div>
		<?php HTMLPP_Admin_UI::print_flash( $notice ); ?>

		<nav class="hp-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'html-page-publisher' ); ?>">
			<a href="<?php echo esc_url( HTMLPP_Admin::list_url() ); ?>"><?php esc_html_e( 'Pages', 'html-page-publisher' ); ?></a>
			<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 14, 2 ); ?>
			<span aria-current="page"><?php echo esc_html( $htmlpp_title ); ?></span>
		</nav>

		<div class="hp-titlebar hp-titlebar--edit">
			<div class="hp-titlebar__main">
				<div class="hp-titlebar__name">
					<h1 class="hp-h1"><?php echo esc_html( $htmlpp_title ); ?></h1>
					<?php echo HTMLPP_Admin_UI::status_badge( $slug, $meta, $public ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Badge markup; add-ons escape their own. ?>
				</div>
				<div class="hp-titlebar__url">
					<?php echo HTMLPP_Admin_UI::address( $page_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					<button type="button" class="hp-iconbtn hp-iconbtn--sm" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_view ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'html-page-publisher' ); ?>" title="<?php esc_attr_e( 'Copy link', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'copy', 16, 1.9 ); ?></button>
					<a class="hp-iconbtn hp-iconbtn--sm" href="<?php echo esc_url( $htmlpp_view ); ?>" target="_blank" rel="noopener" title="<?php echo $public ? esc_attr__( 'View page', 'html-page-publisher' ) : esc_attr__( 'Open preview', 'html-page-publisher' ); ?>">
						<?php HTMLPP_Admin_UI::e_icon( 'external', 16, 1.9 ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span>
					</a>
				</div>
			</div>
			<div class="hp-titlebar__actions">
				<?php if ( ! $editing_disabled ) : ?>
					<button type="button" class="hp-btn hp-btn--secondary" data-hp-open="hp-upload-dialog">
						<?php HTMLPP_Admin_UI::e_icon( 'upload', 16, 2 ); ?>
						<?php esc_html_e( 'Upload new version', 'html-page-publisher' ); ?>
					</button>
					<span class="hp-vsep" aria-hidden="true"></span>
				<?php endif; ?>
				<span class="hp-savestate" data-hp-savestate role="status" aria-live="polite">
					<span class="hp-savestate__clean"><?php HTMLPP_Admin_UI::e_icon( 'check', 15, 2.2 ); ?><?php esc_html_e( 'Saved', 'html-page-publisher' ); ?></span>
					<span class="hp-savestate__dirty"><i aria-hidden="true"></i><?php esc_html_e( 'Unsaved changes', 'html-page-publisher' ); ?></span>
				</span>
				<a class="hp-btn hp-btn--ghost hp-discard" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $slug, $tab ) ); ?>" data-hp-discard><?php esc_html_e( 'Discard', 'html-page-publisher' ); ?></a>
				<button type="submit" form="hp-save" class="hp-btn hp-btn--primary" data-hp-savebutton><?php esc_html_e( 'Save changes', 'html-page-publisher' ); ?></button>
			</div>
		</div>

		<nav class="hp-tabs hp-tabs--edit" aria-label="<?php esc_attr_e( 'Page sections', 'html-page-publisher' ); ?>">
			<?php foreach ( $htmlpp_tabs as $htmlpp_key => $htmlpp_label ) : ?>
				<a class="hp-tab<?php echo $htmlpp_key === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $slug, $htmlpp_key ) ); ?>" data-hp-tab="<?php echo esc_attr( $htmlpp_key ); ?>"<?php echo $htmlpp_key === $tab ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $htmlpp_label ); ?>
					<?php if ( isset( $htmlpp_counts[ $htmlpp_key ] ) ) : ?>
						<i><?php echo (int) $htmlpp_counts[ $htmlpp_key ]; ?></i>
					<?php endif; ?>
					<?php if ( 'files' === $htmlpp_key && ! empty( $missing ) ) : ?>
						<span class="hp-tabdot" title="<?php esc_attr_e( 'Missing files', 'html-page-publisher' ); ?>"></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php
		if ( $editing_disabled ) {
			echo HTMLPP_Admin_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
				'info',
				'<p>' . esc_html__( 'Editing is turned off on this site (DISALLOW_FILE_EDIT or DISALLOW_FILE_MODS), so the HTML and files are read-only. You can still change the status, address and link preview.', 'html-page-publisher' ) . '</p>',
				'',
				array(
					'icon'  => 'lock',
					'class' => 'hp-gap',
				)
			);
		}
		?>

		<div class="hp-editor">
			<div class="hp-editor__main">

				<?php /* ------------------------------------------------ Preview */ ?>
				<section class="hp-panel" data-hp-panel="preview" aria-label="<?php esc_attr_e( 'Preview', 'html-page-publisher' ); ?>"<?php echo 'preview' === $tab ? '' : ' hidden'; ?>>
					<div class="hp-previewbar">
						<?php HTMLPP_Admin_UI::device_switch( true ); ?>
						<span class="hp-previewbar__note"><?php $public ? esc_html_e( 'Showing the live page', 'html-page-publisher' ) : esc_html_e( 'Showing the draft', 'html-page-publisher' ); ?></span>
					</div>
					<div class="hp-browser hp-browser--tall" data-hp-device-frame>
						<div class="hp-browser__bar">
							<span class="hp-browser__dots" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="hp-browser__url"><?php HTMLPP_Admin_UI::e_icon( 'lock', 12, 2.2 ); ?><?php echo HTMLPP_Admin_UI::address( $page_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></span>
							<?php echo HTMLPP_Admin_UI::status_badge( $slug, $meta, $public ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Badge markup; add-ons escape their own. ?>
						</div>
						<div class="hp-browser__view">
							<iframe data-src="<?php echo esc_url( add_query_arg( 'htmlpp_frame', '1', $htmlpp_view ) ); ?>"<?php echo 'preview' === $tab ? ' src="' . esc_url( add_query_arg( 'htmlpp_frame', '1', $htmlpp_view ) ) . '"' : ''; ?> title="<?php esc_attr_e( 'Page preview', 'html-page-publisher' ); ?>" data-hp-livepreview></iframe>
						</div>
					</div>
				</section>

				<?php /* --------------------------------------------------- HTML */ ?>
				<section class="hp-panel" data-hp-panel="html" aria-label="<?php esc_attr_e( 'HTML', 'html-page-publisher' ); ?>"<?php echo 'html' === $tab ? '' : ' hidden'; ?>>
					<div class="hp-card hp-codecard">
						<div class="hp-codecard__bar">
							<span class="hp-chip hp-chip--html">HTML</span>
							<span class="hp-mono">index.html</span>
							<span class="hp-muted"><?php echo esc_html( size_format( strlen( $content ) ) ); ?></span>
							<?php if ( $editing_disabled ) : ?>
								<span class="hp-codecard__end hp-muted"><?php HTMLPP_Admin_UI::e_icon( 'lock', 14, 2 ); ?><?php esc_html_e( 'Read-only', 'html-page-publisher' ); ?></span>
							<?php endif; ?>
						</div>
						<p class="hp-codecard__note" id="htmlpp-bigfile-note" hidden><?php esc_html_e( 'This file is large or minified, so it opens in the plain editor to keep your browser responsive. Saving works the same.', 'html-page-publisher' ); ?></p>
						<textarea id="htmlpp-code" form="hp-save" name="htmlpp_content" class="hp-code" spellcheck="false" autocomplete="off" autocapitalize="off" aria-label="<?php esc_attr_e( 'Page HTML', 'html-page-publisher' ); ?>" data-hp-track <?php echo $editing_disabled ? 'readonly' : ''; ?>><?php echo esc_textarea( $content ); ?></textarea>
						<p class="hp-codecard__foot"><?php esc_html_e( 'Saving keeps the current version in History. Markup that Claude adds to its exports is cleaned up on save.', 'html-page-publisher' ); ?></p>
					</div>
				</section>

				<?php /* -------------------------------------------------- Files */ ?>
				<section class="hp-panel" data-hp-panel="files" aria-label="<?php esc_attr_e( 'Files', 'html-page-publisher' ); ?>"<?php echo 'files' === $tab ? '' : ' hidden'; ?>>
					<?php foreach ( $missing as $htmlpp_file ) : ?>
						<?php
						$htmlpp_ext     = strtolower( (string) pathinfo( $htmlpp_file['reference'], PATHINFO_EXTENSION ) );
						$htmlpp_actions = '';
						if ( ! $editing_disabled ) {
							ob_start();
							?>
							<?php if ( '' !== $htmlpp_file['suggestion'] && 'index.html' === $htmlpp_file['found_in'] ) : ?>
								<form method="post">
									<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
									<input type="hidden" name="htmlpp_fix_ref" value="<?php echo esc_attr( $slug ); ?>" />
									<input type="hidden" name="htmlpp_ref" value="<?php echo esc_attr( $htmlpp_file['reference'] ); ?>" />
									<input type="hidden" name="htmlpp_ref_to" value="<?php echo esc_attr( $htmlpp_file['suggestion'] ); ?>" />
									<input type="hidden" name="htmlpp_tab" value="files" />
									<button type="submit" class="hp-btn hp-btn--ghost hp-btn--sm">
										<?php
										/* translators: %s: name of a file in the page's folder */
										echo esc_html( sprintf( __( 'Use %s', 'html-page-publisher' ), basename( $htmlpp_file['suggestion'] ) ) );
										?>
									</button>
								</form>
							<?php endif; ?>
							<form method="post" enctype="multipart/form-data" data-hp-autosubmit>
								<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
								<input type="hidden" name="htmlpp_missing_upload" value="<?php echo esc_attr( $slug ); ?>" />
								<input type="hidden" name="htmlpp_missing_ref" value="<?php echo esc_attr( $htmlpp_file['reference'] ); ?>" />
								<input type="hidden" name="htmlpp_tab" value="files" />
								<label class="hp-btn hp-btn--secondary hp-btn--sm">
									<input type="file" name="htmlpp_missing_file" class="screen-reader-text" accept="<?php echo esc_attr( in_array( $htmlpp_ext, array( 'jpg', 'jpeg' ), true ) ? '.jpg,.jpeg' : '.' . $htmlpp_ext ); ?>" />
									<?php HTMLPP_Admin_UI::e_icon( 'upload', 14, 2 ); ?>
									<?php
									/* translators: %s: file name */
									echo esc_html( sprintf( __( 'Add %s', 'html-page-publisher' ), basename( $htmlpp_file['reference'] ) ) );
									?>
								</label>
								<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Upload file', 'html-page-publisher' ); ?></button>
							</form>
							<?php
							$htmlpp_actions = (string) ob_get_clean();
						}
						$htmlpp_body = '<p><strong>' . esc_html__( 'The page uses a file that isn’t here.', 'html-page-publisher' ) . '</strong> <span class="hp-mono">' . esc_html( $htmlpp_file['reference'] ) . '</span> ' .
							esc_html(
								sprintf(
									/* translators: %s: file the reference is in, e.g. index.html */
									__( 'is used in %s and shows as broken until you add it.', 'html-page-publisher' ),
									$htmlpp_file['found_in']
								)
							) . '</p>';
						echo HTMLPP_Admin_UI::notice( 'warn', $htmlpp_body, $htmlpp_actions, array( 'class' => 'hp-gap-sm' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
						?>
					<?php endforeach; ?>

					<div class="hp-filesbar">
						<span class="hp-muted">
							<?php
							printf(
								/* translators: 1: number of files (e.g. "10 files"), 2: total size */
								esc_html__( '%1$s, %2$s', 'html-page-publisher' ),
								esc_html( sprintf( /* translators: %d: number of files */ _n( '%d file', '%d files', count( $assets ), 'html-page-publisher' ), count( $assets ) ) ),
								esc_html( size_format( $htmlpp_size ) )
							);
							?>
						</span>
						<?php if ( count( $assets ) > 6 ) : ?>
							<label class="hp-search hp-search--sm">
								<?php HTMLPP_Admin_UI::e_icon( 'search', 15, 2 ); ?>
								<span class="screen-reader-text"><?php esc_html_e( 'Find a file', 'html-page-publisher' ); ?></span>
								<input type="search" placeholder="<?php esc_attr_e( 'Find a file', 'html-page-publisher' ); ?>" data-hp-filesearch autocomplete="off" />
							</label>
						<?php endif; ?>
						<?php if ( ! $editing_disabled ) : ?>
							<form method="post" enctype="multipart/form-data" data-hp-autosubmit data-hp-addfiles>
								<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
								<input type="hidden" name="htmlpp_asset_upload" value="<?php echo esc_attr( $slug ); ?>" />
								<input type="hidden" name="htmlpp_tab" value="files" />
								<label class="hp-btn hp-btn--secondary hp-btn--sm">
									<input type="file" name="image_files[]" class="screen-reader-text" accept="<?php echo esc_attr( $accept ); ?>" multiple />
									<?php HTMLPP_Admin_UI::e_icon( 'plus', 14, 2 ); ?>
									<?php esc_html_e( 'Add files', 'html-page-publisher' ); ?>
								</label>
								<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Upload files', 'html-page-publisher' ); ?></button>
							</form>
						<?php endif; ?>
					</div>

					<?php if ( empty( $assets ) ) : ?>
						<div class="hp-card hp-empty">
							<?php HTMLPP_Admin_UI::e_icon( 'folder', 28, 1.6 ); ?>
							<p class="hp-empty__title"><?php esc_html_e( 'No files yet', 'html-page-publisher' ); ?></p>
							<p class="hp-empty__text"><?php esc_html_e( 'Add images, CSS, scripts or fonts, then use them in the HTML by their path, like assets/hero.jpg.', 'html-page-publisher' ); ?></p>
						</div>
					<?php else : ?>
						<div class="hp-card hp-files" data-hp-filelist>
							<?php foreach ( $htmlpp_folders as $htmlpp_dir => $htmlpp_files ) : ?>
								<div class="hp-files__folder"><?php HTMLPP_Admin_UI::e_icon( 'folder', 16, 1.8 ); ?><span class="hp-mono"><?php echo esc_html( '.' === $htmlpp_dir ? '/' : $htmlpp_dir . '/' ); ?></span><span class="hp-muted"><?php echo (int) count( $htmlpp_files ); ?></span></div>
								<?php foreach ( $htmlpp_files as $htmlpp_asset ) : ?>
									<?php $htmlpp_is_used = ! empty( $used[ $htmlpp_asset['reference'] ] ); ?>
									<div class="hp-files__row" data-hp-file="<?php echo esc_attr( strtolower( $htmlpp_asset['reference'] ) ); ?>">
										<?php if ( ! empty( $htmlpp_asset['is_image'] ) ) : ?>
											<span class="hp-chip hp-chip--img"><img src="<?php echo esc_url( $htmlpp_asset['url'] ); ?>" alt="" loading="lazy" decoding="async" /></span>
										<?php else : ?>
											<span class="hp-chip hp-chip--<?php echo esc_attr( $htmlpp_asset['ext'] ); ?>"><?php echo esc_html( strtoupper( in_array( $htmlpp_asset['ext'], array( 'woff', 'woff2', 'ttf', 'otf', 'eot' ), true ) ? 'font' : $htmlpp_asset['ext'] ) ); ?></span>
										<?php endif; ?>
										<span class="hp-files__name hp-mono" title="<?php echo esc_attr( $htmlpp_asset['reference'] ); ?>"><?php echo esc_html( $htmlpp_asset['name'] ); ?></span>
										<span class="hp-files__use<?php echo $htmlpp_is_used ? ' is-used' : ''; ?>">
											<?php if ( $htmlpp_is_used ) : ?>
												<?php HTMLPP_Admin_UI::e_icon( 'check', 14, 2.4 ); ?><?php esc_html_e( 'Used', 'html-page-publisher' ); ?>
											<?php else : ?>
												<?php esc_html_e( 'Not used in the HTML', 'html-page-publisher' ); ?>
											<?php endif; ?>
										</span>
										<span class="hp-files__size"><?php echo esc_html( size_format( $htmlpp_asset['size'] ) ); ?></span>
										<span class="hp-files__actions">
											<button type="button" class="hp-iconbtn hp-iconbtn--sm" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_asset['reference'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: file path */ __( 'Copy the path %s', 'html-page-publisher' ), $htmlpp_asset['reference'] ) ); ?>" title="<?php esc_attr_e( 'Copy path', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'copy', 16, 1.9 ); ?></button>
											<?php if ( ! $editing_disabled ) : ?>
												<form method="post" enctype="multipart/form-data" data-hp-autosubmit>
													<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
													<input type="hidden" name="htmlpp_asset_replace" value="<?php echo esc_attr( $slug ); ?>" />
													<input type="hidden" name="htmlpp_asset_ref" value="<?php echo esc_attr( $htmlpp_asset['reference'] ); ?>" />
													<input type="hidden" name="htmlpp_tab" value="files" />
													<label class="hp-iconbtn hp-iconbtn--sm" title="<?php esc_attr_e( 'Replace', 'html-page-publisher' ); ?>">
														<input type="file" name="htmlpp_asset_file" class="screen-reader-text" accept=".<?php echo esc_attr( $htmlpp_asset['ext'] ); ?>" />
														<?php HTMLPP_Admin_UI::e_icon( 'upload', 16, 1.9 ); ?>
														<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: file path */ __( 'Replace %s', 'html-page-publisher' ), $htmlpp_asset['reference'] ) ); ?></span>
													</label>
													<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Upload replacement', 'html-page-publisher' ); ?></button>
												</form>
												<form method="post" data-hp-confirm="<?php echo esc_attr( sprintf( /* translators: %s: file name */ __( 'Delete %s?', 'html-page-publisher' ), $htmlpp_asset['name'] ) ); ?>" data-hp-confirm-body="<?php echo $htmlpp_is_used ? esc_attr__( 'The page uses this file, so it will show as broken until you add it again or change the HTML. This can’t be undone.', 'html-page-publisher' ) : esc_attr__( 'This can’t be undone.', 'html-page-publisher' ); ?>" data-hp-confirm-ok="<?php esc_attr_e( 'Delete file', 'html-page-publisher' ); ?>" data-hp-confirm-danger>
													<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
													<input type="hidden" name="htmlpp_asset_delete" value="<?php echo esc_attr( $slug ); ?>" />
													<input type="hidden" name="htmlpp_asset_ref" value="<?php echo esc_attr( $htmlpp_asset['reference'] ); ?>" />
													<input type="hidden" name="htmlpp_tab" value="files" />
													<button type="submit" class="hp-iconbtn hp-iconbtn--sm hp-iconbtn--danger" title="<?php esc_attr_e( 'Delete', 'html-page-publisher' ); ?>">
														<?php HTMLPP_Admin_UI::e_icon( 'trash', 16, 1.9 ); ?>
														<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: file path */ __( 'Delete %s', 'html-page-publisher' ), $htmlpp_asset['reference'] ) ); ?></span>
													</button>
												</form>
											<?php endif; ?>
										</span>
									</div>
								<?php endforeach; ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( ! $editing_disabled ) : ?>
						<p class="hp-foothint"><?php HTMLPP_Admin_UI::e_icon( 'upload', 15, 1.9 ); ?><?php esc_html_e( 'Drop files here to add them to assets/. To overwrite a file and keep its references working, use its replace button.', 'html-page-publisher' ); ?></p>
					<?php endif; ?>
				</section>

				<?php /* ------------------------------------------- Link preview */ ?>
				<?php
				$htmlpp_shown_title = '' !== $meta['seo_title'] ? $meta['seo_title'] : $seo_own['title'];
				$htmlpp_shown_desc  = '' !== $meta['seo_description'] ? $meta['seo_description'] : $seo_own['description'];
				$htmlpp_shown_image = '' !== $seo_image_url ? $seo_image_url : $seo_own['image'];
				$htmlpp_is_link     = '' !== $meta['seo_image'] && preg_match( '#^https?://#i', $meta['seo_image'] );
				$htmlpp_host        = (string) wp_parse_url( $page_url, PHP_URL_HOST );
				$htmlpp_crumb       = implode( ' › ', array_filter( explode( '/', trim( (string) wp_parse_url( $page_url, PHP_URL_PATH ), '/' ) ) ) );
				?>
				<section class="hp-panel" data-hp-panel="link" aria-label="<?php esc_attr_e( 'Link preview', 'html-page-publisher' ); ?>"<?php echo 'link' === $tab ? '' : ' hidden'; ?>>
					<div class="hp-linkgrid" data-hp-seo>
						<div class="hp-card hp-pad">
							<div class="hp-field">
								<div class="hp-label-row"><label class="hp-label" for="htmlpp_seo_title"><?php esc_html_e( 'Title', 'html-page-publisher' ); ?></label><span class="hp-count" data-hp-count="htmlpp_seo_title" data-max="60"></span></div>
								<input type="text" class="hp-input" id="htmlpp_seo_title" form="hp-save" name="htmlpp_seo_title" value="<?php echo esc_attr( $meta['seo_title'] ); ?>" maxlength="<?php echo (int) HTMLPP_Seo::TITLE_MAX; ?>" placeholder="<?php echo esc_attr( '' !== $seo_own['title'] ? $seo_own['title'] : __( 'The page has no title', 'html-page-publisher' ) ); ?>" data-htmlpp-seo-field="title" data-htmlpp-fallback="<?php echo esc_attr( $seo_own['title'] ); ?>" data-hp-track />
								<p class="hp-help"><?php esc_html_e( 'Leave it empty to use the page’s own title. Search results show about 60 characters.', 'html-page-publisher' ); ?></p>
							</div>
							<div class="hp-field">
								<div class="hp-label-row"><label class="hp-label" for="htmlpp_seo_description"><?php esc_html_e( 'Description', 'html-page-publisher' ); ?></label><span class="hp-count" data-hp-count="htmlpp_seo_description" data-max="155"></span></div>
								<textarea class="hp-input" id="htmlpp_seo_description" form="hp-save" name="htmlpp_seo_description" rows="3" maxlength="<?php echo (int) HTMLPP_Seo::DESCRIPTION_MAX; ?>" placeholder="<?php echo esc_attr( '' !== $seo_own['description'] ? $seo_own['description'] : __( 'The page has no description', 'html-page-publisher' ) ); ?>" data-htmlpp-seo-field="description" data-htmlpp-fallback="<?php echo esc_attr( $seo_own['description'] ); ?>" data-hp-track><?php echo esc_textarea( $meta['seo_description'] ); ?></textarea>
								<p class="hp-help"><?php esc_html_e( 'One or two sentences about the page. Search results show about 155 characters.', 'html-page-publisher' ); ?></p>
							</div>
							<fieldset class="hp-field">
								<legend class="hp-label"><?php esc_html_e( 'Image', 'html-page-publisher' ); ?></legend>
								<div class="hp-picks" data-htmlpp-seo-field="image" data-htmlpp-fallback="<?php echo esc_attr( $seo_own['image'] ); ?>">
									<label class="hp-pick hp-pick--none" title="<?php echo '' !== $seo_own['image'] ? esc_attr__( 'The page’s own image', 'html-page-publisher' ) : esc_attr__( 'None', 'html-page-publisher' ); ?>">
										<input type="radio" form="hp-save" name="htmlpp_seo_image" value="" data-url="" <?php checked( '' === $meta['seo_image'] ); ?> data-hp-track />
										<span><?php echo '' !== $seo_own['image'] ? esc_html__( 'Page’s own', 'html-page-publisher' ) : esc_html__( 'None', 'html-page-publisher' ); ?></span>
									</label>
									<?php if ( $htmlpp_is_link ) : ?>
										<label class="hp-pick" title="<?php echo esc_attr( $meta['seo_image'] ); ?>">
											<input type="radio" form="hp-save" name="htmlpp_seo_image" value="<?php echo esc_attr( $meta['seo_image'] ); ?>" data-url="<?php echo esc_url( $meta['seo_image'] ); ?>" checked data-hp-track />
											<img src="<?php echo esc_url( $meta['seo_image'] ); ?>" alt="" loading="lazy" />
										</label>
									<?php endif; ?>
									<?php foreach ( $htmlpp_images as $htmlpp_img ) : ?>
										<label class="hp-pick" title="<?php echo esc_attr( $htmlpp_img['reference'] ); ?>">
											<input type="radio" form="hp-save" name="htmlpp_seo_image" value="<?php echo esc_attr( $htmlpp_img['reference'] ); ?>" data-url="<?php echo esc_url( $htmlpp_img['url'] ); ?>" <?php checked( $meta['seo_image'], $htmlpp_img['reference'] ); ?> data-hp-track />
											<img src="<?php echo esc_url( $htmlpp_img['url'] ); ?>" alt="<?php echo esc_attr( $htmlpp_img['name'] ); ?>" loading="lazy" />
										</label>
									<?php endforeach; ?>
								</div>
								<p class="hp-help">
									<?php
									if ( empty( $htmlpp_images ) ) {
										esc_html_e( 'To use a picture, add it in the Files tab first. 1200 × 630 pixels works best.', 'html-page-publisher' );
									} else {
										esc_html_e( 'Images from this page. 1200 × 630 pixels works best.', 'html-page-publisher' );
									}
									?>
								</p>
							</fieldset>
							<p class="hp-help hp-help--rule"><?php esc_html_e( 'Your HTML file isn’t changed. These replace what the page says only where it’s shared or searched.', 'html-page-publisher' ); ?></p>
						</div>

						<div class="hp-linkgrid__previews" aria-hidden="true">
							<div class="hp-card hp-pad">
								<p class="hp-label"><?php esc_html_e( 'Search result', 'html-page-publisher' ); ?></p>
								<div class="hp-serp">
									<div class="hp-serp__site">
										<span class="hp-serp__fav"><?php echo esc_html( strtoupper( substr( get_bloginfo( 'name' ), 0, 1 ) ) ); ?></span>
										<span><span class="hp-serp__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span><span class="hp-serp__crumb"><?php echo esc_html( 'https://' . $htmlpp_host . ( '' !== $htmlpp_crumb ? ' › ' . $htmlpp_crumb : '' ) ); ?></span></span>
									</div>
									<p class="hp-serp__title" data-htmlpp-preview="title" data-htmlpp-empty="<?php esc_attr_e( 'No title', 'html-page-publisher' ); ?>"><?php echo esc_html( '' !== $htmlpp_shown_title ? $htmlpp_shown_title : __( 'No title', 'html-page-publisher' ) ); ?></p>
									<p class="hp-serp__desc" data-htmlpp-preview="description"><?php echo esc_html( $htmlpp_shown_desc ); ?></p>
								</div>
							</div>
							<div class="hp-card hp-pad">
								<p class="hp-label"><?php esc_html_e( 'Shared link', 'html-page-publisher' ); ?></p>
								<div class="hp-share">
									<div class="hp-share__image<?php echo '' === $htmlpp_shown_image ? ' is-empty' : ''; ?>" data-htmlpp-preview="image">
										<?php if ( '' !== $htmlpp_shown_image ) : ?>
											<img src="<?php echo esc_url( $htmlpp_shown_image ); ?>" alt="" />
										<?php endif; ?>
										<span class="hp-share__noimage"><?php HTMLPP_Admin_UI::e_icon( 'image', 22, 1.6 ); ?><?php esc_html_e( 'No image', 'html-page-publisher' ); ?></span>
									</div>
									<div class="hp-share__body">
										<span class="hp-share__host"><?php echo esc_html( $htmlpp_host ); ?></span>
										<span class="hp-share__title" data-htmlpp-preview="title" data-htmlpp-empty="<?php esc_attr_e( 'No title', 'html-page-publisher' ); ?>"><?php echo esc_html( '' !== $htmlpp_shown_title ? $htmlpp_shown_title : __( 'No title', 'html-page-publisher' ) ); ?></span>
									</div>
								</div>
								<p class="hp-help"><?php esc_html_e( 'Each app draws its own card, so the real one may differ a little.', 'html-page-publisher' ); ?></p>
							</div>
						</div>
					</div>
				</section>

				<?php /* ------------------------------------------------ History */ ?>
				<section class="hp-panel" data-hp-panel="history" aria-label="<?php esc_attr_e( 'History', 'html-page-publisher' ); ?>"<?php echo 'history' === $tab ? '' : ' hidden'; ?>>
					<p class="hp-intro">
						<?php
						printf(
							/* translators: %d: how many versions are kept */
							esc_html__( 'A version is kept every time the page changes, whoever changes it (the last %d are kept). Restoring keeps the current version too, so nothing is lost.', 'html-page-publisher' ),
							(int) HTMLPP_Storage::max_backups()
						);
						?>
					</p>
					<div class="hp-card hp-history">
						<?php foreach ( $versions as $htmlpp_v ) : ?>
							<?php $htmlpp_selected = '' !== $compare && $htmlpp_v['name'] === $compare; ?>
							<div class="hp-history__row<?php echo $htmlpp_selected ? ' is-selected' : ''; ?>">
								<span class="hp-history__dot<?php echo $htmlpp_v['current'] ? ' is-current' : ''; ?>" aria-hidden="true"></span>
								<div class="hp-history__text">
									<p class="hp-history__label"><?php echo esc_html( $htmlpp_v['label'] ); ?></p>
									<p class="hp-history__meta">
										<span><?php echo esc_html( HTMLPP_History::format_time( $htmlpp_v['time'] ) ); ?></span>
										<?php if ( '' !== $htmlpp_v['who'] ) : ?>
											<span class="hp-sep" aria-hidden="true"></span>
											<span class="hp-by<?php echo $htmlpp_v['ai'] ? ' hp-by--ai' : ''; ?>"><?php $htmlpp_v['ai'] && HTMLPP_Admin_UI::e_icon( 'spark', 13, 2 ); ?><?php echo esc_html( $htmlpp_v['who'] ); ?></span>
										<?php endif; ?>
										<span class="hp-sep" aria-hidden="true"></span>
										<span><?php echo esc_html( size_format( $htmlpp_v['size'] ) ); ?></span>
									</p>
								</div>
								<?php if ( null !== $htmlpp_v['added'] && ( $htmlpp_v['added'] || $htmlpp_v['removed'] ) ) : ?>
									<span class="hp-history__diff" title="<?php esc_attr_e( 'Lines added and removed', 'html-page-publisher' ); ?>"><span class="is-add">+<?php echo (int) $htmlpp_v['added']; ?></span> <span class="is-del">−<?php echo (int) $htmlpp_v['removed']; ?></span></span>
								<?php endif; ?>
								<div class="hp-history__actions">
									<?php if ( $htmlpp_v['current'] ) : ?>
										<span class="hp-badge hp-badge--draft"><?php esc_html_e( 'Current', 'html-page-publisher' ); ?></span>
									<?php else : ?>
										<?php if ( $htmlpp_selected ) : ?>
											<a class="hp-btn hp-btn--ghost hp-btn--sm" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $slug, 'history' ) ); ?>"><?php esc_html_e( 'Close', 'html-page-publisher' ); ?></a>
										<?php else : ?>
											<a class="hp-btn hp-btn--ghost hp-btn--sm" href="<?php echo esc_url( add_query_arg( 'compare', $htmlpp_v['name'], HTMLPP_Admin::edit_url( $slug, 'history' ) ) . '#hp-compare' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'diff', 14, 2 ); ?><?php esc_html_e( 'Compare', 'html-page-publisher' ); ?></a>
										<?php endif; ?>
										<?php if ( ! $editing_disabled ) : ?>
											<form method="post" data-hp-confirm="<?php esc_attr_e( 'Restore this version?', 'html-page-publisher' ); ?>" data-hp-confirm-body="<?php esc_attr_e( 'It becomes the live page. The current version is kept in History, so you can switch back.', 'html-page-publisher' ); ?>" data-hp-confirm-ok="<?php esc_attr_e( 'Restore', 'html-page-publisher' ); ?>">
												<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
												<input type="hidden" name="htmlpp_restore" value="<?php echo esc_attr( $slug ); ?>" />
												<input type="hidden" name="htmlpp_backup" value="<?php echo esc_attr( $htmlpp_v['name'] ); ?>" />
												<input type="hidden" name="htmlpp_tab" value="history" />
												<button type="submit" class="hp-btn hp-btn--secondary hp-btn--sm"><?php HTMLPP_Admin_UI::e_icon( 'history', 14, 2 ); ?><?php esc_html_e( 'Restore', 'html-page-publisher' ); ?></button>
											</form>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</div>
							<?php if ( $htmlpp_selected ) : ?>
								<div class="hp-compare" id="hp-compare">
									<?php if ( '' !== $compare_html ) : ?>
										<?php echo wp_kses_post( $compare_html ); ?>
									<?php else : ?>
										<p class="hp-compare__empty"><?php esc_html_e( 'These two versions are the same, or too large to compare here.', 'html-page-publisher' ); ?></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</section>

				<?php
				/**
				 * Draw the panels of tabs added with htmlpp_editor_tabs, each as
				 * <section class="hp-panel" data-hp-panel="key">, hidden unless
				 * $tab is its key.
				 *
				 * @since 1.8.0
				 *
				 * @param string $slug Page slug.
				 * @param array  $meta Page metadata.
				 * @param string $tab  The open tab.
				 */
				do_action( 'htmlpp_editor_panels', $slug, $meta, $tab );
				?>
			</div>

			<?php /* ---------------------------------------------------- Sidebar */ ?>
			<aside class="hp-editor__side" aria-label="<?php esc_attr_e( 'Page settings', 'html-page-publisher' ); ?>">
				<div class="hp-card hp-sidecard">
					<fieldset class="hp-sidesec">
						<legend class="hp-sidesec__title"><?php esc_html_e( 'Status', 'html-page-publisher' ); ?></legend>
						<div class="hp-seg hp-seg--full">
							<label><input type="radio" form="hp-save" name="htmlpp_status" value="published" <?php checked( $htmlpp_live ); ?> data-hp-track /><span><?php esc_html_e( 'Live', 'html-page-publisher' ); ?></span></label>
							<label><input type="radio" form="hp-save" name="htmlpp_status" value="draft" <?php checked( ! $htmlpp_live ); ?> data-hp-track /><span><?php esc_html_e( 'Draft', 'html-page-publisher' ); ?></span></label>
						</div>
						<?php if ( $htmlpp_live && ! $public ) : ?>
							<p class="hp-help"><?php esc_html_e( 'Set to Live, but visitors can’t see it right now.', 'html-page-publisher' ); ?></p>
						<?php elseif ( $public ) : ?>
							<p class="hp-help">
								<?php
								$htmlpp_since = ! empty( $meta['created'] ) ? (int) $meta['created'] : 0;
								if ( $htmlpp_since ) {
									/* translators: %s: date */
									echo esc_html( sprintf( __( 'Live since %s. Switch to Draft to hide it; you get a private preview link.', 'html-page-publisher' ), wp_date( get_option( 'date_format' ), $htmlpp_since ) ) );
								} else {
									esc_html_e( 'Public. Switch to Draft to hide it; you get a private preview link.', 'html-page-publisher' );
								}
								?>
							</p>
						<?php else : ?>
							<p class="hp-help"><?php esc_html_e( 'Only you and people with the preview link can see it.', 'html-page-publisher' ); ?></p>
							<div class="hp-previewlink">
								<span class="hp-mono"><?php echo esc_html( preg_replace( '#^https?://#', '', $preview_url ) ); ?></span>
								<button type="button" class="hp-iconbtn hp-iconbtn--sm" data-htmlpp-copy-text="<?php echo esc_attr( $preview_url ); ?>" aria-label="<?php esc_attr_e( 'Copy the preview link', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'copy', 15, 1.9 ); ?></button>
							</div>
							<form method="post" data-hp-confirm="<?php esc_attr_e( 'Make a new preview link?', 'html-page-publisher' ); ?>" data-hp-confirm-body="<?php esc_attr_e( 'The current link stops working for everyone who has it.', 'html-page-publisher' ); ?>" data-hp-confirm-ok="<?php esc_attr_e( 'New link', 'html-page-publisher' ); ?>">
								<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
								<input type="hidden" name="htmlpp_reset_preview" value="<?php echo esc_attr( $slug ); ?>" />
								<input type="hidden" name="htmlpp_tab" value="<?php echo esc_attr( $tab ); ?>" />
								<button type="submit" class="hp-link hp-link--sm"><?php esc_html_e( 'Make a new preview link', 'html-page-publisher' ); ?></button>
							</form>
						<?php endif; ?>
					</fieldset>

					<?php if ( HTMLPP_Views::show() ) : ?>
						<?php
						$htmlpp_series = HTMLPP_Views::series( $slug, 30 );
						$htmlpp_month  = HTMLPP_Views::sum_last( $htmlpp_series, 30 );
						?>
						<div class="hp-sidesec hp-views">
							<p class="hp-sidesec__title"><?php esc_html_e( 'Views', 'html-page-publisher' ); ?></p>
							<?php if ( 0 === $htmlpp_month && ! $public ) : ?>
								<p class="hp-help"><?php esc_html_e( 'Counting starts when the page is live.', 'html-page-publisher' ); ?></p>
							<?php else : ?>
								<p class="hp-views__total">
									<span class="hp-views__num"><?php echo esc_html( number_format_i18n( $htmlpp_month ) ); ?></span>
									<span><?php esc_html_e( 'in the last 30 days', 'html-page-publisher' ); ?></span>
								</p>
								<?php echo HTMLPP_Admin_UI::views_bars( $htmlpp_series ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts. ?>
								<p class="hp-help">
									<?php
									if ( 0 === $htmlpp_month ) {
										esc_html_e( 'No views yet. Your own visits while logged in aren’t counted.', 'html-page-publisher' );
									} else {
										echo esc_html(
											sprintf(
												/* translators: 1: views in the last 7 days, 2: views today */
												__( 'Last 7 days: %1$s · Today: %2$s', 'html-page-publisher' ),
												number_format_i18n( HTMLPP_Views::sum_last( $htmlpp_series, 7 ) ),
												number_format_i18n( HTMLPP_Views::sum_last( $htmlpp_series, 1 ) )
											)
										);
									}
									?>
								</p>
							<?php endif; ?>
							<?php /** This filter is documented in includes/class-htmlpp-admin-ui.php */ ?>
							<?php if ( $htmlpp_month > 0 && apply_filters( 'htmlpp_show_pro_link', true ) ) : ?>
								<p class="hp-views__pro">
									<a href="<?php echo esc_url( HTMLPP_Admin_UI::pro_url( 'editor-views' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See where visitors come from and which version works better', 'html-page-publisher' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span></a>
									<span class="hp-badge hp-badge--pro">Pro</span>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<fieldset class="hp-sidesec">
						<legend class="hp-sidesec__title"><?php esc_html_e( 'Address', 'html-page-publisher' ); ?></legend>
						<label class="hp-option">
							<input type="radio" form="hp-save" name="htmlpp_address" value="prefix" <?php checked( 'prefix', $htmlpp_address ); ?> data-hp-track data-hp-address />
							<span><span><?php esc_html_e( 'At the pages address', 'html-page-publisher' ); ?></span><?php echo HTMLPP_Admin_UI::address( $htmlpp_prefix, 'hp-url--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></span>
						</label>
						<label class="hp-option">
							<input type="radio" form="hp-save" name="htmlpp_address" value="path" <?php checked( 'path', $htmlpp_address ); ?> data-hp-track data-hp-address />
							<span><span><?php esc_html_e( 'At its own path', 'html-page-publisher' ); ?></span><span class="hp-help hp-help--tight"><?php echo esc_html( sprintf( /* translators: %s: example address */ __( 'Like %s', 'html-page-publisher' ), preg_replace( '#^https?://#', '', home_url( '/sale' ) ) ) ); ?></span></span>
						</label>
						<div class="hp-option__more" data-hp-pathfield<?php echo 'path' === $htmlpp_address ? '' : ' hidden'; ?>>
							<div class="hp-input hp-input--affix hp-input--sm">
								<span class="hp-affix"><?php echo esc_html( trailingslashit( preg_replace( '#^https?://#', '', home_url() ) ) ); ?></span>
								<input type="text" form="hp-save" name="htmlpp_path" value="<?php echo esc_attr( 'path' === $htmlpp_address ? $meta['path'] : '' ); ?>" placeholder="sale" spellcheck="false" autocomplete="off" aria-label="<?php esc_attr_e( 'Path', 'html-page-publisher' ); ?>" data-hp-track />
							</div>
							<p class="hp-help"><?php esc_html_e( 'Paths that pages, posts or WordPress already use are refused. An earlier path keeps redirecting here.', 'html-page-publisher' ); ?></p>
						</div>
						<label class="hp-option">
							<input type="radio" form="hp-save" name="htmlpp_address" value="home" <?php checked( 'home', $htmlpp_address ); ?> data-hp-track data-hp-address />
							<span><span><?php esc_html_e( 'As the front page', 'html-page-publisher' ); ?></span><span class="hp-help hp-help--tight"><?php echo esc_html( trailingslashit( preg_replace( '#^https?://#', '', home_url() ) ) ); ?></span></span>
						</label>

						<label class="hp-label hp-label--gap" for="htmlpp_new_slug"><?php esc_html_e( 'Slug', 'html-page-publisher' ); ?></label>
						<input type="text" class="hp-input hp-input--mono hp-input--sm" id="htmlpp_new_slug" form="hp-save" name="htmlpp_new_slug" value="<?php echo esc_attr( $slug ); ?>" pattern="[a-z0-9]+(-[a-z0-9]+)*" spellcheck="false" autocomplete="off" <?php disabled( $editing_disabled ); ?> data-hp-track />
						<p class="hp-help"><?php echo $editing_disabled ? esc_html__( 'Renaming is turned off on this site.', 'html-page-publisher' ) : esc_html__( 'If it changes, the old address redirects here.', 'html-page-publisher' ); ?></p>
					</fieldset>

					<div class="hp-sidesec">
						<p class="hp-sidesec__title"><?php esc_html_e( 'Search and code', 'html-page-publisher' ); ?></p>
						<label class="hp-switchrow">
							<span class="hp-switchrow__text"><span><?php esc_html_e( 'Show in search results', 'html-page-publisher' ); ?></span><span class="hp-help hp-help--tight"><?php esc_html_e( 'Listed in your sitemap', 'html-page-publisher' ); ?></span></span>
							<input type="checkbox" class="hp-switch" role="switch" form="hp-save" name="htmlpp_indexed" value="1" <?php checked( empty( $meta['noindex'] ) ); ?> data-hp-track />
						</label>
						<label class="hp-switchrow">
							<span class="hp-switchrow__text"><span><?php esc_html_e( 'Add site-wide code', 'html-page-publisher' ); ?></span><span class="hp-help hp-help--tight"><a href="<?php echo esc_url( HTMLPP_Admin::settings_url() . '#htmlpp_snippets_section' ); ?>"><?php esc_html_e( 'Head and footer code from Settings', 'html-page-publisher' ); ?></a></span></span>
							<input type="checkbox" class="hp-switch" role="switch" form="hp-save" name="htmlpp_snippets" value="1" <?php checked( empty( $meta['no_snippets'] ) ); ?> data-hp-track />
						</label>
					</div>

					<?php
					/**
					 * Draw extra sidebar sections in the page editor. Fields that
					 * should save with the editor's Save use form="hp-save" and
					 * data-hp-track; save them on htmlpp_save_page.
					 *
					 * @since 1.8.0
					 *
					 * @param string $slug Page slug.
					 * @param array  $meta Page metadata.
					 */
					do_action( 'htmlpp_editor_sidebar', $slug, $meta );
					?>

					<?php /** This filter is documented in includes/class-htmlpp-admin-ui.php */ ?>
					<?php if ( apply_filters( 'htmlpp_show_pro_link', true ) ) : ?>
						<div class="hp-sidesec">
							<p class="hp-sidesec__title"><?php esc_html_e( 'More with Pro', 'html-page-publisher' ); ?></p>
							<a class="hp-prorow" href="<?php echo esc_url( HTMLPP_Admin_UI::pro_url( 'editor-schedule' ) ); ?>" target="_blank" rel="noopener"><?php HTMLPP_Admin_UI::e_icon( 'clock', 17, 1.8 ); ?><span><?php esc_html_e( 'Schedule', 'html-page-publisher' ); ?></span><span class="hp-badge hp-badge--pro">Pro</span></a>
							<a class="hp-prorow" href="<?php echo esc_url( HTMLPP_Admin_UI::pro_url( 'editor-password' ) ); ?>" target="_blank" rel="noopener"><?php HTMLPP_Admin_UI::e_icon( 'lock', 17, 1.8 ); ?><span><?php esc_html_e( 'Password protect', 'html-page-publisher' ); ?></span><span class="hp-badge hp-badge--pro">Pro</span></a>
							<a class="hp-prorow" href="<?php echo esc_url( HTMLPP_Admin_UI::pro_url( 'editor-ab' ) ); ?>" target="_blank" rel="noopener"><?php HTMLPP_Admin_UI::e_icon( 'split', 17, 1.8 ); ?><span><?php esc_html_e( 'A/B test', 'html-page-publisher' ); ?></span><span class="hp-badge hp-badge--pro">Pro</span></a>
						</div>
					<?php endif; ?>

					<div class="hp-sidesec hp-sidesec--foot">
						<form method="post">
							<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
							<input type="hidden" name="htmlpp_duplicate" value="<?php echo esc_attr( $slug ); ?>" />
							<button type="submit" class="hp-link-quiet"><?php HTMLPP_Admin_UI::e_icon( 'copy', 15, 1.9 ); ?><?php esc_html_e( 'Duplicate as draft', 'html-page-publisher' ); ?></button>
						</form>
						<form method="post" data-hp-confirm="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Delete %s?', 'html-page-publisher' ), $htmlpp_title ) ); ?>" data-hp-confirm-body="<?php echo esc_attr( sprintf( /* translators: 1: number of files, 2: number of versions, 3: page address */ __( 'The page, its %1$d files and %2$d versions are removed, and %3$s stops working. This can’t be undone. To take it offline but keep it, switch it to Draft instead.', 'html-page-publisher' ), count( $assets ), count( $versions ), preg_replace( '#^https?://#', '', $page_url ) ) ); ?>" data-hp-confirm-ok="<?php esc_attr_e( 'Delete page', 'html-page-publisher' ); ?>" data-hp-confirm-danger>
							<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
							<input type="hidden" name="htmlpp_delete" value="<?php echo esc_attr( $slug ); ?>" />
							<button type="submit" class="hp-link-quiet hp-link-quiet--danger"><?php HTMLPP_Admin_UI::e_icon( 'trash', 15, 1.9 ); ?><?php esc_html_e( 'Delete', 'html-page-publisher' ); ?></button>
						</form>
					</div>
				</div>
			</aside>
		</div>
	</div>

	<?php if ( ! $editing_disabled ) : ?>
		<dialog class="hp-dialog" id="hp-upload-dialog" aria-labelledby="hp-upload-title">
			<form method="post" enctype="multipart/form-data" class="hp-dialog__box">
				<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
				<input type="hidden" name="htmlpp_upload" value="1" />
				<input type="hidden" name="page_slug" value="<?php echo esc_attr( $slug ); ?>" />
				<input type="hidden" name="htmlpp_overwrite" value="1" />
				<input type="hidden" name="htmlpp_return" value="edit" />
				<input type="hidden" name="htmlpp_tab" value="preview" />
				<h2 class="hp-dialog__title" id="hp-upload-title">
					<?php
					/* translators: %s: page title */
					echo esc_html( sprintf( __( 'Upload a new version of %s', 'html-page-publisher' ), $htmlpp_title ) );
					?>
				</h2>
				<p class="hp-dialog__text"><?php esc_html_e( 'The file replaces the live page at the same address. The current version is kept in History, so you can switch back.', 'html-page-publisher' ); ?></p>
				<label class="hp-filedrop" data-hp-filedrop>
					<input type="file" name="html_file" class="screen-reader-text" accept=".html,.htm<?php echo class_exists( 'ZipArchive' ) ? ',.zip' : ''; ?>" required data-hp-dialogfile />
					<span class="hp-filedrop__icon"><?php HTMLPP_Admin_UI::e_icon( 'upload', 20, 2 ); ?></span>
					<span class="hp-filedrop__text"><strong data-hp-dialogname><?php esc_html_e( 'Drop the HTML file or ZIP', 'html-page-publisher' ); ?></strong><span><?php esc_html_e( 'or click to choose it', 'html-page-publisher' ); ?></span></span>
				</label>
				<div class="hp-dialog__buttons">
					<button type="button" class="hp-btn hp-btn--secondary" data-hp-close><?php esc_html_e( 'Cancel', 'html-page-publisher' ); ?></button>
					<button type="submit" class="hp-btn hp-btn--primary"><?php HTMLPP_Admin_UI::e_icon( 'upload', 16, 2 ); ?><?php esc_html_e( 'Replace page', 'html-page-publisher' ); ?></button>
				</div>
			</form>
		</dialog>
	<?php endif; ?>
</div>
