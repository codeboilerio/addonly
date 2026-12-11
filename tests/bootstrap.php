<?php
/**
 * Unit test bootstrap: loads the pure-logic classes with a few WordPress functions stubbed.
 *
 * @package Addonly
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['addonly_test_filters'] = array();

function __( $text ) { return $text; }
function esc_html__( $text ) { return $text; }
function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );
	if ( isset( $GLOBALS['addonly_test_filters'][ $hook ] ) ) {
		return call_user_func_array( $GLOBALS['addonly_test_filters'][ $hook ], $args );
	}
	return $value;
}
function sanitize_text_field( $s ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) ); }
function wp_kses_post( $s ) { return strip_tags( (string) $s, '<a><strong><em><br>' ); }
function absint( $n ) { return abs( (int) $n ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c ) ? $c : null; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function get_allowed_mime_types() {
	return array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'pdf'          => 'application/pdf',
		'svg'          => 'image/svg+xml',
	);
}

require dirname( __DIR__ ) . '/includes/class-field-types.php';
require dirname( __DIR__ ) . '/includes/class-pricing.php';
require dirname( __DIR__ ) . '/includes/class-conditions.php';
require dirname( __DIR__ ) . '/includes/class-schema.php';
