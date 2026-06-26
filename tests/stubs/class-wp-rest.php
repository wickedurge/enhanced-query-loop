<?php

class WP_Error {
	private string $code;
	private string $message;
	private array  $data;

	public function __construct( string $code, string $message = '', array $data = [] ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	public function get_error_code(): string  { return $this->code; }
	public function get_error_message(): string { return $this->message; }
	public function get_error_data(): array    { return $this->data; }
}

class WP_REST_Request {
	private array $params;
	private string $route;

	public function __construct( array $params = [], string $route = '' ) {
		$this->params = $params;
		$this->route  = $route;
	}

	public function get_param( string $key ) {
		return $this->params[ $key ] ?? null;
	}

	public function get_route(): string {
		return $this->route;
	}
}

class WP_REST_Response {
	private $data;
	private int   $status;
	private array $headers = [];

	public function __construct( $data = null, int $status = 200 ) {
		$this->data   = $data;
		$this->status = $status;
	}

	public function header( string $name, string $value ): void {
		$this->headers[ $name ] = $value;
	}

	public function get_data()          { return $this->data; }
	public function get_status(): int   { return $this->status; }
	public function get_headers(): array { return $this->headers; }
}
