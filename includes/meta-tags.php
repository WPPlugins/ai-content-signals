<?php
/**
 * AI Content Signals - HTML meta tag surface
 *
 * Adds the AI opt-out directives (noai, noimageai) to the robots meta tag on the
 * front-end when the user has reserved AI training rights, and, since 1.4.0,
 * Bing's page-level AI preferences in Bingbot meta tags. Each one is opt-in via
 * its own setting. Reuses the shared resolver so the per-entry override is
 * honored on singular views.
 *
 * Since 1.5.0 noai and noimageai go into the robots meta tag WordPress prints
 * (the `wp_robots` filter, 5.7+), so the page has a single robots tag and
 * whoever has the last word on it (Visibility, an SEO plugin) sees them. The
 * tag of its own that this plugin printed until 1.4.0 is kept only where no
 * `wp_robots` call reaches the filter: WordPress before 5.7, or a plugin that
 * prints its own robots tag and removes every `wp_robots` filter, as Rank Math
 * (includes/frontend/class-head.php:83 in 1.0.283) and All in One SEO
 * (app/Common/Meta/Robots.php:82 in 5.0.6.2) do.
 *
 * @package AIContentSignals
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The context the shared resolver needs for the page being rendered.
 *
 * @since 1.5.0
 *
 * @return array
 */
function ayudawp_acs_page_context() {
	return is_singular() ? array( 'post_id' => get_queried_object_id() ) : array();
}

/**
 * The directives this plugin adds to the robots meta tag of this page.
 *
 * None with the setting off, inside feeds, or while Visibility takes care of
 * noai (1.5.0): it adds the same ones through the same filter, and with AI
 * training "yes" it adds none, which this plugin must then not contradict.
 *
 * @since 1.5.0
 *
 * @return array<int,string> e.g. array( 'noai', 'noimageai' ).
 */
function ayudawp_acs_meta_robots_directives() {
	$settings = get_option( 'ayudawp_acs_settings', array() );

	if ( 'yes' !== ( $settings['emit_meta_tags'] ?? 'no' ) || is_feed() || ayudawp_acs_piece_is_ceded( 'noai' ) ) {
		return array();
	}

	return ayudawp_acs_signals_to_directives( ayudawp_acs_get_effective_signals( ayudawp_acs_page_context() ) );
}

/**
 * Where noai and noimageai went on this page, so they go out once.
 *
 * '' (not yet), 'core' (added to the tag WordPress prints) or 'own' (this
 * plugin's own tag). Pass a value to set it; pass '' to start over (tests).
 *
 * @since 1.5.0
 *
 * @param string|null $route New value, or null to read.
 * @return string
 */
function ayudawp_acs_meta_robots_route( $route = null ) {
	static $current = '';

	if ( null !== $route ) {
		$current = (string) $route;
	}

	return $current;
}

/**
 * Add noai and noimageai to the robots meta tag WordPress prints in wp_head.
 *
 * Only while wp_head runs, the surface this plugin has always used: wp_robots()
 * also runs on the login and embed screens.
 *
 * @since 1.5.0
 *
 * @param mixed $robots Directives gathered so far.
 * @return mixed
 */
function ayudawp_acs_filter_wp_robots( $robots ) {
	if ( ! is_array( $robots ) || ! doing_action( 'wp_head' ) || 'own' === ayudawp_acs_meta_robots_route() ) {
		return $robots;
	}

	$directives = ayudawp_acs_meta_robots_directives();
	if ( empty( $directives ) ) {
		return $robots;
	}

	foreach ( $directives as $directive ) {
		$robots[ $directive ] = true;
	}

	ayudawp_acs_meta_robots_route( 'core' );

	return $robots;
}
add_filter( 'wp_robots', 'ayudawp_acs_filter_wp_robots', 100 );

/**
 * Output the AI meta tags in wp_head.
 *
 * Runs at priority 1 after core's wp_robots(), which is hooked at the same
 * priority and registered before any plugin loads (wp-includes/default-filters.php),
 * so by now the filter above has had its chance.
 */
function ayudawp_acs_output_meta_tags() {
	// Never inside feeds.
	if ( is_feed() ) {
		return;
	}

	if ( '' === ayudawp_acs_meta_robots_route() ) {
		$directives = ayudawp_acs_meta_robots_directives();

		if ( ! empty( $directives ) ) {
			echo '<meta name="robots" content="' . esc_attr( implode( ', ', $directives ) ) . '" />' . "\n";
			ayudawp_acs_meta_robots_route( 'own' );
		}
	}

	$settings = get_option( 'ayudawp_acs_settings', array() );

	// Visibility sends the same Bingbot tags when it takes care of them (1.5.0).
	if ( 'yes' !== ( $settings['emit_bing_preferences'] ?? 'no' ) || ayudawp_acs_piece_is_ceded( 'bing' ) ) {
		return;
	}

	// One tag per preference, as Microsoft documents them: its help page never
	// shows the two combined in a single content attribute.
	foreach ( ayudawp_acs_signals_to_bing_directives( ayudawp_acs_get_effective_signals( ayudawp_acs_page_context() ) ) as $directive ) {
		echo '<meta name="Bingbot" content="' . esc_attr( $directive ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'ayudawp_acs_output_meta_tags', 1 );
