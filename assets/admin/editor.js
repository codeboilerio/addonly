/**
 * Addonly group editor: builds the field list from the hidden JSON input and writes it back on every change.
 * Plain DOM, no build step. Text inputs update state without re-rendering, so focus is never lost while typing.
 */
( function () {
	'use strict';

	var cfg = window.addonlyEditor;
	var input = document.getElementById( 'addonly-fields-json' );
	var root = document.getElementById( 'addonly-builder' );
	if ( ! cfg || ! input || ! root ) {
		return;
	}
	var t = cfg.i18n;
	var fields;
	try {
		fields = JSON.parse( input.value || '[]' );
	} catch ( e ) {
		fields = [];
	}
	if ( ! Array.isArray( fields ) ) {
		fields = [];
	}
	var open = {};
	var objKeys = new WeakMap();
	var keySeq = 0;

	/* A stable key per state object and property, so focus can be put back after a redraw. */
	function focusKey( obj, key ) {
		if ( ! objKeys.has( obj ) ) {
			keySeq++;
			objKeys.set( obj, 'k' + keySeq );
		}
		return objKeys.get( obj ) + ':' + key;
	}

	function money( v ) {
		var n = parseFloat( v ) || 0;
		return cfg.currency + n.toFixed( cfg.decimals === undefined ? 2 : cfg.decimals );
	}

	/*
	 * Add-ons extend the editor by pushing objects onto window.addonlyEditorAddons:
	 *   panel( field, api ) returns { title, kids, after } (or null) to add a section to a field's panel;
	 *     after: 'price' puts it below the Price section instead of above it;
	 *   targets( field, api ) returns outside condition targets: [ { id: '@…', label, options: [ { id, label } ] } ];
	 *   summary( field, api ) returns the price summary shown on the field's row, or null for the default.
	 * Price types listed in addonlyEditor.noAmountPriceTypes hide the amount input.
	 * api: { el, textField, selectField, checkField, section, save, render, fields, t, cfg }.
	 */
	function addons() {
		return window.addonlyEditorAddons || [];
	}

	function api() {
		return { el: el, textField: textField, selectField: selectField, checkField: checkField, section: section, save: save, render: render, fields: function () { return fields; }, t: t, cfg: cfg };
	}

	function uid( prefix ) {
		return prefix + Math.random().toString( 36 ).slice( 2, 8 );
	}

	var saved = null; // Fields as last loaded or submitted, to warn before leaving with changes.

	function save() {
		input.value = JSON.stringify( fields );
	}

	function el( tag, attrs, children ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( v === null || v === undefined || v === false ) {
				return;
			}
			if ( k === 'text' ) {
				n.textContent = v;
			} else if ( k === 'on' ) {
				Object.keys( v ).forEach( function ( ev ) { n.addEventListener( ev, v[ ev ] ); } );
			} else if ( k === 'class' ) {
				n.className = v;
			} else if ( v === true ) {
				n.setAttribute( k, '' );
			} else {
				n.setAttribute( k, v );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
			}
		} );
		return n;
	}

	function icon( name ) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'class', 'cb-i' );
		svg.setAttribute( 'aria-hidden', 'true' );
		var use = document.createElementNS( ns, 'use' );
		use.setAttribute( 'href', cfg.icons + '#' + name );
		svg.appendChild( use );
		return svg;
	}

	function iconBtn( name, label, onClick, extra ) {
		return el( 'button', { type: 'button', class: 'cb-btn cb-btn--ghost cb-btn--icon cb-btn--sm ' + ( extra || '' ), 'aria-label': label, title: label, on: { click: onClick } }, [ icon( name ) ] );
	}

	function typeOf( f ) {
		return cfg.types[ f.type ] || { label: f.type, kind: 'input', pricing: [ 'none' ] };
	}

	function isChoice( f ) {
		return typeOf( f ).kind === 'choice';
	}

	function newField( type ) {
		var f = {
			id: uid( 'f' ),
			type: type,
			label: '',
			description: '',
			required: false,
			placeholder: '',
			default: '',
			min: '',
			max: '',
			step: '',
			maxlength: '',
			price_type: 'none',
			price: 0,
			price_once: false,
			file_types: 'jpg,jpeg,png,pdf',
			file_max_mb: 5,
			options: [],
			conditions: { enabled: false, action: 'show', match: 'all', rules: [] }
		};
		if ( cfg.types[ type ] && cfg.types[ type ].kind === 'choice' ) {
			f.options = [ newOption(), newOption() ];
		}
		return f;
	}

	function newOption() {
		return { id: uid( 'o' ), label: '', price_type: 'none', price: 0, color: '', image_id: 0, image_url: '', default: false };
	}

	/* ---------- inputs bound to state ---------- */

	function textField( obj, key, label, opts ) {
		opts = opts || {};
		var id = uid( 'af-' );
		var attrs = { class: 'cb-input', id: id, 'data-fk': focusKey( obj, key ), type: opts.type || 'text', value: obj[ key ] === undefined || obj[ key ] === null ? '' : obj[ key ], placeholder: opts.placeholder || null, step: opts.step || null, min: opts.min, inputmode: opts.inputmode || null };
		var inp = opts.multiline ? el( 'textarea', { class: 'cb-textarea', id: id, rows: '2', 'data-fk': focusKey( obj, key ) } ) : el( 'input', attrs );
		if ( opts.multiline ) {
			inp.value = obj[ key ] || '';
		}
		inp.addEventListener( 'input', function () {
			obj[ key ] = inp.value;
			save();
			if ( opts.onInput ) {
				opts.onInput( inp.value, inp );
			}
		} );
		var kids = [ el( 'label', { class: 'cb-label', for: id, text: label } ), inp ];
		if ( opts.hint ) {
			kids.push( el( 'span', { class: 'cb-hint', text: opts.hint } ) );
		}
		return el( 'div', { class: 'cb-field' }, kids );
	}

	function checkField( obj, key, label, onChange ) {
		var inp = el( 'input', { type: 'checkbox', checked: !! obj[ key ], 'data-fk': focusKey( obj, key ) } );
		inp.addEventListener( 'change', function () {
			obj[ key ] = inp.checked;
			save();
			if ( onChange ) {
				onChange();
			}
		} );
		return el( 'label', { class: 'cb-check' }, [ inp, el( 'span', { text: label } ) ] );
	}

	function selectField( obj, key, label, choices, onChange, bare ) {
		var id = uid( 'af-' );
		var sel = el( 'select', { class: 'cb-native-select', id: id, 'data-fk': focusKey( obj, key ), 'aria-label': bare ? label : null } );
		choices.forEach( function ( c ) {
			var o = el( 'option', { value: c[ 0 ], text: c[ 1 ] } );
			if ( String( obj[ key ] ) === String( c[ 0 ] ) ) {
				o.selected = true;
			}
			sel.appendChild( o );
		} );
		sel.addEventListener( 'change', function () {
			obj[ key ] = sel.value;
			save();
			if ( onChange ) {
				onChange();
			}
		} );
		if ( bare ) {
			return sel;
		}
		return el( 'div', { class: 'cb-field' }, [ el( 'label', { class: 'cb-label', for: id, text: label } ), sel ] );
	}

	/* ---------- summaries ---------- */

	function priceSummary( f ) {
		var custom = null;
		addons().forEach( function ( a ) {
			if ( null === custom && a.summary ) {
				custom = a.summary( f, api() );
			}
		} );
		if ( typeof custom === 'string' ) {
			return custom;
		}
		if ( isChoice( f ) ) {
			var priced = ( f.options || [] ).filter( function ( o ) { return o.price_type !== 'none' && parseFloat( o.price ) > 0; } ).length;
			if ( ! priced ) {
				return '';
			}
			return ( priced === 1 ? t.pricedChoice : t.pricedChoices ).replace( '%d', priced );
		}
		if ( ! f.price_type || f.price_type === 'none' || ! ( parseFloat( f.price ) > 0 ) ) {
			return '';
		}
		var amount = f.price_type === 'percent' ? parseFloat( f.price ) + '%' : money( f.price );
		var unit = f.price_type === 'per_char' || f.price_type === 'per_unit' ? ' · ' + t.priceTypes[ f.price_type ].toLowerCase() : '';
		return '+' + amount + unit + ( f.price_once ? ' · ' + t.oncePerLine : '' );
	}

	/* ---------- rendering ---------- */

	function render() {
		save();
		var active = document.activeElement;
		var restore = active && root.contains( active ) ? active.getAttribute( 'data-fk' ) : null;
		root.textContent = '';
		var list = el( 'ol', { class: 'addonly-list', 'aria-label': t.options } );
		if ( ! fields.length ) {
			root.appendChild( el( 'div', { class: 'cb-empty addonly-empty' }, [ el( 'p', { text: t.noFields } ) ] ) );
		}
		fields.forEach( function ( f, i ) {
			list.appendChild( renderRow( f, i ) );
		} );
		if ( fields.length ) {
			root.appendChild( list );
		}
		root.appendChild( renderAddBar() );
		if ( restore ) {
			var again = root.querySelector( '[data-fk="' + restore + '"]' );
			if ( again ) {
				again.focus();
			}
		}
	}

	function renderAddBar() {
		var choices = Object.keys( cfg.types ).map( function ( k ) { return [ k, cfg.types[ k ].label ]; } );
		var holder = { type: choices[ 0 ][ 0 ] };
		var sel = selectField( holder, 'type', t.addField, choices, null, true );
		var btn = el( 'button', { type: 'button', class: 'cb-btn cb-btn--secondary', on: { click: function () {
			var f = newField( holder.type );
			fields.push( f );
			open[ f.id ] = true;
			render();
			var target = root.querySelector( '[data-id="' + f.id + '"] input.cb-input' );
			if ( target ) {
				target.focus();
			}
		} } }, [ icon( 'cb-plus' ), t.addField ] );
		return el( 'div', { class: 'addonly-addbar' }, [ sel, btn ] );
	}

	function move( i, dir ) {
		var j = i + dir;
		if ( j < 0 || j >= fields.length ) {
			return;
		}
		var tmp = fields[ i ];
		fields[ i ] = fields[ j ];
		fields[ j ] = tmp;
		render();
		var b = root.querySelector( '[data-id="' + tmp.id + '"] .addonly-row__head button' );
		if ( b ) {
			b.focus();
		}
	}

	function renderRow( f, i ) {
		var isOpen = !! open[ f.id ];
		var title = el( 'span', { class: 'addonly-row__title', text: f.label || t.untitled } );
		var chips = el( 'span', { class: 'addonly-row__chips' }, [
			el( 'span', { class: 'cb-chip cb-chip--muted', text: typeOf( f ).label } ),
			f.required ? el( 'span', { class: 'cb-chip cb-chip--info', text: t.required } ) : null,
			f.conditions && f.conditions.enabled ? el( 'span', { class: 'cb-chip cb-chip--muted', text: t.conditions } ) : null
		] );
		var price = el( 'span', { class: 'addonly-row__price cb-num', text: priceSummary( f ) } );
		var toggle = el( 'button', { type: 'button', class: 'addonly-row__toggle', 'aria-expanded': isOpen ? 'true' : 'false', 'aria-controls': 'addonly-panel-' + f.id, on: { click: function () {
			open[ f.id ] = ! open[ f.id ];
			render();
			var again = root.querySelector( '[data-id="' + f.id + '"] .addonly-row__toggle' );
			if ( again ) {
				again.focus();
			}
		} } }, [ icon( 'cb-chevron-down' ), title, chips ] );

		var actions = el( 'span', { class: 'addonly-row__actions' }, [
			iconBtn( 'cb-chevron-down', t.moveUp, function () { move( i, -1 ); }, 'addonly-up' + ( i === 0 ? ' is-disabled' : '' ) ),
			iconBtn( 'cb-chevron-down', t.moveDown, function () { move( i, 1 ); }, i === fields.length - 1 ? 'is-disabled' : '' ),
			iconBtn( 'cb-copy', t.duplicate, function () {
				var copy = JSON.parse( JSON.stringify( f ) );
				copy.id = uid( 'f' );
				copy.label = ( f.label || '' ) + ( f.label ? ' (' + t.copy + ')' : '' );
				( copy.options || [] ).forEach( function ( o ) { o.id = uid( 'o' ); } );
				fields.splice( i + 1, 0, copy );
				open[ copy.id ] = true;
				render();
			} ),
			iconBtn( 'cb-trash', t.delete, function () {
				// eslint-disable-next-line no-alert
				if ( window.confirm( t.confirmDelete ) ) {
					fields.splice( i, 1 );
					fields.forEach( function ( other ) {
						if ( other.conditions && other.conditions.rules ) {
							other.conditions.rules = other.conditions.rules.filter( function ( r ) { return r.field !== f.id; } );
						}
					} );
					render();
				}
			} )
		] );

		var head = el( 'div', { class: 'addonly-row__head' }, [ toggle, price, actions ] );
		var li = el( 'li', { class: 'addonly-row' + ( isOpen ? ' is-open' : '' ), 'data-id': f.id }, [ head ] );
		if ( isOpen ) {
			li.appendChild( renderPanel( f, title ) );
		}
		return li;
	}

	function section( heading, kids ) {
		return el( 'section', { class: 'addonly-sec' }, [ el( 'h4', { class: 'addonly-sec__title', text: heading } ) ].concat( kids ) );
	}

	function renderPanel( f, titleEl ) {
		var type = typeOf( f );
		var panel = el( 'div', { class: 'addonly-panel', id: 'addonly-panel-' + f.id } );

		var basics = [
			textField( f, 'label', t.label, { onInput: function ( v ) { titleEl.textContent = v || t.untitled; } } ),
			textField( f, 'description', t.description, { multiline: true, hint: t.descriptionTip } )
		];
		if ( type.kind !== 'display' ) {
			basics.push( checkField( f, 'required', t.required, function () { render(); } ) );
		}
		panel.appendChild( section( f.type === 'heading' ? t.label : typeOf( f ).label, basics ) );

		if ( type.kind === 'input' ) {
			var extra = [];
			if ( f.type === 'text' || f.type === 'textarea' ) {
				extra.push( el( 'div', { class: 'cb-fields-2' }, [ textField( f, 'placeholder', t.placeholder ), textField( f, 'maxlength', t.maxlength, { type: 'number', min: '0', inputmode: 'numeric' } ) ] ) );
				extra.push( textField( f, 'default', t.default ) );
			} else if ( f.type === 'number' ) {
				extra.push( el( 'div', { class: 'addonly-grid-3' }, [ textField( f, 'min', t.min, { type: 'number', step: 'any' } ), textField( f, 'max', t.max, { type: 'number', step: 'any' } ), textField( f, 'step', t.step, { type: 'number', step: 'any' } ) ] ) );
				extra.push( el( 'div', { class: 'cb-fields-2' }, [ textField( f, 'placeholder', t.placeholder ), textField( f, 'default', t.default, { type: 'number', step: 'any' } ) ] ) );
			} else if ( f.type === 'file' ) {
				extra.push( el( 'div', { class: 'cb-fields-2' }, [ textField( f, 'file_types', t.fileTypes, { hint: t.fileTypesTip } ), textField( f, 'file_max_mb', t.fileMax, { type: 'number', step: '0.1', min: '0.1' } ) ] ) );
			}
			if ( extra.length ) {
				panel.appendChild( section( t.settings, extra ) );
			}
		}

		if ( type.kind === 'choice' ) {
			panel.appendChild( section( t.options, [ renderOptions( f ) ] ) );
		}

		var afterPrice = [];
		addons().forEach( function ( a ) {
			var extra = a.panel ? a.panel( f, api() ) : null;
			if ( extra && extra.kids && extra.kids.length ) {
				( extra.after === 'price' ? afterPrice : [] ).push( extra );
				if ( extra.after !== 'price' ) {
					panel.appendChild( section( extra.title, extra.kids ) );
				}
			}
		} );

		if ( type.kind !== 'display' ) {
			var priceKids = [];
			if ( type.kind === 'choice' ) {
				priceKids.push( el( 'p', { class: 'cb-hint', text: t.perChoice } ) );
			} else {
				var pt = type.pricing.map( function ( p ) { return [ p, t.priceTypes[ p ] || p ]; } );
				var amount = textField( f, 'price', t.price, { type: 'number', step: '0.01', min: '0', inputmode: 'decimal', onInput: refreshPrice } );
				var noAmount = cfg.noAmountPriceTypes || [ 'none' ];
				var row = el( 'div', { class: 'cb-fields-2' }, [ selectField( f, 'price_type', t.priceType, pt, function () { render(); } ), f.price_type && noAmount.indexOf( f.price_type ) === -1 ? amount : null ] );
				priceKids.push( row );
			}
			priceKids.push( checkField( f, 'price_once', t.priceOnce ) );
			panel.appendChild( section( t.price, priceKids ) );
		}

		afterPrice.forEach( function ( extra ) {
			panel.appendChild( section( extra.title, extra.kids ) );
		} );

		panel.appendChild( section( t.conditions, [ renderConditions( f ) ] ) );

		panel.appendChild( el( 'div', { class: 'addonly-panel__foot' }, [
			el( 'button', { type: 'button', class: 'cb-btn cb-btn--secondary cb-btn--sm', on: { click: function () { open[ f.id ] = false; render(); } } }, [ t.close ] )
		] ) );

		function refreshPrice() {
			var p = root.querySelector( '[data-id="' + f.id + '"] .addonly-row__price' );
			if ( p ) {
				p.textContent = priceSummary( f );
			}
		}
		return panel;
	}

	function renderOptions( f ) {
		var withColor = f.type === 'color_swatch';
		var withImage = f.type === 'image_swatch';
		var wrap = el( 'div', { class: 'addonly-options' } );
		var table = el( 'table', { class: 'cb-table addonly-options__table' } );
		var headCells = [ el( 'th', { scope: 'col', text: t.option } ) ];
		if ( withColor ) {
			headCells.push( el( 'th', { scope: 'col', text: t.color } ) );
		}
		if ( withImage ) {
			headCells.push( el( 'th', { scope: 'col', text: t.image } ) );
		}
		headCells.push( el( 'th', { scope: 'col', text: t.priceType } ), el( 'th', { scope: 'col', text: t.price } ), el( 'th', { scope: 'col', text: t.preselected } ), el( 'th', { scope: 'col' }, [ el( 'span', { class: 'screen-reader-text', text: t.remove } ) ] ) );
		table.appendChild( el( 'thead', {}, [ el( 'tr', {}, headCells ) ] ) );
		var body = el( 'tbody' );
		f.options = f.options || [];
		f.options.forEach( function ( o, oi ) {
			var label = el( 'input', { class: 'cb-input', type: 'text', value: o.label, 'aria-label': t.option + ' ' + ( oi + 1 ) } );
			label.addEventListener( 'input', function () { o.label = label.value; save(); } );
			var cells = [ el( 'td', {}, [ label ] ) ];
			if ( withColor ) {
				var col = el( 'input', { type: 'color', class: 'addonly-color', value: o.color || '#5b5be9', 'aria-label': t.color } );
				if ( ! o.color ) {
					o.color = '#5b5be9';
				}
				col.addEventListener( 'input', function () { o.color = col.value; save(); } );
				cells.push( el( 'td', {}, [ col ] ) );
			}
			if ( withImage ) {
				var thumb = el( 'span', { class: 'addonly-thumb' } );
				if ( o.image_url ) {
					thumb.appendChild( el( 'img', { src: o.image_url, alt: '' } ) );
				}
				var pick = el( 'button', { type: 'button', class: 'cb-btn cb-btn--secondary cb-btn--sm', on: { click: function () {
					if ( ! window.wp || ! wp.media ) {
						return;
					}
					var frame = wp.media( { title: t.chooseImage, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						o.image_id = a.id;
						o.image_url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
						render();
					} );
					frame.open();
				} } }, [ t.chooseImage ] );
				cells.push( el( 'td', { class: 'addonly-imgcell' }, [ thumb, pick ] ) );
			}
			cells.push( el( 'td', {}, [ selectField( o, 'price_type', t.priceType, [ [ 'none', t.priceTypes.none ], [ 'flat', t.priceTypes.flat ], [ 'percent', t.priceTypes.percent ] ], function () { render(); }, true ) ] ) );
			var priceIn = el( 'input', { class: 'cb-input cb-num addonly-price-in', type: 'number', step: '0.01', min: '0', value: o.price || '', 'aria-label': t.price, disabled: o.price_type === 'none' } );
			priceIn.addEventListener( 'input', function () { o.price = priceIn.value; save(); } );
			cells.push( el( 'td', {}, [ priceIn ] ) );
			var def = el( 'input', { type: f.type === 'checkbox' ? 'checkbox' : 'radio', name: 'addonly-def-' + f.id, checked: !! o.default, 'aria-label': t.preselected } );
			def.addEventListener( 'change', function () {
				if ( f.type !== 'checkbox' ) {
					f.options.forEach( function ( other ) { other.default = false; } );
				}
				o.default = def.checked;
				save();
			} );
			def.addEventListener( 'click', function () {
				// Let a pre-selected radio be cleared with a second click.
				if ( f.type !== 'checkbox' && o.default && def.dataset.was === '1' ) {
					def.checked = false;
					o.default = false;
					save();
				}
				def.dataset.was = def.checked ? '1' : '0';
			} );
			def.dataset.was = o.default ? '1' : '0';
			cells.push( el( 'td', { class: 'addonly-center' }, [ el( 'label', { class: 'cb-check addonly-defcheck' }, [ def ] ) ] ) );
			cells.push( el( 'td', { class: 'addonly-center' }, [ iconBtn( 'cb-x', t.remove, function () {
				f.options.splice( oi, 1 );
				render();
			} ) ] ) );
			body.appendChild( el( 'tr', {}, cells ) );
		} );
		table.appendChild( body );
		wrap.appendChild( el( 'div', { class: 'cb-table-wrap' }, [ table ] ) );
		wrap.appendChild( el( 'div', { class: 'addonly-options__foot' }, [
			el( 'button', { type: 'button', class: 'cb-btn cb-btn--secondary cb-btn--sm', on: { click: function () {
				f.options.push( newOption() );
				render();
				var inputs = root.querySelectorAll( '[data-id="' + f.id + '"] .addonly-options__table tbody input.cb-input[type=text]' );
				if ( inputs.length ) {
					inputs[ inputs.length - 1 ].focus();
				}
			} } }, [ icon( 'cb-plus' ), t.addOption ] ),
			el( 'span', { class: 'cb-hint', text: t.choiceLabelReq } )
		] ) );
		return wrap;
	}

	function renderConditions( f ) {
		f.conditions = f.conditions || { enabled: false, action: 'show', match: 'all', rules: [] };
		var c = f.conditions;
		var others = fields.filter( function ( o ) { return o.id !== f.id && typeOf( o ).kind !== 'display'; } );
		var outside = [];
		addons().forEach( function ( a ) {
			if ( a.targets ) {
				outside = outside.concat( a.targets( f, api() ) || [] );
			}
		} );
		var targetList = others.map( function ( o ) { return [ o.id, o.label || t.untitled ]; } ).concat( outside.map( function ( o ) { return [ o.id, o.label ]; } ) );
		var box = el( 'div', { class: 'addonly-cond' } );
		box.appendChild( checkField( c, 'enabled', t.useConditions, function () {
			if ( c.enabled && ! c.rules.length && targetList.length ) {
				c.rules.push( { field: targetList[ 0 ][ 0 ], op: 'is', value: '' } );
			}
			render();
		} ) );
		if ( ! c.enabled ) {
			return box;
		}
		if ( ! targetList.length ) {
			box.appendChild( el( 'p', { class: 'cb-hint', text: t.noOtherFields } ) );
			return box;
		}
		box.appendChild( el( 'div', { class: 'addonly-cond__sentence' }, [
			selectField( c, 'action', t.show, [ [ 'show', t.show ], [ 'hide', t.hide ] ], null, true ),
			el( 'span', { text: t.thisFieldIf } ),
			selectField( c, 'match', t.all, [ [ 'all', t.all ], [ 'any', t.any ] ], null, true ),
			el( 'span', { text: t.ofTheseMatch } )
		] ) );
		var rules = el( 'ul', { class: 'addonly-cond__rules' } );
		c.rules.forEach( function ( r, ri ) {
			var target = fields.filter( function ( o ) { return o.id === r.field; } )[ 0 ] || outside.filter( function ( o ) { return o.id === r.field; } )[ 0 ];
			var targetHasChoices = target && ( target.id.charAt( 0 ) === '@' ? !! ( target.options && target.options.length ) : isChoice( target ) );
			var fieldSel = selectField( r, 'field', t.label, targetList, function () { r.value = ''; render(); }, true );
			var opSel = selectField( r, 'op', t.conditions, Object.keys( t.ops ).map( function ( k ) { return [ k, t.ops[ k ] ]; } ), function () { render(); }, true );
			var valueEl = null;
			if ( r.op !== 'empty' && r.op !== 'not_empty' ) {
				if ( targetHasChoices && ( r.op === 'is' || r.op === 'is_not' ) ) {
					var opts = ( target.options || [] ).map( function ( o ) { return [ o.id, o.label || t.untitled ]; } );
					if ( ! r.value && opts.length ) {
						r.value = opts[ 0 ][ 0 ];
						save();
					}
					valueEl = selectField( r, 'value', t.value, opts, null, true );
				} else {
					valueEl = el( 'input', { class: 'cb-input addonly-cond__value', type: 'text', value: r.value || '', 'aria-label': t.value, placeholder: t.value } );
					valueEl.addEventListener( 'input', function () { r.value = valueEl.value; save(); } );
				}
			}
			rules.appendChild( el( 'li', { class: 'addonly-cond__rule' }, [ fieldSel, opSel, valueEl, iconBtn( 'cb-x', t.remove, function () {
				c.rules.splice( ri, 1 );
				if ( ! c.rules.length ) {
					c.enabled = false;
				}
				render();
			} ) ] ) );
		} );
		box.appendChild( rules );
		box.appendChild( el( 'button', { type: 'button', class: 'cb-btn cb-btn--ghost cb-btn--sm', on: { click: function () {
			c.rules.push( { field: targetList[ 0 ][ 0 ], op: 'is', value: '' } );
			render();
		} } }, [ icon( 'cb-plus' ), t.addRule ] ) );
		return box;
	}

	/* ---------- assignment box: show only the selector for the chosen mode ---------- */

	function syncRules() {
		var checked = document.querySelector( 'input[name="addonly_rules[mode]"]:checked' );
		var mode = checked ? checked.value : 'all';
		document.querySelectorAll( '.addonly-rules [data-mode]' ).forEach( function ( n ) {
			n.hidden = n.getAttribute( 'data-mode' ) !== mode;
		} );
	}
	document.querySelectorAll( 'input[name="addonly_rules[mode]"]' ).forEach( function ( r ) {
		r.addEventListener( 'change', syncRules );
	} );
	syncRules();

	render();
	saved = input.value;
	if ( input.form ) {
		input.form.addEventListener( 'submit', function () {
			saved = input.value;
		} );
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( null !== saved && input.value !== saved ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
}() );
