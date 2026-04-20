<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class HomepageMetaTest extends TestCase {

	private EQL_Homepage_Meta $homepage_meta;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->homepage_meta = new EQL_Homepage_Meta();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	// -------------------------------------------------------------------------
	// Meta registration
	// -------------------------------------------------------------------------

	public function test_register_meta_registers_all_three_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->with( 'post', \Mockery::any(), \Mockery::any() );

		$this->homepage_meta->register_meta();
	}

	public function test_register_meta_registers_correct_field_keys(): void {
		$registered = [];

		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->andReturnUsing( function( $type, $key ) use ( &$registered ) {
				$registered[] = $key;
				return true;
			} );

		$this->homepage_meta->register_meta();

		$this->assertContains( '_eql_homepage_excerpt', $registered );
		$this->assertContains( '_eql_homepage_button_text', $registered );
		$this->assertContains( '_eql_homepage_button_url', $registered );
	}

	public function test_register_meta_sets_show_in_rest_true_for_all_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->with(
				'post',
				\Mockery::any(),
				\Mockery::on( function( $args ) {
					return ! empty( $args['show_in_rest'] );
				} )
			);

		$this->homepage_meta->register_meta();
	}
}
