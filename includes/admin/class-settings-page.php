<?php

namespace SilvercoverSmsStock\Admin;

if (! defined('ABSPATH')) {
    exit;
}

class SettingsPage
{

    public function render(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified inside save().
        if (isset($_POST['silvercover_sms_stock_save_settings'])) {
            $this->save();
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation.
        $active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'general';
?>
        <div class="wrap">
            <h1><?php esc_html_e('Silvercover SMS Stock Alerts for WooCommerce Settings', 'silvercover-sms-stock'); ?></h1>

            <nav class="nav-tab-wrapper">
                <a href="<?php echo esc_url(admin_url('admin.php?page=silvercover-sms-stock-settings&tab=general')); ?>"
                    class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('General', 'silvercover-sms-stock'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=silvercover-sms-stock-settings&tab=sms')); ?>"
                    class="nav-tab <?php echo $active_tab === 'sms' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('SMS Gateway', 'silvercover-sms-stock'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=silvercover-sms-stock-settings&tab=display')); ?>"
                    class="nav-tab <?php echo $active_tab === 'display' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('Display', 'silvercover-sms-stock'); ?>
                </a>
            </nav>

            <form method="post" action="">
                <?php wp_nonce_field('silvercover_sms_stock_settings_nonce', 'silvercover_sms_stock_nonce'); ?>

                <?php
                switch ($active_tab) {
                    case 'sms':
                        $this->render_sms_tab();
                        break;
                    case 'display':
                        $this->render_display_tab();
                        break;
                    default:
                        $this->render_general_tab();
                        break;
                }
                ?>

                <input type="hidden" name="silvercover_sms_stock_active_tab" value="<?php echo esc_attr($active_tab); ?>">
                <?php submit_button(__('Save Settings', 'silvercover-sms-stock'), 'primary', 'silvercover_sms_stock_save_settings'); ?>
            </form>
        </div>
    <?php
    }

    /* =====================================================================
       General Tab
       ===================================================================== */

    private function render_general_tab(): void
    {
        $enabled          = get_option('silvercover_sms_stock_enabled', 'yes');
        $auto_notify      = get_option('silvercover_sms_stock_auto_notify', 'yes');
        $after_action     = get_option('silvercover_sms_stock_after_notify_action', 'notified');
        $expire_days      = get_option('silvercover_sms_stock_expire_days', 90);
        $rate_limit       = get_option('silvercover_sms_stock_rate_limit', 5);
        $batch_size       = get_option('silvercover_sms_stock_batch_size', 50);
        $visibility       = get_option('silvercover_sms_stock_user_visibility', 'both');
        $name_fallback    = get_option('silvercover_sms_stock_customer_name_fallback', 'مشتری گرامی');
    ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e('Enable Plugin', 'silvercover-sms-stock'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="silvercover_sms_stock_enabled" value="yes"
                            <?php checked($enabled, 'yes'); ?>>
                        <?php esc_html_e('Enable Silvercover SMS Stock Alerts globally', 'silvercover-sms-stock'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Auto Notification', 'silvercover-sms-stock'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="silvercover_sms_stock_auto_notify" value="yes"
                            <?php checked($auto_notify, 'yes'); ?>>
                        <?php esc_html_e('Automatically notify subscribers when product is back in stock', 'silvercover-sms-stock'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('After Notification Action', 'silvercover-sms-stock'); ?></th>
                <td>
                    <select name="silvercover_sms_stock_after_notify_action">
                        <option value="auto_delete" <?php selected($after_action, 'auto_delete'); ?>>
                            <?php esc_html_e('Auto Delete', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="notified" <?php selected($after_action, 'notified'); ?>>
                            <?php esc_html_e('Mark as Notified', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="persistent" <?php selected($after_action, 'persistent'); ?>>
                            <?php esc_html_e('Persistent', 'silvercover-sms-stock'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Auto Delete: removes subscription after notification.', 'silvercover-sms-stock'); ?><br>
                        <?php esc_html_e('Mark as Notified: keeps record for statistics, user must re-subscribe.', 'silvercover-sms-stock'); ?><br>
                        <?php esc_html_e('Persistent: keeps subscription active, user gets notified on every restock.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('User Visibility', 'silvercover-sms-stock'); ?></th>
                <td>
                    <select name="silvercover_sms_stock_user_visibility">
                        <option value="both" <?php selected($visibility, 'both'); ?>>
                            <?php esc_html_e('All Users (Guests + Logged-in)', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="logged_in" <?php selected($visibility, 'logged_in'); ?>>
                            <?php esc_html_e('Logged-in Users Only', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="guest" <?php selected($visibility, 'guest'); ?>>
                            <?php esc_html_e('Guests Only', 'silvercover-sms-stock'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Choose who can see and use the notify form.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Default Customer Name', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="text" name="silvercover_sms_stock_customer_name_fallback"
                        value="<?php echo esc_attr($name_fallback); ?>"
                        class="regular-text">
                    <p class="description">
                        <?php esc_html_e('Used in SMS when customer name is not available (e.g. guest users).', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Expire Subscriptions After (days)', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="number" name="silvercover_sms_stock_expire_days" min="0"
                        value="<?php echo esc_attr($expire_days); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Set to 0 to disable auto-expiration.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Rate Limit (per IP per hour)', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="number" name="silvercover_sms_stock_rate_limit" min="0"
                        value="<?php echo esc_attr($rate_limit); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Maximum subscription requests per IP address per hour. Set to 0 to disable.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Batch Size', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="number" name="silvercover_sms_stock_batch_size" min="1"
                        value="<?php echo esc_attr($batch_size); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Number of notifications to send per batch when product becomes available.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>
        </table>
    <?php
    }

    /* =====================================================================
       SMS Gateway Tab
       ===================================================================== */
    private function render_sms_tab(): void
    {
        $gateway = get_option('silvercover_sms_stock_sms_gateway', 'kavenegar');

        // Kavenegar settings
        $kav_api_key      = '';
        $kav_sender       = get_option('silvercover_sms_stock_kavenegar_sender', '');
        $kav_send_mode    = get_option('silvercover_sms_stock_kavenegar_send_mode', 'pattern');
        $kav_pattern_name = get_option('silvercover_sms_stock_kavenegar_pattern_name', '');
        $kav_template     = get_option('silvercover_sms_stock_kavenegar_template', '');

        // SMS.ir settings
        $smsir_api_key     = '';
        $smsir_sender      = get_option('silvercover_sms_stock_smsir_sender', '');
        $smsir_send_mode   = get_option('silvercover_sms_stock_smsir_send_mode', 'pattern');
        $smsir_template_id = get_option('silvercover_sms_stock_smsir_template_id', '');
        $smsir_template    = get_option('silvercover_sms_stock_smsir_template', '');
        $kav_has_key    = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_kavenegar_api_key'));
        $smsir_has_key  = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_smsir_api_key'));
        $meli_has_user  = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_melipayamak_username'));
        $meli_has_pass  = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_melipayamak_password'));

        $kav_has_creds   = $kav_has_key;
        $smsir_has_creds = $smsir_has_key;
        $meli_has_creds  = $meli_has_user && $meli_has_pass;

        // Twilio settings
        $twilio_sender   = get_option('silvercover_sms_stock_twilio_sender', '');
        $twilio_template = get_option('silvercover_sms_stock_twilio_template', '');
        $twilio_has_sid  = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_twilio_account_sid'));
        $twilio_has_tok  = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_twilio_auth_token'));
        $twilio_has_creds = $twilio_has_sid && $twilio_has_tok;

        // Vonage settings
        $vonage_sender     = get_option('silvercover_sms_stock_vonage_sender', '');
        $vonage_template   = get_option('silvercover_sms_stock_vonage_template', '');
        $vonage_has_key    = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_vonage_api_key'));
        $vonage_has_secret = ! empty(\SilvercoverSmsStock\Secrets::get('silvercover_sms_stock_vonage_api_secret'));
        $vonage_has_creds  = $vonage_has_key && $vonage_has_secret;
    ?>
        <table class="form-table">

            <!-- Gateway Selection -->
            <tr>
                <th scope="row"><?php esc_html_e('SMS Gateway', 'silvercover-sms-stock'); ?></th>
                <td>
                    <select name="silvercover_sms_stock_sms_gateway" id="sp-sms-gateway">
                        <option value="kavenegar" <?php selected($gateway, 'kavenegar'); ?>>Kavenegar</option>
                        <option value="smsir" <?php selected($gateway, 'smsir'); ?>>SMS.ir</option>
                        <option value="melipayamak" <?php selected($gateway, 'melipayamak'); ?>>MeliPayamak</option>
                        <option value="twilio" <?php selected($gateway, 'twilio'); ?>>Twilio</option>
                        <option value="vonage" <?php selected($gateway, 'vonage'); ?>>Vonage (Nexmo)</option>
                    </select>
                </td>
            </tr>
        </table>

        <!-- ============================================
         Kavenegar Settings
         ============================================ -->
        <div class="sp-gateway-settings sp-settings-kavenegar" data-has-credentials="<?php echo $kav_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'kavenegar' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('Kavenegar Settings', 'silvercover-sms-stock'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('API Key', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_kavenegar_api_key', 'password', $kav_has_key); ?>
                        <p class="description">
                            <?php esc_html_e('Get your API key from Kavenegar panel → Settings → API Key', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_kavenegar_sender"
                            value="<?php echo esc_attr($kav_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="10008663">
                        <p class="description">
                            <?php esc_html_e('Your dedicated Kavenegar line number. Required for plain text mode.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_kavenegar_send_mode" value="pattern"
                                <?php checked($kav_send_mode, 'pattern'); ?>>
                            <?php esc_html_e('Pattern / Lookup (Recommended)', 'silvercover-sms-stock'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_kavenegar_send_mode" value="plain"
                                <?php checked($kav_send_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'silvercover-sms-stock'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-kav-pattern-row">
                    <th scope="row"><?php esc_html_e('Pattern Name', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_kavenegar_pattern_name"
                            value="<?php echo esc_attr($kav_pattern_name); ?>"
                            class="regular-text" dir="ltr">
                        <p class="description">
                            <?php esc_html_e('Token mapping:', 'silvercover-sms-stock'); ?><br>
                            <code>token</code> = product_name<br>
                            <code>token2</code> = product_price<br>
                            <code>token3</code> = product_url<br>
                            <code>token10</code> = variation_name<br>
                            <code>token20</code> = customer_name
                        </p>
                    </td>
                </tr>
                <tr class="sp-kav-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <textarea name="silvercover_sms_stock_kavenegar_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                                echo esc_textarea($kav_template);
                                                                                                                ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'silvercover-sms-stock'); ?><br>
                            <code>{product_name}</code>, <code>{product_price}</code>,
                            <code>{product_url}</code>, <code>{customer_name}</code>,
                            <code>{variation_name}</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ============================================
         SMS.ir Settings
         ============================================ -->
        <div class="sp-gateway-settings sp-settings-smsir" data-has-credentials="<?php echo $smsir_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'smsir' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('SMS.ir Settings', 'silvercover-sms-stock'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('API Key', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_smsir_api_key', 'password', $smsir_has_key); ?>
                        <p class="description">
                            <?php esc_html_e('Get your API key from SMS.ir panel → Developers → API Keys', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_smsir_sender"
                            value="<?php echo esc_attr($smsir_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="30007732xxxxxx">
                        <p class="description">
                            <?php esc_html_e('Your dedicated SMS.ir line number. Required for plain text mode.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_smsir_send_mode" value="pattern"
                                <?php checked($smsir_send_mode, 'pattern'); ?>>
                            <?php esc_html_e('Template / Verify (Recommended)', 'silvercover-sms-stock'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_smsir_send_mode" value="plain"
                                <?php checked($smsir_send_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'silvercover-sms-stock'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-smsir-pattern-row">
                    <th scope="row"><?php esc_html_e('Template ID', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_smsir_template_id"
                            value="<?php echo esc_attr($smsir_template_id); ?>"
                            class="regular-text" dir="ltr" placeholder="12345">
                        <p class="description">
                            <?php esc_html_e('Enter the numeric Template ID from SMS.ir panel → Developers → Fast Send Modules.', 'silvercover-sms-stock'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Parameter mapping:', 'silvercover-sms-stock'); ?><br>
                            <code>#PRODUCTNAME#</code> = <?php esc_html_e('Product name', 'silvercover-sms-stock'); ?><br>
                            <code>#PRODUCTPRICE#</code> = <?php esc_html_e('Product price', 'silvercover-sms-stock'); ?><br>
                            <code>#PRODUCTURL#</code> = <?php esc_html_e('Product URL', 'silvercover-sms-stock'); ?><br>
                            <code>#VARIATIONNAME#</code> = <?php esc_html_e('Variation name', 'silvercover-sms-stock'); ?><br>
                            <code>#CUSTOMERNAME#</code> = <?php esc_html_e('Customer name', 'silvercover-sms-stock'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Example template text in SMS.ir panel:', 'silvercover-sms-stock'); ?><br>
                            <code dir="rtl">سلام #CUSTOMERNAME#، محصول #PRODUCTNAME# با قیمت #PRODUCTPRICE# موجود شد. لینک: #PRODUCTURL#</code>
                        </p>
                    </td>
                </tr>
                <tr class="sp-smsir-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <textarea name="silvercover_sms_stock_smsir_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                            echo esc_textarea($smsir_template);
                                                                                                            ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'silvercover-sms-stock'); ?><br>
                            <code>{product_name}</code>, <code>{product_price}</code>,
                            <code>{product_url}</code>, <code>{customer_name}</code>,
                            <code>{variation_name}</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ============================================
         MeliPayamak Settings
         ============================================ -->
        <?php
        $meli_username = '';
        $meli_password = '';
        $meli_sender   = get_option('silvercover_sms_stock_melipayamak_sender', '');
        $meli_mode     = get_option('silvercover_sms_stock_melipayamak_send_mode', 'pattern');
        $meli_body_id  = get_option('silvercover_sms_stock_melipayamak_body_id', '');
        $meli_template = get_option('silvercover_sms_stock_melipayamak_template', '');
        ?>
        <div class="sp-gateway-settings sp-settings-melipayamak" data-has-credentials="<?php echo $meli_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'melipayamak' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('MeliPayamak Settings', 'silvercover-sms-stock'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Username', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_melipayamak_username', 'text', $meli_has_user); ?>
                        <p class="description">
                            <?php esc_html_e('Your MeliPayamak panel username (usually your phone number).', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Password', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_melipayamak_password', 'password', $meli_has_pass); ?>
                        <p class="description">
                            <?php esc_html_e('Your MeliPayamak panel password.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_melipayamak_sender"
                            value="<?php echo esc_attr($meli_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="50004xxxxxxx">
                        <p class="description">
                            <?php esc_html_e('Your dedicated MeliPayamak line number. Required for plain text mode.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_melipayamak_send_mode" value="pattern"
                                <?php checked($meli_mode, 'pattern'); ?>>
                            <?php esc_html_e('Pattern / Body ID (Recommended)', 'silvercover-sms-stock'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="silvercover_sms_stock_melipayamak_send_mode" value="plain"
                                <?php checked($meli_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'silvercover-sms-stock'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-meli-pattern-row">
                    <th scope="row"><?php esc_html_e('Body ID', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_melipayamak_body_id"
                            value="<?php echo esc_attr($meli_body_id); ?>"
                            class="regular-text" dir="ltr" placeholder="12345">
                        <p class="description">
                            <?php esc_html_e('Enter the numeric Body ID from MeliPayamak panel → SMS Settings → Pattern SMS.', 'silvercover-sms-stock'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Parameter order (semicolon-separated):', 'silvercover-sms-stock'); ?><br>
                            <code>1</code> = <?php esc_html_e('Customer name', 'silvercover-sms-stock'); ?><br>
                            <code>2</code> = <?php esc_html_e('Product name', 'silvercover-sms-stock'); ?><br>
                            <code>3</code> = <?php esc_html_e('Product price', 'silvercover-sms-stock'); ?><br>
                            <code>4</code> = <?php esc_html_e('Product URL', 'silvercover-sms-stock'); ?><br>
                            <code>5</code> = <?php esc_html_e('Variation name', 'silvercover-sms-stock'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Example pattern text in MeliPayamak panel:', 'silvercover-sms-stock'); ?><br>
                            <code dir="rtl">سلام name; محصول product; با قیمت price; موجود شد. لینک: url;</code>
                        </p>
                    </td>
                </tr>
                <tr class="sp-meli-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <textarea name="silvercover_sms_stock_melipayamak_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                                echo esc_textarea($meli_template);
                                                                                                                ?>
            <tr class="sp-meli-plain-row">
                <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                <td>
                    <textarea name="silvercover_sms_stock_melipayamak_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                            echo esc_textarea($meli_template);
                                                                                                            ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'silvercover-sms-stock'); ?><br>
                            <code>{product_name}</code>, <code>{product_price}</code>,
                            <code>{product_url}</code>, <code>{customer_name}</code>,
                            <code>{variation_name}</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ============================================
         Twilio Settings
         ============================================ -->
        <div class="sp-gateway-settings sp-settings-twilio" data-has-credentials="<?php echo $twilio_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'twilio' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('Twilio Settings', 'silvercover-sms-stock'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Account SID', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_twilio_account_sid', 'text', $twilio_has_sid); ?>
                        <p class="description">
                            <?php esc_html_e('Your Twilio Account SID from Twilio Console (starts with AC).', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Auth Token', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_twilio_auth_token', 'password', $twilio_has_tok); ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number / Messaging Service SID', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_twilio_sender"
                            value="<?php echo esc_attr($twilio_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="+15017122661 or MG...">
                        <p class="description">
                            <?php esc_html_e('Enter a Twilio phone number in E.164 format (e.g. +15017122661) or a Messaging Service SID (starts with MG).', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <textarea name="silvercover_sms_stock_twilio_template" rows="4" class="large-text"><?php echo esc_textarea($twilio_template); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'silvercover-sms-stock'); ?><br>
                            <code>{product_name}</code>, <code>{product_price}</code>,
                            <code>{product_url}</code>, <code>{customer_name}</code>,
                            <code>{variation_name}</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ============================================
         Vonage (Nexmo) Settings
         ============================================ -->
        <div class="sp-gateway-settings sp-settings-vonage" data-has-credentials="<?php echo $vonage_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'vonage' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('Vonage (Nexmo) Settings', 'silvercover-sms-stock'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('API Key', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_vonage_api_key', 'text', $vonage_has_key); ?>
                        <p class="description">
                            <?php esc_html_e('Your Vonage API Key from Vonage Dashboard.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('API Secret', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <?php $this->render_secret_input('silvercover_sms_stock_vonage_api_secret', 'password', $vonage_has_secret); ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender ID / Number', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <input type="text" name="silvercover_sms_stock_vonage_sender"
                            value="<?php echo esc_attr($vonage_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="Vonage or +15017122661">
                        <p class="description">
                            <?php esc_html_e('Alphanumeric Sender ID (e.g. YourBrand) or a virtual phone number.', 'silvercover-sms-stock'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('SMS Template', 'silvercover-sms-stock'); ?></th>
                    <td>
                        <textarea name="silvercover_sms_stock_vonage_template" rows="4" class="large-text"><?php echo esc_textarea($vonage_template); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'silvercover-sms-stock'); ?><br>
                            <code>{product_name}</code>, <code>{product_price}</code>,
                            <code>{product_url}</code>, <code>{customer_name}</code>,
                            <code>{variation_name}</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ============================================
         Test Section (shared)
         ============================================ -->
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e('Test Connection', 'silvercover-sms-stock'); ?></th>
                <td>
                    <button type="button" class="button" id="sp-test-connection">
                        <?php esc_html_e('Test Connection', 'silvercover-sms-stock'); ?>
                    </button>
                    <span id="sp-test-connection-result" class="sp-ajax-result"></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Send Test SMS', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="text" id="sp-test-phone" placeholder="09xxxxxxxxx" class="regular-text" dir="ltr">
                    <button type="button" class="button" id="sp-send-test-sms">
                        <?php esc_html_e('Send Test SMS', 'silvercover-sms-stock'); ?>
                    </button>
                    <span id="sp-test-sms-result" class="sp-ajax-result"></span>
                </td>
            </tr>
        </table>
    <?php
    }


    /**
     * Render a secret/credential input that shows masked stars when saved,
     * with an Edit button to unlock and clear it for a new value.
     */
    private function render_secret_input(string $name, string $type = 'password', bool $has_value = false): void
    {
        $autocomplete = $type === 'password' ? 'new-password' : 'off';
        ?>
        <div class="sp-secret-field-wrap" style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <input
                type="<?php echo esc_attr($type); ?>"
                name="<?php echo esc_attr($name); ?>"
                value="<?php echo $has_value ? '••••••••••••' : ''; ?>"
                class="regular-text sp-secret-input"
                dir="ltr"
                autocomplete="<?php echo esc_attr($autocomplete); ?>"
                data-has-saved="<?php echo $has_value ? '1' : '0'; ?>"
                <?php disabled($has_value); ?>
            >
            <?php if ($has_value) : ?>
                <button type="button" class="button sp-edit-secret-btn">
                    <?php esc_html_e('Edit', 'silvercover-sms-stock'); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php
    }

    /* =====================================================================
       Display Tab
       ===================================================================== */

    private function render_display_tab(): void
    {
        $position     = get_option('silvercover_sms_stock_display_position', 'replace_cart');
        $heading_text = get_option('silvercover_sms_stock_heading_text', '');
        $desc_text    = get_option('silvercover_sms_stock_description_text', '');
        $button_text  = get_option('silvercover_sms_stock_button_text', '');
        $success_msg  = get_option('silvercover_sms_stock_success_message', '');
        $already_text = get_option('silvercover_sms_stock_already_subscribed_text', '');
        $btn_bg       = sanitize_hex_color(get_option('silvercover_sms_stock_btn_bg_color', '#0073aa')) ?: '#0073aa';
        $btn_text_clr = sanitize_hex_color(get_option('silvercover_sms_stock_btn_text_color', '#ffffff')) ?: '#ffffff';
        $label_clr    = sanitize_hex_color(get_option('silvercover_sms_stock_label_color', '#333333')) ?: '#333333';
        $btn_radius   = absint(get_option('silvercover_sms_stock_btn_border_radius', '6'));
        $box_bg       = sanitize_hex_color(get_option('silvercover_sms_stock_box_bg_color', '#fafafa')) ?: '#fafafa';

        if (empty($heading_text)) {
            $heading_text = __('Notify Me When Available', 'silvercover-sms-stock');
        }
        if (empty($desc_text)) {
            $desc_text = __('This product is currently out of stock. Enter your phone number to be notified when it becomes available.', 'silvercover-sms-stock');
        }
        if (empty($button_text)) {
            $button_text = __('Notify Me When Available', 'silvercover-sms-stock');
        }
        if (empty($success_msg)) {
            $success_msg = __('Your number has been successfully registered.', 'silvercover-sms-stock');
        }
        if (empty($already_text)) {
            $already_text = __('You have already registered for this product. We will notify you when it becomes available.', 'silvercover-sms-stock');
        }
    ?>
        <table class="form-table">

            <!-- Position -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Position', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Display Position', 'silvercover-sms-stock'); ?></th>
                <td>
                    <select name="silvercover_sms_stock_display_position">
                        <option value="before_price" <?php selected($position, 'before_price'); ?>>
                            <?php esc_html_e('Before Price', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="after_price" <?php selected($position, 'after_price'); ?>>
                            <?php esc_html_e('After Price', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="replace_cart" <?php selected($position, 'replace_cart'); ?>>
                            <?php esc_html_e('Replace Add to Cart Button', 'silvercover-sms-stock'); ?>
                        </option>
                        <option value="after_gallery" <?php selected($position, 'after_gallery'); ?>>
                            <?php esc_html_e('After Product Gallery', 'silvercover-sms-stock'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Note: The exact position may vary depending on your theme. "Replace Add to Cart" hides the default button and quantity field via CSS.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>

            <!-- Shortcode -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Shortcode', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Usage', 'silvercover-sms-stock'); ?></th>
                <td>
                    <p class="description"><?php esc_html_e('You can use the following shortcode to display the form anywhere:', 'silvercover-sms-stock'); ?></p>
                    <br>
                    <code>[silvercover_sms_stock_form product_id="123"]</code>
                    <p class="description" style="margin-top:6px;">
                        <?php esc_html_e('For a specific variation:', 'silvercover-sms-stock'); ?>
                    </p>
                    <code>[silvercover_sms_stock_form product_id="123" variation_id="456"]</code>
                </td>
            </tr>

            <!-- Template Override -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Template Override', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('How to Override', 'silvercover-sms-stock'); ?></th>
                <td>
                    <p class="description">
                        <?php esc_html_e('To customize the notify form template:', 'silvercover-sms-stock'); ?>
                    </p>
                    <ol style="margin-top:8px;">
                        <li>
                            <?php
                            printf(
                                /* translators: %1$s: source path, %2$s: destination path */
                                esc_html__('Copy %1$s to %2$s', 'silvercover-sms-stock'),
                                '<code>plugins/silvercover-sms-stock/templates/notify-form.php</code>',
                                '<code>your-theme/silvercover-sms-stock/notify-form.php</code>'
                            );
                            ?>
                        </li>
                        <li><?php esc_html_e('Edit the copied file in your theme.', 'silvercover-sms-stock'); ?></li>
                        <li><?php esc_html_e('Your customized template will be used instead of the default.', 'silvercover-sms-stock'); ?></li>
                    </ol>

                    <?php if (\SilvercoverSmsStock\TemplateLoader::is_overridden('notify-form.php')) : ?>
                        <div style="margin-top:10px; padding:8px 12px; background:#fff3cd; border:1px solid #ffc107; border-radius:4px;">
                            <strong>&#9888; <?php esc_html_e('Template is currently overridden:', 'silvercover-sms-stock'); ?></strong><br>
                            <code><?php echo esc_html(str_replace(ABSPATH, '', \SilvercoverSmsStock\TemplateLoader::get_override_path('notify-form.php'))); ?></code>
                        </div>
                    <?php else : ?>
                        <div style="margin-top:10px; padding:8px 12px; background:#d4edda; border:1px solid #c3e6cb; border-radius:4px;">
                            &#10003; <?php esc_html_e('Using default plugin template.', 'silvercover-sms-stock'); ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>

            <!-- Texts -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Texts', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Form Heading', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="text" name="silvercover_sms_stock_heading_text"
                        value="<?php echo esc_attr($heading_text); ?>" class="large-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Description Text', 'silvercover-sms-stock'); ?></th>
                <td>
                    <textarea name="silvercover_sms_stock_description_text" rows="3"
                        class="large-text"><?php echo esc_textarea($desc_text); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Text', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="text" name="silvercover_sms_stock_button_text"
                        value="<?php echo esc_attr($button_text); ?>" class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Success Message', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="text" name="silvercover_sms_stock_success_message"
                        value="<?php echo esc_attr($success_msg); ?>" class="large-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Already Subscribed Message', 'silvercover-sms-stock'); ?></th>
                <td>
                    <textarea name="silvercover_sms_stock_already_subscribed_text" rows="2"
                        class="large-text"><?php echo esc_textarea($already_text); ?></textarea>
                </td>
            </tr>

            <!-- Colors & Appearance -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Colors & Appearance', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Background Color', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="color" name="silvercover_sms_stock_btn_bg_color" value="<?php echo esc_attr($btn_bg); ?>">
                    <code><?php echo esc_html($btn_bg); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Text Color', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="color" name="silvercover_sms_stock_btn_text_color" value="<?php echo esc_attr($btn_text_clr); ?>">
                    <code><?php echo esc_html($btn_text_clr); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Label / Description Color', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="color" name="silvercover_sms_stock_label_color" value="<?php echo esc_attr($label_clr); ?>">
                    <code><?php echo esc_html($label_clr); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Box Background Color', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="color" name="silvercover_sms_stock_box_bg_color" value="<?php echo esc_attr($box_bg); ?>">
                    <code><?php echo esc_html($box_bg); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Border Radius (px)', 'silvercover-sms-stock'); ?></th>
                <td>
                    <input type="number" name="silvercover_sms_stock_btn_border_radius" min="0" max="50"
                        value="<?php echo esc_attr($btn_radius); ?>" class="small-text">
                    <span>px</span>
                    <p class="description">
                        <?php esc_html_e('0 = square corners, 25 = fully rounded.', 'silvercover-sms-stock'); ?>
                    </p>
                </td>
            </tr>

            <!-- Preview -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Preview', 'silvercover-sms-stock'); ?></h2>
                </th>
            </tr>
            <tr>
                <td colspan="2">
                    <div id="sp-preview-box"
                        style="max-width:500px; padding:20px; border:1px solid #e0e0e0; border-radius:8px;
                                background-color:<?php echo esc_attr($box_bg); ?>;">
                        <h4 id="sp-preview-heading"
                            style="margin:0 0 8px; font-size:16px; font-weight:700;
                                   color:<?php echo esc_attr($label_clr); ?>;">
                            <?php echo esc_html($heading_text); ?>
                        </h4>
                        <p id="sp-preview-desc"
                            style="margin:0 0 12px; font-size:14px;
                                  color:<?php echo esc_attr($label_clr); ?>;">
                            <?php echo esc_html($desc_text); ?>
                        </p>
                        <div style="display:flex; gap:10px; align-items:stretch;">
                            <input type="text" value="09123456789" disabled
                                style="flex:1; padding:10px 14px; font-size:15px;
                                          border:1px solid #ccc; border-radius:6px; direction:ltr;">
                            <button type="button" id="sp-preview-btn" disabled
                                style="padding:10px 24px; font-size:14px; font-weight:600;
                                           border:none; cursor:default; white-space:nowrap;
                                           background-color:<?php echo esc_attr($btn_bg); ?>;
                                           color:<?php echo esc_attr($btn_text_clr); ?>;
                                           border-radius:<?php echo esc_attr($btn_radius); ?>px;">
                                <?php echo esc_html($button_text); ?>
                            </button>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
<?php
    }

    /* =====================================================================
       Save Settings
       ===================================================================== */

    private function save(): void
    {
        if (! isset($_POST['silvercover_sms_stock_nonce'])) {
            return;
        }

        $nonce = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_nonce']));

        if (! wp_verify_nonce($nonce, 'silvercover_sms_stock_settings_nonce')) {
            return;
        }

        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        $tab = 'general';
        if (isset($_POST['silvercover_sms_stock_active_tab'])) {
            $tab = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_active_tab']));
        }

        switch ($tab) {
            case 'general':
                $this->save_general();
                break;
            case 'sms':
                $this->save_sms();
                break;
            case 'display':
                $this->save_display();
                break;
        }

        add_settings_error('silvercover-sms-stock', 'settings_saved', __('Settings saved.', 'silvercover-sms-stock'), 'success');
        settings_errors('silvercover-sms-stock');
    }

    /* =====================================================================
       Save Handlers (nonce verified in save())
       ===================================================================== */

    // phpcs:disable WordPress.Security.NonceVerification.Missing

    private function save_general(): void
    {
        update_option('silvercover_sms_stock_enabled', isset($_POST['silvercover_sms_stock_enabled']) ? 'yes' : 'no');
        update_option('silvercover_sms_stock_auto_notify', isset($_POST['silvercover_sms_stock_auto_notify']) ? 'yes' : 'no');

        // After notify action
        $allowed_actions = array('auto_delete', 'notified', 'persistent');
        $action          = 'notified';
        if (isset($_POST['silvercover_sms_stock_after_notify_action'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_after_notify_action']));
            if (in_array($raw, $allowed_actions, true)) {
                $action = $raw;
            }
        }
        update_option('silvercover_sms_stock_after_notify_action', $action);

        // User visibility
        $allowed_visibility = array('both', 'logged_in', 'guest');
        $visibility         = 'both';
        if (isset($_POST['silvercover_sms_stock_user_visibility'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_user_visibility']));
            if (in_array($raw, $allowed_visibility, true)) {
                $visibility = $raw;
            }
        }
        update_option('silvercover_sms_stock_user_visibility', $visibility);

        // Customer name fallback
        $name_fallback = 'مشتری گرامی';
        if (isset($_POST['silvercover_sms_stock_customer_name_fallback'])) {
            $name_fallback = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_customer_name_fallback']));
        }
        update_option('silvercover_sms_stock_customer_name_fallback', $name_fallback);

        // Expire days
        $expire_days = 90;
        if (isset($_POST['silvercover_sms_stock_expire_days'])) {
            $expire_days = absint($_POST['silvercover_sms_stock_expire_days']);
        }
        update_option('silvercover_sms_stock_expire_days', $expire_days);

        // Rate limit
        $rate_limit = 5;
        if (isset($_POST['silvercover_sms_stock_rate_limit'])) {
            $rate_limit = absint($_POST['silvercover_sms_stock_rate_limit']);
        }
        update_option('silvercover_sms_stock_rate_limit', $rate_limit);

        // Batch size
        $batch_size = 50;
        if (isset($_POST['silvercover_sms_stock_batch_size'])) {
            $batch_size = max(1, absint($_POST['silvercover_sms_stock_batch_size']));
        }
        update_option('silvercover_sms_stock_batch_size', $batch_size);
    }

    /* =====================================================================
       Save SMS
       ===================================================================== */

    private function save_sms(): void
    {
        // Active gateway
        $allowed_gateways = array('kavenegar', 'smsir', 'melipayamak', 'twilio', 'vonage');
        $gateway          = 'kavenegar';
        if (isset($_POST['silvercover_sms_stock_sms_gateway'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_sms_gateway']));
            if (in_array($raw, $allowed_gateways, true)) {
                $gateway = $raw;
            }
        }
        update_option('silvercover_sms_stock_sms_gateway', $gateway);

        // Kavenegar settings
        $kav_fields = array(
            'silvercover_sms_stock_kavenegar_api_key'      => 'text',
            'silvercover_sms_stock_kavenegar_sender'       => 'text',
            'silvercover_sms_stock_kavenegar_pattern_name' => 'text',
        );

        foreach ($kav_fields as $key => $type) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\SilvercoverSmsStock\Secrets::sensitive($key)) {
                if ($value !== '' && ! \SilvercoverSmsStock\Secrets::save($key, $value)) { add_settings_error('silvercover-sms-stock','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        $kav_allowed_modes = array('pattern', 'plain');
        $kav_mode          = 'pattern';
        if (isset($_POST['silvercover_sms_stock_kavenegar_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_kavenegar_send_mode']));
            if (in_array($raw, $kav_allowed_modes, true)) {
                $kav_mode = $raw;
            }
        }
        update_option('silvercover_sms_stock_kavenegar_send_mode', $kav_mode);

        $kav_template = '';
        if (isset($_POST['silvercover_sms_stock_kavenegar_template'])) {
            $kav_template = sanitize_textarea_field(wp_unslash($_POST['silvercover_sms_stock_kavenegar_template']));
        }
        update_option('silvercover_sms_stock_kavenegar_template', $kav_template);

        // SMS.ir settings
        $smsir_fields = array(
            'silvercover_sms_stock_smsir_api_key'     => 'text',
            'silvercover_sms_stock_smsir_sender'      => 'text',
            'silvercover_sms_stock_smsir_template_id' => 'text',
        );

        foreach ($smsir_fields as $key => $type) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\SilvercoverSmsStock\Secrets::sensitive($key)) {
                if ($value !== '' && ! \SilvercoverSmsStock\Secrets::save($key, $value)) { add_settings_error('silvercover-sms-stock','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        $smsir_allowed_modes = array('pattern', 'plain');
        $smsir_mode          = 'pattern';
        if (isset($_POST['silvercover_sms_stock_smsir_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_smsir_send_mode']));
            if (in_array($raw, $smsir_allowed_modes, true)) {
                $smsir_mode = $raw;
            }
        }
        update_option('silvercover_sms_stock_smsir_send_mode', $smsir_mode);

        $smsir_template = '';
        if (isset($_POST['silvercover_sms_stock_smsir_template'])) {
            $smsir_template = sanitize_textarea_field(wp_unslash($_POST['silvercover_sms_stock_smsir_template']));
        }
        update_option('silvercover_sms_stock_smsir_template', $smsir_template);

        // MeliPayamak settings
        $meli_text_fields = array(
            'silvercover_sms_stock_melipayamak_username',
            'silvercover_sms_stock_melipayamak_sender',
            'silvercover_sms_stock_melipayamak_body_id',
        );

        foreach ($meli_text_fields as $key) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\SilvercoverSmsStock\Secrets::sensitive($key)) {
                if ($value !== '' && ! \SilvercoverSmsStock\Secrets::save($key, $value)) { add_settings_error('silvercover-sms-stock','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        // Password — only update if not empty (preserve existing)
        if (isset($_POST['silvercover_sms_stock_melipayamak_password'])) {
            $password = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_melipayamak_password']));
            if (! empty($password)) {
                if (! \SilvercoverSmsStock\Secrets::save('silvercover_sms_stock_melipayamak_password', $password)) { add_settings_error('silvercover-sms-stock','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            }
        }

        $meli_allowed_modes = array('pattern', 'plain');
        $meli_mode          = 'pattern';
        if (isset($_POST['silvercover_sms_stock_melipayamak_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_melipayamak_send_mode']));
            if (in_array($raw, $meli_allowed_modes, true)) {
                $meli_mode = $raw;
            }
        }
        update_option('silvercover_sms_stock_melipayamak_send_mode', $meli_mode);

        $meli_template = '';
        if (isset($_POST['silvercover_sms_stock_melipayamak_template'])) {
            $meli_template = sanitize_textarea_field(wp_unslash($_POST['silvercover_sms_stock_melipayamak_template']));
        }
        update_option('silvercover_sms_stock_melipayamak_template', $meli_template);

        // Twilio settings
        $twilio_fields = array(
            'silvercover_sms_stock_twilio_account_sid',
            'silvercover_sms_stock_twilio_auth_token',
            'silvercover_sms_stock_twilio_sender',
        );
        foreach ($twilio_fields as $key) {
            if (! isset($_POST[$key])) {
                continue;
            }
            $value = sanitize_text_field(wp_unslash($_POST[$key]));
            if (\SilvercoverSmsStock\Secrets::sensitive($key)) {
                if ($value !== '' && ! \SilvercoverSmsStock\Secrets::save($key, $value)) {
                    add_settings_error('silvercover-sms-stock', 'secret_save_failed', 'Could not encrypt or save SMS credentials.', 'error');
                }
            } else {
                update_option($key, $value);
            }
        }

        $twilio_template = '';
        if (isset($_POST['silvercover_sms_stock_twilio_template'])) {
            $twilio_template = sanitize_textarea_field(wp_unslash($_POST['silvercover_sms_stock_twilio_template']));
        }
        update_option('silvercover_sms_stock_twilio_template', $twilio_template);

        // Vonage settings
        $vonage_fields = array(
            'silvercover_sms_stock_vonage_api_key',
            'silvercover_sms_stock_vonage_api_secret',
            'silvercover_sms_stock_vonage_sender',
        );
        foreach ($vonage_fields as $key) {
            if (! isset($_POST[$key])) {
                continue;
            }
            $value = sanitize_text_field(wp_unslash($_POST[$key]));
            if (\SilvercoverSmsStock\Secrets::sensitive($key)) {
                if ($value !== '' && ! \SilvercoverSmsStock\Secrets::save($key, $value)) {
                    add_settings_error('silvercover-sms-stock', 'secret_save_failed', 'Could not encrypt or save SMS credentials.', 'error');
                }
            } else {
                update_option($key, $value);
            }
        }

        $vonage_template = '';
        if (isset($_POST['silvercover_sms_stock_vonage_template'])) {
            $vonage_template = sanitize_textarea_field(wp_unslash($_POST['silvercover_sms_stock_vonage_template']));
        }
        update_option('silvercover_sms_stock_vonage_template', $vonage_template);
    }

    /* =====================================================================
       Save Display
       ===================================================================== */

    private function save_display(): void
    {
        // Text fields
        $text_fields = array(
            'silvercover_sms_stock_heading_text',
            'silvercover_sms_stock_button_text',
            'silvercover_sms_stock_success_message',
        );

        foreach ($text_fields as $key) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            update_option($key, $value);
        }

        // Color fields (validated as hex colors)
        $color_fields = array(
            'silvercover_sms_stock_btn_bg_color'   => '#0073aa',
            'silvercover_sms_stock_btn_text_color' => '#ffffff',
            'silvercover_sms_stock_label_color'    => '#333333',
            'silvercover_sms_stock_box_bg_color'   => '#fafafa',
        );

        foreach ($color_fields as $key => $default) {
            $value = $default;
            if (isset($_POST[$key])) {
                $sanitized = sanitize_hex_color(wp_unslash($_POST[$key]));
                if ($sanitized !== null && $sanitized !== '') {
                    $value = $sanitized;
                }
            }
            update_option($key, $value);
        }

        // Textarea fields
        $textarea_fields = array(
            'silvercover_sms_stock_description_text',
            'silvercover_sms_stock_already_subscribed_text',
        );

        foreach ($textarea_fields as $key) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_textarea_field(wp_unslash($_POST[$key]));
            }
            update_option($key, $value);
        }

        // Button border radius
        $btn_radius = 6;
        if (isset($_POST['silvercover_sms_stock_btn_border_radius'])) {
            $btn_radius = absint($_POST['silvercover_sms_stock_btn_border_radius']);
            if ($btn_radius > 50) {
                $btn_radius = 50;
            }
        }
        update_option('silvercover_sms_stock_btn_border_radius', $btn_radius);

        // Display position
        $allowed_positions = array('before_price', 'after_price', 'replace_cart', 'after_gallery');
        $position          = 'replace_cart';
        if (isset($_POST['silvercover_sms_stock_display_position'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['silvercover_sms_stock_display_position']));
            if (in_array($raw, $allowed_positions, true)) {
                $position = $raw;
            }
        }
        update_option('silvercover_sms_stock_display_position', $position);
    }
}
