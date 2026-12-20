<?php
/**
 * AI Content Signals - ai.txt surface
 *
 * Serves an ai.txt file at /ai.txt in Spawning's format (robots.txt syntax,
 * read as a dataset training opt-out), derived from the effective AI Train
 * signal. Opt-in via the settings page.
 *
 * Two specifications share the name. Spawning's (2023) lives at the site root
 * and is the one WooCommerce 11.4's agent readiness check looks for
 * (DeclaredToAgents::files(), 'ai-txt' => '/ai.txt'). The other is an
 * individual IETF draft (draft-car-ai-txt-wellknown-00, June 2026, expired on
 * 14 Dec 2026) at /.well-known/ai.txt with its own key-value syntax: not served.
 *
 * Matched by URL path on parse_request, like the TDMRep manifest, so no
 * rewrite rules are registered or flushed. The path is home-relative: on a
 * site installed under a directory the file answers at /dir/ai.txt, which a
 * reader looking at the host root will not find. A physical ai.txt file wins:
 * the web server serves it and WordPress never sees the request.
 *
 * @package AIContentSignals
 * @since   1.6.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a request URI asks for this site's ai.txt.
 *
 * @since 1.6.0
 *
 * @param string $request_uri Request URI as sent by the client.
 * @return bool
 */
function ayudawp_acs_ai_txt_is_request( $request_uri ) {
	$request_path = ayudawp_acs_url_path( $request_uri );

	if ( false === strpos( $request_path, '/ai.txt' ) ) {
		return false;
	}

	return ayudawp_acs_url_path( home_url( '/ai.txt' ) ) === $request_path;
}

/**
 * The rule ai.txt states, or an empty string when it must not be served.
 *
 * 'disallow' when AI Train is No, 'allow' when it is Yes. Empty when the
 * surface is off, when Visibility serves the file itself, or when AI Train is
 * unspecified (no file says nothing, which is what unspecified means).
 *
 * @since 1.6.0
 *
 * @return string 'disallow', 'allow' or ''.
 */
function ayudawp_acs_ai_txt_rule() {
	$settings = get_option( 'ayudawp_acs_settings', array() );
	if ( ! is_array( $settings ) || 'yes' !== ( $settings['emit_ai_txt'] ?? 'no' ) ) {
		return '';
	}

	if ( ayudawp_acs_piece_is_ceded( 'ai_txt' ) ) {
		return '';
	}

	$signals  = ayudawp_acs_get_effective_signals();
	$ai_train = $signals['ai_train'] ?? '';

	if ( 'no' === $ai_train ) {
		return 'disallow';
	}

	if ( 'yes' === $ai_train ) {
		return 'allow';
	}

	return '';
}

/**
 * Serve ai.txt when its path is requested.
 *
 * @since 1.6.0
 */
function ayudawp_acs_ai_txt_maybe_serve() {
	// Read with wp_strip_all_tags() and not sanitize_text_field(), which deletes
	// every %XX octet (same reason as ayudawp_acs_tdmrep_maybe_serve()).
	$request_uri = ( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) )
		? wp_strip_all_tags( wp_unslash( $_SERVER['REQUEST_URI'] ) )
		: '';

	if ( ! ayudawp_acs_ai_txt_is_request( $request_uri ) ) {
		return;
	}

	$rule = ayudawp_acs_ai_txt_rule();
	if ( '' === $rule ) {
		// Nothing to state: let WordPress handle the request normally.
		return;
	}

	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );

	// Literal lines only: nothing from the request or the database is printed.
	echo "# ai.txt (Spawning format), from AI Content Signals\n";
	echo "User-Agent: *\n";
	if ( 'disallow' === $rule ) {
		echo "Disallow: /\n";
	} else {
		echo "Allow: /\n";
	}
	exit;
}
add_action( 'parse_request', 'ayudawp_acs_ai_txt_maybe_serve' );
