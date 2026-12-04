<?php
/**
 * AI Content Signals - HTML meta tag surface
 *
 * Outputs a robots meta tag with AI opt-out directives (noai, noimageai)
 * on the front-end when the user has reserved AI training rights, and, since
 * 1.4.0, Bing's page-level AI preferences in Bingbot meta tags. Each one is
 * opt-in via its own setting. Reuses the shared resolver so the per-entry
 * override is honored on singular views.
 *
 * @package AIContentSignals
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output the AI meta tags in wp_head.
 */
function ayudawp_acs_output_meta_tags() {
	$settings = get_option( 'ayudawp_acs_settings', array() );

	$robots = 'yes' === ( $settings['emit_meta_tags'] ?? 'no' );
	$bing   = 'yes' === ( $settings['emit_bing_preferences'] ?? 'no' );

	if ( ! $robots && ! $bing ) {
		return;
	}

	// Never inside feeds.
	if ( is_feed() ) {
		return;
	}

	$context = is_singular() ? array( 'post_id' => get_queried_object_id() ) : array();
	$signals = ayudawp_acs_get_effective_signals( $context );

	if ( $robots ) {
		$directives = ayudawp_acs_signals_to_directives( $signals );

		if ( ! empty( $directives ) ) {
			echo '<meta name="robots" content="' . esc_attr( implode( ', ', $directives ) ) . '" />' . "\n";
		}
	}

	if ( $bing ) {
		// One tag per preference, as Microsoft documents them: its help page never
		// shows the two combined in a single content attribute.
		foreach ( ayudawp_acs_signals_to_bing_directives( $signals ) as $directive ) {
			echo '<meta name="Bingbot" content="' . esc_attr( $directive ) . '" />' . "\n";
		}
	}
}
add_action( 'wp_head', 'ayudawp_acs_output_meta_tags', 1 );
