<?php
/**
 * AI Content Signals - HTTP header surface
 *
 * Sends an X-Robots-Tag response header with AI opt-out directives
 * (noai, noimageai) on the front-end when AI training is blocked, and, since
 * 1.4.0, Bing's page-level AI preferences as X-Robots-Tag headers prefixed with
 * "Bingbot:". Each one is opt-in via its own setting.
 *
 * Hooked on template_redirect so the main query is already resolved and the
 * per-entry override is applied consistently with the HTML meta tag. This
 * hook does not run for REST or robots.txt requests, so those are never
 * touched.
 *
 * @package AIContentSignals
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Send the X-Robots-Tag headers with AI opt-out directives.
 */
function ayudawp_acs_send_ai_headers() {
	$settings = get_option( 'ayudawp_acs_settings', array() );

	// A piece Visibility takes care of (1.5.0) is left to it: it sends the same
	// headers, and sending them twice would only repeat them.
	$robots = 'yes' === ( $settings['emit_http_headers'] ?? 'no' ) && ! ayudawp_acs_piece_is_ceded( 'noai' );
	$bing   = 'yes' === ( $settings['emit_bing_preferences'] ?? 'no' ) && ! ayudawp_acs_piece_is_ceded( 'bing' );

	if ( ! $robots && ! $bing ) {
		return;
	}

	// Front-end content responses only.
	if ( is_robots() || is_feed() || is_404() ) {
		return;
	}

	if ( headers_sent() ) {
		return;
	}

	$context = is_singular() ? array( 'post_id' => get_queried_object_id() ) : array();
	$signals = ayudawp_acs_get_effective_signals( $context );

	// Every header is appended (second argument false), never replacing an
	// existing X-Robots-Tag, e.g. from an SEO plugin.
	if ( $robots ) {
		$directives = ayudawp_acs_signals_to_directives( $signals );

		if ( ! empty( $directives ) ) {
			header( 'X-Robots-Tag: ' . implode( ', ', $directives ), false );
		}
	}

	if ( $bing ) {
		// One header per preference, with the "Bingbot:" prefix that scopes it to
		// that crawler, exactly as in Microsoft's examples.
		foreach ( ayudawp_acs_signals_to_bing_directives( $signals ) as $directive ) {
			header( 'X-Robots-Tag: Bingbot: ' . $directive, false );
		}
	}
}
add_action( 'template_redirect', 'ayudawp_acs_send_ai_headers' );
