<?php
defined( 'ABSPATH' ) || exit;

$number = static function ( string $name, string $label, $value, string $step = '1' ) {
    printf(
        '<tr><th scope="row">%s</th><td><input type="number" min="0" step="%s" name="mrs_aicp[%s]" value="%s" aria-label="%s"></td></tr>',
        esc_html( $label ), esc_attr( $step ), esc_attr( $name ), esc_attr( $value ), esc_attr( $label )
    );
};
$check = static function ( string $name, string $label, $on ) {
    printf( '<label><input type="checkbox" name="mrs_aicp[%s]" value="1" %s> %s</label>', esc_attr( $name ), checked( ! empty( $on ), true, false ), esc_html( $label ) );
};
?>
<div class="wrap">
    <h1><?php esc_html_e( 'MRS AI Kalorien Teller', 'mrs-ai-calorie-plate' ); ?></h1>
    <?php if ( is_array( $notice ) ) : ?>
        <div class="notice notice-<?php echo esc_attr( $notice[0] ); ?> is-dismissible"><p><?php echo esc_html( $notice[1] ); ?></p></div>
    <?php endif; ?>
    <nav class="nav-tab-wrapper">
        <?php foreach ( $tabs as $key => $label ) : ?>
            <a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=mrs-ai-calorie-plate&tab=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
    </nav>

<?php if ( 'test' === $tab ) :
    $result = get_transient( 'mrs_aicp_result_' . get_current_user_id() ); ?>
    <p><?php esc_html_e( 'Das Foto wird an den KI-Anbieter gesendet und vom Plugin nicht gespeichert.', 'mrs-ai-calorie-plate' ); ?></p>
    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="mrs_aicp">
        <input type="hidden" name="tab" value="test">
        <?php wp_nonce_field( 'mrs_aicp_action', 'mrs_aicp_nonce' ); ?>
        <input type="file" name="mrs_aicp_photo" accept="image/jpeg,image/png,image/webp" required>
        <select name="mrs_aicp[language]"><?php foreach ( MRS_AICP_Prompts::LANGUAGES as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $settings['default_language'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
        <?php submit_button( __( 'Foto analysieren', 'mrs-ai-calorie-plate' ), 'primary', 'analyze', false ); ?>
    </form>
    <?php if ( is_array( $result ) ) : ?>
        <h2><?php echo esc_html( 'no_food' === $result['status'] ? __( 'Kein Essen erkannt', 'mrs-ai-calorie-plate' ) : sprintf( __( 'Geschätzt: %d kcal', 'mrs-ai-calorie-plate' ), round( $result['totals']['kcal'] ) ) ); ?></h2>
        <table class="widefat striped" style="max-width:800px">
            <tr><th><?php esc_html_e( 'Lebensmittel', 'mrs-ai-calorie-plate' ); ?></th><th>g</th><th>kcal</th><th><?php esc_html_e( 'Eiweiß', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'Kohlenhydrate', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'Fett', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'Sicherheit', 'mrs-ai-calorie-plate' ); ?></th></tr>
            <?php foreach ( $result['items'] as $item ) : ?>
                <tr><?php foreach ( array( 'name', 'grams', 'kcal', 'protein_g', 'carbs_g', 'fat_g', 'confidence' ) as $f ) : ?><td><?php echo esc_html( 'confidence' === $f ? ( array( 'low' => 'niedrig', 'medium' => 'mittel', 'high' => 'hoch' )[ $item[ $f ] ] ?? $item[ $f ] ) : $item[ $f ] ); ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
        </table>
        <p><?php echo esc_html( $result['notes'] ); ?></p>
        <p><?php echo esc_html( sprintf( '%s (%s) · %d Tokens · ca. %.5f USD', $result['provider'], $result['model'], $result['tokens'], $result['cost'] ) ); ?></p>
        <?php if ( ! empty( $result['neurons'] ) ) : ?><p><?php echo esc_html( sprintf( 'Geschätzter Verbrauch: %1$d Neurons. 10.000 kostenlose Neurons reichen damit für etwa %2$d Analysen pro Tag.', $result['neurons'], floor( 10000 / $result['neurons'] ) ) ); ?></p><?php endif; ?>
        <?php if ( $result['skipped'] ) : ?><p><strong><?php esc_html_e( 'Fallback:', 'mrs-ai-calorie-plate' ); ?></strong> <?php echo esc_html( implode( ' | ', $result['skipped'] ) ); ?></p><?php endif; ?>
    <?php endif; ?>
<?php elseif ( 'overview' === $tab ) : $stats = MRS_AICP_Usage::statistics(); ?>
    <h2><?php esc_html_e( 'Nutzung', 'mrs-ai-calorie-plate' ); ?></h2>
    <table class="widefat striped" style="max-width:700px">
        <thead><tr><th>Zeitraum</th><th>Analysen</th><th>Fehlversuche</th><th>Tokens</th><th>Ø Tokens je Analyse</th></tr></thead>
        <tbody>
        <?php foreach ( $stats['periods'] as $label => $p ) : $done = (int) ( $p['ok'] ?? 0 ); ?>
            <tr><td><?php echo esc_html( $label ); ?></td><td><?php echo (int) $done; ?></td><td><?php echo (int) ( $p['failed'] ?? 0 ); ?></td><td><?php echo (int) ( $p['tokens'] ?? 0 ); ?></td><td><?php echo $done ? (int) round( $p['tokens'] / $done ) : '–'; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h2><?php esc_html_e( 'Heute noch verfügbar', 'mrs-ai-calorie-plate' ); ?></h2>
    <?php $left = max( 0, 10000 - $stats['neurons'] ); ?>
    <p><strong><?php echo esc_html( sprintf( 'Cloudflare: ca. %1$d von 10.000 Neurons frei (%2$d verbraucht).', $left, $stats['neurons'] ) ); ?></strong>
    <?php echo $stats['per_analysis'] > 0 ? esc_html( sprintf( 'Das reicht für etwa %d weitere Analysen.', floor( $left / $stats['per_analysis'] ) ) ) : ''; ?></p>
    <p><?php echo esc_html( sprintf( 'Dein Tageslimit im Plugin: noch %1$d von %2$d Analysen.', max( 0, $settings['global_daily_limit'] - $stats['today'] ), $settings['global_daily_limit'] ) ); ?></p>
    <p class="description"><?php esc_html_e( 'Neurons sind aus den Tokens berechnet (nur Gemma 4 über dieses Plugin) und werden um 00:00 UTC zurückgesetzt. Verbindlich ist das Cloudflare-Dashboard.', 'mrs-ai-calorie-plate' ); ?></p>
    <h2><?php esc_html_e( 'Anbieter', 'mrs-ai-calorie-plate' ); ?></h2>
    <table class="widefat striped" style="max-width:700px;margin-top:20px">
        <thead><tr><th><?php esc_html_e( 'Anbieter', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'Aktiviert', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'API-Key', 'mrs-ai-calorie-plate' ); ?></th><th><?php esc_html_e( 'Modell', 'mrs-ai-calorie-plate' ); ?></th></tr></thead>
        <tbody>
        <?php foreach ( MRS_AICP_Settings::PROVIDERS as $p => $label ) : $row = $settings['providers'][ $p ]; ?>
            <tr>
                <td><?php echo esc_html( $label . ( $settings['provider_order'][0] === $p ? ' ★' : '' ) ); ?></td>
                <td><?php echo $row['enabled'] ? '✓' : '–'; ?></td>
                <td><?php echo MRS_AICP_Settings::get_api_key( $p ) ? '✓' : '–'; ?></td>
                <td><?php echo esc_html( $row['model'] ?: '–' ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><?php echo esc_html( sprintf( __( 'Version %s. ★ = erster Anbieter.', 'mrs-ai-calorie-plate' ), MRS_AICP_VERSION ) ); ?></p>
<?php else : ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="mrs_aicp">
        <input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
        <?php wp_nonce_field( 'mrs_aicp_action', 'mrs_aicp_nonce' ); ?>
        <?php // First submit button in the form: Enter saves instead of triggering a test or restore. ?>
        <button type="submit" class="screen-reader-text" tabindex="-1"><?php esc_html_e( 'Speichern', 'mrs-ai-calorie-plate' ); ?></button>
        <table class="form-table" role="presentation">

    <?php if ( 'providers' === $tab ) : ?>
        <tr><th scope="row"><?php esc_html_e( 'Reihenfolge (Fallback)', 'mrs-ai-calorie-plate' ); ?></th><td>
            <?php foreach ( $settings['provider_order'] as $i => $current ) : ?>
                <label><?php echo (int) $i + 1; ?>. <select name="mrs_aicp[provider_order][]"><?php foreach ( MRS_AICP_Settings::PROVIDERS as $p => $label ) : ?><option value="<?php echo esc_attr( $p ); ?>" <?php selected( $current, $p ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
            <?php endforeach; ?>
        </td></tr>
        <?php foreach ( MRS_AICP_Settings::PROVIDERS as $p => $label ) :
            $row = $settings['providers'][ $p ]; $n = "providers][$p]["; $models = MRS_AICP_Providers::models( $p ); ?>
            <tr><th scope="row"><?php echo esc_html( $label ); ?></th><td>
                <?php if ( 'cloudflare' === $p ) : ?><p><label><?php esc_html_e( 'Account-ID', 'mrs-ai-calorie-plate' ); ?><br><input class="regular-text" type="text" name="mrs_aicp[providers][cloudflare][account_id]" value="<?php echo esc_attr( $row['account_id'] ); ?>"></label></p><?php endif; ?>
                <?php if ( 'gemini' === $p ) : ?><p><?php $check( 'providers][gemini][public', __( 'Auch für Besucher nutzen (nur mit aktivierter Abrechnung)', 'mrs-ai-calorie-plate' ), $row['public'] ?? 0 ); ?></p><?php endif; ?>
                <p><?php $check( "providers][$p][enabled", __( 'Aktivieren', 'mrs-ai-calorie-plate' ), $row['enabled'] ); ?></p>
                <p><label><?php esc_html_e( 'Modell-ID', 'mrs-ai-calorie-plate' ); ?><br><input class="regular-text" type="text" list="mrs-models-<?php echo esc_attr( $p ); ?>" name="mrs_aicp[providers][<?php echo esc_attr( $p ); ?>][model]" value="<?php echo esc_attr( $row['model'] ); ?>"></label></p>
                <datalist id="mrs-models-<?php echo esc_attr( $p ); ?>"><?php foreach ( $models as $m ) : ?><option value="<?php echo esc_attr( $m ); ?>"><?php endforeach; ?></datalist>
                <?php if ( $models && $row['model'] && ! in_array( $row['model'], $models, true ) ) : ?>
                    <p style="color:#b32d2e"><?php esc_html_e( 'Dieses Modell steht nicht in der Liste des Anbieters.', 'mrs-ai-calorie-plate' ); ?></p>
                <?php endif; ?>
                <p><label><?php esc_html_e( 'API-Key (leer = unverändert)', 'mrs-ai-calorie-plate' ); ?><br><input class="regular-text" type="password" autocomplete="new-password" name="mrs_aicp[providers][<?php echo esc_attr( $p ); ?>][api_key]" placeholder="<?php echo MRS_AICP_Settings::get_api_key( $p ) ? '••••••••' : ''; ?>"></label></p>
                <p><?php $check( "providers][$p][clear_key", __( 'Gespeicherten Key löschen', 'mrs-ai-calorie-plate' ), 0 ); ?></p>
                <?php foreach ( array( 'input_price' => __( 'Input-Preis (USD / 1 Mio. Tokens)', 'mrs-ai-calorie-plate' ), 'output_price' => __( 'Output-Preis (USD / 1 Mio. Tokens)', 'mrs-ai-calorie-plate' ) ) as $f => $l ) : ?>
                    <label><?php echo esc_html( $l ); ?> <input type="number" min="0" step="0.000001" name="mrs_aicp[providers][<?php echo esc_attr( $p ); ?>][<?php echo esc_attr( $f ); ?>]" value="<?php echo esc_attr( $row[ $f ] ); ?>"></label><br>
                <?php endforeach; ?>
                <p><button type="submit" class="button" name="test_provider" value="<?php echo esc_attr( $p ); ?>"><?php esc_html_e( 'Gespeicherten Key testen & Modelle laden', 'mrs-ai-calorie-plate' ); ?></button></p>
            </td></tr>
        <?php endforeach; ?>

    <?php elseif ( 'prompts' === $tab ) : ?>
        <?php foreach ( MRS_AICP_Prompts::LANGUAGES as $lang => $label ) : ?>
            <tr><th scope="row"><?php echo esc_html( $label ); ?></th><td>
                <textarea class="large-text" rows="8" name="mrs_aicp[<?php echo esc_attr( $lang ); ?>]"><?php echo esc_textarea( MRS_AICP_Prompts::get( $lang ) ); ?></textarea>
                <?php foreach ( MRS_AICP_Prompts::history( $lang ) as $v ) : $user = get_userdata( $v['user'] ); ?>
                    <details><summary><?php echo esc_html( wp_date( 'd.m.Y H:i', $v['replaced_at'] ) . ( $user ? ' – ' . $user->display_name : '' ) ); ?></summary>
                        <p><?php echo nl2br( esc_html( $v['text'] ) ); ?></p>
                        <button type="submit" class="button" name="restore" value="<?php echo esc_attr( $lang . '|' . $v['id'] ); ?>"><?php esc_html_e( 'Diese Version wiederherstellen', 'mrs-ai-calorie-plate' ); ?></button>
                    </details>
                <?php endforeach; ?>
            </td></tr>
        <?php endforeach; ?>

    <?php elseif ( 'limits' === $tab ) :
        $number( 'max_image_mb', __( 'Maximale Bildgröße (MB)', 'mrs-ai-calorie-plate' ), $settings['max_image_mb'] );
        $number( 'api_timeout', __( 'API-Timeout (Sekunden)', 'mrs-ai-calorie-plate' ), $settings['api_timeout'] );
        $number( 'hourly_limit', __( 'Analysen pro Stunde', 'mrs-ai-calorie-plate' ), $settings['hourly_limit'] );
        $number( 'daily_limit', __( 'Analysen pro Tag und Besucher', 'mrs-ai-calorie-plate' ), $settings['daily_limit'] );
        $number( 'global_daily_limit', __( 'Globale Analysen pro Tag', 'mrs-ai-calorie-plate' ), $settings['global_daily_limit'] );
        $number( 'max_parallel_requests', __( 'Maximale parallele Anfragen', 'mrs-ai-calorie-plate' ), $settings['max_parallel_requests'] );
        $number( 'daily_cost_limit', __( 'Globales Kostenlimit pro Tag (USD, 0 = aus)', 'mrs-ai-calorie-plate' ), $settings['daily_cost_limit'], '0.01' );
        $number( 'monthly_cost_limit', __( 'Globales Kostenlimit pro Monat (USD, 0 = aus)', 'mrs-ai-calorie-plate' ), $settings['monthly_cost_limit'], '0.01' );
        ?>
        <tr><td colspan="2"><em><?php esc_html_e( 'Tages- und Kostenlimits greifen. Besucher- und Parallel-Limits gelten im Frontend. Kostenlimits wirken nur, wenn Preise eingetragen sind.', 'mrs-ai-calorie-plate' ); ?></em></td></tr>

    <?php elseif ( 'nutrition' === $tab ) :
        $meals = array( 'breakfast' => __( 'Frühstück (%)', 'mrs-ai-calorie-plate' ), 'lunch' => __( 'Mittagessen (%)', 'mrs-ai-calorie-plate' ), 'dinner' => __( 'Abendessen (%)', 'mrs-ai-calorie-plate' ), 'snack' => __( 'Snacks (%)', 'mrs-ai-calorie-plate' ) );
        foreach ( $meals as $k => $l ) {
            $number( "meal_distribution][$k", $l, $settings['meal_distribution'][ $k ] );
        }
        $number( 'deficit_percent', __( 'Kaloriendefizit (%, max. 25)', 'mrs-ai-calorie-plate' ), $settings['deficit_percent'] );
        $number( 'surplus_percent', __( 'Kalorienüberschuss (%, max. 15)', 'mrs-ai-calorie-plate' ), $settings['surplus_percent'] );
        ?>
        <tr><th scope="row"><?php esc_html_e( 'Standardsprache', 'mrs-ai-calorie-plate' ); ?></th><td><select name="mrs_aicp[default_language]">
            <?php foreach ( MRS_AICP_Prompts::LANGUAGES as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $settings['default_language'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
        </select></td></tr>

    <?php elseif ( 'privacy' === $tab ) : ?>
        <tr><th scope="row"><?php esc_html_e( 'Besucherzugriff', 'mrs-ai-calorie-plate' ); ?></th><td><?php $check( 'frontend_enabled', __( 'Tool für Besucher freischalten', 'mrs-ai-calorie-plate' ), $settings['frontend_enabled'] ); ?>
            <p class="description"><?php esc_html_e( 'Shortcode: [mrs_kalorien_teller]. Ohne Haken sehen es nur Administratoren. Für Besucher in der EU verlangt Gemini den bezahlten Dienst.', 'mrs-ai-calorie-plate' ); ?></p></td></tr>
        <tr><th scope="row"><?php esc_html_e( 'Einwilligung', 'mrs-ai-calorie-plate' ); ?></th><td><?php $check( 'consent_required', __( 'Vor jeder Analyse verlangen', 'mrs-ai-calorie-plate' ), $settings['consent_required'] ); ?></td></tr>
        <?php foreach ( array( 'de' => 'Deutsch', 'en' => 'English' ) as $l => $name ) : ?>
            <tr><th scope="row"><?php echo esc_html( $name ); ?></th><td><textarea class="large-text" rows="3" name="mrs_aicp[consent_text_<?php echo esc_attr( $l ); ?>]"><?php echo esc_textarea( $settings[ "consent_text_$l" ] ); ?></textarea></td></tr>
        <?php endforeach; ?>
        <tr><th scope="row"><?php esc_html_e( 'URL der Datenschutzerklärung', 'mrs-ai-calorie-plate' ); ?></th><td><input type="url" class="regular-text" name="mrs_aicp[privacy_url]" value="<?php echo esc_attr( $settings['privacy_url'] ); ?>"></td></tr>
        <?php $number( 'log_retention_days', __( 'Aufbewahrung der Nutzungsprotokolle (Tage)', 'mrs-ai-calorie-plate' ), $settings['log_retention_days'] ); ?>
        <tr><th scope="row"><?php esc_html_e( 'Deinstallation', 'mrs-ai-calorie-plate' ); ?></th><td><?php $check( 'delete_on_uninstall', __( 'Alle Plugin-Daten löschen', 'mrs-ai-calorie-plate' ), get_option( 'mrs_aicp_uninstall_delete_data', 1 ) ); ?></td></tr>
        <tr><td colspan="2"><em><?php esc_html_e( 'Die Datenschutzerklärung sollte die KI-Anbieter und den kurzzeitig gespeicherten IP-Hash nennen.', 'mrs-ai-calorie-plate' ); ?></em></td></tr>

    <?php elseif ( 'ads' === $tab ) : ?>
        <tr><th scope="row"><?php esc_html_e( 'Werbung', 'mrs-ai-calorie-plate' ); ?></th><td><?php $check( 'ads_enabled', __( 'Anzeige beim Klick auf „Jetzt analysieren“ einblenden', 'mrs-ai-calorie-plate' ), $settings['ads_enabled'] ); ?></td></tr>
        <?php foreach ( array( 'adsense_publisher_id' => __( 'Publisher-ID', 'mrs-ai-calorie-plate' ), 'adsense_slot_id' => __( 'Anzeigen-Slot-ID', 'mrs-ai-calorie-plate' ) ) as $f => $l ) : ?>
            <tr><th scope="row"><?php echo esc_html( $l ); ?></th><td><input type="text" class="regular-text" name="mrs_aicp[<?php echo esc_attr( $f ); ?>]" value="<?php echo esc_attr( $settings[ $f ] ); ?>"></td></tr>
        <?php endforeach; ?>
    <?php endif; ?>
        </table>
        <?php submit_button( __( 'Speichern', 'mrs-ai-calorie-plate' ), 'primary', 'save' ); ?>
    </form>
<?php endif; ?>
</div>
