<?php
defined( 'ABSPATH' ) || exit;

final class MRS_AICP_Settings {
    public static function defaults(): array {
        return array(
            'active_provider' => 'gemini',
            'provider_order' => array( 'cloudflare', 'gemini', 'claude' ),
            'providers' => array(
                'cloudflare' => array( 'enabled' => 0, 'api_key' => '', 'account_id' => '', 'model' => '@cf/google/gemma-4-26b-a4b-it', 'input_price' => '0', 'output_price' => '0' ),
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
            'daily_cost_limit' => '0',
            'monthly_cost_limit' => '0',
            'frontend_enabled' => 0,
            'consent_required' => 1,
            'consent_text_de' => 'Ich bin damit einverstanden, dass mein Foto und meine Angaben zur Analyse an einen KI-Anbieter übermittelt werden.',
            'consent_text_en' => 'I agree that my photo and details are sent to an AI provider for analysis.',
            'privacy_url' => '',
            'log_retention_days' => 90,
            'meal_distribution' => array( 'breakfast' => 25, 'lunch' => 35, 'dinner' => 30, 'snack' => 10 ),
        );
    }

    public static function get_all(): array {
        $saved = get_option( 'mrs_aicp_settings', array() );
        $defaults = self::defaults();
        $all      = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
        // Settings from older versions: drop removed providers, add new ones.
        $all['providers']      = array_replace( $defaults['providers'], array_intersect_key( (array) $all['providers'], $defaults['providers'] ) );
        $order = (array) $all['provider_order'];
        if ( ! in_array( 'cloudflare', $order, true ) ) {
            array_unshift( $order, 'cloudflare' );
        }
        $all['provider_order'] = array_values( array_unique( array_merge( array_intersect( $order, array_keys( self::PROVIDERS ) ), array_keys( self::PROVIDERS ) ) ) );
        $all['active_provider'] = $all['provider_order'][0];
        return $all;
    }

    public static function get( string $key, $default = null ) {
        $settings = self::get_all();
        return $settings[ $key ] ?? $default;
    }

    public const PROVIDERS = array( 'cloudflare' => 'Cloudflare Workers AI', 'gemini' => 'Google Gemini', 'claude' => 'Anthropic Claude' );

    /** Saves only the fields of one dashboard tab; all other settings stay untouched. */
    public static function save_section( string $section, array $input ): bool {
        $clean = self::get_all();

        if ( 'providers' === $section ) {
            $order = array_map( 'sanitize_key', (array) ( $input['provider_order'] ?? $clean['provider_order'] ) );
            // Duplicates are dropped and missing providers appended.
            $order = array_values( array_unique( array_merge( array_intersect( $order, array_keys( self::PROVIDERS ) ), array_keys( self::PROVIDERS ) ) ) );
            $clean['provider_order']  = $order;
            $clean['active_provider'] = $order[0];
            foreach ( array_keys( self::PROVIDERS ) as $p ) {
                $row = (array) ( $input['providers'][ $p ] ?? array() );
                $clean['providers'][ $p ]['enabled'] = empty( $row['enabled'] ) ? 0 : 1;
                $clean['providers'][ $p ]['model']   = sanitize_text_field( $row['model'] ?? '' );
                if ( 'cloudflare' === $p ) {
                    $clean['providers'][ $p ]['account_id'] = preg_replace( '/[^a-f0-9]/', '', strtolower( trim( (string) ( $row['account_id'] ?? '' ) ) ) );
                } elseif ( 'gemini' === $p ) {
                    $clean['providers'][ $p ]['public'] = empty( $row['public'] ) ? 0 : 1;
                }
                foreach ( array( 'input_price', 'output_price' ) as $price ) {
                    $clean['providers'][ $p ][ $price ] = self::decimal( $row[ $price ] ?? 0 );
                }
                $key = trim( (string) ( $row['api_key'] ?? '' ) );
                if ( '' !== $key ) {
                    $encrypted = MRS_AICP_Crypto::encrypt( $key );
                    if ( '' === $encrypted ) {
                        return false;
                    }
                    $clean['providers'][ $p ]['api_key'] = $encrypted;
                }
                if ( ! empty( $row['clear_key'] ) ) {
                    $clean['providers'][ $p ]['api_key'] = '';
                }
            }
        } elseif ( 'limits' === $section ) {
            $ranges = array(
                'max_image_mb' => array( 1, 20 ), 'api_timeout' => array( 10, 180 ), 'hourly_limit' => array( 1, 100 ),
                'daily_limit' => array( 1, 500 ), 'global_daily_limit' => array( 1, 100000 ), 'max_parallel_requests' => array( 1, 20 ),
            );
            foreach ( $ranges as $field => $r ) {
                $clean[ $field ] = min( $r[1], max( $r[0], absint( $input[ $field ] ?? $clean[ $field ] ) ) );
            }
            $clean['daily_cost_limit']   = self::decimal( $input['daily_cost_limit'] ?? 0 );
            $clean['monthly_cost_limit'] = self::decimal( $input['monthly_cost_limit'] ?? 0 );
        } elseif ( 'nutrition' === $section ) {
            $meals = array();
            foreach ( array_keys( self::defaults()['meal_distribution'] ) as $meal ) {
                $meals[ $meal ] = min( 100, absint( $input['meal_distribution'][ $meal ] ?? 0 ) );
            }
            if ( 100 !== array_sum( $meals ) ) {
                return false;
            }
            $clean['meal_distribution'] = $meals;
            $clean['deficit_percent']   = min( 25, absint( $input['deficit_percent'] ?? 15 ) );
            $clean['surplus_percent']   = min( 15, absint( $input['surplus_percent'] ?? 5 ) );
            $clean['default_language']  = 'en_US' === ( $input['default_language'] ?? '' ) ? 'en_US' : 'de_DE';
        } elseif ( 'privacy' === $section ) {
            $clean['frontend_enabled']   = empty( $input['frontend_enabled'] ) ? 0 : 1;
            $clean['consent_required']   = empty( $input['consent_required'] ) ? 0 : 1;
            $clean['consent_text_de']    = sanitize_textarea_field( $input['consent_text_de'] ?? '' );
            $clean['consent_text_en']    = sanitize_textarea_field( $input['consent_text_en'] ?? '' );
            $clean['privacy_url']        = esc_url_raw( $input['privacy_url'] ?? '' );
            $clean['log_retention_days'] = min( 730, max( 1, absint( $input['log_retention_days'] ?? 90 ) ) );
            update_option( 'mrs_aicp_uninstall_delete_data', empty( $input['delete_on_uninstall'] ) ? 0 : 1 );
        } elseif ( 'ads' === $section ) {
            $clean['ads_enabled']          = empty( $input['ads_enabled'] ) ? 0 : 1;
            $clean['adsense_publisher_id'] = sanitize_text_field( $input['adsense_publisher_id'] ?? '' );
            $clean['adsense_slot_id']      = sanitize_text_field( $input['adsense_slot_id'] ?? '' );
        } else {
            return false;
        }

        update_option( 'mrs_aicp_settings', $clean, false );
        return true;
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
