<?php
defined( 'ABSPATH' ) || exit;

/** Active prompts plus a history of the last replaced versions per language. */
final class MRS_AICP_Prompts {
    public const LANGUAGES = array( 'de_DE' => 'Deutsch', 'en_US' => 'English' );
    private const MAX_VERSIONS = 20;

    public static function get( string $lang ): string {
        $all = (array) get_option( 'mrs_aicp_prompts', array() );
        if ( ! empty( $all[ $lang ] ) ) {
            return $all[ $lang ];
        }
        return 'en_US' === $lang ? MRS_AICP_Settings::default_prompt_en() : MRS_AICP_Settings::default_prompt_de();
    }

    public static function history( string $lang ): array {
        $all = (array) get_option( 'mrs_aicp_prompt_history', array() );
        return (array) ( $all[ $lang ] ?? array() );
    }

    public static function save( string $lang, string $text ): bool {
        $text = trim( sanitize_textarea_field( $text ) );
        if ( ! isset( self::LANGUAGES[ $lang ] ) || '' === $text ) {
            return false;
        }
        $old = self::get( $lang );
        if ( $old === $text ) {
            return true;
        }
        $history = (array) get_option( 'mrs_aicp_prompt_history', array() );
        $list    = (array) ( $history[ $lang ] ?? array() );
        array_unshift( $list, array( 'id' => wp_generate_uuid4(), 'text' => $old, 'replaced_at' => time(), 'user' => get_current_user_id() ) );
        $history[ $lang ] = array_slice( $list, 0, self::MAX_VERSIONS );
        update_option( 'mrs_aicp_prompt_history', $history, false );

        $all          = (array) get_option( 'mrs_aicp_prompts', array() );
        $all[ $lang ] = $text;
        update_option( 'mrs_aicp_prompts', $all, false );
        return true;
    }

    public static function restore( string $lang, string $id ): bool {
        foreach ( self::history( $lang ) as $version ) {
            if ( $version['id'] === $id ) {
                return self::save( $lang, $version['text'] );
            }
        }
        return false;
    }
}
