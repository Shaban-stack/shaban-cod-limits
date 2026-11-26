<?php
/**
 * Rule engine: decides when payment methods are hidden at checkout.
 *
 * @package ShabanCodLimits
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides when the chosen payment methods are hidden at checkout.
 */
class Shaban_COD_Limits_Rules {

	/**
	 * Hook everything up.
	 */
	public function __construct() {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ), 99 );
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'render_notice' ) );
		add_action( 'woocommerce_pay_order_before_submit', array( $this, 'render_notice' ) );
	}

	/**
	 * Remove restricted gateways when the rule matches.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( ! is_array( $gateways ) || empty( $gateways ) ) {
			return $gateways;
		}

		// Leave the admin screens alone (but still run on admin-ajax checkouts).
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}

		$settings = Shaban_COD_Limits_Settings::get();
		if ( 'yes' !== $settings['enabled'] || ! $this->is_blocked( $settings ) ) {
			return $gateways;
		}

		foreach ( $settings['gateways'] as $gateway_id ) {
			unset( $gateways[ $gateway_id ] );
		}

		return $gateways;
	}

	/**
	 * Show a short explanation under the payment methods.
	 */
	public function render_notice() {
		$s = Shaban_COD_Limits_Settings::get();

		if ( 'yes' !== $s['enabled'] || 'yes' !== $s['show_notice'] ) {
			return;
		}
		if ( ! $this->any_gateway_active( $s['gateways'] ) || ! $this->is_blocked( $s ) ) {
			return;
		}

		$message = str_replace( '{limit}', wc_price( $s['limit'] ), $s['notice'] );

		echo '<div class="woocommerce-info scl-cod-notice" role="status">' . wp_kses_post( $message ) . '</div>';
	}

	/**
	 * Does the current cart / order match the rule?
	 *
	 * @param array|null $settings Settings.
	 * @return bool
	 */
	public function is_blocked( $settings = null ) {
		$s       = $settings ? $settings : Shaban_COD_Limits_Settings::get();
		$context = $this->get_context();
		$blocked = false;

		// Nothing happens until the shop owner has entered a limit.
		if ( $context && '' !== $s['limit'] ) {
			$blocked = $this->evaluate( $s, $context );
		}

		/**
		 * Filter the result, e.g. to add your own conditions.
		 *
		 * @param bool       $blocked  Whether the gateways should be hidden.
		 * @param array      $settings Plugin settings.
		 * @param array|null $context  Normalised cart/order data.
		 */
		return (bool) apply_filters( 'shaban_cod_limits_is_blocked', $blocked, $s, $context );
	}

	/**
	 * Apply the saved rule to a normalised context.
	 *
	 * @param array $s   Settings.
	 * @param array $ctx Context (lines, total, subtotal).
	 * @return bool
	 */
	private function evaluate( $s, $ctx ) {
		$limit = (float) $s['limit'];
		$scope = $s['scope'];
		$dec   = wc_get_price_decimals();

		if ( 'all' === $scope ) {
			$amount = ( 'subtotal' === $s['basis'] ) ? $ctx['subtotal'] : $ctx['total'];
			return $this->compare( round( $amount, $dec ), $limit, $s['operator'] );
		}

		$products = $s['products'];
		$cats     = $this->expand_categories( $s['categories'] );

		// Nothing chosen: the rule has nothing to act on.
		if ( empty( $products ) && empty( $cats ) ) {
			return false;
		}

		$amount  = 0.0;
		$matched = false;

		foreach ( $ctx['lines'] as $line ) {
			$hit = $this->line_matches( $line, $products, $cats );

			if ( ( 'include' === $scope && $hit ) || ( 'exclude' === $scope && ! $hit ) ) {
				$matched = true;
				$amount += $line['total'] + ( 'total' === $s['basis'] ? $line['tax'] : 0 );
			}
		}

		if ( ! $matched ) {
			return false;
		}

		// A limit of 0 means "hide whenever a qualifying item is in the cart".
		if ( $limit <= 0 ) {
			return true;
		}

		return $this->compare( round( $amount, $dec ), $limit, $s['operator'] );
	}

	/**
	 * Compare an amount with the limit.
	 *
	 * @param float  $amount   Amount.
	 * @param float  $limit    Limit.
	 * @param string $operator above|at_least.
	 * @return bool
	 */
	private function compare( $amount, $limit, $operator ) {
		return ( 'at_least' === $operator ) ? $amount >= $limit : $amount > $limit;
	}

	/**
	 * Does a cart/order line match the selected products or categories?
	 *
	 * @param array $line     Line data.
	 * @param int[] $products Selected product / variation IDs.
	 * @param int[] $cats     Selected category IDs (incl. children).
	 * @return bool
	 */
	private function line_matches( $line, $products, $cats ) {
		if ( $products ) {
			if ( in_array( $line['product_id'], $products, true ) ) {
				return true;
			}
			if ( $line['variation_id'] && in_array( $line['variation_id'], $products, true ) ) {
				return true;
			}
		}

		if ( $cats && has_term( $cats, 'product_cat', $line['product_id'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Include sub-categories of the selected categories.
	 *
	 * @param int[] $ids Category IDs.
	 * @return int[]
	 */
	private function expand_categories( $ids ) {
		$all = array();

		foreach ( $ids as $id ) {
			$all[]    = (int) $id;
			$children = get_term_children( (int) $id, 'product_cat' );
			if ( ! is_wp_error( $children ) ) {
				$all = array_merge( $all, array_map( 'intval', $children ) );
			}
		}

		return array_values( array_unique( $all ) );
	}

	/**
	 * Build a normalised view of the current cart or the order being paid.
	 *
	 * @return array|null
	 */
	private function get_context() {
		// "Pay for order" page (e.g. retrying an unpaid order).
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
			// Read-only comparison against the order key; nothing is saved from this request.
			$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $order && $order->key_is_valid( $key ) ) {
				return $this->context_from_order( $order );
			}
		}

		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			return $this->context_from_cart( WC()->cart );
		}

		return null;
	}

	/**
	 * Normalise the current cart.
	 *
	 * @param WC_Cart $cart Cart.
	 * @return array
	 */
	private function context_from_cart( $cart ) {
		$lines = array();

		foreach ( $cart->get_cart() as $item ) {
			$lines[] = array(
				'product_id'   => (int) $item['product_id'],
				'variation_id' => (int) $item['variation_id'],
				'total'        => isset( $item['line_total'] ) ? (float) $item['line_total'] : 0.0,
				'tax'          => isset( $item['line_tax'] ) ? (float) $item['line_tax'] : 0.0,
			);
		}

		return array(
			'lines'    => $lines,
			'total'    => (float) $cart->get_total( 'edit' ),
			'subtotal' => (float) $cart->get_cart_contents_total(),
		);
	}

	/**
	 * Normalise the order being paid.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	private function context_from_order( $order ) {
		$lines    = array();
		$subtotal = 0.0;

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$line_total = (float) $item->get_total();
			$subtotal  += $line_total;

			$lines[] = array(
				'product_id'   => (int) $item->get_product_id(),
				'variation_id' => (int) $item->get_variation_id(),
				'total'        => $line_total,
				'tax'          => (float) $item->get_total_tax(),
			);
		}

		return array(
			'lines'    => $lines,
			'total'    => (float) $order->get_total(),
			'subtotal' => $subtotal,
		);
	}

	/**
	 * Is at least one of the restricted gateways enabled in WooCommerce?
	 *
	 * @param string[] $ids Gateway IDs.
	 * @return bool
	 */
	private function any_gateway_active( $ids ) {
		$all = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();

		foreach ( $ids as $id ) {
			if ( isset( $all[ $id ] ) && 'yes' === $all[ $id ]->enabled ) {
				return true;
			}
		}

		return false;
	}
}
