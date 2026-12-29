<?php
defined( 'ABSPATH' ) || exit;

/** Usage log, daily statistics and global limits. Times are stored in UTC. */
final class MRS_AICP_Usage {
    private static function since( string $start ): array {
        global $wpdb;
        $utc = ( new DateTimeImmutable( $start, wp_timezone() ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
        return (array) $wpdb->get_row( $wpdb->prepare(
            "SELECT COALESCE(SUM(status = 'success'),0) AS analyses, COALESCE(SUM(estimated_cost),0) AS cost FROM {$wpdb->prefix}mrs_aicp_usage WHERE created_at >= %s",
            $utc
        ), ARRAY_A );
    }

    /** Figures for the overview tab. Periods follow the site's time zone, neurons the UTC day. */
    public static function statistics(): array {
        global $wpdb;
        $periods = array( 'Heute' => wp_date( 'Y-m-d' ), 'Letzte 7 Tage' => wp_date( 'Y-m-d', time() - 6 * DAY_IN_SECONDS ), 'Letzte 30 Tage' => wp_date( 'Y-m-d', time() - 29 * DAY_IN_SECONDS ), 'Gesamt' => '1970-01-01' );
        $rows    = array();
        foreach ( $periods as $label => $from ) {
            $rows[ $label ] = (array) $wpdb->get_row( $wpdb->prepare(
                "SELECT COALESCE(SUM(successful_analyses),0) AS ok, COALESCE(SUM(failed_analyses),0) AS failed, COALESCE(SUM(total_tokens),0) AS tokens FROM {$wpdb->prefix}mrs_aicp_daily_stats WHERE stat_date >= %s",
                $from
            ), ARRAY_A );
        }
        $cf = (array) $wpdb->get_row( $wpdb->prepare(
            "SELECT COALESCE(SUM(input_tokens),0) AS input, COALESCE(SUM(output_tokens),0) AS output, COALESCE(SUM(status = 'success'),0) AS ok FROM {$wpdb->prefix}mrs_aicp_usage WHERE provider = 'cloudflare' AND created_at >= %s",
            gmdate( 'Y-m-d 00:00:00' )
        ), ARRAY_A );
        // Rates of the default model @cf/google/gemma-4-26b-a4b-it.
        $used = ( (int) ( $cf['input'] ?? 0 ) * 9091 + (int) ( $cf['output'] ?? 0 ) * 27273 ) / 1000000;
        $ok   = (int) ( $cf['ok'] ?? 0 );
        return array( 'periods' => $rows, 'neurons' => (int) ceil( $used ), 'per_analysis' => $ok ? $used / $ok : 0.0, 'today' => (int) self::since( 'today' )['analyses'] );
    }

    public static function limit_reached( array $s ): string {
        $day = self::since( 'today' );
        if ( (int) $day['analyses'] >= (int) $s['global_daily_limit'] ) {
            return __( 'Globales Tageslimit für Analysen erreicht.', 'mrs-ai-calorie-plate' );
        }
        if ( (float) $s['daily_cost_limit'] > 0 && (float) $day['cost'] >= (float) $s['daily_cost_limit'] ) {
            return __( 'Tages-Kostenlimit erreicht.', 'mrs-ai-calorie-plate' );
        }
        if ( (float) $s['monthly_cost_limit'] > 0 && (float) self::since( 'first day of this month midnight' )['cost'] >= (float) $s['monthly_cost_limit'] ) {
            return __( 'Monats-Kostenlimit erreicht.', 'mrs-ai-calorie-plate' );
        }
        return '';
    }

    public static function record( string $provider, string $model, string $error, int $in, int $out, float $cost ): void {
        global $wpdb;
        $ok = '' === $error;
        $wpdb->insert( $wpdb->prefix . 'mrs_aicp_usage', array(
            'created_at' => gmdate( 'Y-m-d H:i:s' ), 'provider' => $provider, 'model' => $model, 'status' => $ok ? 'success' : 'failed',
            'input_tokens' => $in, 'output_tokens' => $out, 'total_tokens' => $in + $out, 'estimated_cost' => $cost,
        ) );
        $wpdb->query( $wpdb->prepare(
            "INSERT INTO {$wpdb->prefix}mrs_aicp_daily_stats (stat_date, provider, successful_analyses, failed_analyses, input_tokens, output_tokens, total_tokens, estimated_cost)
             VALUES (%s, %s, %d, %d, %d, %d, %d, %f)
             ON DUPLICATE KEY UPDATE successful_analyses = successful_analyses + VALUES(successful_analyses), failed_analyses = failed_analyses + VALUES(failed_analyses),
             input_tokens = input_tokens + VALUES(input_tokens), output_tokens = output_tokens + VALUES(output_tokens), total_tokens = total_tokens + VALUES(total_tokens), estimated_cost = estimated_cost + VALUES(estimated_cost)",
            wp_date( 'Y-m-d' ), $provider, $ok ? 1 : 0, $ok ? 0 : 1, $in, $out, $in + $out, $cost
        ) );
    }

    /** Deletes log rows older than the retention period, but never the current month (needed for the cost limit). */
    public static function cleanup(): void {
        global $wpdb;
        $days = max( 32, (int) MRS_AICP_Settings::get( 'log_retention_days', 90 ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}mrs_aicp_usage WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
    }
}
