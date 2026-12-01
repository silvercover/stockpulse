<?php

namespace SilvercoverSmsStock\Admin;

if (! defined('ABSPATH')) {
    exit;
}

class AboutPage
{

    public function render(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        $plugin_data = get_plugin_data(SILVERCOVER_SMS_STOCK_FILE);
?>
        <div class="wrap">
            <h1><?php echo esc_html__('About Silvercover SMS Stock Alerts for WooCommerce', 'silvercover-sms-stock'); ?></h1>

            <div class="card" style="max-width: 600px;">
                <h2><?php echo esc_html($plugin_data['Name'] ?? 'Silvercover SMS Stock Alerts for WooCommerce'); ?></h2>
                <p>
                    <strong><?php echo esc_html__('Version:', 'silvercover-sms-stock'); ?></strong>
                    <?php echo esc_html($plugin_data['Version'] ?? SILVERCOVER_SMS_STOCK_VERSION); ?>
                </p>
                <p>
                    <?php echo esc_html__('WooCommerce Back-In-Stock Notifier — Notify customers via SMS when out-of-stock products become available.', 'silvercover-sms-stock'); ?>
                </p>
                <p>
                    <strong><?php echo esc_html__('Author:', 'silvercover-sms-stock'); ?></strong>
                    <?php
                    $author_name = $plugin_data['AuthorName'] ?? wp_strip_all_tags($plugin_data['Author'] ?? 'silvercover');
                    if (! empty($plugin_data['AuthorURI'])) {
                        printf(
                            '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                            esc_url($plugin_data['AuthorURI']),
                            esc_html($author_name)
                        );
                    } else {
                        echo esc_html($author_name);
                    }
                    ?>
                </p>
            </div>

            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <h2><?php echo esc_html__('System Information', 'silvercover-sms-stock'); ?></h2>
                <table class="widefat striped" style="max-width: 100%;">
                    <tbody>
                        <tr>
                            <td><strong><?php echo esc_html__('PHP Version', 'silvercover-sms-stock'); ?></strong></td>
                            <td><?php echo esc_html(phpversion()); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WordPress Version', 'silvercover-sms-stock'); ?></strong></td>
                            <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WooCommerce Version', 'silvercover-sms-stock'); ?></strong></td>
                            <td>
                                <?php
                                if (defined('WC_VERSION')) {
                                    echo esc_html(WC_VERSION);
                                } else {
                                    echo esc_html__('Not Active', 'silvercover-sms-stock');
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Active SMS Gateway', 'silvercover-sms-stock'); ?></strong></td>
                            <td><?php echo esc_html(ucfirst(get_option('silvercover_sms_stock_sms_gateway', 'kavenegar'))); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Action Scheduler', 'silvercover-sms-stock'); ?></strong></td>
                            <td>
                                <?php
                                if (function_exists('as_enqueue_async_action')) {
                                    echo '<span style="color:green;">&#10003; ' . esc_html__('Available', 'silvercover-sms-stock') . '</span>';
                                } else {
                                    echo '<span style="color:red;">&#10007; ' . esc_html__('Not Available', 'silvercover-sms-stock') . '</span>';
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Database Version', 'silvercover-sms-stock'); ?></strong></td>
                            <td><?php echo esc_html(get_option('silvercover_sms_stock_db_version', '—')); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Template Overrides -->
            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <h2><?php esc_html_e('Template Overrides', 'silvercover-sms-stock'); ?></h2>
                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: theme template path */
                        esc_html__('To override a template, copy it from %1$s to %2$s in your theme.', 'silvercover-sms-stock'),
                        '<code>plugins/silvercover-sms-stock/templates/</code>',
                        '<code>yourtheme/silvercover-sms-stock/</code>'
                    );
                    ?>
                </p>
                <table class="widefat striped" style="max-width: 100%; margin-top: 10px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Template', 'silvercover-sms-stock'); ?></th>
                            <th><?php esc_html_e('Status', 'silvercover-sms-stock'); ?></th>
                            <th><?php esc_html_e('Override Path', 'silvercover-sms-stock'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $overrides = \SilvercoverSmsStock\TemplateLoader::get_template_overrides();
                        foreach ($overrides as $override) :
                        ?>
                            <tr>
                                <td><code><?php echo esc_html($override['template']); ?></code></td>
                                <td>
                                    <?php if ($override['is_overridden']) : ?>
                                        <span style="color: #d63638; font-weight: 600;">
                                            &#9888; <?php esc_html_e('Overridden', 'silvercover-sms-stock'); ?>
                                        </span>
                                    <?php else : ?>
                                        <span style="color: green;">
                                            &#10003; <?php esc_html_e('Default', 'silvercover-sms-stock'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($override['is_overridden']) : ?>
                                        <code><?php echo esc_html(str_replace(ABSPATH, '', $override['override_path'])); ?></code>
                                    <?php else : ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
<?php
    }
}
