<?php

namespace AutoRestockNotifier\Admin;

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

        $plugin_data = get_plugin_data(AUTO_RESTOCK_NOTIFIER_FILE);
?>
        <div class="wrap">
            <h1><?php echo esc_html__('About Auto Restock Notifier', 'auto-restock-notifier'); ?></h1>

            <div class="card" style="max-width: 600px;">
                <h2><?php echo esc_html($plugin_data['Name'] ?? 'Auto Restock Notifier'); ?></h2>
                <p>
                    <strong><?php echo esc_html__('Version:', 'auto-restock-notifier'); ?></strong>
                    <?php echo esc_html($plugin_data['Version'] ?? AUTO_RESTOCK_NOTIFIER_VERSION); ?>
                </p>
                <p>
                    <?php echo esc_html__('WooCommerce Back-In-Stock Notifier — Notify customers via SMS when out-of-stock products become available.', 'auto-restock-notifier'); ?>
                </p>
                <p>
                    <strong><?php echo esc_html__('Author:', 'auto-restock-notifier'); ?></strong>
                    <?php
                    $author_name = $plugin_data['AuthorName'] ?? wp_strip_all_tags($plugin_data['Author'] ?? 'Auto Restock Notifier Team');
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
                <h2><?php echo esc_html__('System Information', 'auto-restock-notifier'); ?></h2>
                <table class="widefat striped" style="max-width: 100%;">
                    <tbody>
                        <tr>
                            <td><strong><?php echo esc_html__('PHP Version', 'auto-restock-notifier'); ?></strong></td>
                            <td><?php echo esc_html(phpversion()); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WordPress Version', 'auto-restock-notifier'); ?></strong></td>
                            <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WooCommerce Version', 'auto-restock-notifier'); ?></strong></td>
                            <td>
                                <?php
                                if (defined('WC_VERSION')) {
                                    echo esc_html(WC_VERSION);
                                } else {
                                    echo esc_html__('Not Active', 'auto-restock-notifier');
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Active SMS Gateway', 'auto-restock-notifier'); ?></strong></td>
                            <td><?php echo esc_html(ucfirst(get_option('auto_restock_notifier_sms_gateway', 'kavenegar'))); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Action Scheduler', 'auto-restock-notifier'); ?></strong></td>
                            <td>
                                <?php
                                if (function_exists('as_enqueue_async_action')) {
                                    echo '<span style="color:green;">&#10003; ' . esc_html__('Available', 'auto-restock-notifier') . '</span>';
                                } else {
                                    echo '<span style="color:red;">&#10007; ' . esc_html__('Not Available', 'auto-restock-notifier') . '</span>';
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Database Version', 'auto-restock-notifier'); ?></strong></td>
                            <td><?php echo esc_html(get_option('auto_restock_notifier_db_version', '—')); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Template Overrides -->
            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <h2><?php esc_html_e('Template Overrides', 'auto-restock-notifier'); ?></h2>
                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: theme template path */
                        esc_html__('To override a template, copy it from %1$s to %2$s in your theme.', 'auto-restock-notifier'),
                        '<code>plugins/auto-restock-notifier/templates/</code>',
                        '<code>yourtheme/auto-restock-notifier/</code>'
                    );
                    ?>
                </p>
                <table class="widefat striped" style="max-width: 100%; margin-top: 10px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Template', 'auto-restock-notifier'); ?></th>
                            <th><?php esc_html_e('Status', 'auto-restock-notifier'); ?></th>
                            <th><?php esc_html_e('Override Path', 'auto-restock-notifier'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $overrides = \AutoRestockNotifier\TemplateLoader::get_template_overrides();
                        foreach ($overrides as $override) :
                        ?>
                            <tr>
                                <td><code><?php echo esc_html($override['template']); ?></code></td>
                                <td>
                                    <?php if ($override['is_overridden']) : ?>
                                        <span style="color: #d63638; font-weight: 600;">
                                            &#9888; <?php esc_html_e('Overridden', 'auto-restock-notifier'); ?>
                                        </span>
                                    <?php else : ?>
                                        <span style="color: green;">
                                            &#10003; <?php esc_html_e('Default', 'auto-restock-notifier'); ?>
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
