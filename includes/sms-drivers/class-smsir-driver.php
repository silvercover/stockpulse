<?php

namespace SilvercoverSmsStock\SmsDrivers;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SmsirDriver {

    private string $api_key;
    private string $base_url = 'https://api.sms.ir/v1/';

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
        $endpoint = $this->base_url . 'send';

        $body = array(
            'lineNumber' => $sender,
            'messageText' => $message,
            'mobiles'     => array( $phone ),
        );

        $response = $this->request( $endpoint, $body );

        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 200 && isset( $data['status'] ) && (int) $data['status'] === 1 ) {
            return array(
                'success' => true,
                'message' => __( 'SMS sent successfully.', 'silvercover-sms-stock' ),
            );
        }

        $error_message = $data['message'] ?? __( 'Unknown error from SMS.ir', 'silvercover-sms-stock' );

        return array(
            'success' => false,
            'message' => $error_message,
        );
    }

    /**
     * Send SMS using a verified template (pattern).
     *
     * SMS.ir uses template IDs and parameters like:
     * Template text: "سلام #NAME#، محصول #PRODUCT# موجود شد. قیمت: #PRICE# لینک: #URL#"
     *
     * @param string $phone      Recipient phone number.
     * @param int    $template_id Template ID from SMS.ir panel.
     * @param array  $parameters  Key-value pairs matching template parameters.
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function verify( string $phone, int $template_id, array $parameters ): array {
        $endpoint = $this->base_url . 'send/verify';

        // Convert parameters to SMS.ir format
        $params = array();
        foreach ( $parameters as $name => $value ) {
            $params[] = array(
                'name'  => strtoupper( $name ),
                'value' => (string) $value,
            );
        }

        $body = array(
            'mobile'     => $phone,
            'templateId' => $template_id,
            'parameters' => $params,
        );

        $response = $this->request( $endpoint, $body );

        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 200 && isset( $data['status'] ) && (int) $data['status'] === 1 ) {
            return array(
                'success' => true,
                'message' => __( 'SMS sent successfully via template.', 'silvercover-sms-stock' ),
            );
        }

        $error_message = $data['message'] ?? __( 'Unknown error from SMS.ir', 'silvercover-sms-stock' );

        return array(
            'success' => false,
            'message' => $error_message,
        );
    }

    /**
     * Get account credit/balance.
     *
     * @return array [ 'success' => bool, 'message' => string, 'credit' => float ]
     */
    public function get_credit(): array {
        $endpoint = $this->base_url . 'credit';

        $response = $this->request( $endpoint, null, 'GET' );

        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
                'credit'  => 0,
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 200 && isset( $data['status'] ) && (int) $data['status'] === 1 ) {
            return array(
                'success' => true,
                'message' => __( 'Connection successful.', 'silvercover-sms-stock' ),
                'credit'  => (float) ( $data['data'] ?? 0 ),
            );
        }

        return array(
            'success' => false,
            'message' => $data['message'] ?? __( 'Failed to get credit.', 'silvercover-sms-stock' ),
            'credit'  => 0,
        );
    }

    /**
     * Make HTTP request to SMS.ir API.
     *
     * @param string      $endpoint API endpoint URL.
     * @param array|null  $body     Request body (null for GET).
     * @param string      $method   HTTP method.
     * @return array|\WP_Error
     */
    private function request( string $endpoint, ?array $body = null, string $method = 'POST' ) {
        $args = array(
            'method'  => $method,
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'x-api-key'    => $this->api_key,
            ),
        );

        if ( $body !== null && $method === 'POST' ) {
            $args['body'] = wp_json_encode( $body );
        }

        return wp_remote_request( $endpoint, $args );
    }
}
