<?php
/**
 * Product cost tests, including the Product Costs form.
 *
 * @package NSOL\MarginLedger\Tests
 */

namespace NSOL\MarginLedger\Tests\Unit;

use NSOL\MarginLedger\Admin\Actions;
use NSOL\MarginLedger\Database\ProductRepository;
use NSOL\MarginLedger\Profit\ProductCostManager;
use PHPUnit\Framework\TestCase;

class ProductCostManagerTest extends TestCase {

	private ProductCostManager $costs;

	protected function setUp(): void {
		nsolml_reset_test_state();
		$this->costs = new ProductCostManager( new ProductRepository() );
	}

	private function submit( array $post ): string {
		$_POST = $post;
		try {
			( new \ReflectionMethod( Actions::class, 'save_costs' ) )->invoke( new Actions() );
		} catch ( \Test_Redirect $e ) {
			return $e->getMessage();
		}
		return '';
	}

	public function test_unknown_product_is_rejected(): void {
		$this->assertFalse( $this->costs->set_cost( 999, 10.0 ) );
		$this->assertFalse( $this->costs->correct_cost( 999, 10.0, 'USD' ) );
	}

	public function test_first_cost_applies_to_past_and_change_applies_from_today(): void {
		$this->submit( [ 'cost' => [ '5:0' => '40' ], 'original' => [ '5:0' => '' ] ] );
		$this->submit( [ 'cost' => [ '5:0' => '45' ], 'original' => [ '5:0' => '40' ] ] );
		$this->assertSame( 40.0, $this->costs->get_cost( 5, null, '2025-01-01' ) );
		$this->assertSame( 45.0, $this->costs->get_cost( 5, null, '2026-12-24' ) );
	}

	public function test_correction_replaces_past_cost(): void {
		$this->submit( [ 'cost' => [ '5:0' => '400' ], 'original' => [ '5:0' => '' ] ] );
		$url = $this->submit( [ 'cost' => [ '5:0' => '40' ], 'original' => [ '5:0' => '400' ], 'past' => [ '5:0' => '1' ] ] );
		$this->assertStringContainsString( 'costs_saved', $url );
		$this->assertSame( 40.0, $this->costs->get_cost( 5, null, '2025-01-01' ) );
		$this->assertSame( 40.0, $this->costs->get_cost( 5, null, '2026-12-24' ) );
	}

	/** Stores that already typed the right cost in 1.0.0 only need to tick the box. */
	public function test_correction_works_when_todays_cost_is_already_right(): void {
		$this->costs->set_cost( 5, 400.0, 'USD', '2000-01-01' );
		$this->costs->set_cost( 5, 40.0, 'USD', '2026-12-20' );
		$this->costs->set_cost( 6, 9.0, 'USD', '2000-01-01' );
		$this->submit( [ 'cost' => [ '5:0' => '40' ], 'original' => [ '5:0' => '40' ], 'past' => [ '5:0' => '1' ] ] );
		$this->assertSame( 40.0, $this->costs->get_cost( 5, null, '2025-01-01' ) );
		$this->assertSame( 40.0, $this->costs->get_cost( 5, null, '2026-12-24' ) );
		$this->assertSame( 9.0, $this->costs->get_cost( 6, null, '2025-01-01' ), 'Other products are untouched.' );
	}

	public function test_unchanged_cost_is_not_saved(): void {
		$url = $this->submit( [ 'cost' => [ '5:0' => '40' ], 'original' => [ '5:0' => '40' ] ] );
		$this->assertStringContainsString( 'costs_none', $url );
	}
}
