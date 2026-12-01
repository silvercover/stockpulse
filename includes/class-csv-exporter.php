<?php

namespace SilvercoverSmsStock;

if (! defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class CsvExporter
{

    /**
     * Export subscriptions as CSV with CSV Injection protection.
     */
    public function export(array $filters = array()): void
    {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        $where  = array('1=1');
        $values = array();

        if (! empty($filters['product_id'])) {
            $where[]  = 's.product_id = %d';
            $values[] = absint($filters['product_id']);
        }

        if (! empty($filters['status'])) {
            $allowed_statuses = array('active', 'notified', 'converted', 'cancelled', 'expired');
            $status           = sanitize_text_field($filters['status']);
            if (in_array($status, $allowed_statuses, true)) {
                $where[]  = 's.status = %s';
                $values[] = $status;
            }
        }

        if (! empty($filters['search'])) {
            $search   = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
            $where[]  = 's.phone LIKE %s';
            $values[] = $search;
        }

        $where_clause = implode(' AND ', $where);

        if (! empty($values)) {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter
            $results = $wpdb->get_results(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $wpdb->prepare("SELECT s.* FROM {$table} AS s WHERE {$where_clause} ORDER BY s.id DESC", ...$values),
                ARRAY_A
            );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $results = $wpdb->get_results("SELECT s.* FROM {$table} AS s WHERE {$where_clause} ORDER BY s.id DESC", ARRAY_A);
        }

        $filename = 'silvercover-sms-stock-export-' . gmdate('Y-m-d-His') . '.csv';

        // Security headers
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

        $output = fopen('php://output', 'w');

        // BOM for UTF-8 Excel compatibility
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Header row
        fputcsv($output, array(
            'ID',
            'Product ID',
            'Product Name',
            'Variation ID',
            'Variation',
            'Phone',
            'User ID',
            'Status',
            'IP Address',
            'Created At',
            'Notified At',
            'Converted At',
        ));

        foreach ($results as $row) {
            $product_id   = absint($row['product_id']);
            $variation_id = absint($row['variation_id'] ?? 0);

            $product_name = '';
            $product      = wc_get_product($product_id);
            if ($product) {
                $product_name = $product->get_name();
            }

            $variation_label = '';
            if ($variation_id > 0) {
                $variation = wc_get_product($variation_id);
                if ($variation && $variation instanceof \WC_Product_Variation) {
                    $attrs = $variation->get_variation_attributes();
                    $parts = array();
                    foreach ($attrs as $attr_key => $attr_value) {
                        $taxonomy = str_replace('attribute_', '', $attr_key);
                        $term     = get_term_by('slug', $attr_value, $taxonomy);
                        $parts[]  = $term ? $term->name : $attr_value;
                    }
                    $variation_label = implode(' - ', $parts);
                }
            }

            fputcsv($output, array(
                absint($row['id']),
                $product_id,
                $this->sanitize_csv_value($product_name),
                $variation_id,
                $this->sanitize_csv_value($variation_label),
                $this->sanitize_csv_value($row['phone']),
                absint($row['user_id'] ?? 0),
                $this->sanitize_csv_value($row['status']),
                $this->sanitize_csv_value($row['ip_address'] ?? ''),
                $this->sanitize_csv_value($row['created_at'] ?? ''),
                $this->sanitize_csv_value($row['notified_at'] ?? ''),
                $this->sanitize_csv_value($row['converted_at'] ?? ''),
            ));
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose($output);
        exit;
    }

    /**
     * Sanitize a value for CSV output to prevent CSV Injection.
     *
     * CSV Injection occurs when a cell value starts with =, +, -, @, \t, or \r
     * which can be interpreted as formulas by spreadsheet applications.
     *
     * @param string $value
     * @return string
     */
    private function sanitize_csv_value(string $value): string
    {
        if (empty($value)) {
            return '';
        }

        // Characters that can trigger formula execution in spreadsheets
        $dangerous_chars = array('=', '+', '-', '@', "\t", "\r", "\n");

        // Check if the first character is dangerous
        $first_char = mb_substr($value, 0, 1);

        if (in_array($first_char, $dangerous_chars, true)) {
            // Prepend a single quote to neutralize formula interpretation
            // Most spreadsheet apps will display the value without the quote
            $value = "'" . $value;
        }

        // Remove any embedded tab or newline characters that could break CSV structure
        $value = str_replace(
            array("\t", "\r\n", "\r", "\n"),
            ' ',
            $value
        );

        return $value;
    }
}
