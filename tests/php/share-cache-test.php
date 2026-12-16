<?php
/**
 * Share links must stop working the moment they end, so nothing a link answers may be kept by a
 * full-page cache. WordPress.com's Batcache ignores Cache-Control and only stops for batcache_cancel();
 * other page caches look for DONOTCACHEPAGE. A stand-in counts the cancels here.
 */
require __DIR__ . '/harness.php';

if ( ! function_exists( 'batcache_cancel' ) ) {
	eval( 'function batcache_cancel() { $GLOBALS["pressshot_test_batcache_cancels"] = ( $GLOBALS["pressshot_test_batcache_cancels"] ?? 0 ) + 1; }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stand-in for a host function.
}
$cancels = function () {
	return (int) ( $GLOBALS['pressshot_test_batcache_cancels'] ?? 0 );
};

$author = $make_user( 'author' );
$shot   = $make_shot( $author );
wp_set_current_user( $author );
$link = pressshot_link_create( 'shot', $shot );
wp_set_current_user( 0 );
$token = $link['token'];

$share_wp = function ( $token ) {
	$wp               = new WP();
	$wp->matched_rule = pressshot_share_rule();
	$wp->query_vars   = array( 'pressshot_share' => $token );
	return $wp;
};
$saved_get = $_GET;

$before = $cancels();
pressshot_share_skip_page_cache();
$check( 'skipping the page cache cancels Batcache', $before + 1 === $cancels() );
$check( 'skipping the page cache sets DONOTCACHEPAGE', defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE );

$before = $cancels();
$call( 'GET', '/pressshot/v1/links/' . $token );
$check( 'the REST link view cancels Batcache', $cancels() > $before );

$before = $cancels();
$call( 'GET', '/pressshot/v1/links/' . str_repeat( 'q', 32 ) );
$check( 'the REST 404 for an unknown link cancels Batcache', $cancels() > $before );

$before = $cancels();
$_GET   = array( 'media' => (string) $shot );
$file   = pressshot_share_file_response( $share_wp( $token ) );
$check( 'a share file cancels Batcache', 200 === $file->get_status() && $cancels() > $before );

$before = $cancels();
$gone   = pressshot_share_file_response( $share_wp( str_repeat( 'r', 32 ) ) );
$check( 'a share file 404 cancels Batcache', 404 === $gone->get_status() && $cancels() > $before );

// The share page itself cancels in its template_redirect step, which only runs for an /s/ request.
$source = file_get_contents( dirname( __DIR__, 2 ) . '/includes/share-pages.php' );
$check( 'the share page step skips the page cache after nocache_headers()', 1 === preg_match( '/nocache_headers\(\);\s*pressshot_share_skip_page_cache\(\);/', $source ) );

$_GET = $saved_get;
wp_set_current_user( $author );
pressshot_link_revoke( 'shot', $shot );
wp_set_current_user( 0 );
