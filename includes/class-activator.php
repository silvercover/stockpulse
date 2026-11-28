<?php

namespace AutoRestockNotifier;

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class Activator
{

    public static function activate(): void
    {
        self::create_tables();
        self::set_default_options();
        if ( ! self::security_upgrade() ) { return; }
        if ( ! Secrets::migrate() ) { return; }
        self::schedule_events();

        // Defer rewrite flush to init (when $wp_rewrite is initialized) since activate() can run on plugins_loaded.
        delete_option('auto_restock_notifier_rewrite_rules_flushed');

        update_option('auto_restock_notifier_db_version', AUTO_RESTOCK_NOTIFIER_VERSION);
    }

    private static function create_tables(): void
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $subscriptions_table = Database::get_subscriptions_table();
        $log_table           = Database::get_notifications_log_table();

        // Subscriptions table
        $sql_subscriptions = "CREATE TABLE {$subscriptions_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            variation_id BIGINT UNSIGNED DEFAULT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            phone VARCHAR(20) NOT NULL,
            channel VARCHAR(20) NOT NULL DEFAULT 'sms',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            ip_address VARCHAR(45) DEFAULT NULL,
            owner_hash CHAR(64) DEFAULT NULL,
            send_claim CHAR(64) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            notified_at DATETIME DEFAULT NULL,
            converted_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_product_status (product_id, status),
            KEY idx_variation_status (variation_id, status),
            KEY idx_phone (phone),
            KEY idx_user_id (user_id),
            KEY idx_status (status),
            KEY idx_created_at (created_at)
        ) {$charset_collate};";

        // Notifications log table
        $sql_log = "CREATE TABLE {$log_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            subscription_id BIGINT UNSIGNED DEFAULT NULL,
            product_id BIGINT UNSIGNED DEFAULT NULL,
            variation_id BIGINT UNSIGNED DEFAULT NULL,
            phone VARCHAR(20) NOT NULL,
            channel VARCHAR(20) NOT NULL DEFAULT 'sms',
            status VARCHAR(20) NOT NULL DEFAULT 'sent',
            message TEXT DEFAULT NULL,
            sent_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_subscription_id (subscription_id),
            KEY idx_product_id (product_id),
            KEY idx_phone (phone),
            KEY idx_status (status),
            KEY idx_sent_at (sent_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta($sql_subscriptions);

        // For log table: check if structure is outdated and rebuild
        self::maybe_rebuild_log_table($log_table, $sql_log);

        // Ensure subscriptions table has all columns
        self::maybe_upgrade_subscriptions_table();
    }

    /**
     * Check if log table has correct structure. If not, drop and recreate.
     */
    private static function maybe_rebuild_log_table(string $log_table, string $create_sql): void
    {
        global $wpdb;

        $table_exists = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $log_table)
        ) === $log_table;

        if (! $table_exists) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($create_sql);
            return;
        }

        // Get current columns
        $columns = $wpdb->get_col("DESCRIBE {$log_table}", 0);

        // Required columns for current version
        $required_columns = array(
            'id',
            'subscription_id',
            'product_id',
            'variation_id',
            'phone',
            'channel',
            'status',
            'message',
            'sent_at',
        );

        $missing = array_diff($required_columns, $columns);

        if (empty($missing)) {
            // All columns exist, just run dbDelta for index updates
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($create_sql);
            return;
        }

        // Check if table has any data worth keeping
        $row_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$log_table}");

        if ($row_count === 0) {
            // No data — safe to drop and recreate
            $wpdb->query("DROP TABLE IF EXISTS {$log_table}");
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($create_sql);
            return;
        }

        // Has data — try to add missing columns without losing data
        foreach ($missing as $column) {
            switch ($column) {
                case 'product_id':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN product_id BIGINT UNSIGNED DEFAULT NULL AFTER subscription_id");
                    break;
                case 'variation_id':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN variation_id BIGINT UNSIGNED DEFAULT NULL AFTER product_id");
                    break;
                case 'phone':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN phone VARCHAR(20) NOT NULL DEFAULT '' AFTER variation_id");
                    break;
                case 'channel':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN channel VARCHAR(20) NOT NULL DEFAULT 'sms' AFTER phone");
                    break;
                case 'status':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'sent' AFTER channel");
                    break;
                case 'message':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN message TEXT DEFAULT NULL AFTER status");
                    break;
                case 'sent_at':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER message");
                    break;
                case 'subscription_id':
                    $wpdb->query("ALTER TABLE {$log_table} ADD COLUMN subscription_id BIGINT UNSIGNED DEFAULT NULL AFTER id");
                    break;
            }
        }

        // Add missing indexes
        $indexes = $wpdb->get_results("SHOW INDEX FROM {$log_table}", ARRAY_A);
        $existing_keys = array_column($indexes, 'Key_name');

        $required_indexes = array(
            'idx_subscription_id' => 'subscription_id',
            'idx_product_id'      => 'product_id',
            'idx_phone'           => 'phone',
            'idx_status'          => 'status',
            'idx_sent_at'         => 'sent_at',
        );

        foreach ($required_indexes as $key_name => $column_name) {
            if (! in_array($key_name, $existing_keys, true)) {
                $wpdb->query("ALTER TABLE {$log_table} ADD KEY {$key_name} ({$column_name})");
            }
        }
    }

    /**
     * Ensure subscriptions table has all required columns.
     */
    private static function maybe_upgrade_subscriptions_table(): void
    {
        global $wpdb;

        $table   = Database::get_subscriptions_table();
        $columns = $wpdb->get_col("DESCRIBE {$table}", 0);

        if (! in_array('notified_at', $columns, true)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN notified_at DATETIME DEFAULT NULL AFTER created_at");
        }

        if (! in_array('converted_at', $columns, true)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN converted_at DATETIME DEFAULT NULL AFTER notified_at");
        }

        if (! in_array('ip_address', $columns, true)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN ip_address VARCHAR(45) DEFAULT NULL AFTER status");
        }

        if (! in_array('user_id', $columns, true)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN user_id BIGINT UNSIGNED DEFAULT NULL AFTER variation_id");
            $wpdb->query("ALTER TABLE {$table} ADD KEY idx_user_id (user_id)");
        }
    }

    private static function security_upgrade(): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();
        $columns = $wpdb->get_col("DESCRIBE {$table}", 0);
        if ( ! in_array('owner_hash', $columns, true) || ! in_array('send_claim', $columns, true) ) { return false; }
        if ( ! in_array('active_unique', $columns, true) ) {
            // Keep oldest active subscription; retain duplicates as cancelled history.
            if ( false === $wpdb->query("UPDATE {$table} a JOIN {$table} b ON a.phone=b.phone AND a.product_id=b.product_id AND COALESCE(a.variation_id,0)=COALESCE(b.variation_id,0) AND a.id>b.id AND b.status='active' SET a.status='cancelled' WHERE a.status='active'") ) { return false; }
            if ( false === $wpdb->query("ALTER TABLE {$table} ADD COLUMN active_unique VARCHAR(100) GENERATED ALWAYS AS (CASE WHEN status='active' THEN CONCAT(product_id, ':', COALESCE(variation_id,0), ':', phone) ELSE NULL END) STORED, ADD UNIQUE KEY sp_active_unique (active_unique)") ) { return false; }
        }
        return (bool) $wpdb->get_var("SHOW INDEX FROM {$table} WHERE Key_name='sp_active_unique' AND Non_unique=0");
    }

    private static function set_default_options(): void
    {
        $defaults = array(
            'auto_restock_notifier_enabled'                 => 'yes',
            'auto_restock_notifier_auto_notify'             => 'yes',
            'auto_restock_notifier_after_notify_action'     => 'notified',
            'auto_restock_notifier_expire_days'             => 90,
            'auto_restock_notifier_rate_limit'              => 5,
            'auto_restock_notifier_batch_size'              => 50,
            'auto_restock_notifier_user_visibility'         => 'both',
            'auto_restock_notifier_customer_name_fallback'  => 'مشتری گرامی',
            'auto_restock_notifier_sms_gateway'             => 'kavenegar',

            // Kavenegar
            'auto_restock_notifier_kavenegar_api_key'       => '',
            'auto_restock_notifier_kavenegar_sender'        => '',
            'auto_restock_notifier_kavenegar_send_mode'     => 'pattern',
            'auto_restock_notifier_kavenegar_pattern_name'  => '',
            'auto_restock_notifier_kavenegar_template'      => '',

            // SMS.ir
            'auto_restock_notifier_smsir_api_key'           => '',
            'auto_restock_notifier_smsir_sender'            => '',
            'auto_restock_notifier_smsir_send_mode'         => 'pattern',
            'auto_restock_notifier_smsir_template_id'       => '',
            'auto_restock_notifier_smsir_template'          => '',

            // MeliPayamak
            'auto_restock_notifier_melipayamak_username'  => '',
            'auto_restock_notifier_melipayamak_password'  => '',
            'auto_restock_notifier_melipayamak_sender'    => '',
            'auto_restock_notifier_melipayamak_send_mode' => 'pattern',
            'auto_restock_notifier_melipayamak_body_id'   => '',
            'auto_restock_notifier_melipayamak_template'  => '',

            // Display
            'auto_restock_notifier_display_position'        => 'replace_cart',
            'auto_restock_notifier_heading_text'            => '',
            'auto_restock_notifier_description_text'        => '',
            'auto_restock_notifier_button_text'             => '',
            'auto_restock_notifier_success_message'         => '',
            'auto_restock_notifier_already_subscribed_text' => '',
            'auto_restock_notifier_btn_bg_color'            => '#0073aa',
            'auto_restock_notifier_btn_text_color'          => '#ffffff',
            'auto_restock_notifier_label_color'             => '#333333',
            'auto_restock_notifier_box_bg_color'            => '#fafafa',
            'auto_restock_notifier_btn_border_radius'       => '6',
        );

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }

        // Migrate old options to new structure
        self::maybe_migrate_sms_options();
    }

    /**
     * Migrate old single-gateway options to per-gateway options.
     */
    private static function maybe_migrate_sms_options(): void
    {
        $old_api_key = get_option('auto_restock_notifier_sms_api_key', '');

        // If old options exist, migrate them
        if (! empty($old_api_key)) {
            $old_gateway = get_option('auto_restock_notifier_sms_gateway', 'kavenegar');

            if ($old_gateway === 'kavenegar') {
                if (empty(get_option('auto_restock_notifier_kavenegar_api_key', ''))) {
                    update_option('auto_restock_notifier_kavenegar_api_key', $old_api_key);
                    update_option('auto_restock_notifier_kavenegar_sender', get_option('auto_restock_notifier_sms_sender', ''));
                    update_option('auto_restock_notifier_kavenegar_send_mode', get_option('auto_restock_notifier_sms_send_mode', 'pattern'));
                    update_option('auto_restock_notifier_kavenegar_pattern_name', get_option('auto_restock_notifier_sms_pattern_name', ''));
                    update_option('auto_restock_notifier_kavenegar_template', get_option('auto_restock_notifier_sms_template', ''));
                }
            } elseif ($old_gateway === 'smsir') {
                if (empty(get_option('auto_restock_notifier_smsir_api_key', ''))) {
                    update_option('auto_restock_notifier_smsir_api_key', $old_api_key);
                    update_option('auto_restock_notifier_smsir_sender', get_option('auto_restock_notifier_sms_sender', ''));
                    update_option('auto_restock_notifier_smsir_send_mode', get_option('auto_restock_notifier_sms_send_mode', 'pattern'));
                    update_option('auto_restock_notifier_smsir_template_id', get_option('auto_restock_notifier_sms_pattern_name', ''));
                    update_option('auto_restock_notifier_smsir_template', get_option('auto_restock_notifier_sms_template', ''));
                }
            }

            // Clean up old options
            delete_option('auto_restock_notifier_sms_api_key');
            delete_option('auto_restock_notifier_sms_sender');
            delete_option('auto_restock_notifier_sms_send_mode');
            delete_option('auto_restock_notifier_sms_pattern_name');
            delete_option('auto_restock_notifier_sms_template');
        }
    }


    private static function schedule_events(): void
    {
        if (function_exists('as_has_scheduled_action')) {
            if (! as_has_scheduled_action('auto_restock_notifier_cleanup_expired')) {
                as_schedule_recurring_action(
                    time(),
                    DAY_IN_SECONDS,
                    'auto_restock_notifier_cleanup_expired',
                    array(),
                    'auto-restock-notifier'
                );
            }
        }
    }
}
