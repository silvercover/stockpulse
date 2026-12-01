<?php

namespace SilvercoverSmsStock\Interfaces;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

interface SmsDriverInterface {

    /**
     * Send a plain text SMS.
     *
     * @param string $receptor Phone number.
     * @param string $message  Message body.
     * @param string $sender   Sender number.
     * @return array [ 'success' => bool, 'message' => string, 'raw' => mixed ]
     */
    public function send_plain( string $receptor, string $message, string $sender ): array;

    /**
     * Send a pattern-based (lookup) SMS.
     *
     * @param string $receptor Phone number.
     * @param string $pattern  Pattern/template name.
     * @param array  $tokens   Key-value pairs for pattern tokens.
     * @param string $sender   Sender number.
     * @return array [ 'success' => bool, 'message' => string, 'raw' => mixed ]
     */
    public function send_pattern( string $receptor, string $pattern, array $tokens, string $sender ): array;

    /**
     * Verify API credentials / connectivity.
     *
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function test_connection(): array;

    /**
     * @return string Driver identifier (e.g. 'kavenegar').
     */
    public function get_driver_id(): string;
}
