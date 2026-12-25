<?php
/**
 * Profit calculation tests.
 *
 * @package NSOL\MarginLedger\Tests
 */

namespace NSOL\MarginLedger\Tests\Unit;

use NSOL\MarginLedger\Database\ProductRepository;
use NSOL\MarginLedger\Finance\ProfitEngine;
use NSOL\MarginLedger\Profit\ProductCostManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProfitEngineTest extends TestCase {

	protected function setUp(): void {
		nsolml_reset_test_state();
		( new ProductCostManager( new ProductRepository() ) )->set_cost( 5, 40.0, 'USD', '2000-01-01' );
	}

	/** One line: 100 + 20 tax, cost 40. */
	private function order( array $refunds = [], float $shipping = 0 ): \WC_Order {
		$order           = new \WC_Order();
		$order->lines    = [ 1 => new \Test_Item( 100, 20 ) ];
		$order->refunds  = $refunds;
		$order->shipping = $shipping;
		return $order;
	}

	private function calculate( \WC_Order $order, array $settings = [] ): array {
		return ( new ProfitEngine( new ProductRepository(), $settings ) )->calculate_order_financials( $order );
	}

	public function test_normal_order(): void {
		$r = $this->calculate( $this->order( [], 10 ) );
		$this->assertSame( 110.0, $r['net_revenue'] );
		$this->assertSame( 40.0, $r['total_cogs'] );
		$this->assertSame( 70.0, $r['net_profit'] );
		$this->assertSame( 20.0, $r['tax_collected'] );
	}

	public function test_missing_cost_is_flagged(): void {
		$order        = new \WC_Order();
		$order->lines = [ 1 => new \Test_Item( 100, 0, 1, 6 ) ];
		$this->assertFalse( $this->calculate( $order )['cost_complete'] );
	}

	public function test_full_refund_with_lines(): void {
		$r = $this->calculate( $this->order( [ new \Test_Refund( 120, [ 1 => [ 1, 100, 20 ] ] ) ] ) );
		$this->assertSame( 0.0, $r['net_revenue'] );
		$this->assertSame( 0.0, $r['net_profit'] );
	}

	public static function settings(): array {
		return [
			'defaults'              => [ [] ],
			'tax included'          => [ [ 'tax_treatment' => 'include' ] ],
			'shipping pass-through' => [ [ 'shipping_treatment' => 'pass_through' ] ],
			'discount as expense'   => [ [ 'discount_treatment' => 'expense' ] ],
		];
	}

	/** The 1.0.0 bug: status changed to Refunded = refund without lines or tax. */
	#[DataProvider( 'settings' )]
	public function test_status_changed_to_refunded( array $settings ): void {
		$order           = $this->order( [], 10 );
		$order->lines[1] = new \Test_Item( 100, 20, 1, 5, 125.0 ); // 25 discount.
		$order->refunds  = [ new \Test_Refund( 130 ) ];
		$r               = $this->calculate( $order, $settings );

		$this->assertSame( 0.0, $r['net_profit'] );
		$this->assertSame( 0.0, $r['total_cogs'] );
		$this->assertSame( 0.0, $r['tax_collected'] );
		$this->assertSame( 0, $r['total_products_sold'] );
		$this->assertSame( $r['items'][0]['revenue'], $r['items'][0]['refunds'] );
	}

	public function test_status_refund_keeps_cost_when_goods_are_not_returned(): void {
		$r = $this->calculate( $this->order( [ new \Test_Refund( 120 ) ] ), [ 'refund_cogs_treatment' => 'keep' ] );
		$this->assertSame( 0.0, $r['net_revenue'] );
		$this->assertSame( -40.0, $r['net_profit'] );
	}

	public function test_line_refund_without_quantity_keeps_cost(): void {
		$r = $this->calculate( $this->order( [ new \Test_Refund( 120, [ 1 => [ 0, 100, 20 ] ] ) ] ) );
		$this->assertSame( 40.0, $r['total_cogs'] );
	}

	public function test_line_refund_followed_by_status_change(): void {
		$order        = new \WC_Order();
		$order->lines = [ 1 => new \Test_Item( 100, 20 ), 2 => new \Test_Item( 50, 10 ) ];
		// Line 1 refunded but not returned, then the rest refunded by status change.
		$order->refunds = [ new \Test_Refund( 120, [ 1 => [ 0, 100, 20 ] ] ), new \Test_Refund( 60 ) ];
		$r              = $this->calculate( $order );
		$this->assertSame( 0.0, $r['net_revenue'] );
		$this->assertSame( 40.0, $r['total_cogs'] );
	}

	public function test_partial_amount_only_refund_is_unchanged(): void {
		$r = $this->calculate( $this->order( [ new \Test_Refund( 30 ) ] ) );
		$this->assertSame( 70.0, $r['net_revenue'] );
		$this->assertSame( 40.0, $r['total_cogs'] );
		$this->assertSame( 20.0, $r['tax_collected'] );
	}

	public function test_margin(): void {
		$engine = new ProfitEngine( new ProductRepository() );
		$this->assertSame( 25.0, $engine->calculate_margin( 50.0, 200.0 ) );
		$this->assertNull( $engine->calculate_margin( 100.0, 0.0 ) );
	}
}
