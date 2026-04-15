<?php

/**
 * Minimal WP_Block stub for unit tests.
 * The real WP_Block class is in WordPress core — this stub only exposes
 * the properties our plugin code actually reads.
 */
class WP_Block {

	/** @var array */
	public $context = [];

	/** @var array */
	public $attributes = [];

	/**
	 * @param array $context      Block context (e.g. ['query' => [...]])
	 * @param array $attributes   Block attributes
	 */
	public function __construct( array $context = [], array $attributes = [] ) {
		$this->context    = $context;
		$this->attributes = $attributes;
	}
}
