<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ops_inventory");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ops_sales");
