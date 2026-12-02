<?php
/**
 * Tests for HTMLPP_Diff_Renderer: the History tab's comparison shows the
 * changed lines with three lines of context and says which lines it skips.
 *
 * The renderer extends WordPress's diff classes, which the unit tests don't
 * otherwise load. Point WP_CORE_DIR at a WordPress install to run these:
 *
 *     WP_CORE_DIR=/path/to/wordpress composer test
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class DiffRendererTest extends TestCase {

	protected function setUp(): void {
		if ( class_exists( 'HTMLPP_Diff_Renderer', false ) ) {
			return;
		}
		$core = rtrim( (string) getenv( 'WP_CORE_DIR' ), '/' );
		if ( '' === $core || ! is_readable( $core . '/wp-includes/class-wp-text-diff-renderer-table.php' ) ) {
			$this->markTestSkipped( 'Set WP_CORE_DIR to a WordPress install to test the diff renderer.' );
		}
		require_once $core . '/wp-includes/Text/Diff.php';
		require_once $core . '/wp-includes/Text/Diff/Renderer.php';
		require_once $core . '/wp-includes/Text/Diff/Renderer/inline.php';
		require_once $core . '/wp-includes/class-wp-text-diff-renderer-table.php';
		require_once $core . '/wp-includes/class-wp-text-diff-renderer-inline.php';
		require_once dirname( __DIR__ ) . '/includes/class-htmlpp-diff-renderer.php';
	}

	/**
	 * Render the diff between two lists of lines.
	 */
	private function render( array $older, array $newer ) {
		$renderer              = new HTMLPP_Diff_Renderer();
		$renderer->total_lines = count( $newer );
		return $renderer->render( new Text_Diff( $older, $newer ) );
	}

	private function lines( $count ) {
		$lines = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$lines[] = 'line ' . $i;
		}
		return $lines;
	}

	private function gaps( $rows ) {
		preg_match_all( '#<tr class="htmlpp-diff-gap"><td colspan="2">([^<]+)</td></tr>#', $rows, $m );
		return $m[1];
	}

	public function test_one_change_keeps_three_lines_either_side() {
		$older      = $this->lines( 30 );
		$newer      = $older;
		$newer[17]  = 'changed';
		$rows       = $this->render( $older, $newer );

		$this->assertSame( array( 'Lines 1–14 unchanged', 'Lines 22–30 unchanged' ), $this->gaps( $rows ) );
		$this->assertStringContainsString( 'line 15', $rows );
		$this->assertStringContainsString( 'line 21', $rows );
		$this->assertStringNotContainsString( '>line 14<', $rows );
		$this->assertStringNotContainsString( '>line 22<', $rows );
		$this->assertStringContainsString( 'changed', $rows );
	}

	public function test_lines_between_two_changes_are_skipped_once() {
		$older     = $this->lines( 30 );
		$newer     = $older;
		$newer[4]  = 'first change';
		$newer[24] = 'second change';

		$this->assertSame(
			array( 'Line 1 unchanged', 'Lines 9–21 unchanged', 'Lines 29–30 unchanged' ),
			$this->gaps( $this->render( $older, $newer ) )
		);
	}

	public function test_a_change_near_the_top_has_no_leading_gap() {
		$older    = $this->lines( 10 );
		$newer    = $older;
		$newer[1] = 'changed';

		$this->assertSame( array( 'Lines 6–10 unchanged' ), $this->gaps( $this->render( $older, $newer ) ) );
	}

	public function test_added_lines_shift_the_numbers_to_the_newer_version() {
		$older = $this->lines( 20 );
		$newer = $older;
		array_splice( $newer, 10, 0, array( 'added a', 'added b' ) );

		// Context 8–10, two added lines (11, 12), context 13–15 in the newer file of 22 lines.
		$this->assertSame( array( 'Lines 1–7 unchanged', 'Lines 16–22 unchanged' ), $this->gaps( $this->render( $older, $newer ) ) );
	}

	public function test_identical_versions_render_nothing() {
		$this->assertSame( '', $this->render( $this->lines( 5 ), $this->lines( 5 ) ) );
	}
}
