<?php

namespace AutoRestockNotifier\Interfaces;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

interface NotificationChannelInterface {

    /**
     * Send a notification.
     *
     * @param string $phone     Recipient identifier (phone number).
     * @param array  $variables Template variables.
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function send( string $phone, array $variables = array() ): array;
}
