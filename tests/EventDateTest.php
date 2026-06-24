<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class EventDateTest extends TestCase {

	private EQL_Event_Date $event_date;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->event_date = new EQL_Event_Date();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_meta_calls_register_post_meta_for_post_type(): void {
		Functions\expect( 'register_post_meta' )
			->once()
			->with( 'post', '_event_date', \Mockery::type( 'array' ) );

		$this->event_date->register_meta();
	}

	public function test_save_meta_updates_post_meta_when_date_submitted(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'update_post_meta' )
			->once()
			->with( 123, '_event_date', '2026-09-15T19:00' );
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	public function test_save_meta_deletes_post_meta_when_date_is_empty(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'delete_post_meta' )
			->once()
			->with( 123, '_event_date' );
		Functions\expect( 'update_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_missing(): void {
		unset( $_POST['eql_event_date_nonce'] );
		$_POST['eql_event_date'] = '2026-09-15T19:00';

		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_invalid(): void {
		$_POST['eql_event_date_nonce'] = 'bad-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( false );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	/**
	 * @runInSeparateProcess
	 */
	public function test_save_meta_does_nothing_during_autosave(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		if ( ! defined( 'DOING_AUTOSAVE' ) ) {
			define( 'DOING_AUTOSAVE', true );
		}

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}
}
