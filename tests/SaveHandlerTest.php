<?php
/**
 * Tests for the editor's single Save (HTMLPP_Uploader, htmlpp_save).
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class SaveHandlerTest extends TestCase {

	private $service;

	protected function setUp(): void {
		$GLOBALS['htmlpp_test_options'] = array();
		$GLOBALS['htmlpp_test_caps']    = array(
			'manage_options'  => true,
			'unfiltered_html' => true,
		);
		remove_all_test_filters();
		HTMLPP_History::clear_context();
		$base = wp_upload_dir()['basedir'];
		exec( 'rm -rf ' . escapeshellarg( dirname( $base ) ) );
		mkdir( $base, 0777, true );
		$this->service = htmlpp()->pages;
		$this->service->create( 'promo', array( 'html' => "<html>\n<body>v1</body>\n</html>" ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		$_POST                        = array();
		$GLOBALS['htmlpp_test_caps'] = array();
		HTMLPP_History::clear_context();
		exec( 'rm -rf ' . escapeshellarg( dirname( wp_upload_dir()['basedir'] ) ) );
	}

	private function save( array $fields ) {
		$_POST = array_merge(
			array(
				'htmlpp_nonce' => 'x',
				'htmlpp_save'  => 'promo',
			),
			$fields
		);
		return HTMLPP_Uploader::handle_request();
	}

	public function test_saves_html_settings_and_link_preview_together() {
		$notice = $this->save(
			array(
				'htmlpp_content'   => "<html>\n<body>v2</body>\n</html>",
				'htmlpp_status'    => 'draft',
				'htmlpp_address'   => 'prefix',
				'htmlpp_flags'     => '1',
				'htmlpp_snippets'  => '1',
				'htmlpp_seo_title' => 'Spring sale',
			)
		);

		$this->assertSame( 'success', $notice['type'] );
		$this->assertSame( 'promo', $notice['slug'] );
		$this->assertStringContainsString( 'v2', HTMLPP_Storage::read_page( 'promo' ) );
		$this->assertCount( 1, HTMLPP_Storage::list_backups( 'promo' ), 'The replaced HTML is kept.' );

		$meta = HTMLPP_Meta::get( 'promo' );
		$this->assertSame( 'draft', $meta['status'] );
		$this->assertTrue( $meta['noindex'], '"Show in search results" was off.' );
		$this->assertFalse( $meta['no_snippets'], '"Add site-wide code" was on.' );
		$this->assertSame( 'Spring sale', $meta['seo_title'] );
	}

	public function test_unchanged_html_is_not_saved_again() {
		// Browsers send textarea line endings as CRLF.
		$notice = $this->save( array( 'htmlpp_content' => "<html>\r\n<body>v1</body>\r\n</html>" ) );
		$this->assertSame( 'success', $notice['type'] );
		$this->assertCount( 0, HTMLPP_Storage::list_backups( 'promo' ) );
	}

	public function test_a_status_change_alone_leaves_the_other_settings() {
		$this->service->set_meta(
			'promo',
			array(
				'noindex' => true,
				'path'    => 'sale',
			)
		);
		$notice = $this->save( array( 'htmlpp_status' => 'draft' ) );

		$meta = HTMLPP_Meta::get( 'promo' );
		$this->assertSame( 'success', $notice['type'] );
		$this->assertSame( 'draft', $meta['status'] );
		$this->assertTrue( $meta['noindex'] );
		$this->assertSame( 'sale', $meta['path'] );
	}

	public function test_renaming_moves_the_page_and_reports_the_new_slug() {
		$notice = $this->save( array( 'htmlpp_new_slug' => 'spring-sale' ) );

		$this->assertSame( 'success', $notice['type'] );
		$this->assertSame( 'spring-sale', $notice['slug'] );
		$this->assertTrue( HTMLPP_Storage::page_exists( 'spring-sale' ) );
		$this->assertFalse( HTMLPP_Storage::page_exists( 'promo' ) );
	}

	public function test_changed_html_needs_permission_to_write_markup() {
		unset( $GLOBALS['htmlpp_test_caps']['unfiltered_html'] );
		$notice = $this->save(
			array(
				'htmlpp_content' => '<script>alert(1)</script>',
				'htmlpp_status'  => 'draft',
			)
		);

		$this->assertSame( 'error', $notice['type'] );
		$this->assertStringContainsString( 'v1', HTMLPP_Storage::read_page( 'promo' ) );
		$this->assertSame( 'published', HTMLPP_Meta::get( 'promo' )['status'], 'Nothing is saved when the HTML is refused.' );
	}

	public function test_an_unknown_page_is_an_error() {
		$_POST  = array(
			'htmlpp_nonce' => 'x',
			'htmlpp_save'  => 'nope',
		);
		$notice = HTMLPP_Uploader::handle_request();
		$this->assertSame( 'error', $notice['type'] );
	}

	public function test_a_custom_path_and_the_front_page() {
		$this->save(
			array(
				'htmlpp_address' => 'path',
				'htmlpp_path'    => 'spring',
			)
		);
		$this->assertSame( 'spring', HTMLPP_Meta::get( 'promo' )['path'] );

		$this->save( array( 'htmlpp_address' => 'home' ) );
		$this->assertSame( HTMLPP_Meta::HOME, HTMLPP_Meta::get( 'promo' )['path'] );

		$this->save( array( 'htmlpp_address' => 'prefix' ) );
		$this->assertSame( '', HTMLPP_Meta::get( 'promo' )['path'] );
	}
}
