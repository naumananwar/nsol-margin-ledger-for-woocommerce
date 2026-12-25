# Profit Insights for WooCommerce — Developer Documentation

## Overview

This document describes the architecture, coding standards, and extension points for developers working with Profit Insights for WooCommerce (WBI).

## Architecture

### Layered Design

WBI follows a layered, service-oriented architecture:

1. **Presentation Layer** — Admin pages, REST API, React frontend
2. **Application Layer** — Service classes (ProfitEngine, AnalyticsEngine, etc.)
3. **Data Access Layer** — Repositories, WooCommerce CRUD API, custom tables
4. **Data Layer** — WordPress core tables, WooCommerce tables, WBI custom tables

### Dependency Injection

WBI uses a simple PSR-11 compatible container (`WBI\Core\Container`) for managing service dependencies. Services are registered as singletons in `WBI\Core\Plugin::register_core_services()`.

```php
$container = wbi()->container();
$service = $container->get( \WBI\Analytics\AnalyticsEngine::class );
```

### Hooks

All WordPress hooks are registered through `WBI\Core\Hooks`, which centralizes hook management.

## Namespace Convention

All PHP classes use the `WBI\` namespace prefix with PSR-4 autoloading:

| Namespace | Directory |
|-----------|-----------|
| `WBI\Core` | `includes/Core/` |
| `WBI\Admin` | `includes/Admin/` |
| `WBI\Analytics` | `includes/Analytics/` |
| `WBI\Finance` | `includes/Finance/` |
| `WBI\Products` | `includes/Products/` |
| `WBI\Customers` | `includes/Customers/` |
| `WBI\Inventory` | `includes/Inventory/` |
| `WBI\Forecasting` | `includes/Forecasting/` |
| `WBI\Reports` | `includes/Reports/` |
| `WBI\Notifications` | `includes/Notifications/` |
| `WBI\Integrations` | `includes/Integrations/` |
| `WBI\Database` | `includes/Database/` |
| `WBI\API` | `includes/API/` |
| `WBI\Security` | `includes/Security/` |
| `WBI\Licensing` | `includes/Licensing/` |
| `WBI\Settings` | `includes/Settings/` |

## Database

### Custom Tables

WBI creates 14 custom database tables (prefixed with `wp_wbi_`):

| Table | Purpose |
|-------|---------|
| `wbi_product_costs` | Product cost management with historical tracking |
| `wbi_cost_history` | Cost change audit trail |
| `wbi_expenses` | Manual business expenses |
| `wbi_expense_categories` | Expense categories |
| `wbi_analytics_daily` | Precomputed daily analytics |
| `wbi_product_analytics` | Per-product daily analytics |
| `wbi_customer_analytics` | Customer metrics and CLV |
| `wbi_inventory_forecasts` | Inventory stock forecasts |
| `wbi_forecast_history` | Forecast history and accuracy |
| `wbi_business_insights` | Rule-based business insights |
| `wbi_notification_logs` | Notification delivery history |
| `wbi_whatsapp_settings` | WhatsApp connection settings |
| `wbi_report_schedules` | Scheduled report configurations |
| `wbi_activity_logs` | Admin activity audit log |

### Database Versioning

Schema version is stored in the `wbi_db_version` option. Migrations are versioned and forward-only.

## Extending WBI

### Adding a New Admin Page

1. Create a page class in `includes/Admin/`
2. Register the menu item in `WBI\Admin\AdminMenu::register()`
3. Add capability checks using `WBI\Core\Capabilities`

### Adding a New REST Endpoint

1. Add a route in `WBI\API\RESTController::register_routes()`
2. Add a permission callback using capability checks
3. Implement the route callback method

### Adding a New Background Job

1. Register the action hook in `WBI\Core\Hooks`
2. Schedule the job using Action Scheduler (`as_schedule_single_action` or `as_schedule_recurring_action`)
3. Implement the callback handler

### Adding a New Financial Formula

1. Add the calculation method to `WBI\Finance\ProfitEngine` or `WBI\Finance\RevenueCalculator`
2. Document the formula in `docs/FORMULAS.md`
3. Add unit tests in `tests/unit/Finance/`

## Coding Standards

- PHP 8.1+ (typed properties, return types, constructor promotion)
- PSR-4 autoloading
- WordPress Coding Standards
- All SQL queries use `$wpdb->prepare()`
- All output is escaped (`esc_html`, `esc_attr`, `esc_js`, `wp_kses`)
- All input is sanitized (`sanitize_text_field`, `sanitize_email`, `intval`, `floatval`)
- Nonce verification on all state-changing requests
- Capability checks on all admin pages and REST endpoints

## Testing

The tests run without WordPress: `tests/bootstrap.php` provides small stand-ins and an in-memory SQLite database, so they never touch a store. They need PHPUnit 10.5+ and the `pdo_sqlite` extension:

```bash
phpunit --configuration tests/phpunit.xml
```

Test structure:

| Directory | Purpose |
|-----------|---------|
| `tests/unit/` | Unit tests for individual classes |

## Releasing

1. Update version in `nsol-margin-ledger-for-woocommerce.php`
2. Update `NSOLML_VERSION` in `includes/Core/Constants.php`
3. Add changelog entry to `CHANGELOG.md`
4. Update `readme.txt` stable tag
5. Create Git tag and release

## Support

For developer support, contact Nauman Anwar.
