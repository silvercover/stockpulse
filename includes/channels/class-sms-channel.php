<?php

namespace StockPulse\Channels;

use StockPulse\Interfaces\NotificationChannelInterface;

if (! defined('ABSPATH')) {
    exit;
}

class SmsChannel implements NotificationChannelInterface
{

    public function send(string $phone, array $variables = array(), string $gateway = ''): array
    {
        if ($gateway === '') {
            $gateway = get_option('stockpulse_sms_gateway', 'kavenegar');
        }

        if (empty($phone)) {
            return array(
                'success' => false,
                'message' => __('Phone number is empty.', 'stockpulse'),
            );
        }

        try {
            switch ($gateway) {
                case 'kavenegar':
                    return $this->send_via_kavenegar($phone, $variables);

                case 'smsir':
                    return $this->send_via_smsir($phone, $variables);

                case 'melipayamak':
                    return $this->send_via_melipayamak($phone, $variables);

                default:
                    return apply_filters('stockpulse_send_sms_custom_gateway', array(
                        'success' => false,
                        'message' => __('Unknown SMS gateway.', 'stockpulse'),
                    ), $gateway, $phone, $variables);
            }
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }
    }

    /* =====================================================================
       Kavenegar — using KavenegarDriver (REST API)
       ===================================================================== */

    private function send_via_kavenegar(string $phone, array $variables): array
    {
        $api_key   = \StockPulse\Secrets::get('stockpulse_kavenegar_api_key');
        $sender    = get_option('stockpulse_kavenegar_sender', '');
        $send_mode = get_option('stockpulse_kavenegar_send_mode', 'pattern');

        if (empty($api_key)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar API key is not configured.', 'stockpulse'),
            );
        }

        $driver = new \StockPulse\SmsDrivers\KavenegarDriver($api_key);

        if ($send_mode === 'pattern') {
            return $this->kavenegar_send_pattern($driver, $phone, $variables);
        }

        return $this->kavenegar_send_plain($driver, $phone, $variables, $sender);
    }

    private function kavenegar_send_pattern($driver, string $phone, array $variables): array
    {
        $pattern_name = get_option('stockpulse_kavenegar_pattern_name', '');

        if (empty($pattern_name)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar pattern name is not configured.', 'stockpulse'),
            );
        }

        $token   = $variables['product_name'] ?? '';
        $token2  = $variables['product_price'] ?? '';
        $token3  = $variables['product_url'] ?? '';
        $token10 = $variables['variation_name'] ?? '';
        $token20 = $variables['customer_name'] ?? '';

        return $driver->verify_lookup(
            $phone,
            $pattern_name,
            $token,
            $token2,
            $token3,
            ! empty($token10) ? $token10 : null,
            ! empty($token20) ? $token20 : null
        );
    }

    private function kavenegar_send_plain($driver, string $phone, array $variables, string $sender): array
    {
        if (empty($sender)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar sender number is not configured.', 'stockpulse'),
            );
        }

        $message = $this->build_message(get_option('stockpulse_kavenegar_template', ''), $variables);
        if ($message === null) {
            return array(
                'success' => false,
                'message' => __('Kavenegar SMS template is not configured.', 'stockpulse'),
            );
        }

        return $driver->send($sender, $phone, $message);
    }

    /* =====================================================================
       SMS.ir
       ===================================================================== */

    private function send_via_smsir(string $phone, array $variables): array
    {
        $api_key   = \StockPulse\Secrets::get('stockpulse_smsir_api_key');
        $sender    = get_option('stockpulse_smsir_sender', '');
        $send_mode = get_option('stockpulse_smsir_send_mode', 'pattern');

        if (empty($api_key)) {
            return array('success' => false, 'message' => __('SMS.ir API key is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\SmsirDriver($api_key);

        if ($send_mode === 'pattern') {
            return $this->smsir_send_pattern($driver, $phone, $variables);
        }

        return $this->smsir_send_plain($driver, $phone, $variables, $sender);
    }

    private function smsir_send_pattern($driver, string $phone, array $variables): array
    {
        $template_id = get_option('stockpulse_smsir_template_id', '');

        if (empty($template_id)) {
            return array('success' => false, 'message' => __('SMS.ir template ID is not configured.', 'stockpulse'));
        }

        $params = apply_filters('stockpulse_smsir_parameter_mapping', array(
            'PRODUCTNAME'   => $variables['product_name'] ?? '',
            'PRODUCTPRICE'  => $variables['product_price'] ?? '',
            'PRODUCTURL'    => $variables['product_url'] ?? '',
            'VARIATIONNAME' => $variables['variation_name'] ?? '',
            'CUSTOMERNAME'  => $variables['customer_name'] ?? '',
        ), $variables);

        $params = array_filter($params, function ($v) {
            return $v !== '';
        });

        return $driver->verify($phone, (int) $template_id, $params);
    }

    private function smsir_send_plain($driver, string $phone, array $variables, string $sender): array
    {
        if (empty($sender)) {
            return array('success' => false, 'message' => __('SMS.ir sender number is not configured.', 'stockpulse'));
        }

        $message = $this->build_message(get_option('stockpulse_smsir_template', ''), $variables);
        if ($message === null) {
            return array('success' => false, 'message' => __('SMS.ir SMS template is not configured.', 'stockpulse'));
        }

        return $driver->send($sender, $phone, $message);
    }

    /* =====================================================================
       MeliPayamak
       ===================================================================== */

    private function send_via_melipayamak(string $phone, array $variables): array
    {
        $username  = \StockPulse\Secrets::get('stockpulse_melipayamak_username');
        $password  = \StockPulse\Secrets::get('stockpulse_melipayamak_password');
        $sender    = get_option('stockpulse_melipayamak_sender', '');
        $send_mode = get_option('stockpulse_melipayamak_send_mode', 'pattern');

        if (empty($username) || empty($password)) {
            return array('success' => false, 'message' => __('MeliPayamak username or password is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\MelipayamakDriver($username, $password);

        if ($send_mode === 'pattern') {
            return $this->melipayamak_send_pattern($driver, $phone, $variables);
        }

        return $this->melipayamak_send_plain($driver, $phone, $variables, $sender);
    }

    private function melipayamak_send_pattern($driver, string $phone, array $variables): array
    {
        $body_id = get_option('stockpulse_melipayamak_body_id', '');

        if (empty($body_id)) {
            return array('success' => false, 'message' => __('MeliPayamak Body ID is not configured.', 'stockpulse'));
        }

        // MeliPayamak uses ordered semicolon-separated parameters
        // Default order: customer_name; product_name; product_price; product_url; variation_name
        $param_order = apply_filters('stockpulse_melipayamak_parameter_order', array(
            'customer_name',
            'product_name',
            'product_price',
            'product_url',
            'variation_name',
        ), $variables);

        $params = array();
        foreach ($param_order as $key) {
            $params[] = $variables[$key] ?? '';
        }

        return $driver->send_by_base_number($phone, $body_id, $params);
    }

    private function melipayamak_send_plain($driver, string $phone, array $variables, string $sender): array
    {
        if (empty($sender)) {
            return array('success' => false, 'message' => __('MeliPayamak sender number is not configured.', 'stockpulse'));
        }

        $message = $this->build_message(get_option('stockpulse_melipayamak_template', ''), $variables);
        if ($message === null) {
            return array('success' => false, 'message' => __('MeliPayamak SMS template is not configured.', 'stockpulse'));
        }

        return $driver->send($sender, $phone, $message);
    }

    /* =====================================================================
       Shared Helpers
       ===================================================================== */

    private function build_message(string $template, array $variables): ?string
    {
        if (empty($template)) {
            return null;
        }

        $replacements = array(
            '{customer_name}'  => $variables['customer_name'] ?? '',
            '{product_name}'   => $variables['product_name'] ?? '',
            '{product_price}'  => $variables['product_price'] ?? '',
            '{product_url}'    => $variables['product_url'] ?? '',
            '{variation_name}' => $variables['variation_name'] ?? '',
            '{phone}'          => $variables['phone'] ?? '',
        );

        $replacements = apply_filters('stockpulse_sms_template_replacements', $replacements, $variables);

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /* =====================================================================
       Test Methods
       ===================================================================== */

    public function test_connection(string $gateway = '', array $credentials = array()): array
    {
        if ($gateway === '') {
            $gateway = get_option('stockpulse_sms_gateway', 'kavenegar');
        }

        try {
            switch ($gateway) {
                case 'kavenegar':
                    return $this->test_kavenegar($credentials);
                case 'smsir':
                    return $this->test_smsir($credentials);
                case 'melipayamak':
                    return $this->test_melipayamak($credentials);
                default:
                    return array('success' => false, 'message' => __('Unknown gateway.', 'stockpulse'));
            }
        } catch (\Exception $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function test_kavenegar(array $credentials = array()): array
    {
        $api_key = array_key_exists('api_key', $credentials)
            ? $credentials['api_key']
            : \StockPulse\Secrets::get('stockpulse_kavenegar_api_key');

        if (empty($api_key)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar API key is not configured.', 'stockpulse'),
            );
        }

        $driver = new \StockPulse\SmsDrivers\KavenegarDriver($api_key);

        return $driver->get_account_info();
    }

    private function test_smsir(array $credentials = array()): array
    {
        $api_key = array_key_exists('api_key', $credentials)
            ? $credentials['api_key']
            : \StockPulse\Secrets::get('stockpulse_smsir_api_key');

        if (empty($api_key)) {
            return array('success' => false, 'message' => __('SMS.ir API key is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\SmsirDriver($api_key);
        $result = $driver->get_credit();

        return $result['success']
            ? array(
                'success' => true,
                'message' => sprintf(
                    /* translators: %s: remaining SMS credit */
                    __('SMS.ir connection successful! Credit: %s', 'stockpulse'),
                    number_format_i18n($result['credit'])
                ),
            )
            : array('success' => false, 'message' => $result['message']);
    }

    private function test_melipayamak(array $credentials = array()): array
    {
        $username = array_key_exists('username', $credentials)
            ? $credentials['username']
            : \StockPulse\Secrets::get('stockpulse_melipayamak_username');
        $password = array_key_exists('password', $credentials)
            ? $credentials['password']
            : \StockPulse\Secrets::get('stockpulse_melipayamak_password');

        if (empty($username) || empty($password)) {
            return array('success' => false, 'message' => __('MeliPayamak username or password is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\MelipayamakDriver($username, $password);
        $result = $driver->get_credit();

        return $result['success']
            ? array(
                'success' => true,
                'message' => sprintf(
                    /* translators: %s: remaining SMS credit */
                    __('MeliPayamak connection successful! Credit: %s', 'stockpulse'),
                    number_format_i18n($result['credit'])
                ),
            )
            : array('success' => false, 'message' => $result['message']);
    }

    public function send_test(string $phone, string $gateway = ''): array
    {
        return $this->send($phone, array(
            'customer_name'  => __('Test Customer', 'stockpulse'),
            'product_name'   => __('Test Product', 'stockpulse'),
            'product_price'  => '100,000 تومان',
            'product_url'    => home_url('/test-product/'),
            'variation_name' => __('Red - XL', 'stockpulse'),
            'phone'          => $phone,
        ), $gateway);
    }
}
