<?php
/**
 * Settings storage and sanitising.
 *
 * @package ShabanCodLimits
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores, reads and sanitises the plugin settings.
 */
class Shaban_COD_Limits_Settings {

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'     => 'yes',
			'limit'       => '',       // Empty until the shop owner sets it.
			'operator'    => 'above',   // above | at_least.
			'basis'       => 'total',   // total | subtotal.
			'scope'       => 'all',     // all | include | exclude.
			'products'    => array(),
			'categories'  => array(),
			'gateways'    => array( 'cod' ),
			'show_notice' => 'yes',
			'notice'      => "Cash on delivery isn't available for orders above {limit}. Please choose another payment method.",
		);
	}

	/**
	 * Get saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( SHABAN_COD_LIMITS_OPTION, array() );
		$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );

		$s['limit']      = ( '' === $s['limit'] || null === $s['limit'] || ! is_numeric( $s['limit'] ) ) ? '' : (float) $s['limit'];
		$s['products']   = array_values( array_filter( array_map( 'absint', (array) $s['products'] ) ) );
		$s['categories'] = array_values( array_filter( array_map( 'absint', (array) $s['categories'] ) ) );
		$s['gateways']   = array_values( array_filter( array_map( 'strval', (array) $s['gateways'] ) ) );

		return $s;
	}

	/**
	 * Sanitise settings on save.
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$d   = self::defaults();
		$in  = is_array( $input ) ? $input : array();
		$out = array();

		$out['enabled'] = ( isset( $in['enabled'] ) && 'yes' === $in['enabled'] ) ? 'yes' : 'no';

		// An empty limit stays empty (rule not set up yet). 0 is a real value.
		$limit = '';
		if ( isset( $in['limit'] ) && is_scalar( $in['limit'] ) ) {
			$raw = wc_format_decimal( $in['limit'] );
			if ( '' !== $raw && is_numeric( $raw ) ) {
				$limit = (float) min( 999999999, max( 0, (float) $raw ) );
			}
		}
		$out['limit'] = $limit;

		$out['operator'] = ( isset( $in['operator'] ) && in_array( $in['operator'], array( 'above', 'at_least' ), true ) ) ? $in['operator'] : $d['operator'];
		$out['basis']    = ( isset( $in['basis'] ) && in_array( $in['basis'], array( 'total', 'subtotal' ), true ) ) ? $in['basis'] : $d['basis'];
		$out['scope']    = ( isset( $in['scope'] ) && in_array( $in['scope'], array( 'all', 'include', 'exclude' ), true ) ) ? $in['scope'] : $d['scope'];

		$out['products']   = self::ids( $in, 'products' );
		$out['categories'] = self::ids( $in, 'categories' );

		$gateways = array();
		if ( isset( $in['gateways'] ) && is_array( $in['gateways'] ) ) {
			$gateways = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $in['gateways'] ) ) ) );
		}
		$out['gateways'] = $gateways ? $gateways : $d['gateways'];

		$out['show_notice'] = ( isset( $in['show_notice'] ) && 'yes' === $in['show_notice'] ) ? 'yes' : 'no';

		$notice        = isset( $in['notice'] ) && is_scalar( $in['notice'] )
			? wp_kses(
				(string) $in['notice'],
				array(
					'strong' => array(),
					'b'      => array(),
					'em'     => array(),
				)
			)
			: '';
		$notice        = trim( $notice );
		$out['notice'] = '' === $notice ? $d['notice'] : $notice;

		return $out;
	}

	/**
	 * Read a list of IDs from the input.
	 *
	 * @param array  $in  Input.
	 * @param string $key Key.
	 * @return int[]
	 */
	private static function ids( $in, $key ) {
		if ( empty( $in[ $key ] ) || ! is_array( $in[ $key ] ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', array_filter( $in[ $key ], 'is_scalar' ) ) ) ) );
	}
}
