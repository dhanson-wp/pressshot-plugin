<?php
/**
 * Share links on a private WordPress.com site: the /s/{token} page and its files open for a live
 * link once the site turns sharing on, signed out, and nothing else does.
 */
require __DIR__ . '/harness.php';

$author = $make_user( 'author' );
$shot   = $make_shot( $author );
$emit   = function ( $response ) {
	ob_start();
	$response->emit( 'GET' );
	return ob_get_clean();
};

// Share pages point at the page's own file addresses, the same for everyone: no REST route, no nonce.
wp_set_current_user( $author );
$link = pressshot_link_create( 'shot', $shot );
set_query_var( 'pressshot_share', $link['token'] );
$html = do_blocks( '<!-- wp:pressshot/share-view /-->' );
$file = pressshot_share_file_url( $link['token'], 'media', $shot );
$check( 'the file address is the share page with ?media=', pressshot_link_url( $link['token'] ) . '?media=' . $shot === $file );
$check( 'a signed-in share page uses the plain file address', false !== strpos( $html, 'src="' . esc_url( $file ) . '"' ) && false === strpos( $html, '_wpnonce' ) && false === strpos( $html, '/wp-json/' ) );
pressshot_link_revoke( 'shot', $shot );

/*
 * WordPress.com's Private setting gates page requests (parse_request, priority 100) and REST for
 * anyone not on the site. Since December 2026 the REST gate refuses a request before it is routed
 * (rest_pre_dispatch, at priority 0 and again at PHP_INT_MAX) as well as at rest_dispatch_request, so
 * no plugin can answer ahead of it. Once the site turns sharing on, a live share link's page and files
 * must get past the page gate, signed out; nothing else may, and REST stays closed. Stand-ins named
 * like WordPress.com's callbacks play the gates here.
 */
if ( ! function_exists( 'Private_Site\\block_rest_request' ) ) {
	eval( 'namespace Private_Site; function parse_request() {} function block_rest_request( $result, $server, $request ) { return new \WP_Error( "private_site", "This site is private.", array( "status" => 403 ) ); } function rest_dispatch_request( $result, $request, $route ) { return null !== $result ? $result : new \WP_Error( "private_site", "This site is private.", array( "status" => 403 ) ); }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stand-in for a host callback.
}
$rest_gates = function ( $on ) {
	$add = $on ? 'add_filter' : 'remove_filter';
	$add( 'rest_pre_dispatch', '\Private_Site\block_rest_request', 0, 3 );
	$add( 'rest_pre_dispatch', '\Private_Site\block_rest_request', PHP_INT_MAX, 3 );
	$add( 'rest_dispatch_request', '\Private_Site\rest_dispatch_request', 10, 3 );
};
add_action( 'parse_request', '\Private_Site\parse_request', 100 );
$rest_gates( true );
$page_gate_on = function () {
	return 100 === has_action( 'parse_request', '\Private_Site\parse_request' );
};
$sharing      = function ( $on ) {
	remove_all_filters( 'pressshot_share_on_private_site' );
	add_filter( 'pressshot_share_on_private_site', $on ? '__return_true' : '__return_false' );
};
$share_wp     = function ( $token, array $extra = array() ) {
	$wp               = new WP();
	$wp->matched_rule = pressshot_share_rule();
	$wp->query_vars   = array_merge( array( 'pressshot_share' => $token ), $extra );
	return $wp;
};
$saved_get    = $_GET;
$saved_post   = $_POST;
$saved_method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
$_GET                      = array();
$_POST                     = array();
$_SERVER['REQUEST_METHOD'] = 'GET';

wp_set_current_user( $author );
$live = pressshot_link_create( 'shot', $shot );
wp_set_current_user( 0 );
$token = $live['token'];
$route = '/pressshot/v1/links/' . $token;

// Off until the site turns it on.
$sharing( false );
$check( 'private site: sharing is off by default', false === (bool) get_option( 'pressshot_share_on_private_site', false ) );
$check( 'private site, sharing off: a live link\'s route gets private_site 403', 403 === $call( 'GET', $route )->get_status() );
$check( 'private site, sharing off: a live link\'s page stays closed', 'closed' === pressshot_private_site_share_request( $share_wp( $token ) ) );
pressshot_private_site_open_share_page( $share_wp( $token ) );
$check( 'private site, sharing off: the page gate stays', $page_gate_on() );

// REST, with sharing on: WordPress.com keeps it closed, and PressShot leaves it that way.
$sharing( true );
$check( 'private site: a live link\'s REST route stays private_site 403', 403 === $call( 'GET', $route )->get_status() );
$check( 'private site: a live link\'s REST media stays private_site 403', 403 === $call( 'GET', $route . '/shots/' . $shot . '/media' )->get_status() );
$check( 'private site: other routes still get private_site 403', 403 === $call( 'GET', '/wp/v2/posts' )->get_status() );

// Files, with sharing on. They open exactly where the page does, and keep their own keys.
$_GET = array( 'media' => (string) $shot );
$check( 'private site: a live link\'s ?media= opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_GET = array( 'media' => (string) $shot, 'size' => 'medium' );
$check( 'private site: ?media= with ?size= opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_GET = array( 'media' => (string) $shot, 'download' => '1' );
$check( 'private site: ?media= with ?download= opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_GET = array( 'poster' => (string) $shot );
$check( 'private site: a live link\'s ?poster= opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_GET = array( 'media' => (string) $shot );
$check( 'private site: an unknown token\'s ?media= stays closed', 'closed' === pressshot_private_site_share_request( $share_wp( str_repeat( 'c', 32 ) ) ) );
$check( 'private site: ?media= with ?feed= is redirected, not opened', 'redirect' === pressshot_private_site_share_request( $share_wp( $token, array( 'feed' => 'rss2' ) ) ) );
$_GET = array( 'media' => (string) $shot, 'size' => 'medium', 'utm_source' => 'chat' );
$check( 'private site: ?media= with an unknown key is redirected, not opened', 'redirect' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$check( 'private site: the plain URL keeps the file and its size', add_query_arg( 'size', 'medium', pressshot_share_file_url( $token, 'media', $shot ) ) === pressshot_private_site_plain_share_url( $token ) );

// The file itself, answered once the gate is past.
$_GET     = array( 'media' => (string) $shot );
$response = pressshot_share_file_response( $share_wp( $token ) );
$check( 'a live link\'s ?media= streams the shot', $response instanceof PressShot_Media_Response && 200 === $response->get_status() && '' !== $emit( $response ) );
$check( 'the file keeps the private headers', 'private, no-store, no-transform' === $response->get_headers()['Cache-Control'] && 'noindex' === $response->get_headers()['X-Robots-Tag'] );
$_GET = array( 'media' => (string) $shot, 'download' => '1' );
$check( '?download=1 adds Content-Disposition', isset( pressshot_share_file_response( $share_wp( $token ) )->get_headers()['Content-Disposition'] ) );
$_GET = array( 'media' => (string) $shot, 'size' => 'medium' );
$check( '?size=medium still serves', 200 === pressshot_share_file_response( $share_wp( $token ) )->get_status() );
$_SERVER['HTTP_RANGE'] = 'bytes=0-3';
$_GET                  = array( 'media' => (string) $shot );
$ranged                = pressshot_share_file_response( $share_wp( $token ) );
unset( $_SERVER['HTTP_RANGE'] );
$check( 'a Range request gets 206 and four bytes', 206 === $ranged->get_status() && 4 === strlen( $emit( $ranged ) ) );
$unavailable = pressshot_link_private_response( pressshot_link_unavailable() )->get_data();
foreach ( array(
	'an unknown token'           => array( str_repeat( 'd', 32 ), array( 'media' => (string) $shot ) ),
	'a shot the link doesn\'t cover' => array( $token, array( 'media' => (string) $make_shot( $author ) ) ),
	'a non-number'               => array( $token, array( 'media' => '1x' ) ),
	'a screenshot\'s ?poster='   => array( $token, array( 'poster' => (string) $shot ) ),
) as $what => $case ) {
	$_GET   = $case[1];
	$answer = pressshot_share_file_response( $share_wp( $case[0] ) );
	$check( "$what is the one 404", 404 === $answer->get_status() && $answer->get_data() === $unavailable );
}
$_GET = array( 'media' => (string) $shot );
$check( 'a page request without ?media= isn\'t a file', null === ( function () use ( $share_wp, $token ) {
	$_GET = array();
	return pressshot_share_file_response( $share_wp( $token ) );
} )() );
$_GET                      = array( 'media' => (string) $shot );
$_SERVER['REQUEST_METHOD'] = 'POST';
$check( 'a POST to a file address isn\'t answered', null === pressshot_share_file_response( $share_wp( $token ) ) );
$_SERVER['REQUEST_METHOD'] = 'GET';
$other_rule               = $share_wp( $token );
$other_rule->matched_rule = pressshot_shots_rule();
$check( '?media= on another URL isn\'t a file', null === pressshot_share_file_response( $other_rule ) );
$_GET = array();

// Pages, with sharing on. Only a plain /s/{token} opens; anything riding along is sent to the plain URL.
$check( 'private site: a plain live link page opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$check( 'private site: an unknown token stays closed', 'closed' === pressshot_private_site_share_request( $share_wp( str_repeat( 'b', 32 ) ) ) );
foreach ( array( 'feed' => 'comments-rss2', 'sitemap' => 'posts', 'p' => '1', 's' => 'x', 'withcomments' => '1' ) as $var => $value ) {
	$check( "private site: a live link with ?$var= is redirected, not opened", 'redirect' === pressshot_private_site_share_request( $share_wp( $token, array( $var => $value ) ) ) );
}
$_GET = array( 'utm_source' => 'chat' );
$check( 'private site: a live link with an unknown query string is redirected, not opened', 'redirect' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_GET = array( 'shot' => (string) $shot );
$check( 'private site: ?shot= alone still opens', 'open' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$check( 'private site: the plain URL keeps ?shot=', add_query_arg( 'shot', $shot, pressshot_link_url( $token ) ) === pressshot_private_site_plain_share_url( $token ) );
$_GET = array( 'shot' => '1', 'feed' => 'rss2' );
$check( 'private site: the plain URL drops everything else', add_query_arg( 'shot', 1, pressshot_link_url( $token ) ) === pressshot_private_site_plain_share_url( $token ) );
$_GET                      = array();
$_SERVER['REQUEST_METHOD'] = 'POST';
$check( 'private site: a POST to a live link page stays closed', 'closed' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST                     = array( 'feed' => 'rss2' );
$check( 'private site: a posted body keeps a live link page closed', 'closed' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$_POST = array();

$other_wp               = $share_wp( $token );
$other_wp->matched_rule = pressshot_shots_rule();
pressshot_private_site_open_share_page( $other_wp );
$check( 'private site: a share token on another URL keeps the page gate', $page_gate_on() );
pressshot_private_site_open_share_page( $share_wp( str_repeat( 'b', 32 ) ) );
$check( 'private site: an unknown token keeps the page gate', $page_gate_on() );
pressshot_private_site_open_share_page( $share_wp( $token ) );
$check( 'private site: a live link\'s /s/ page skips the page gate', ! $page_gate_on() );
$check( 'private site: an opened page is marked for the bare template', ! empty( $GLOBALS['pressshot_private_site_opened'] ) );
$bare = file_get_contents( dirname( __DIR__, 2 ) . '/templates/share-bare.php' );
$check( 'private site: the bare template has no theme header or footer', false === strpos( $bare, 'get_header' ) && false === strpos( $bare, 'get_footer' ) && false === strpos( $bare, 'template-part' ) );
unset( $GLOBALS['pressshot_private_site_opened'] );

wp_set_current_user( $author );
pressshot_link_revoke( 'shot', $shot );
wp_set_current_user( 0 );
add_action( 'parse_request', '\Private_Site\parse_request', 100 );
pressshot_private_site_open_share_page( $share_wp( $token ) );
$check( 'private site: a revoked link\'s page keeps the page gate', $page_gate_on() );
$_GET = array( 'media' => (string) $shot );
$check( 'private site: a revoked link\'s ?media= stays closed', 'closed' === pressshot_private_site_share_request( $share_wp( $token ) ) );
$check( 'a revoked link\'s ?media= is the one 404', 404 === pressshot_share_file_response( $share_wp( $token ) )->get_status() );
$_GET = array();

// A site that isn't private has no gates: its share files and REST routes answer the same way.
remove_action( 'parse_request', '\Private_Site\parse_request', 100 );
$rest_gates( false );
wp_set_current_user( $author );
$public = pressshot_link_create( 'shot', $shot );
wp_set_current_user( 0 );
$_GET = array( 'media' => (string) $shot );
$check( 'public site: a live link\'s ?media= streams', 200 === pressshot_share_file_response( $share_wp( $public['token'] ) )->get_status() );
$check( 'public site: the REST media route still answers', 200 === $call( 'GET', '/pressshot/v1/links/' . $public['token'] . '/shots/' . $shot . '/media' )->get_status() );
$_GET = array();
wp_set_current_user( $author );
pressshot_link_revoke( 'shot', $shot );
wp_set_current_user( 0 );

remove_all_filters( 'pressshot_share_on_private_site' );
$_GET  = $saved_get;
$_POST = $saved_post;
if ( null === $saved_method ) {
	unset( $_SERVER['REQUEST_METHOD'] );
} else {
	$_SERVER['REQUEST_METHOD'] = $saved_method;
}
