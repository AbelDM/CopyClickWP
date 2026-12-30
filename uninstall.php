<?php
/**
 * Rutina de desinstalación segura de CopyClickWP.
 *
 * Elimina las opciones y transients creados por el plugin al desinstalarlo
 * desde el panel de WordPress.
 *
 * @package CopyClickWP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Elimina los datos de CopyClickWP para el sitio actual.
 *
 * @return void
 */
function ccwp_uninstall_cleanup_site() {
	delete_option( 'ccwp_settings' );
	delete_transient( 'ccwp_update_data' );
}

if ( is_multisite() ) {
	$ccwp_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $ccwp_site_ids as $ccwp_site_id ) {
		switch_to_blog( (int) $ccwp_site_id );
		ccwp_uninstall_cleanup_site();
		restore_current_blog();
	}

	delete_site_transient( 'ccwp_update_data' );
} else {
	ccwp_uninstall_cleanup_site();
}
