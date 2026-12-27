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
            update_option( 'mrs_aicp_version', MRS_AICP_VERSION );
        }
        if ( is_admin() ) {
            $this->admin = new MRS_AICP_Admin();
            $this->admin->init();
        }
        $this->rest = new MRS_AICP_REST_API();
        $this->rest->init();
    }
}
