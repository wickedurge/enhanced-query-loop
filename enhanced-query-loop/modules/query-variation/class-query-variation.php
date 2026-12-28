<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Query_Variation {

	public function __construct() {
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_script' ] );
	}

	public function enqueue_editor_script(): void {
		$asset_file = EQL_PLUGIN_DIR . 'build/query-variation/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;

		wp_enqueue_script(
			'eql-query-variation',
			EQL_PLUGIN_URL . 'build/query-variation/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'eql-query-variation', 'enhanced-query-loop' );
	}
}
