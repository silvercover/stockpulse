<?php

namespace StockPulse\Admin;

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
        if (isset($_POST['stockpulse_save_settings'])) {
            $this->save();
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation.
        $active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'general';
?>
        <div class="wrap">
            <h1><?php esc_html_e('StockPulse Settings', 'stockpulse'); ?></h1>

            <nav class="nav-tab-wrapper">
                <a href="<?php echo esc_url(admin_url('admin.php?page=stockpulse-settings&tab=general')); ?>"
                    class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('General', 'stockpulse'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=stockpulse-settings&tab=sms')); ?>"
                    class="nav-tab <?php echo $active_tab === 'sms' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('SMS Gateway', 'stockpulse'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=stockpulse-settings&tab=display')); ?>"
                    class="nav-tab <?php echo $active_tab === 'display' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('Display', 'stockpulse'); ?>
                </a>
            </nav>

            <form method="post" action="">
                <?php wp_nonce_field('stockpulse_settings_nonce', 'stockpulse_nonce'); ?>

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

                <input type="hidden" name="stockpulse_active_tab" value="<?php echo esc_attr($active_tab); ?>">
                <?php submit_button(__('Save Settings', 'stockpulse'), 'primary', 'stockpulse_save_settings'); ?>
            </form>
        </div>
    <?php
    }

    /* =====================================================================
       General Tab
       ===================================================================== */

    private function render_general_tab(): void
    {
        $enabled          = get_option('stockpulse_enabled', 'yes');
        $auto_notify      = get_option('stockpulse_auto_notify', 'yes');
        $after_action     = get_option('stockpulse_after_notify_action', 'notified');
        $expire_days      = get_option('stockpulse_expire_days', 90);
        $rate_limit       = get_option('stockpulse_rate_limit', 5);
        $batch_size       = get_option('stockpulse_batch_size', 50);
        $visibility       = get_option('stockpulse_user_visibility', 'both');
        $name_fallback    = get_option('stockpulse_customer_name_fallback', 'مشتری گرامی');
    ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e('Enable Plugin', 'stockpulse'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="stockpulse_enabled" value="yes"
                            <?php checked($enabled, 'yes'); ?>>
                        <?php esc_html_e('Enable StockPulse globally', 'stockpulse'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Auto Notification', 'stockpulse'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="stockpulse_auto_notify" value="yes"
                            <?php checked($auto_notify, 'yes'); ?>>
                        <?php esc_html_e('Automatically notify subscribers when product is back in stock', 'stockpulse'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('After Notification Action', 'stockpulse'); ?></th>
                <td>
                    <select name="stockpulse_after_notify_action">
                        <option value="auto_delete" <?php selected($after_action, 'auto_delete'); ?>>
                            <?php esc_html_e('Auto Delete', 'stockpulse'); ?>
                        </option>
                        <option value="notified" <?php selected($after_action, 'notified'); ?>>
                            <?php esc_html_e('Mark as Notified', 'stockpulse'); ?>
                        </option>
                        <option value="persistent" <?php selected($after_action, 'persistent'); ?>>
                            <?php esc_html_e('Persistent', 'stockpulse'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Auto Delete: removes subscription after notification.', 'stockpulse'); ?><br>
                        <?php esc_html_e('Mark as Notified: keeps record for statistics, user must re-subscribe.', 'stockpulse'); ?><br>
                        <?php esc_html_e('Persistent: keeps subscription active, user gets notified on every restock.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('User Visibility', 'stockpulse'); ?></th>
                <td>
                    <select name="stockpulse_user_visibility">
                        <option value="both" <?php selected($visibility, 'both'); ?>>
                            <?php esc_html_e('All Users (Guests + Logged-in)', 'stockpulse'); ?>
                        </option>
                        <option value="logged_in" <?php selected($visibility, 'logged_in'); ?>>
                            <?php esc_html_e('Logged-in Users Only', 'stockpulse'); ?>
                        </option>
                        <option value="guest" <?php selected($visibility, 'guest'); ?>>
                            <?php esc_html_e('Guests Only', 'stockpulse'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Choose who can see and use the notify form.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Default Customer Name', 'stockpulse'); ?></th>
                <td>
                    <input type="text" name="stockpulse_customer_name_fallback"
                        value="<?php echo esc_attr($name_fallback); ?>"
                        class="regular-text">
                    <p class="description">
                        <?php esc_html_e('Used in SMS when customer name is not available (e.g. guest users).', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Expire Subscriptions After (days)', 'stockpulse'); ?></th>
                <td>
                    <input type="number" name="stockpulse_expire_days" min="0"
                        value="<?php echo esc_attr($expire_days); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Set to 0 to disable auto-expiration.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Rate Limit (per IP per hour)', 'stockpulse'); ?></th>
                <td>
                    <input type="number" name="stockpulse_rate_limit" min="0"
                        value="<?php echo esc_attr($rate_limit); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Maximum subscription requests per IP address per hour. Set to 0 to disable.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Batch Size', 'stockpulse'); ?></th>
                <td>
                    <input type="number" name="stockpulse_batch_size" min="1"
                        value="<?php echo esc_attr($batch_size); ?>"
                        class="small-text">
                    <p class="description">
                        <?php esc_html_e('Number of notifications to send per batch when product becomes available.', 'stockpulse'); ?>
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
        $gateway = get_option('stockpulse_sms_gateway', 'kavenegar');

        // Kavenegar settings
        $kav_api_key      = '';
        $kav_sender       = get_option('stockpulse_kavenegar_sender', '');
        $kav_send_mode    = get_option('stockpulse_kavenegar_send_mode', 'pattern');
        $kav_pattern_name = get_option('stockpulse_kavenegar_pattern_name', '');
        $kav_template     = get_option('stockpulse_kavenegar_template', '');

        // SMS.ir settings
        $smsir_api_key     = '';
        $smsir_sender      = get_option('stockpulse_smsir_sender', '');
        $smsir_send_mode   = get_option('stockpulse_smsir_send_mode', 'pattern');
        $smsir_template_id = get_option('stockpulse_smsir_template_id', '');
        $smsir_template    = get_option('stockpulse_smsir_template', '');
        $kav_has_key    = ! empty(\StockPulse\Secrets::get('stockpulse_kavenegar_api_key'));
        $smsir_has_key  = ! empty(\StockPulse\Secrets::get('stockpulse_smsir_api_key'));
        $meli_has_user  = ! empty(\StockPulse\Secrets::get('stockpulse_melipayamak_username'));
        $meli_has_pass  = ! empty(\StockPulse\Secrets::get('stockpulse_melipayamak_password'));

        $kav_has_creds   = $kav_has_key;
        $smsir_has_creds = $smsir_has_key;
        $meli_has_creds  = $meli_has_user && $meli_has_pass;
    ?>
        <table class="form-table">

            <!-- Gateway Selection -->
            <tr>
                <th scope="row"><?php esc_html_e('SMS Gateway', 'stockpulse'); ?></th>
                <td>
                    <select name="stockpulse_sms_gateway" id="sp-sms-gateway">
                        <option value="kavenegar" <?php selected($gateway, 'kavenegar'); ?>>Kavenegar</option>
                        <option value="smsir" <?php selected($gateway, 'smsir'); ?>>SMS.ir</option>
                        <option value="melipayamak" <?php selected($gateway, 'melipayamak'); ?>>MeliPayamak</option>
                    </select>
                </td>
            </tr>
        </table>

        <!-- ============================================
         Kavenegar Settings
         ============================================ -->
        <div class="sp-gateway-settings sp-settings-kavenegar" data-has-credentials="<?php echo $kav_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'kavenegar' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('Kavenegar Settings', 'stockpulse'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('API Key', 'stockpulse'); ?></th>
                    <td>
                        <?php $this->render_secret_input('stockpulse_kavenegar_api_key', 'password', $kav_has_key); ?>
                        <p class="description">
                            <?php esc_html_e('Get your API key from Kavenegar panel → Settings → API Key', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_kavenegar_sender"
                            value="<?php echo esc_attr($kav_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="10008663">
                        <p class="description">
                            <?php esc_html_e('Your dedicated Kavenegar line number. Required for plain text mode.', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'stockpulse'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="stockpulse_kavenegar_send_mode" value="pattern"
                                <?php checked($kav_send_mode, 'pattern'); ?>>
                            <?php esc_html_e('Pattern / Lookup (Recommended)', 'stockpulse'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="stockpulse_kavenegar_send_mode" value="plain"
                                <?php checked($kav_send_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'stockpulse'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-kav-pattern-row">
                    <th scope="row"><?php esc_html_e('Pattern Name', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_kavenegar_pattern_name"
                            value="<?php echo esc_attr($kav_pattern_name); ?>"
                            class="regular-text" dir="ltr">
                        <p class="description">
                            <?php esc_html_e('Token mapping:', 'stockpulse'); ?><br>
                            <code>token</code> = product_name<br>
                            <code>token2</code> = product_price<br>
                            <code>token3</code> = product_url<br>
                            <code>token10</code> = variation_name<br>
                            <code>token20</code> = customer_name
                        </p>
                    </td>
                </tr>
                <tr class="sp-kav-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'stockpulse'); ?></th>
                    <td>
                        <textarea name="stockpulse_kavenegar_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                                echo esc_textarea($kav_template);
                                                                                                                ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'stockpulse'); ?><br>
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
            <h3 class="title"><?php esc_html_e('SMS.ir Settings', 'stockpulse'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('API Key', 'stockpulse'); ?></th>
                    <td>
                        <?php $this->render_secret_input('stockpulse_smsir_api_key', 'password', $smsir_has_key); ?>
                        <p class="description">
                            <?php esc_html_e('Get your API key from SMS.ir panel → Developers → API Keys', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_smsir_sender"
                            value="<?php echo esc_attr($smsir_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="30007732xxxxxx">
                        <p class="description">
                            <?php esc_html_e('Your dedicated SMS.ir line number. Required for plain text mode.', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'stockpulse'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="stockpulse_smsir_send_mode" value="pattern"
                                <?php checked($smsir_send_mode, 'pattern'); ?>>
                            <?php esc_html_e('Template / Verify (Recommended)', 'stockpulse'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="stockpulse_smsir_send_mode" value="plain"
                                <?php checked($smsir_send_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'stockpulse'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-smsir-pattern-row">
                    <th scope="row"><?php esc_html_e('Template ID', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_smsir_template_id"
                            value="<?php echo esc_attr($smsir_template_id); ?>"
                            class="regular-text" dir="ltr" placeholder="12345">
                        <p class="description">
                            <?php esc_html_e('Enter the numeric Template ID from SMS.ir panel → Developers → Fast Send Modules.', 'stockpulse'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Parameter mapping:', 'stockpulse'); ?><br>
                            <code>#PRODUCTNAME#</code> = <?php esc_html_e('Product name', 'stockpulse'); ?><br>
                            <code>#PRODUCTPRICE#</code> = <?php esc_html_e('Product price', 'stockpulse'); ?><br>
                            <code>#PRODUCTURL#</code> = <?php esc_html_e('Product URL', 'stockpulse'); ?><br>
                            <code>#VARIATIONNAME#</code> = <?php esc_html_e('Variation name', 'stockpulse'); ?><br>
                            <code>#CUSTOMERNAME#</code> = <?php esc_html_e('Customer name', 'stockpulse'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Example template text in SMS.ir panel:', 'stockpulse'); ?><br>
                            <code dir="rtl">سلام #CUSTOMERNAME#، محصول #PRODUCTNAME# با قیمت #PRODUCTPRICE# موجود شد. لینک: #PRODUCTURL#</code>
                        </p>
                    </td>
                </tr>
                <tr class="sp-smsir-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'stockpulse'); ?></th>
                    <td>
                        <textarea name="stockpulse_smsir_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                            echo esc_textarea($smsir_template);
                                                                                                            ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'stockpulse'); ?><br>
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
        $meli_sender   = get_option('stockpulse_melipayamak_sender', '');
        $meli_mode     = get_option('stockpulse_melipayamak_send_mode', 'pattern');
        $meli_body_id  = get_option('stockpulse_melipayamak_body_id', '');
        $meli_template = get_option('stockpulse_melipayamak_template', '');
        ?>
        <div class="sp-gateway-settings sp-settings-melipayamak" data-has-credentials="<?php echo $meli_has_creds ? '1' : '0'; ?>" <?php echo $gateway !== 'melipayamak' ? 'style="display:none;"' : ''; ?>>
            <h3 class="title"><?php esc_html_e('MeliPayamak Settings', 'stockpulse'); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Username', 'stockpulse'); ?></th>
                    <td>
                        <?php $this->render_secret_input('stockpulse_melipayamak_username', 'text', $meli_has_user); ?>
                        <p class="description">
                            <?php esc_html_e('Your MeliPayamak panel username (usually your phone number).', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Password', 'stockpulse'); ?></th>
                    <td>
                        <?php $this->render_secret_input('stockpulse_melipayamak_password', 'password', $meli_has_pass); ?>
                        <p class="description">
                            <?php esc_html_e('Your MeliPayamak panel password.', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sender Number', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_melipayamak_sender"
                            value="<?php echo esc_attr($meli_sender); ?>"
                            class="regular-text" dir="ltr" placeholder="50004xxxxxxx">
                        <p class="description">
                            <?php esc_html_e('Your dedicated MeliPayamak line number. Required for plain text mode.', 'stockpulse'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Send Mode', 'stockpulse'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="stockpulse_melipayamak_send_mode" value="pattern"
                                <?php checked($meli_mode, 'pattern'); ?>>
                            <?php esc_html_e('Pattern / Body ID (Recommended)', 'stockpulse'); ?>
                        </label><br>
                        <label>
                            <input type="radio" name="stockpulse_melipayamak_send_mode" value="plain"
                                <?php checked($meli_mode, 'plain'); ?>>
                            <?php esc_html_e('Plain Text', 'stockpulse'); ?>
                        </label>
                    </td>
                </tr>
                <tr class="sp-meli-pattern-row">
                    <th scope="row"><?php esc_html_e('Body ID', 'stockpulse'); ?></th>
                    <td>
                        <input type="text" name="stockpulse_melipayamak_body_id"
                            value="<?php echo esc_attr($meli_body_id); ?>"
                            class="regular-text" dir="ltr" placeholder="12345">
                        <p class="description">
                            <?php esc_html_e('Enter the numeric Body ID from MeliPayamak panel → SMS Settings → Pattern SMS.', 'stockpulse'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Parameter order (semicolon-separated):', 'stockpulse'); ?><br>
                            <code>1</code> = <?php esc_html_e('Customer name', 'stockpulse'); ?><br>
                            <code>2</code> = <?php esc_html_e('Product name', 'stockpulse'); ?><br>
                            <code>3</code> = <?php esc_html_e('Product price', 'stockpulse'); ?><br>
                            <code>4</code> = <?php esc_html_e('Product URL', 'stockpulse'); ?><br>
                            <code>5</code> = <?php esc_html_e('Variation name', 'stockpulse'); ?>
                        </p>
                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e('Example pattern text in MeliPayamak panel:', 'stockpulse'); ?><br>
                            <code dir="rtl">سلام name; محصول product; با قیمت price; موجود شد. لینک: url;</code>
                        </p>
                    </td>
                </tr>
                <tr class="sp-meli-plain-row">
                    <th scope="row"><?php esc_html_e('SMS Template', 'stockpulse'); ?></th>
                    <td>
                        <textarea name="stockpulse_melipayamak_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                                echo esc_textarea($meli_template);
                                                                                                                ?>
            <tr class="sp-meli-plain-row">
                <th scope="row"><?php esc_html_e('SMS Template', 'stockpulse'); ?></th>
                <td>
                    <textarea name="stockpulse_melipayamak_template" rows="4" class="large-text" dir="rtl"><?php
                                                                                                            echo esc_textarea($meli_template);
                                                                                                            ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Available variables:', 'stockpulse'); ?><br>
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
                <th scope="row"><?php esc_html_e('Test Connection', 'stockpulse'); ?></th>
                <td>
                    <button type="button" class="button" id="sp-test-connection">
                        <?php esc_html_e('Test Connection', 'stockpulse'); ?>
                    </button>
                    <span id="sp-test-connection-result" class="sp-ajax-result"></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Send Test SMS', 'stockpulse'); ?></th>
                <td>
                    <input type="text" id="sp-test-phone" placeholder="09xxxxxxxxx" class="regular-text" dir="ltr">
                    <button type="button" class="button" id="sp-send-test-sms">
                        <?php esc_html_e('Send Test SMS', 'stockpulse'); ?>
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
                    <?php esc_html_e('Edit', 'stockpulse'); ?>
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
        $position     = get_option('stockpulse_display_position', 'replace_cart');
        $heading_text = get_option('stockpulse_heading_text', '');
        $desc_text    = get_option('stockpulse_description_text', '');
        $button_text  = get_option('stockpulse_button_text', '');
        $success_msg  = get_option('stockpulse_success_message', '');
        $already_text = get_option('stockpulse_already_subscribed_text', '');
        $btn_bg       = get_option('stockpulse_btn_bg_color', '#0073aa');
        $btn_text_clr = get_option('stockpulse_btn_text_color', '#ffffff');
        $label_clr    = get_option('stockpulse_label_color', '#333333');
        $btn_radius   = get_option('stockpulse_btn_border_radius', '6');
        $box_bg       = get_option('stockpulse_box_bg_color', '#fafafa');

        if (empty($heading_text)) {
            $heading_text = __('Notify Me When Available', 'stockpulse');
        }
        if (empty($desc_text)) {
            $desc_text = __('This product is currently out of stock. Enter your phone number to be notified when it becomes available.', 'stockpulse');
        }
        if (empty($button_text)) {
            $button_text = __('Notify Me When Available', 'stockpulse');
        }
        if (empty($success_msg)) {
            $success_msg = __('Your number has been successfully registered.', 'stockpulse');
        }
        if (empty($already_text)) {
            $already_text = __('You have already registered for this product. We will notify you when it becomes available.', 'stockpulse');
        }
    ?>
        <table class="form-table">

            <!-- Position -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Position', 'stockpulse'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Display Position', 'stockpulse'); ?></th>
                <td>
                    <select name="stockpulse_display_position">
                        <option value="before_price" <?php selected($position, 'before_price'); ?>>
                            <?php esc_html_e('Before Price', 'stockpulse'); ?>
                        </option>
                        <option value="after_price" <?php selected($position, 'after_price'); ?>>
                            <?php esc_html_e('After Price', 'stockpulse'); ?>
                        </option>
                        <option value="replace_cart" <?php selected($position, 'replace_cart'); ?>>
                            <?php esc_html_e('Replace Add to Cart Button', 'stockpulse'); ?>
                        </option>
                        <option value="after_gallery" <?php selected($position, 'after_gallery'); ?>>
                            <?php esc_html_e('After Product Gallery', 'stockpulse'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Note: The exact position may vary depending on your theme. "Replace Add to Cart" hides the default button and quantity field via CSS.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>

            <!-- Shortcode -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Shortcode', 'stockpulse'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Usage', 'stockpulse'); ?></th>
                <td>
                    <p class="description"><?php esc_html_e('You can use the following shortcode to display the form anywhere:', 'stockpulse'); ?></p>
                    <br>
                    <code>[stockpulse_form product_id="123"]</code>
                    <p class="description" style="margin-top:6px;">
                        <?php esc_html_e('For a specific variation:', 'stockpulse'); ?>
                    </p>
                    <code>[stockpulse_form product_id="123" variation_id="456"]</code>
                </td>
            </tr>

            <!-- Template Override -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Template Override', 'stockpulse'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('How to Override', 'stockpulse'); ?></th>
                <td>
                    <p class="description">
                        <?php esc_html_e('To customize the notify form template:', 'stockpulse'); ?>
                    </p>
                    <ol style="margin-top:8px;">
                        <li>
                            <?php
                            printf(
                                /* translators: %1$s: source path, %2$s: destination path */
                                esc_html__('Copy %1$s to %2$s', 'stockpulse'),
                                '<code>plugins/stockpulse/templates/notify-form.php</code>',
                                '<code>your-theme/stockpulse/notify-form.php</code>'
                            );
                            ?>
                        </li>
                        <li><?php esc_html_e('Edit the copied file in your theme.', 'stockpulse'); ?></li>
                        <li><?php esc_html_e('Your customized template will be used instead of the default.', 'stockpulse'); ?></li>
                    </ol>

                    <?php if (\StockPulse\TemplateLoader::is_overridden('notify-form.php')) : ?>
                        <div style="margin-top:10px; padding:8px 12px; background:#fff3cd; border:1px solid #ffc107; border-radius:4px;">
                            <strong>&#9888; <?php esc_html_e('Template is currently overridden:', 'stockpulse'); ?></strong><br>
                            <code><?php echo esc_html(str_replace(ABSPATH, '', \StockPulse\TemplateLoader::get_override_path('notify-form.php'))); ?></code>
                        </div>
                    <?php else : ?>
                        <div style="margin-top:10px; padding:8px 12px; background:#d4edda; border:1px solid #c3e6cb; border-radius:4px;">
                            &#10003; <?php esc_html_e('Using default plugin template.', 'stockpulse'); ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>

            <!-- Texts -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Texts', 'stockpulse'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Form Heading', 'stockpulse'); ?></th>
                <td>
                    <input type="text" name="stockpulse_heading_text"
                        value="<?php echo esc_attr($heading_text); ?>" class="large-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Description Text', 'stockpulse'); ?></th>
                <td>
                    <textarea name="stockpulse_description_text" rows="3"
                        class="large-text"><?php echo esc_textarea($desc_text); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Text', 'stockpulse'); ?></th>
                <td>
                    <input type="text" name="stockpulse_button_text"
                        value="<?php echo esc_attr($button_text); ?>" class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Success Message', 'stockpulse'); ?></th>
                <td>
                    <input type="text" name="stockpulse_success_message"
                        value="<?php echo esc_attr($success_msg); ?>" class="large-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Already Subscribed Message', 'stockpulse'); ?></th>
                <td>
                    <textarea name="stockpulse_already_subscribed_text" rows="2"
                        class="large-text"><?php echo esc_textarea($already_text); ?></textarea>
                </td>
            </tr>

            <!-- Colors & Appearance -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Colors & Appearance', 'stockpulse'); ?></h2>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Background Color', 'stockpulse'); ?></th>
                <td>
                    <input type="color" name="stockpulse_btn_bg_color" value="<?php echo esc_attr($btn_bg); ?>">
                    <code><?php echo esc_html($btn_bg); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Text Color', 'stockpulse'); ?></th>
                <td>
                    <input type="color" name="stockpulse_btn_text_color" value="<?php echo esc_attr($btn_text_clr); ?>">
                    <code><?php echo esc_html($btn_text_clr); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Label / Description Color', 'stockpulse'); ?></th>
                <td>
                    <input type="color" name="stockpulse_label_color" value="<?php echo esc_attr($label_clr); ?>">
                    <code><?php echo esc_html($label_clr); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Box Background Color', 'stockpulse'); ?></th>
                <td>
                    <input type="color" name="stockpulse_box_bg_color" value="<?php echo esc_attr($box_bg); ?>">
                    <code><?php echo esc_html($box_bg); ?></code>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Button Border Radius (px)', 'stockpulse'); ?></th>
                <td>
                    <input type="number" name="stockpulse_btn_border_radius" min="0" max="50"
                        value="<?php echo esc_attr($btn_radius); ?>" class="small-text">
                    <span>px</span>
                    <p class="description">
                        <?php esc_html_e('0 = square corners, 25 = fully rounded.', 'stockpulse'); ?>
                    </p>
                </td>
            </tr>

            <!-- Preview -->
            <tr>
                <th colspan="2">
                    <h2 class="title"><?php esc_html_e('Preview', 'stockpulse'); ?></h2>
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
        if (! isset($_POST['stockpulse_nonce'])) {
            return;
        }

        $nonce = sanitize_text_field(wp_unslash($_POST['stockpulse_nonce']));

        if (! wp_verify_nonce($nonce, 'stockpulse_settings_nonce')) {
            return;
        }

        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        $tab = 'general';
        if (isset($_POST['stockpulse_active_tab'])) {
            $tab = sanitize_text_field(wp_unslash($_POST['stockpulse_active_tab']));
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

        add_settings_error('stockpulse', 'settings_saved', __('Settings saved.', 'stockpulse'), 'success');
        settings_errors('stockpulse');
    }

    /* =====================================================================
       Save Handlers (nonce verified in save())
       ===================================================================== */

    // phpcs:disable WordPress.Security.NonceVerification.Missing

    private function save_general(): void
    {
        update_option('stockpulse_enabled', isset($_POST['stockpulse_enabled']) ? 'yes' : 'no');
        update_option('stockpulse_auto_notify', isset($_POST['stockpulse_auto_notify']) ? 'yes' : 'no');

        // After notify action
        $allowed_actions = array('auto_delete', 'notified', 'persistent');
        $action          = 'notified';
        if (isset($_POST['stockpulse_after_notify_action'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_after_notify_action']));
            if (in_array($raw, $allowed_actions, true)) {
                $action = $raw;
            }
        }
        update_option('stockpulse_after_notify_action', $action);

        // User visibility
        $allowed_visibility = array('both', 'logged_in', 'guest');
        $visibility         = 'both';
        if (isset($_POST['stockpulse_user_visibility'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_user_visibility']));
            if (in_array($raw, $allowed_visibility, true)) {
                $visibility = $raw;
            }
        }
        update_option('stockpulse_user_visibility', $visibility);

        // Customer name fallback
        $name_fallback = 'مشتری گرامی';
        if (isset($_POST['stockpulse_customer_name_fallback'])) {
            $name_fallback = sanitize_text_field(wp_unslash($_POST['stockpulse_customer_name_fallback']));
        }
        update_option('stockpulse_customer_name_fallback', $name_fallback);

        // Expire days
        $expire_days = 90;
        if (isset($_POST['stockpulse_expire_days'])) {
            $expire_days = absint($_POST['stockpulse_expire_days']);
        }
        update_option('stockpulse_expire_days', $expire_days);

        // Rate limit
        $rate_limit = 5;
        if (isset($_POST['stockpulse_rate_limit'])) {
            $rate_limit = absint($_POST['stockpulse_rate_limit']);
        }
        update_option('stockpulse_rate_limit', $rate_limit);

        // Batch size
        $batch_size = 50;
        if (isset($_POST['stockpulse_batch_size'])) {
            $batch_size = max(1, absint($_POST['stockpulse_batch_size']));
        }
        update_option('stockpulse_batch_size', $batch_size);
    }

    /* =====================================================================
       Save SMS
       ===================================================================== */

    private function save_sms(): void
    {
        // Active gateway
        $allowed_gateways = array('kavenegar', 'smsir', 'melipayamak');
        $gateway          = 'kavenegar';
        if (isset($_POST['stockpulse_sms_gateway'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_sms_gateway']));
            if (in_array($raw, $allowed_gateways, true)) {
                $gateway = $raw;
            }
        }
        update_option('stockpulse_sms_gateway', $gateway);

        // Kavenegar settings
        $kav_fields = array(
            'stockpulse_kavenegar_api_key'      => 'text',
            'stockpulse_kavenegar_sender'       => 'text',
            'stockpulse_kavenegar_pattern_name' => 'text',
        );

        foreach ($kav_fields as $key => $type) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\StockPulse\Secrets::sensitive($key)) {
                if ($value !== '' && ! \StockPulse\Secrets::save($key, $value)) { add_settings_error('stockpulse','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        $kav_allowed_modes = array('pattern', 'plain');
        $kav_mode          = 'pattern';
        if (isset($_POST['stockpulse_kavenegar_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_kavenegar_send_mode']));
            if (in_array($raw, $kav_allowed_modes, true)) {
                $kav_mode = $raw;
            }
        }
        update_option('stockpulse_kavenegar_send_mode', $kav_mode);

        $kav_template = '';
        if (isset($_POST['stockpulse_kavenegar_template'])) {
            $kav_template = sanitize_textarea_field(wp_unslash($_POST['stockpulse_kavenegar_template']));
        }
        update_option('stockpulse_kavenegar_template', $kav_template);

        // SMS.ir settings
        $smsir_fields = array(
            'stockpulse_smsir_api_key'     => 'text',
            'stockpulse_smsir_sender'      => 'text',
            'stockpulse_smsir_template_id' => 'text',
        );

        foreach ($smsir_fields as $key => $type) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\StockPulse\Secrets::sensitive($key)) {
                if ($value !== '' && ! \StockPulse\Secrets::save($key, $value)) { add_settings_error('stockpulse','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        $smsir_allowed_modes = array('pattern', 'plain');
        $smsir_mode          = 'pattern';
        if (isset($_POST['stockpulse_smsir_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_smsir_send_mode']));
            if (in_array($raw, $smsir_allowed_modes, true)) {
                $smsir_mode = $raw;
            }
        }
        update_option('stockpulse_smsir_send_mode', $smsir_mode);

        $smsir_template = '';
        if (isset($_POST['stockpulse_smsir_template'])) {
            $smsir_template = sanitize_textarea_field(wp_unslash($_POST['stockpulse_smsir_template']));
        }
        update_option('stockpulse_smsir_template', $smsir_template);

        // MeliPayamak settings
        $meli_text_fields = array(
            'stockpulse_melipayamak_username',
            'stockpulse_melipayamak_sender',
            'stockpulse_melipayamak_body_id',
        );

        foreach ($meli_text_fields as $key) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            if (\StockPulse\Secrets::sensitive($key)) {
                if ($value !== '' && ! \StockPulse\Secrets::save($key, $value)) { add_settings_error('stockpulse','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            } else { update_option($key, $value); }
        }

        // Password — only update if not empty (preserve existing)
        if (isset($_POST['stockpulse_melipayamak_password'])) {
            $password = sanitize_text_field(wp_unslash($_POST['stockpulse_melipayamak_password']));
            if (! empty($password)) {
                if (! \StockPulse\Secrets::save('stockpulse_melipayamak_password', $password)) { add_settings_error('stockpulse','secret_save_failed','Could not encrypt or save SMS credentials.','error'); }
            }
        }

        $meli_allowed_modes = array('pattern', 'plain');
        $meli_mode          = 'pattern';
        if (isset($_POST['stockpulse_melipayamak_send_mode'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_melipayamak_send_mode']));
            if (in_array($raw, $meli_allowed_modes, true)) {
                $meli_mode = $raw;
            }
        }
        update_option('stockpulse_melipayamak_send_mode', $meli_mode);

        $meli_template = '';
        if (isset($_POST['stockpulse_melipayamak_template'])) {
            $meli_template = sanitize_textarea_field(wp_unslash($_POST['stockpulse_melipayamak_template']));
        }
        update_option('stockpulse_melipayamak_template', $meli_template);
    }

    /* =====================================================================
       Save Display
       ===================================================================== */

    private function save_display(): void
    {
        // Text fields
        $text_fields = array(
            'stockpulse_heading_text',
            'stockpulse_button_text',
            'stockpulse_success_message',
            'stockpulse_btn_bg_color',
            'stockpulse_btn_text_color',
            'stockpulse_label_color',
            'stockpulse_box_bg_color',
        );

        foreach ($text_fields as $key) {
            $value = '';
            if (isset($_POST[$key])) {
                $value = sanitize_text_field(wp_unslash($_POST[$key]));
            }
            update_option($key, $value);
        }

        // Textarea fields
        $textarea_fields = array(
            'stockpulse_description_text',
            'stockpulse_already_subscribed_text',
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
        if (isset($_POST['stockpulse_btn_border_radius'])) {
            $btn_radius = absint($_POST['stockpulse_btn_border_radius']);
            if ($btn_radius > 50) {
                $btn_radius = 50;
            }
        }
        update_option('stockpulse_btn_border_radius', $btn_radius);

        // Display position
        $allowed_positions = array('before_price', 'after_price', 'replace_cart', 'after_gallery');
        $position          = 'replace_cart';
        if (isset($_POST['stockpulse_display_position'])) {
            $raw = sanitize_text_field(wp_unslash($_POST['stockpulse_display_position']));
            if (in_array($raw, $allowed_positions, true)) {
                $position = $raw;
            }
        }
        update_option('stockpulse_display_position', $position);
    }
}
