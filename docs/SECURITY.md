# Profit Insights for WooCommerce — Security Documentation

## Security Model

WBI implements enterprise-grade security practices to protect store financial data, customer information, and integration credentials.

## Capability-Based Access Control

WBI defines 9 custom capabilities mapped to WordPress roles:

| Capability | Description | Default Roles |
|------------|-------------|---------------|
| `wbi_view_dashboard` | View dashboard | administrator, shop_manager |
| `wbi_view_reports` | View and export reports | administrator, shop_manager |
| `wbi_manage_costs` | Manage product costs | administrator, shop_manager |
| `wbi_manage_expenses` | Manage business expenses | administrator |
| `wbi_manage_whatsapp` | Configure WhatsApp integration | administrator |
| `wbi_manage_settings` | Configure plugin settings | administrator |
| `wbi_view_insights` | View business insights | administrator, shop_manager |
| `wbi_manage_alerts` | Configure alert thresholds | administrator, shop_manager |
| `wbi_manage_licensing` | Manage licensing | administrator |

All admin pages and REST endpoints check the appropriate capability before allowing access.

## Input Sanitization

All user input is sanitized using WordPress sanitization functions:

- `sanitize_text_field()` for text input
- `sanitize_email()` for email addresses
- `intval()` / `floatval()` for numeric input
- `sanitize_hex_color()` for color values
- `wp_kses_post()` for HTML content

## Output Escaping

All output is escaped at the point of display:

- `esc_html()` for text content
- `esc_attr()` for HTML attributes
- `esc_url()` for URLs
- `esc_js()` for JavaScript contexts
- `wp_kses()` for filtered HTML

## SQL Security

All database queries use `$wpdb->prepare()` with parameterized queries to prevent SQL injection. No raw SQL concatenation is used.

## REST API Security

- All REST endpoints require capability checks via `permission_callback`
- Nonce verification for state-changing requests (POST, PUT, DELETE)
- Rate limiting on sensitive endpoints using transient-based counters
- No financial data exposed through public endpoints (all require authentication)

## Credential Storage

### WhatsApp Access Tokens

WhatsApp Cloud API access tokens are encrypted at rest using WordPress encryption functions:

- Encryption key derived from WordPress auth keys + plugin-specific salt
- Tokens are never stored in plaintext
- Tokens are never written to log files
- Tokens are never exposed in frontend JavaScript
- Tokens are never transmitted to third parties except Meta's WhatsApp Cloud API

## Cross-Site Request Forgery (CSRF) Protection

- WordPress nonces are required on all state-changing admin actions
- REST API uses `wp_rest` nonce verification
- All form submissions include nonce fields

## Privacy & Data Protection

### Customer PII

- Guest customers are identified by SHA-256 hashed email addresses
- No customer PII is stored in analytics tables beyond WordPress user IDs
- Analytics records are deleted when customer data is erased via WordPress privacy erasure requests
- Data export is supported via WordPress privacy export hooks

### Data Retention

- Notification logs and activity logs are cleaned up based on configurable retention period (default: 365 days)
- Cleanup runs as a weekly background job

## Audit Logging

Important events are logged without recording sensitive data:

- Plugin activation/deactivation
- Settings changes
- Cost and expense modifications
- Report generation and export
- Notification delivery success/failure

Audit logs do not include passwords, access tokens, or other secrets.

## Security Checklist for Deployments

- [ ] Ensure file permissions are correct (644 for files, 755 for directories)
- [ ] Disable file editing in WordPress (`define('DISALLOW_FILE_EDIT', true);`)
- [ ] Use HTTPS for all admin and API requests
- [ ] Keep WordPress, WooCommerce, and WBI updated
- [ ] Review user role assignments regularly
- [ ] Monitor notification logs for failed deliveries
- [ ] Rotate WhatsApp access tokens periodically

## Reporting Security Issues

Security vulnerabilities should be reported privately to Nauman Anwar. Do not disclose security issues publicly until they have been addressed.
