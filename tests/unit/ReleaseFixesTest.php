<?php
/**
 * Expense list limit and recalculation after an update.
 *
 * @package NSOL\MarginLedger\Tests
 */

namespace NSOL\MarginLedger\Tests\Unit;

use NSOL\MarginLedger\Admin\ReportData;
use NSOL\MarginLedger\Core\Container;
use NSOL\MarginLedger\Core\Hooks;
use NSOL\MarginLedger\Sync\BackfillJob;
use PHPUnit\Framework\TestCase;

class ReleaseFixesTest extends TestCase {

	protected function setUp(): void {
		nsolml_reset_test_state();
	}

	public function test_all_expenses_are_returned_unless_limited(): void {
		for ( $i = 0; $i < 620; $i++ ) {
			$GLOBALS['wpdb']->insert( 'wp_nsolml_expenses', [ 'amount' => 1, 'currency' => 'USD', 'category' => 'rent', 'expense_date' => '2026-06-15' ] );
		}
		$data = new ReportData();
		$this->assertCount( 620, $data->expenses( '2026-01-01', '2026-12-31' ) );
		$this->assertCount( 501, $data->expenses( '2026-01-01', '2026-12-31', '', 501 ) );
	}

	public function test_update_from_1_0_0_recalculates_orders_once(): void {
		update_option( 'nsolml_caps_version', '1.0.0' );
		$hooks = new Hooks( new Container() );
		$hooks->on_admin_init();
		$hooks->on_admin_init();
		$this->assertSame( [ BackfillJob::HOOK ], $GLOBALS['test_jobs'] );
	}

	public function test_new_install_does_not_schedule_a_second_import(): void {
		( new Hooks( new Container() ) )->on_admin_init();
		$this->assertSame( [], $GLOBALS['test_jobs'] );
	}
}
