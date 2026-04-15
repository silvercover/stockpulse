<?php

namespace StockPulse\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shortcode {

    public function init(): void {
        remove_shortcode( 'stockpulse_form' );
        add_shortcode( 'stockpulse_form', array( $this, 'render' ) );
    }

    public function render( $atts ): string {
        $atts = shortcode_atts( array(
            'product_id'   => 0,
            'variation_id' => 0,
        ), $atts, 'stockpulse_form' );

        $product_id   = absint( $atts['product_id'] );
        $variation_id = absint( $atts['variation_id'] );

        // تشخیص خودکار product_id
        if ( $product_id <= 0 ) {
            $product_id = $this->detect_product_id();
        }

        if ( $product_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
            return '<!-- StockPulse: No product -->';
        }

        $wc_product = wc_get_product( $product_id );
        if ( ! $wc_product ) {
            return '<!-- StockPulse: Product not found -->';
        }

        if ( get_option( 'stockpulse_enabled', 'yes' ) !== 'yes' ) {
            return '';
        }

        if ( get_post_meta( $product_id, '_stockpulse_disabled', true ) === 'yes' ) {
            return '';
        }

        $is_variable = $wc_product->is_type( 'variable' );

        // برای محصولات ساده: فقط اگر ناموجود باشد نمایش بده
        if ( ! $is_variable && $wc_product->is_in_stock() ) {
            return '<!-- StockPulse: Simple product in stock -->';
        }

        // دریافت تنظیمات
        $heading      = get_option( 'stockpulse_heading_text' );
        $desc         = get_option( 'stockpulse_description_text' );
        $button       = get_option( 'stockpulse_button_text' );
        $already_text = get_option( 'stockpulse_already_subscribed_text' );
        $success_text = get_option( 'stockpulse_success_message' );

        // مقادیر پیش‌فرض فارسی
        if ( empty( $heading ) )      $heading = 'خبرم کن وقتی موجود شد';
        if ( empty( $desc ) )         $desc = 'این محصول فعلاً ناموجود است. شماره موبایل خود را وارد کنید تا به محض موجود شدن به شما اطلاع دهیم.';
        if ( empty( $button ) )       $button = 'ثبت درخواست';
        if ( empty( $already_text ) ) $already_text = 'شما قبلاً برای این محصول ثبت‌نام کرده‌اید. به محض موجود شدن به شما اطلاع خواهیم داد.';
        if ( empty( $success_text ) ) $success_text = 'شماره شما با موفقیت ثبت شد. به محض موجود شدن به شما اطلاع خواهیم داد.';

        // رنگ‌ها
        $btn_bg     = get_option( 'stockpulse_btn_bg_color', '#0073aa' );
        $btn_text   = get_option( 'stockpulse_btn_text_color', '#ffffff' );
        $label_clr  = get_option( 'stockpulse_label_color', '#333333' );
        $btn_radius = get_option( 'stockpulse_btn_border_radius', '6' );
        $box_bg     = get_option( 'stockpulse_box_bg_color', '#fafafa' );

        // شماره موبایل کاربر
        $phone = '';
        if ( is_user_logged_in() ) {
            $phone = get_user_meta( get_current_user_id(), 'billing_phone', true );
        }

        // تولید nonce و ID یکتا
        $nonce   = wp_create_nonce( 'stockpulse_subscribe_nonce' );
        $form_id = 'sp-form-' . $product_id . '-' . wp_rand( 1000, 9999 );

        // برای محصولات variable: لیست variation های ناموجود
        $out_of_stock_variations = array();
        if ( $is_variable ) {
            $variations = $wc_product->get_available_variations();
            foreach ( $variations as $variation ) {
                if ( ! $variation['is_in_stock'] ) {
                    $out_of_stock_variations[] = $variation['variation_id'];
                }
            }
        }

        // بررسی آیا قبلاً ثبت‌نام کرده (فقط برای محصولات ساده)
        $is_subscribed = false;
        if ( ! $is_variable && class_exists( '\StockPulse\SubscriptionManager' ) ) {
            $manager      = new \StockPulse\SubscriptionManager();
            $subscription = $manager->has_active_subscription( $product_id, $variation_id );
            if ( isset( $subscription['subscribed'] ) && $subscription['subscribed'] ) {
                $is_subscribed = true;
            }
        }

        // برای محصولات variable: اگر همه variations موجود هستند، فرم نشان نده
        if ( $is_variable && empty( $out_of_stock_variations ) ) {
            return '<!-- StockPulse: All variations in stock -->';
        }

        // استایل اولیه: برای variable مخفی، برای simple نمایش
        $initial_display = $is_variable ? 'none' : 'block';

        ob_start();
        ?>
        <div class="sp-notify-form" 
             id="<?php echo esc_attr( $form_id ); ?>" 
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             data-out-of-stock-variations="<?php echo esc_attr( wp_json_encode( $out_of_stock_variations ) ); ?>"
             style="display: <?php echo esc_attr( $initial_display ); ?>;">
            
            <div class="sp-notify-form-inner" style="background: <?php echo esc_attr( $box_bg ); ?>; padding: 20px; border-radius: 8px; margin: 15px 0; border: 1px solid #e0e0e0;">
                <h4 class="sp-notify-heading" style="margin: 0 0 10px; font-size: 16px; font-weight: bold; color: <?php echo esc_attr( $label_clr ); ?>;">
                    <?php echo esc_html( $heading ); ?>
                </h4>

                <?php if ( $is_subscribed && ! $is_variable ) : ?>
                    <div class="sp-already-subscribed" style="padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; color: #155724;">
                        <p style="margin: 0; font-size: 14px;">
                            <span style="margin-left: 5px;">✓</span>
                            <?php echo esc_html( $already_text ); ?>
                        </p>
                    </div>
                <?php else : ?>
                    <p class="sp-notify-label" style="margin: 0 0 15px; font-size: 14px; color: <?php echo esc_attr( $label_clr ); ?>; line-height: 1.6;">
                        <?php echo esc_html( $desc ); ?>
                    </p>
                    <form class="sp-form" method="post">
                        <input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>">
                        <input type="hidden" name="variation_id" class="sp-variation-id" value="<?php echo esc_attr( $variation_id ); ?>">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">
                        <div class="sp-form-fields" style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <input type="tel"
                                   name="phone"
                                   class="sp-phone-input"
                                   placeholder="09xxxxxxxxx"
                                   value="<?php echo esc_attr( $phone ); ?>"
                                   required
                                   dir="ltr"
                                   style="flex: 1; min-width: 140px; padding: 12px 14px; border: 1px solid #ddd; border-radius: 6px; font-size: 15px;">
                            <button type="submit"
                                    class="sp-submit-btn"
                                    style="padding: 12px 24px; border: none; cursor: pointer;
                                           background: <?php echo esc_attr( $btn_bg ); ?>;
                                           color: <?php echo esc_attr( $btn_text ); ?>;
                                           border-radius: <?php echo esc_attr( $btn_radius ); ?>px;
                                           font-size: 14px; font-weight: bold; white-space: nowrap;">
                                <?php echo esc_html( $button ); ?>
                            </button>
                        </div>
                        <div class="sp-message" style="margin-top: 12px; display: none; padding: 10px 15px; border-radius: 4px; font-size: 14px;"></div>
                    </form>

                    <div class="sp-success-state" style="display: none; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; color: #155724;">
                        <p style="margin: 0; font-size: 14px;">
                            <span style="margin-left: 5px;">✓</span>
                            <?php echo esc_html( $success_text ); ?>
                        </p>
                    </div>
                    
                    <!-- پیام قبلاً ثبت‌نام کرده (برای variations) -->
                    <div class="sp-already-state" style="display: none; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; color: #155724;">
                        <p style="margin: 0; font-size: 14px;">
                            <span style="margin-left: 5px;">✓</span>
                            <?php echo esc_html( $already_text ); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        (function($) {
            $(document).ready(function() {
                var $wrapper = $('#<?php echo esc_js( $form_id ); ?>');
                var $form = $wrapper.find('.sp-form');
                var isVariable = $wrapper.data('is-variable') == '1';
                var outOfStockVariations = $wrapper.data('out-of-stock-variations') || [];
                var ajaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
                var productId = $wrapper.data('product-id');

                // ========== منطق محصولات Variable ==========
                if (isVariable) {
                    // گوش دادن به انتخاب variation در ووکامرس
                    $(document).on('found_variation', function(event, variation) {
                        var variationId = variation.variation_id;
                        
                        // آپدیت variation_id در فرم
                        $wrapper.find('.sp-variation-id').val(variationId);
                        
                        // چک کردن موجودی
                        if (!variation.is_in_stock) {
                            // ناموجود است - چک کن قبلاً ثبت‌نام کرده یا نه
                            checkSubscriptionStatus(variationId);
                        } else {
                            // موجود است - فرم را مخفی کن
                            $wrapper.slideUp(200);
                        }
                    });

                    // وقتی کاربر selection را ریست می‌کند
                    $(document).on('reset_data', function() {
                        $wrapper.slideUp(200);
                        resetFormState();
                    });
                    
                    // چک وضعیت اشتراک از سرور
                    function checkSubscriptionStatus(variationId) {
                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'stockpulse_check_subscription',
                                nonce: $form.find('input[name="nonce"]').val(),
                                product_id: productId,
                                variation_id: variationId
                            },
                            success: function(response) {
                                if (response.success && response.data.subscribed) {
                                    // قبلاً ثبت‌نام کرده
                                    showAlreadySubscribed();
                                } else {
                                    // ثبت‌نام نکرده - فرم را نمایش بده
                                    showForm();
                                }
                                $wrapper.slideDown(300);
                            },
                            error: function() {
                                // در صورت خطا، فرم را نمایش بده
                                showForm();
                                $wrapper.slideDown(300);
                            }
                        });
                    }
                    
                    function showForm() {
                        $wrapper.find('.sp-form').show();
                        $wrapper.find('.sp-notify-label').show();
                        $wrapper.find('.sp-success-state').hide();
                        $wrapper.find('.sp-already-state').hide();
                    }
                    
                    function showAlreadySubscribed() {
                        $wrapper.find('.sp-form').hide();
                        $wrapper.find('.sp-notify-label').hide();
                        $wrapper.find('.sp-success-state').hide();
                        $wrapper.find('.sp-already-state').show();
                    }
                    
                    function resetFormState() {
                        $wrapper.find('.sp-form').show();
                        $wrapper.find('.sp-notify-label').show();
                        $wrapper.find('.sp-message').hide();
                        $wrapper.find('.sp-success-state').hide();
                        $wrapper.find('.sp-already-state').hide();
                        $wrapper.find('.sp-submit-btn').prop('disabled', false).text('<?php echo esc_js( $button ); ?>');
                    }
                }

                // ========== ارسال فرم ==========
                if ($form.length === 0) return;

                $form.on('submit', function(e) {
                    e.preventDefault();

                    var $btn = $form.find('.sp-submit-btn');
                    var $msg = $form.find('.sp-message');
                    var $formInner = $wrapper.find('.sp-notify-form-inner');
                    var $desc = $formInner.find('.sp-notify-label');
                    var $successState = $formInner.find('.sp-success-state');
                    var originalText = $btn.text();

                    var phone = $form.find('.sp-phone-input').val();
                    var currentProductId = $form.find('input[name="product_id"]').val();
                    var variationId = $form.find('input[name="variation_id"]').val() || 0;
                    var nonce = $form.find('input[name="nonce"]').val();

                    // اعتبارسنجی شماره
                    if (!/^09[0-9]{9}$/.test(phone)) {
                        $msg.html('لطفاً شماره موبایل معتبر وارد کنید (مثال: 09123456789)')
                            .css({'background': '#f8d7da', 'color': '#721c24', 'border': '1px solid #f5c6cb', 'display': 'block'})
                            .hide().slideDown();
                        return;
                    }

                    $btn.prop('disabled', true).text('در حال ثبت...');
                    $msg.slideUp();

                    $.ajax({
                        url: ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'stockpulse_subscribe',
                            nonce: nonce,
                            phone: phone,
                            product_id: currentProductId,
                            variation_id: variationId
                        },
                        success: function(response) {
                            if (response.success) {
                                // ثبت موفق
                                $form.slideUp(300, function() {
                                    $desc.slideUp(200, function() {
                                        $successState.slideDown(300);
                                    });
                                });
                            } else {
                                $msg.html(response.data.message || 'خطایی رخ داده است.')
                                    .css({'background': '#f8d7da', 'color': '#721c24', 'border': '1px solid #f5c6cb', 'display': 'block'})
                                    .hide().slideDown();
                                $btn.prop('disabled', false).text(originalText);
                            }
                        },
                        error: function(xhr) {
                            var errorMsg = 'خطایی رخ داده است. لطفاً دوباره تلاش کنید.';
                            if (xhr.status === 403) {
                                errorMsg = 'درخواست مسدود شد. لطفاً صفحه را رفرش کنید.';
                            }
                            $msg.html(errorMsg)
                                .css({'background': '#f8d7da', 'color': '#721c24', 'border': '1px solid #f5c6cb', 'display': 'block'})
                                .hide().slideDown();
                            $btn.prop('disabled', false).text(originalText);
                        }
                    });
                });
            });
        })(jQuery);
        </script>
        <?php
        return ob_get_clean();
    }

    private function detect_product_id(): int {
        global $product, $post;

        if ( $product && is_a( $product, 'WC_Product' ) ) {
            return $product->get_id();
        }

        if ( function_exists( 'is_singular' ) && is_singular( 'product' ) && $post ) {
            return $post->ID;
        }

        $queried_object = get_queried_object();
        if ( $queried_object && isset( $queried_object->ID ) ) {
            if ( get_post_type( $queried_object->ID ) === 'product' ) {
                return $queried_object->ID;
            }
        }

        if ( $post && get_post_type( $post->ID ) === 'product' ) {
            return $post->ID;
        }

        return 0;
    }
}
