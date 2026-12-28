<?php
defined( 'ABSPATH' ) || exit;

/** Shortcode [mrs_kalorien_teller] and the public analysis endpoint. */
final class MRS_AICP_Frontend {
    public function init(): void {
        add_shortcode( 'mrs_kalorien_teller', array( $this, 'shortcode' ) );
        add_action( 'rest_api_init', array( $this, 'routes' ) );
    }

    private static function allowed(): bool {
        return current_user_can( 'manage_options' ) || ! empty( MRS_AICP_Settings::get( 'frontend_enabled', 0 ) );
    }

    private static function texts( string $lang ): array {
        $de = array(
            'title' => 'Wie viele Kalorien sind auf deinem Teller?', 'photo' => 'Foto aufnehmen oder auswählen', 'send' => 'Teller analysieren',
            'wait' => 'Dein Foto wird analysiert …', 'none' => 'Auf dem Foto wurde kein Essen erkannt.', 'error' => 'Das hat leider nicht geklappt. Bitte versuche es später erneut.',
            'badimg' => 'Dieses Bildformat kann nicht gelesen werden. Bitte nutze JPG oder PNG.', 'total' => 'Geschätzt', 'privacy' => 'Datenschutzerklärung',
            'protein' => 'Eiweiß', 'carbs' => 'Kohlenhydrate', 'fat' => 'Fett', 'confidence' => 'Sicherheit',
            'low' => 'niedrig', 'medium' => 'mittel', 'high' => 'hoch', 'disclaimer' => 'Alle Werte sind Schätzungen aus einem Foto und keine medizinische Beratung.',
        );
        $en = array(
            'title' => 'How many calories are on your plate?', 'photo' => 'Take or choose a photo', 'send' => 'Analyze plate',
            'wait' => 'Analyzing your photo …', 'none' => 'No food was found in the photo.', 'error' => 'That did not work. Please try again later.',
            'badimg' => 'This image format cannot be read. Please use JPG or PNG.', 'total' => 'Estimated', 'privacy' => 'Privacy policy',
            'protein' => 'Protein', 'carbs' => 'Carbs', 'fat' => 'Fat', 'confidence' => 'Confidence',
            'low' => 'low', 'medium' => 'medium', 'high' => 'high', 'disclaimer' => 'All values are estimates from a photo and not medical advice.',
        );
        return 'en_US' === $lang ? $en : $de;
    }

    public function shortcode( $atts ): string {
        if ( ! self::allowed() ) {
            return '';
        }
        $s    = MRS_AICP_Settings::get_all();
        $lang = $s['default_language'];
        $t    = self::texts( $lang );
        wp_enqueue_style( 'mrs-aicp', MRS_AICP_URL . 'assets/frontend.css', array(), MRS_AICP_VERSION );
        wp_enqueue_script( 'mrs-aicp', MRS_AICP_URL . 'assets/frontend.js', array(), MRS_AICP_VERSION, true );
        wp_localize_script( 'mrs-aicp', 'mrsAicp', array(
            'url' => esc_url_raw( rest_url( 'mrs-ai-calorie/v1/analyze' ) ),
            // Only logged-in users need a nonce; cached pages would otherwise serve expired ones.
            'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
            't' => $t,
        ) );
        $consent = $s[ 'en_US' === $lang ? 'consent_text_en' : 'consent_text_de' ];
        ob_start();
        ?>
        <div class="mrs-aicp">
            <h3><?php echo esc_html( $t['title'] ); ?></h3>
            <form>
                <label class="mrs-aicp-file"><?php echo esc_html( $t['photo'] ); ?><input type="file" accept="image/*" required></label>
                <img alt="" hidden>
                <?php if ( $s['consent_required'] ) : ?>
                    <label><input type="checkbox" name="consent" value="1" required> <?php echo esc_html( $consent ); ?></label>
                <?php endif; ?>
                <?php if ( $s['privacy_url'] ) : ?>
                    <a href="<?php echo esc_url( $s['privacy_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $t['privacy'] ); ?></a>
                <?php endif; ?>
                <button type="submit"><?php echo esc_html( $t['send'] ); ?></button>
            </form>
            <div class="mrs-aicp-result" aria-live="polite"></div>
            <p class="mrs-aicp-note"><?php echo esc_html( $t['disclaimer'] ); ?></p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function routes(): void {
        register_rest_route( 'mrs-ai-calorie/v1', '/analyze', array(
            'methods' => 'POST',
            'callback' => array( $this, 'analyze' ),
            'permission_callback' => static function () { return self::allowed(); },
        ) );
    }

    /** Counts attempts per visitor. Only a salted hash of the IP address is kept, for at most one day. */
    private static function within_limits( array $s ): bool {
        $id    = substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt( 'nonce' ) ), 0, 32 );
        $hour  = 'mrs_aicp_h_' . $id . gmdate( 'YmdH' );
        $day   = 'mrs_aicp_d_' . $id . gmdate( 'Ymd' );
        $hours = (int) get_transient( $hour );
        $days  = (int) get_transient( $day );
        if ( $hours >= $s['hourly_limit'] || $days >= $s['daily_limit'] ) {
            return false;
        }
        set_transient( $hour, $hours + 1, HOUR_IN_SECONDS );
        set_transient( $day, $days + 1, DAY_IN_SECONDS );
        return true;
    }

    /** add_option is atomic, so each slot can only be taken once. */
    private static function take_slot( int $max, int $timeout ): string {
        for ( $i = 0; $i < $max; $i++ ) {
            $name  = 'mrs_aicp_slot_' . $i;
            $since = (int) get_option( $name, 0 );
            if ( $since && time() - $since > 3 * $timeout + 60 ) {
                delete_option( $name );
            }
            if ( add_option( $name, time(), '', false ) ) {
                return $name;
            }
        }
        return '';
    }

    public function analyze( WP_REST_Request $request ) {
        $s    = MRS_AICP_Settings::get_all();
        $file = $request->get_file_params()['photo'] ?? array();
        if ( $s['consent_required'] && '1' !== $request->get_param( 'consent' ) ) {
            return new WP_Error( 'mrs_aicp_consent', 'Bitte stimme der Verarbeitung zu.', array( 'status' => 400 ) );
        }
        if ( UPLOAD_ERR_OK !== ( $file['error'] ?? -1 ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new WP_Error( 'mrs_aicp_upload', 'Upload fehlgeschlagen.', array( 'status' => 400 ) );
        }
        if ( ! self::within_limits( $s ) ) {
            return new WP_Error( 'mrs_aicp_rate', 'Du hast das Analyse-Limit erreicht. Bitte versuche es später wieder.', array( 'status' => 429 ) );
        }
        $slot = self::take_slot( (int) $s['max_parallel_requests'], (int) $s['api_timeout'] );
        if ( ! $slot ) {
            return new WP_Error( 'mrs_aicp_busy', 'Gerade ist viel los. Bitte versuche es gleich noch einmal.', array( 'status' => 503 ) );
        }
        try {
            $result = MRS_AICP_Analyzer::analyze( $file['tmp_name'], $s['default_language'], true );
        } finally {
            delete_option( $slot );
        }
        if ( is_wp_error( $result ) ) {
            // Provider details stay internal.
            return new WP_Error( 'mrs_aicp_failed', self::texts( $s['default_language'] )['error'], array( 'status' => 502 ) );
        }
        return rest_ensure_response( array_intersect_key( $result, array_flip( array( 'status', 'items', 'totals', 'notes' ) ) ) );
    }
}
