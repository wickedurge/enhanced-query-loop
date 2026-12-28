<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class NoResultsTest extends TestCase {

	private const BLANK  = '<div class="wp-block-query-no-results"><p class="wp-block-paragraph"></p></div>';
	private const FILLED = '<div class="wp-block-query-no-results"><p>Back in spring.</p></div>';
	private const POSTS  = '<ul class="wp-block-post-template"><li>Film</li></ul>';

	private EQL_No_Results $no_results;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_kses' )->alias( fn( $html, $allowed ) => strip_tags( $html, array_keys( $allowed ) ) );
		$this->no_results = new EQL_No_Results();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Runs both filters in the order WordPress does: inner block, then the loop.
	 */
	private function render( string $inner, array $query = [], string $namespace = 'enhanced-query-loop' ): string {
		if ( false !== strpos( $inner, 'wp-block-query-no-results' ) ) {
			$inner = $this->no_results->replace_no_results_block( $inner, [], new WP_Block( [ 'query' => $query ] ) );
		}

		return $this->no_results->add_missing_message(
			'<div class="wp-block-query">' . $inner . '</div>',
			[ 'attrs' => [ 'namespace' => $namespace, 'query' => $query ] ]
		);
	}

	/**
	 * @dataProvider provide_empty_loops
	 */
	public function test_empty_loop_shows_one_message( string $inner, array $query, string $expected ): void {
		$html = $this->render( $inner, $query );

		$this->assertSame( 1, substr_count( $html, 'wp-block-query-no-results' ) );
		$this->assertStringContainsString( "<p>$expected</p></div></div>", $html );
	}

	public function provide_empty_loops(): array {
		$custom = [ 'noResultsMessage' => 'Next season <a href="/join">soon</a>' ];

		return [
			'custom, blank block'          => [ self::BLANK, $custom, $custom['noResultsMessage'] ],
			'custom, block removed'        => [ '', $custom, $custom['noResultsMessage'] ],
			'custom wins over the block'   => [ self::FILLED, $custom, $custom['noResultsMessage'] ],
			'no setting, blank block'      => [ self::BLANK, [], 'No posts found.' ],
			'no setting, block removed'    => [ '', [], 'No posts found.' ],
			'whitespace counts as not set' => [ self::BLANK, [ 'noResultsMessage' => '  ' ], 'No posts found.' ],
			'no setting keeps the block'   => [ self::FILLED, [], 'Back in spring.' ],
			'dollar signs are literal'     => [ self::BLANK, [ 'noResultsMessage' => 'Free, not $10' ], 'Free, not $10' ],
		];
	}

	public function test_unsafe_html_is_removed(): void {
		$html = $this->render( self::BLANK, [ 'noResultsMessage' => 'Hi<script>x</script>' ] );

		$this->assertStringNotContainsString( '<script', $html );
	}

	public function test_loop_with_posts_is_unchanged(): void {
		$this->assertSame(
			'<div class="wp-block-query">' . self::POSTS . '</div>',
			$this->render( self::POSTS, [ 'noResultsMessage' => 'Soon' ] )
		);
	}

	public function test_other_query_loops_are_unchanged(): void {
		$this->assertSame( '<div class="wp-block-query">' . self::BLANK . '</div>', $this->render( self::BLANK, [], '' ) );
	}
}
