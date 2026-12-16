<?php
/**
 * Share links on a private WordPress.com site.
 *
 * A WordPress.com site set to Private turns away anyone who isn't on the site, before PressShot's
 * share page runs: the page request gets the "You need to be logged in" screen. A share link is meant
 * for people outside the site, so a site can choose to let a live link (and only a live link) through
 * to the /s/{token} page and its files (?media= and ?poster=, see share-pages.php).
 *
 * REST stays closed. WordPress.com refuses a visitor's REST request on a private site before it is
 * routed (rest_pre_dispatch, at the first and the last priority), so the anonymous link routes under
 * /pressshot/v1/links/{token} can't be opened there, and share pages don't use them.
 *
 * This is off until the site turns it on (see pressshot_private_site_sharing_enabled()), because a
 * site set to Private has said nothing on it is public.
 *
 * What gets through is kept to the link itself:
 *
 * - The page gate is skipped only for a plain GET or HEAD of /s/{token}, with nothing in the query
 *   string but the share page's own keys (?shot=, and ?media=, ?poster=, ?size=, ?download= for its
 *   files). WordPress lets a query string add query variables to any URL, and everything after the
 *   gate would act on them: ?feed=comments-rss2 would print the site's comments and ?sitemap= would
 *   list its pages. A live link with anything extra is redirected to the plain URL.
 * - The page is drawn without the theme's header and footer, which would show the site's menu.
 * - The REST gate is never touched.
 *
 * An unknown, revoked, or expired token still meets the site's gate, and everything else on the site
 * stays private. WordPress.com still shows the site name as "Private Site" to visitors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** WordPress.com's page gate (parse_request, priority 100). */
const PRESSSHOT_PRIVATE_SITE_PAGE_GATE = '\Private_Site\parse_request';

/**
 * Whether this site lets share links open while it is set to Private. Off by default. Turn it on with
 * the pressshot_share_on_private_site option (wp option update pressshot_share_on_private_site 1)
 * or the filter of the same name.
 */
function pressshot_private_site_sharing_enabled() {
	return (bool) apply_filters( 'pressshot_share_on_private_site', (bool) get_option( 'pressshot_share_on_private_site', false ) );
}

/** The priority a gate callback is hooked at, whichever way its name was spelled when it was added, or false. */
function pressshot_private_site_gate_priority( $hook, $callback ) {
	foreach ( array( $callback, ltrim( $callback, '\\' ) ) as $name ) {
		$priority = has_filter( $hook, $name );
		if ( false !== $priority ) {
			return $priority;
		}
	}
	return false;
}

/** Remove a gate callback, whichever way its name was spelled when it was added. True when one was removed. */
function pressshot_private_site_remove_gate( $hook, $callback, $priority ) {
	$removed = false;
	foreach ( array( $callback, ltrim( $callback, '\\' ) ) as $name ) {
		$removed = remove_filter( $hook, $name, $priority ) || $removed;
	}
	return $removed;
}

/**
 * What to do with a page request on a private site:
 *
 * - 'open':     a plain GET or HEAD of a live link's /s/{token} page or one of its files. Skip the gate.
 * - 'redirect': a live link's page with extra query variables or query string. Send it to the plain URL.
 * - 'closed':   anything else. Leave the gate alone.
 *
 * The query isn't built yet at parse_request, so this reads the parsed request directly.
 */
function pressshot_private_site_share_request( $wp ) {
	if ( ! $wp instanceof WP || pressshot_share_rule() !== $wp->matched_rule || ! pressshot_private_site_sharing_enabled() ) {
		return 'closed';
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only checks that nothing was posted.
		return 'closed';
	}
	$token = isset( $wp->query_vars['pressshot_share'] ) ? $wp->query_vars['pressshot_share'] : '';
	if ( ! pressshot_link_resolve( $token ) ) {
		return 'closed';
	}
	$extra_vars  = array_diff( array_keys( $wp->query_vars ), array( 'pressshot_share' ) );
	$extra_query = array_diff( array_keys( $_GET ), pressshot_share_query_keys() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the names are read.
	return $extra_vars || $extra_query ? 'redirect' : 'open';
}

/** A live link's plain address: /s/{token}, keeping a valid ?shot=, or the file it asked for. */
function pressshot_private_site_plain_share_url( $token ) {
	$file = pressshot_share_file_request();
	if ( $file ) {
		$url = pressshot_share_file_url( $token, $file['kind'], ctype_digit( $file['shot'] ) ? (int) $file['shot'] : 0 );
		$args = array(
			'size'     => $file['size'],
			'download' => $file['download'],
		);
		return add_query_arg( array_filter( $args ), $url );
	}
	$url  = pressshot_link_url( $token );
	$shot = pressshot_share_requested_shot();
	return $shot ? add_query_arg( 'shot', $shot, $url ) : $url;
}

/** Page requests: runs just before WordPress.com's gate and acts on pressshot_private_site_share_request(). */
function pressshot_private_site_open_share_page( $wp ) {
	if ( false === pressshot_private_site_gate_priority( 'parse_request', PRESSSHOT_PRIVATE_SITE_PAGE_GATE ) ) {
		return;
	}
	$state = pressshot_private_site_share_request( $wp );
	if ( 'redirect' === $state ) {
		nocache_headers();
		pressshot_share_skip_page_cache();
		wp_safe_redirect( pressshot_private_site_plain_share_url( $wp->query_vars['pressshot_share'] ), 302, 'PressShot' );
		exit;
	}
	if ( 'open' === $state && pressshot_private_site_remove_gate( 'parse_request', PRESSSHOT_PRIVATE_SITE_PAGE_GATE, 100 ) ) {
		$GLOBALS['pressshot_private_site_opened'] = true;
	}
}
add_action( 'parse_request', 'pressshot_private_site_open_share_page', 99 );

/**
 * A share page let through the gate is drawn on its own, without the theme's header, footer, or
 * sidebars: on a private site those would show the menu and anything else the theme lists.
 */
add_filter(
	'template_include',
	function ( $template ) {
		return ! empty( $GLOBALS['pressshot_private_site_opened'] ) && pressshot_share_is_request()
			? __DIR__ . '/../templates/share-bare.php'
			: $template;
	},
	100
);
