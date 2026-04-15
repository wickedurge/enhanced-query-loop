<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Expiration {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
		add_filter( 'query_loop_block_query_vars', [ $this, 'filter_expired_posts' ], 10, 3 );
	}

	public function register_meta(): void {
		register_post_meta(
			'post',
			'_expiration_date',
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			]
		);
	}

	public function add_meta_box(): void {}

	public function render_meta_box_html( \WP_Post $post ): void {}

	public function save_meta( int $post_id ): void {}

	public function filter_expired_posts( array $query_vars, \WP_Block $block, int $page ): array {
		return $query_vars;
	}

	public function apply_expiration_filter( array $query_vars ): array {
		return $query_vars;
	}
}
