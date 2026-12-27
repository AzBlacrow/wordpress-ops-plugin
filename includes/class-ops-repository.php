<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * All database access lives here, always through $wpdb->prepare().
 * Money is stored in cents to avoid float rounding.
 */
final class Ops_Repository {
    /** @return array<int, array<string, mixed>> */
    public function low_stock(): array {
        global $wpdb;
        $table = $wpdb->prefix . 'ops_inventory';
        return $wpdb->get_results(
            "SELECT sku, product, branch, stock, reorder_point
             FROM $table WHERE stock <= reorder_point ORDER BY stock ASC",
            ARRAY_A
        ) ?: [];
    }

    /** @return array<int, array<string, mixed>> */
    public function sales_by_branch(int $days = 14): array {
        global $wpdb;
        $table = $wpdb->prefix . 'ops_sales';
        return $wpdb->get_results($wpdb->prepare(
            "SELECT branch, COUNT(*) AS orders, SUM(units) AS units,
                    SUM(total_cents) AS total_cents
             FROM $table
             WHERE sold_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
             GROUP BY branch ORDER BY total_cents DESC",
            max(1, min($days, 365))
        ), ARRAY_A) ?: [];
    }

    /** @return array{orders:int, units:int, revenue:float, low_stock:int} */
    public function summary(): array {
        $sales = $this->sales_by_branch(14);
        return [
            'orders' => (int) array_sum(array_column($sales, 'orders')),
            'units' => (int) array_sum(array_column($sales, 'units')),
            'revenue' => array_sum(array_column($sales, 'total_cents')) / 100,
            'low_stock' => count($this->low_stock()),
        ];
    }
}
