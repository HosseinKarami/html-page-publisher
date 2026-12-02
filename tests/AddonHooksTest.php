<?php
/**
 * Tests for the hooks add-ons (Pro) use to change pages and the dashboard.
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class AddonHooksTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['htmlpp_test_options'] = array();
		remove_all_test_filters();
	}

	protected function tearDown(): void {
		remove_all_test_filters();
	}

	public function test_a_live_page_can_be_hidden_without_changing_its_status() {
		$meta = array( 'status' => 'published' );
		$this->assertTrue( HTMLPP_Meta::is_public( $meta ) );

		add_filter(
			'htmlpp_page_is_public',
			static function ( $public, $meta ) {
				return $public && empty( $meta['hold'] );
			},
			10,
			2
		);
		$this->assertTrue( HTMLPP_Meta::is_public( $meta ) );
		$this->assertFalse( HTMLPP_Meta::is_public( array( 'status' => 'published', 'hold' => true ) ) );
		$this->assertFalse( HTMLPP_Meta::is_public( array( 'status' => 'draft' ) ) );
	}

	public function test_the_source_filter_runs_before_the_page_is_decorated() {
		add_filter(
			'htmlpp_page_source',
			static function ( $html, $slug, $meta, $preview ) {
				return $preview ? $html : str_replace( 'Version A', 'Version B', $html );
			},
			10,
			4
		);
		$meta     = HTMLPP_Meta::get( 'promo' );
		$settings = array(
			'head_snippet'   => '<!-- head -->',
			'footer_snippet' => '',
			'canonical'      => false,
		);
		$html     = '<html><head><title>T</title></head><body>Version A</body></html>';

		$live = HTMLPP_Renderer::decorate_page( $html, 'promo', $meta, $settings, false );
		$this->assertStringContainsString( 'Version B', $live );
		// Still decorated: the site-wide head code was added to the swapped page.
		$this->assertStringContainsString( '<!-- head -->', $live );

		$preview = HTMLPP_Renderer::decorate_page( $html, 'promo', $meta, $settings, true );
		$this->assertStringContainsString( 'Version A', $preview );
	}

	public function test_history_labels_can_describe_an_add_on_action() {
		add_filter(
			'htmlpp_history_describe',
			static function ( $description, $entry ) {
				if ( isset( $entry['action'] ) && 'ab_winner' === $entry['action'] ) {
					$description['label'] = 'Kept version B';
				}
				return $description;
			},
			10,
			2
		);
		$this->assertSame( 'Kept version B', HTMLPP_History::describe( array( 'via' => 'admin', 'name' => 'Alex', 'action' => 'ab_winner' ) )['label'] );
		$this->assertSame( 'Changed the page', HTMLPP_History::describe( array( 'via' => 'admin', 'name' => 'Alex', 'action' => 'other' ) )['label'] );
	}

	public function test_editor_tabs_can_be_added_and_their_keys_are_valid() {
		$this->assertSame( array( 'preview', 'html', 'files', 'link', 'history' ), HTMLPP_Admin::editor_tabs() );
		add_filter(
			'htmlpp_editor_tabs',
			static function ( $tabs ) {
				$tabs['ab'] = 'A/B test';
				return $tabs;
			}
		);
		$this->assertContains( 'ab', HTMLPP_Admin::editor_tabs() );
		$this->assertSame( 'A/B test', HTMLPP_Admin::editor_tab_labels( 'promo' )['ab'] );
	}

	public function test_the_status_badge_can_be_replaced() {
		$this->assertStringContainsString( 'hp-badge--live', HTMLPP_Admin_UI::status_badge( 'promo', array( 'status' => 'published' ), true ) );
		add_filter(
			'htmlpp_status_badge',
			static function ( $html, $slug ) {
				return 'promo' === $slug ? '<span class="hp-badge hp-badge--ab">A/B test</span>' : $html;
			},
			10,
			2
		);
		$this->assertStringContainsString( 'hp-badge--ab', HTMLPP_Admin_UI::status_badge( 'promo', array( 'status' => 'published' ), true ) );
		$this->assertStringContainsString( 'hp-badge--draft', HTMLPP_Admin_UI::status_badge( 'other', array( 'status' => 'draft' ), false ) );
	}
}
