<?php

namespace AutoRestockNotifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Deactivator {

    public static function deactivate(): void {
        if ( function_exists( 'as_unschedule_all_actions' ) ) {
            as_unschedule_all_actions( 'auto_restock_notifier_send_batch_notifications' );
            as_unschedule_all_actions( 'auto_restock_notifier_continue_notifications' );
            as_unschedule_all_actions( 'auto_restock_notifier_cleanup_expired' );
        }

        delete_option( 'auto_restock_notifier_rewrite_rules_flushed' );

        global $wp_rewrite;
        if ( $wp_rewrite instanceof \WP_Rewrite ) {
            flush_rewrite_rules();
        }
    }
}
