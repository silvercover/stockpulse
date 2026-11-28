<?php

namespace StockPulse\Frontend;

if (! defined('ABSPATH')) {
    exit;
}

class Shortcode
{

    public function init(): void
    {
        add_shortcode('stockpulse_form', [$this, 'render']);
    }

    /**
     * [stockpulse_form product_id="123" variation_id="456"]
     */
    public function render($atts): string
    {
        $atts = shortcode_atts(array(
            'product_id'   => 0,
            'variation_id' => 0,
        ), $atts, 'stockpulse_form');

        $product_id   = absint($atts['product_id']);
        $variation_id = absint($atts['variation_id']);

        if ($product_id <= 0) {
            return '';
        }

        $product = wc_get_product($product_id);

        if (! $product) {
            return '';
        }

        if (get_option('stockpulse_enabled', 'yes') !== 'yes') {
            return '';
        }

        if (get_post_meta($product_id, '_stockpulse_disabled', true) === 'yes') {
            return '';
        }

        if (! $product->is_type('variable') && $product->is_in_stock()) {
            return '';
        }

        if ($variation_id > 0) {
            $variation = wc_get_product($variation_id);
            if ($variation && $variation->is_in_stock()) {
                return '';
            }
        }

        $phone = '';
        if (is_user_logged_in()) {
            $phone = Frontend::get_user_default_phone(get_current_user_id());
        }

        $heading_text = get_option('stockpulse_heading_text', '');
        $desc_text    = get_option('stockpulse_description_text', '');
        $button_text  = get_option('stockpulse_button_text', '');
        $already_text = get_option('stockpulse_already_subscribed_text', '');

        if (empty($heading_text)) {
            $heading_text = __('Notify Me When Available', 'stockpulse');
        }
        if (empty($desc_text)) {
            $desc_text = __('This product is currently out of stock. Enter your phone number to be notified when it becomes available.', 'stockpulse');
        }
        if (empty($button_text)) {
            $button_text = __('Notify Me When Available', 'stockpulse');
        }
        if (empty($already_text)) {
            $already_text = __('You have already registered for this product. We will notify you when it becomes available.', 'stockpulse');
        }

        $is_variable      = $product->is_type('variable');
        $is_subscribed    = false;
        $unsubscribe_text = __('Cancel Subscription', 'stockpulse');

        $manager      = new \StockPulse\SubscriptionManager();
        $subscription = $manager->has_active_subscription($product_id, $variation_id);

        if (! $is_variable && $subscription['subscribed']) {
            $is_subscribed = true;
        }

        Frontend::enqueue_frontend_assets();

        ob_start();

        \StockPulse\TemplateLoader::load('notify-form.php', array(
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

        return ob_get_clean();
    }
}
