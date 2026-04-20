<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Homepage_Meta {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
	}

	public function register_meta(): void {
		$common = [
			'type'          => 'string',
			'single'        => true,
			'show_in_rest'  => true,
			'auth_callback' => fn() => current_user_can( 'edit_posts' ),
		];

		register_post_meta(
			'post',
			'_eql_homepage_excerpt',
			array_merge( $common, [
				'sanitize_callback' => 'wp_kses_post',
			] )
		);

		register_post_meta(
			'post',
			'_eql_homepage_button_text',
			array_merge( $common, [
				'sanitize_callback' => 'sanitize_text_field',
			] )
		);

		register_post_meta(
			'post',
			'_eql_homepage_button_url',
			array_merge( $common, [
				'sanitize_callback' => 'esc_url_raw',
			] )
		);
	}

	public function add_meta_box(): void {
	}

	public function render_meta_box_html( \WP_Post $post ): void {
	}

	public function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['eql_homepage_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['eql_homepage_nonce'] ) ),
			'eql_save_homepage_meta'
		) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$excerpt     = isset( $_POST['eql_homepage_excerpt'] )
			? wp_kses_post( wp_unslash( $_POST['eql_homepage_excerpt'] ) )
			: '';
		$button_text = isset( $_POST['eql_homepage_button_text'] )
			? sanitize_text_field( wp_unslash( $_POST['eql_homepage_button_text'] ) )
			: '';
		$button_url  = isset( $_POST['eql_homepage_button_url'] )
			? esc_url_raw( wp_unslash( $_POST['eql_homepage_button_url'] ) )
			: '';

		// If URL is set but text is missing, default to "Read More"
		if ( ! empty( $button_url ) && empty( $button_text ) ) {
			$button_text = __( 'Read More', 'enhanced-query-loop' );
		}

		if ( empty( $excerpt ) ) {
			delete_post_meta( $post_id, '_eql_homepage_excerpt' );
		} else {
			update_post_meta( $post_id, '_eql_homepage_excerpt', $excerpt );
		}

		if ( empty( $button_text ) ) {
			delete_post_meta( $post_id, '_eql_homepage_button_text' );
		} else {
			update_post_meta( $post_id, '_eql_homepage_button_text', $button_text );
		}

		if ( empty( $button_url ) ) {
			delete_post_meta( $post_id, '_eql_homepage_button_url' );
		} else {
			update_post_meta( $post_id, '_eql_homepage_button_url', $button_url );
		}
	}

	public function enqueue_scripts( string $hook_suffix ): void {
	}
}
