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
}
