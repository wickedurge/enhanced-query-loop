<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class ExpirationTest extends TestCase {

	private EQL_Expiration $expiration;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_date' )->justReturn( '2026-12-28' );
		$this->expiration = new EQL_Expiration();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_meta_calls_register_post_meta_for_post_type(): void {
		Functions\expect( 'register_post_meta' )
			->once()
			->with( 'post', '_expiration_date', \Mockery::type( 'array' ) );

		$this->expiration->register_meta();
	}

	public function test_register_meta_does_not_register_on_other_types(): void {
		Functions\expect( 'register_post_meta' )
			->once()
			->with( 'post', \Mockery::any(), \Mockery::any() );
		// Only called with 'post' — never 'page' or anything else

		$this->expiration->register_meta();
	}

	public function test_save_meta_updates_post_meta_when_date_submitted(): void {
		$_POST['eql_expiration_nonce'] = 'valid-nonce';
		$_POST['eql_expiration_date']  = '2025-12-31';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'update_post_meta' )
			->once()
			->with( 123, '_expiration_date', '2025-12-31' );
		Functions\expect( 'delete_post_meta' )->never();

		$this->expiration->save_meta( 123 );

		unset( $_POST['eql_expiration_nonce'], $_POST['eql_expiration_date'] );
	}

	public function test_save_meta_deletes_post_meta_when_date_is_empty(): void {
		$_POST['eql_expiration_nonce'] = 'valid-nonce';
		$_POST['eql_expiration_date']  = '';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'delete_post_meta' )
			->once()
			->with( 123, '_expiration_date' );
		Functions\expect( 'update_post_meta' )->never();

		$this->expiration->save_meta( 123 );

		unset( $_POST['eql_expiration_nonce'], $_POST['eql_expiration_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_missing(): void {
		unset( $_POST['eql_expiration_nonce'] );
		$_POST['eql_expiration_date'] = '2025-12-31';

		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->expiration->save_meta( 123 );

		unset( $_POST['eql_expiration_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_invalid(): void {
		$_POST['eql_expiration_nonce'] = 'bad-nonce';
		$_POST['eql_expiration_date']  = '2025-12-31';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( false );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->expiration->save_meta( 123 );

		unset( $_POST['eql_expiration_nonce'], $_POST['eql_expiration_date'] );
	}

	// -------------------------------------------------------------------------
	// Query filter
	// -------------------------------------------------------------------------

	private function make_block( array $query_context ): WP_Block {
		return new WP_Block( [ 'query' => $query_context ] );
	}

	public function test_filter_returns_query_unchanged_when_hide_expired_false(): void {
		$block      = $this->make_block( [ 'hideExpired' => false ] );
		$query_vars = [ 'post_type' => 'post', 'posts_per_page' => 10 ];

		$result = $this->expiration->filter_expired_posts( $query_vars, $block, 1 );

		$this->assertSame( $query_vars, $result );
	}

	public function test_filter_returns_query_unchanged_when_hide_expired_absent(): void {
		$block      = $this->make_block( [] );
		$query_vars = [ 'post_type' => 'post' ];

		$result = $this->expiration->filter_expired_posts( $query_vars, $block, 1 );

		$this->assertSame( $query_vars, $result );
	}

	public function test_filter_adds_meta_query_when_hide_expired_true(): void {
		$block      = $this->make_block( [ 'hideExpired' => true ] );
		$query_vars = [ 'post_type' => 'post' ];

		$result = $this->expiration->filter_expired_posts( $query_vars, $block, 1 );

		$this->assertArrayHasKey( 'meta_query', $result );
		$this->assertNotEmpty( $result['meta_query'] );
	}

	public function test_filter_preserves_other_query_vars(): void {
		$block      = $this->make_block( [ 'hideExpired' => true ] );
		$query_vars = [
			'post_type'      => 'post',
			'posts_per_page' => 6,
			'category_name'  => 'news',
		];

		$result = $this->expiration->filter_expired_posts( $query_vars, $block, 1 );

		$this->assertSame( 'post', $result['post_type'] );
		$this->assertSame( 6, $result['posts_per_page'] );
		$this->assertSame( 'news', $result['category_name'] );
	}

	public function test_filter_merges_with_existing_meta_query(): void {
		$block               = $this->make_block( [ 'hideExpired' => true ] );
		$existing            = [ [ 'key' => 'featured', 'value' => '1', 'compare' => '=' ] ];
		$query_vars          = [ 'post_type' => 'post', 'meta_query' => $existing ];

		$result = $this->expiration->filter_expired_posts( $query_vars, $block, 1 );

		$this->assertSame( 'AND', $result['meta_query']['relation'] );
		$this->assertSame( $existing, $result['meta_query'][0] );
	}

	public function test_apply_expiration_filter_includes_not_exists_clause(): void {
		$result = $this->expiration->apply_expiration_filter( [] );

		$this->assertArrayHasKey( 'meta_query', $result );

		$not_exists_found = false;
		array_walk_recursive(
			$result['meta_query'],
			function ( $value, $key ) use ( &$not_exists_found ) {
				if ( 'compare' === $key && 'NOT EXISTS' === $value ) {
					$not_exists_found = true;
				}
			}
		);
		$this->assertTrue( $not_exists_found, 'meta_query must include a NOT EXISTS clause so posts with no date are always shown' );
	}

	// -------------------------------------------------------------------------
	// Which posts stay listed (today is 2026-12-28)
	// -------------------------------------------------------------------------

	/**
	 * Evaluates the clauses the way WP_Meta_Query does, for the operators used here.
	 */
	private function clause_matches( array $clause, array $meta ): bool {
		if ( isset( $clause['key'] ) ) {
			$exists = array_key_exists( $clause['key'], $meta );
			if ( 'NOT EXISTS' === $clause['compare'] ) {
				return ! $exists;
			}
			$this->assertSame( '>=', $clause['compare'] );
			$this->assertSame( 'DATE', $clause['type'] );
			return $exists && substr( $meta[ $clause['key'] ], 0, 10 ) >= $clause['value'];
		}

		$relation = $clause['relation'];
		unset( $clause['relation'] );
		$results = array_map( fn( $child ) => $this->clause_matches( $child, $meta ), $clause );

		return 'OR' === $relation ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	private function is_listed( array $meta ): bool {
		return $this->clause_matches( $this->expiration->apply_expiration_filter( [] )['meta_query'], $meta );
	}

	/**
	 * @dataProvider provide_listing_cases
	 */
	public function test_which_posts_stay_listed( array $meta, bool $listed ): void {
		$this->assertSame( $listed, $this->is_listed( $meta ) );
	}

	public function provide_listing_cases(): array {
		return [
			'past event, no expiration'           => [ [ '_event_date' => '2026-12-09T19:00' ], false ],
			'upcoming event, no expiration'       => [ [ '_event_date' => '2027-01-13T19:00' ], true ],
			'event today'                         => [ [ '_event_date' => '2026-12-28T19:00' ], true ],
			'no dates'                            => [ [], true ],
			'expiration passed, no event date'    => [ [ '_expiration_date' => '2026-12-27' ], false ],
			'expires today'                       => [ [ '_expiration_date' => '2026-12-28' ], true ],
			'past event kept by later expiration' => [ [ '_event_date' => '2026-12-09T19:00', '_expiration_date' => '2027-01-05' ], true ],
			'upcoming event expired early'        => [ [ '_event_date' => '2027-01-13T19:00', '_expiration_date' => '2026-12-20' ], false ],
		];
	}

	// -------------------------------------------------------------------------
	// Duplicated events
	// -------------------------------------------------------------------------

	public function test_duplicate_hook_is_registered(): void {
		$this->assertNotFalse(
			has_action( 'mtphr_post_duplicator_created', [ $this->expiration, 'clear_dates_on_duplicate' ] )
		);
	}

	public function test_duplicated_event_drops_copied_dates_and_is_listed(): void {
		$dates = [ '_event_date' => '2026-12-09T19:00', '_expiration_date' => '2026-12-10' ];
		$meta  = [ 427 => $dates, 500 => $dates ];

		Functions\when( 'delete_post_meta' )->alias(
			function ( $post_id, $key ) use ( &$meta ) {
				unset( $meta[ $post_id ][ $key ] );
				return true;
			}
		);

		$this->expiration->clear_dates_on_duplicate( 427, 500 );

		$this->assertSame( $dates, $meta[427], 'the original event keeps its dates' );
		$this->assertSame( [], $meta[500] );
		$this->assertFalse( $this->is_listed( $meta[427] ) );
		$this->assertTrue( $this->is_listed( $meta[500] ) );
	}
}
