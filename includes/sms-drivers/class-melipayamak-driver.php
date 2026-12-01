<?php

namespace SilvercoverSmsStock\SmsDrivers;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MelipayamakDriver {

    private string $username;
    private string $password;
    private string $base_url = 'https://rest.payamak-panel.com/api/SendSMS/';

    public function __construct( string $username, string $password ) {
        $this->username = $username;
        $this->password = $password;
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
        $endpoint = $this->base_url . 'SendSMS';

        $body = array(
            'username' => $this->username,
            'password' => $this->password,
            'from'     => $sender,
            'to'       => $phone,
            'text'     => $message,
            'isFlash'  => false,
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

        // MeliPayamak returns RetStatus=1 for success
        $ret_status = $data['RetStatus'] ?? 0;
        $str_status = $data['StrRetStatus'] ?? '';

        if ( $code === 200 && (int) $ret_status === 1 ) {
            return array(
                'success' => true,
                'message' => __( 'SMS sent successfully via MeliPayamak.', 'silvercover-sms-stock' ),
            );
        }

        return array(
            'success' => false,
            'message' => ! empty( $str_status )
                ? $str_status
                : __( 'Unknown error from MeliPayamak.', 'silvercover-sms-stock' ),
        );
    }

    /**
     * Send SMS using a pattern/template (BodyId).
     *
     * MeliPayamak pattern format:
     * Template text: "سلام name; محصول product; با قیمت price; موجود شد. لینک: url;"
     * Parameters are separated by semicolons.
     *
     * @param string $phone   Recipient phone number.
     * @param string $body_id Pattern/Template ID from MeliPayamak panel.
     * @param array  $params  Ordered parameter values (semicolon-separated in API).
     * @return array [ 'success' => bool, 'message' => string ]
     */
    public function send_by_base_number( string $phone, string $body_id, array $params ): array {
        $endpoint = $this->base_url . 'BaseServiceNumber';

        $body = array(
            'username' => $this->username,
            'password' => $this->password,
            'to'       => $phone,
            'bodyId'   => (int) $body_id,
            'text'     => implode( ';', $params ),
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

        $ret_status = $data['RetStatus'] ?? 0;
        $str_status = $data['StrRetStatus'] ?? '';

        if ( $code === 200 && (int) $ret_status === 1 ) {
            return array(
                'success' => true,
                'message' => __( 'SMS sent successfully via MeliPayamak pattern.', 'silvercover-sms-stock' ),
            );
        }

        return array(
            'success' => false,
            'message' => ! empty( $str_status )
                ? $str_status
                : __( 'Failed to send SMS via MeliPayamak pattern.', 'silvercover-sms-stock' ),
        );
    }

    /**
     * Get account credit/balance.
     *
     * @return array [ 'success' => bool, 'message' => string, 'credit' => float ]
     */
    public function get_credit(): array {
        $endpoint = $this->base_url . 'GetCredit';

        $body = array(
            'username' => $this->username,
            'password' => $this->password,
        );

        $response = $this->request( $endpoint, $body );

        if ( is_wp_error( $response ) ) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
                'credit'  => 0,
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 200 && isset( $data['Value'] ) ) {
            $credit = (float) str_replace( ',', '', $data['Value'] );

            if ( $credit >= 0 ) {
                return array(
                    'success' => true,
                    'message' => __( 'Connection successful.', 'silvercover-sms-stock' ),
                    'credit'  => $credit,
                );
            }
        }

        return array(
            'success' => false,
            'message' => $data['StrRetStatus'] ?? __( 'Failed to get credit. Check username/password.', 'silvercover-sms-stock' ),
            'credit'  => 0,
        );
    }

    /**
     * Make HTTP request to MeliPayamak API.
     *
     * @param string $endpoint API endpoint URL.
     * @param array  $body     Request body.
     * @return array|\WP_Error
     */
    private function request( string $endpoint, array $body ) {
        return wp_remote_post( $endpoint, array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
        ) );
    }
}
