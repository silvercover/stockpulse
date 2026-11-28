<?php

namespace AutoRestockNotifier\SmsDrivers;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class KavenegarDriver {

    private string $api_key;
    private string $base_url = 'https://api.kavenegar.com/v1/';

    public function __construct( string $api_key ) {
        $this->api_key = $api_key;
    }

    /**
     * Send a plain text SMS.
     *
     * @param string $sender  Sender line number.
     * @param string $phone   Recipient phone number.
     * @param string $message Message text.
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function send( string $sender, string $phone, string $message ): array {
        $endpoint = $this->base_url . $this->api_key . '/sms/send.json';

        $body = array(
            'sender'   => $sender,
            'receptor' => $phone,
            'message'  => $message,
        );

        $response = $this->request( $endpoint, $body );

        return $this->parse_response( $response, __( 'SMS sent successfully via Kavenegar.', 'auto-restock-notifier' ) );
    }

    /**
     * Send SMS using Verify/Lookup (Pattern) method.
     *
     * @param string      $phone        Recipient phone number.
     * @param string      $template     Pattern/Template name.
     * @param string      $token        First token (product_name).
     * @param string      $token2       Second token (product_price).
     * @param string      $token3       Third token (product_url).
     * @param string|null $token10      Optional token10 (variation_name).
     * @param string|null $token20      Optional token20 (customer_name).
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function verify_lookup(
        string $phone,
        string $template,
        string $token,
        string $token2 = '',
        string $token3 = '',
        ?string $token10 = null,
        ?string $token20 = null
    ): array {
        $endpoint = $this->base_url . $this->api_key . '/verify/lookup.json';

        $body = array(
            'receptor' => $phone,
            'template' => $template,
            'token'    => $token,
        );

        if ( ! empty( $token2 ) ) {
            $body['token2'] = $token2;
        }

        if ( ! empty( $token3 ) ) {
            $body['token3'] = $token3;
        }

        if ( $token10 !== null && $token10 !== '' ) {
            $body['token10'] = $token10;
        }

        if ( $token20 !== null && $token20 !== '' ) {
            $body['token20'] = $token20;
        }

        $response = $this->request( $endpoint, $body );

        return $this->parse_response( $response, __( 'SMS sent successfully via Kavenegar pattern.', 'auto-restock-notifier' ) );
    }

    /**
     * Get account info to verify API key.
     *
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function get_account_info(): array {
        $endpoint = $this->base_url . $this->api_key . '/account/info.json';

        $response = $this->request( $endpoint, array(), 'GET' );

        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        $return_status = $data['return']['status'] ?? 0;

        if ( $code === 200 && (int) $return_status === 200 ) {
            $remaining = $data['entries']['remaincredit'] ?? 0;
            return array(
                'success' => true,
                'message' => sprintf(
                    /* translators: %s: remaining credit */
                    __( 'Kavenegar connection successful! Remaining credit: %s', 'auto-restock-notifier' ),
                    number_format_i18n( (float) $remaining )
                ),
            );
        }

        $error_message = $data['return']['message'] ?? __( 'Failed to connect to Kavenegar.', 'auto-restock-notifier' );

        return array(
            'success' => false,
            'message' => $error_message,
        );
    }

    /**
     * Parse Kavenegar API response.
     *
     * @param array|\WP_Error $response
     * @param string          $success_message
     * @return array
     */
    private function parse_response( $response, string $success_message ): array {
        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        $return_status = $data['return']['status'] ?? 0;

        if ( $code === 200 && (int) $return_status === 200 ) {
            return array(
                'success' => true,
                'message' => $success_message,
            );
        }

        $error_message = $data['return']['message'] ?? __( 'Unknown error from Kavenegar.', 'auto-restock-notifier' );

        // Map common Kavenegar error codes
        $status_code = (int) $return_status;
        $error_map   = array(
            401 => __( 'Invalid API key.', 'auto-restock-notifier' ),
            402 => __( 'Account is disabled.', 'auto-restock-notifier' ),
            403 => __( 'Insufficient credit.', 'auto-restock-notifier' ),
            404 => __( 'Invalid template name.', 'auto-restock-notifier' ),
            406 => __( 'Required parameters are missing.', 'auto-restock-notifier' ),
            411 => __( 'Invalid phone number.', 'auto-restock-notifier' ),
            418 => __( 'Too many requests. Please try again later.', 'auto-restock-notifier' ),
            422 => __( 'Template not found or not approved.', 'auto-restock-notifier' ),
        );

        if ( isset( $error_map[ $status_code ] ) ) {
            $error_message = $error_map[ $status_code ];
        }

        return array(
            'success' => false,
            'message' => $error_message,
        );
    }

    /**
     * Make HTTP request to Kavenegar API.
     *
     * @param string $endpoint API endpoint URL.
     * @param array  $body     Request body.
     * @param string $method   HTTP method.
     * @return array|\WP_Error
     */
    private function request( string $endpoint, array $body = array(), string $method = 'POST' ) {
        $args = array(
            'method'  => $method,
            'timeout' => 30,
            'headers' => array(
                'Accept' => 'application/json',
            ),
        );

        if ( $method === 'POST' && ! empty( $body ) ) {
            $args['body'] = $body;
        } elseif ( $method === 'GET' && ! empty( $body ) ) {
            $endpoint = add_query_arg( $body, $endpoint );
        }

        return wp_remote_request( $endpoint, $args );
    }
}
