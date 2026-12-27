<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Admin {
    private const PAGE = 'mrs-ai-calorie-plate';

    public function init(): void {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_post_mrs_aicp', array( $this, 'handle' ) );
    }

    public static function tabs(): array {
        return array(
            'overview'  => __( 'Übersicht', 'mrs-ai-calorie-plate' ),
            'test'      => __( 'Testanalyse', 'mrs-ai-calorie-plate' ),
            'providers' => __( 'Anbieter & Modelle', 'mrs-ai-calorie-plate' ),
            'prompts'   => __( 'KI-Prompts', 'mrs-ai-calorie-plate' ),
            'limits'    => __( 'Limits & Kosten', 'mrs-ai-calorie-plate' ),
            'nutrition' => __( 'Ernährung', 'mrs-ai-calorie-plate' ),
            'privacy'   => __( 'Datenschutz', 'mrs-ai-calorie-plate' ),
            'ads'       => __( 'AdSense', 'mrs-ai-calorie-plate' ),
        );
    }

    public function menu(): void {
        $title = __( 'MRS AI Kalorien Teller', 'mrs-ai-calorie-plate' );
        add_menu_page( $title, $title, 'manage_options', self::PAGE, array( $this, 'render' ), 'dashicons-food', 58 );
    }

    /** All dashboard forms post here; redirect afterwards to avoid double submits. */
    public function handle(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Keine Berechtigung.', 'mrs-ai-calorie-plate' ) );
        }
        check_admin_referer( 'mrs_aicp_action', 'mrs_aicp_nonce' );
        $post  = wp_unslash( $_POST );
        $tab   = sanitize_key( $post['tab'] ?? 'overview' );
        $input = (array) ( $post['mrs_aicp'] ?? array() );
        $type  = 'success';
        $text  = __( 'Gespeichert.', 'mrs-ai-calorie-plate' );

        if ( 'test' === $tab ) {
            $file = $_FILES['mrs_aicp_photo'] ?? array();
            if ( UPLOAD_ERR_OK !== ( $file['error'] ?? -1 ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
                $result = new WP_Error( 'mrs_aicp_upload', __( 'Upload fehlgeschlagen. Ist das Foto zu groß für den Server?', 'mrs-ai-calorie-plate' ) );
            } else {
                $result = MRS_AICP_Analyzer::analyze( $file['tmp_name'], 'en_US' === ( $input['language'] ?? '' ) ? 'en_US' : 'de_DE' );
            }
            if ( is_wp_error( $result ) ) {
                $type = 'error';
                $text = $result->get_error_message();
            } else {
                $text = __( 'Analyse abgeschlossen.', 'mrs-ai-calorie-plate' );
                set_transient( 'mrs_aicp_result_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
            }
        } elseif ( isset( $post['test_provider'] ) ) {
            $result = MRS_AICP_Providers::test( sanitize_key( $post['test_provider'] ) );
            if ( is_wp_error( $result ) ) {
                $type = 'error';
                $text = ( MRS_AICP_Settings::PROVIDERS[ sanitize_key( $post['test_provider'] ) ] ?? '' ) . ': ' . $result->get_error_message();
            } else {
                $text = sprintf( __( 'Verbindung erfolgreich. %d Modelle geladen.', 'mrs-ai-calorie-plate' ), count( $result ) );
            }
        } else {
            if ( isset( $post['restore'] ) ) {
                list( $lang, $id ) = array_pad( explode( '|', sanitize_text_field( $post['restore'] ), 2 ), 2, '' );
                $ok = MRS_AICP_Prompts::restore( $lang, $id );
            } elseif ( 'prompts' === $tab ) {
                $ok = true;
                foreach ( array_keys( MRS_AICP_Prompts::LANGUAGES ) as $lang ) {
                    $ok = MRS_AICP_Prompts::save( $lang, (string) ( $input[ $lang ] ?? '' ) ) && $ok;
                }
            } else {
                $ok = MRS_AICP_Settings::save_section( $tab, $input );
            }
            if ( ! $ok ) {
                $type = 'error';
                $text = 'nutrition' === $tab
                    ? __( 'Nicht gespeichert: Die Mahlzeitenverteilung muss zusammen 100 % ergeben.', 'mrs-ai-calorie-plate' )
                    : __( 'Speichern fehlgeschlagen. Bitte Eingaben prüfen.', 'mrs-ai-calorie-plate' );
            }
        }

        set_transient( 'mrs_aicp_notice_' . get_current_user_id(), array( $type, $text ), 60 );
        wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $tab ) );
        exit;
    }

    public function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $tabs     = self::tabs();
        $tab      = sanitize_key( $_GET['tab'] ?? 'overview' );
        $tab      = isset( $tabs[ $tab ] ) ? $tab : 'overview';
        $settings = MRS_AICP_Settings::get_all();
        $notice   = get_transient( 'mrs_aicp_notice_' . get_current_user_id() );
        delete_transient( 'mrs_aicp_notice_' . get_current_user_id() );
        require MRS_AICP_PATH . 'admin/views/dashboard.php';
    }
}
