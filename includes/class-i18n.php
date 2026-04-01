<?php

namespace StockPulse;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class I18n {

    public function load_textdomain(): void {
        load_plugin_textdomain(
            'stockpulse',
            false,
            dirname( STOCKPULSE_BASENAME ) . '/languages/'
        );
    }
}
