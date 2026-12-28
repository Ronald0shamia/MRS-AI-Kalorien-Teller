<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! (bool) get_option( 'mrs_aicp_uninstall_delete_data', 1 ) ) {
    return;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mrs_aicp_usage" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mrs_aicp_daily_stats" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'mrs_aicp_version' );
delete_option( 'mrs_aicp_settings' );
delete_option( 'mrs_aicp_prompts' );
delete_option( 'mrs_aicp_prompt_history' );
foreach ( array( 'openai', 'gemini', 'freeai', 'cloudflare', 'claude' ) as $mrs_aicp_provider ) {
    delete_transient( 'mrs_aicp_models_' . $mrs_aicp_provider );
}
delete_option( 'mrs_aicp_uninstall_delete_data' );
