<?php
/**
 * Plugin Name:       Shaban COD Limits
 * Description:       Hide Cash on delivery (or any payment method) above a set order value, for the whole store or only for selected products and categories. Managed from a simple dashboard under WooCommerce.
 * Version:           1.0.1
 * Author:            Shaban
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shaban-cod-limits
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 11.3
 *
 * @package ShabanCodLimits
 */

defined( 'ABSPATH' ) || exit;

define( 'SHABAN_COD_LIMITS_VERSION', '1.0.1' );
define( 'SHABAN_COD_LIMITS_FILE', __FILE__ );
define( 'SHABAN_COD_LIMITS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHABAN_COD_LIMITS_URL', plugin_dir_url( __FILE__ ) );
define( 'SHABAN_COD_LIMITS_OPTION', 'shaban_cod_limits_settings' );

/**
 * Declare compatibility with WooCommerce HPOS and the block-based checkout.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SHABAN_COD_LIMITS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SHABAN_COD_LIMITS_FILE, true );
		}
	}
);

/**
 * Save default settings on first activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		require_once SHABAN_COD_LIMITS_PATH . 'includes/class-shaban-cod-limits-settings.php';
		if ( false === get_option( SHABAN_COD_LIMITS_OPTION, false ) ) {
			add_option( SHABAN_COD_LIMITS_OPTION, Shaban_COD_Limits_Settings::defaults() );
		}
	}
);

/**
 * Tell the admin that WooCommerce is required.
 */
function shaban_cod_limits_missing_wc_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Shaban COD Limits needs WooCommerce to be installed and active.', 'shaban-cod-limits' );
	echo '</p></div>';
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', 'shaban_cod_limits_missing_wc_notice' );
			return;
		}

		require_once SHABAN_COD_LIMITS_PATH . 'includes/class-shaban-cod-limits-settings.php';
		require_once SHABAN_COD_LIMITS_PATH . 'includes/class-shaban-cod-limits-rules.php';
		new Shaban_COD_Limits_Rules();

		if ( is_admin() ) {
			require_once SHABAN_COD_LIMITS_PATH . 'includes/class-shaban-cod-limits-admin.php';
			require_once SHABAN_COD_LIMITS_PATH . 'includes/class-shaban-cod-limits-support.php';
			new Shaban_COD_Limits_Admin();
			new Shaban_COD_Limits_Support();
		}
	},
	20
);
