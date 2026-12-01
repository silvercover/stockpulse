<?php
/**
 * Silvercover SMS Stock Alerts for WooCommerce — Notify Me form template.
 *
 * @var int    $product_id
 * @var int    $variation_id
 * @var bool   $is_variable
 * @var bool   $is_subscribed
 * @var string $phone
 * @var string $heading_text
 * @var string $desc_text
 * @var string $button_text
 * @var string $already_text
 * @var string $unsubscribe_text
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="sp-notify-form-wrapper"
     data-product-id="<?php echo esc_attr( $product_id ); ?>"
     data-variation-id="<?php echo esc_attr( $variation_id ); ?>"
     data-is-variable="<?php echo esc_attr( $is_variable ? '1' : '0' ); ?>"
     data-is-subscribed="<?php echo esc_attr( $is_subscribed ? '1' : '0' ); ?>"
     <?php if ( $is_variable ) : ?>style="display:none;"<?php endif; ?>>

    <div class="sp-notify-form-inner">

        <?php if ( ! empty( $heading_text ) ) : ?>
            <h4 class="sp-notify-heading"><?php echo esc_html( $heading_text ); ?></h4>
        <?php endif; ?>

        <!-- Already Subscribed State -->
        <div class="sp-already-subscribed" <?php if ( ! $is_subscribed ) : ?>style="display:none;"<?php endif; ?>>
            <div class="sp-already-subscribed-box">
                <span class="sp-already-icon">&#10003;</span>
                <div class="sp-already-content">
                    <p class="sp-already-subscribed-text"><?php echo esc_html( $already_text ); ?></p>
                    <button type="button" class="sp-unsubscribe-btn">
                        <span class="sp-unsub-text"><?php echo esc_html( $unsubscribe_text ); ?></span>
                        <span class="sp-unsub-loading" style="display:none;">
                            <span class="sp-spinner sp-spinner-small"></span>
                        </span>
                    </button>
                </div>
            </div>
            <div class="sp-unsub-message" style="display:none;" role="alert"></div>
        </div>

        <!-- Subscription Form -->
        <div class="sp-form-container" <?php if ( $is_subscribed ) : ?>style="display:none;"<?php endif; ?>>
            <?php if ( ! empty( $desc_text ) ) : ?>
                <p class="sp-notify-label"><?php echo esc_html( $desc_text ); ?></p>
            <?php endif; ?>

            <form class="sp-notify-form" method="post" novalidate>
                <div class="sp-form-row">
                    <input
                        type="tel"
                        class="sp-phone-input"
                        name="sp_phone"
                        placeholder="<?php echo esc_attr__( '09xxxxxxxxx', 'silvercover-sms-stock' ); ?>"
                        value="<?php echo esc_attr( $phone ); ?>"
                        inputmode="numeric"
                        pattern="^(\+98|0)?9\d{9}$"
                        maxlength="13"
                        autocomplete="tel"
                        required
                        dir="ltr"
                    >

                    <button type="submit" class="sp-submit-btn">
                        <span class="sp-btn-text"><?php echo esc_html( $button_text ); ?></span>
                        <span class="sp-btn-loading" style="display:none;">
                            <span class="sp-spinner"></span>
                        </span>
                    </button>
                </div>

                <input type="hidden" name="sp_product_id" value="<?php echo esc_attr( $product_id ); ?>">
                <input type="hidden" name="sp_variation_id" class="sp-variation-id-input" value="<?php echo esc_attr( $variation_id ); ?>">

                <div class="sp-form-message" style="display:none;" role="alert"></div>
            </form>
        </div>

    </div>
</div>
