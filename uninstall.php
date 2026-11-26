<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package ShabanCodLimits
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$shaban_cod_limits_option = 'shaban_cod_limits_settings';

if ( is_multisite() ) {
	$shaban_cod_limits_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $shaban_cod_limits_sites as $shaban_cod_limits_site_id ) {
		switch_to_blog( $shaban_cod_limits_site_id );
		delete_option( $shaban_cod_limits_option );
		restore_current_blog();
	}
} else {
	delete_option( $shaban_cod_limits_option );
}
