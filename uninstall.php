<?php
/**
 * AI Content Signals - Uninstall script
 * Cleans up options, transients, and physical robots.txt modifications
 * @package AIContentSignals
 * @since 1.0.1
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/robots-handler.php';
ayudawp_acs_remove_from_physical_robots();
delete_option('ayudawp_acs_settings');
delete_transient('ayudawp_acs_robots_cache');

if (is_multisite()) {
    global $wpdb;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $blog_ids = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs");

    foreach ($blog_ids as $blog_id) {
        switch_to_blog($blog_id);
        delete_option('ayudawp_acs_settings');
        delete_transient('ayudawp_acs_robots_cache');
        restore_current_blog();
    }
}