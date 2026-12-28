<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Plugin {
    private static ?self $instance = null;
    private ?MRS_AICP_Admin $admin = null;
    private ?MRS_AICP_REST_API $rest = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void {
        // Plugin updates do not run the activation hook.
        if ( get_option( 'mrs_aicp_version' ) !== MRS_AICP_VERSION ) {
            MRS_AICP_Activator::activate();
            // Removes retired providers including their stored keys.
            update_option( 'mrs_aicp_settings', MRS_AICP_Settings::get_all(), false );
            delete_transient( 'mrs_aicp_models_openai' );
            delete_transient( 'mrs_aicp_models_freeai' );
            update_option( 'mrs_aicp_version', MRS_AICP_VERSION );
        }
        add_action( 'mrs_aicp_cleanup_temporary_data', array( 'MRS_AICP_Usage', 'cleanup' ) );
        if ( ! wp_next_scheduled( 'mrs_aicp_cleanup_temporary_data' ) ) {
            wp_schedule_event( time(), 'daily', 'mrs_aicp_cleanup_temporary_data' );
        }
        if ( is_admin() ) {
            $this->admin = new MRS_AICP_Admin();
            $this->admin->init();
        }
        ( new MRS_AICP_Frontend() )->init();
        $this->rest = new MRS_AICP_REST_API();
        $this->rest->init();
    }
}
