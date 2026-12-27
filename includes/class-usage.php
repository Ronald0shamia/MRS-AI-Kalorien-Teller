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
