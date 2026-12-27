<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_REST_API {
    public function init(): void {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes(): void {
        register_rest_route( 'mrs-ai-calorie/v1', '/status', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array( $this, 'status' ),
            'permission_callback' => '__return_true',
        ) );
        register_rest_route( 'mrs-ai-calorie/v1', '/admin/config', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array( $this, 'admin_config' ),
            'permission_callback' => static function () { return current_user_can( 'manage_options' ); },
        ) );
    }

    public function status(): WP_REST_Response {
        return new WP_REST_Response( array(
            'success' => true,
            'plugin' => 'MRS AI Kalorien Teller',
            'version' => MRS_AICP_VERSION,
            'ready_for_analysis' => false,
            'message' => __( 'Die technische Basis ist installiert. Die Bildanalyse wird in einer späteren Entwicklungsstufe aktiviert.', 'mrs-ai-calorie-plate' ),
        ), 200 );
    }

    public function admin_config(): WP_REST_Response {
        $settings = MRS_AICP_Settings::get_all();
        $providers = array();
        foreach ( array_keys( MRS_AICP_Settings::PROVIDERS ) as $provider ) {
            $providers[ $provider ] = array(
                'enabled' => ! empty( $settings['providers'][ $provider ]['enabled'] ),
                'model' => $settings['providers'][ $provider ]['model'],
                'has_api_key' => '' !== MRS_AICP_Settings::get_api_key( $provider ),
            );
        }
        return new WP_REST_Response( array( 'active_provider' => $settings['active_provider'], 'providers' => $providers ), 200 );
    }
}
