<?php
/**
 * Uninstall script for Preparing Pets Core plugin
 * 
 * This file is executed when the plugin is deleted via WordPress admin.
 * It removes all plugin data including options, database tables, and scheduled events.
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.15
 * @author Preparing Pets
 */

// Prevent direct access
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Prevent execution if not uninstalling this specific plugin
if (WP_UNINSTALL_PLUGIN !== 'preparing-pets-core/preparing-pets-core.php') {
    exit;
}

/**
 * Remove all plugin options
 */
function preparing_pets_core_remove_options() {
    // Identity Management options
    delete_option('prep_ppc_identity_enabled');
    delete_option('prep_ppc_identity_allow_anonymous_rest');
    delete_option('prep_ppc_identity_http_only_cookie');
    delete_option('prep_ppc_identity_retention_days');
    delete_option('prep_ppc_identity_event_retention_days');
    delete_option('prep_ppc_identity_excluded_urls');
    delete_option('prep_ppc_identity_hash_pepper');
    
    // Core feature options
    delete_option('preparing_pets_core_identity_track_page_views');
    delete_option('preparing_pets_core_identity_auto_link_users');
    delete_option('preparing_pets_core_colors_enabled');
    
    // CSS Injection options
    delete_option('preparing_pets_core_css_injection_frontend_enabled');
    delete_option('preparing_pets_core_css_injection_frontend_css');
    delete_option('preparing_pets_core_css_injection_frontend_minify');
    delete_option('preparing_pets_core_css_injection_admin_enabled');
    delete_option('preparing_pets_core_css_injection_admin_css');
    delete_option('preparing_pets_core_css_injection_admin_minify');
    
    // Migration system options
    delete_option('prep_ppc_migration_version');
    delete_option('prep_ppc_migration_history');
    
    // Any other plugin-specific options
    global $wpdb;
    $wpdb->query(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'prep_ppc_%' OR option_name LIKE 'preparing_pets_core_%'"
    );
}

/**
 * Remove all plugin database tables
 */
function preparing_pets_core_remove_tables() {
    global $wpdb;
    
    // Identity Management tables
    $tables = [
        $wpdb->prefix . 'prep_ppc_anon_identities',
        $wpdb->prefix . 'prep_ppc_anon_traits',
        $wpdb->prefix . 'prep_ppc_anon_events',
        $wpdb->prefix . 'prep_ppc_migration_history'
    ];
    
    foreach ($tables as $table) {
        $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }
}

/**
 * Remove scheduled events
 */
function preparing_pets_core_remove_scheduled_events() {
    // Remove identity cleanup scheduled event
    wp_clear_scheduled_hook('prep_ppc_identity_cleanup');

    // Remove non-JS auto purge event
    wp_clear_scheduled_hook('prep_ppc_identity_purge_non_js');

    // Remove any other plugin-specific scheduled events
    wp_clear_scheduled_hook('preparing_pets_core_cleanup');
}

/**
 * Remove transients and cached data
 */
function preparing_pets_core_remove_transients() {
    global $wpdb;
    
    // Remove all plugin-specific transients
    $wpdb->query(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_prep_ppc_%' OR option_name LIKE '_transient_timeout_prep_ppc_%'"
    );
    $wpdb->query(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_preparing_pets_core_%' OR option_name LIKE '_transient_timeout_preparing_pets_core_%'"
    );
}

/**
 * Clean up user meta (if any plugin-specific user meta exists)
 */
function preparing_pets_core_remove_user_meta() {
    global $wpdb;
    
    // Remove any plugin-specific user meta
    $wpdb->query(
        "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'prep_ppc_%' OR meta_key LIKE 'preparing_pets_core_%'"
    );
}

/**
 * Clean up post meta (if any plugin-specific post meta exists)
 */
function preparing_pets_core_remove_post_meta() {
    global $wpdb;
    
    // Remove any plugin-specific post meta
    $wpdb->query(
        "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE 'prep_ppc_%' OR meta_key LIKE 'preparing_pets_core_%'"
    );
}

/**
 * Handle multisite cleanup
 */
function preparing_pets_core_handle_multisite_cleanup() {
    if (is_multisite()) {
        $sites = get_sites(['number' => 0]);
        foreach ($sites as $site) {
            switch_to_blog((int)$site->blog_id);
            preparing_pets_core_remove_options();
            preparing_pets_core_remove_tables();
            preparing_pets_core_remove_transients();
            preparing_pets_core_remove_user_meta();
            preparing_pets_core_remove_post_meta();
            restore_current_blog();
        }
    } else {
        preparing_pets_core_remove_options();
        preparing_pets_core_remove_tables();
        preparing_pets_core_remove_transients();
        preparing_pets_core_remove_user_meta();
        preparing_pets_core_remove_post_meta();
    }
}

// Execute cleanup
preparing_pets_core_remove_scheduled_events();
preparing_pets_core_handle_multisite_cleanup();

// Log the uninstall (optional - for debugging)
error_log('Preparing Pets Core plugin uninstalled - all data removed');
