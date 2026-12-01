<?php

namespace SilvercoverSmsStock\SmsDrivers;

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
        $this->account_sid = trim($account_sid);
        $this->auth_token  = trim($auth_token);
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
        $endpoint = $this->base_url . 'Accounts/' . rawurlencode($this->account_sid) . '/Messages.json';

        // تبدیل شماره به فرمت E.164
        $to   = $this->normalize_phone($to);
        $from = trim($from);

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

        // Twilio در صورت موفقیت کد 201 و در صورت خطا 4xx برمی‌گردونه
        if (($code === 200 || $code === 201) && ! empty($data['sid'])) {
            return array(
                'success' => true,
                'message' => __('SMS sent successfully via Twilio.', 'silvercover-sms-stock'),
                'sid'     => $data['sid'],
                'status'  => $data['status'] ?? '',
            );
        }

        $error_message = $data['message'] ?? __('Failed to send SMS via Twilio.', 'silvercover-sms-stock');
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
        $endpoint = $this->base_url . 'Accounts/' . rawurlencode($this->account_sid) . '.json';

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

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (! is_array($data)) {
            $data = array();
        }

        if ($code === 200 && ! empty($data['sid'])) {
            return array(
                'success' => true,
                'message' => sprintf(
                    /* translators: 1: account friendly name, 2: status */
                    __('Twilio connection successful! Account: %1$s, Status: %2$s', 'silvercover-sms-stock'),
                    $data['friendly_name'] ?? 'N/A',
                    $data['status'] ?? 'N/A'
                ),
            );
        }

        return array(
            'success' => false,
            'message' => $data['message'] ?? __('Twilio authentication failed.', 'silvercover-sms-stock'),
        );
    }

    /**
     * تبدیل شماره به فرمت E.164 (پشتیبانی از +... بین‌المللی و شماره‌های ایران 09... → +989...)
     */
    private function normalize_phone(string $phone): string
    {
        $phone = trim($phone);

        // اگر با + شروع بشه، فرمت بین‌المللی هست (فقط اعداد بعد از + حفظ شوند)
        if (strpos($phone, '+') === 0) {
            return '+' . preg_replace('/[^0-9]/', '', substr($phone, 1));
        }

        // حذف کاراکترهای غیر عددی
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // اگر با 00 شروع شده (پیش‌شماره بین‌المللی)
        if (strpos($phone, '00') === 0) {
            return '+' . substr($phone, 2);
        }

        // اگر با 98 شروع شده
        if (strpos($phone, '98') === 0 && strlen($phone) >= 12) {
            return '+' . $phone;
        }

        // اگر با 0 شروع شده (شماره داخلی ایران)
        if (strpos($phone, '0') === 0) {
            return '+98' . substr($phone, 1);
        }

        // اگر بدون پیش‌شماره ایران (مثلاً 9173085460)
        if (strlen($phone) === 10 && strpos($phone, '9') === 0) {
            return '+98' . $phone;
        }

        return '+' . $phone;
    }
}
