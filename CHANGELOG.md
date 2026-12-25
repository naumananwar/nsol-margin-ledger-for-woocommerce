# Changelog

All notable changes to NSOL Margin Ledger for WooCommerce will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/,
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 2026-12-25

### Fixed
- Orders refunded by changing the status to "Refunded" showed a false loss: WooCommerce records that refund without lines or tax, so refunded tax was deducted from revenue and product costs were not reversed. Existing orders are recalculated once after the update.
- Expenses CSV export stopped at 500 rows without a warning. The screen still lists 500 and now says so.

### Added
- "Correct past orders" on the Product Costs page replaces every earlier cost of a product and recalculates its past orders.

### Development
- Tests rewritten to run without WordPress or a database, so they can never touch a store.

### Changed (WordPress.org readiness)
- Renamed to **NSOL Margin Ledger for WooCommerce** (slug and text domain `nsol-margin-ledger-for-woocommerce`; main file `nsol-margin-ledger-for-woocommerce.php`). WordPress.org does not accept names or slugs starting with "WooCommerce", and the review found "Profit Insights for WooCommerce" too close to an existing plugin.
- Prefix changed from `wbi_` to `nsolml_` everywhere (functions, constants `NSOLML_`, options, user meta, tables, hooks, capabilities, page slugs, script handles, Action Scheduler group `nsolml-sync`); namespace `WBI\` became `NSOL\MarginLedger\`. Removed the `Upgrader` wrapper and the leftover licensing capability. Readme states WooCommerce is a trademark of Automattic and the plugin is not affiliated.
- Removed the Free/Pro/Agency licensing tiers (WordPress.org does not allow locked features), the placeholder REST API, and unused modules (report generator/scheduler, CSV exporter, forecasting engine, period comparator, segmentation, reorder and inventory-forecast engines, settings framework, notices) plus ~60 unused methods.
- All SQL uses `$wpdb->prepare()` with `%i` for table names; `date()` replaced with `wp_date()`; `error_log()` replaced with the WooCommerce logger (source `nsol-margin-ledger`); privacy export/erase queries made static; all output escaped.
- Plugin Check now reports no errors and no warnings: the migration index query is fully prepared (`%i` for every column), and each query on the plugin's own tables carries a `phpcs:ignore` with the reason.
- Inline JavaScript moved into `assets/js/admin.js` (deferred, no jQuery). Unused legacy stylesheets removed.
- New readme.txt with an External services section for the optional WhatsApp integration; `uninstall.php` removes jobs and capabilities, and all data only when "Delete all data when the plugin is deleted" is on; `.distignore` and `bin/build-zip.sh` produce the release zip; translation template generated.
- Plugin Check (official) on the release build: 0 errors.

### Added (UI)
- App bar, getting-started checklist, KPI cards with icons, sparklines and coloured change badges, interactive chart with hover tooltip (area chart for long ranges), sortable tables, empty states with next-step buttons, contextual Help tabs explaining the formulas, unsaved-change warning on the cost editor, double-submit protection.
- WhatsApp daily report is now actually scheduled at the chosen time (site timezone); low-stock and out-of-stock alerts are sent from WooCommerce's stock events in the background. Graph API version updated to v23.0 (filterable).

### Fixed
- Styles and scripts did not load on any page except Overview after the rename: asset loading compared against hard-coded screen IDs (`nsolml_page_…`), which WordPress derives from the menu title. It now uses the screen IDs returned when the pages are registered, so renaming the menu can't break it again.
- Right-to-left currency symbols (e.g. ؋) were shown on the wrong side of the amount; amounts now follow WooCommerce's currency position setting.
- Asset URLs now include the file time, so browsers don't keep stale CSS/JS after an update.
- Table sorting used displayed text for some numeric columns, which misread values with "." as the thousands separator; every numeric column now sorts by its raw value.
- Refund and discount increases were shown as positive (green) changes: PHP `xor` precedence bug.
- Low-margin product insight averaged daily margins; it now uses total profit ÷ total revenue and skips products with missing costs.

### Added
- **Admin pages** (previously "under construction" placeholders): Overview, Profit & Loss, Products, Customers, Inventory, Sales Analytics, Forecasting, Business Insights, Product Costs (new), Expenses, Reports, WhatsApp Reports, Alerts, Settings and Licensing. Pages are server-rendered from the order ledger (`Admin\ReportData`), share one stylesheet (`assets/css/pages.css`) and draw charts as inline SVG with no external libraries.
- Every profit figure is marked when product costs are missing, orders in other currencies are counted and excluded (never added), and estimated payment fees are flagged.
- Product cost editor: a product's first cost applies to its past orders; later changes apply from today. Saving queues a recalculation of affected orders.
- Expense entry and deletion (overhead or linked to an order), profit-rule settings (recalculates all orders when changed), branding, alert thresholds (now persisted and used by the alert engine), WhatsApp Cloud API settings with an encrypted, write-only token, and CSV exports (daily P&L, orders, products, expenses, customers without contact details; formula-injection safe).
- Form handlers (`Admin\Actions`) check a nonce and capability on every request.

### Fixed
- **Plugin failed to load**: undefined `NSOLML_INCLUDES_DIR` in Bootstrap, no autoloader without `vendor/`, namespaced `nsolml_init()` called as a global function, missing `psr/container` dependency, unregistered admin/REST services, and closures stored as services instead of factories in the container.
- **Load order**: the WooCommerce check now runs on `plugins_loaded` (this plugin loads before WooCommerce alphabetically); activation hooks are always registered.
- **HPOS**: compatibility is now declared; order sync and backfill use only `wc_get_orders()` / `wc_get_order()`.
- **Double counting**: replaced the additive daily aggregator (whose `$wpdb->update()` wrote SQL expressions as strings) with an idempotent per-order ledger (`nsolml_order_analytics`, `nsolml_order_item_analytics`); daily and product totals are rebuilt from it. Migration 1.3.0 discards the old aggregates and re-runs the backfill.
- **Profit formulas**: tax-exclusive refunds, refunded-unit COGS reversal, fee lines, discount-as-expense mode, order-status filtering, cash (date paid) vs order-based dating, variation → parent cost fallback, missing costs flagged as incomplete instead of counted as zero, gateway fee detection (Stripe, PayPal Payments, PayPal Standard, or estimate rules), order-linked vs overhead expenses counted once, and non-base-currency orders kept out of totals.
- **Inventory queries** (low stock, out of stock, valuation) passed SQL values as the `get_results()` output type and failed; they now use `wc_get_products()`, include variations, and count uncosted stock separately instead of valuing it at zero.
- **HPOS (customers)**: customer analytics, CLV, refund rate, and the customer repository queried a non-existent `woocommerce_orders` table and `postmeta`; they now read the order ledger. Customer analytics are keyed by a hashed customer key, so guests no longer collide on `customer_id = 0` (migration 1.4.0 rebuilds them). Estimated CLV is only produced for customers with 2+ orders and uses at least 30 observed days, instead of extrapolating one order as one-per-day. Customer rows refresh when their orders change and daily (for segment ageing).
- **Order repository** queries now exclude refund objects and count orders without loading every ID.
- **WhatsApp daily report** uses the site timezone, prepared queries, product-API stock counts, and notes when profit is incomplete.
- **Backfill** never advanced its offset and queried `wp_posts` directly; it now uses keyset pagination through the CRUD API.
- Hook callbacks with wrong argument types or non-existent hook names; `wp_encrypt()`/`wp_decrypt()` (not WordPress functions) replaced with AES-256-GCM `Security\Encryption`; cleanup job SQL; privacy exporter fatal; `nsolml-view-reports` capability typo; MySQL-incompatible `CREATE INDEX IF NOT EXISTS`; cache flush never matching transients; `Constants::NSOLML_DB_VERSION` fatal in the installer.

## [1.0.0] - 2026-11-28

### Added
- **Plugin bootstrap**: Main plugin file, activation/deactivation/uninstall hooks
- **Core architecture**: Dependency injection container, service registration, hooks registry
- **Branding system**: Configurable plugin name, short name, footer credit, accent color
- **Capabilities**: 9 custom capabilities for fine-grained access control
- **Licensing**: Free/Pro/Agency tier architecture with feature gating
- **Database schema**: 14 custom tables for analytics, costs, expenses, customers, inventory, forecasts, insights, notifications, WhatsApp settings, report schedules, and activity logs
- **Database migrations**: Versioned migration system with Installer and Upgrader classes
- **Admin menu**: 13 top-level and submenu pages with role-based access control
- **Design system**: CSS custom properties, components, cards, buttons, badges, tables, forms, alerts, modals, pagination
- **REST API**: Secure REST endpoints with capability-based permission checks and nonce verification
- **Settings framework**: Standardized settings fields with sanitization and validation
- **Background jobs**: Action Scheduler integration for order sync, analytics aggregation, forecasts, insights, WhatsApp reports, and cleanup
- **WooCommerce integration**: Order/product/customer sync hooks with HPOS compatibility detection
- **Privacy support**: WordPress data export and erasure hooks for customer analytics data
- **Documentation**: readme.txt, CHANGELOG.md

### Architecture
- Modular, service-oriented design with separation of concerns
- PSR-4 autoloading via Composer
- PHP 8.1+ typed properties and return types
- All financial formulas documented and auditable
- Revenue is never confused with profit
- All external integrations (WhatsApp, email, export) are optional

### Security
- Capability-based access control on all admin pages and REST endpoints
- Nonce verification for state-changing requests
- Prepared SQL queries via $wpdb->prepare()
- Encrypted credential storage for WhatsApp access tokens
- No API credentials exposed in frontend or logs

### Testing
- Plugin structure validates against WordPress coding standards
- All classes follow PSR-4 autoloading

### Known Limitations
- Phase 2 is core foundation only; analytics engine, profit engine, and other modules are placeholders
- Financial calculations will be implemented in Phase 3 and 4
- WhatsApp integration will be implemented in Phase 8
- Reports and exports will be implemented in Phase 10
