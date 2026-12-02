<?php
/**
 * Tests for HTMLPP_History: who made each version, and how they're described.
 *
 * The test bootstrap's do_action() is a no-op, so the hooks HTMLPP_History
 * listens to are called by hand where the plugin would fire them.
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class HistoryTest extends TestCase {

	private $service;

	protected function setUp(): void {
		$GLOBALS['htmlpp_test_options'] = array();
		$GLOBALS['htmlpp_test_caps']    = array();
		remove_all_test_filters();
		HTMLPP_History::clear_context();
		HTMLPP_History::ability_finished( 'html-page-publisher/update-page' );
		$base = wp_upload_dir()['basedir'];
		exec( 'rm -rf ' . escapeshellarg( dirname( $base ) ) );
		mkdir( $base, 0777, true );
		$this->service = new HTMLPP_Page_Service();
	}

	protected function tearDown(): void {
		HTMLPP_History::clear_context();
		exec( 'rm -rf ' . escapeshellarg( dirname( wp_upload_dir()['basedir'] ) ) );
	}

	/**
	 * Replace a page's log with these entries.
	 */
	private function set_log( $slug, array $entries ) {
		HTMLPP_Storage::protect_dir( HTMLPP_Storage::backups_base_dir() );
		HTMLPP_Storage::protect_dir( HTMLPP_Storage::backups_dir( $slug ) );
		file_put_contents( HTMLPP_Storage::backups_dir( $slug ) . '/history.json', json_encode( $entries ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	private function only_backup( $slug ) {
		$backups = HTMLPP_Storage::list_backups( $slug );
		$this->assertCount( 1, $backups );
		return HTMLPP_Storage::backups_dir( $slug ) . '/' . $backups[0]['name'];
	}

	public function test_each_version_says_who_made_it() {
		$v1 = '<p>one</p>';
		$this->service->create( 'p', array( 'html' => $v1 ) );
		HTMLPP_History::on_created( 'p', $v1, 'published' );

		$this->service->update_html( 'p', '<p>two</p>' );
		HTMLPP_History::on_updated( 'p', HTMLPP_Storage::read_page( 'p' ) );

		$versions = HTMLPP_History::versions( 'p' );
		$this->assertCount( 2, $versions );
		$this->assertTrue( $versions[0]['current'] );
		$this->assertSame( 'Edited in the HTML tab', $versions[0]['label'] );
		$this->assertFalse( $versions[0]['ai'] );
		$this->assertFalse( $versions[1]['current'] );
		$this->assertSame( 'First published', $versions[1]['label'] );
	}

	public function test_a_snapshot_without_a_log_entry_is_an_earlier_version() {
		$this->service->create( 'p', array( 'html' => '<p>one</p>' ) );
		$this->service->update_html( 'p', '<p>two</p>' );
		HTMLPP_History::clear_context();

		$versions = HTMLPP_History::versions( 'p' );
		$this->assertSame( 'Earlier version', $versions[0]['label'] );
		$this->assertSame( '', $versions[0]['who'] );
		$this->assertSame( 'Earlier version', $versions[1]['label'] );
	}

	public function test_restoring_keeps_the_original_authorship_of_the_snapshot() {
		$a   = '<p>original</p>';
		$b   = '<p>changed by an assistant</p>';
		$now = time();
		$this->service->create( 'p', array( 'html' => $a ) );
		$this->service->update_html( 'p', $b );
		HTMLPP_History::clear_context();

		// A was written 100 s ago and set aside 50 s ago, when B replaced it.
		$this->set_log(
			'p',
			array(
				array( 'hash' => md5( $a ), 't' => $now - 100, 'name' => 'Alex', 'via' => 'admin', 'app' => '', 'action' => 'create', 'status' => 'published' ),
				array( 'hash' => md5( $b ), 't' => $now - 50, 'name' => 'Alex', 'via' => 'ai', 'app' => 'Claude Code', 'action' => 'edit' ),
			)
		);
		touch( $this->only_backup( 'p' ), $now - 50 );

		$versions = HTMLPP_History::versions( 'p' );
		$this->assertSame( 'Changed part of the page', $versions[0]['label'] );
		$this->assertSame( 'Claude Code', $versions[0]['who'] );
		$this->assertTrue( $versions[0]['ai'] );
		$this->assertSame( 'First published', $versions[1]['label'] );
		$this->assertSame( 'Alex', $versions[1]['who'] );
		$this->assertSame( $now - 100, $versions[1]['time'] );

		$backup = HTMLPP_Storage::list_backups( 'p' )[0]['name'];
		$this->assertSame( $now - 100, HTMLPP_History::written_time( 'p', $backup ) );

		// Restoring A: the service names the restored version by when it was made.
		$this->service->restore( 'p', $backup );
		HTMLPP_History::on_updated( 'p', HTMLPP_Storage::read_page( 'p' ) );

		$versions = HTMLPP_History::versions( 'p' );
		$this->assertCount( 3, $versions );
		$this->assertStringStartsWith( 'Restored the version from ', $versions[0]['label'] );
		$this->assertStringContainsString( HTMLPP_History::format_time( $now - 100 ), $versions[0]['label'] );
		// The snapshot A came from still says who first made it.
		$this->assertSame( 'First published', $versions[2]['label'] );
	}

	public function test_changes_through_an_ability_are_attributed_to_the_assistant() {
		HTMLPP_History::ability_started( 'html-page-publisher/update-page' );
		HTMLPP_History::record( 'p', '<p>x</p>', 'edit' );
		HTMLPP_History::ability_finished( 'html-page-publisher/update-page' );
		HTMLPP_History::record( 'p', '<p>y</p>', 'html' );

		$log = HTMLPP_History::read( 'p' );
		$this->assertSame( 'ai', $log[0]['via'] );
		$this->assertSame( 'update-page', $log[0]['ability'] );
		$this->assertSame( 'admin', $log[1]['via'] );
		$this->assertArrayNotHasKey( 'ability', $log[1] );
	}

	public function test_other_plugins_abilities_are_ignored() {
		HTMLPP_History::ability_started( 'another-plugin/do-thing' );
		HTMLPP_History::record( 'p', '<p>x</p>', 'html' );
		$this->assertSame( 'admin', HTMLPP_History::read( 'p' )[0]['via'] );
	}

	public function test_descriptions_name_the_app_or_the_way_in() {
		$this->assertSame( 'AI assistant', HTMLPP_History::describe( array( 'via' => 'ai', 'app' => '', 'action' => 'edit' ) )['who'] );
		$this->assertSame( 'ChatGPT', HTMLPP_History::describe( array( 'via' => 'ai', 'app' => 'ChatGPT', 'action' => 'upload' ) )['who'] );
		$this->assertSame( 'Replaced the page', HTMLPP_History::describe( array( 'via' => 'ai', 'app' => 'ChatGPT', 'action' => 'upload' ) )['label'] );
		$this->assertSame( 'Uploaded a new version', HTMLPP_History::describe( array( 'via' => 'admin', 'name' => 'Alex', 'action' => 'upload' ) )['label'] );
		$this->assertSame( 'Zapier, through the API', HTMLPP_History::describe( array( 'via' => 'rest', 'app' => 'Zapier', 'action' => 'html' ) )['who'] );
		$this->assertSame( 'Replaced the HTML', HTMLPP_History::describe( array( 'via' => 'rest', 'app' => 'Zapier', 'action' => 'html' ) )['label'] );
		$this->assertSame( 'WP-CLI', HTMLPP_History::describe( array( 'via' => 'cli', 'action' => 'html' ) )['who'] );
		$this->assertSame( 'Saved as a draft', HTMLPP_History::describe( array( 'via' => 'admin', 'action' => 'create', 'status' => 'draft' ) )['label'] );
		$this->assertSame( 'Copied from spring', HTMLPP_History::describe( array( 'via' => 'admin', 'action' => 'duplicate', 'from' => 'spring' ) )['label'] );
	}

	public function test_a_context_set_by_a_caller_is_not_overwritten_and_is_used_once() {
		HTMLPP_History::set_context( 'edit' );
		HTMLPP_History::set_context( 'html', array(), false );
		HTMLPP_History::on_updated( 'p', '<p>1</p>' );
		HTMLPP_History::on_updated( 'p', '<p>2</p>' );

		$log = HTMLPP_History::read( 'p' );
		$this->assertSame( 'edit', $log[0]['action'] );
		$this->assertSame( 'update', $log[1]['action'], 'The context is used by one write only.' );
	}

	public function test_the_log_keeps_the_most_recent_entries() {
		for ( $i = 0; $i < HTMLPP_History::MAX_ENTRIES + 5; $i++ ) {
			HTMLPP_History::record( 'p', '<p>' . $i . '</p>', 'html' );
		}
		$log = HTMLPP_History::read( 'p' );
		$this->assertCount( HTMLPP_History::MAX_ENTRIES, $log );
		$this->assertSame( md5( '<p>' . ( HTMLPP_History::MAX_ENTRIES + 4 ) . '</p>' ), end( $log )['hash'] );
	}

	public function test_line_counts_for_identical_and_oversized_files() {
		$this->assertSame( array( 0, 0 ), HTMLPP_History::line_counts( "a\nb", "a\nb" ) );
		$this->assertNull( HTMLPP_History::line_counts( str_repeat( 'x', HTMLPP_History::DIFF_MAX_BYTES + 1 ), 'y' ) );
	}

	public function test_compare_refuses_names_outside_the_backups_folder() {
		$this->service->create( 'p', array( 'html' => '<p>one</p>' ) );
		$this->assertSame( '', HTMLPP_History::compare( 'p', '../../wp-config.php', 'x' ) );
		$this->assertSame( '', HTMLPP_History::compare( 'p', 'missing.html', 'x' ) );
		$this->assertSame( 0, HTMLPP_History::written_time( 'p', '../index.html' ) );
	}

	public function test_last_change_for_the_pages_list() {
		$this->assertNull( HTMLPP_History::last_change( 'p' ) );
		HTMLPP_History::ability_started( 'html-page-publisher/publish-page' );
		HTMLPP_History::record( 'p', '<p>x</p>', 'create' );
		HTMLPP_History::ability_finished( 'html-page-publisher/publish-page' );
		$this->assertSame(
			array(
				'who' => 'AI assistant',
				'ai'  => true,
			),
			HTMLPP_History::last_change( 'p' )
		);
	}
}
