<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Event_Date {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ], 10, 2 );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
		add_filter( 'query_loop_block_query_vars', [ $this, 'filter_sort_by_event_date' ], 10, 3 );
		add_filter( 'posts_join', [ $this, 'add_event_date_join' ], 10, 2 );
		add_filter( 'posts_orderby', [ $this, 'order_by_event_date' ], 10, 2 );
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

	private function is_event_post( \WP_Post $post ): bool {
		return has_category( 'event', $post );
	}

	public function add_meta_box( string $post_type, \WP_Post $post ): void {
		if ( 'post' !== $post_type || ! $this->is_event_post( $post ) ) {
			return;
		}

		add_meta_box(
			'eql_event_date',
			__( 'Event Date', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'side',
			'default'
		);
	}

	public function render_meta_box_html( \WP_Post $post ): void {
		$value = get_post_meta( $post->ID, '_event_date', true );
		wp_nonce_field( 'eql_save_event_date', 'eql_event_date_nonce' );
		?>
		<p>
			<label for="eql_event_date">
				<?php esc_html_e( 'Date and time of the event:', 'enhanced-query-loop' ); ?>
			</label>
		</p>
		<p>
			<input
				type="datetime-local"
				id="eql_event_date"
				name="eql_event_date"
				value="<?php echo esc_attr( $value ); ?>"
				style="width:100%"
			>
		</p>
		<?php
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

	public function filter_sort_by_event_date( array $query_vars, \WP_Block $block, int $page ): array {
		$query_context = $block->context['query'] ?? [];

		if ( empty( $query_context['sortByEventDate'] ) ) {
			return $query_vars;
		}

		$query_vars['eql_sort_by_event_date'] = true;

		return $query_vars;
	}

	public function add_event_date_join( string $join, \WP_Query $query ): string {
		if ( empty( $query->get( 'eql_sort_by_event_date' ) ) ) {
			return $join;
		}

		global $wpdb;

		$join .= " LEFT JOIN {$wpdb->postmeta} AS eql_event_date ON ( {$wpdb->posts}.ID = eql_event_date.post_id AND eql_event_date.meta_key = '_event_date' )";

		return $join;
	}

	public function order_by_event_date( string $orderby, \WP_Query $query ): string {
		if ( empty( $query->get( 'eql_sort_by_event_date' ) ) ) {
			return $orderby;
		}

		return 'eql_event_date.meta_value IS NULL ASC, eql_event_date.meta_value ASC';
	}
}
