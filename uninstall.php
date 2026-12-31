<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function instant_uc_delete_options() {
	delete_option( 'instant_uc_enabled' );
	delete_option( 'instant_uc_content' );
	delete_transient( 'instant_uc_notice' );
}

if ( is_multisite() ) {
	$instant_uc_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $instant_uc_sites as $instant_uc_site ) {
		switch_to_blog( $instant_uc_site );
		instant_uc_delete_options();
		restore_current_blog();
	}
} else {
	instant_uc_delete_options();
}
