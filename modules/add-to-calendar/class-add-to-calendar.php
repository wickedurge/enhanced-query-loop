<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Add_To_Calendar {

	public function __construct() {
		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_filter( 'rest_pre_serve_request', [ $this, 'maybe_serve_ics_file' ], 10, 3 );
	}

	public function register_block(): void {
		register_block_type(
			EQL_PLUGIN_DIR . 'build/add-to-calendar',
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

		$event_date = get_post_meta( $post_id, '_event_date', true );
		if ( empty( $event_date ) ) {
			return '';
		}

		$href = rest_url( 'eql/v1/ics/' . $post_id );

		return sprintf(
			'<div class="wp-block-button eql-add-to-calendar"><a class="wp-block-button__link" href="%s">%s</a></div>',
			esc_url( $href ),
			esc_html__( 'Add to Calendar', 'enhanced-query-loop' )
		);
	}

	public function register_rest_routes(): void {
		register_rest_route(
			'eql/v1',
			'/ics/(?P<id>\d+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'serve_ics' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'id' => [
						'required'          => true,
						'validate_callback' => fn( $v ) => is_numeric( $v ),
						'sanitize_callback' => 'absint',
					],
				],
			]
		);
	}

	public function serve_ics( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post || 'publish' !== $post->post_status ) {
			return new \WP_Error( 'not_found', 'Event not found.', [ 'status' => 404 ] );
		}

		$event_date = get_post_meta( $post_id, '_event_date', true );
		if ( empty( $event_date ) ) {
			return new \WP_Error( 'no_date', 'This post has no event date.', [ 'status' => 404 ] );
		}

		$dtstart = $this->format_ics_datetime( $event_date );
		if ( null === $dtstart ) {
			return new \WP_Error( 'invalid_date', 'The event date could not be parsed.', [ 'status' => 404 ] );
		}

		$uid  = $post_id . '@' . parse_url( get_site_url(), PHP_URL_HOST );
		$body = $this->build_ics( $post_id, get_the_title( $post_id ), $dtstart, $uid );

		$response = new \WP_REST_Response( $body, 200 );
		$response->header( 'Content-Type', 'text/calendar; charset=utf-8' );
		$response->header( 'Content-Disposition', 'attachment; filename="event.ics"' );
		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );

		return $response;
	}

	public function maybe_serve_ics_file( bool $served, $result, \WP_REST_Request $request ): bool {
		if ( strpos( $request->get_route(), '/eql/v1/ics/' ) !== 0 ) {
			return $served;
		}
		if ( ! ( $result instanceof \WP_REST_Response ) || 200 !== $result->get_status() ) {
			return $served;
		}

		foreach ( $result->get_headers() as $name => $value ) {
			header( "$name: $value" );
		}
		echo $result->get_data();

		return true;
	}

	public function format_ics_datetime( string $value ): ?string {
		$dt = date_create( $value );
		if ( ! $dt ) {
			return null;
		}
		return $dt->format( 'Ymd\THis' );
	}

	public function build_ics( int $post_id, string $title, string $dtstart, string $uid ): string {
		$summary  = strtr( $title, [
			'\\'  => '\\\\',
			';'   => '\\;',
			','   => '\\,',
			"\n"  => '\\n',
			"\r"  => '',
		] );
		$dtstamp = gmdate( 'Ymd\THis\Z' );

		return implode( "\r\n", [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Enhanced Query Loop//EN',
			'BEGIN:VEVENT',
			"UID:$uid",
			"DTSTAMP:$dtstamp",
			"SUMMARY:$summary",
			"DTSTART:$dtstart",
			'END:VEVENT',
			'END:VCALENDAR',
			'',
		] );
	}
}
