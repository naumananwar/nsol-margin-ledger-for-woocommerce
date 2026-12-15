<?php
/**
 * NSOL Margin Ledger for WooCommerce - Profit Engine Tests
 *
 * Tests for financial calculation engine.
 *
 * @package   WooCommerce_Business_Intelligence
 * @since     1.0.0
 */

namespace NSOL\MarginLedger\Tests\Unit;

use NSOL\MarginLedger\Finance\ProfitEngine;
use NSOL\MarginLedger\Database\ProductRepository;

class ProfitEngineTest extends \WP_UnitTestCase {

	/**
	 * @var ProfitEngine
	 */
	private $profit_engine;

	public function setUp(): void {
		parent::setUp();

		$product_repository = new ProductRepository();
		$this->profit_engine = new ProfitEngine( $product_repository, [] );
	}

	public function test_calculate_order_financials_returns_expected_structure(): void {
		// Create a test order.
		$order = nsolml_create_test_order( [
			'status' => 'wc-completed',
		] );

		// Add a product to the order.
		$product = nsolml_create_test_product( [
			'name'        => 'Test Product',
			'regular_price'=> '100.00',
			'stock'       => 100,
		] );

		nsolml_add_order_item( $order, $product, 2 );

		$financials = $this->profit_engine->calculate_order_financials( $order );

		$this->assertArrayHasKey( 'gross_revenue', $financials );
		$this->assertArrayHasKey( 'net_revenue', $financials );
		$this->assertArrayHasKey( 'total_products_sold', $financials );
		$this->assertArrayHasKey( 'total_cogs', $financials );
		$this->assertArrayHasKey( 'gross_profit', $financials );
		$this->assertArrayHasKey( 'operating_expenses', $financials );
		$this->assertArrayHasKey( 'net_profit', $financials );
		$this->assertArrayHasKey( 'tax_collected', $financials );
		$this->assertArrayHasKey( 'shipping_revenue', $financials );
		$this->assertArrayHasKey( 'shipping_cost', $financials );
		$this->assertArrayHasKey( 'payment_fees', $financials );
		$this->assertArrayHasKey( 'refunds', $financials );

		$this->assertSame( 2, $financials['total_products_sold'] );
	}

	public function test_calculate_margin_returns_null_for_zero_revenue(): void {
		$result = $this->profit_engine->calculate_margin( 100.0, 0.0 );
		$this->assertNull( $result );
	}

	public function test_calculate_margin_returns_correct_percentage(): void {
		$result = $this->profit_engine->calculate_margin( 50.0, 200.0 );
		$this->assertSame( 25.0, $result );
	}

	public function test_calculate_margin_returns_zero_for_zero_profit(): void {
		$result = $this->profit_engine->calculate_margin( 0.0, 100.0 );
		$this->assertSame( 0.0, $result );
	}

	public function test_calculate_range_financials_returns_empty_when_no_data(): void {
		$result = $this->profit_engine->calculate_range_financials( '2020-01-01', '2020-01-31' );

		$this->assertSame( 0.0, $result['gross_revenue'] );
		$this->assertSame( 0.0, $result['net_revenue'] );
		$this->assertSame( 0, $result['total_orders'] );
		$this->assertSame( 0.0, $result['net_profit'] );
		$this->assertSame( 0.0, $result['profit_margin'] );
	}

	public function test_get_accounting_model_returns_order_based_by_default(): void {
		$this->assertSame( 'order_based', $this->profit_engine->get_accounting_model() );
	}

	public function test_get_tax_treatment_returns_exclude_by_default(): void {
		$this->assertSame( 'exclude', $this->profit_engine->get_tax_treatment() );
	}

	public function test_get_discount_treatment_returns_revenue_reduction_by_default(): void {
		$this->assertSame( 'revenue_reduction', $this->profit_engine->get_discount_treatment() );
	}

	public function test_calculate_order_cogs_returns_zero_for_no_items(): void {
		$order = nsolml_create_test_order( [ 'status' => 'wc-completed' ] );

		$cogs = $this->profit_engine->calculate_order_cogs( $order );

		$this->assertSame( 0.0, $cogs );
	}
}
