<?php

namespace AutoRestockNotifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class RateLimiter {

    /**
     * Check if the given IP has exceeded the subscription rate limit.
     */
    public function is_rate_limited( string $ip_address ): bool {
        $max_per_hour = absint( get_option( 'auto_restock_notifier_rate_limit', 5 ) );

        if ( $max_per_hour <= 0 ) {
            return false;
        }

        global $wpdb;
        $table = Database::get_subscriptions_table();

        $one_hour_ago = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE ip_address = %s AND created_at >= %s",
                $ip_address,
                $one_hour_ago
            )
        );

        return $count >= $max_per_hour;
    }
}
