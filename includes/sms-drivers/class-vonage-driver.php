<?php

namespace AutoRestockNotifier\SmsDrivers;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Vonage (Nexmo) SMS Driver
 *
 * Uses Vonage SMS REST API:
 * Send:    POST https://rest.nexmo.com/sms/json
 * Balance: GET  https://rest.nexmo.com/account/get-balance
 */
class VonageDriver
{
    private string $api_key;
    private string $api_secret;
    private string $base_url = 'https://rest.nexmo.com/';

    public function __construct(string $api_key, string $api_secret)
    {
        $this->api_key    = trim($api_key);
        $this->api_secret = trim($api_secret);
    }

    /**
     * Send a plain text / unicode SMS via Vonage.
     *
     * @param string $from    Sender ID or phone number.
     * @param string $to      Recipient phone number.
     * @param string $message Message body.
     */
    public function send(string $from, string $to, string $message): array
    {
        $endpoint = $this->base_url . 'sms/json';
        $to       = $this->normalize_phone($to);

        $body = array(
            'api_key'    => $this->api_key,
            'api_secret' => $this->api_secret,
            'from'       => trim($from),
            'to'         => $to,
            'text'       => $message,
        );

        // Use unicode mode for non-ASCII characters (e.g. Persian/UTF-8).
        if (preg_match('/[^\x00-\x7F]/', $message)) {
            $body['type'] = 'unicode';
        }

        $response = wp_remote_post($endpoint, array(
            'body'    => $body,
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (! is_array($data) || empty($data['messages'][0])) {
            return array(
                'success' => false,
                'message' => __('Invalid response from Vonage.', 'auto-restock-notifier'),
            );
        }

        $msg = $data['messages'][0];
        if (isset($msg['status']) && (string) $msg['status'] === '0') {
            return array(
                'success'    => true,
                'message'    => __('SMS sent successfully via Vonage.', 'auto-restock-notifier'),
                'message_id' => $msg['message-id'] ?? '',
            );
        }

        $error_text = $msg['error-text'] ?? __('Failed to send SMS via Vonage.', 'auto-restock-notifier');
        $error_code = $msg['status'] ?? '';

        return array(
            'success' => false,
            'message' => sprintf('Vonage Error [%s]: %s', $error_code, $error_text),
        );
    }

    /**
     * Check account balance — used by the Test Connection button.
     */
    public function get_account_balance(): array
    {
        $endpoint = add_query_arg(
            array(
                'api_key'    => $this->api_key,
                'api_secret' => $this->api_secret,
            ),
            $this->base_url . 'account/get-balance'
        );

        $response = wp_remote_get($endpoint, array(
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (! is_array($data)) {
            $data = array();
        }

        if ($code === 200 && isset($data['value'])) {
            return array(
                'success' => true,
                'balance' => (float) $data['value'],
                'message' => sprintf(
                    /* translators: %s: remaining Vonage account balance in EUR */
                    __('Vonage connection successful! Balance: %s EUR', 'auto-restock-notifier'),
                    number_format_i18n((float) $data['value'], 2)
                ),
            );
        }

        return array(
            'success' => false,
            'message' => $data['error-code-label'] ?? __('Vonage authentication failed.', 'auto-restock-notifier'),
        );
    }

    /**
     * Normalize phone number to E.164 digits without leading '+' (as required by Vonage SMS API).
     */
    private function normalize_phone(string $phone): string
    {
        $phone = trim($phone);

        if (strpos($phone, '+') === 0) {
            return preg_replace('/[^0-9]/', '', substr($phone, 1));
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (strpos($phone, '00') === 0) {
            return substr($phone, 2);
        }

        if (strpos($phone, '98') === 0 && strlen($phone) >= 12) {
            return $phone;
        }

        if (strpos($phone, '0') === 0) {
            return '98' . substr($phone, 1);
        }

        if (strlen($phone) === 10 && strpos($phone, '9') === 0) {
            return '98' . $phone;
        }

        return $phone;
    }
}
