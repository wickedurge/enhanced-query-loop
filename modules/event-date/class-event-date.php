<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Event_Date {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
	}

	public function register_meta(): void {
		register_post_meta(
			'post',
			'_event_date',
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			]
		);
	}

	public function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['eql_event_date_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['eql_event_date_nonce'] ) ),
			'eql_save_event_date'
		) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( empty( $_POST['eql_event_date'] ) ) {
			delete_post_meta( $post_id, '_event_date' );
		} else {
			update_post_meta(
				$post_id,
				'_event_date',
				sanitize_text_field( wp_unslash( $_POST['eql_event_date'] ) )
			);
		}
	}
}
