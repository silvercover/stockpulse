<?php
namespace SilvercoverSmsStock;
if (!defined('ABSPATH')) { exit; }
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
class Secrets {
    private const PREFIX = 'spenc:v1:';
    private const KEYS = array(
        'silvercover_sms_stock_kavenegar_api_key',
        'silvercover_sms_stock_smsir_api_key',
        'silvercover_sms_stock_melipayamak_username',
        'silvercover_sms_stock_melipayamak_password',
        'silvercover_sms_stock_twilio_account_sid',
        'silvercover_sms_stock_twilio_auth_token',
        'silvercover_sms_stock_vonage_api_key',
        'silvercover_sms_stock_vonage_api_secret',
    );
    public static function sensitive(string $name): bool { return in_array($name,self::KEYS,true); }
    private static function key(): string {
        return hash('sha256', defined('SILVERCOVER_SMS_STOCK_SECRET_KEY') ? SILVERCOVER_SMS_STOCK_SECRET_KEY : wp_salt('auth') . wp_salt('secure_auth'), true);
    }
    public static function get(string $name): string {
        $raw = (string) get_option($name,'');
        if (!$raw || strpos($raw,self::PREFIX)!==0 || !function_exists('openssl_decrypt')) { return ''; }
        $data = base64_decode(substr($raw,strlen(self::PREFIX)),true);
        if ($data===false || strlen($data)<28) { return ''; }
        $value = openssl_decrypt(substr($data,28),'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,substr($data,0,12),substr($data,12,16),$name);
        return is_string($value) ? $value : '';
    }
    public static function save(string $name,string $value): bool {
        if (!self::sensitive($name) || !function_exists('openssl_encrypt')) { return false; }
        $iv=random_bytes(12); $tag='';
        $cipher=openssl_encrypt($value,'aes-256-gcm',self::key(),OPENSSL_RAW_DATA,$iv,$tag,$name,16);
        if ($cipher===false) { return false; }
        return update_option($name,self::PREFIX.base64_encode($iv.$tag.$cipher),false);
    }
    public static function migrate(): bool {
        global $wpdb;
        if (!function_exists('openssl_encrypt') || !function_exists('openssl_decrypt') || !in_array('aes-256-gcm',openssl_get_cipher_methods(),true)) { return false; }
        foreach (self::KEYS as $name) {
            $raw=(string)get_option($name,'');
            if ($raw!=='' && strpos($raw,self::PREFIX)!==0 && !self::save($name,$raw)) { return false; }
            $wpdb->update($wpdb->options,array('autoload'=>'no'),array('option_name'=>$name));
        }
        wp_cache_delete('alloptions','options');
        return true;
    }
}
