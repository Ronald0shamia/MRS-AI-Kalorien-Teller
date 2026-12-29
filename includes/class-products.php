<?php
defined( 'ABSPATH' ) || exit;

/** Barcode lookup in Open Food Facts (data licensed under ODbL). The visitor's browser never contacts them directly. */
final class MRS_AICP_Products {
    /** @return array|WP_Error Same shape as a photo analysis. */
    public static function find( string $code ) {
        $data = get_transient( 'mrs_aicp_off_' . $code );
        if ( ! is_array( $data ) ) {
            // All visitors share the server's IP: stay below 15 requests per minute.
            $slot  = 'mrs_aicp_off_rate_' . gmdate( 'YmdHi' );
            $count = (int) get_transient( $slot );
            if ( $count >= 15 ) {
                return new WP_Error( 'mrs_aicp_busy', 'Gerade ist viel los. Bitte versuche es in einer Minute noch einmal.', array( 'status' => 503 ) );
            }
            set_transient( $slot, $count + 1, 120 );
            $response = wp_remote_get(
                'https://world.openfoodfacts.org/api/v2/product/' . $code . '.json?fields=product_name,product_name_de,brands,product_quantity,serving_quantity,nutriments,nova_group',
                array( 'timeout' => 15, 'user-agent' => 'MRS-AI-Kalorien-Teller/' . MRS_AICP_VERSION . ' (' . get_option( 'admin_email' ) . ')' )
            );
            $status = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
            if ( 200 !== $status && 404 !== $status ) {
                return new WP_Error( 'mrs_aicp_off', 'Die Produktdatenbank ist gerade nicht erreichbar.', array( 'status' => 502 ) );
            }
            $data = (array) ( json_decode( wp_remote_retrieve_body( $response ), true )['product'] ?? array() );
            set_transient( 'mrs_aicp_off_' . $code, $data, DAY_IN_SECONDS );
        }
        $n    = (array) ( $data['nutriments'] ?? array() );
        $map  = array( 'kcal' => 'energy-kcal_100g', 'protein_g' => 'proteins_100g', 'carbs_g' => 'carbohydrates_100g', 'fat_g' => 'fat_100g', 'fiber_g' => 'fiber_100g', 'added_sugar_g' => 'added-sugars_100g' );
        $grams  = (float) ( $data['serving_quantity'] ?? 0 ) ?: 100.0;
        $values = array();
        foreach ( $map as $field => $key ) {
            $values[ $field ] = is_numeric( $n[ $key ] ?? null ) ? round( $n[ $key ] * $grams / 100, 1 ) : null;
        }
        if ( null === $values['kcal'] || null === $values['protein_g'] || null === $values['carbs_g'] || null === $values['fat_g'] ) {
            return new WP_Error( 'mrs_aicp_unknown', 'Produkt nicht gefunden oder ohne vollständige Nährwerte. Fotografiere am besten das Etikett.', array( 'status' => 404 ) );
        }
        $name = sanitize_text_field( trim( ( $data['brands'] ?? '' ) . ' ' . ( ( $data['product_name_de'] ?? '' ) ?: ( $data['product_name'] ?? '' ) ) ) );
        $nova = (int) ( $data['nova_group'] ?? 0 );
        return array(
            'status' => 'ok', 'source' => 'database', 'title' => $name, 'tip' => '', 'notes' => '',
            'processing' => $nova ? ( 4 === $nova ? 'high' : ( 3 === $nova ? 'moderate' : 'low' ) ) : '',
            'package_g' => (float) ( $data['product_quantity'] ?? 0 ),
            'items' => array( array( 'name' => $name, 'grams' => $grams ) + $values ),
            'totals' => $values,
        );
    }
}
