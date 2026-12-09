<?php
/**
 * Compatibility smoke test.
 *
 * Run by .github/workflows/compat-check.yml with `wp eval-file`, against a throwaway WordPress site
 * that has the newest WooCommerce and this plugin active. It is not part of the released plugin
 * (the tests folder is listed in .distignore).
 *
 * It stops with a non-zero exit code on the first problem.
 *
 * @package ShabanCodLimits
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slug = 'shaban-cod-limits';
$say  = function ( $message ) {
	echo "ok: {$message}\n";
};
$fail = function ( $message ) {
	fwrite( STDERR, "FAIL: {$message}\n" );
	exit( 1 );
};

// A logged-in administrator for the admin page requests below, and a way to fetch a page.
$admin   = get_user_by( 'login', 'admin' );
$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin->ID )->create( $expires );
$cookies = array(
	AUTH_COOKIE      => wp_generate_auth_cookie( $admin->ID, $expires, 'auth', $token ),
	LOGGED_IN_COOKIE => wp_generate_auth_cookie( $admin->ID, $expires, 'logged_in', $token ),
);
$fetch   = function ( $url, $as_admin = false ) use ( $cookies ) {
	$args = array(
		'timeout'     => 120,
		'redirection' => 0,
	);
	if ( $as_admin ) {
		$args['cookies'] = $cookies;
	}
	$response = wp_remote_get( $url, $args );
	if ( is_wp_error( $response ) ) {
		return array( 0, $response->get_error_message() );
	}
	return array( (int) wp_remote_retrieve_response_code( $response ), (string) wp_remote_retrieve_body( $response ) );
};
$crashed = function ( $body ) {
	return false !== stripos( $body, 'There has been a critical error' ) || false !== stripos( $body, 'Fatal error' ) || false !== stripos( $body, 'Parse error' );
};

if ( ! in_array( $slug . '/' . $slug . '.php', (array) get_option( 'active_plugins', array() ), true ) ) {
	$fail( 'the plugin is not active' );
}

// WooCommerce is loaded.
if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
	$fail( 'WooCommerce did not load' );
}
delete_transient( '_wc_activation_redirect' );
$say( 'plugin active with WooCommerce ' . WC_VERSION . ' on WordPress ' . get_bloginfo( 'version' ) . ' and PHP ' . PHP_VERSION );

// Cash on delivery and bank transfer on, a cart to work with.
update_option(
	'woocommerce_cod_settings',
	array(
		'enabled'            => 'yes',
		'title'              => 'Cash on delivery',
		'enable_for_methods' => array(),
		'enable_for_virtual' => 'yes',
	)
);
update_option(
	'woocommerce_bacs_settings',
	array(
		'enabled' => 'yes',
		'title'   => 'Direct bank transfer',
	)
);
wc_load_cart();
WC()->payment_gateways()->init();

$make_product = function ( $name, $price ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( (string) $price );
	$product->set_status( 'publish' );
	return $product->save();
};
$cheap     = $make_product( 'Cheap product', 50 );
$pricey    = $make_product( 'Pricey product', 150 );
$pricey_b  = $make_product( 'Other pricey product', 150 );
$set_rule  = function ( array $rule ) {
	update_option(
		SHABAN_COD_LIMITS_OPTION,
		Shaban_COD_Limits_Settings::sanitize( array_merge( array( 'enabled' => 'yes', 'gateways' => array( 'cod' ) ), $rule ) )
	);
};
$available = function ( $product_id ) {
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $product_id, 1 );
	WC()->cart->calculate_totals();
	return array_keys( WC()->payment_gateways()->get_available_payment_gateways() );
};
$expect    = function ( $label, $gateway_ids, $cod_should_show ) use ( $say, $fail ) {
	$shown = in_array( 'cod', $gateway_ids, true );
	if ( $shown !== $cod_should_show ) {
		$fail( "{$label}: cash on delivery was " . ( $shown ? 'shown' : 'hidden' ) . ' but should be ' . ( $cod_should_show ? 'shown' : 'hidden' ) . ' (gateways: ' . implode( ', ', $gateway_ids ) . ')' );
	}
	if ( ! in_array( 'bacs', $gateway_ids, true ) ) {
		$fail( "{$label}: bank transfer disappeared as well" );
	}
	$say( $label );
};

// The rule itself, with the newest WooCommerce deciding which gateways are available.
$set_rule( array( 'limit' => '100', 'basis' => 'subtotal', 'scope' => 'all' ) );
$expect( 'whole store: a 50 cart keeps cash on delivery', $available( $cheap ), true );
$expect( 'whole store: a 150 cart hides cash on delivery', $available( $pricey ), false );

$set_rule( array( 'limit' => '100', 'basis' => 'subtotal', 'scope' => 'include', 'products' => array( $pricey ) ) );
$expect( 'selected products: the selected 150 product hides it', $available( $pricey ), false );
$expect( 'selected products: another 150 product does not', $available( $pricey_b ), true );

$set_rule( array( 'enabled' => 'no', 'limit' => '100', 'basis' => 'subtotal', 'scope' => 'all' ) );
$expect( 'rule switched off: a 150 cart keeps cash on delivery', $available( $pricey ), true );

// The plugin's dashboard under WooCommerce opens.
list( $status, $page ) = $fetch( admin_url( 'admin.php?page=shaban-cod-limits' ), true );
if ( 200 !== $status || $crashed( $page ) || false === strpos( $page, 'Shaban COD Limits' ) ) {
	$fail( "the plugin's admin page answered {$status} or looks wrong" );
}
$say( "the plugin's admin page opens" );

// No PHP warnings, notices or deprecations may come from this plugin.
$log_file = getenv( 'COMPAT_DEBUG_LOG' );
$mine     = array();
$others   = 0;
if ( $log_file && is_readable( $log_file ) ) {
	foreach ( file( $log_file ) as $line ) {
		if ( ! preg_match( '/PHP (Warning|Notice|Deprecated|Fatal error|Parse error)|was called incorrectly|is deprecated/i', $line ) ) {
			continue;
		}
		if ( false !== strpos( $line, $slug ) ) {
			$mine[] = trim( $line );
		} else {
			++$others;
		}
	}
}
if ( $mine ) {
	echo "PHP messages that mention this plugin:\n" . implode( "\n", array_slice( $mine, 0, 20 ) ) . "\n";
	$fail( count( $mine ) . ' PHP message(s) mention this plugin' );
}
$say( 'no PHP warnings, notices or deprecations from this plugin' . ( $others ? " ({$others} from WordPress or other plugins, not counted)" : '' ) );

echo "All compatibility checks passed.\n";
