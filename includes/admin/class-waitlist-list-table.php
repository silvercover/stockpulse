<?php

namespace SilvercoverSmsStock\Admin;

use SilvercoverSmsStock\Database;

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.SlowDBQuery.slow_db_query_tax_query, WordPress.Security.NonceVerification.Recommended, PluginCheck.Security.DirectDB.UnescapedDBParameter

if (! class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WaitlistListTable extends \WP_List_Table
{

    public function __construct()
    {
        parent::__construct(array(
            'singular' => 'subscription',
            'plural'   => 'subscriptions',
            'ajax'     => false,
        ));
    }

    public function get_columns(): array
    {
        return array(
            'cb'           => '<input type="checkbox" />',
            'id'           => __('ID', 'silvercover-sms-stock'),
            'product_name' => __('Product', 'silvercover-sms-stock'),
            'variation'    => __('Variation', 'silvercover-sms-stock'),
            'phone'        => __('Phone', 'silvercover-sms-stock'),
            'status'       => __('Status', 'silvercover-sms-stock'),
            'created_at'   => __('Date', 'silvercover-sms-stock'),
            'actions'      => __('Actions', 'silvercover-sms-stock'),
        );
    }

    public function get_sortable_columns(): array
    {
        return array(
            'id'         => array('id', true),
            'phone'      => array('phone', false),
            'status'     => array('status', false),
            'created_at' => array('created_at', false),
        );
    }

    protected function get_bulk_actions(): array
    {
        return array(
            'bulk_delete' => __('Delete', 'silvercover-sms-stock'),
            'bulk_notify' => __('Send Notification', 'silvercover-sms-stock'),
        );
    }

    protected function column_cb($item): string
    {
        return sprintf(
            '<input type="checkbox" name="subscription_ids[]" value="%d" />',
            absint($item['id'])
        );
    }

    protected function column_id($item): string
    {
        return absint($item['id']);
    }

    protected function column_product_name($item): string
    {
        $product_id = absint($item['product_id']);
        $product    = wc_get_product($product_id);

        if (! $product) {
            return sprintf('#%d (%s)', $product_id, __('Deleted', 'silvercover-sms-stock'));
        }

        $edit_link = get_edit_post_link($product_id);
        $in_stock  = $product->is_in_stock();

        $stock_badge = $in_stock
            ? '<span class="sp-stock-badge sp-stock-instock">' . esc_html__('In Stock', 'silvercover-sms-stock') . '</span>'
            : '<span class="sp-stock-badge sp-stock-outofstock">' . esc_html__('Out of Stock', 'silvercover-sms-stock') . '</span>';

        return sprintf(
            '<a href="%s"><strong>%s</strong></a><br><small>#%d</small> %s',
            esc_url($edit_link),
            esc_html($product->get_name()),
            $product_id,
            $stock_badge
        );
    }

    protected function column_variation($item): string
    {
        $variation_id = absint($item['variation_id'] ?? 0);

        if ($variation_id <= 0) {
            return '—';
        }

        $variation = wc_get_product($variation_id);

        if (! $variation || ! $variation instanceof \WC_Product_Variation) {
            return sprintf('#%d', $variation_id);
        }

        $attributes = $variation->get_variation_attributes();
        $parts      = array();

        foreach ($attributes as $attr_key => $attr_value) {
            $taxonomy = str_replace('attribute_', '', $attr_key);
            $term     = get_term_by('slug', $attr_value, $taxonomy);
            $parts[]  = $term ? $term->name : $attr_value;
        }

        $in_stock    = $variation->is_in_stock();
        $stock_badge = $in_stock
            ? '<span class="sp-stock-badge sp-stock-instock">' . esc_html__('In Stock', 'silvercover-sms-stock') . '</span>'
            : '<span class="sp-stock-badge sp-stock-outofstock">' . esc_html__('Out of Stock', 'silvercover-sms-stock') . '</span>';

        return esc_html(implode(' - ', $parts)) . '<br>' . $stock_badge;
    }

    protected function column_phone($item): string
    {
        return '<code dir="ltr">' . esc_html($item['phone']) . '</code>';
    }

    protected function column_status($item): string
    {
        $statuses = array(
            'active'    => '<span class="sp-status sp-status-active">' . esc_html__('Active', 'silvercover-sms-stock') . '</span>',
            'notified'  => '<span class="sp-status sp-status-notified">' . esc_html__('Notified', 'silvercover-sms-stock') . '</span>',
            'converted' => '<span class="sp-status sp-status-converted">' . esc_html__('Converted', 'silvercover-sms-stock') . '</span>',
            'cancelled' => '<span class="sp-status sp-status-cancelled">' . esc_html__('Cancelled', 'silvercover-sms-stock') . '</span>',
            'expired'   => '<span class="sp-status sp-status-expired">' . esc_html__('Expired', 'silvercover-sms-stock') . '</span>',
        );

        return $statuses[$item['status']] ?? esc_html($item['status']);
    }

    protected function column_created_at($item): string
    {
        $timestamp = strtotime($item['created_at']);
        $time_diff = human_time_diff($timestamp, current_time('timestamp', true));

        return sprintf(
            '<span title="%s">%s</span><br><small>%s %s</small>',
            esc_attr(wp_date('Y/m/d H:i:s', $timestamp)),
            esc_html(wp_date('Y/m/d', $timestamp)),
            esc_html($time_diff),
            esc_html__('ago', 'silvercover-sms-stock')
        );
    }

    /**
     * Row actions — standalone POST forms (not nested inside bulk form).
     * Uses JavaScript to submit outside the bulk form.
     */
    protected function column_actions($item): string
    {
        $actions = '<div class="sp-row-actions">';

        if ($item['status'] === 'active') {
            $notify_nonce = wp_create_nonce('silvercover_sms_stock_row_action_notify_' . $item['id']);
            $actions .= sprintf(
                '<button type="button" class="button button-small sp-btn-notify sp-row-action-btn"
                         data-action="notify"
                         data-id="%d"
                         data-nonce="%s"
                         data-confirm="%s"
                         title="%s">%s</button> ',
                absint($item['id']),
                esc_attr($notify_nonce),
                esc_attr__('Send notification to this subscriber?', 'silvercover-sms-stock'),
                esc_attr__('Send notification', 'silvercover-sms-stock'),
                esc_html__('Notify', 'silvercover-sms-stock')
            );
        }

        $delete_nonce = wp_create_nonce('silvercover_sms_stock_row_action_delete_' . $item['id']);
        $actions .= sprintf(
            '<button type="button" class="button button-small sp-btn-delete sp-row-action-btn"
                     data-action="delete"
                     data-id="%d"
                     data-nonce="%s"
                     data-confirm="%s"
                     title="%s">%s</button>',
            absint($item['id']),
            esc_attr($delete_nonce),
            esc_attr__('Are you sure you want to delete this subscription?', 'silvercover-sms-stock'),
            esc_attr__('Delete subscription', 'silvercover-sms-stock'),
            esc_html__('Delete', 'silvercover-sms-stock')
        );

        $actions .= '</div>';

        return $actions;
    }


    /**
     * Filters: Status + Category + unified search box.
     * No more product dropdown — search handles it.
     */
    protected function extra_tablenav($which): void
    {
        if ($which !== 'top') {
            return;
        }

        $current_status   = isset($_REQUEST['status']) ? sanitize_text_field(wp_unslash($_REQUEST['status'])) : '';
        $current_category = isset($_REQUEST['product_cat']) ? absint($_REQUEST['product_cat']) : 0;

?>
        <div class="alignleft actions sp-filters">

            <!-- Status Filter -->
            <select name="status">
                <option value=""><?php esc_html_e('All Statuses', 'silvercover-sms-stock'); ?></option>
                <?php
                $statuses = array(
                    'active'    => __('Active', 'silvercover-sms-stock'),
                    'notified'  => __('Notified', 'silvercover-sms-stock'),
                    'converted' => __('Converted', 'silvercover-sms-stock'),
                    'cancelled' => __('Cancelled', 'silvercover-sms-stock'),
                    'expired'   => __('Expired', 'silvercover-sms-stock'),
                );
                foreach ($statuses as $value => $label) {
                    printf(
                        '<option value="%s" %s>%s</option>',
                        esc_attr($value),
                        selected($current_status, $value, false),
                        esc_html($label)
                    );
                }
                ?>
            </select>

            <!-- Category Filter -->
            <?php
            $categories = get_terms(array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ));

            if (! is_wp_error($categories) && ! empty($categories)) :
            ?>
                <select name="product_cat">
                    <option value=""><?php esc_html_e('All Categories', 'silvercover-sms-stock'); ?></option>
                    <?php
                    foreach ($categories as $cat) {
                        printf(
                            '<option value="%d" %s>%s (%d)</option>',
                            esc_attr($cat->term_id),
                            selected($current_category, $cat->term_id, false),
                            esc_html($cat->name),
                            esc_html($cat->count)
                        );
                    }
                    ?>
                </select>
            <?php endif; ?>

            <?php if ( ! empty( $_REQUEST['product_id'] ) ) : ?>
                <input type="hidden" name="product_id" value="<?php echo esc_attr( absint( $_REQUEST['product_id'] ) ); ?>">
            <?php endif; ?>

            <?php submit_button(__('Filter', 'silvercover-sms-stock'), '', 'filter_action', false); ?>
        </div>
    <?php
    }

    /**
     * Override default search box — unified search for phone + product name.
     */
    public function search_box($text, $input_id): void
    {
        $search_value = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';

    ?>
        <p class="search-box">
            <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>">
                <?php echo esc_html($text); ?>
            </label>
            <input type="search"
                id="<?php echo esc_attr($input_id); ?>-search-input"
                name="s"
                value="<?php echo esc_attr($search_value); ?>"
                placeholder="<?php esc_attr_e('Phone number or product name...', 'silvercover-sms-stock'); ?>">
            <?php submit_button($text, '', '', false, array('id' => 'search-submit')); ?>
        </p>
<?php
    }

    /**
     * Prepare items with safe pagination, sorting, filtering, and unified search.
     */
    public function prepare_items(): void
    {
        global $wpdb;

        $table    = Database::get_subscriptions_table();
        $per_page = $this->get_items_per_page('silvercover_sms_stock_waitlist_per_page', 20);
        $page     = $this->get_pagenum();
        $offset   = ($page - 1) * $per_page;

        $where  = array('1=1');
        $values = array();

        // Filter: product_id
        if (! empty($_REQUEST['product_id'])) {
            $where[]  = 's.product_id = %d';
            $values[] = absint($_REQUEST['product_id']);
        }

        // Filter: status
        if (! empty($_REQUEST['status'])) {
            $allowed_statuses = array('active', 'notified', 'converted', 'cancelled', 'expired');
            $req_status       = sanitize_text_field(wp_unslash($_REQUEST['status']));
            if (in_array($req_status, $allowed_statuses, true)) {
                $where[]  = 's.status = %s';
                $values[] = $req_status;
            }
        }

        // Filter: product category
        if (! empty($_REQUEST['product_cat'])) {
            $cat_id      = absint($_REQUEST['product_cat']);
            $product_ids = $this->get_product_ids_by_category($cat_id);

            if (! empty($product_ids)) {
                $placeholders = implode(',', array_fill(0, count($product_ids), '%d'));
                $where[]      = "s.product_id IN ({$placeholders})";
                $values       = array_merge($values, $product_ids);
            } else {
                $where[] = '1=0';
            }
        }

        // Unified search: phone number OR product name
        if (! empty($_REQUEST['s'])) {
            $search_term = sanitize_text_field(wp_unslash($_REQUEST['s']));

            // Check if search looks like a phone number
            $is_phone = preg_match('/^[\d+]+$/', $search_term);

            if ($is_phone) {
                // Search in phone numbers
                $phone_like = '%' . $wpdb->esc_like($search_term) . '%';
                $where[]    = 's.phone LIKE %s';
                $values[]   = $phone_like;
            } else {
                // Search in product names — find matching product IDs
                $matching_ids = $this->search_products_by_name($search_term);

                if (! empty($matching_ids)) {
                    $placeholders = implode(',', array_fill(0, count($matching_ids), '%d'));
                    $where[]      = "s.product_id IN ({$placeholders})";
                    $values       = array_merge($values, $matching_ids);
                } else {
                    // No products found — return empty
                    $where[] = '1=0';
                }
            }
        }

        $where_clause = implode(' AND ', $where);

        // Safe sorting — whitelist map
        $orderby_map = array(
            'id'         => 's.id',
            'phone'      => 's.phone',
            'status'     => 's.status',
            'created_at' => 's.created_at',
        );

        $orderby_column = 's.id';
        if (isset($_REQUEST['orderby'])) {
            $req_orderby = sanitize_text_field(wp_unslash($_REQUEST['orderby']));
            if (isset($orderby_map[$req_orderby])) {
                $orderby_column = $orderby_map[$req_orderby];
            }
        }

        $order = 'DESC';
        if (isset($_REQUEST['order']) && strtoupper(sanitize_text_field(wp_unslash($_REQUEST['order']))) === 'ASC') {
            $order = 'ASC';
        }

        // Count total items
        if (! empty($values)) {
            $total_items = (int) $wpdb->get_var(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $wpdb->prepare("SELECT COUNT(*) FROM {$table} AS s WHERE {$where_clause}", ...$values)
            );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $total_items = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} AS s WHERE {$where_clause}");
        }

        // Fetch items
        $data_values   = $values;
        $data_values[] = $per_page;
        $data_values[] = $offset;

        if (! empty($data_values)) {
            $this->items = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT s.* FROM {$table} AS s WHERE {$where_clause} ORDER BY {$orderby_column} {$order} LIMIT %d OFFSET %d",
                    ...$data_values
                ),
                ARRAY_A
            );
        } else {
            $this->items = $wpdb->get_results(
                "SELECT s.* FROM {$table} AS s WHERE {$where_clause} ORDER BY {$orderby_column} {$order} LIMIT {$per_page} OFFSET {$offset}",
                ARRAY_A
            );
        }

        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil($total_items / $per_page),
        ));

        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
        );
    }

    public function no_items(): void
    {
        esc_html_e('No subscriptions found.', 'silvercover-sms-stock');
    }

    /**
     * Search products by name and return their IDs.
     */
    private function search_products_by_name(string $search_term): array
    {
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'fields'         => 'ids',
            's'              => $search_term,
        );

        return get_posts($args);
    }

    /**
     * Get product IDs belonging to a specific category.
     */
    private function get_product_ids_by_category(int $category_id): array
    {
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => array(
                array(
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => $category_id,
                    'include_children' => true,
                ),
            ),
        );

        return get_posts($args);
    }
}
