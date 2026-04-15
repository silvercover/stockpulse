<?php

namespace StockPulse\Channels;

use StockPulse\Interfaces\NotificationChannelInterface;

if (! defined('ABSPATH')) {
    exit;
}

class SmsChannel implements NotificationChannelInterface
{

    /**
     * نگاشت نام پارامتر قالب به کلید variables
     */
    private const PARAM_VAR_MAP = array(
        'PRODUCTNAME'   => 'product_name',
        'PRODUCTPRICE'  => 'product_price',
        'PRODUCTURL'    => 'product_url',
        'VARIATIONNAME' => 'variation_name',
        'CUSTOMERNAME'  => 'customer_name',
    );

    public function send(string $phone, array $variables = array()): array
    {
        $gateway = get_option('stockpulse_sms_gateway', 'kavenegar');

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
       Helper: Parse pattern string like "219390;#PRODUCTNAME#;#CUSTOMERNAME#"
       Returns: ['id' => '219390', 'params' => ['PRODUCTNAME', 'CUSTOMERNAME']]
       If no params specified (just ID), returns empty params array.
       ===================================================================== */

    private function parse_pattern_string(string $raw): array
    {
        $parts = array_map('trim', explode(';', $raw));
        $id    = $parts[0];

        $params = array();
        for ($i = 1; $i < count($parts); $i++) {
            $param = trim($parts[$i], '# ');
            if (! empty($param)) {
                $params[] = strtoupper($param);
            }
        }

        return array(
            'id'     => $id,
            'params' => $params,
        );
    }

    /**
     * فیلتر کردن variables بر اساس پارامترهای مشخص‌شده در قالب
     * اگر پارامتری در قالب مشخص نشده، همه رو برمی‌گردونه (backward compatible)
     */
    private function filter_variables_by_pattern(array $variables, array $pattern_params): array
    {
        if (empty($pattern_params)) {
            // اگر کاربر فقط ID وارد کرده و پارامتری مشخص نکرده، همه رو بفرست (رفتار قبلی)
            return $variables;
        }

        $filtered = array();
        foreach ($pattern_params as $param_name) {
            $param_upper = strtoupper($param_name);
            if (isset(self::PARAM_VAR_MAP[$param_upper])) {
                $var_key = self::PARAM_VAR_MAP[$param_upper];
                $filtered[$var_key] = $variables[$var_key] ?? '';
            }
        }

        return $filtered;
    }

    /* =====================================================================
       Kavenegar
       ===================================================================== */

    private function send_via_kavenegar(string $phone, array $variables): array
    {
        $api_key   = get_option('stockpulse_kavenegar_api_key', '');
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
        $raw_pattern = get_option('stockpulse_kavenegar_pattern_name', '');

        if (empty($raw_pattern)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar pattern name is not configured.', 'stockpulse'),
            );
        }

        // Parse: "patternName;#PRODUCTNAME#;#CUSTOMERNAME#"
        $parsed       = $this->parse_pattern_string($raw_pattern);
        $pattern_name = $parsed['id'];
        $allowed      = $parsed['params'];

        // نگاشت ترتیبی Kavenegar: token, token2, token3, token10, token20
        $token_map = array(
            'PRODUCTNAME'   => 'token',
            'PRODUCTPRICE'  => 'token2',
            'PRODUCTURL'    => 'token3',
            'VARIATIONNAME' => 'token10',
            'CUSTOMERNAME'  => 'token20',
        );

        // اگر پارامتری مشخص شده، فقط همون‌ها؛ وگرنه همه
        if (! empty($allowed)) {
            $token   = in_array('PRODUCTNAME', $allowed)   ? ($variables['product_name'] ?? '')   : null;
            $token2  = in_array('PRODUCTPRICE', $allowed)  ? ($variables['product_price'] ?? '')  : null;
            $token3  = in_array('PRODUCTURL', $allowed)    ? ($variables['product_url'] ?? '')    : null;
            $token10 = in_array('VARIATIONNAME', $allowed) ? ($variables['variation_name'] ?? '') : null;
            $token20 = in_array('CUSTOMERNAME', $allowed)  ? ($variables['customer_name'] ?? '')  : null;
        } else {
            // رفتار قبلی — همه ارسال بشن
            $token   = $variables['product_name'] ?? '';
            $token2  = $variables['product_price'] ?? '';
            $token3  = $variables['product_url'] ?? '';
            $token10 = $variables['variation_name'] ?? '';
            $token20 = $variables['customer_name'] ?? '';
            $token10 = ! empty($token10) ? $token10 : null;
            $token20 = ! empty($token20) ? $token20 : null;
        }

        return $driver->verify_lookup(
            $phone,
            $pattern_name,
            $token,
            $token2,
            $token3,
            $token10,
            $token20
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
        $api_key   = get_option('stockpulse_smsir_api_key', '');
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
        $raw_template = get_option('stockpulse_smsir_template_id', '');

        if (empty($raw_template)) {
            return array('success' => false, 'message' => __('SMS.ir template ID is not configured.', 'stockpulse'));
        }

        // Parse: "219390;#PRODUCTNAME#" → id=219390, params=[PRODUCTNAME]
        $parsed      = $this->parse_pattern_string($raw_template);
        $template_id = $parsed['id'];
        $allowed     = $parsed['params'];

        // نگاشت کامل پارامترها
        $all_params = apply_filters('stockpulse_smsir_parameter_mapping', array(
            'PRODUCTNAME'   => $variables['product_name'] ?? '',
            'PRODUCTPRICE'  => $variables['product_price'] ?? '',
            'PRODUCTURL'    => $variables['product_url'] ?? '',
            'VARIATIONNAME' => $variables['variation_name'] ?? '',
            'CUSTOMERNAME'  => $variables['customer_name'] ?? '',
        ), $variables);

        // ===== فیلتر: فقط پارامترهای مشخص‌شده در قالب =====
        if (! empty($allowed)) {
            $filtered_params = array();
            foreach ($allowed as $param_name) {
                $param_upper = strtoupper($param_name);
                if (isset($all_params[$param_upper])) {
                    $filtered_params[$param_upper] = $all_params[$param_upper];
                }
            }
            $params = $filtered_params;
        } else {
            // اگر کاربر فقط عدد template ID وارد کرده بدون مشخص کردن پارامتر
            // رفتار قبلی: حذف مقادیر خالی
            $params = array_filter($all_params, function ($v) {
                return $v !== '';
            });
        }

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
        $username  = get_option('stockpulse_melipayamak_username', '');
        $password  = get_option('stockpulse_melipayamak_password', '');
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
        $raw_body_id = get_option('stockpulse_melipayamak_body_id', '');

        if (empty($raw_body_id)) {
            return array('success' => false, 'message' => __('MeliPayamak Body ID is not configured.', 'stockpulse'));
        }

        // Parse: "12345;#CUSTOMERNAME#;#PRODUCTNAME#"
        $parsed  = $this->parse_pattern_string($raw_body_id);
        $body_id = $parsed['id'];
        $allowed = $parsed['params'];

        if (! empty($allowed)) {
            // ترتیب پارامترها بر اساس ترتیبی که کاربر در فیلد وارد کرده
            $params = array();
            foreach ($allowed as $param_name) {
                $param_upper = strtoupper($param_name);
                if (isset(self::PARAM_VAR_MAP[$param_upper])) {
                    $var_key  = self::PARAM_VAR_MAP[$param_upper];
                    $params[] = $variables[$var_key] ?? '';
                }
            }
        } else {
            // رفتار قبلی: ترتیب پیش‌فرض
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

    public function test_connection(): array
    {
        $gateway = get_option('stockpulse_sms_gateway', 'kavenegar');

        try {
            switch ($gateway) {
                case 'kavenegar':
                    return $this->test_kavenegar();
                case 'smsir':
                    return $this->test_smsir();
                case 'melipayamak':
                    return $this->test_melipayamak();
                default:
                    return array('success' => false, 'message' => __('Unknown gateway.', 'stockpulse'));
            }
        } catch (\Exception $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function test_kavenegar(): array
    {
        $api_key = get_option('stockpulse_kavenegar_api_key', '');

        if (empty($api_key)) {
            return array(
                'success' => false,
                'message' => __('Kavenegar API key is not configured.', 'stockpulse'),
            );
        }

        $driver = new \StockPulse\SmsDrivers\KavenegarDriver($api_key);

        return $driver->get_account_info();
    }

    private function test_smsir(): array
    {
        $api_key = get_option('stockpulse_smsir_api_key', '');
        if (empty($api_key)) {
            return array('success' => false, 'message' => __('SMS.ir API key is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\SmsirDriver($api_key);
        $result = $driver->get_credit();

        return $result['success']
            ? array('success' => true, 'message' => sprintf(__('SMS.ir connection successful! Credit: %s', 'stockpulse'), number_format_i18n($result['credit'])))
            : array('success' => false, 'message' => $result['message']);
    }

    private function test_melipayamak(): array
    {
        $username = get_option('stockpulse_melipayamak_username', '');
        $password = get_option('stockpulse_melipayamak_password', '');

        if (empty($username) || empty($password)) {
            return array('success' => false, 'message' => __('MeliPayamak username or password is not configured.', 'stockpulse'));
        }

        $driver = new \StockPulse\SmsDrivers\MelipayamakDriver($username, $password);
        $result = $driver->get_credit();

        return $result['success']
            ? array('success' => true, 'message' => sprintf(__('MeliPayamak connection successful! Credit: %s', 'stockpulse'), number_format_i18n($result['credit'])))
            : array('success' => false, 'message' => $result['message']);
    }

    /**
     * ارسال تستی پیامک — از همان الگوی تنظیم‌شده استفاده می‌کنه
     * و فقط پارامترهای مشخص‌شده در قالب رو با مقادیر نمونه پر می‌کنه
     */
    public function send_test(string $phone): array
    {
        // داده‌های نمونه برای تست
        $test_variables = array(
            'customer_name'  => __('Test Customer', 'stockpulse'),
            'product_name'   => __('Test Product', 'stockpulse'),
            'product_price'  => '100,000 تومان',
            'product_url'    => home_url('/test-product/'),
            'variation_name' => __('Red - XL', 'stockpulse'),
            'phone'          => $phone,
        );

        // ارسال از طریق send — حالا send خودش فیلتر می‌کنه
        return $this->send($phone, $test_variables);
    }
}
