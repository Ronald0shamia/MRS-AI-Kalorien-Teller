<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Settings {
    public static function defaults(): array {
        return array(
            'active_provider' => 'openai',
            'providers' => array(
                'openai' => array( 'enabled' => 0, 'model' => '', 'api_key' => '', 'input_price' => '0', 'output_price' => '0' ),
                'gemini' => array( 'enabled' => 0, 'model' => '', 'api_key' => '', 'input_price' => '0', 'output_price' => '0' ),
                'claude' => array( 'enabled' => 0, 'model' => '', 'api_key' => '', 'input_price' => '0', 'output_price' => '0' ),
            ),
            'max_image_mb' => 8,
            'api_timeout' => 60,
            'hourly_limit' => 5,
            'daily_limit' => 20,
            'global_daily_limit' => 500,
            'max_parallel_requests' => 3,
            'ads_enabled' => 0,
            'adsense_publisher_id' => '',
            'adsense_slot_id' => '',
            'adsense_code' => '',
            'default_language' => 'de_DE',
            'deficit_percent' => 15,
            'surplus_percent' => 5,
            'meal_distribution' => array( 'breakfast' => 25, 'lunch' => 35, 'dinner' => 30, 'snack' => 10 ),
        );
    }

    public static function get_all(): array {
        $saved = get_option( 'mrs_aicp_settings', array() );
        return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
    }

    public static function get( string $key, $default = null ) {
        $settings = self::get_all();
        return $settings[ $key ] ?? $default;
    }

    public static function save( array $input ): bool {
        $current = self::get_all();
        $clean = $current;
        $providers = array( 'openai', 'gemini', 'claude' );
        $active = isset( $input['active_provider'] ) ? sanitize_key( $input['active_provider'] ) : $current['active_provider'];
        $clean['active_provider'] = in_array( $active, $providers, true ) ? $active : 'openai';

        foreach ( $providers as $provider ) {
            $row = isset( $input['providers'][ $provider ] ) && is_array( $input['providers'][ $provider ] ) ? $input['providers'][ $provider ] : array();
            $clean['providers'][ $provider ]['enabled'] = empty( $row['enabled'] ) ? 0 : 1;
            $clean['providers'][ $provider ]['model'] = sanitize_text_field( $row['model'] ?? $current['providers'][ $provider ]['model'] );
            $clean['providers'][ $provider ]['input_price'] = self::decimal( $row['input_price'] ?? $current['providers'][ $provider ]['input_price'] );
            $clean['providers'][ $provider ]['output_price'] = self::decimal( $row['output_price'] ?? $current['providers'][ $provider ]['output_price'] );
            $new_key = isset( $row['api_key'] ) ? trim( (string) $row['api_key'] ) : '';
            if ( '' !== $new_key ) {
                $encrypted = MRS_AICP_Crypto::encrypt( $new_key );
                if ( '' !== $encrypted ) {
                    $clean['providers'][ $provider ]['api_key'] = $encrypted;
                }
            }
            if ( ! empty( $row['clear_key'] ) ) {
                $clean['providers'][ $provider ]['api_key'] = '';
            }
        }

        $clean['max_image_mb'] = min( 20, max( 1, absint( $input['max_image_mb'] ?? $current['max_image_mb'] ) ) );
        $clean['api_timeout'] = min( 180, max( 10, absint( $input['api_timeout'] ?? $current['api_timeout'] ) ) );
        $clean['hourly_limit'] = min( 100, max( 1, absint( $input['hourly_limit'] ?? $current['hourly_limit'] ) ) );
        $clean['daily_limit'] = min( 500, max( 1, absint( $input['daily_limit'] ?? $current['daily_limit'] ) ) );
        $clean['global_daily_limit'] = min( 100000, max( 1, absint( $input['global_daily_limit'] ?? $current['global_daily_limit'] ) ) );
        $clean['max_parallel_requests'] = min( 20, max( 1, absint( $input['max_parallel_requests'] ?? $current['max_parallel_requests'] ) ) );
        $clean['ads_enabled'] = empty( $input['ads_enabled'] ) ? 0 : 1;
        $clean['adsense_publisher_id'] = sanitize_text_field( $input['adsense_publisher_id'] ?? '' );
        $clean['adsense_slot_id'] = sanitize_text_field( $input['adsense_slot_id'] ?? '' );
        $clean['default_language'] = in_array( $input['default_language'] ?? '', array( 'de_DE', 'en_US' ), true ) ? $input['default_language'] : 'de_DE';
        $clean['deficit_percent'] = min( 25, max( 0, absint( $input['deficit_percent'] ?? 15 ) ) );
        $clean['surplus_percent'] = min( 15, max( 0, absint( $input['surplus_percent'] ?? 5 ) ) );
        return update_option( 'mrs_aicp_settings', $clean, false );
    }

    public static function get_api_key( string $provider ): string {
        $settings = self::get_all();
        $stored = $settings['providers'][ $provider ]['api_key'] ?? '';
        return MRS_AICP_Crypto::decrypt( (string) $stored );
    }

    public static function default_prompt_de(): string {
        return "Du bist ein vorsichtiger Ernährungsanalyse-Assistent. Analysiere genau ein Foto einer Mahlzeit. Schätze erkennbare Lebensmittel, Portionsgewichte und Nährwerte. Erfinde keine Gewissheit: kennzeichne unsichere Schätzungen und gib bei nicht erkennbarem Essen einen Fehlerstatus zurück. Nutze die übermittelten persönlichen Angaben nur für die aktuelle Berechnung. Gib ausschließlich valides JSON gemäß dem vereinbarten Schema zurück. Dies ist keine medizinische Beratung.";
    }

    public static function default_prompt_en(): string {
        return 'You are a cautious nutrition analysis assistant. Analyze exactly one meal photo. Estimate visible foods, portion weights and nutrients. Do not claim certainty: flag uncertain estimates and return an error status if no food can be identified. Use personal inputs only for the current calculation. Return valid JSON matching the agreed schema only. This is not medical advice.';
    }

    private static function decimal( $value ): string {
        $value = str_replace( ',', '.', (string) $value );
        return is_numeric( $value ) && (float) $value >= 0 ? (string) (float) $value : '0';
    }
}
