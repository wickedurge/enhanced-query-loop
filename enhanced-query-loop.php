<?php
/**
 * Plugin Name:       Enhanced Query Loop
 * Description:       Extends the WordPress Query Loop block with additional filtering capabilities including post expiration and homepage meta fields.
 * Version:           1.1.0
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       enhanced-query-loop
 * Requires at least: 6.1
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EQL_PLUGIN_FILE', __FILE__ );
define( 'EQL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EQL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EQL_VERSION', '1.1.0' );

require_once EQL_PLUGIN_DIR . 'modules/expiration/class-expiration.php';
require_once EQL_PLUGIN_DIR . 'modules/query-variation/class-query-variation.php';
require_once EQL_PLUGIN_DIR . 'modules/homepage-meta/class-homepage-meta.php';
require_once EQL_PLUGIN_DIR . 'modules/event-date/class-event-date.php';
require_once EQL_PLUGIN_DIR . 'modules/add-to-calendar/class-add-to-calendar.php';
require_once EQL_PLUGIN_DIR . 'modules/no-results/class-no-results.php';

add_action( 'plugins_loaded', function () {
	new EQL_Expiration();
	new EQL_Query_Variation();
	new EQL_Homepage_Meta();
	new EQL_Event_Date();
	new EQL_Add_To_Calendar();
	new EQL_No_Results();
} );
