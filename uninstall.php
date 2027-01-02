<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function oneswitch_uc_delete_options() {
	delete_option( 'oneswitch_uc_enabled' );
	delete_option( 'oneswitch_uc_content' );
	delete_transient( 'oneswitch_uc_notice' );
}

if ( is_multisite() ) {
	$oneswitch_uc_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $oneswitch_uc_sites as $oneswitch_uc_site ) {
		switch_to_blog( $oneswitch_uc_site );
		oneswitch_uc_delete_options();
		restore_current_blog();
	}
} else {
	oneswitch_uc_delete_options();
}
