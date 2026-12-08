<?php
/**
 * AI Content Signals - TDMRep surface
 *
 * Serves a W3C TDM Reservation Protocol manifest at
 * /.well-known/tdmrep.json, derived from the global AI Train signal.
 * Opt-in via the settings page.
 *
 * The well-known path is discovered by convention, so nothing needs to
 * reference it. The request is matched by URL path on parse_request, which
 * avoids registering rewrite rules and flushing them.
 *
 * @package AIContentSignals
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The decoded path of a URL or a request URI, without query string or fragment.
 *
 * Cut by hand and not with wp_parse_url(): parse_url() turns bytes of raw UTF-8
 * into underscores (same recipe as native-aeo-pack's canonical_path()). Both
 * sides of a comparison go through here, so a path sent percent-encoded matches
 * one stored as raw UTF-8 in the home URL, and the other way round.
 *
 * @since 1.4.0
 *
 * @param string $url Full URL or request URI.
 * @return string Decoded path without a trailing slash.
 */
function ayudawp_acs_url_path( $url ) {
	$url = (string) $url;

	if ( false !== strpos( $url, '://' ) ) {
		$url = (string) preg_replace( '~^[a-z][a-z0-9+.\-]*://[^/?#]*~i', '', $url );
	}

	$url = substr( $url, 0, strcspn( $url, '?#' ) );

	return untrailingslashit( rawurldecode( $url ) );
}

/**
 * Whether a request URI asks for this site's TDMRep manifest.
 *
 * Matched against the home-relative path so it also works on subdirectory installs.
 *
 * @since 1.4.0
 *
 * @param string $request_uri Request URI as sent by the client.
 * @return bool
 */
function ayudawp_acs_tdmrep_is_request( $request_uri ) {
	$request_path = ayudawp_acs_url_path( $request_uri );

	if ( false === strpos( $request_path, '/.well-known/tdmrep.json' ) ) {
		return false;
	}

	return ayudawp_acs_url_path( home_url( '/.well-known/tdmrep.json' ) ) === $request_path;
}

/**
 * Serve the TDMRep manifest when its well-known path is requested.
 */
function ayudawp_acs_tdmrep_maybe_serve() {
	// Read with wp_strip_all_tags() and not sanitize_text_field(), which deletes
	// every %XX octet: on an install under a directory with non-ASCII characters
	// the path the browser sends would never match.
	$request_uri = ( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) )
		? wp_strip_all_tags( wp_unslash( $_SERVER['REQUEST_URI'] ) )
		: '';

	if ( ! ayudawp_acs_tdmrep_is_request( $request_uri ) ) {
		return;
	}

	$settings = get_option( 'ayudawp_acs_settings', array() );
	if ( 'yes' !== ( $settings['emit_tdmrep'] ?? 'no' ) ) {
		// Surface disabled: let WordPress handle the request normally.
		return;
	}

	// Visibility serves the manifest itself (1.5.0), earlier on the same hook.
	if ( ayudawp_acs_piece_is_ceded( 'tdmrep' ) ) {
		return;
	}

	nocache_headers();

	// wp_send_json() sets the JSON Content-Type, prints the encoded body and exits.
	// Using it (instead of echo wp_json_encode()) keeps output escaping inside core,
	// avoiding a WordPress.Security.EscapeOutput flag. JSON_UNESCAPED_SLASHES keeps
	// the public manifest readable (location: "/" instead of "\/").
	wp_send_json( ayudawp_acs_tdmrep_manifest(), 200, JSON_UNESCAPED_SLASHES );
}
add_action( 'parse_request', 'ayudawp_acs_tdmrep_maybe_serve' );

/**
 * Build the TDMRep manifest from the global signals.
 *
 * tdm-reservation: 1 reserves mining rights (ai-train=no), 0 allows them
 * (ai-train=yes). When AI Train is unspecified, no entry is emitted.
 *
 * @return array TDMRep entries.
 */
function ayudawp_acs_tdmrep_manifest() {
	$signals  = ayudawp_acs_get_effective_signals();
	$ai_train = $signals['ai_train'] ?? '';

	if ( 'no' === $ai_train ) {
		return array(
			array(
				'location'        => '/',
				'tdm-reservation' => 1,
			),
		);
	}

	if ( 'yes' === $ai_train ) {
		return array(
			array(
				'location'        => '/',
				'tdm-reservation' => 0,
			),
		);
	}

	return array();
}
