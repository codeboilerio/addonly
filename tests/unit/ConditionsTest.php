<?php
use Addonly\Conditions;
use PHPUnit\Framework\TestCase;

final class ConditionsTest extends TestCase {

	private function field( $id, $rules = array(), $action = 'show', $match = 'all' ) {
		return array(
			'id'         => $id,
			'conditions' => array(
				'enabled' => ! empty( $rules ),
				'action'  => $action,
				'match'   => $match,
				'rules'   => $rules,
			),
		);
	}

	public function test_operators() {
		$this->assertTrue( Conditions::test( 'is', 'gift', 'gift' ) );
		$this->assertTrue( Conditions::test( 'is', array( 'a', 'gift' ), 'gift' ) );
		$this->assertTrue( Conditions::test( 'is_not', 'x', 'gift' ) );
		$this->assertTrue( Conditions::test( 'empty', '', '' ) );
		$this->assertTrue( Conditions::test( 'empty', array(), '' ) );
		$this->assertTrue( Conditions::test( 'not_empty', 'a', '' ) );
		$this->assertTrue( Conditions::test( 'contains', 'Hello World', 'world' ) );
		$this->assertFalse( Conditions::test( 'contains', 'Hello', '' ) );
		$this->assertTrue( Conditions::test( 'gt', '3', '2' ) );
		$this->assertFalse( Conditions::test( 'gt', '', '2' ) );
		$this->assertFalse( Conditions::test( 'gt', 'abc', '2' ) );
		$this->assertTrue( Conditions::test( 'lt', '1.5', '2' ) );
	}

	public function test_show_when_matched() {
		$fields = array(
			$this->field( 'extras' ),
			$this->field( 'msg', array( array( 'field' => 'extras', 'op' => 'is', 'value' => 'gift' ) ) ),
		);
		$this->assertArrayHasKey( 'msg', Conditions::visible( $fields, array( 'extras' => array( 'gift' ) ) ) );
		$this->assertArrayNotHasKey( 'msg', Conditions::visible( $fields, array( 'extras' => array() ) ) );
	}

	public function test_hide_action_and_any_match() {
		$f = $this->field(
			'x',
			array(
				array( 'field' => 'a', 'op' => 'is', 'value' => '1' ),
				array( 'field' => 'b', 'op' => 'is', 'value' => '1' ),
			),
			'hide',
			'any'
		);
		$fields = array( $this->field( 'a' ), $this->field( 'b' ), $f );
		$this->assertArrayNotHasKey( 'x', Conditions::visible( $fields, array( 'a' => '0', 'b' => '1' ) ) );
		$this->assertArrayHasKey( 'x', Conditions::visible( $fields, array( 'a' => '0', 'b' => '0' ) ) );
	}

	public function test_a_hidden_field_counts_as_empty_down_the_chain() {
		$fields = array(
			$this->field( 'a' ),
			$this->field( 'b', array( array( 'field' => 'a', 'op' => 'is', 'value' => 'yes' ) ) ),
			$this->field( 'c', array( array( 'field' => 'b', 'op' => 'not_empty', 'value' => '' ) ) ),
		);
		$visible = Conditions::visible( $fields, array( 'a' => 'no', 'b' => 'left over', 'c' => '' ) );
		$this->assertSame( array( 'a' ), array_keys( $visible ) );
	}

	public function test_rules_pointing_forwards_settle() {
		$fields = array(
			$this->field( 'late', array( array( 'field' => 'first', 'op' => 'gt', 'value' => '2' ) ) ),
			$this->field( 'first' ),
		);
		$this->assertArrayHasKey( 'late', Conditions::visible( $fields, array( 'first' => '3' ) ) );
	}

	public function test_outside_targets_ask_the_filter() {
		$GLOBALS['addonly_test_filters']['addonly_condition_value'] = static function ( $value, $target ) {
			return '@attr:pa_size' === $target ? 'large' : $value;
		};
		$fields = array( $this->field( 'x', array( array( 'field' => '@attr:pa_size', 'op' => 'is', 'value' => 'large' ) ) ) );
		$this->assertArrayHasKey( 'x', Conditions::visible( $fields, array() ) );
		$GLOBALS['addonly_test_filters'] = array();
		$this->assertArrayNotHasKey( 'x', Conditions::visible( $fields, array() ) );
	}
}
