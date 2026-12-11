/**
 * Addonly product page script: shows and hides fields by their conditions and keeps the running total.
 * The server re-checks and re-prices everything; this is only for the shopper's view.
 */
( function ( $ ) {
	'use strict';

	/*
	 * Add-ons extend the page by pushing objects onto window.addonlyExtensions:
	 *   price( amount, field, value, base, ctx ) returns the field's price;
	 *   value( target, ctx ) returns the value of an outside condition target ("@...").
	 * ctx: { form, values (field id => value, this group), fields (this group), qty, visible (once known) }.
	 */
	function extensions() {
		return window.addonlyExtensions || [];
	}

	function test( op, value, expected ) {
		var list = Array.isArray( value ) ? value.map( String ) : ( value === '' || value == null ? [] : [ String( value ) ] );
		var empty = list.length === 0;
		expected = String( expected == null ? '' : expected );
		switch ( op ) {
			case 'empty': return empty;
			case 'not_empty': return ! empty;
			case 'is_not': return list.indexOf( expected ) === -1;
			case 'contains':
				return expected !== '' && list.some( function ( v ) { return v.toLowerCase().indexOf( expected.toLowerCase() ) !== -1; } );
			case 'gt': return ! empty && isFinite( list[ 0 ] ) && isFinite( expected ) && parseFloat( list[ 0 ] ) > parseFloat( expected );
			case 'lt': return ! empty && isFinite( list[ 0 ] ) && isFinite( expected ) && parseFloat( list[ 0 ] ) < parseFloat( expected );
			default: return list.indexOf( expected ) !== -1;
		}
	}

	function fieldVisible( f, values, visible, ctx ) {
		var c = f.conditions || {};
		if ( ! c.enabled || ! c.rules || ! c.rules.length ) {
			return true;
		}
		var results = c.rules.map( function ( r ) {
			var v;
			if ( String( r.field ).charAt( 0 ) === '@' ) {
				v = extensions().reduce( function ( acc, e ) { return e.value ? e.value( r.field, ctx, acc ) : acc; }, '' );
			} else {
				v = visible[ r.field ] && values.hasOwnProperty( r.field ) ? values[ r.field ] : '';
			}
			return test( r.op, v, r.value );
		} );
		var met = c.match === 'any' ? results.indexOf( true ) !== -1 : results.indexOf( false ) === -1;
		return c.action === 'hide' ? ! met : met;
	}

	function visibleMap( fields, values, ctx ) {
		var visible = {};
		fields.forEach( function ( f ) { visible[ f.id ] = true; } );
		for ( var i = 0; i <= fields.length; i++ ) {
			var changed = false;
			fields.forEach( function ( f ) {
				var now = fieldVisible( f, values, visible, ctx );
				if ( now !== visible[ f.id ] ) {
					visible[ f.id ] = now;
					changed = true;
				}
			} );
			if ( ! changed ) {
				break;
			}
		}
		return visible;
	}

	function rule( type, price, base, value ) {
		price = parseFloat( price ) || 0;
		switch ( type ) {
			case 'flat': return price;
			case 'percent': return base * price / 100;
			case 'per_char': return price * String( value || '' ).replace( /\s+/g, '' ).length;
			case 'per_unit': return isFinite( value ) && value !== '' ? price * Math.max( 0, parseFloat( value ) ) : 0;
			default: return 0;
		}
	}

	function basePrice( f, value, base ) {
		if ( f.options && f.options.length ) {
			var chosen = Array.isArray( value ) ? value : ( value ? [ value ] : [] );
			return f.options.reduce( function ( sum, o ) {
				return sum + ( chosen.indexOf( o.id ) !== -1 ? rule( o.price_type, o.price, base ) : 0 );
			}, 0 );
		}
		if ( value === '' || value == null || ( Array.isArray( value ) && ! value.length ) ) {
			return 0;
		}
		return rule( f.price_type, f.price, base, value );
	}

	function fieldPrice( f, value, base, ctx ) {
		return extensions().reduce( function ( amount, e ) {
			return e.price ? ( parseFloat( e.price( amount, f, value, base, ctx ) ) || 0 ) : amount;
		}, basePrice( f, value, base ) );
	}

	function money( amount, cur ) {
		var fixed = Math.abs( amount ).toFixed( cur.decimals );
		var parts = fixed.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cur.tsep );
		var num = parts.join( cur.dsep );
		var out = cur.format.replace( '%1$s', cur.symbol ).replace( '%2$s', num ).replace( /&nbsp;/g, ' ' );
		return ( amount < 0 ? '-' : '' ) + out;
	}

	function readValue( $field, type ) {
		var $inputs = $field.find( 'input, select, textarea' );
		if ( type === 'checkbox' ) {
			return $inputs.filter( ':checked' ).map( function () { return this.value; } ).get();
		}
		if ( type === 'radio' || type === 'color_swatch' || type === 'image_swatch' ) {
			var $c = $inputs.filter( ':checked' );
			return $c.length ? $c.val() : '';
		}
		if ( type === 'file' ) {
			var el = $inputs.get( 0 );
			return el && el.files && el.files.length ? el.files[ 0 ].name : '';
		}
		return $inputs.length ? String( $inputs.val() || '' ) : '';
	}

	function init( root ) {
		var $root = $( root );
		if ( $root.data( 'addonlyReady' ) ) {
			return;
		}
		$root.data( 'addonlyReady', true );

		var cfg;
		try {
			cfg = JSON.parse( $root.find( 'script.addonly-config' ).first().text() );
		} catch ( e ) {
			return;
		}
		var $form = $root.closest( 'form' );
		var startBase = cfg.base;
		var base = cfg.base;

		if ( $root.find( 'input[type=file]' ).length ) {
			$form.attr( 'enctype', 'multipart/form-data' ).attr( 'encoding', 'multipart/form-data' );
		}

		function update() {
			var optionsTotal = 0;
			var qty = parseFloat( $form.find( 'input[name=quantity]' ).val() ) || 1;
			var once = 0;
			var storedBase = cfg.ratio > 0 ? base / cfg.ratio : base;

			cfg.groups.forEach( function ( g ) {
				var values = {};
				g.fields.forEach( function ( f ) {
					values[ f.id ] = readValue( $root.find( '.addonly-field[data-key="' + f.key + '"]' ), f.type );
				} );
				var ctx = { form: $form.get( 0 ), values: values, fields: g.fields, qty: qty };
				var visible = visibleMap( g.fields, values, ctx );
				ctx.visible = visible;
				g.fields.forEach( function ( f ) {
					var $f = $root.find( '.addonly-field[data-key="' + f.key + '"]' );
					var show = !! visible[ f.id ];
					$f.prop( 'hidden', ! show ).toggleClass( 'is-hidden', ! show );
					$f.find( 'input, select, textarea' ).prop( 'disabled', ! show );
					if ( show ) {
						var p = fieldPrice( f, values[ f.id ], storedBase, ctx ) * cfg.ratio;
						if ( f.once ) {
							once += p;
						} else {
							optionsTotal += p;
						}
					}
				} );
			} );

			var $totals = $root.find( '.addonly-totals' );
			var opt = optionsTotal * qty + once;
			if ( opt > 0 ) {
				$totals.prop( 'hidden', false );
				$totals.find( '[data-addonly-options-total]' ).text( '+' + money( opt, cfg.currency ) );
				$totals.find( '[data-addonly-grand-total]' ).text( money( base * qty + opt, cfg.currency ) );
			} else {
				$totals.prop( 'hidden', true );
			}
		}

		$form.on( 'input change', 'input, select, textarea', update );
		$form.on( 'found_variation', function ( e, variation ) {
			if ( variation && isFinite( variation.display_price ) ) {
				base = parseFloat( variation.display_price );
				update();
			}
		} );
		$form.on( 'reset_data', function () {
			base = startBase;
			update();
		} );
		update();
	}

	$( function () {
		$( '[data-addonly-form]' ).each( function () { init( this ); } );
	} );
	$( document.body ).on( 'addonly_init', function () {
		$( '[data-addonly-form]' ).each( function () { init( this ); } );
	} );
}( jQuery ) );
