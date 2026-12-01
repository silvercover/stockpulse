<?php

namespace SilvercoverSmsStock\Frontend;

use SilvercoverSmsStock\SubscriptionManager;

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class Frontend
{

    public function init(): void
    {
        if (get_option('silvercover_sms_stock_enabled', 'yes') !== 'yes') {
            return;
        }

        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_silvercover_sms_stock_subscribe', array($this, 'ajax_subscribe'));
        add_action('wp_ajax_nopriv_silvercover_sms_stock_subscribe', array($this, 'ajax_subscribe'));
        add_action('wp_ajax_silvercover_sms_stock_unsubscribe', array($this, 'ajax_unsubscribe'));
        add_action('wp_ajax_nopriv_silvercover_sms_stock_unsubscribe', array($this, 'ajax_unsubscribe'));
        add_action('wp_ajax_silvercover_sms_stock_check_subscription', array($this, 'ajax_check_subscription'));
        add_action('wp_ajax_nopriv_silvercover_sms_stock_check_subscription', array($this, 'ajax_check_subscription'));

        $this->register_display_hooks();

        $shortcode = new Shortcode();
        $shortcode->init();
    }

    public function enqueue_assets(): void
    {
        if (! $this->is_visible_for_current_user()) {
            return;
        }

        if (! is_product()) {
            return;
        }

        $product = wc_get_product(get_queried_object_id());

        if (! $product instanceof \WC_Product || ! $this->product_needs_assets($product)) {
            return;
        }

        self::enqueue_frontend_assets();
    }

    /**
     * Enqueue frontend CSS, inline styles, JS, and localized data.
     */
    public static function enqueue_frontend_assets(): void
    {
        if (wp_script_is('silvercover-sms-stock-frontend', 'enqueued')) {
            return;
        }

        wp_enqueue_style(
            'silvercover-sms-stock-frontend',
            SILVERCOVER_SMS_STOCK_URL . 'assets/css/frontend.css',
            array(),
            SILVERCOVER_SMS_STOCK_VERSION
        );

        $btn_bg     = sanitize_hex_color(get_option('silvercover_sms_stock_btn_bg_color', '#0073aa')) ?: '#0073aa';
        $btn_text   = sanitize_hex_color(get_option('silvercover_sms_stock_btn_text_color', '#ffffff')) ?: '#ffffff';
        $label_clr  = sanitize_hex_color(get_option('silvercover_sms_stock_label_color', '#333333')) ?: '#333333';
        $btn_radius = min(50, absint(get_option('silvercover_sms_stock_btn_border_radius', 6)));
        $box_bg     = sanitize_hex_color(get_option('silvercover_sms_stock_box_bg_color', '#fafafa')) ?: '#fafafa';
        $position   = get_option('silvercover_sms_stock_display_position', 'replace_cart');

        $custom_css = sprintf(
            '.sp-submit-btn { background-color: %1$s !important; color: %2$s !important; border-radius: %4$dpx !important; }
             .sp-submit-btn:hover { background-color: %1$s !important; opacity: 0.85; }
             .sp-notify-heading { color: %3$s !important; }
             .sp-notify-label { color: %3$s !important; }
             .sp-already-subscribed-text { color: %3$s !important; }
             .sp-notify-form-inner { background-color: %5$s !important; }
             .sp-unsubscribe-btn { border-radius: %4$dpx !important; }',
            $btn_bg,
            $btn_text,
            $label_clr,
            $btn_radius,
            $box_bg
        );

        // Hide default add to cart AND quantity for out-of-stock products when replace_cart is selected
        if ($position === 'replace_cart') {
            $custom_css .= '
        /* Simple products — hide entire cart form when out of stock */
        .product:not(.product-type-variable) .out-of-stock ~ form.cart,
        .product:not(.product-type-variable) .stock.out-of-stock ~ form.cart {
            display: none !important;
        }

        /* Variable products — hide quantity + disabled add to cart button */
        .product.product-type-variable .woocommerce-variation-add-to-cart .quantity:has(+ .single_add_to_cart_button:disabled),
        .product.product-type-variable .woocommerce-variation-add-to-cart .single_add_to_cart_button:disabled,
        .product.product-type-variable .woocommerce-variation-add-to-cart .single_add_to_cart_button.disabled {
            display: none !important;
        }

        /* Fallback for browsers without :has() support */
        .product .woocommerce-variation-add-to-cart-disabled .quantity,
        .product .woocommerce-variation-add-to-cart-disabled .single_add_to_cart_button {
            display: none !important;
        }

        /* General fallback — hide quantity next to disabled button */
        .product form.cart .quantity:has(+ .single_add_to_cart_button:disabled),
        .product form.cart .single_add_to_cart_button:disabled {
            display: none !important;
        }
    ';
        }

        wp_add_inline_style('silvercover-sms-stock-frontend', $custom_css);

        wp_enqueue_script(
            'silvercover-sms-stock-frontend',
            SILVERCOVER_SMS_STOCK_URL . 'assets/js/frontend.js',
            array(),
            SILVERCOVER_SMS_STOCK_VERSION,
            true
        );

        $already_text = get_option('silvercover_sms_stock_already_subscribed_text', '');
        if (empty($already_text)) {
            $already_text = __('You have already registered for this product. We will notify you when it becomes available.', 'silvercover-sms-stock');
        }

        wp_localize_script('silvercover-sms-stock-frontend', 'silvercover_sms_stock_front', array(
            'ajax_url'     => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('silvercover_sms_stock_subscribe_nonce'),
            'already_text' => $already_text,
            'i18n'         => array(
                'submitting'      => __('Submitting...', 'silvercover-sms-stock'),
                'error_generic'   => __('An error occurred. Please try again.', 'silvercover-sms-stock'),
                'error_phone'     => __('Please enter a valid phone number.', 'silvercover-sms-stock'),
                'unsubscribing'   => __('Cancelling...', 'silvercover-sms-stock'),
                'unsubscribed'    => __('Your subscription has been cancelled.', 'silvercover-sms-stock'),
                'unsubscribe_btn' => __('Cancel Subscription', 'silvercover-sms-stock'),
            ),
        ));
    }

    public function ajax_subscribe(): void
    {
        check_ajax_referer('silvercover_sms_stock_subscribe_nonce', 'nonce');

        $data = array(
            'phone'        => sanitize_text_field(wp_unslash($_POST['phone'] ?? '')),
            'product_id'   => absint($_POST['product_id'] ?? 0),
            'variation_id' => absint($_POST['variation_id'] ?? 0),
        );

        $manager = new SubscriptionManager();
        $result  = $manager->subscribe($data);

        if ($result['success']) {
            wp_send_json_success(array(
                'message'    => $result['message'],
                'subscribed' => true,
            ));
        }

        wp_send_json_error(array('message' => $result['message']));
    }

    public function ajax_unsubscribe(): void
    {
        check_ajax_referer('silvercover_sms_stock_subscribe_nonce', 'nonce');

        $product_id   = absint($_POST['product_id'] ?? 0);
        $variation_id = absint($_POST['variation_id'] ?? 0);
        $phone        = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));

        if ($product_id <= 0) {
            wp_send_json_error(array('message' => __('Invalid product.', 'silvercover-sms-stock')));
        }

        $manager         = new SubscriptionManager();
        $subscription_id = $manager->find_active_subscription_id($product_id, $variation_id, $phone);

        if (! $subscription_id) {
            wp_send_json_error(array('message' => __('No active subscription found.', 'silvercover-sms-stock')));
        }

        $result = $manager->update_status($subscription_id, 'cancelled');

        if ($result) {
            $manager->remove_subscription_cookie($product_id, $variation_id);
            wp_send_json_success(array(
                'message'      => __('Your subscription has been cancelled.', 'silvercover-sms-stock'),
                'unsubscribed' => true,
            ));
        }

        wp_send_json_error(array('message' => __('Failed to cancel subscription.', 'silvercover-sms-stock')));
    }

    public function ajax_check_subscription(): void
    {
        check_ajax_referer('silvercover_sms_stock_subscribe_nonce', 'nonce');

        $product_id   = absint($_POST['product_id'] ?? 0);
        $variation_id = absint($_POST['variation_id'] ?? 0);

        if ($product_id <= 0) {
            wp_send_json_error(array('subscribed' => false));
        }

        $manager      = new SubscriptionManager();
        $subscription = $manager->has_active_subscription($product_id, $variation_id);

        wp_send_json_success(array(
            'subscribed' => $subscription['subscribed'],
            'phone'      => $subscription['phone'],
        ));
    }

    public function render_form($product = null): void
    {
        if (! $product) {
            global $product;
        }

        if (! $product instanceof \WC_Product) {
            return;
        }

        if (! $this->should_show_form($product)) {
            return;
        }

        if (! $this->is_visible_for_current_user()) {
            return;
        }

        $product_id   = $product->get_id();
        $variation_id = 0;
        $is_variable  = false;

        $this->output_form($product_id, $variation_id, $is_variable);
    }

    public function render_variable_form(): void
    {
        global $product;

        if (! $product || ! $product->is_type('variable')) {
            return;
        }

        if (! $this->product_needs_assets($product)) {
            return;
        }

        if (! $this->is_visible_for_current_user()) {
            return;
        }

        $product_id   = $product->get_id();
        $variation_id = 0;
        $is_variable  = true;

        $this->output_form($product_id, $variation_id, $is_variable);
    }

    private function output_form(int $product_id, int $variation_id, bool $is_variable): void
    {
        $manager      = new SubscriptionManager();
        $subscription = $manager->has_active_subscription($product_id, $variation_id);

        $heading_text = get_option('silvercover_sms_stock_heading_text', '');
        $desc_text    = get_option('silvercover_sms_stock_description_text', '');
        $button_text  = get_option('silvercover_sms_stock_button_text', '');
        $already_text = get_option('silvercover_sms_stock_already_subscribed_text', '');

        if (empty($heading_text)) {
            $heading_text = __('Notify Me When Available', 'silvercover-sms-stock');
        }
        if (empty($desc_text)) {
            $desc_text = __('This product is currently out of stock. Enter your phone number to be notified when it becomes available.', 'silvercover-sms-stock');
        }
        if (empty($button_text)) {
            $button_text = __('Notify Me When Available', 'silvercover-sms-stock');
        }
        if (empty($already_text)) {
            $already_text = __('You have already registered for this product. We will notify you when it becomes available.', 'silvercover-sms-stock');
        }

        $phone = '';
        if (is_user_logged_in()) {
            $phone = self::get_user_default_phone(get_current_user_id());
        }

        $is_subscribed    = false;
        $unsubscribe_text = __('Cancel Subscription', 'silvercover-sms-stock');

        if (! $is_variable && $subscription['subscribed']) {
            $is_subscribed = true;
        }

        // Use TemplateLoader instead of direct include
        \SilvercoverSmsStock\TemplateLoader::load('notify-form.php', array(
            'product_id'       => $product_id,
            'variation_id'     => $variation_id,
            'is_variable'      => $is_variable,
            'is_subscribed'    => $is_subscribed,
            'phone'            => $phone,
            'heading_text'     => $heading_text,
            'desc_text'        => $desc_text,
            'button_text'      => $button_text,
            'already_text'     => $already_text,
            'unsubscribe_text' => $unsubscribe_text,
        ));
    }


    /**
     * Check if form should be visible for current user based on visibility setting.
     */
    private function is_visible_for_current_user(): bool
    {
        $visibility = get_option('silvercover_sms_stock_user_visibility', 'both');

        switch ($visibility) {
            case 'logged_in':
                return is_user_logged_in();
            case 'guest':
                return ! is_user_logged_in();
            case 'both':
            default:
                return true;
        }
    }

    private function register_display_hooks(): void
    {
        $position = get_option('silvercover_sms_stock_display_position', 'replace_cart');

        switch ($position) {
            case 'before_price':
                add_action('woocommerce_single_product_summary', array($this, 'render_form'), 9);
                add_action('woocommerce_single_product_summary', array($this, 'render_variable_form'), 9);
                break;

            case 'after_price':
                add_action('woocommerce_single_product_summary', array($this, 'render_form'), 11);
                add_action('woocommerce_single_product_summary', array($this, 'render_variable_form'), 11);
                break;

            case 'after_gallery':
                add_action('woocommerce_after_single_product_summary', array($this, 'render_form'), 5);
                add_action('woocommerce_after_single_product_summary', array($this, 'render_variable_form'), 5);
                break;

            case 'replace_cart':
            default:
                add_action('woocommerce_single_product_summary', array($this, 'render_form'), 30);
                add_action('woocommerce_single_product_summary', array($this, 'render_variable_form'), 30);
                break;
        }
    }

    private function should_show_form(\WC_Product $product): bool
    {
        if ($product->is_type('variable')) {
            return false;
        }
        if ($product->is_in_stock()) {
            return false;
        }
        if (get_post_meta($product->get_id(), '_silvercover_sms_stock_disabled', true) === 'yes') {
            return false;
        }
        return true;
    }

    /**
     * Check whether a product needs Silvercover SMS Stock Alerts for WooCommerce assets/form on the page.
     */
    private function product_needs_assets(\WC_Product $product): bool
    {
        if (get_post_meta($product->get_id(), '_silvercover_sms_stock_disabled', true) === 'yes') {
            return false;
        }

        if ($product->is_type('variable')) {
            if (! $product->is_in_stock()) {
                return true;
            }

            foreach ($product->get_children() as $child_id) {
                $variation = wc_get_product($child_id);
                if ($variation && ! $variation->is_in_stock()) {
                    return true;
                }
            }

            return false;
        }

        return ! $product->is_in_stock();
    }

    /**
     * Resolve default phone number for a logged-in user.
     */
    public static function get_user_default_phone(int $user_id): string
    {
        if ($user_id <= 0) {
            return '';
        }

        $phone     = '';
        $meta_keys = array('billing_phone', 'shipping_phone', 'mobile', 'phone', 'digits_phone_no');

        foreach ($meta_keys as $key) {
            $value = trim((string) get_user_meta($user_id, $key, true));
            if ($value !== '') {
                $phone = $value;
                break;
            }
        }

        if ($phone === '') {
            $user = get_userdata($user_id);
            if ($user && preg_match('/^(\+98|0)?9\d{9}$/', $user->user_login)) {
                $phone = $user->user_login;
            }
        }

        if ($phone === '') {
            global $wpdb;
            $table = \SilvercoverSmsStock\Database::get_subscriptions_table();
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $last_phone = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT phone FROM {$table} WHERE user_id = %d AND phone <> '' ORDER BY id DESC LIMIT 1",
                    $user_id
                )
            );
            if (! empty($last_phone)) {
                $phone = (string) $last_phone;
            }
        }

        return (string) apply_filters('silvercover_sms_stock_user_default_phone', $phone, $user_id);
    }
}
