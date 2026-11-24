<?php

namespace StockPulse\SmsDrivers;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Twilio SMS Driver
 * 
 * Twilio از Programmable Messaging API استفاده می‌کنه که با Basic Auth کار می‌کنه
 * Endpoint: https://api.twilio.com/2010-04-01/Accounts/{AccountSID}/Messages.json
 */
class TwilioDriver
{
    private string $account_sid;
    private string $auth_token;
    private string $base_url = 'https://api.twilio.com/2010-04-01/';

    public function __construct(string $account_sid, string $auth_token)
    {
        $this->account_sid = $account_sid;
        $this->auth_token  = $auth_token;
    }

    /**
     * ارسال پیامک ساده
     *
     * @param string $from شماره فرستنده Twilio (مثلاً +15017122661) یا Messaging Service SID
     * @param string $to   شماره گیرنده با فرمت E.164 (مثلاً +989173085460)
     * @param string $message متن پیام
     */
    public function send(string $from, string $to, string $message): array
    {
        $endpoint = $this->base_url . 'Accounts/' . $this->account_sid . '/Messages.json';

        // تبدیل شماره ایرانی به فرمت E.164 در صورت نیاز
        $to = $this->normalize_phone($to);

        $body = array(
            'To'   => $to,
            'Body' => $message,
        );

        // اگر $from با MG شروع بشه، یعنی Messaging Service SID هست
        if (strpos($from, 'MG') === 0) {
            $body['MessagingServiceSid'] = $from;
        } else {
            $body['From'] = $from;
        }

        $response = wp_remote_post($endpoint, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($this->account_sid . ':' . $this->auth_token),
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ),
            'body'    => $body,
            'timeout' => 30,
        ));

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('StockPulse Twilio Request: ' . wp_json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);

        // Twilio در صورت موفقیت کد 201 و در صورت خطا 4xx برمی‌گردونه
        if ($code === 201 && ! empty($data['sid'])) {
            return array(
                'success' => true,
                'message' => __('SMS sent successfully via Twilio.', 'stockpulse'),
                'sid'     => $data['sid'],
                'status'  => $data['status'] ?? '',
            );
        }

        $error_message = $data['message'] ?? __('Failed to send SMS via Twilio.', 'stockpulse');
        $error_code    = $data['code'] ?? $code;

        return array(
            'success' => false,
            'message' => sprintf('Twilio Error [%s]: %s', $error_code, $error_message),
        );
    }

    /**
     * بررسی اعتبار حساب — برای دکمه «تست اتصال»
     */
    public function get_account_info(): array
    {
        $endpoint = $this->base_url . 'Accounts/' . $this->account_sid . '.json';

        $response = wp_remote_get($endpoint, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($this->account_sid . ':' . $this->auth_token),
            ),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $code = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);

        if ($code === 200 && ! empty($data['sid'])) {
            return array(
                'success' => true,
                'message' => sprintf(
                    /* translators: 1: account friendly name, 2: status */
                    __('Twilio connection successful! Account: %1$s, Status: %2$s', 'stockpulse'),
                    $data['friendly_name'] ?? 'N/A',
                    $data['status'] ?? 'N/A'
                ),
            );
        }

        return array(
            'success' => false,
            'message' => $data['message'] ?? __('Twilio authentication failed.', 'stockpulse'),
        );
    }

    /**
     * تبدیل شماره ایرانی به فرمت E.164 (مثلاً 09173085460 → +989173085460)
     */
    private function normalize_phone(string $phone): string
    {
        $phone = trim($phone);

        // اگر با + شروع بشه، فرمت بین‌المللی هست
        if (strpos($phone, '+') === 0) {
            return $phone;
        }

        // حذف کاراکترهای غیر عددی
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // اگر با 0098 شروع شده
        if (strpos($phone, '0098') === 0) {
            return '+98' . substr($phone, 4);
        }

        // اگر با 98 شروع شده
        if (strpos($phone, '98') === 0 && strlen($phone) >= 12) {
            return '+' . $phone;
        }

        // اگر با 0 شروع شده (شماره داخلی ایران)
        if (strpos($phone, '0') === 0) {
            return '+98' . substr($phone, 1);
        }

        // اگر بدون پیش‌شماره (مثلاً 9173085460)
        if (strlen($phone) === 10 && strpos($phone, '9') === 0) {
            return '+98' . $phone;
        }

        return '+' . $phone;
    }
}
