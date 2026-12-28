<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Expiration {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ], 10, 2 );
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

	private function is_event_post( \WP_Post $post ): bool {
		return has_category( 'event', $post );
	}

	public function add_meta_box( string $post_type, \WP_Post $post ): void {
		if ( 'post' !== $post_type || ! $this->is_event_post( $post ) ) {
			return;
		}

		add_meta_box(
			'eql_expiration_date',
			__( 'Expiration Date', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'side',
			'default'
		);
	}

	public function render_meta_box_html( \WP_Post $post ): void {
		$value = get_post_meta( $post->ID, '_expiration_date', true );
		wp_nonce_field( 'eql_save_expiration', 'eql_expiration_nonce' );
		?>
		<p>
			<label for="eql_expiration_date">
				<?php esc_html_e( 'Hide from query loops after this date:', 'enhanced-query-loop' ); ?>
			</label>
		</p>
		<p>
			<input
				type="date"
				id="eql_expiration_date"
				name="eql_expiration_date"
				value="<?php echo esc_attr( $value ); ?>"
				style="width:100%"
			>
		</p>
		<p class="description">
			<?php esc_html_e( 'Leave blank to never expire. The post stays accessible via its URL.', 'enhanced-query-loop' ); ?>
		</p>
		<?php
	}

	public function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['eql_expiration_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['eql_expiration_nonce'] ) ),
			'eql_save_expiration'
		) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( empty( $_POST['eql_expiration_date'] ) ) {
			delete_post_meta( $post_id, '_expiration_date' );
		} else {
			update_post_meta(
				$post_id,
				'_expiration_date',
				sanitize_text_field( wp_unslash( $_POST['eql_expiration_date'] ) )
			);
		}
	}

	public function filter_expired_posts( array $query_vars, \WP_Block $block, int $page ): array {
		$query_context = $block->context['query'] ?? [];

		if ( empty( $query_context['hideExpired'] ) ) {
			return $query_vars;
		}

		return $this->apply_expiration_filter( $query_vars );
	}

	public function apply_expiration_filter( array $query_vars ): array {
		$expiration_clause = [
			'relation' => 'OR',
			[
				'key'     => '_expiration_date',
				'compare' => 'NOT EXISTS',
			],
			[
				'key'     => '_expiration_date',
				'value'   => date( 'Y-m-d' ),
				'compare' => '>=',
				'type'    => 'DATE',
			],
		];

		if ( ! empty( $query_vars['meta_query'] ) ) {
			$query_vars['meta_query'] = [
				'relation' => 'AND',
				$query_vars['meta_query'],
				$expiration_clause,
			];
		} else {
			$query_vars['meta_query'] = $expiration_clause;
		}

		return $query_vars;
	}
}
