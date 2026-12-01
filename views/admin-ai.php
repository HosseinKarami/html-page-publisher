<?php
/**
 * AI assistants: connect Claude, ChatGPT and other apps.
 *
 * @package HTMLPP
 *
 * @var array|null $notice Notice from the last form submission.
 * @var array      $ai     HTMLPP_Abilities::status().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htmlpp_state     = HTMLPP_Abilities::state( $ai );
$htmlpp_user      = wp_get_current_user();
$htmlpp_endpoint  = rest_url( HTMLPP_Abilities::MCP_ADAPTER_ROUTE );
$htmlpp_snippets  = HTMLPP_Abilities::connect_snippets( $htmlpp_endpoint, $htmlpp_user->user_login, HTMLPP_Abilities::server_name( home_url() ) );
$htmlpp_is_local  = HTMLPP_Abilities::is_local_site( home_url(), wp_get_environment_type() );
$htmlpp_app_pw    = function_exists( 'wp_is_application_passwords_available_for_user' ) && wp_is_application_passwords_available_for_user( $htmlpp_user );
$htmlpp_adapter   = 'mcp-adapter/mcp-adapter.php';
$htmlpp_web_ready = (bool) array_intersect( array( 'easy-mcp-ai/easy-mcp-ai.php', 'vibe-ai/vibe-ai.php' ), $ai['active'] );
$htmlpp_desktop   = 'claude-code claude-desktop cursor';
$htmlpp_web       = 'claude-web chatgpt';
$htmlpp_guide_url = 'https://github.com/HosseinKarami/html-page-publisher/blob/main/docs/connect-ai-assistants.md';
$htmlpp_profile   = admin_url( 'profile.php#application-passwords-section' );
$htmlpp_apps      = array(
	'claude-code'    => array( 'Claude Code', __( 'Terminal', 'html-page-publisher' ), 'terminal' ),
	'claude-desktop' => array( 'Claude Desktop', __( 'Mac or Windows', 'html-page-publisher' ), 'desktop' ),
	'claude-web'     => array( 'Claude', __( 'Web and phone', 'html-page-publisher' ), 'chat' ),
	'chatgpt'        => array( 'ChatGPT', __( 'Web', 'html-page-publisher' ), 'chat' ),
	'cursor'         => array( 'Cursor', __( 'Code editor', 'html-page-publisher' ), 'code' ),
);
$htmlpp_prompts   = array(
	__( 'List my HTML pages.', 'html-page-publisher' ),
	__( 'Publish this page on my site as a draft at the slug spring-promo.', 'html-page-publisher' ),
	__( 'Change the headline to “Spring sale ends Friday”, then publish it.', 'html-page-publisher' ),
	__( 'Undo your last change to spring-promo.', 'html-page-publisher' ),
);
$htmlpp_can       = array(
	__( 'Read pages, their HTML and files', 'html-page-publisher' ),
	__( 'Publish new pages or save drafts', 'html-page-publisher' ),
	__( 'Change part of a page, or replace it', 'html-page-publisher' ),
	__( 'Publish, unpublish and rename pages', 'html-page-publisher' ),
	__( 'Set a custom path or hide from search', 'html-page-publisher' ),
	__( 'Add images and other files', 'html-page-publisher' ),
	__( 'Duplicate pages', 'html-page-publisher' ),
	__( 'Restore an earlier version', 'html-page-publisher' ),
);
$htmlpp_titles    = array(
	'ready'       => __( 'Ready to connect', 'html-page-publisher' ),
	'setup'       => __( 'One plugin away', 'html-page-publisher' ),
	'off'         => __( 'Page tools are turned off', 'html-page-publisher' ),
	'unsupported' => __( 'Needs WordPress 6.9 or later', 'html-page-publisher' ),
);
?>
<div class="wrap hp hp--ai">
	<?php HTMLPP_Admin_UI::header( 'ai' ); ?>

	<div class="hp-content">
		<?php HTMLPP_Admin::print_notices(); ?>
		<div class="wp-header-end"></div>
		<?php HTMLPP_Admin_UI::print_settings_errors(); ?>
		<?php HTMLPP_Admin_UI::print_flash( $notice ); ?>

		<div class="hp-titlebar">
			<div>
				<h1 class="hp-h1"><?php esc_html_e( 'AI assistants', 'html-page-publisher' ); ?></h1>
				<p class="hp-sub"><?php esc_html_e( 'Claude, ChatGPT and other AI apps can publish and edit your pages for you.', 'html-page-publisher' ); ?></p>
			</div>
		</div>

		<div class="hp-card hp-ready hp-ready--<?php echo esc_attr( $htmlpp_state ); ?>">
			<span class="hp-ready__icon"><?php HTMLPP_Admin_UI::e_icon( 'spark', 22, 1.9 ); ?></span>
			<div class="hp-ready__text">
				<p class="hp-ready__title"><?php echo esc_html( $htmlpp_titles[ $htmlpp_state ] ); ?></p>
				<p class="hp-help hp-help--tight">
					<?php
					if ( 'unsupported' === $htmlpp_state ) {
						printf(
							/* translators: %s: WordPress version */
							esc_html__( 'This site runs WordPress %s. AI assistants connect through the Abilities API, added in 6.9. Until then, scripts can publish through the REST API or WP-CLI.', 'html-page-publisher' ),
							esc_html( get_bloginfo( 'version' ) )
						);
					} elseif ( 'off' === $htmlpp_state ) {
						$ai['allowed'] ? esc_html_e( 'Code on this site turns them off with the htmlpp_register_abilities filter.', 'html-page-publisher' ) : esc_html_e( 'AI assistants can’t see or use this plugin’s tools. Turn them on to connect an app.', 'html-page-publisher' );
					} else {
						esc_html_e( 'Assistants sign in as a WordPress administrator, and every change they make is kept in the page’s history.', 'html-page-publisher' );
					}
					?>
				</p>
			</div>
			<div class="hp-ready__checks">
				<?php if ( 'unsupported' === $htmlpp_state ) : ?>
					<?php if ( current_user_can( 'update_core' ) ) : ?>
						<a class="hp-btn hp-btn--secondary hp-btn--sm" href="<?php echo esc_url( self_admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Update WordPress', 'html-page-publisher' ); ?></a>
					<?php endif; ?>
				<?php else : ?>
					<span class="hp-okc"><?php HTMLPP_Admin_UI::e_icon( 'check', 14, 2.4 ); ?><?php echo esc_html( sprintf( /* translators: %s: WordPress version */ __( 'WordPress %s', 'html-page-publisher' ), get_bloginfo( 'version' ) ) ); ?></span>
					<?php if ( $ai['connectors'] ) : ?>
						<span class="hp-okc"><?php HTMLPP_Admin_UI::e_icon( 'check', 14, 2.4 ); ?><?php echo esc_html( sprintf( /* translators: %s: names of active MCP plugins */ __( '%s active', 'html-page-publisher' ), implode( ', ', $ai['connectors'] ) ) ); ?></span>
					<?php else : ?>
						<span class="hp-okc hp-okc--todo"><i aria-hidden="true"></i><?php esc_html_e( 'No MCP plugin yet', 'html-page-publisher' ); ?></span>
					<?php endif; ?>
					<form method="post" action="options.php" class="hp-ready__toggle">
						<?php settings_fields( 'htmlpp_settings_group' ); ?>
						<input type="hidden" name="<?php echo esc_attr( HTMLPP_Settings::OPTION ); ?>[ai_enabled]" value="0" />
						<label class="hp-switchrow hp-switchrow--inline">
							<span><?php esc_html_e( 'Offer page tools', 'html-page-publisher' ); ?></span>
							<input type="checkbox" class="hp-switch" role="switch" name="<?php echo esc_attr( HTMLPP_Settings::OPTION ); ?>[ai_enabled]" value="1" <?php checked( $ai['allowed'] ); ?> data-hp-autosave />
						</label>
						<button type="submit" class="hp-btn hp-btn--ghost hp-btn--sm hp-nojs"><?php esc_html_e( 'Save', 'html-page-publisher' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( ! in_array( $htmlpp_state, array( 'unsupported', 'off' ), true ) ) : ?>
			<div class="hp-two">
				<div class="hp-card hp-pad hp-connect">
					<fieldset class="hp-apps">
						<legend class="hp-label"><?php esc_html_e( 'Which app do you use?', 'html-page-publisher' ); ?></legend>
						<div class="hp-apps__grid">
							<?php foreach ( $htmlpp_apps as $htmlpp_key => $htmlpp_app ) : ?>
								<label class="hp-app">
									<input type="radio" name="htmlpp-app" value="<?php echo esc_attr( $htmlpp_key ); ?>" data-name="<?php echo esc_attr( $htmlpp_app[0] ); ?>" <?php checked( 'claude-code', $htmlpp_key ); ?> />
									<?php HTMLPP_Admin_UI::e_icon( $htmlpp_app[2], 20, 1.8 ); ?>
									<span class="hp-app__name"><?php echo esc_html( $htmlpp_app[0] ); ?></span>
									<span class="hp-app__where"><?php echo esc_html( $htmlpp_app[1] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>

					<ol class="hp-steps">
						<?php /* Desktop and coding apps: MCP Adapter + application password. */ ?>
						<li class="hp-step<?php echo in_array( $htmlpp_adapter, $ai['active'], true ) ? ' is-done' : ''; ?>" data-apps="<?php echo esc_attr( $htmlpp_desktop ); ?>">
							<span class="hp-step__n" aria-hidden="true"><?php HTMLPP_Admin_UI::e_icon( 'check', 14, 3 ); ?><b>1</b></span>
							<div class="hp-step__body">
								<div class="hp-step__head">
									<h2 class="hp-step__title"><?php esc_html_e( 'Install the MCP Adapter plugin', 'html-page-publisher' ); ?></h2>
									<?php HTMLPP_Admin::mcp_plugin_action( $htmlpp_adapter, 'mcp-adapter', 'MCP Adapter', $ai ); ?>
								</div>
								<p><?php esc_html_e( 'The official WordPress plugin that lets AI apps connect to your site.', 'html-page-publisher' ); ?></p>
							</div>
						</li>

						<li class="hp-step" data-apps="<?php echo esc_attr( $htmlpp_desktop ); ?>" data-htmlpp-password-step>
							<span class="hp-step__n" aria-hidden="true"><?php HTMLPP_Admin_UI::e_icon( 'check', 14, 3 ); ?><b>2</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title">
									<?php
									printf(
										/* translators: %s: AI app name, e.g. Claude Code */
										esc_html__( 'Create a password for %s', 'html-page-publisher' ),
										'<span data-htmlpp-app-name>Claude Code</span>'
									);
									?>
								</h2>
								<p>
									<?php
									printf(
										/* translators: %s: WordPress username */
										esc_html__( 'It signs in as you (%s) with an application password. Revoke it any time under Users, Profile.', 'html-page-publisher' ),
										'<strong>' . esc_html( $htmlpp_user->user_login ) . '</strong>'
									);
									?>
								</p>
								<?php if ( $htmlpp_app_pw ) : ?>
									<div class="hp-credentials">
										<button type="button" class="hp-btn hp-btn--primary hp-btn--sm" data-htmlpp-create-password><?php HTMLPP_Admin_UI::e_icon( 'key', 14, 2 ); ?><?php esc_html_e( 'Create password', 'html-page-publisher' ); ?></button>
										<span class="hp-muted"><?php esc_html_e( 'or paste one you already have', 'html-page-publisher' ); ?></span>
										<input type="text" class="hp-input hp-input--mono hp-input--sm" data-htmlpp-paste-password autocomplete="off" spellcheck="false" placeholder="xxxx xxxx xxxx xxxx xxxx xxxx" aria-label="<?php esc_attr_e( 'Existing application password', 'html-page-publisher' ); ?>" />
									</div>
									<p class="hp-help" data-htmlpp-password-status role="status" aria-live="polite"></p>
								<?php else : ?>
									<p class="hp-muted">
										<?php
										printf(
											/* translators: %s: link to the user profile */
											esc_html__( 'Application passwords aren’t available for your account. WordPress turns them off on sites without HTTPS, and some security plugins do too. When they’re on, create one under %s and paste it into the setup text below.', 'html-page-publisher' ),
											'<a href="' . esc_url( $htmlpp_profile ) . '">' . esc_html__( 'Users, Profile', 'html-page-publisher' ) . '</a>'
										);
										?>
									</p>
								<?php endif; ?>
							</div>
						</li>

						<li class="hp-step" data-apps="claude-code">
							<span class="hp-step__n" aria-hidden="true"><b>3</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Add your site to Claude Code', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'Run this in your terminal, then restart Claude Code and type /mcp to check the connection.', 'html-page-publisher' ); ?></p>
								<?php HTMLPP_Admin::code_block( __( 'Terminal', 'html-page-publisher' ), $htmlpp_snippets['claude-code'], 'htmlpp-snippet-claude-code' ); ?>
							</div>
						</li>

						<li class="hp-step" data-apps="claude-desktop">
							<span class="hp-step__n" aria-hidden="true"><b>3</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Add your site to Claude Desktop', 'html-page-publisher' ); ?></h2>
								<p>
									<?php
									printf(
										/* translators: %s: link to nodejs.org */
										esc_html__( 'This needs %s on your computer. In Claude Desktop open Settings, Developer, Edit Config, add the entry below inside "mcpServers" (or use it as the whole file), save, and restart Claude.', 'html-page-publisher' ),
										'<a href="https://nodejs.org" target="_blank" rel="noopener">Node.js</a>'
									);
									?>
								</p>
								<?php HTMLPP_Admin::code_block( 'claude_desktop_config.json', $htmlpp_snippets['claude-desktop'], 'htmlpp-snippet-claude-desktop' ); ?>
							</div>
						</li>

						<li class="hp-step" data-apps="cursor">
							<span class="hp-step__n" aria-hidden="true"><b>3</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Add your site to Cursor', 'html-page-publisher' ); ?></h2>
								<p>
									<?php
									printf(
										/* translators: %s: link to nodejs.org */
										esc_html__( 'This needs %s on your computer. Add the entry below to ~/.cursor/mcp.json (inside "mcpServers" if the file already has servers), then reload Cursor.', 'html-page-publisher' ),
										'<a href="https://nodejs.org" target="_blank" rel="noopener">Node.js</a>'
									);
									?>
								</p>
								<?php HTMLPP_Admin::code_block( 'mcp.json', $htmlpp_snippets['cursor'], 'htmlpp-snippet-cursor' ); ?>
							</div>
						</li>

						<?php /* Web apps: an MCP plugin with an OAuth sign-in. */ ?>
						<?php if ( $htmlpp_is_local ) : ?>
							<li class="hp-step hp-step--note" data-apps="<?php echo esc_attr( $htmlpp_web ); ?>">
								<?php
								echo HTMLPP_Admin_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
									'warn',
									'<p><strong>' . esc_html__( 'This site isn’t on the internet.', 'html-page-publisher' ) . '</strong> ' . esc_html__( 'Claude on the web and ChatGPT connect from their own servers, so they can’t reach a site that runs on your computer. Pick Claude Code, Claude Desktop or Cursor to try it here, or set this up on your live or staging site.', 'html-page-publisher' ) . '</p>'
								);
								?>
							</li>
						<?php endif; ?>

						<li class="hp-step<?php echo $htmlpp_web_ready ? ' is-done' : ''; ?>" data-apps="<?php echo esc_attr( $htmlpp_web ); ?>">
							<span class="hp-step__n" aria-hidden="true"><?php HTMLPP_Admin_UI::e_icon( 'check', 14, 3 ); ?><b>1</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Install an MCP plugin with sign-in', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'These apps only accept a sign-in through your site (OAuth), which the MCP Adapter doesn’t offer. Either of these plugins adds it.', 'html-page-publisher' ); ?></p>
								<ul class="hp-options">
									<li>
										<span><strong>Easy MCP AI</strong><span class="hp-muted"><?php esc_html_e( 'Runs the connection on your own site.', 'html-page-publisher' ); ?></span></span>
										<?php HTMLPP_Admin::mcp_plugin_action( 'easy-mcp-ai/easy-mcp-ai.php', 'easy-mcp-ai', 'Easy MCP AI', $ai ); ?>
									</li>
									<li>
										<span><strong>WPVibe</strong><span class="hp-muted"><?php esc_html_e( 'Connects through wpvibe.ai. Its free plan has a daily limit.', 'html-page-publisher' ); ?></span></span>
										<?php HTMLPP_Admin::mcp_plugin_action( 'vibe-ai/vibe-ai.php', 'vibe-ai', 'WPVibe', $ai ); ?>
									</li>
								</ul>
							</div>
						</li>

						<li class="hp-step" data-apps="<?php echo esc_attr( $htmlpp_web ); ?>">
							<span class="hp-step__n" aria-hidden="true"><b>2</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Turn on this plugin’s tools', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'In Easy MCP AI’s tool settings, switch on the tools whose names start with html-page-publisher/. It leaves tools that change pages, such as update-page and restore-version, off until you turn them on. WPVibe offers them without any setting.', 'html-page-publisher' ); ?></p>
							</div>
						</li>

						<li class="hp-step" data-apps="claude-web">
							<span class="hp-step__n" aria-hidden="true"><b>3</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Connect Claude', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'Click Connect to Claude in Easy MCP AI’s dashboard. Or, in Claude, open Customize, Connectors, Add custom connector and paste the server URL the plugin shows. Sign in to WordPress and approve. Claude’s Free plan allows one custom connector.', 'html-page-publisher' ); ?></p>
							</div>
						</li>

						<li class="hp-step" data-apps="chatgpt">
							<span class="hp-step__n" aria-hidden="true"><b>3</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Connect ChatGPT', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'This needs ChatGPT Plus, Pro, Business, Enterprise or Education on the web. Click Connect to ChatGPT in Easy MCP AI’s dashboard, which opens Developer mode. Paste the URL, keep Authentication on OAuth, click Create and approve on your site. With WPVibe, follow the steps it shows.', 'html-page-publisher' ); ?></p>
							</div>
						</li>

						<?php /* Every app. */ ?>
						<li class="hp-step">
							<span class="hp-step__n" aria-hidden="true"><b>4</b></span>
							<div class="hp-step__body">
								<h2 class="hp-step__title"><?php esc_html_e( 'Try it', 'html-page-publisher' ); ?></h2>
								<p><?php esc_html_e( 'Start a new chat and ask, for example:', 'html-page-publisher' ); ?></p>
								<ul class="hp-prompts">
									<?php foreach ( $htmlpp_prompts as $htmlpp_prompt ) : ?>
										<li>
											<button type="button" class="hp-prompt" data-htmlpp-copy-text="<?php echo esc_attr( $htmlpp_prompt ); ?>" title="<?php esc_attr_e( 'Copy', 'html-page-publisher' ); ?>">
												<?php HTMLPP_Admin_UI::e_icon( 'chat', 14, 1.9 ); ?>
												<span>“<?php echo esc_html( $htmlpp_prompt ); ?>”</span>
											</button>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						</li>
					</ol>
				</div>

				<aside class="hp-card hp-pad hp-aiside">
					<p class="hp-sidesec__title"><?php esc_html_e( 'What assistants can do', 'html-page-publisher' ); ?></p>
					<ul class="hp-can">
						<?php foreach ( $htmlpp_can as $htmlpp_item ) : ?>
							<li><?php HTMLPP_Admin_UI::e_icon( 'check', 15, 2.4 ); ?><span><?php echo esc_html( $htmlpp_item ); ?></span></li>
						<?php endforeach; ?>
						<li class="is-never"><?php HTMLPP_Admin_UI::e_icon( 'x', 15, 2.2 ); ?><span><?php esc_html_e( 'Deleting pages or files is never offered to assistants.', 'html-page-publisher' ); ?></span></li>
					</ul>
					<p class="hp-help"><?php esc_html_e( 'Every change to a page’s HTML keeps the previous version, and History shows which assistant made it.', 'html-page-publisher' ); ?></p>
					<div class="hp-rule"></div>
					<div data-apps="<?php echo esc_attr( $htmlpp_desktop ); ?>">
						<p class="hp-label"><?php esc_html_e( 'Server address', 'html-page-publisher' ); ?></p>
						<p class="hp-endpoint"><code id="htmlpp-mcp-endpoint"><?php echo preg_replace( '#/(?!/)#', '/<wbr>', esc_html( $htmlpp_endpoint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then given line-break points after each slash. ?></code><?php HTMLPP_Admin::copy_button( '#htmlpp-mcp-endpoint' ); ?></p>
						<?php if ( $htmlpp_is_local && 0 === strpos( $htmlpp_endpoint, 'https://' ) ) : ?>
							<p class="hp-help"><?php esc_html_e( 'If the app can’t connect to this local site because of its HTTPS certificate, use the site’s http:// address in the setup text instead.', 'html-page-publisher' ); ?></p>
						<?php endif; ?>
					</div>
					<p><a class="hp-link" href="<?php echo esc_url( $htmlpp_guide_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Setup guide and troubleshooting', 'html-page-publisher' ); ?> <?php HTMLPP_Admin_UI::e_icon( 'external', 14, 2 ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'html-page-publisher' ); ?></span></a></p>
				</aside>
			</div>
		<?php endif; ?>
	</div>
</div>
