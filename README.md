# WordPress Ops Plugin — Reports & Inventory

A WordPress plugin that gives multi-branch stores a sales and low-stock
report inside wp-admin, as a Gutenberg block, via shortcode, and over the
REST API. No page builder or external service required.

## Features

- **Admin page** — KPI cards (revenue, orders, units, low-stock alerts),
  sales by branch, and a reorder table
- **Gutenberg block** (`ops/report`) — dynamic, server-rendered so numbers
  are always fresh; toggle for the low-stock table
- **Shortcode** — `[ops_report]` or `[ops_report low_stock="no"]`
- **REST API** — `GET /wp-json/ops/v1/summary` and `/wp-json/ops/v1/low-stock`
  (administrators only)
- Activation creates tables with `dbDelta` and seeds generic demo inventory;
  uninstall drops them

## Architecture

```
wordpress-ops-plugin.php        plugin header, activation, bootstrap
includes/
  class-ops-repository.php      all $wpdb access (prepared statements)
  class-ops-reports.php         admin page, REST routes, shortcode, block
blocks/ops-report/
  block.json                    block metadata + attributes
  editor.js                     editor UI (plain JS, no build step)
assets/ops-reports.css
uninstall.php
readme.txt                      wordpress.org-style readme
```

## Design decisions

- **Repository pattern** — SQL lives in one class; rendering code never
  touches `$wpdb` directly. Every query uses `$wpdb->prepare()`.
- **Dynamic block** — `save()` returns `null` and PHP renders the markup, so
  editors can place the report anywhere without stale numbers baked into
  post content.
- **No build step** — the editor script uses the `wp.*` globals, keeping the
  plugin installable as a plain folder/zip.
- **Money in cents** — totals are integers in the database, formatted only
  at render time.
- **Capability checks everywhere** — admin page, REST routes and data are
  restricted to `manage_options`; all output is escaped.

## Install

Copy this folder into `wp-content/plugins/wordpress-ops-plugin/` and activate
**Ops Reports & Inventory** in wp-admin. Then open **Ops Reports** in the
admin menu, or insert the **Ops Report** block into a page.

## License

MIT
