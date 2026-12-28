<?php
defined( 'ABSPATH' ) || exit;

/** Sends one meal photo to the providers in the configured order. The image is never stored. */
final class MRS_AICP_Analyzer {
    private const SCHEMA = 'Antwortformat (nur JSON): {"status":"ok"|"no_food","items":[{"name":"","grams":0,"kcal":0,"protein_g":0,"carbs_g":0,"fat_g":0,"confidence":"low"|"medium"|"high"}],"notes":""}';
    private const MAX_OUTPUT = 4000;

    /** @return array|WP_Error */
    public static function analyze( string $path, string $lang, bool $public = false ) {
        $settings = MRS_AICP_Settings::get_all();
        $info     = is_readable( $path ) ? getimagesize( $path ) : false;
        $mime     = $info['mime'] ?? '';
        if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
            return new WP_Error( 'mrs_aicp_type', __( 'Bitte ein Foto im Format JPG, PNG oder WebP hochladen.', 'mrs-ai-calorie-plate' ) );
        }
        if ( filesize( $path ) > $settings['max_image_mb'] * 1048576 ) {
            return new WP_Error( 'mrs_aicp_size', __( 'Das Foto ist zu groß.', 'mrs-ai-calorie-plate' ) );
        }
        $image  = base64_encode( file_get_contents( $path ) );
        $prompt = MRS_AICP_Prompts::get( $lang ) . "\n\n" . self::SCHEMA . ( 'en_US' === $lang ? "\nWrite names and notes in English." : "\nNamen und Hinweise auf Deutsch." );
        $skipped = array();

        foreach ( $settings['provider_order'] as $provider ) {
            $row = $settings['providers'][ $provider ];
            $key = MRS_AICP_Settings::get_api_key( $provider );
            if ( empty( $row['enabled'] ) || '' === $key || '' === $row['model'] ) {
                continue;
            }
            // FreeAI is for tests only and never receives visitor photos.
            if ( $public && 'freeai' === $provider ) {
                continue;
            }
            // FreeAI's auto routes may pick a model that cannot see images and would invent values.
            if ( 'freeai' === $provider && 0 === strpos( $row['model'], 'auto/' ) ) {
                $skipped[] = 'FreeAI: ' . __( 'Auto-Routen sind gesperrt. Bitte ein Vision-Modell wählen.', 'mrs-ai-calorie-plate' );
                continue;
            }
            // Limits apply to all providers together and are checked before every attempt.
            $limit = MRS_AICP_Usage::limit_reached( $settings );
            if ( $limit ) {
                return new WP_Error( 'mrs_aicp_limit', $limit );
            }
            $call   = self::call( $provider, $key, $row['model'], $prompt, $mime, $image, (int) $settings['api_timeout'] );
            $result = $call['error'] ? null : self::parse( $call['text'] );
            $error  = $call['error'] ?: ( $result ? '' : __( 'Antwort war kein gültiges Ergebnis.', 'mrs-ai-calorie-plate' ) );
            $cost   = ( $call['in'] * (float) $row['input_price'] + $call['out'] * (float) $row['output_price'] ) / 1000000;
            MRS_AICP_Usage::record( $provider, $row['model'], $error, $call['in'], $call['out'], $cost );

            if ( $result ) {
                return $result + array( 'provider' => MRS_AICP_Settings::PROVIDERS[ $provider ], 'model' => $row['model'], 'tokens' => $call['in'] + $call['out'], 'cost' => $cost, 'skipped' => $skipped );
            }
            $skipped[] = MRS_AICP_Settings::PROVIDERS[ $provider ] . ': ' . $error;
        }
        return new WP_Error( 'mrs_aicp_failed', $skipped ? implode( ' | ', $skipped ) : __( 'Kein Anbieter ist vollständig eingerichtet (aktiviert, Key, Modell).', 'mrs-ai-calorie-plate' ) );
    }

    private static function call( string $provider, string $key, string $model, string $prompt, string $mime, string $image, int $timeout ): array {
        $out = array( 'text' => '', 'in' => 0, 'out' => 0, 'error' => '' );
        if ( 'gemini' === $provider ) {
            $url     = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( preg_replace( '#^models/#', '', trim( $model ) ) ) . ':generateContent';
            $headers = array( 'x-goog-api-key' => $key );
            $body    = array(
                'contents' => array( array( 'parts' => array( array( 'text' => $prompt ), array( 'inline_data' => array( 'mime_type' => $mime, 'data' => $image ) ) ) ) ),
                'generationConfig' => array( 'responseMimeType' => 'application/json' ),
            );
        } elseif ( 'freeai' === $provider ) {
            $url     = 'https://www.freeai.com/api/v1/chat/completions';
            $headers = array( 'Authorization' => 'Bearer ' . $key );
            $body    = array(
                'model' => $model,
                'max_tokens' => 2 * self::MAX_OUTPUT,
                'messages' => array( array( 'role' => 'user', 'content' => array(
                    array( 'type' => 'text', 'text' => $prompt ),
                    array( 'type' => 'image_url', 'image_url' => array( 'url' => "data:$mime;base64,$image" ) ),
                ) ) ),
            );
        } else {
            $url     = 'https://api.anthropic.com/v1/messages';
            $headers = array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01' );
            $body    = array(
                'model' => $model,
                'max_tokens' => self::MAX_OUTPUT,
                'messages' => array( array( 'role' => 'user', 'content' => array(
                    array( 'type' => 'image', 'source' => array( 'type' => 'base64', 'media_type' => $mime, 'data' => $image ) ),
                    array( 'type' => 'text', 'text' => $prompt ),
                ) ) ),
            );
        }
        $response = wp_remote_post( $url, array( 'headers' => $headers + array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $body ), 'timeout' => $timeout, 'redirection' => 0 ) );
        if ( is_wp_error( $response ) ) {
            $out['error'] = __( 'Keine Antwort (Netzwerk oder Timeout).', 'mrs-ai-calorie-plate' );
            return $out;
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            $out['error'] = 'HTTP ' . $code . ( 429 === $code ? ' (Kontingent/Ratenlimit)' : '' );
            // Show the provider's reason to the admin; the key is removed first.
            $err    = json_decode( wp_remote_retrieve_body( $response ), true );
            $reason = str_replace( $key, '***', (string) ( $err['error']['message'] ?? '' ) );
            $out['error'] .= ' [Modell: ' . sanitize_text_field( $model ) . ']' . ( $reason ? ' ' . substr( sanitize_text_field( $reason ), 0, 300 ) : '' );
            return $out;
        }
        $d = (array) json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 'gemini' === $provider ) {
            foreach ( (array) ( $d['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
                if ( empty( $part['thought'] ) ) {
                    $out['text'] .= $part['text'] ?? '';
                }
            }
            $u          = $d['usageMetadata'] ?? array();
            $out['in']  = (int) ( $u['promptTokenCount'] ?? 0 );
            $out['out'] = (int) ( $u['candidatesTokenCount'] ?? 0 ) + (int) ( $u['thoughtsTokenCount'] ?? 0 );
        } elseif ( 'freeai' === $provider ) {
            // FreeAI may silently switch models; such answers are rejected.
            if ( ( $d['model'] ?? '' ) !== $model ) {
                $out['error'] = __( 'FreeAI hat ein anderes Modell verwendet: ', 'mrs-ai-calorie-plate' ) . sanitize_text_field( $d['model'] ?? '?' );
            }
            $out['text'] = (string) ( $d['choices'][0]['message']['content'] ?? '' );
            $out['in']   = (int) ( $d['usage']['prompt_tokens'] ?? 0 );
            $out['out']  = (int) ( $d['usage']['completion_tokens'] ?? 0 );
        } else {
            foreach ( (array) ( $d['content'] ?? array() ) as $block ) {
                $out['text'] .= 'text' === ( $block['type'] ?? '' ) ? $block['text'] : '';
            }
            $out['in']  = (int) ( $d['usage']['input_tokens'] ?? 0 );
            $out['out'] = (int) ( $d['usage']['output_tokens'] ?? 0 );
        }
        return $out;
    }

    /** Validates the model answer; totals are calculated here, not taken from the model. */
    private static function parse( string $text ): ?array {
        $text = preg_replace( '/^```(?:json)?\s*|\s*```$/', '', trim( $text ) );
        $d    = json_decode( $text, true );
        if ( ! is_array( $d ) || ! in_array( $d['status'] ?? '', array( 'ok', 'no_food' ), true ) ) {
            return null;
        }
        $fields = array( 'grams', 'kcal', 'protein_g', 'carbs_g', 'fat_g' );
        $items  = array();
        $totals = array_fill_keys( $fields, 0.0 );
        foreach ( (array) ( $d['items'] ?? array() ) as $item ) {
            $clean = array( 'name' => sanitize_text_field( $item['name'] ?? '' ), 'confidence' => sanitize_key( $item['confidence'] ?? 'low' ) );
            foreach ( $fields as $f ) {
                if ( ! is_numeric( $item[ $f ] ?? null ) || $item[ $f ] < 0 || $item[ $f ] > 10000 ) {
                    return null;
                }
                $clean[ $f ]   = round( (float) $item[ $f ], 1 );
                $totals[ $f ] += $clean[ $f ];
            }
            $items[] = $clean;
        }
        if ( 'ok' === $d['status'] && ! $items ) {
            return null;
        }
        return array( 'status' => $d['status'], 'items' => $items, 'totals' => $totals, 'notes' => sanitize_text_field( $d['notes'] ?? '' ) );
    }
}
