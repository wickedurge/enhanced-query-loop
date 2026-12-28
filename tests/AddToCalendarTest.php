<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class AddToCalendarTest extends TestCase {

	private EQL_Add_To_Calendar $add_to_calendar;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->add_to_calendar = new EQL_Add_To_Calendar();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	// -------------------------------------------------------------------------
	// serve_ics — bail conditions
	// -------------------------------------------------------------------------

	public function test_serve_ics_returns_404_when_post_not_found(): void {
		Functions\expect( 'get_post' )->once()->with( 123 )->andReturn( null );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'not_found', $result->get_error_code() );
		$this->assertSame( 404, $result->get_error_data()['status'] );
	}

	public function test_serve_ics_returns_404_when_post_not_published(): void {
		$post              = new stdClass();
		$post->post_status = 'draft';

		Functions\expect( 'get_post' )->once()->with( 123 )->andReturn( $post );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'not_found', $result->get_error_code() );
	}

	public function test_serve_ics_returns_404_when_event_date_missing(): void {
		$post              = new stdClass();
		$post->post_status = 'publish';

		Functions\expect( 'get_post' )->once()->andReturn( $post );
		Functions\expect( 'get_post_meta' )->once()->andReturn( '' );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'no_date', $result->get_error_code() );
		$this->assertSame( 404, $result->get_error_data()['status'] );
	}

	public function test_serve_ics_returns_404_when_event_date_is_unparseable(): void {
		$post              = new stdClass();
		$post->post_status = 'publish';

		Functions\expect( 'get_post' )->once()->andReturn( $post );
		Functions\expect( 'get_post_meta' )->once()->andReturn( 'not-a-date' );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'invalid_date', $result->get_error_code() );
		$this->assertSame( 404, $result->get_error_data()['status'] );
	}

	public function test_serve_ics_returns_200_with_calendar_content_type(): void {
		$post              = new stdClass();
		$post->post_status = 'publish';

		Functions\expect( 'get_post' )->once()->andReturn( $post );
		Functions\expect( 'get_post_meta' )->once()->andReturn( '2026-09-15T19:00' );
		Functions\expect( 'get_the_title' )->once()->andReturn( 'Test Event' );
		Functions\expect( 'get_site_url' )->once()->andReturn( 'https://example.com' );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );

		$this->assertInstanceOf( WP_REST_Response::class, $result );
		$this->assertSame( 200, $result->get_status() );
		$this->assertSame(
			'text/calendar; charset=utf-8',
			$result->get_headers()['Content-Type']
		);
		$this->assertSame(
			'no-cache, no-store, must-revalidate',
			$result->get_headers()['Cache-Control']
		);
	}

	public function test_serve_ics_body_contains_summary_and_dtstart(): void {
		$post              = new stdClass();
		$post->post_status = 'publish';

		Functions\expect( 'get_post' )->once()->andReturn( $post );
		Functions\expect( 'get_post_meta' )->once()->andReturn( '2026-09-15T19:00' );
		Functions\expect( 'get_the_title' )->once()->andReturn( 'Test Event' );
		Functions\expect( 'get_site_url' )->once()->andReturn( 'https://example.com' );

		$request = new WP_REST_Request( [ 'id' => '123' ] );
		$result  = $this->add_to_calendar->serve_ics( $request );
		$body    = $result->get_data();

		$this->assertStringContainsString( 'SUMMARY:Test Event', $body );
		$this->assertStringContainsString( 'DTSTART:20260915T190000', $body );
		$this->assertStringContainsString( 'DTSTAMP:', $body );
		$this->assertStringContainsString( 'BEGIN:VCALENDAR', $body );
		$this->assertStringContainsString( 'END:VEVENT', $body );
	}

	// -------------------------------------------------------------------------
	// format_ics_datetime
	// -------------------------------------------------------------------------

	public function test_format_ics_datetime_converts_iso_string(): void {
		$result = $this->add_to_calendar->format_ics_datetime( '2026-09-15T19:00' );
		$this->assertSame( '20260915T190000', $result );
	}

	public function test_format_ics_datetime_returns_null_for_invalid_input(): void {
		$result = $this->add_to_calendar->format_ics_datetime( 'not-a-date' );
		$this->assertNull( $result );
	}

	// -------------------------------------------------------------------------
	// build_ics
	// -------------------------------------------------------------------------

	public function test_build_ics_escapes_special_characters_in_summary(): void {
		$body = $this->add_to_calendar->build_ics( 1, 'Title, With; Specials', '20260915T190000', '1@example.com' );
		$this->assertStringContainsString( 'SUMMARY:Title\\, With\\; Specials', $body );
	}

	public function test_build_ics_uses_crlf_line_endings(): void {
		$body = $this->add_to_calendar->build_ics( 1, 'Event', '20260915T190000', '1@example.com' );
		$this->assertStringContainsString( "\r\n", $body );
	}

	// -------------------------------------------------------------------------
	// maybe_serve_ics_file
	// -------------------------------------------------------------------------

	public function test_maybe_serve_ics_file_bails_when_route_does_not_match(): void {
		$request = new WP_REST_Request( [], '/wp/v2/posts' );
		$result  = new WP_REST_Response( 'data', 200 );

		$out = $this->add_to_calendar->maybe_serve_ics_file( false, $result, $request );

		$this->assertFalse( $out );
	}

	public function test_maybe_serve_ics_file_bails_when_result_is_wp_error(): void {
		$request = new WP_REST_Request( [], '/eql/v1/ics/123' );
		$result  = new WP_Error( 'not_found', 'Not found.', [ 'status' => 404 ] );

		$out = $this->add_to_calendar->maybe_serve_ics_file( false, $result, $request );

		$this->assertFalse( $out );
	}

	public function test_maybe_serve_ics_file_bails_when_status_is_not_200(): void {
		$request = new WP_REST_Request( [], '/eql/v1/ics/123' );
		$result  = new WP_REST_Response( 'data', 201 );

		$out = $this->add_to_calendar->maybe_serve_ics_file( false, $result, $request );

		$this->assertFalse( $out );
	}

	public function test_maybe_serve_ics_file_returns_true_for_matching_200_response(): void {
		$request = new WP_REST_Request( [], '/eql/v1/ics/123' );
		$result  = new WP_REST_Response( 'ICS_CONTENT', 200 );
		$result->header( 'Content-Type', 'text/calendar; charset=utf-8' );

		ob_start();
		$out = $this->add_to_calendar->maybe_serve_ics_file( false, $result, $request );
		ob_end_clean();

		$this->assertTrue( $out );
	}
}
