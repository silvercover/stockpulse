<?php

namespace SilvercoverSmsStock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class Database {

    const SUBSCRIPTIONS_TABLE    = 'silvercover_sms_stock_subscriptions';
    const NOTIFICATIONS_LOG_TABLE = 'silvercover_sms_stock_notifications_log';

    public static function get_subscriptions_table(): string {
        global $wpdb;
        return $wpdb->prefix . self::SUBSCRIPTIONS_TABLE;
    }

    public static function get_notifications_log_table(): string {
        global $wpdb;
        return $wpdb->prefix . self::NOTIFICATIONS_LOG_TABLE;
    }

    public static function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $subscriptions_table    = self::get_subscriptions_table();
        $notifications_table    = self::get_notifications_log_table();

        $sql_subscriptions = "CREATE TABLE {$subscriptions_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            variation_id BIGINT UNSIGNED DEFAULT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            phone VARCHAR(20) NOT NULL,
            channel VARCHAR(20) NOT NULL DEFAULT 'sms',
            status ENUM('active','notified','converted','cancelled','expired') NOT NULL DEFAULT 'active',
            ip_address VARCHAR(45) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            notified_at DATETIME DEFAULT NULL,
            converted_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            INDEX idx_product_status (product_id, status),
            INDEX idx_variation_status (variation_id, status),
            INDEX idx_phone (phone),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) {$charset_collate};";

        $sql_notifications = "CREATE TABLE {$notifications_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            subscription_id BIGINT UNSIGNED NOT NULL,
            channel VARCHAR(20) NOT NULL DEFAULT 'sms',
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            provider_response TEXT DEFAULT NULL,
            sent_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            INDEX idx_subscription_id (subscription_id),
            INDEX idx_status (status)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_subscriptions );
        dbDelta( $sql_notifications );
    }

    public static function drop_tables(): void {
        global $wpdb;
        $log_table = self::get_notifications_log_table();
        $sub_table = self::get_subscriptions_table();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->query( "DROP TABLE IF EXISTS {$log_table}" );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->query( "DROP TABLE IF EXISTS {$sub_table}" );
    }
}
