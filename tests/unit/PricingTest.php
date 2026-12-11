<?php
use Addonly\Pricing;
use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase {

	protected function tearDown(): void {
		$GLOBALS['addonly_test_filters'] = array();
	}

	public function test_rule_types() {
		$this->assertSame( 2.5, Pricing::rule( 'flat', '2.5', 40 ) );
		$this->assertSame( 4.0, Pricing::rule( 'percent', 10, 40 ) );
		$this->assertSame( 0.0, Pricing::rule( 'none', 9, 40 ) );
		$this->assertSame( 0.0, Pricing::rule( 'unknown', 9, 40 ) );
	}

	public function test_per_char_ignores_spaces_and_counts_multibyte() {
		$this->assertSame( 5.0, Pricing::rule( 'per_char', 0.5, 0, 'HELLO  WORLD' ) );
		$this->assertSame( 1.5, Pricing::rule( 'per_char', 0.5, 0, 'äöü' ) );
	}

	public function test_per_unit_needs_a_non_negative_number() {
		$this->assertSame( 3.0, Pricing::rule( 'per_unit', 1, 0, '3' ) );
		$this->assertSame( 0.0, Pricing::rule( 'per_unit', 1, 0, '-4' ) );
		$this->assertSame( 0.0, Pricing::rule( 'per_unit', 1, 0, 'abc' ) );
	}

	public function test_choice_field_adds_each_chosen_option() {
		$field = array(
			'type'    => 'checkbox',
			'options' => array(
				array( 'id' => 'a', 'price_type' => 'flat', 'price' => 3 ),
				array( 'id' => 'b', 'price_type' => 'percent', 'price' => 10 ),
				array( 'id' => 'c', 'price_type' => 'flat', 'price' => 99 ),
			),
		);
		$this->assertSame( 5.0, Pricing::field( $field, array( 'a', 'b' ), 20 ) );
		$this->assertSame( 0.0, Pricing::field( $field, array(), 20 ) );
	}

	public function test_single_choice_value_is_a_string() {
		$field = array(
			'type'    => 'select',
			'options' => array( array( 'id' => 'p', 'price_type' => 'percent', 'price' => 10 ) ),
		);
		$this->assertSame( 2.5, Pricing::field( $field, 'p', 25 ) );
		$this->assertSame( 0.0, Pricing::field( $field, '', 25 ) );
	}

	public function test_empty_input_costs_nothing() {
		$field = array( 'type' => 'text', 'price_type' => 'flat', 'price' => 5 );
		$this->assertSame( 0.0, Pricing::field( $field, '   ', 10 ) );
		$this->assertSame( 5.0, Pricing::field( $field, 'x', 10 ) );
	}

	public function test_price_filter_runs() {
		$GLOBALS['addonly_test_filters']['addonly_field_price'] = static function ( $amount ) {
			return $amount * 2;
		};
		$this->assertSame( 10.0, Pricing::field( array( 'type' => 'text', 'price_type' => 'flat', 'price' => 5 ), 'x', 0 ) );
	}

	public function test_totals_split_once_per_line() {
		$t = Pricing::totals(
			array(
				array( 'price' => 2, 'once' => false ),
				array( 'price' => 5, 'once' => true ),
				array( 'price' => 1.25 ),
			)
		);
		$this->assertSame( array( 'each' => 3.25, 'once' => 5.0 ), $t );
	}
}
