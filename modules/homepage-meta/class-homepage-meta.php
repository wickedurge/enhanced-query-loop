<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Homepage_Meta {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'init', [ $this, 'register_block' ] );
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

		register_post_meta(
			'post',
			'_eql_blur_disabled',
			array_merge( $common, [
				'type' => 'boolean',
			] )
		);
	}

	/**
	 * Registers the homepage meta display block.
	 */
	public function register_block(): void {
		register_block_type(
			EQL_PLUGIN_DIR . 'build/homepage-meta-display',
			[
				'render_callback' => [ $this, 'render_homepage_meta_display' ],
			]
		);
	}

	/**
	 * Renders the homepage meta display block on the frontend.
	 *
	 * @param array     $attributes Block attributes.
	 * @param string    $content    Block content.
	 * @param \WP_Block $block      Block instance.
	 *
	 * @return string
	 */
	public function render_homepage_meta_display( array $attributes, string $content, \WP_Block $block ): string {
		$post_id = $block->context['postId'] ?? get_the_ID();

		if ( ! $post_id ) {
			return '';
		}

		$excerpt     = get_post_meta( $post_id, '_eql_homepage_excerpt', true );
		$button_text = get_post_meta( $post_id, '_eql_homepage_button_text', true );
		$button_url  = get_post_meta( $post_id, '_eql_homepage_button_url', true );

		if ( empty( $excerpt ) && empty( $button_text ) ) {
			return '';
		}

		$class_name = 'eql-homepage-meta-display';
		if ( ! empty( $attributes['className'] ) ) {
			$class_name .= ' ' . $attributes['className'];
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class_name ); ?>">
			<?php if ( ! empty( $excerpt ) ) : ?>
				<div class="eql-homepage-excerpt">
					<?php echo wp_kses_post( $excerpt ); ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $button_url ) && ! empty( $button_text ) ) : ?>
				<div class="wp-block-button eql-homepage-button">
					<a class="wp-block-button__link" href="<?php echo esc_url( $button_url ); ?>">
						<?php echo esc_html( $button_text ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public function add_meta_box(): void {
		add_meta_box(
			'eql_homepage_meta',
			__( 'Homepage Display', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'normal',
			'default'
		);
	}

	public function render_meta_box_html( \WP_Post $post ): void {
		$excerpt        = get_post_meta( $post->ID, '_eql_homepage_excerpt', true );
		$button_text    = get_post_meta( $post->ID, '_eql_homepage_button_text', true );
		$button_url     = get_post_meta( $post->ID, '_eql_homepage_button_url', true );
		$blur_disabled  = get_post_meta( $post->ID, '_eql_blur_disabled', true );

		wp_nonce_field( 'eql_save_homepage_meta', 'eql_homepage_nonce' );
		?>
		<p>
			<label for="eql_homepage_excerpt">
				<strong><?php esc_html_e( 'Homepage Excerpt', 'enhanced-query-loop' ); ?></strong>
			</label>
		</p>
		<p class="description">
			<?php esc_html_e( 'Optional. Used in place of the standard excerpt on the homepage.', 'enhanced-query-loop' ); ?>
		</p>
		<?php
		wp_editor(
			$excerpt ?: '',
			'eql_homepage_excerpt',
			[
				'media_buttons' => false,
				'textarea_name' => 'eql_homepage_excerpt',
				'textarea_rows' => 6,
				'tinymce'       => [
					'toolbar1' => 'bold,italic,underline,separator,link,unlink,separator,undo,redo',
					'toolbar2' => '',
				],
				'quicktags'     => [ 'buttons' => 'strong,em,link,ul,ol,li,close' ],
			]
		);
		?>
		<p style="margin-top:1em;">
			<label for="eql_homepage_button_text">
				<strong><?php esc_html_e( 'Button Text', 'enhanced-query-loop' ); ?></strong>
			</label><br>
			<input
				type="text"
				id="eql_homepage_button_text"
				name="eql_homepage_button_text"
				value="<?php echo esc_attr( $button_text ); ?>"
				style="width:100%;margin-top:.25em;"
			>
			<span class="description">
				<?php esc_html_e( 'Optional. If set, a button URL must also be provided.', 'enhanced-query-loop' ); ?>
			</span>
		</p>
		<p>
			<label for="eql_homepage_button_url">
				<strong><?php esc_html_e( 'Button URL', 'enhanced-query-loop' ); ?></strong>
			</label><br>
			<input
				type="url"
				id="eql_homepage_button_url"
				name="eql_homepage_button_url"
				value="<?php echo esc_attr( $button_url ); ?>"
				style="width:100%;margin-top:.25em;"
				<?php echo empty( $button_text ) ? 'disabled="disabled"' : ''; ?>
			>
			<span class="description">
				<?php esc_html_e( 'Required when Button Text is set.', 'enhanced-query-loop' ); ?>
			</span>
		</p>
		<p style="margin-top:1em;">
			<label for="eql_blur_disabled">
				<input
					type="checkbox"
					id="eql_blur_disabled"
					name="eql_blur_disabled"
					value="1"
					<?php checked( $blur_disabled ); ?>
				>
				<?php esc_html_e( 'Disable background blur', 'enhanced-query-loop' ); ?>
			</label>
		</p>
		<?php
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

		if ( empty( $_POST['eql_blur_disabled'] ) ) {
			delete_post_meta( $post_id, '_eql_blur_disabled' );
		} else {
			update_post_meta( $post_id, '_eql_blur_disabled', true );
		}
	}

	public function enqueue_scripts( string $hook_suffix ): void {
		if ( $hook_suffix !== 'post.php' && $hook_suffix !== 'post-new.php' ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || $screen->post_type !== 'post' ) {
			return;
		}

		wp_enqueue_script(
			'eql-homepage-meta-validation',
			EQL_PLUGIN_URL . 'modules/homepage-meta/js/validation.js',
			[],
			EQL_VERSION,
			true
		);
	}
}
