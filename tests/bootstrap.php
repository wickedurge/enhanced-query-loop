<?php

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/class-wp-block.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 3 ) . '/' );
}

require_once dirname( __DIR__ ) . '/modules/expiration/class-expiration.php';
require_once dirname( __DIR__ ) . '/modules/query-variation/class-query-variation.php';
require_once dirname( __DIR__ ) . '/modules/homepage-meta/class-homepage-meta.php';
