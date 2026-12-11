<?php
use Addonly\Schema;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase {

	public function test_unknown_type_and_non_arrays_are_dropped() {
		$this->assertSame( array(), Schema::sanitize_fields( 'nope' ) );
		$this->assertSame( array(), Schema::sanitize_fields( array( array( 'type' => 'rocket' ), 'x' ) ) );
	}

	public function test_text_field_is_cleaned() {
		$out = Schema::sanitize_fields(
			array(
				array(
					'id'          => 'Eng<b>',
					'type'        => 'text',
					'label'       => ' Engraving <script>x</script> ',
					'price_type'  => 'per_char',
					'price'       => '-3',
					'maxlength'   => '12',
					'description' => '<strong>Hi</strong><iframe></iframe>',
				),
			)
		);
		$f = $out[0];
		$this->assertSame( 'engb', $f['id'] );
		$this->assertSame( 'Engraving x', $f['label'] );
		$this->assertSame( 'per_char', $f['price_type'] );
		$this->assertSame( 0.0, $f['price'] );
		$this->assertSame( 12, $f['maxlength'] );
		$this->assertSame( '<strong>Hi</strong>', $f['description'] );
	}

	public function test_price_type_must_suit_the_field() {
		$out = Schema::sanitize_fields( array( array( 'id' => 'd', 'type' => 'date', 'price_type' => 'per_char', 'price' => 1 ) ) );
		$this->assertSame( 'none', $out[0]['price_type'] );
	}

	public function test_choice_field_needs_labelled_options() {
		$this->assertSame( array(), Schema::sanitize_fields( array( array( 'id' => 's', 'type' => 'select', 'options' => array( array( 'label' => '' ) ) ) ) ) );

		$out = Schema::sanitize_fields(
			array(
				array(
					'id'         => 's',
					'type'       => 'color_swatch',
					'price_type' => 'flat',
					'options'    => array(
						array( 'label' => 'Ocean', 'color' => '#1d6fe0' ),
						array( 'label' => '' ),
						array( 'id' => 'coral', 'label' => 'Coral', 'color' => 'red', 'price_type' => 'per_char', 'price' => 2 ),
					),
				),
			)
		);
		$f = $out[0];
		$this->assertSame( 'none', $f['price_type'] );
		$this->assertCount( 2, $f['options'] );
		$this->assertSame( 'o0', $f['options'][0]['id'] );
		$this->assertSame( '#1d6fe0', $f['options'][0]['color'] );
		$this->assertSame( '', $f['options'][1]['color'] );
		$this->assertSame( 'none', $f['options'][1]['price_type'] );
	}

	public function test_duplicate_ids_keep_the_first() {
		$out = Schema::sanitize_fields(
			array(
				array( 'id' => 'a', 'type' => 'text', 'label' => 'One' ),
				array( 'id' => 'a', 'type' => 'text', 'label' => 'Two' ),
			)
		);
		$this->assertCount( 1, $out );
		$this->assertSame( 'One', $out[0]['label'] );
	}

	public function test_conditions_only_point_at_other_fields_in_the_group() {
		$out = Schema::sanitize_fields(
			array(
				array( 'id' => 'a', 'type' => 'text' ),
				array(
					'id'         => 'b',
					'type'       => 'text',
					'conditions' => array(
						'enabled' => true,
						'action'  => 'nonsense',
						'rules'   => array(
							array( 'field' => 'a', 'op' => 'gt', 'value' => '2' ),
							array( 'field' => 'b', 'op' => 'is', 'value' => 'x' ),
							array( 'field' => 'ghost', 'op' => 'is', 'value' => 'x' ),
							array( 'field' => 'a', 'op' => 'evil' ),
						),
					),
				),
				array(
					'id'         => 'c',
					'type'       => 'text',
					'conditions' => array( 'enabled' => true, 'rules' => array( array( 'field' => 'ghost' ) ) ),
				),
			)
		);
		$b = $out[1]['conditions'];
		$this->assertTrue( $b['enabled'] );
		$this->assertSame( 'show', $b['action'] );
		$this->assertCount( 2, $b['rules'] );
		$this->assertSame( 'is', $b['rules'][1]['op'] );
		$this->assertFalse( $out[2]['conditions']['enabled'] );
	}

	public function test_file_types_keep_only_allowed_extensions() {
		$this->assertSame( 'png,pdf', Schema::file_types( '.PNG, pdf, exe, png' ) );
		$this->assertSame( 'jpg,jpeg,png,pdf', Schema::file_types( 'exe' ) );
	}

	public function test_file_size_is_bounded() {
		$out = Schema::sanitize_fields( array( array( 'id' => 'f', 'type' => 'file', 'file_max_mb' => '9999' ) ) );
		$this->assertSame( 512.0, $out[0]['file_max_mb'] );
	}

	public function test_outside_targets_are_kept() {
		$out = Schema::sanitize_fields(
			array(
				array(
					'id'         => 'a',
					'type'       => 'text',
					'conditions' => array( 'enabled' => true, 'rules' => array( array( 'field' => '@Attr:PA_Size<x>', 'op' => 'is', 'value' => 'l' ) ) ),
				),
			)
		);
		$this->assertTrue( $out[0]['conditions']['enabled'] );
		$this->assertSame( '@attr:pa_sizex', $out[0]['conditions']['rules'][0]['field'] );
	}
}
