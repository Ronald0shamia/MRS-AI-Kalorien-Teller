<?php
defined( 'ABSPATH' ) || exit;

/**
 * Encrypts provider credentials at rest using authenticated AES-256-GCM.
 * The encryption key is derived from WordPress salts and is never exposed to clients.
 */
final class MRS_AICP_Crypto {
    private const PREFIX = 'enc:v2:';

    public static function encrypt( string $plain ): string {
        if ( '' === $plain || ! function_exists( 'openssl_encrypt' ) ) {
            return '';
        }
        try {
            $key = hash( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
            $iv  = random_bytes( 12 );
            $tag = '';
            $cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
            if ( false === $cipher || 16 !== strlen( $tag ) ) {
                return '';
            }
            return self::PREFIX . base64_encode( $iv . $tag . $cipher );
        } catch ( Throwable $error ) {
            return '';
        }
    }

    public static function decrypt( string $stored ): string {
        if ( '' === $stored || 0 !== strpos( $stored, self::PREFIX ) || ! function_exists( 'openssl_decrypt' ) ) {
            return '';
        }
        $raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true );
        if ( false === $raw || strlen( $raw ) < 29 ) {
            return '';
        }
        $key = hash( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
        $iv = substr( $raw, 0, 12 );
        $tag = substr( $raw, 12, 16 );
        $cipher = substr( $raw, 28 );
        $plain = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
        return is_string( $plain ) ? $plain : '';
    }
}
