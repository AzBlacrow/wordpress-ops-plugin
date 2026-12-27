<?php
/**
 * Plugin Name:       Ops Reports & Inventory
 * Plugin URI:        https://github.com/AzBlacrow/wordpress-ops-plugin
 * Description:       Sales and low-stock inventory reports for multi-branch stores: admin page, REST endpoint, shortcode and a Gutenberg block.
 * Version:           1.0.0
 * Author:            Nestor Blancas
 * License:           MIT
 * Text Domain:       wordpress-ops-plugin
 * Requires at least: 6.0
 * Requires PHP:      8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OPS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('OPS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('OPS_PLUGIN_VERSION', '1.0.0');

require_once OPS_PLUGIN_DIR . 'includes/class-ops-repository.php';
require_once OPS_PLUGIN_DIR . 'includes/class-ops-reports.php';

/**
 * Creates the demo tables and seeds generic data on activation.
 * In production these tables would be fed by the store's POS/API sync.
 */
function ops_plugin_activate(): void {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();

    dbDelta("CREATE TABLE {$wpdb->prefix}ops_inventory (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        sku VARCHAR(64) NOT NULL,
        product VARCHAR(190) NOT NULL,
        branch VARCHAR(100) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        reorder_point INT NOT NULL DEFAULT 10,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY branch_sku (branch, sku)
    ) $charset;");

    dbDelta("CREATE TABLE {$wpdb->prefix}ops_sales (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        branch VARCHAR(100) NOT NULL,
        sku VARCHAR(64) NOT NULL,
        units INT NOT NULL DEFAULT 0,
        total_cents INT NOT NULL DEFAULT 0,
        sold_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY branch_date (branch, sold_at)
    ) $charset;");

    $inventory = $wpdb->prefix . 'ops_inventory';
    if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $inventory") === 0) {
        $rows = [
            ['SKU-001', 'Notebook A5', 'North', 120, 40],
            ['SKU-002', 'Wireless Mouse', 'North', 8, 25],
            ['SKU-003', 'USB-C Cable', 'South', 210, 60],
            ['SKU-004', 'Laptop Stand', 'Downtown', 14, 15],
        ];
        foreach ($rows as [$sku, $product, $branch, $stock, $reorder]) {
            $wpdb->insert($inventory, [
                'sku' => $sku, 'product' => $product, 'branch' => $branch,
                'stock' => $stock, 'reorder_point' => $reorder,
            ]);
        }
    }

    $sales = $wpdb->prefix . 'ops_sales';
    if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $sales") === 0) {
        $demo_sales = [
            ['North', 'SKU-001', 2, 2598, '-1 day'],
            ['North', 'SKU-002', 1, 2499, '-2 days'],
            ['South', 'SKU-003', 4, 3996, '-3 days'],
            ['Downtown', 'SKU-004', 1, 3999, '-4 days'],
            ['North', 'SKU-001', 3, 3897, '-6 days'],
            ['South', 'SKU-001', 1, 1299, '-8 days'],
        ];
        foreach ($demo_sales as [$branch, $sku, $units, $total, $when]) {
            $wpdb->insert($sales, [
                'branch' => $branch,
                'sku' => $sku,
                'units' => $units,
                'total_cents' => $total,
                'sold_at' => gmdate('Y-m-d H:i:s', strtotime($when)),
            ]);
        }
    }
}
register_activation_hook(__FILE__, 'ops_plugin_activate');

add_action('plugins_loaded', static function (): void {
    (new Ops_Reports())->register();
});
