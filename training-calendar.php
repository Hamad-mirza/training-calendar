<?php
/**
 * Plugin Name:          Training Calendar for WooCommerce
 * Plugin URI:           https://github.com/Hamad-mirza/training-calendar
 * Description:          Schedule one-off and recurring training sessions and show them on a month, week and day calendar. Sessions can optionally link to a WooCommerce product.
 * Version:              1.1.1
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Author:               Muhammad Hamad
 * Author URI:           https://mrhammad.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          training-calendar
 * Domain Path:          /languages
 * WC tested up to:      11.4
 *
 * @package Training_Calendar
 */

defined( 'ABSPATH' ) || exit;

// Another copy (for example one in a "training-calendar-master" folder) is already active.
if ( defined( 'TC_PLUGIN_URL' ) || class_exists( 'TC_CPT', false ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Two copies of Training Calendar are active. Please deactivate the older one.', 'training-calendar' ) . '</p></div>';
		}
	);
	return;
}

define( 'TC_VERSION', '1.1.1' );
define( 'TC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

require_once TC_PLUGIN_PATH . 'includes/class-schedule.php';
require_once TC_PLUGIN_PATH . 'includes/class-cpt.php';
require_once TC_PLUGIN_PATH . 'includes/class-settings.php';
require_once TC_PLUGIN_PATH . 'includes/class-calendar.php';

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'init',
	function () {
		load_plugin_textdomain( 'training-calendar', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	0
);

new TC_CPT();
new TC_Settings();
new TC_Calendar();
