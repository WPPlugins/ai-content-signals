<?php
/**
 * AI Content Signals - HTML meta tag surface
 *
 * Outputs a robots meta tag with AI opt-out directives (noai, noimageai)
 * on the front-end when the user has reserved AI training rights. Opt-in
 * via the settings page. Reuses the shared resolver so the per-entry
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
 * Output the robots meta tag with AI opt-out directives in wp_head.
 */
function ayudawp_acs_output_meta_tags() {
	$settings = get_option( 'ayudawp_acs_settings', array() );

	if ( 'yes' !== ( $settings['emit_meta_tags'] ?? 'no' ) ) {
		return;
	}

	// Never inside feeds.
	if ( is_feed() ) {
		return;
	}

	$context    = is_singular() ? array( 'post_id' => get_queried_object_id() ) : array();
	$signals    = ayudawp_acs_get_effective_signals( $context );
	$directives = ayudawp_acs_signals_to_directives( $signals );

	if ( empty( $directives ) ) {
		return;
	}

	echo '<meta name="robots" content="' . esc_attr( implode( ', ', $directives ) ) . '" />' . "\n";
}
add_action( 'wp_head', 'ayudawp_acs_output_meta_tags', 1 );
