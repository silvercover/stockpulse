<?php

namespace StockPulse;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Deactivator {

    public static function deactivate(): void {
        if ( function_exists( 'as_unschedule_all_actions' ) ) {
            as_unschedule_all_actions( 'stockpulse_send_batch_notifications' );
            as_unschedule_all_actions( 'stockpulse_continue_notifications' );
            as_unschedule_all_actions( 'stockpulse_cleanup_expired' );
        }

        delete_option( 'stockpulse_rewrite_rules_flushed' );
        flush_rewrite_rules();
    }
}
