<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Activator {
    public static function activate(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $usage = $wpdb->prefix . 'mrs_aicp_usage';
        $daily = $wpdb->prefix . 'mrs_aicp_daily_stats';

        $sql_usage = "CREATE TABLE {$usage} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            created_at datetime NOT NULL,
            provider varchar(40) NOT NULL DEFAULT '',
            model varchar(100) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'success',
            input_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            output_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            total_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            estimated_cost decimal(14,8) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY created_at (created_at),
            KEY provider (provider)
        ) {$charset};";

        $sql_daily = "CREATE TABLE {$daily} (
            stat_date date NOT NULL,
            provider varchar(40) NOT NULL DEFAULT '',
            successful_analyses bigint(20) unsigned NOT NULL DEFAULT 0,
            failed_analyses bigint(20) unsigned NOT NULL DEFAULT 0,
            input_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            output_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            total_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            estimated_cost decimal(14,8) NOT NULL DEFAULT 0,
            PRIMARY KEY  (stat_date, provider)
        ) {$charset};";

        dbDelta( $sql_usage );
        dbDelta( $sql_daily );

        add_option( 'mrs_aicp_version', MRS_AICP_VERSION );
        add_option( 'mrs_aicp_settings', MRS_AICP_Settings::defaults() );
        add_option( 'mrs_aicp_prompts', array( 'de_DE' => MRS_AICP_Settings::default_prompt_de(), 'en_US' => MRS_AICP_Settings::default_prompt_en() ) );
        add_option( 'mrs_aicp_uninstall_delete_data', 1 );
    }

    public static function deactivate(): void {
        // Intentionally retain configuration and aggregated statistics on deactivation.
        wp_clear_scheduled_hook( 'mrs_aicp_cleanup_temporary_data' );
    }
}
