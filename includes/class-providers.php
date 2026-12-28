<?php
defined( 'ABSPATH' ) || exit;

/**
 * Connection test and model list. Uses only the model listing endpoints,
 * which send no images or prompts and consume no tokens.
 */
final class MRS_AICP_Providers {
    public static function models( string $provider ): array {
        $list = get_transient( 'mrs_aicp_models_' . $provider );
        return is_array( $list ) ? $list : array();
    }

    /** @return array|WP_Error Model IDs on success. */
    public static function test( string $provider ) {
        $key = MRS_AICP_Settings::get_api_key( $provider );
        if ( '' === $key ) {
            return new WP_Error( 'mrs_aicp_no_key', __( 'Kein API-Key gespeichert.', 'mrs-ai-calorie-plate' ) );
        }
        switch ( $provider ) {
            case 'cloudflare':
                $account = MRS_AICP_Settings::get_all()['providers']['cloudflare']['account_id'];
                if ( ! $account ) {
                    return new WP_Error( 'mrs_aicp_account', __( 'Account-ID fehlt.', 'mrs-ai-calorie-plate' ) );
                }
                $url     = "https://api.cloudflare.com/client/v4/accounts/$account/ai/models/search?per_page=200";
                $headers = array( 'Authorization' => 'Bearer ' . $key );
                break;
            case 'gemini':
                $url     = 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000';
                $headers = array( 'x-goog-api-key' => $key );
                break;
            case 'claude':
                $url     = 'https://api.anthropic.com/v1/models?limit=1000';
                $headers = array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01' );
                break;
            default:
                return new WP_Error( 'mrs_aicp_provider', __( 'Unbekannter Anbieter.', 'mrs-ai-calorie-plate' ) );
        }

        $response = wp_remote_get( $url, array( 'headers' => $headers, 'timeout' => (int) MRS_AICP_Settings::get( 'api_timeout', 60 ), 'redirection' => 0 ) );
        if ( is_wp_error( $response ) ) {
            return $response;
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            // The provider's error body is not shown: it can contain parts of the key.
            return new WP_Error( 'mrs_aicp_http', sprintf( __( 'Anbieter antwortet mit HTTP %d. Bitte Key und Berechtigungen prüfen.', 'mrs-ai-calorie-plate' ), $code ) );
        }
        $body  = json_decode( wp_remote_retrieve_body( $response ), true );
        $items = $body[ array( 'gemini' => 'models', 'cloudflare' => 'result', 'claude' => 'data' )[ $provider ] ] ?? null;
        if ( ! is_array( $items ) ) {
            return new WP_Error( 'mrs_aicp_body', __( 'Unerwartete Antwort des Anbieters.', 'mrs-ai-calorie-plate' ) );
        }
        $models = array();
        foreach ( $items as $item ) {
            if ( 'gemini' === $provider ) {
                if ( ! in_array( 'generateContent', (array) ( $item['supportedGenerationMethods'] ?? array() ), true ) ) {
                    continue;
                }
                $id = preg_replace( '#^models/#', '', (string) ( $item['name'] ?? '' ) );
            } else {
                $id = (string) ( $item[ 'cloudflare' === $provider ? 'name' : 'id' ] ?? '' );
            }
            if ( '' !== $id ) {
                $models[] = sanitize_text_field( $id );
            }
        }
        sort( $models );
        set_transient( 'mrs_aicp_models_' . $provider, $models, DAY_IN_SECONDS );
        return $models;
    }
}
