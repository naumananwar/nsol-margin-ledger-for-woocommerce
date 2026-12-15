<?php
/**
 * NSOL Margin Ledger for WooCommerce - Product Cost Manager Tests
 *
 * Tests for product cost management.
 *
 * @package   WooCommerce_Business_Intelligence
 * @since     1.0.0
 */

namespace NSOL\MarginLedger\Tests\Unit;

use NSOL\MarginLedger\Profit\ProductCostManager;
use NSOL\MarginLedger\Database\ProductRepository;

class ProductCostManagerTest extends \WP_UnitTestCase {

	/**
	 * @var ProductCostManager
	 */
	private $cost_manager;

	public function setUp(): void {
		parent::setUp();
		$product_repository = new ProductRepository();
		$this->cost_manager = new ProductCostManager( $product_repository );
	}

	public function test_set_and_get_cost(): void {
		// Create a test product.
		$product = nsolml_create_test_product( [
			'name'        => 'Test Cost Product',
			'regular_price'=> '100.00',
		] );

		$result = $this->cost_manager->set_cost(
			$product->get_id(),
			25.00,
			'USD',
			'2026-01-01',
			null,
			'manual',
			null,
			'fixed',
			1,
			'Initial cost'
		);

		$this->assertNotFalse( $result );

		$cost = $this->cost_manager->get_cost( $product->get_id(), null, '2026-06-01' );
		$this->assertSame( 25.0, $cost );
	}

	public function test_get_cost_returns_null_for_nonexistent_product(): void {
		$cost = $this->cost_manager->get_cost( 999999, null, '2026-01-01' );
		$this->assertNull( $cost );
	}

	public function test_has_cost_returns_true_after_setting(): void {
		$product = nsolml_create_test_product( [
			'name'        => 'Test Has Cost Product',
			'regular_price'=> '100.00',
		] );

		$this->assertFalse( $this->cost_manager->has_cost( $product->get_id() ) );

		$this->cost_manager->set_cost( $product->get_id(), 10.00, 'USD', '2026-01-01' );

		$this->assertTrue( $this->cost_manager->has_cost( $product->get_id() ) );
	}

	public function test_bulk_set_costs(): void {
		$product1 = nsolml_create_test_product( [
			'name'        => 'Bulk Product 1',
			'regular_price'=> '100.00',
		] );
		$product2 = nsolml_create_test_product( [
			'name'        => 'Bulk Product 2',
			'regular_price'=> '200.00',
		] );

		$result = $this->cost_manager->bulk_set_costs( [
			[
				'product_id'   => $product1->get_id(),
				'cost'         => 15.00,
				'source'       => 'import',
			],
			[
				'product_id'   => $product2->get_id(),
				'cost'         => 30.00,
				'source'       => 'import',
			],
		], 1 );

		$this->assertSame( 2, $result['success'] );
		$this->assertSame( 0, $result['failed'] );
	}

	public function test_delete_cost(): void {
		$product = nsolml_create_test_product( [
			'name'        => 'Test Delete Cost Product',
			'regular_price'=> '100.00',
		] );

		$cost_id = $this->cost_manager->set_cost( $product->get_id(), 20.00, 'USD', '2026-01-01' );

		$this->assertNotFalse( $cost_id );

		$result = $this->cost_manager->delete_cost( $cost_id );
		$this->assertTrue( $result );

		$cost = $this->cost_manager->get_cost( $product->get_id(), null, '2026-06-01' );
		$this->assertNull( $cost );
	}

	public function test_get_products_without_cost(): void {
		// Create a product without cost.
		nsolml_create_test_product( [
			'name'        => 'No Cost Product',
			'regular_price'=> '100.00',
		] );

		$products = $this->cost_manager->get_products_without_cost( 10 );

		$this->assertNotEmpty( $products );
	}
}
