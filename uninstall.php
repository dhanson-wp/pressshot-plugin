<?php
/**
 * Runs when PressShot is deleted from Plugins. Removes the plugin's settings, its share links, and
 * its cached VideoPress passes. Shots stay: they're ordinary Media Library files, and their folders
 * and tags are kept so reinstalling brings the Library back as it was.
 *
 * @package PressShot
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/** Removes PressShot's own data from the current site. */
function pressshot_uninstall_site() {
	global $wpdb;

	delete_option( 'pressshot_share_on_private_site' );
	delete_option( 'pressshot_rewrite_version' );

	// Share links are posts of PressShot's own type; deleting one also deletes its meta.
	do {
		$links = get_posts(
			array(
				'post_type'      => 'pressshot_link',
				'post_status'    => array( 'any', 'trash' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $links as $link_id ) {
			wp_delete_post( $link_id, true );
		}
	} while ( $links );

	// Cached VideoPress playback passes, named pressshot_vp_pass_<guid>. Transients have no wildcard delete.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_pressshot_vp_pass_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_pressshot_vp_pass_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$pressshot_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $pressshot_site_ids as $pressshot_site_id ) {
		switch_to_blog( $pressshot_site_id );
		pressshot_uninstall_site();
		restore_current_blog();
	}
} else {
	pressshot_uninstall_site();
}
