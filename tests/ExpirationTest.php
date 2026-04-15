<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class ExpirationTest extends TestCase {

	private EQL_Expiration $expiration;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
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
}
