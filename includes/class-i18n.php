<?php

namespace AutoRestockNotifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class I18n {

    public function load_textdomain(): void {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
        load_plugin_textdomain(
            'auto-restock-notifier',
            false,
            dirname( AUTO_RESTOCK_NOTIFIER_BASENAME ) . '/languages/'
        );
    }
}
