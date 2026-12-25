<?php
/**
 * Test bootstrap: runs without WordPress, WooCommerce or a real database.
 *
 * WordPress and WooCommerce are replaced by the small stand-ins below, and
 * $wpdb by an in-memory SQLite database, so tests can never touch a store.
 *
 * @package NSOL\MarginLedger\Tests
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'ARRAY_N', 'ARRAY_N' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'NSOLML_VERSION', '1.0.1' );

spl_autoload_register(
	static function ( $name ) {
		$prefix = 'NSOL\\MarginLedger\\';
		if ( str_starts_with( $name, $prefix ) ) {
			$file = dirname( __DIR__ ) . '/includes/' . str_replace( '\\', '/', substr( $name, strlen( $prefix ) ) ) . '.php';
			if ( is_file( $file ) ) {
				require_once $file;
			}
		}
	}
);

/** Minimal $wpdb on in-memory SQLite. */
class wpdb {
	public string $prefix = 'wp_';
	public int $insert_id = 0;
	public PDO $pdo;

	public function __construct() {
		$this->pdo = new PDO( 'sqlite::memory:', null, null, [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ] );
		$this->pdo->exec( 'CREATE TABLE wp_nsolml_product_costs (id INTEGER PRIMARY KEY, product_id INT, variation_id INT, cost_type TEXT, cost_amount REAL, currency TEXT, effective_from TEXT, effective_to TEXT, source TEXT, created_at TEXT, updated_at TEXT)' );
		$this->pdo->exec( 'CREATE TABLE wp_nsolml_cost_history (id INTEGER PRIMARY KEY, product_id INT, variation_id INT, old_cost REAL, new_cost REAL, changed_at TEXT, changed_by INT, reason TEXT)' );
		$this->pdo->exec( 'CREATE TABLE wp_nsolml_expenses (id INTEGER PRIMARY KEY, amount REAL, currency TEXT, category TEXT, description TEXT, expense_date TEXT, order_id INT, is_recurring INT)' );
	}

	public function prepare( string $sql, ...$args ): string {
		return preg_replace_callback(
			'/%[isdf]/',
			function ( $m ) use ( &$args ) {
				$value = array_shift( $args );
				return match ( $m[0] ) {
					'%i' => '"' . $value . '"',
					'%d' => (string) (int) $value,
					'%f' => (string) (float) $value,
					default => $this->pdo->quote( (string) $value ),
				};
			},
			$sql
		);
	}

	public function query( string $sql ) {
		return $this->pdo->exec( $sql );
	}

	public function get_results( string $sql ): array {
		return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_OBJ );
	}

	public function get_row( string $sql ) {
		return $this->pdo->query( $sql )->fetch( PDO::FETCH_OBJ ) ?: null;
	}

	public function get_var( string $sql ) {
		$value = $this->pdo->query( $sql )->fetchColumn();
		return false === $value ? null : $value;
	}

	public function insert( string $table, array $data ) {
		$this->pdo->prepare( "INSERT INTO $table (" . implode( ',', array_keys( $data ) ) . ') VALUES (' . implode( ',', array_fill( 0, count( $data ), '?' ) ) . ')' )->execute( array_values( $data ) );
		$this->insert_id = (int) $this->pdo->lastInsertId();
		return 1;
	}

	public function update( string $table, array $data, array $where ) {
		$set = implode( ',', array_map( static fn( $k ) => "$k = ?", array_keys( $data ) ) );
		$by  = implode( ' AND ', array_map( static fn( $k ) => "$k = ?", array_keys( $where ) ) );
		$run = $this->pdo->prepare( "UPDATE $table SET $set WHERE $by" );
		$run->execute( array_merge( array_values( $data ), array_values( $where ) ) );
		return $run->rowCount();
	}
}

/** Thrown instead of redirecting. */
class Test_Redirect extends Exception {}

/** Order line or refund line. */
class Test_Item {
	public function __construct( public float $total, public float $tax = 0, public int $qty = 1, public int $product = 5, public ?float $subtotal = null ) {}
	public function get_quantity() { return $this->qty; }
	public function get_total() { return $this->total; }
	public function get_total_tax() { return $this->tax; }
	public function get_subtotal() { return $this->subtotal ?? $this->total; }
	public function get_subtotal_tax() { return $this->tax; }
	public function get_product_id() { return $this->product; }
	public function get_variation_id() { return 0; }
}

class Test_Date {
	public function date( $format ) { return '2026-06-15'; }
}

/** A refund: amounts are negative, as in WooCommerce. $lines: order item ID => [qty, total, tax]. */
class Test_Refund {
	public function __construct( public float $amount, public array $lines = [], public float $shipping = 0 ) {}
	public function get_total() { return -$this->amount; }
	public function get_total_tax() { return -array_sum( array_column( $this->lines, 2 ) ); }
	public function get_items( $types ) {
		$items = array_map( static fn( $l ) => new Test_Item( -$l[1], -$l[2], -$l[0] ), $this->lines );
		if ( $this->shipping ) {
			$items[] = new Test_Item( -$this->shipping );
		}
		return $items;
	}
}

class WC_Product {
	public function __construct( private int $id ) {}
	public function get_id() { return $this->id; }
}

class WC_Order {
	public array $lines     = [];
	public array $refunds   = [];
	public float $shipping  = 0;
	public function get_id() { return 1; }
	public function get_date_created() { return new Test_Date(); }
	public function get_currency() { return 'USD'; }
	public function get_items( $type ) { return 'line_item' === $type ? $this->lines : []; }
	public function get_refunds() { return $this->refunds; }
	public function get_shipping_total() { return $this->shipping; }
	public function get_shipping_tax() { return 0; }
	public function get_total_tax() { return array_sum( array_map( static fn( $i ) => $i->tax, $this->lines ) ); }
	public function get_total() { return $this->shipping + $this->get_total_tax() + array_sum( array_map( static fn( $i ) => $i->total, $this->lines ) ); }
	private function refunded( int $id, int $field ) { return array_sum( array_map( static fn( $r ) => $r->lines[ $id ][ $field ] ?? 0, $this->refunds ) ); }
	public function get_qty_refunded_for_item( $id ) { return -$this->refunded( $id, 0 ); }
	public function get_total_refunded_for_item( $id ) { return $this->refunded( $id, 1 ); }
	public function get_tax_refunded_for_item( $id, $rate ) { return $this->refunded( $id, 2 ); }
	public function get_taxes() { return [ new class() { public function get_rate_id() { return 1; } } ]; }
	public function get_total_tax_refunded() { return -array_sum( array_map( static fn( $r ) => $r->get_total_tax(), $this->refunds ) ); }
	public function get_total_shipping_refunded() { return array_sum( array_map( static fn( $r ) => $r->shipping, $this->refunds ) ); }
	public function get_meta( $key, $single = true ) { return ''; }
	public function get_payment_method() { return 'cod'; }
}

// ── WordPress / WooCommerce functions ───────────────────────────────────────
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook, ...$args ) { $GLOBALS['test_actions'][] = [ $hook, $args ]; }
function get_option( $name, $default = false ) { return $GLOBALS['test_options'][ $name ] ?? $default; }
function update_option( $name, $value ) { $GLOBALS['test_options'][ $name ] = $value; return true; }
function delete_option( $name ) { unset( $GLOBALS['test_options'][ $name ] ); return true; }
function current_user_can( $cap ) { return false; }
function get_current_user_id() { return 1; }
function get_role( $role ) { return null; }
function current_time( $format ) { return 'mysql' === $format ? '2026-12-24 10:00:00' : '2026-12-24'; }
function wp_date( $format ) { return '2026-12-24'; }
function __( $text ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return $value; }
function sanitize_text_field( $value ) { return trim( (string) $value ); }
function sanitize_key( $value ) { return strtolower( (string) $value ); }
function map_deep( $value, $callback ) { return is_array( $value ) ? array_map( static fn( $v ) => map_deep( $v, $callback ), $value ) : $callback( $value ); }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $args, $url = '' ) { return $url . '?' . http_build_query( $args ); }
function wp_safe_redirect( $url ) { throw new Test_Redirect( $url ); }
function get_woocommerce_currency() { return 'USD'; }
function wc_format_decimal( $value ) { return $value; }
function wc_get_product( $id ) { return $id > 0 && $id < 900 ? new WC_Product( $id ) : false; }
function as_unschedule_all_actions( ...$args ) {}
function as_schedule_single_action( $time, $hook, $args = [], $group = '' ) { $GLOBALS['test_jobs'][] = $hook; }
function nsolml() {
	return new class() {
		public function container() { return $this; }
		public function get( $name ) { return new $name( new NSOL\MarginLedger\Database\ProductRepository() ); }
	};
}

/** Fresh database and state for every test. */
function nsolml_reset_test_state(): void {
	$GLOBALS['wpdb']         = new wpdb();
	$GLOBALS['test_options'] = [];
	$GLOBALS['test_actions'] = [];
	$GLOBALS['test_jobs']    = [];
	$_POST                   = [];
}
nsolml_reset_test_state();
