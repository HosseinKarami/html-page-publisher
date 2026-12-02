<?php
/**
 * Tests for the notice after publishing (HTMLPP_Uploader::published_notice()).
 *
 * The New page screen shows a card after publishing that already lists the
 * files the page is missing, so the notice hands it the other problems
 * separately ('others').
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class PublishedNoticeTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['htmlpp_test_options'] = array();
		$GLOBALS['htmlpp_test_caps']    = array();
		remove_all_test_filters();
		$base = wp_upload_dir()['basedir'];
		exec( 'rm -rf ' . escapeshellarg( dirname( $base ) ) );
		mkdir( $base, 0777, true );
	}

	protected function tearDown(): void {
		exec( 'rm -rf ' . escapeshellarg( dirname( wp_upload_dir()['basedir'] ) ) );
	}

	private function notice( array $page ) {
		$method = new ReflectionMethod( 'HTMLPP_Uploader', 'published_notice' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		return $method->invoke( null, $page );
	}

	private function publish( $html ) {
		$page = htmlpp()->pages->create( 'promo', array( 'html' => $html ) );
		$this->assertIsArray( $page );
		return $page;
	}

	public function test_a_clean_publish_has_nothing_else_to_say() {
		$notice = $this->notice( $this->publish( '<p>Hello</p>' ) );
		$this->assertSame( 'success', $notice['type'] );
		$this->assertStringStartsWith( 'Published! ', $notice['message'] );
		$this->assertSame( 0, $notice['missing'] );
		$this->assertSame( '', $notice['others'] );
	}

	public function test_missing_files_are_left_to_the_published_card() {
		$notice = $this->notice( $this->publish( '<img src="assets/lamp.png">' ) );
		$this->assertSame( 'warning', $notice['type'] );
		$this->assertSame( 1, $notice['missing'] );
		$this->assertStringContainsString( 'wasn’t uploaded', $notice['message'] );
		$this->assertSame( '', $notice['others'] );
	}

	public function test_skipped_zip_entries_are_passed_on_without_the_missing_files() {
		$page            = $this->publish( '<img src="assets/lamp.png">' );
		$page['skipped'] = array( 'setup.exe' );
		$notice          = $this->notice( $page );
		$this->assertSame( 'warning', $notice['type'] );
		$this->assertSame( '1 file in the ZIP was skipped: setup.exe', $notice['others'] );
		$this->assertStringNotContainsString( 'uploaded', $notice['others'] );
	}

	public function test_failed_files_make_it_an_error() {
		$page                = $this->publish( '<p>Hello</p>' );
		$page['file_errors'] = array( 'big.mp4: The file is too large.' );
		$notice              = $this->notice( $page );
		$this->assertSame( 'error', $notice['type'] );
		$this->assertStringContainsString( 'However, 1 file could not be uploaded: big.mp4', $notice['others'] );
	}
}
