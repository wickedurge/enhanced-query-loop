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

	public function test_register_meta_registers_all_four_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 4 )
			->with( 'post', \Mockery::any(), \Mockery::any() );

		$this->homepage_meta->register_meta();
		$this->addToAssertionCount( 1 );
	}

	public function test_register_meta_registers_correct_field_keys(): void {
		$registered = [];

		Functions\expect( 'register_post_meta' )
			->times( 4 )
			->andReturnUsing( function( $type, $key ) use ( &$registered ) {
				$registered[] = $key;
				return true;
			} );

		$this->homepage_meta->register_meta();

		$this->assertContains( '_eql_homepage_excerpt', $registered );
		$this->assertContains( '_eql_homepage_button_text', $registered );
		$this->assertContains( '_eql_homepage_button_url', $registered );
		$this->assertContains( '_eql_blur_disabled', $registered );
	}

	public function test_register_meta_sets_show_in_rest_true_for_all_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 4 )
			->with(
				'post',
				\Mockery::any(),
				\Mockery::on( function( $args ) {
					return ! empty( $args['show_in_rest'] );
				} )
			);

		$this->homepage_meta->register_meta();
		$this->addToAssertionCount( 1 );
	}

	// -------------------------------------------------------------------------
	// Save meta — bail conditions
	// -------------------------------------------------------------------------

	public function test_save_meta_bails_when_nonce_missing(): void {
		unset( $_POST['eql_homepage_nonce'] );

		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->homepage_meta->save_meta( 1 );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_bails_when_nonce_invalid(): void {
		$_POST['eql_homepage_nonce'] = 'bad-nonce';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( false );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'] );
		$this->addToAssertionCount( 1 );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_save_meta_bails_on_autosave(): void {
		$_POST['eql_homepage_nonce'] = 'valid-nonce';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		define( 'DOING_AUTOSAVE', true );

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'] );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_bails_when_no_capability(): void {
		$_POST['eql_homepage_nonce'] = 'valid-nonce';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( false );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'] );
		$this->addToAssertionCount( 1 );
	}

	// -------------------------------------------------------------------------
	// Save meta — field storage
	// -------------------------------------------------------------------------

	public function test_save_meta_deletes_all_fields_when_all_empty(): void {
		$_POST['eql_homepage_nonce']       = 'valid-nonce';
		$_POST['eql_homepage_excerpt']     = '';
		$_POST['eql_homepage_button_text'] = '';
		$_POST['eql_homepage_button_url']  = '';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
		Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
		Functions\expect( 'delete_post_meta' )->times( 4 );
		Functions\expect( 'update_post_meta' )->never();

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
		       $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_saves_all_three_fields_when_all_set(): void {
		$_POST['eql_homepage_nonce']       = 'valid-nonce';
		$_POST['eql_homepage_excerpt']     = '<p>Great article.</p>';
		$_POST['eql_homepage_button_text'] = 'Learn More';
		$_POST['eql_homepage_button_url']  = 'https://example.com';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
		Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_homepage_excerpt', '<p>Great article.</p>' );
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_homepage_button_text', 'Learn More' );
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_homepage_button_url', 'https://example.com' );
		Functions\expect( 'delete_post_meta' )
			->once()->with( 1, '_eql_blur_disabled' );

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
		       $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_sets_button_text_to_read_more_when_url_set_but_text_empty(): void {
		$_POST['eql_homepage_nonce']       = 'valid-nonce';
		$_POST['eql_homepage_excerpt']     = '';
		$_POST['eql_homepage_button_text'] = '';
		$_POST['eql_homepage_button_url']  = 'https://example.com';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
		Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
		Functions\expect( '__' )->andReturnFirstArg();
		Functions\expect( 'delete_post_meta' )
			->once()->with( 1, '_eql_homepage_excerpt' );
		Functions\expect( 'delete_post_meta' )
			->once()->with( 1, '_eql_blur_disabled' );
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_homepage_button_text', 'Read More' );
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_homepage_button_url', 'https://example.com' );

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
		       $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_saves_blur_disabled_when_checkbox_checked(): void {
		$_POST['eql_homepage_nonce']       = 'valid-nonce';
		$_POST['eql_homepage_excerpt']     = '';
		$_POST['eql_homepage_button_text'] = '';
		$_POST['eql_homepage_button_url']  = '';
		$_POST['eql_blur_disabled']        = '1';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
		Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
		Functions\expect( 'delete_post_meta' )->times( 3 );
		Functions\expect( 'update_post_meta' )
			->once()->with( 1, '_eql_blur_disabled', true );

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
		       $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'],
		       $_POST['eql_blur_disabled'] );
		$this->addToAssertionCount( 1 );
	}

	public function test_save_meta_deletes_blur_disabled_when_checkbox_unchecked(): void {
		// Other three fields set so they trigger update_post_meta (not delete),
		// leaving _eql_blur_disabled as the only delete_post_meta call.
		$_POST['eql_homepage_nonce']       = 'valid-nonce';
		$_POST['eql_homepage_excerpt']     = '<p>Content</p>';
		$_POST['eql_homepage_button_text'] = 'Click';
		$_POST['eql_homepage_button_url']  = 'https://example.com';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
		Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
		Functions\expect( 'delete_post_meta' )
			->once()->with( 1, '_eql_blur_disabled' );
		Functions\expect( 'update_post_meta' )->times( 3 );

		$this->homepage_meta->save_meta( 1 );

		unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
		       $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
		$this->addToAssertionCount( 1 );
	}

	// -------------------------------------------------------------------------
	// Meta box registration
	// -------------------------------------------------------------------------

	public function test_add_meta_box_registers_with_correct_args(): void {
		Functions\expect( '__' )->andReturnFirstArg();
		Functions\expect( 'add_meta_box' )
			->once()
			->with(
				'eql_homepage_meta',
				\Mockery::type( 'string' ),
				\Mockery::any(),
				'post',
				'normal',
				'default'
			);

		$this->homepage_meta->add_meta_box();
		$this->addToAssertionCount( 1 );
	}

	// -------------------------------------------------------------------------
	// Script enqueue
	// -------------------------------------------------------------------------

	public function test_enqueue_scripts_enqueues_on_post_edit_screen(): void {
		$screen = new \stdClass();
		$screen->post_type = 'post';
		Functions\expect( 'get_current_screen' )->once()->andReturn( $screen );
		Functions\expect( 'wp_enqueue_script' )
			->once()
			->with(
				'eql-homepage-meta-validation',
				\Mockery::any(),
				[],
				\Mockery::any(),
				true
			);

		$this->homepage_meta->enqueue_scripts( 'post.php' );
		$this->addToAssertionCount( 1 );
	}

	public function test_enqueue_scripts_enqueues_on_new_post_screen(): void {
		$screen = new \stdClass();
		$screen->post_type = 'post';
		Functions\expect( 'get_current_screen' )->once()->andReturn( $screen );
		Functions\expect( 'wp_enqueue_script' )
			->once()
			->with( 'eql-homepage-meta-validation', \Mockery::any(), \Mockery::any(), \Mockery::any(), \Mockery::any() );

		$this->homepage_meta->enqueue_scripts( 'post-new.php' );
		$this->addToAssertionCount( 1 );
	}

	public function test_enqueue_scripts_does_not_enqueue_on_other_screens(): void {
		Functions\expect( 'wp_enqueue_script' )->never();

		$this->homepage_meta->enqueue_scripts( 'edit.php' );
		$this->addToAssertionCount( 1 );
	}

	public function test_enqueue_scripts_does_not_enqueue_on_page_edit_screen(): void {
		$screen = new \stdClass();
		$screen->post_type = 'page';
		Functions\expect( 'get_current_screen' )->once()->andReturn( $screen );
		Functions\expect( 'wp_enqueue_script' )->never();

		$this->homepage_meta->enqueue_scripts( 'post.php' );
		$this->addToAssertionCount( 1 );
	}
}
