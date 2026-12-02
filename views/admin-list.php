<?php
/**
 * All pages: the list, or the first-run screen when there are none.
 *
 * @package HTMLPP
 *
 * @var array|null $notice Notice from the last form submission.
 * @var array[]    $rows   Rows from HTMLPP_Admin::list_rows().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htmlpp_total = count( $rows );
$htmlpp_live  = count( wp_list_filter( $rows, array( 'public' => true ) ) );
// A draft is a page saved as a draft. A page that's published but not showing
// (Pro's scheduling, before it starts or after it ends) is neither live nor a draft.
$htmlpp_drafts     = count(
	array_filter(
		$rows,
		static function ( $row ) {
			return isset( $row['meta']['status'] ) && 'draft' === $row['meta']['status'];
		}
	)
);
$htmlpp_protection = get_transient( HTMLPP_Storage::PROTECTION_TRANSIENT );
$htmlpp_protection = is_array( $htmlpp_protection ) && isset( $htmlpp_protection['status'] ) ? $htmlpp_protection['status'] : 'unknown';
$htmlpp_example    = HTMLPP_Admin_UI::split_address( HTMLPP_Storage::public_page_url( 'your-page' ) );
?>
<div class="wrap hp hp--list" data-hp-dropanywhere="<?php echo esc_url( HTMLPP_Admin::new_url() ); ?>">
	<?php HTMLPP_Admin_UI::header( 'pages' ); ?>

	<div class="hp-content">
		<?php HTMLPP_Admin::print_notices(); ?>
		<div class="wp-header-end"></div>
		<?php HTMLPP_Admin_UI::print_flash( $notice ); ?>

		<div class="hp-titlebar">
			<div>
				<h1 class="hp-h1"><?php esc_html_e( 'Pages', 'html-page-publisher' ); ?></h1>
				<p class="hp-sub">
					<?php
					if ( 0 === $htmlpp_total ) {
						esc_html_e( 'No pages yet', 'html-page-publisher' );
					} else {
						printf(
							/* translators: 1: number of pages (e.g. "6 pages"), 2: number of live pages */
							esc_html__( '%1$s, %2$d live', 'html-page-publisher' ),
							esc_html( sprintf( /* translators: %d: number of pages */ _n( '%d page', '%d pages', $htmlpp_total, 'html-page-publisher' ), $htmlpp_total ) ),
							(int) $htmlpp_live
						);
					}
					?>
				</p>
			</div>
			<?php if ( $htmlpp_total > 0 ) : ?>
				<div class="hp-titlebar__actions">
					<a class="hp-btn hp-btn--primary" href="<?php echo esc_url( HTMLPP_Admin::new_url() ); ?>">
						<?php HTMLPP_Admin_UI::e_icon( 'plus', 16, 2 ); ?>
						<?php esc_html_e( 'New page', 'html-page-publisher' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>

		<?php
		if ( 'open' === $htmlpp_protection && HTMLPP_Delivery::UPLOADS !== HTMLPP_Delivery::mode() ) {
			echo HTMLPP_Admin_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
				'warn',
				'<p><strong>' . esc_html__( 'Page files can be opened directly.', 'html-page-publisher' ) . '</strong> ' . esc_html__( 'Your web server doesn’t block direct requests to the plugin’s uploads folder, so drafts aren’t fully private.', 'html-page-publisher' ) . '</p>',
				'<a class="hp-link" href="' . esc_url( HTMLPP_Admin::settings_url() ) . '#htmlpp_files_section">' . esc_html__( 'How to fix it', 'html-page-publisher' ) . '</a>',
				array( 'class' => 'hp-gap' )
			);
		}
		?>

		<?php if ( 0 === $htmlpp_total ) : ?>

			<div class="hp-firstrun">
				<label class="hp-bigdrop" data-hp-stash-drop>
					<input type="file" class="screen-reader-text" accept=".html,.htm,.zip" data-hp-stash-input />
					<?php echo HTMLPP_Admin_UI::drop_mark( 132 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
					<span class="hp-bigdrop__title"><?php esc_html_e( 'Publish your first page', 'html-page-publisher' ); ?></span>
					<span class="hp-bigdrop__text"><?php esc_html_e( 'Drop an HTML file, or a ZIP of its folder with the images and CSS. It goes live at your address, outside your theme, exactly as designed.', 'html-page-publisher' ); ?></span>
					<span class="hp-bigdrop__url"><span class="hp-url"><span class="hp-url__pre"><?php echo esc_html( $htmlpp_example[0] ); ?></span><span class="hp-url__slug hp-url__slug--accent">your-page</span></span></span>
					<span class="hp-bigdrop__actions">
						<span class="hp-btn hp-btn--primary"><?php HTMLPP_Admin_UI::e_icon( 'upload', 16, 2 ); ?><?php esc_html_e( 'Choose a file', 'html-page-publisher' ); ?></span>
					</span>
				</label>
				<form method="post" class="hp-firstrun__sample">
					<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
					<input type="hidden" name="htmlpp_sample" value="1" />
					<?php esc_html_e( 'or', 'html-page-publisher' ); ?> <button type="submit" class="hp-link"><?php esc_html_e( 'try a sample page', 'html-page-publisher' ); ?></button>
				</form>

				<div class="hp-firstrun__cards">
					<div class="hp-card hp-tilecard">
						<span class="hp-tile"><?php HTMLPP_Admin_UI::e_icon( 'spark', 20, 1.8 ); ?></span>
						<div>
							<h2><?php esc_html_e( 'Or let your AI assistant publish it', 'html-page-publisher' ); ?></h2>
							<p><?php esc_html_e( 'Connect Claude, ChatGPT or Cursor once, then ask: “Publish this page on my site.”', 'html-page-publisher' ); ?></p>
							<a class="hp-btn hp-btn--secondary hp-btn--sm" href="<?php echo esc_url( HTMLPP_Admin::ai_url() ); ?>"><?php esc_html_e( 'Connect an AI app', 'html-page-publisher' ); ?></a>
						</div>
					</div>
					<div class="hp-card hp-tilecard">
						<span class="hp-tile"><?php HTMLPP_Admin_UI::e_icon( 'url', 20, 1.8 ); ?></span>
						<div>
							<h2>
								<?php
								/* translators: %s: address prefix, e.g. /pages/ */
								echo esc_html( sprintf( __( 'Pages live under %s', 'html-page-publisher' ), '/' . trim( (string) HTMLPP_Settings::get_settings()['url_prefix'], '/' ) . '/' ) );
								?>
							</h2>
							<p><?php esc_html_e( 'Pick another prefix or add a subdomain. Any page can also get its own path, or become the front page.', 'html-page-publisher' ); ?></p>
							<a class="hp-btn hp-btn--secondary hp-btn--sm" href="<?php echo esc_url( HTMLPP_Admin::settings_url() ); ?>"><?php esc_html_e( 'Change in Settings', 'html-page-publisher' ); ?></a>
						</div>
					</div>
				</div>
			</div>

		<?php else : ?>

			<?php
			/**
			 * Fires above the pages list, for summaries such as visitor numbers.
			 *
			 * @since 1.8.0
			 *
			 * @param array[] $rows The list's rows (slug, title, url, public, meta, …).
			 */
			do_action( 'htmlpp_list_before_table', $rows );

			/**
			 * Filter extra filter tabs for the pages list: key => label. A row
			 * shows under a key it returns from htmlpp_list_row_tags.
			 *
			 * @since 1.8.0
			 *
			 * @param array $filters Key => label.
			 */
			$htmlpp_filters = (array) apply_filters( 'htmlpp_list_filters', array() );

			/**
			 * Filter extra columns for the pages list, key => heading, shown
			 * after Status. Fill each cell on htmlpp_list_cell.
			 *
			 * @since 1.8.0
			 *
			 * @param array $columns Key => heading.
			 */
			$htmlpp_columns = (array) apply_filters( 'htmlpp_list_columns', array() );
			?>
			<div class="hp-listbar">
				<div class="hp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Filter pages', 'html-page-publisher' ); ?>">
					<button type="button" class="hp-tab is-active" role="tab" aria-selected="true" data-hp-filter="all"><?php esc_html_e( 'All', 'html-page-publisher' ); ?> <i><?php echo (int) $htmlpp_total; ?></i></button>
					<button type="button" class="hp-tab" role="tab" aria-selected="false" data-hp-filter="live"><?php esc_html_e( 'Live', 'html-page-publisher' ); ?> <i><?php echo (int) $htmlpp_live; ?></i></button>
					<?php foreach ( $htmlpp_filters as $htmlpp_key => $htmlpp_label ) : ?>
						<?php
						$htmlpp_count = 0;
						foreach ( $rows as $htmlpp_r ) {
							$htmlpp_count += in_array( sanitize_key( $htmlpp_key ), $htmlpp_r['tags'], true ) ? 1 : 0;
						}
						?>
						<button type="button" class="hp-tab" role="tab" aria-selected="false" data-hp-filter="<?php echo esc_attr( sanitize_key( $htmlpp_key ) ); ?>"><?php echo esc_html( $htmlpp_label ); ?> <i><?php echo (int) $htmlpp_count; ?></i></button>
					<?php endforeach; ?>
					<button type="button" class="hp-tab" role="tab" aria-selected="false" data-hp-filter="draft"><?php esc_html_e( 'Drafts', 'html-page-publisher' ); ?> <i><?php echo (int) $htmlpp_drafts; ?></i></button>
				</div>
				<label class="hp-search">
					<?php HTMLPP_Admin_UI::e_icon( 'search', 16, 2 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search pages', 'html-page-publisher' ); ?></span>
					<input type="search" placeholder="<?php esc_attr_e( 'Search pages', 'html-page-publisher' ); ?>" data-hp-search autocomplete="off" />
				</label>
			</div>

			<div class="hp-card hp-tablecard">
				<table class="hp-table hp-pages">
					<thead>
						<tr>
							<th class="hp-col-thumb"><span class="screen-reader-text"><?php esc_html_e( 'Thumbnail', 'html-page-publisher' ); ?></span></th>
							<th><?php esc_html_e( 'Page', 'html-page-publisher' ); ?></th>
							<th class="hp-col-status"><?php esc_html_e( 'Status', 'html-page-publisher' ); ?></th>
							<?php foreach ( $htmlpp_columns as $htmlpp_key => $htmlpp_label ) : ?>
								<th class="hp-col-<?php echo esc_attr( sanitize_key( $htmlpp_key ) ); ?>"><?php echo esc_html( $htmlpp_label ); ?></th>
							<?php endforeach; ?>
							<th class="hp-col-when"><?php esc_html_e( 'Last change', 'html-page-publisher' ); ?></th>
							<th class="hp-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'html-page-publisher' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $htmlpp_row ) : ?>
							<?php
							$htmlpp_edit = HTMLPP_Admin::edit_url( $htmlpp_row['slug'] );
							$htmlpp_view = $htmlpp_row['public'] ? $htmlpp_row['url'] : $htmlpp_row['frame'];
							?>
							<tr data-hp-row data-status="<?php echo $htmlpp_row['public'] ? 'live' : ( isset( $htmlpp_row['meta']['status'] ) && 'draft' === $htmlpp_row['meta']['status'] ? 'draft' : 'waiting' ); ?>" data-tags="<?php echo esc_attr( implode( ' ', $htmlpp_row['tags'] ) ); ?>" data-search="<?php echo esc_attr( strtolower( $htmlpp_row['title'] . ' ' . $htmlpp_row['slug'] . ' ' . $htmlpp_row['url'] ) ); ?>">
								<td class="hp-col-thumb">
									<a href="<?php echo esc_url( $htmlpp_edit ); ?>" tabindex="-1" aria-hidden="true">
										<?php echo HTMLPP_Admin_UI::thumb( $htmlpp_row['slug'], $htmlpp_row['image'], $htmlpp_row['frame'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
									</a>
								</td>
								<td class="hp-col-page">
									<a class="hp-row-title" href="<?php echo esc_url( $htmlpp_edit ); ?>"><?php echo esc_html( $htmlpp_row['title'] ); ?></a>
									<?php echo HTMLPP_Admin_UI::address( $htmlpp_row['url'], 'hp-row-url' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
								</td>
								<td class="hp-col-status">
									<?php echo HTMLPP_Admin_UI::status_badge( $htmlpp_row['slug'], $htmlpp_row['meta'], $htmlpp_row['public'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Badge markup; add-ons escape their own. ?>
									<?php if ( $htmlpp_row['home'] ) : ?>
										<span class="hp-flag"><?php HTMLPP_Admin_UI::e_icon( 'home', 14, 1.9 ); ?><?php esc_html_e( 'Front page', 'html-page-publisher' ); ?></span>
									<?php endif; ?>
									<?php if ( $htmlpp_row['noindex'] ) : ?>
										<span class="hp-flag"><?php HTMLPP_Admin_UI::e_icon( 'eyeoff', 14, 1.9 ); ?><?php esc_html_e( 'Hidden from search', 'html-page-publisher' ); ?></span>
									<?php endif; ?>
								</td>
								<?php foreach ( $htmlpp_columns as $htmlpp_key => $htmlpp_label ) : ?>
									<td class="hp-col-<?php echo esc_attr( sanitize_key( $htmlpp_key ) ); ?>">
										<?php
										/**
										 * Fill a cell of a column added with htmlpp_list_columns.
										 *
										 * @since 1.8.0
										 *
										 * @param string $key  Column key.
										 * @param string $slug Page slug.
										 * @param array  $meta Page metadata.
										 */
										do_action( 'htmlpp_list_cell', $htmlpp_key, $htmlpp_row['slug'], $htmlpp_row['meta'] );
										?>
									</td>
								<?php endforeach; ?>
								<td class="hp-col-when">
									<time datetime="<?php echo esc_attr( gmdate( 'c', $htmlpp_row['modified'] ) ); ?>" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $htmlpp_row['modified'] ) ); ?>"><?php echo esc_html( HTMLPP_Admin_UI::when( $htmlpp_row['modified'] ) ); ?></time>
									<?php if ( '' !== $htmlpp_row['who'] ) : ?>
										<span class="hp-by<?php echo $htmlpp_row['ai'] ? ' hp-by--ai' : ''; ?>"><?php $htmlpp_row['ai'] && HTMLPP_Admin_UI::e_icon( 'spark', 13, 2 ); ?><?php echo esc_html( $htmlpp_row['who'] ); ?></span>
									<?php endif; ?>
								</td>
								<td class="hp-col-actions">
									<button type="button" class="hp-iconbtn" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_view ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Copy the link to %s', 'html-page-publisher' ), $htmlpp_row['title'] ) ); ?>" title="<?php esc_attr_e( 'Copy link', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'copy', 18, 1.9 ); ?></button>
									<a class="hp-iconbtn" href="<?php echo esc_url( $htmlpp_view ); ?>" target="_blank" rel="noopener" title="<?php echo $htmlpp_row['public'] ? esc_attr__( 'View page', 'html-page-publisher' ) : esc_attr__( 'Preview draft', 'html-page-publisher' ); ?>">
										<?php HTMLPP_Admin_UI::e_icon( 'external', 18, 1.9 ); ?>
										<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: page title */ __( 'View %s (opens in a new tab)', 'html-page-publisher' ), $htmlpp_row['title'] ) ); ?></span>
									</a>
									<details class="hp-menu">
										<summary class="hp-iconbtn" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'More actions for %s', 'html-page-publisher' ), $htmlpp_row['title'] ) ); ?>" title="<?php esc_attr_e( 'More', 'html-page-publisher' ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'more', 18, 1.9 ); ?></summary>
										<div class="hp-menu__list">
											<a href="<?php echo esc_url( $htmlpp_edit ); ?>"><?php HTMLPP_Admin_UI::e_icon( 'code', 16, 1.9 ); ?><?php esc_html_e( 'Edit', 'html-page-publisher' ); ?></a>
											<form method="post">
												<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
												<input type="hidden" name="htmlpp_duplicate" value="<?php echo esc_attr( $htmlpp_row['slug'] ); ?>" />
												<button type="submit"><?php HTMLPP_Admin_UI::e_icon( 'copy', 16, 1.9 ); ?><?php esc_html_e( 'Duplicate as draft', 'html-page-publisher' ); ?></button>
											</form>
											<form method="post">
												<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
												<input type="hidden" name="htmlpp_save" value="<?php echo esc_attr( $htmlpp_row['slug'] ); ?>" />
												<input type="hidden" name="htmlpp_status" value="<?php echo $htmlpp_row['public'] ? 'draft' : 'published'; ?>" />
												<input type="hidden" name="htmlpp_return" value="list" />
												<button type="submit">
													<?php if ( $htmlpp_row['public'] ) : ?>
														<?php HTMLPP_Admin_UI::e_icon( 'eyeoff', 16, 1.9 ); ?><?php esc_html_e( 'Switch to draft', 'html-page-publisher' ); ?>
													<?php else : ?>
														<?php HTMLPP_Admin_UI::e_icon( 'globe', 16, 1.9 ); ?><?php esc_html_e( 'Make it live', 'html-page-publisher' ); ?>
													<?php endif; ?>
												</button>
											</form>
											<span class="hp-menu__sep" role="separator"></span>
											<form method="post" data-hp-confirm="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Delete %s?', 'html-page-publisher' ), $htmlpp_row['title'] ) ); ?>" data-hp-confirm-body="<?php echo esc_attr( sprintf( /* translators: %s: page address */ __( 'The page, its files and its versions are removed, and %s stops working. This can’t be undone. To take it offline but keep it, switch it to Draft instead.', 'html-page-publisher' ), preg_replace( '#^https?://#', '', $htmlpp_row['url'] ) ) ); ?>" data-hp-confirm-ok="<?php esc_attr_e( 'Delete page', 'html-page-publisher' ); ?>" data-hp-confirm-danger>
												<?php wp_nonce_field( 'htmlpp_action', 'htmlpp_nonce' ); ?>
												<input type="hidden" name="htmlpp_delete" value="<?php echo esc_attr( $htmlpp_row['slug'] ); ?>" />
												<button type="submit" class="is-danger"><?php HTMLPP_Admin_UI::e_icon( 'trash', 16, 1.9 ); ?><?php esc_html_e( 'Delete', 'html-page-publisher' ); ?></button>
											</form>
										</div>
									</details>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<div class="hp-empty" data-hp-noresults hidden>
					<?php HTMLPP_Admin_UI::e_icon( 'search', 28, 1.6 ); ?>
					<p class="hp-empty__title" data-hp-noresults-text></p>
					<p class="hp-empty__text"><?php esc_html_e( 'Search looks at titles, slugs and addresses.', 'html-page-publisher' ); ?></p>
					<button type="button" class="hp-btn hp-btn--secondary hp-btn--sm" data-hp-clear-search><?php esc_html_e( 'Clear search', 'html-page-publisher' ); ?></button>
				</div>
			</div>

			<p class="hp-foothint"><?php HTMLPP_Admin_UI::e_icon( 'upload', 15, 1.9 ); ?><?php esc_html_e( 'Drop an HTML file or ZIP anywhere on this screen to publish a new page.', 'html-page-publisher' ); ?></p>

		<?php endif; ?>
	</div>

	<div class="hp-dropoverlay" data-hp-dropoverlay hidden>
		<div class="hp-dropoverlay__box">
			<span class="hp-dropoverlay__icon"><?php HTMLPP_Admin_UI::e_icon( 'upload', 24, 2.1 ); ?></span>
			<p><?php esc_html_e( 'Drop to publish a new page', 'html-page-publisher' ); ?></p>
		</div>
	</div>
</div>
