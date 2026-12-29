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
            'sub' => 'Ein Foto genügt, um eine Einschätzung deiner Nährwerte zu erhalten.', 'shoot' => 'Dein Essen fotografieren', 'choose' => 'Foto auswählen', 'meal' => 'Deine Mahlzeit',
            'breakfast' => 'Frühstück', 'lunch' => 'Mittag', 'dinner' => 'Abend', 'snack' => 'Snack', 'need' => 'Bitte wähle zuerst ein Foto.', 'tip' => 'KI-Tipp', 'breakdown' => 'Nährwerte im Überblick', 'details' => 'Alle Lebensmittel',
            'fiber' => 'Ballaststoffe', 'sugar' => 'Zugesetzter Zucker', 'processing' => 'Verarbeitungsgrad', 'moderate' => 'mittel', 'adjust' => 'Portionen anpassen', 'scan' => 'Barcode fotografieren', 'code' => 'oder Nummer eingeben', 'find' => 'Suchen', 'nocode' => 'Kein Barcode erkannt. Bitte näher herangehen oder die Nummer eingeben.',
            'label' => 'Von der KI vom Etikett gelesen. Bitte mit der Packung vergleichen.', 'estimate' => 'Aus dem Foto geschätzt.', 'database' => 'Daten: Open Food Facts (ODbL)', 'serving' => 'Portion', 'package' => 'Ganze Packung', 'ref' => 'Einordnung bezogen auf deine Mahlzeit bei etwa 2.000 kcal am Tag.',
            'title' => 'Analysiere deinen Teller.', 'photo' => 'Foto aufnehmen oder auswählen', 'send' => 'Jetzt analysieren',
            'wait' => 'Dein Foto wird analysiert …', 'none' => 'Auf dem Foto wurde kein Essen erkannt.', 'error' => 'Das hat leider nicht geklappt. Bitte versuche es später erneut.',
            'badimg' => 'Dieses Bildformat kann nicht gelesen werden. Bitte nutze JPG oder PNG.', 'total' => 'Geschätzt', 'privacy' => 'Datenschutzerklärung',
            'protein' => 'Eiweiß', 'carbs' => 'Kohlenhydrate', 'fat' => 'Fett', 'confidence' => 'Sicherheit',
            'low' => 'niedrig', 'medium' => 'mittel', 'high' => 'hoch', 'disclaimer' => 'Alle Werte sind Schätzungen aus einem Foto und keine medizinische Beratung.',
        );
        $en = array(
            'sub' => 'One photo is enough to estimate your nutrition values.', 'shoot' => 'Photograph your food', 'choose' => 'Choose photo', 'meal' => 'Your meal',
            'breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner', 'snack' => 'Snack', 'need' => 'Please choose a photo first.', 'tip' => 'AI tip', 'breakdown' => 'Nutrition breakdown', 'details' => 'All foods',
            'fiber' => 'Fiber', 'sugar' => 'Added sugar', 'processing' => 'Processing level', 'moderate' => 'moderate', 'adjust' => 'Adjust portions', 'scan' => 'Photograph barcode', 'code' => 'or enter the number', 'find' => 'Search', 'nocode' => 'No barcode found. Move closer or enter the number.',
            'label' => 'Read from the label by AI. Please compare with the package.', 'estimate' => 'Estimated from the photo.', 'database' => 'Data: Open Food Facts (ODbL)', 'serving' => 'Serving', 'package' => 'Whole package', 'ref' => 'Rated for this meal within about 2,000 kcal a day.',
            'title' => 'Analyze your plate.', 'photo' => 'Take or choose a photo', 'send' => 'Analyze plate',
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
            'product' => esc_url_raw( rest_url( 'mrs-ai-calorie/v1/product/' ) ),
            'zxing' => MRS_AICP_URL . 'assets/zxing.min.js?ver=0.21.3',
            // Only logged-in users need a nonce; cached pages would otherwise serve expired ones.
            'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
            't' => $t,
        ) );
        $consent = $s[ 'en_US' === $lang ? 'consent_text_en' : 'consent_text_de' ];
        ob_start();
        ?>
        <div class="mrs-aicp">
            <h3><?php echo esc_html( $t['title'] ); ?></h3>
            <p><?php echo esc_html( $t['sub'] ); ?></p>
            <form>
                <div class="mrs-aicp-drop">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                    <strong><?php echo esc_html( $t['shoot'] ); ?></strong>
                    <img alt="" hidden>
                    <label class="mrs-aicp-btn"><?php echo esc_html( $t['choose'] ); ?><input type="file" accept="image/*"></label>
                </div>
                <fieldset><legend><?php echo esc_html( $t['meal'] ); ?></legend>
                    <?php foreach ( array( 'breakfast' => '🌅', 'lunch' => '☀️', 'dinner' => '🌇', 'snack' => '🍪' ) as $meal => $icon ) : ?>
                        <label><input type="radio" name="meal" value="<?php echo esc_attr( $meal ); ?>"><span><i aria-hidden="true"><?php echo esc_html( $icon ); ?></i><?php echo esc_html( $t[ $meal ] ); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <div class="mrs-aicp-barcode">
                    <label class="mrs-aicp-btn"><?php echo esc_html( $t['scan'] ); ?><input type="file" accept="image/*" capture="environment"></label>
                    <input type="text" inputmode="numeric" maxlength="14" placeholder="<?php echo esc_attr( $t['code'] ); ?>" aria-label="<?php echo esc_attr( $t['code'] ); ?>">
                    <button type="button"><?php echo esc_html( $t['find'] ); ?></button>
                </div>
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
        register_rest_route( 'mrs-ai-calorie/v1', '/product/(?P<code>\d{8,14})', array(
            'methods' => 'GET',
            'callback' => array( $this, 'product' ),
            'permission_callback' => static function () { return self::allowed(); },
        ) );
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

    /** The meal's share of adult daily reference amounts (about 2,000 kcal). */
    private static function reference( int $share ): array {
        $daily = array( 'protein_g' => 50, 'fiber_g' => 25, 'added_sugar_g' => 50, 'fat_g' => 70, 'carbs_g' => 260 );
        return array_map( static function ( $amount ) use ( $share ) { return $amount * max( 5, $share ) / 100; }, $daily );
    }

    public function product( WP_REST_Request $request ) {
        $result = MRS_AICP_Products::find( (string) $request['code'] );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        $meal          = sanitize_key( (string) $request->get_param( 'meal' ) );
        $result['ref'] = self::reference( (int) ( MRS_AICP_Settings::get( 'meal_distribution' )[ $meal ] ?? 30 ) );
        return rest_ensure_response( $result );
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
        $meal = sanitize_key( (string) $request->get_param( 'meal' ) );
        try {
            $result = MRS_AICP_Analyzer::analyze( $file['tmp_name'], $s['default_language'], true, $meal );
        } finally {
            delete_option( $slot );
        }
        if ( is_wp_error( $result ) ) {
            // Provider details stay internal.
            return new WP_Error( 'mrs_aicp_failed', self::texts( $s['default_language'] )['error'], array( 'status' => 502 ) );
        }
        $result['ref'] = self::reference( (int) ( $s['meal_distribution'][ $meal ] ?? 30 ) );
        return rest_ensure_response( array_intersect_key( $result, array_flip( array( 'status', 'source', 'package_g', 'title', 'tip', 'processing', 'ref', 'items', 'totals', 'notes' ) ) ) );
    }
}
