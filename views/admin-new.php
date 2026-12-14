<?php
/**
 * New page: choose a file, check its address and files, publish. After
 * publishing, the same screen shows the page live.
 *
 * @package HTMLPP
 *
 * @var array|null $notice    Notice from the last form submission.
 * @var array|null $page      The page just published (HTMLPP_Page_Service::describe()), or null.
 * @var array      $missing   Files that page uses but doesn't have.
 * @var array      $address   Example address split at the last slash.
 * @var string[]   $slugs     Slugs already in use.
 * @var bool       $zip_ok    Whether the server can open ZIP files.
 * @var bool       $locked    Whether replacing pages is turned off (DISALLOW_FILE_EDIT/MODS).
 * @var string     $prefill   Slug to fill in after a failed upload.
 * @var string     $accept    accept="" list for file inputs.
 * @var int        $max_bytes Largest upload the server accepts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htmlpp_prefix = $address[0];
?>
<div class="wrap hp hp--new">
	<?php HTMLPP_Admin_UI::header( 'pages' ); ?>

	<div class="hp-content">
		<?php HTMLPP_Admin::print_notices(); ?>
		<div class="wp-header-end"></div>
		<?php
		if ( ! $page ) {
			HTMLPP_Admin_UI::print_flash( $notice );
		} elseif ( $notice && ! empty( $notice['others'] ) ) {
			// After publishing, the card says the page is live and lists any
			// missing files; a notice is only for other problems.
			HTMLPP_Admin_UI::print_flash(
				array(
					'type'     => 'error' === $notice['type'] ? 'error' : 'info',
					'message'  => $notice['others'],
					'raw_html' => true,
				)
			);
		}
		?>

		<nav class="hp-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'html-page-publisher' ); ?>">
			<a href="<?php echo esc_url( HTMLPP_Admin::list_url() ); ?>"><?php esc_html_e( 'Pages', 'html-page-publisher' ); ?></a>
			<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 14, 2 ); ?>
			<span aria-current="page"><?php esc_html_e( 'New page', 'html-page-publisher' ); ?></span>
		</nav>
		<div class="hp-titlebar hp-titlebar--tight">
			<h1 class="hp-h1"><?php esc_html_e( 'New page', 'html-page-publisher' ); ?></h1>
		</div>

		<?php if ( $page ) : ?>
			<?php
			$htmlpp_live  = 'draft' !== $page['status'];
			$htmlpp_link  = $htmlpp_live ? $page['url'] : $page['preview_url'];
			$htmlpp_title = '' !== $page['title'] ? $page['title'] : $page['slug'];
			?>
			<div class="hp-newpage">
				<div class="hp-newpage__side">
					<div class="hp-card hp-published">
						<?php if ( $htmlpp_live ) : ?>
							<span class="hp-livenow"><i aria-hidden="true"></i><?php esc_html_e( 'Live now', 'html-page-publisher' ); ?></span>
							<h2 class="hp-published__title">
								<?php
								/* translators: %s: page title */
								echo esc_html( sprintf( __( '%s is live', 'html-page-publisher' ), $htmlpp_title ) );
								?>
							</h2>
						<?php else : ?>
							<span class="hp-livenow hp-livenow--draft"><i aria-hidden="true"></i><?php esc_html_e( 'Draft', 'html-page-publisher' ); ?></span>
							<h2 class="hp-published__title">
								<?php
								/* translators: %s: page title */
								echo esc_html( sprintf( __( '%s is saved as a draft', 'html-page-publisher' ), $htmlpp_title ) );
								?>
							</h2>
							<p class="hp-help"><?php esc_html_e( 'Only you and people with this preview link can see it. Make it live from the page’s Status.', 'html-page-publisher' ); ?></p>
						<?php endif; ?>

						<div class="hp-addressbox">
							<?php echo HTMLPP_Admin_UI::address( $page['url'], 'hp-url--lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
							<button type="button" class="hp-iconbtn" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_link ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'copy', 17, 1.9 ); ?></button>
						</div>
						<div class="hp-published__buttons">
							<a class="hp-btn hp-btn--primary" href="<?php echo esc_url( $htmlpp_link ); ?>" target="_blank" rel="noopener">
								<?php HTMLPP_Admin_UI::e_icon( 'external', 16, 2 ); ?>
								<?php $htmlpp_live ? esc_html_e( 'View page', 'html-page-publisher' ) : esc_html_e( 'Open preview', 'html-page-publisher' ); ?>
								<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span>
							</a>
							<button type="button" class="hp-btn hp-btn--secondary" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_link ); ?>">
								<?php HTMLPP_Admin_UI::e_icon( 'copy', 16, 2 ); ?>
								<span class="htmlpp-copy__label"><?php esc_html_e( 'Copy link', 'html-page-publisher' ); ?></span>
							</button>
						</div>

						<div class="hp-next">
							<?php if ( ! empty( $missing ) ) : ?>
								<a class="hp-next__item" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $page['slug'], 'files' ) ); ?>">
									<span class="hp-tile hp-tile--sm hp-tile--warn"><?php HTMLPP_Admin_UI::e_icon( 'image', 17, 1.8 ); ?></span>
									<span>
										<strong>
											<?php
											if ( 1 === count( $missing ) ) {
												/* translators: %s: file name */
												echo esc_html( sprintf( __( 'Add %s', 'html-page-publisher' ), basename( $missing[0]['reference'] ) ) );
											} else {
												/* translators: %d: number of files */
												echo esc_html( sprintf( __( 'Add %d missing files', 'html-page-publisher' ), count( $missing ) ) );
											}
											?>
										</strong>
										<span><?php echo esc_html( _n( 'The page uses a file that wasn’t uploaded.', 'The page uses files that weren’t uploaded.', count( $missing ), 'html-page-publisher' ) ); ?></span>
									</span>
									<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 16, 2 ); ?>
								</a>
							<?php endif; ?>
							<a class="hp-next__item" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $page['slug'], 'link' ) ); ?>">
								<span class="hp-tile hp-tile--sm"><?php HTMLPP_Admin_UI::e_icon( 'link', 17, 1.8 ); ?></span>
								<span>
									<strong><?php esc_html_e( 'Set the link preview', 'html-page-publisher' ); ?></strong>
									<span><?php esc_html_e( 'The image and text people see when you share it.', 'html-page-publisher' ); ?></span>
								</span>
								<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 16, 2 ); ?>
							</a>
							<a class="hp-next__item" href="<?php echo esc_url( HTMLPP_Admin::edit_url( $page['slug'] ) ); ?>">
								<span class="hp-tile hp-tile--sm"><?php HTMLPP_Admin_UI::e_icon( 'code', 17, 1.8 ); ?></span>
								<span>
									<strong><?php esc_html_e( 'Open the page', 'html-page-publisher' ); ?></strong>
									<span><?php esc_html_e( 'Edit its HTML, files, address and history.', 'html-page-publisher' ); ?></span>
								</span>
								<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 16, 2 ); ?>
							</a>
							<a class="hp-next__item" href="<?php echo esc_url( HTMLPP_Admin::new_url() ); ?>">
								<span class="hp-tile hp-tile--sm"><?php HTMLPP_Admin_UI::e_icon( 'plus', 17, 1.8 ); ?></span>
								<span>
									<strong><?php esc_html_e( 'Publish another page', 'html-page-publisher' ); ?></strong>
									<span><?php esc_html_e( 'Drop the next file.', 'html-page-publisher' ); ?></span>
								</span>
								<?php HTMLPP_Admin_UI::e_icon( 'chevronright', 16, 2 ); ?>
							</a>
						</div>
					</div>
				</div>
				<div class="hp-newpage__preview">
					<div class="hp-previewbar">
						<span class="hp-label"><?php esc_html_e( 'Preview', 'html-page-publisher' ); ?></span>
						<?php HTMLPP_Admin_UI::device_switch(); ?>
					</div>
					<div class="hp-browser" data-hp-device-frame>
						<div class="hp-browser__bar">
							<span class="hp-browser__dots" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="hp-browser__url"><?php HTMLPP_Admin_UI::e_icon( 'lock', 12, 2.2 ); ?><?php echo HTMLPP_Admin_UI::address( $page['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></span>
							<?php echo HTMLPP_Admin_UI::badge( $htmlpp_live ? 'live' : 'draft' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						</div>
						<div class="hp-browser__view">
							<iframe src="<?php echo esc_url( add_query_arg( 'htmlpp_frame', '1', $htmlpp_link ) ); ?>" title="<?php esc_attr_e( 'Page preview', 'html-page-publisher' ); ?>" loading="lazy"></iframe>
						</div>
					</div>
				</div>
			</div>

		<?php else : ?>

			<form method="post" enctype="multipart/form-data" class="hp-newpage" data-hp-new data-prefix="<?php echo esc_attr( $htmlpp_prefix ); ?>" data-slugs="<?php echo esc_attr( wp_json_encode( array_values( $slugs ) ) ); ?>" data-zip="<?php echo $zip_ok ? '1' : '0'; ?>" data-locked="<?php echo $locked ? '1' : '0'; ?>" data-max="<?php echo (int) $max_bytes; ?>" data-exts="<?php echo esc_attr( implode( ',', HTMLPP_Uploader::allowed_asset_extensions() ) ); ?>">
				<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
				<input type="hidden" name="htmlpp_upload" value="1" />

				<div class="hp-newpage__side">
					<div class="hp-card hp-newform">
						<div class="hp-field">
							<p class="hp-label" id="hp-file-label"><?php esc_html_e( 'File', 'html-page-publisher' ); ?></p>
							<label class="hp-filedrop" data-hp-filedrop>
								<input type="file" name="html_file" class="screen-reader-text" accept="<?php echo $zip_ok ? '.html,.htm,.zip' : '.html,.htm'; ?>" required aria-labelledby="hp-file-label" data-hp-file />
								<span class="hp-filedrop__icon"><?php HTMLPP_Admin_UI::e_icon( 'upload', 20, 2 ); ?></span>
								<span class="hp-filedrop__text">
									<strong><?php $zip_ok ? esc_html_e( 'Drop an HTML file or a ZIP of its folder', 'html-page-publisher' ) : esc_html_e( 'Drop an HTML file', 'html-page-publisher' ); ?></strong>
									<span>
										<?php
										/* translators: %s: maximum upload size, e.g. 64 MB */
										echo esc_html( sprintf( __( 'or click to choose one. Up to %s.', 'html-page-publisher' ), size_format( $max_bytes ) ) );
										?>
									</span>
								</span>
							</label>
							<div class="hp-filecard" data-hp-filecard hidden>
								<span class="hp-chip" data-hp-filechip>HTML</span>
								<span class="hp-filecard__text">
									<strong data-hp-filename></strong>
									<span data-hp-filesummary></span>
								</span>
								<button type="button" class="hp-link" data-hp-filechange><?php esc_html_e( 'Change', 'html-page-publisher' ); ?></button>
							</div>
							<p class="hp-help hp-help--error" data-hp-fileerror role="alert" hidden></p>
							<button type="button" class="hp-link hp-pastetoggle" data-hp-pastetoggle aria-expanded="false" aria-controls="hp-paste"><?php esc_html_e( 'Or paste the HTML code', 'html-page-publisher' ); ?></button>
							<div class="hp-paste" id="hp-paste" data-hp-paste hidden>
								<label class="screen-reader-text" for="hp-paste-code"><?php esc_html_e( 'HTML code', 'html-page-publisher' ); ?></label>
								<textarea id="hp-paste-code" class="hp-input hp-input--code" rows="8" spellcheck="false" autocomplete="off" placeholder="<!DOCTYPE html>" data-hp-pastecode></textarea>
								<div class="hp-paste__actions">
									<button type="button" class="hp-btn hp-btn--secondary hp-btn--sm" data-hp-pasteuse><?php esc_html_e( 'Use this code', 'html-page-publisher' ); ?></button>
									<button type="button" class="hp-link-quiet" data-hp-pastecancel><?php esc_html_e( 'Cancel', 'html-page-publisher' ); ?></button>
								</div>
							</div>
							<?php if ( ! $zip_ok ) : ?>
								<p class="hp-help"><?php esc_html_e( 'ZIP bundles need PHP’s ZipArchive extension, which this server doesn’t have. Upload the HTML, then add its files from the page’s Files tab.', 'html-page-publisher' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="hp-field">
							<label class="hp-label" for="page_slug"><?php esc_html_e( 'Address', 'html-page-publisher' ); ?></label>
							<div class="hp-input hp-input--affix hp-input--lg">
								<span class="hp-affix"><?php echo esc_html( $htmlpp_prefix ); ?></span>
								<input type="text" id="page_slug" name="page_slug" value="<?php echo esc_attr( $prefill ); ?>" placeholder="your-page" required pattern="[a-z0-9]+(-[a-z0-9]+)*" spellcheck="false" autocomplete="off" autocapitalize="off" data-hp-slug />
							</div>
							<p class="hp-help" data-hp-slughelp><?php esc_html_e( 'Lowercase letters, numbers and hyphens. It comes from the page title.', 'html-page-publisher' ); ?></p>
							<div data-hp-taken hidden>
								<?php
								echo HTMLPP_Admin_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
									'warn',
									'<p data-hp-takentext></p>' . ( $locked ? '' : '<label class="hp-check"><input type="checkbox" name="htmlpp_overwrite" value="1" data-hp-overwrite /> <span>' . esc_html__( 'Replace it', 'html-page-publisher' ) . '</span></label>' ),
									'',
									array( 'class' => 'hp-notice--inline' )
								);
								?>
							</div>
						</div>

						<div class="hp-field" data-hp-refs hidden>
							<p class="hp-label"><?php esc_html_e( 'Files the page uses', 'html-page-publisher' ); ?></p>
							<div class="hp-filecheck" data-hp-reflist></div>
							<p class="hp-help" data-hp-refshelp><?php esc_html_e( 'You can publish without them and add them later from the page’s Files tab.', 'html-page-publisher' ); ?></p>
						</div>

						<fieldset class="hp-field">
							<legend class="hp-label"><?php esc_html_e( 'Publish as', 'html-page-publisher' ); ?></legend>
							<div class="hp-seg hp-seg--full">
								<label><input type="radio" name="htmlpp_draft" value="" checked data-hp-status /><span><?php esc_html_e( 'Live now', 'html-page-publisher' ); ?></span></label>
								<label><input type="radio" name="htmlpp_draft" value="1" data-hp-status /><span><?php esc_html_e( 'Draft', 'html-page-publisher' ); ?></span></label>
							</div>
							<p class="hp-help" data-hp-statushelp><?php esc_html_e( 'Live pages are public and listed for search engines.', 'html-page-publisher' ); ?></p>
						</fieldset>

						<div class="hp-newform__submit">
							<button type="submit" class="hp-btn hp-btn--primary hp-btn--lg" data-hp-submit>
								<?php HTMLPP_Admin_UI::e_icon( 'upload', 17, 2 ); ?>
								<span data-hp-submitlabel><?php esc_html_e( 'Publish page', 'html-page-publisher' ); ?></span>
							</button>
							<a class="hp-btn hp-btn--ghost hp-btn--lg" href="<?php echo esc_url( HTMLPP_Admin::list_url() ); ?>"><?php esc_html_e( 'Cancel', 'html-page-publisher' ); ?></a>
						</div>
					</div>
				</div>

				<div class="hp-newpage__preview">
					<div class="hp-previewbar">
						<span class="hp-label"><?php esc_html_e( 'Preview', 'html-page-publisher' ); ?></span>
						<?php HTMLPP_Admin_UI::device_switch(); ?>
					</div>
					<div class="hp-browser" data-hp-device-frame>
						<div class="hp-browser__bar">
							<span class="hp-browser__dots" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="hp-browser__url"><?php HTMLPP_Admin_UI::e_icon( 'lock', 12, 2.2 ); ?><span class="hp-url"><span class="hp-url__pre"><?php echo esc_html( $htmlpp_prefix ); ?></span><span class="hp-url__slug" data-hp-urlslug><?php echo esc_html( '' !== $prefill ? $prefill : 'your-page' ); ?></span></span></span>
						</div>
						<div class="hp-browser__view">
							<iframe title="<?php esc_attr_e( 'Page preview', 'html-page-publisher' ); ?>" sandbox="allow-scripts" data-hp-preview hidden></iframe>
							<div class="hp-browser__empty" data-hp-previewempty>
								<?php echo HTMLPP_Admin_UI::drop_mark( 96 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
								<p data-hp-previewnote><?php esc_html_e( 'The preview appears once you choose a file.', 'html-page-publisher' ); ?></p>
							</div>
						</div>
					</div>
				</div>
			</form>

		<?php endif; ?>
	</div>
</div>
