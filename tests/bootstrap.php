<?php

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/class-wp-block.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 3 ) . '/' );
}

if ( ! defined( 'EQL_PLUGIN_URL' ) ) {
	define( 'EQL_PLUGIN_URL', 'http://example.com/wp-content/plugins/enhanced-query-loop/' );
}

if ( ! defined( 'EQL_VERSION' ) ) {
	define( 'EQL_VERSION', '1.0.0' );
}

require_once dirname( __DIR__ ) . '/modules/expiration/class-expiration.php';
require_once dirname( __DIR__ ) . '/modules/query-variation/class-query-variation.php';
require_once dirname( __DIR__ ) . '/modules/homepage-meta/class-homepage-meta.php';
require_once dirname( __DIR__ ) . '/modules/event-date/class-event-date.php';
require_once __DIR__ . '/stubs/class-wp-rest.php';
require_once dirname( __DIR__ ) . '/modules/add-to-calendar/class-add-to-calendar.php';
require_once dirname( __DIR__ ) . '/modules/no-results/class-no-results.php';
