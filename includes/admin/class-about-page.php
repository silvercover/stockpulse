<?php

namespace StockPulse\Admin;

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

        $plugin_data = get_plugin_data(STOCKPULSE_FILE);
?>
        <div class="wrap">
            <h1><?php echo esc_html__('About StockPulse', 'stockpulse'); ?></h1>

            <div class="card" style="max-width: 600px;">
                <h2><?php echo esc_html($plugin_data['Name'] ?? 'StockPulse'); ?></h2>
                <p>
                    <strong><?php echo esc_html__('Version:', 'stockpulse'); ?></strong>
                    <?php echo esc_html($plugin_data['Version'] ?? STOCKPULSE_VERSION); ?>
                </p>
                <p>
                    <?php echo esc_html__('WooCommerce Back-In-Stock Notifier — Notify customers via SMS when out-of-stock products become available.', 'stockpulse'); ?>
                </p>
                <p>
                    <strong><?php echo esc_html__('Author:', 'stockpulse'); ?></strong>
                    <?php
                    $author_name = $plugin_data['AuthorName'] ?? wp_strip_all_tags($plugin_data['Author'] ?? 'StockPulse Team');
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
                <h2><?php echo esc_html__('System Information', 'stockpulse'); ?></h2>
                <table class="widefat striped" style="max-width: 100%;">
                    <tbody>
                        <tr>
                            <td><strong><?php echo esc_html__('PHP Version', 'stockpulse'); ?></strong></td>
                            <td><?php echo esc_html(phpversion()); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WordPress Version', 'stockpulse'); ?></strong></td>
                            <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('WooCommerce Version', 'stockpulse'); ?></strong></td>
                            <td>
                                <?php
                                if (defined('WC_VERSION')) {
                                    echo esc_html(WC_VERSION);
                                } else {
                                    echo esc_html__('Not Active', 'stockpulse');
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Active SMS Gateway', 'stockpulse'); ?></strong></td>
                            <td><?php echo esc_html(ucfirst(get_option('stockpulse_sms_gateway', 'kavenegar'))); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Action Scheduler', 'stockpulse'); ?></strong></td>
                            <td>
                                <?php
                                if (function_exists('as_enqueue_async_action')) {
                                    echo '<span style="color:green;">&#10003; ' . esc_html__('Available', 'stockpulse') . '</span>';
                                } else {
                                    echo '<span style="color:red;">&#10007; ' . esc_html__('Not Available', 'stockpulse') . '</span>';
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php echo esc_html__('Database Version', 'stockpulse'); ?></strong></td>
                            <td><?php echo esc_html(get_option('stockpulse_db_version', '—')); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Template Overrides -->
            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <h2><?php esc_html_e('Template Overrides', 'stockpulse'); ?></h2>
                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: theme template path */
                        esc_html__('To override a template, copy it from %1$s to %2$s in your theme.', 'stockpulse'),
                        '<code>plugins/stockpulse/templates/</code>',
                        '<code>yourtheme/stockpulse/</code>'
                    );
                    ?>
                </p>
                <table class="widefat striped" style="max-width: 100%; margin-top: 10px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Template', 'stockpulse'); ?></th>
                            <th><?php esc_html_e('Status', 'stockpulse'); ?></th>
                            <th><?php esc_html_e('Override Path', 'stockpulse'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $overrides = \StockPulse\TemplateLoader::get_template_overrides();
                        foreach ($overrides as $override) :
                        ?>
                            <tr>
                                <td><code><?php echo esc_html($override['template']); ?></code></td>
                                <td>
                                    <?php if ($override['is_overridden']) : ?>
                                        <span style="color: #d63638; font-weight: 600;">
                                            &#9888; <?php esc_html_e('Overridden', 'stockpulse'); ?>
                                        </span>
                                    <?php else : ?>
                                        <span style="color: green;">
                                            &#10003; <?php esc_html_e('Default', 'stockpulse'); ?>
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
