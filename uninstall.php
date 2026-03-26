<?php
/**
 * AI Content Signals - Uninstall script
 *
 * Cleans up options, transients, and physical robots.txt modifications.
 *
 * @package AIContentSignals
 * @since   1.0.1
 */

// Exit if not called from WordPress uninstall process.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/robots-handler.php';

// Remove Content Signals from physical robots.txt.
ayudawp_acs_remove_from_physical_robots();

// Clean up single site data.
delete_option( 'ayudawp_acs_settings' );
delete_transient( 'ayudawp_acs_robots_cache' );

// Clean up multisite data if applicable.
if ( is_multisite() ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$ayudawp_acs_blog_ids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );

	foreach ( $ayudawp_acs_blog_ids as $ayudawp_acs_blog_id ) {
		switch_to_blog( $ayudawp_acs_blog_id );
		delete_option( 'ayudawp_acs_settings' );
		delete_transient( 'ayudawp_acs_robots_cache' );
		restore_current_blog();
	}
}