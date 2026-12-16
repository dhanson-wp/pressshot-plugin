<?php
/**
 * Uninstall cleanup. This runs uninstall.php for real, so it deletes every share link and the
 * plugin's settings on the test site. Export the site's database first and import it afterward.
 */
require __DIR__ . '/harness.php';

$shots_before = count(
	get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => PRESSSHOT_SHOT_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	)
);
$folders_before = (int) wp_count_terms( array( 'taxonomy' => 'pressshot_folder', 'hide_empty' => false ) );

$link_id = wp_insert_post(
	array(
		'post_type'   => 'pressshot_link',
		'post_status' => 'publish',
		'post_title'  => 'uninstall test link',
	)
);
update_post_meta( $link_id, '_pressshot_uninstall_probe', '1' );
$trashed_link = wp_insert_post(
	array(
		'post_type'   => 'pressshot_link',
		'post_status' => 'trash',
		'post_title'  => 'uninstall test trashed link',
	)
);
update_option( 'pressshot_share_on_private_site', '1' );
update_option( 'pressshot_rewrite_version', '0.0.0-test' );
set_transient( 'pressshot_vp_pass_ABCDEFGH', array( 'pass' => 'x', 'until' => time() + 60 ), 60 );
update_option( 'pressshot_unrelated_probe', 'keep' );

define( 'WP_UNINSTALL_PLUGIN', 'pressshot/pressshot.php' );
require dirname( __DIR__, 2 ) . '/uninstall.php';

global $wpdb;
$links_left = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", 'pressshot_link' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$check( 'every share link is deleted, trashed ones too', 0 === $links_left );
$check( 'link meta is deleted with the link', '' === get_post_meta( $link_id, '_pressshot_uninstall_probe', true ) );
$check( 'the private-site sharing setting is deleted', false === get_option( 'pressshot_share_on_private_site' ) );
$check( 'the rewrite version is deleted', false === get_option( 'pressshot_rewrite_version' ) );
wp_cache_flush();
$check( 'cached VideoPress passes are deleted', false === get_transient( 'pressshot_vp_pass_ABCDEFGH' ) );
$check( 'shots stay', $shots_before === count(
	get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => PRESSSHOT_SHOT_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	)
) );
$check( 'folders stay', $folders_before === (int) wp_count_terms( array( 'taxonomy' => 'pressshot_folder', 'hide_empty' => false ) ) );
$check( 'other options are untouched', 'keep' === get_option( 'pressshot_unrelated_probe' ) );
delete_option( 'pressshot_unrelated_probe' );
