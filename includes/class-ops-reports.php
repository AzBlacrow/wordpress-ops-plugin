<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Wires the plugin into WordPress: admin report page, REST API,
 * [ops_report] shortcode and the Gutenberg block.
 */
final class Ops_Reports {
    private Ops_Repository $repository;

    public function __construct() {
        $this->repository = new Ops_Repository();
    }

    public function register(): void {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('rest_api_init', [$this, 'rest_routes']);
        add_action('init', [$this, 'register_block']);
        add_shortcode('ops_report', [$this, 'shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'assets']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function assets(): void {
        wp_enqueue_style(
            'ops-reports',
            OPS_PLUGIN_URL . 'assets/ops-reports.css',
            [],
            OPS_PLUGIN_VERSION
        );
    }

    public function admin_menu(): void {
        add_menu_page(
            __('Ops Reports', 'wordpress-ops-plugin'),
            __('Ops Reports', 'wordpress-ops-plugin'),
            'manage_options',
            'ops-reports',
            [$this, 'render_admin_page'],
            'dashicons-chart-bar',
            58
        );
    }

    public function rest_routes(): void {
        register_rest_route('ops/v1', '/summary', [
            'methods' => 'GET',
            'callback' => fn() => rest_ensure_response($this->repository->summary()),
            'permission_callback' => static fn() => current_user_can('manage_options'),
        ]);
        register_rest_route('ops/v1', '/low-stock', [
            'methods' => 'GET',
            'callback' => fn() => rest_ensure_response($this->repository->low_stock()),
            'permission_callback' => static fn() => current_user_can('manage_options'),
        ]);
    }

    public function register_block(): void {
        register_block_type(OPS_PLUGIN_DIR . 'blocks/ops-report', [
            'render_callback' => [$this, 'render_block'],
        ]);
    }

    /** Dynamic block: markup is rendered server-side so data is always fresh. */
    public function render_block(array $attributes): string {
        $show_low_stock = $attributes['showLowStock'] ?? true;
        return $this->render_report((bool) $show_low_stock);
    }

    public function shortcode(array $atts): string {
        $atts = shortcode_atts(['low_stock' => 'yes'], $atts, 'ops_report');
        return $this->render_report($atts['low_stock'] !== 'no');
    }

    public function render_admin_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__('Ops Reports', 'wordpress-ops-plugin') . '</h1>';
        echo $this->render_report(true); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render_report()
        echo '</div>';
    }

    private function render_report(bool $show_low_stock): string {
        $summary = $this->repository->summary();
        $branches = $this->repository->sales_by_branch(14);

        ob_start();
        ?>
        <div class="ops-report">
            <div class="ops-kpis">
                <div><span><?php esc_html_e('Revenue (14d)', 'wordpress-ops-plugin'); ?></span>
                    <strong>$<?php echo esc_html(number_format_i18n($summary['revenue'], 2)); ?></strong></div>
                <div><span><?php esc_html_e('Orders', 'wordpress-ops-plugin'); ?></span>
                    <strong><?php echo esc_html(number_format_i18n($summary['orders'])); ?></strong></div>
                <div><span><?php esc_html_e('Units sold', 'wordpress-ops-plugin'); ?></span>
                    <strong><?php echo esc_html(number_format_i18n($summary['units'])); ?></strong></div>
                <div><span><?php esc_html_e('Low-stock alerts', 'wordpress-ops-plugin'); ?></span>
                    <strong><?php echo esc_html(number_format_i18n($summary['low_stock'])); ?></strong></div>
            </div>

            <table class="ops-table">
                <thead><tr>
                    <th><?php esc_html_e('Branch', 'wordpress-ops-plugin'); ?></th>
                    <th><?php esc_html_e('Orders', 'wordpress-ops-plugin'); ?></th>
                    <th><?php esc_html_e('Units', 'wordpress-ops-plugin'); ?></th>
                    <th><?php esc_html_e('Revenue', 'wordpress-ops-plugin'); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($branches as $row) : ?>
                    <tr>
                        <td><?php echo esc_html($row['branch']); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['orders'])); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['units'])); ?></td>
                        <td>$<?php echo esc_html(number_format_i18n(((int) $row['total_cents']) / 100, 2)); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$branches) : ?>
                    <tr><td colspan="4"><?php esc_html_e('No sales recorded yet.', 'wordpress-ops-plugin'); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if ($show_low_stock) : ?>
                <h3><?php esc_html_e('Low stock — reorder soon', 'wordpress-ops-plugin'); ?></h3>
                <table class="ops-table">
                    <thead><tr>
                        <th>SKU</th>
                        <th><?php esc_html_e('Product', 'wordpress-ops-plugin'); ?></th>
                        <th><?php esc_html_e('Branch', 'wordpress-ops-plugin'); ?></th>
                        <th><?php esc_html_e('Stock', 'wordpress-ops-plugin'); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($this->repository->low_stock() as $item) : ?>
                        <tr>
                            <td><?php echo esc_html($item['sku']); ?></td>
                            <td><?php echo esc_html($item['product']); ?></td>
                            <td><?php echo esc_html($item['branch']); ?></td>
                            <td><span class="ops-badge"><?php echo esc_html($item['stock']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
