<?php

namespace StockPulse;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class I18n {

    public function load_textdomain(): void {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
        load_plugin_textdomain(
            'stockpulse',
            false,
            dirname( STOCKPULSE_BASENAME ) . '/languages/'
        );
    }
}
