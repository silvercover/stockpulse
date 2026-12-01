<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

global $wpdb;

// Drop custom tables
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}silvercover_sms_stock_notifications_log" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}silvercover_sms_stock_subscriptions" );

// Delete all plugin options
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'auto\_restock\_notifier\_%'"
);

// Delete per-product meta
$wpdb->query(
    "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_silvercover_sms_stock_disabled'"
);

// Clear any scheduled Action Scheduler actions
if ( function_exists( 'as_unschedule_all_actions' ) ) {
    as_unschedule_all_actions( 'silvercover_sms_stock_send_batch_notifications' );
            as_unschedule_all_actions( 'silvercover_sms_stock_continue_notifications' );
    as_unschedule_all_actions( 'silvercover_sms_stock_cleanup_expired' );
}

// Delete transients
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_auto\_restock\_notifier\_%' OR option_name LIKE '_transient_timeout_auto\_restock\_notifier\_%'"
);
