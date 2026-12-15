<?php
/**
 * NSOL Margin Ledger for WooCommerce - Test Bootstrap
 *
 * Bootstraps WordPress test environment for PHPUnit tests.
 *
 * @package   WooCommerce_Business_Intelligence
 * @since     1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || define( 'ABSPATH', '/Users/Nauman/Local Sites/tru-swirl/app/public/' );

// Load WordPress.
require_once ABSPATH . 'wp-load.php';

// Load plugin.
require_once ABSPATH . 'wp-content/plugins/nsol-margin-ledger-for-woocommerce/nsol-margin-ledger-for-woocommerce.php';

// Initialize the plugin.
if ( function_exists( 'nsolml_init' ) ) {
	nsolml_init();
}

/**
 * Helper to create a test order.
 *
 * @param array $data Order data.
 * @return \WC_Order
 */
function nsolml_create_test_order( array $data = [] ): \WC_Order {
	$order_args = wp_parse_args( $data, [
		'status'   => 'wc-completed',
		'customer' => 0,
		'date'     => current_time( 'mysql' ),
	] );

	$order = wc_create_order( $order_args );
	return $order;
}

/**
 * Helper to create a test product.
 *
 * @param array $data Product data.
 * @return \WC_Product
 */
function nsolml_create_test_product( array $data = [] ): \WC_Product {
	$product_args = wp_parse_args( $data, [
		'name'        => 'Test Product',
		'type'        => 'simple',
		'regular_price'=> '100.00',
		'stock'       => 100,
	] );

	$product = wc_create_product( $product_args );
	return $product;
}

/**
 * Helper to add an item to an order.
 *
 * @param \WC_Order $order  Order object.
 * @param \WC_Product $product Product object.
 * @param int       $quantity Quantity.
 * @return void
 */
function nsolml_add_order_item( \WC_Order $order, \WC_Product $product, int $quantity = 1 ): void {
	$order->add_product( $product, $quantity );
	$order->calculate_totals();
}

/**
 * Helper to clean up test data.
 */
function nsolml_cleanup_test_data(): void {
	global $wpdb;

	$tables = [
		'nsolml_product_costs',
		'nsolml_cost_history',
		'nsolml_expenses',
		'nsolml_expense_categories',
		'nsolml_analytics_daily',
		'nsolml_product_analytics',
		'nsolml_customer_analytics',
		'nsolml_inventory_forecasts',
		'nsolml_forecast_history',
		'nsolml_business_insights',
		'nsolml_notification_logs',
		'nsolml_whatsapp_settings',
		'nsolml_report_schedules',
		'nsolml_activity_logs',
	];

	foreach ( $tables as $table ) {
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}{$table}" );
	}
}
