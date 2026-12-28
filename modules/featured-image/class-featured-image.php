<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Featured_Image {

	public function __construct() {
		add_action( 'init', [ $this, 'register_block' ] );
	}

	public function register_block(): void {
		register_block_type(
			EQL_PLUGIN_DIR . 'build/featured-image',
			[
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	public function render( array $attributes, string $content, \WP_Block $block ): string {
		$post_id = $block->context['postId'] ?? get_the_ID();

		if ( ! $post_id ) {
			return '';
		}

		$thumbnail_id = get_post_thumbnail_id( $post_id );
		if ( ! $thumbnail_id ) {
			return '';
		}

		$class = 'eql-featured-image';
		if ( ! empty( $attributes['className'] ) ) {
			$class .= ' ' . $attributes['className'];
		}

		$bg_img = wp_get_attachment_image(
			$thumbnail_id,
			'eql-card',
			false,
			[
				'class'       => 'eql-featured-image__bg',
				'alt'         => '',
				'aria-hidden' => 'true',
			]
		);

		$fg_img = wp_get_attachment_image(
			$thumbnail_id,
			'eql-card',
			false,
			[
				'class' => 'eql-featured-image__fg',
				'alt'   => get_the_title( $post_id ),
			]
		);

		return sprintf(
			'<figure class="%s">%s%s</figure>',
			esc_attr( $class ),
			$bg_img,
			$fg_img
		);
	}
}
