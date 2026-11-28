<?php

namespace AutoRestockNotifier\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ProductSettings {

    public function init(): void {
        add_action( 'woocommerce_product_options_inventory_product_data', [ $this, 'render_product_field' ] );
        add_action( 'woocommerce_process_product_meta', [ $this, 'save_product_field' ] );
    }

    public function render_product_field(): void {
        global $post;

        woocommerce_wp_checkbox( [
            'id'          => '_auto_restock_notifier_disabled',
            'label'       => __( 'Disable Auto Restock Notifier', 'auto-restock-notifier' ),
            'description' => __( 'Disable "Notify Me" button for this product.', 'auto-restock-notifier' ),
            'value'       => get_post_meta( $post->ID, '_auto_restock_notifier_disabled', true ),
        ] );
    }

    public function save_product_field( int $post_id ): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WooCommerce before woocommerce_process_product_meta.
        $value = isset( $_POST['_auto_restock_notifier_disabled'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_auto_restock_notifier_disabled', $value );
    }
}
