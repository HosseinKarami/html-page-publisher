<?php
/**
 * Side-by-side diff that shows only the changed lines and a little context.
 *
 * WordPress's table renderer keeps 10,000 lines of context, so in a page's
 * history the change sits somewhere in the whole file. This one keeps three
 * lines around each change and says which lines it skipped.
 *
 * Loaded by HTMLPP_History::compare() after core's diff classes.
 *
 * @package HTMLPP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Diff renderer for the History tab.
 */
class HTMLPP_Diff_Renderer extends WP_Text_Diff_Renderer_Table {

	/**
	 * Number of lines in the newer version.
	 *
	 * @var int
	 */
	public $total_lines = 0;

	/**
	 * First line of the newer version not shown yet.
	 *
	 * @var int
	 */
	private $next_line = 1;

	/**
	 * Side by side, with three lines of context around each change.
	 *
	 * @param array $params Renderer parameters; see WP_Text_Diff_Renderer_Table.
	 */
	public function __construct( $params = array() ) {
		parent::__construct(
			array_merge(
				array(
					'show_split_view'        => true,
					'leading_context_lines'  => 3,
					'trailing_context_lines' => 3,
				),
				$params
			)
		);
	}

	/**
	 * Render the diff, closing with the unchanged lines after the last change.
	 *
	 * @param Text_Diff $diff Diff to render.
	 * @return string Table rows.
	 */
	public function render( $diff ) {
		$this->next_line = 1;
		$rows            = parent::render( $diff );
		if ( '' !== $rows && $this->next_line <= $this->total_lines ) {
			$rows .= $this->gap( $this->next_line, $this->total_lines );
		}
		return $rows;
	}

	/**
	 * Where a block starts in the newer version, and how long it is there.
	 *
	 * @param int $xbeg Start line in the older version.
	 * @param int $xlen Lines in the older version.
	 * @param int $ybeg Start line in the newer version.
	 * @param int $ylen Lines in the newer version.
	 * @return array
	 */
	public function _blockHeader( $xbeg, $xlen, $ybeg, $ylen ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, PSR2.Methods.MethodDeclaration.Underscore -- Overrides a core method.
		unset( $xbeg, $xlen );
		return array( (int) $ybeg, (int) $ylen );
	}

	/**
	 * Before each block, a row for the unchanged lines it skips.
	 *
	 * @param array $header From _blockHeader().
	 * @return string
	 */
	public function _startBlock( $header ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, PSR2.Methods.MethodDeclaration.Underscore -- Overrides a core method.
		list( $start, $length ) = is_array( $header ) ? $header : array( 0, 0 );
		$row                    = $start > $this->next_line ? $this->gap( $this->next_line, $start - 1 ) : '';
		$this->next_line        = max( $this->next_line, $start + $length );
		return $row;
	}

	/**
	 * A row saying which lines aren't shown.
	 *
	 * @param int $from First line.
	 * @param int $to   Last line.
	 * @return string
	 */
	private function gap( $from, $to ) {
		$text = $from === $to
			/* translators: %d: line number */
			? sprintf( __( 'Line %d unchanged', 'html-page-publisher' ), $from )
			/* translators: 1: first line number, 2: last line number */
			: sprintf( __( 'Lines %1$d–%2$d unchanged', 'html-page-publisher' ), $from, $to );
		return '<tr class="htmlpp-diff-gap"><td colspan="2">' . esc_html( $text ) . "</td></tr>\n";
	}
}
