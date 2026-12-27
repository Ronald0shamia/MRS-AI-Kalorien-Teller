<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Admin {
    public function init(): void {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_init', array( $this, 'handle_save' ) );
    }

    public function menu(): void {
        add_menu_page(
            __( 'MRS AI Kalorien Teller', 'mrs-ai-calorie-plate' ),
            __( 'MRS AI Kalorien Teller', 'mrs-ai-calorie-plate' ),
            'manage_options',
            'mrs-ai-calorie-plate',
            array( $this, 'render' ),
            'dashicons-food',
            58
        );
    }

    public function handle_save(): void {
        if ( ! isset( $_POST['mrs_aicp_save_settings'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Keine Berechtigung.', 'mrs-ai-calorie-plate' ) );
        }
        check_admin_referer( 'mrs_aicp_save_settings_action', 'mrs_aicp_nonce' );
        $input = isset( $_POST['mrs_aicp'] ) && is_array( $_POST['mrs_aicp'] ) ? wp_unslash( $_POST['mrs_aicp'] ) : array();
        MRS_AICP_Settings::save( $input );
        add_settings_error( 'mrs_aicp_messages', 'mrs_aicp_saved', __( 'Einstellungen gespeichert.', 'mrs-ai-calorie-plate' ), 'updated' );
    }

    public function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $settings = MRS_AICP_Settings::get_all();
        settings_errors( 'mrs_aicp_messages' );
        require MRS_AICP_PATH . 'admin/views/settings-page.php';
    }
}
