<?php
defined( 'ABSPATH' ) || exit;
$provider_labels = array( 'openai' => 'OpenAI', 'gemini' => 'Google Gemini', 'claude' => 'Anthropic Claude' );
?>
<div class="wrap">
    <h1><?php esc_html_e( 'MRS AI Kalorien Teller', 'mrs-ai-calorie-plate' ); ?></h1>
    <p><?php esc_html_e( 'Version 0.1.0 – technische Basis. KI-Analyse und Frontend werden in den nächsten Entwicklungsstufen ergänzt.', 'mrs-ai-calorie-plate' ); ?></p>
    <form method="post">
        <?php wp_nonce_field( 'mrs_aicp_save_settings_action', 'mrs_aicp_nonce' ); ?>
        <h2><?php esc_html_e( 'KI-Anbieter', 'mrs-ai-calorie-plate' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="mrs-aicp-active-provider"><?php esc_html_e( 'Aktiver Anbieter', 'mrs-ai-calorie-plate' ); ?></label></th>
                <td><select id="mrs-aicp-active-provider" name="mrs_aicp[active_provider]">
                    <?php foreach ( $provider_labels as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['active_provider'], $key ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select></td>
            </tr>
            <?php foreach ( $provider_labels as $key => $label ) : $provider = $settings['providers'][ $key ]; ?>
                <tr><th scope="row"><?php echo esc_html( $label ); ?></th><td>
                    <label><input type="checkbox" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( ! empty( $provider['enabled'] ) ); ?>> <?php esc_html_e( 'Aktivieren', 'mrs-ai-calorie-plate' ); ?></label><br><br>
                    <label><?php esc_html_e( 'Modell', 'mrs-ai-calorie-plate' ); ?><br><input class="regular-text" type="text" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][model]" value="<?php echo esc_attr( $provider['model'] ); ?>" placeholder="<?php esc_attr_e( 'Modell-ID eintragen', 'mrs-ai-calorie-plate' ); ?>"></label><br><br>
                    <label><?php esc_html_e( 'API-Key (leer lassen, um den vorhandenen Key beizubehalten)', 'mrs-ai-calorie-plate' ); ?><br><input class="regular-text" type="password" autocomplete="new-password" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][api_key]" value="" placeholder="<?php echo esc_attr( MRS_AICP_Settings::get_api_key( $key ) ? '••••••••••••••••' : __( 'Noch kein API-Key hinterlegt', 'mrs-ai-calorie-plate' ) ); ?>"></label>
                    <label><input type="checkbox" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][clear_key]" value="1"> <?php esc_html_e( 'Gespeicherten API-Key löschen', 'mrs-ai-calorie-plate' ); ?></label><br><br>
                    <label><?php esc_html_e( 'Input-Preis pro 1 Mio. Tokens', 'mrs-ai-calorie-plate' ); ?><br><input type="number" min="0" step="0.000001" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][input_price]" value="<?php echo esc_attr( $provider['input_price'] ); ?>"></label>
                    &nbsp;&nbsp;
                    <label><?php esc_html_e( 'Output-Preis pro 1 Mio. Tokens', 'mrs-ai-calorie-plate' ); ?><br><input type="number" min="0" step="0.000001" name="mrs_aicp[providers][<?php echo esc_attr( $key ); ?>][output_price]" value="<?php echo esc_attr( $provider['output_price'] ); ?>"></label>
                </td></tr>
            <?php endforeach; ?>
        </table>
        <h2><?php esc_html_e( 'Nutzungslimits und Verarbeitung', 'mrs-ai-calorie-plate' ); ?></h2>
        <table class="form-table" role="presentation">
            <?php
            $fields = array(
                'max_image_mb' => __( 'Maximale Bildgröße (MB)', 'mrs-ai-calorie-plate' ),
                'api_timeout' => __( 'API-Timeout (Sekunden)', 'mrs-ai-calorie-plate' ),
                'hourly_limit' => __( 'Analysen pro Stunde', 'mrs-ai-calorie-plate' ),
                'daily_limit' => __( 'Analysen pro Tag (pro temporärem Besucher-Schlüssel)', 'mrs-ai-calorie-plate' ),
                'global_daily_limit' => __( 'Globale Analysen pro Tag', 'mrs-ai-calorie-plate' ),
                'max_parallel_requests' => __( 'Maximale parallele Anfragen (Konfigurationswert)', 'mrs-ai-calorie-plate' ),
                'deficit_percent' => __( 'Standard-Kaloriendefizit (%)', 'mrs-ai-calorie-plate' ),
                'surplus_percent' => __( 'Standard-Kalorienüberschuss (%)', 'mrs-ai-calorie-plate' ),
            );
            foreach ( $fields as $field => $label ) : ?>
                <tr><th scope="row"><label for="mrs-aicp-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input id="mrs-aicp-<?php echo esc_attr( $field ); ?>" type="number" min="0" name="mrs_aicp[<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $settings[ $field ] ); ?>"></td></tr>
            <?php endforeach; ?>
            <tr><th scope="row"><label for="mrs-aicp-language"><?php esc_html_e( 'Standardsprache', 'mrs-ai-calorie-plate' ); ?></label></th><td><select id="mrs-aicp-language" name="mrs_aicp[default_language]"><option value="de_DE" <?php selected( $settings['default_language'], 'de_DE' ); ?>>Deutsch</option><option value="en_US" <?php selected( $settings['default_language'], 'en_US' ); ?>>English</option></select></td></tr>
        </table>
        <h2><?php esc_html_e( 'Google AdSense', 'mrs-ai-calorie-plate' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><?php esc_html_e( 'Werbung aktivieren', 'mrs-ai-calorie-plate' ); ?></th><td><label><input type="checkbox" name="mrs_aicp[ads_enabled]" value="1" <?php checked( ! empty( $settings['ads_enabled'] ) ); ?>> <?php esc_html_e( 'AdSense im Frontend erlauben (Integration folgt in einer späteren Version)', 'mrs-ai-calorie-plate' ); ?></label></td></tr>
            <tr><th scope="row"><label for="mrs-aicp-publisher"><?php esc_html_e( 'Publisher-ID', 'mrs-ai-calorie-plate' ); ?></label></th><td><input id="mrs-aicp-publisher" class="regular-text" type="text" name="mrs_aicp[adsense_publisher_id]" value="<?php echo esc_attr( $settings['adsense_publisher_id'] ); ?>"></td></tr>
            <tr><th scope="row"><label for="mrs-aicp-slot"><?php esc_html_e( 'Anzeigen-Slot-ID', 'mrs-ai-calorie-plate' ); ?></label></th><td><input id="mrs-aicp-slot" class="regular-text" type="text" name="mrs_aicp[adsense_slot_id]" value="<?php echo esc_attr( $settings['adsense_slot_id'] ); ?>"></td></tr>
        </table>
        <?php submit_button( __( 'Einstellungen speichern', 'mrs-ai-calorie-plate' ), 'primary', 'mrs_aicp_save_settings' ); ?>
    </form>
    <hr>
    <h2><?php esc_html_e( 'Technischer Status', 'mrs-ai-calorie-plate' ); ?></h2>
    <p><strong><?php esc_html_e( 'Aktuelle Version:', 'mrs-ai-calorie-plate' ); ?></strong> <?php echo esc_html( MRS_AICP_VERSION ); ?></p>
    <p><?php esc_html_e( 'Hinweis: Die API-Key-Verschlüsselung verwendet WordPress-Salts. Ändern sich die Salts, müssen API-Keys erneut hinterlegt werden.', 'mrs-ai-calorie-plate' ); ?></p>
</div>
