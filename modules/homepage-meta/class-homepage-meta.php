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
	}

	public function enqueue_scripts( string $hook_suffix ): void {
	}
}
