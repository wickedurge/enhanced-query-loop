<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows a message when an Enhanced Query Loop finds no posts.
 *
 * In order: the message set in Enhanced Options, then whatever the loop's own
 * No Results block contains, then "No posts found."
 */
class EQL_No_Results {

	private const ALLOWED_HTML = [
		'a'      => [
			'href'   => true,
			'target' => true,
			'rel'    => true,
		],
		'strong' => [],
		'em'     => [],
		'br'     => [],
	];

	// A No Results block that holds nothing but empty paragraphs.
	private const BLANK_NO_RESULTS = '#<div class="[^"]*\bwp-block-query-no-results\b[^"]*"[^>]*>(?:\s|<p[^>]*>\s*</p>)*</div>#';

	public function __construct() {
		add_filter( 'render_block_core/query-no-results', [ $this, 'replace_no_results_block' ], 10, 3 );
		add_filter( 'render_block_core/query', [ $this, 'add_missing_message' ], 10, 2 );
	}

	/**
	 * Core renders this block only when the query is empty, so any content here
	 * means there are no posts.
	 */
	public function replace_no_results_block( string $content, array $parsed_block, \WP_Block $block ): string {
		$message = $this->get_message( $block->context['query'] ?? [] );

		return '' === $content || '' === $message ? $content : $this->render_message( $message );
	}

	/**
	 * Covers loops whose No Results block is blank or was removed.
	 */
	public function add_missing_message( string $content, array $parsed_block ): string {
		$attributes = $parsed_block['attrs'] ?? [];

		if (
			'enhanced-query-loop' !== ( $attributes['namespace'] ?? '' )
			|| false !== strpos( $content, 'wp-block-post-template' )
			|| false !== strpos( $content, 'eql-no-results' )
		) {
			return $content;
		}

		$message = $this->get_message( $attributes['query'] ?? [] );
		$html    = $this->render_message( '' !== $message ? $message : __( 'No posts found.', 'enhanced-query-loop' ) );

		$replaced = preg_replace_callback( self::BLANK_NO_RESULTS, fn() => $html, $content, 1, $count );
		if ( $count ) {
			return $replaced;
		}

		$wrapper_end = strrpos( $content, '</' );
		if ( false === $wrapper_end || false !== strpos( $content, 'wp-block-query-no-results' ) ) {
			return $content;
		}

		return substr_replace( $content, $html, $wrapper_end, 0 );
	}

	private function get_message( array $query ): string {
		$message = $query['noResultsMessage'] ?? '';

		return is_string( $message ) ? trim( $message ) : '';
	}

	private function render_message( string $message ): string {
		return '<div class="wp-block-query-no-results eql-no-results"><p>' . nl2br( wp_kses( $message, self::ALLOWED_HTML ) ) . '</p></div>';
	}
}
