<?php
/**
 * Cart, checkout and orders: validates what the customer chose, prices it on the server, and carries it
 * through the cart (classic and block), the order, emails and "order again".
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Cart and order handling.
 */
class Cart {

	/**
	 * Entries collected during validation, reused when the item is added (so files are stored once).
	 *
	 * @var array
	 */
	private static $collected = array();

	/**
	 * Whether a product was added to the cart during this request.
	 *
	 * @var bool
	 */
	public static $added = false;

	/**
	 * Original product prices by product object id, so repeated total calculations don't add twice.
	 *
	 * @var array
	 */
	private static $base = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_cart_item_data' ), 10, 3 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_prices' ), 20 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'once_fees' ) );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item' ), 10, 4 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( __CLASS__, 'order_again' ), 10, 3 );
		add_action( 'woocommerce_after_order_itemmeta', array( __CLASS__, 'admin_file_links' ), 10, 2 );
		add_action(
			'woocommerce_add_to_cart',
			static function () {
				self::$added = true;
			}
		);
	}

	/**
	 * Read and check the submitted values for a product.
	 *
	 * @param int $product_id Product id.
	 * @return array ['entries' => array, 'errors' => string[]]
	 */
	public static function collect( $product_id ) {
		$groups = Groups::for_product( $product_id );
		$out    = array(
			'entries' => array(),
			'errors'  => array(),
		);
		if ( ! $groups ) {
			return $out;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce's add to cart form has no nonce; every value is sanitized and checked below.
		$posted              = isset( $_POST['addonly'] ) && is_array( $_POST['addonly'] ) ? wp_unslash( $_POST['addonly'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in clean_value().
		Conditions::$context = array(
			'product_id'   => (int) $product_id,
			'variation_id' => isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0,
		);
		// phpcs:enable

		foreach ( $groups as $group ) {
			$values = array();
			$files  = array();
			foreach ( $group['fields'] as $field ) {
				$field['group'] = $group['id'];
				$key            = Groups::input_key( $field );
				if ( 'file' === $field['type'] ) {
					$file = self::posted_file( 'addonly_file_' . $key );
					if ( $file ) {
						$files[ $field['id'] ]  = $file;
						$values[ $field['id'] ] = sanitize_file_name( (string) $file['name'] );
					}
					continue;
				}
				$values[ $field['id'] ] = self::clean_value( $field, isset( $posted[ $key ] ) ? $posted[ $key ] : '' );
			}

			$visible = Conditions::visible( $group['fields'], $values );

			foreach ( $group['fields'] as $field ) {
				$field['group'] = $group['id'];
				if ( 'heading' === $field['type'] || empty( $visible[ $field['id'] ] ) ) {
					continue;
				}
				$value = isset( $values[ $field['id'] ] ) ? $values[ $field['id'] ] : '';
				$error = self::check( $field, $value );
				if ( $error ) {
					$out['errors'][] = $error;
					continue;
				}
				if ( Pricing::is_empty( $value ) ) {
					continue;
				}
				$entry = array(
					'key'   => Groups::input_key( $field ),
					'label' => '' !== $field['label'] ? $field['label'] : __( 'Option', 'addonly' ),
					'type'  => $field['type'],
					'value' => $value,
					'field' => $field,
					'once'  => (bool) $field['price_once'],
				);
				if ( 'file' === $field['type'] ) {
					$entry['pending_file'] = $files[ $field['id'] ];
				}
				$out['entries'][] = $entry;
			}
		}

		/**
		 * Filters the collected entries and errors (add-ons can add checks).
		 *
		 * @param array $out        ['entries' => array, 'errors' => string[]].
		 * @param int   $product_id Product id.
		 */
		return apply_filters( 'addonly_collect', $out, $product_id );
	}

	/**
	 * One uploaded file from $_FILES, or null.
	 *
	 * @param string $name Input name.
	 * @return array|null
	 */
	private static function posted_file( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see collect().
		if ( empty( $_FILES[ $name ] ) || ! is_array( $_FILES[ $name ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- file array; name sanitized on use, tmp_name checked with is_uploaded_file().
		$f = $_FILES[ $name ];
		if ( ! isset( $f['error'] ) || UPLOAD_ERR_NO_FILE === (int) $f['error'] || empty( $f['name'] ) ) {
			return null;
		}
		return array(
			'name'     => (string) $f['name'],
			'tmp_name' => (string) $f['tmp_name'],
			'size'     => (int) $f['size'],
			'error'    => (int) $f['error'],
		);
	}

	/**
	 * Clean a submitted value for its field type.
	 *
	 * @param array $field Field.
	 * @param mixed $raw   Raw value.
	 * @return string|array
	 */
	public static function clean_value( array $field, $raw ) {
		$type = $field['type'];
		if ( Field_Types::is_choice( $type ) ) {
			$ids   = wp_list_pluck( $field['options'], 'id' );
			$given = is_array( $raw ) ? $raw : ( '' === (string) $raw ? array() : array( $raw ) );
			$given = array_values( array_intersect( array_map( 'strval', array_map( 'sanitize_text_field', $given ) ), $ids ) );
			if ( Field_Types::is_multi( $type ) ) {
				return $given;
			}
			return $given ? $given[0] : '';
		}
		if ( is_array( $raw ) ) {
			return '';
		}
		switch ( $type ) {
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'number':
				$raw = str_replace( ',', '.', trim( (string) $raw ) );
				return is_numeric( $raw ) ? (string) ( 0 + $raw ) : ( '' === $raw ? '' : 'NaN' );
			case 'date':
				$raw = sanitize_text_field( (string) $raw );
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : ( '' === $raw ? '' : 'invalid' );
			default:
				/**
				 * Filters the cleaned value of a field type the core plugin doesn't know.
				 *
				 * @param string $value Cleaned text.
				 * @param array  $field Field.
				 * @param mixed  $raw   Raw value.
				 */
				return apply_filters( 'addonly_clean_value', sanitize_text_field( (string) $raw ), $field, $raw );
		}
	}

	/**
	 * Check one visible value. Returns an error message or ''.
	 *
	 * @param array $field Field.
	 * @param mixed $value Cleaned value.
	 * @return string
	 */
	public static function check( array $field, $value ) {
		$label = '' !== $field['label'] ? $field['label'] : __( 'This option', 'addonly' );
		if ( Pricing::is_empty( $value ) ) {
			/* translators: %s: field label. */
			return $field['required'] ? sprintf( __( '%s is a required field.', 'addonly' ), $label ) : '';
		}
		switch ( $field['type'] ) {
			case 'number':
				if ( 'NaN' === $value ) {
					/* translators: %s: field label. */
					return sprintf( __( '%s must be a number.', 'addonly' ), $label );
				}
				if ( '' !== $field['min'] && (float) $value < (float) $field['min'] ) {
					/* translators: 1: field label, 2: minimum. */
					return sprintf( __( '%1$s must be at least %2$s.', 'addonly' ), $label, wc_format_localized_decimal( $field['min'] ) );
				}
				if ( '' !== $field['max'] && (float) $value > (float) $field['max'] ) {
					/* translators: 1: field label, 2: maximum. */
					return sprintf( __( '%1$s must be at most %2$s.', 'addonly' ), $label, wc_format_localized_decimal( $field['max'] ) );
				}
				break;
			case 'date':
				if ( 'invalid' === $value || ! checkdate( (int) substr( $value, 5, 2 ), (int) substr( $value, 8, 2 ), (int) substr( $value, 0, 4 ) ) ) {
					/* translators: %s: field label. */
					return sprintf( __( '%s must be a valid date.', 'addonly' ), $label );
				}
				break;
			case 'text':
			case 'textarea':
				$len = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
				if ( '' !== $field['maxlength'] && $field['maxlength'] > 0 && $len > $field['maxlength'] ) {
					/* translators: 1: field label, 2: character limit. */
					return sprintf( __( '%1$s can be at most %2$d characters.', 'addonly' ), $label, $field['maxlength'] );
				}
				break;
		}
		/**
		 * Filters the error for a value ('' when valid).
		 *
		 * @param string $error Error message.
		 * @param array  $field Field.
		 * @param mixed  $value Value.
		 */
		return (string) apply_filters( 'addonly_validate_value', '', $field, $value );
	}

	/**
	 * Add to cart validation.
	 *
	 * @param bool  $passed         Passed so far.
	 * @param int   $product_id     Product id.
	 * @param int   $quantity       Quantity.
	 * @param int   $variation_id   Variation id.
	 * @param array $variations     Variation attributes.
	 * @param array $cart_item_data Cart item data (set when ordering again).
	 * @return bool
	 */
	public static function validate( $passed, $product_id, $quantity, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		if ( ! $passed ) {
			return $passed;
		}
		if ( is_array( $cart_item_data ) && isset( $cart_item_data['addonly'] ) ) {
			return $passed; // Order again: the options come from the earlier order, not from a form.
		}
		$result = self::collect( $product_id );
		foreach ( $result['entries'] as $i => $entry ) {
			if ( isset( $entry['pending_file'] ) ) {
				$stored = Uploads::store( $entry['pending_file'], $entry['field'] );
				if ( is_wp_error( $stored ) ) {
					$result['errors'][] = $stored->get_error_message();
					continue;
				}
				unset( $result['entries'][ $i ]['pending_file'] );
				$result['entries'][ $i ]['value'] = $stored['name'];
				$result['entries'][ $i ]['file']  = $stored['path'];
			}
		}
		if ( $result['errors'] ) {
			foreach ( $result['errors'] as $msg ) {
				wc_add_notice( $msg, 'error' );
			}
			return false;
		}
		self::$collected[ (int) $product_id ] = array_values( $result['entries'] );
		return $passed;
	}

	/**
	 * Attach the entries to the cart item.
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product id.
	 * @param int   $variation_id Variation id.
	 * @return array
	 */
	public static function add_cart_item_data( $data, $product_id, $variation_id ) {
		if ( isset( $data['addonly'] ) ) {
			return $data; // Order again, or set by code.
		}
		if ( isset( self::$collected[ (int) $product_id ] ) ) {
			$entries = self::$collected[ (int) $product_id ];
			unset( self::$collected[ (int) $product_id ] );
		} else {
			$entries = array();
		}
		if ( $entries ) {
			$data['addonly'] = $entries;
		}
		return $data;
	}

	/**
	 * Price of the entries for a base price.
	 *
	 * @param array $entries Entries.
	 * @param float $base    Product price.
	 * @return array ['each' => float, 'once' => float]
	 */
	public static function entries_totals( array $entries, $base ) {
		$priced = array();
		foreach ( $entries as $e ) {
			$priced[] = array(
				'price' => Pricing::field( $e['field'], $e['value'], $base, array( 'entries' => $entries ) ),
				'once'  => ! empty( $e['once'] ),
			);
		}
		return Pricing::totals( $priced );
	}

	/**
	 * Set cart item prices: product price plus per-item add-ons.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public static function apply_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['addonly'] ) || empty( $item['data'] ) ) {
				continue;
			}
			$product = $item['data'];
			$oid     = spl_object_id( $product );
			if ( ! isset( self::$base[ $oid ] ) ) {
				self::$base[ $oid ] = (float) $product->get_price( 'edit' );
			}
			$base   = self::$base[ $oid ];
			$totals = self::entries_totals( $item['addonly'], $base );
			$product->set_price( $base + $totals['each'] );
		}
	}

	/**
	 * One-time charges become a cart fee per line.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public static function once_fees( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['addonly'] ) || empty( $item['data'] ) ) {
				continue;
			}
			$product = $item['data'];
			$oid     = spl_object_id( $product );
			$base    = isset( self::$base[ $oid ] ) ? self::$base[ $oid ] : (float) $product->get_price( 'edit' );
			$totals  = self::entries_totals( $item['addonly'], $base );
			if ( $totals['once'] > 0 ) {
				$cart->add_fee(
					/* translators: %s: product name. */
					sprintf( __( 'Options for %s', 'addonly' ), $product->get_name() ),
					$totals['once'],
					$product->is_taxable(),
					$product->get_tax_class()
				);
			}
		}
	}

	/**
	 * Human-readable value of an entry.
	 *
	 * @param array $e Entry.
	 * @return string
	 */
	public static function display_value( array $e ) {
		$field = $e['field'];
		if ( Field_Types::is_choice( $field['type'] ) ) {
			$chosen = (array) $e['value'];
			$labels = array();
			foreach ( $field['options'] as $o ) {
				if ( in_array( $o['id'], $chosen, true ) ) {
					$labels[] = $o['label'];
				}
			}
			return implode( ', ', $labels );
		}
		if ( 'date' === $field['type'] ) {
			$ts = strtotime( $e['value'] . ' 00:00:00' );
			return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : (string) $e['value'];
		}
		return (string) $e['value'];
	}

	/**
	 * Show the entries under the item in the cart and checkout (classic, and blocks through the Store API).
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function item_data( $data, $item ) {
		if ( empty( $item['addonly'] ) ) {
			return $data;
		}
		$base = isset( $item['data'] ) && $item['data'] instanceof \WC_Product ? ( isset( self::$base[ spl_object_id( $item['data'] ) ] ) ? self::$base[ spl_object_id( $item['data'] ) ] : (float) $item['data']->get_price( 'edit' ) ) : 0;
		$show = 'yes' === get_option( 'addonly_show_prices_in_cart', 'yes' );
		foreach ( $item['addonly'] as $e ) {
			$value = self::display_value( $e );
			if ( $show && isset( $item['data'] ) ) {
				$price = Pricing::field( $e['field'], $e['value'], $base, array( 'entries' => $item['addonly'] ) );
				if ( $price > 0 ) {
					$value .= ' (+' . wp_strip_all_tags( wc_price( wc_get_price_to_display( $item['data'], array( 'price' => $price ) ) ) ) . ( ! empty( $e['once'] ) ? ' ' . __( 'once', 'addonly' ) : '' ) . ')';
				}
			}
			$data[] = array(
				'key'   => $e['label'],
				'value' => $value,
			);
		}
		return $data;
	}

	/**
	 * Copy the entries to the order line item.
	 *
	 * @param \WC_Order_Item_Product $item          Line item.
	 * @param string                 $cart_item_key Key.
	 * @param array                  $values        Cart item.
	 * @param \WC_Order              $order         Order.
	 */
	public static function order_line_item( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['addonly'] ) ) {
			return;
		}
		$base = isset( $values['data'] ) && $values['data'] instanceof \WC_Product && isset( self::$base[ spl_object_id( $values['data'] ) ] ) ? self::$base[ spl_object_id( $values['data'] ) ] : 0;
		$keep = array();
		foreach ( $values['addonly'] as $e ) {
			$item->add_meta_data( $e['label'], self::display_value( $e ) );
			$e['price'] = $base ? Pricing::field( $e['field'], $e['value'], $base, array( 'entries' => $values['addonly'] ) ) : null;
			$keep[]     = $e;
		}
		$item->add_meta_data( '_addonly', $keep, true );
	}

	/**
	 * Order again: put the same options back.
	 *
	 * @param array                  $data  Cart item data.
	 * @param \WC_Order_Item_Product $item  Order item.
	 * @param \WC_Order              $order Order.
	 * @return array
	 */
	public static function order_again( $data, $item, $order ) {
		$saved = $item->get_meta( '_addonly' );
		if ( is_array( $saved ) && $saved ) {
			$data['addonly'] = array_map(
				static function ( $e ) {
					unset( $e['price'] );
					return $e;
				},
				$saved
			);
		}
		return $data;
	}

	/**
	 * Admin order screen: download links for uploaded files.
	 *
	 * @param int                    $item_id Item id.
	 * @param \WC_Order_Item_Product $item    Item.
	 */
	public static function admin_file_links( $item_id, $item ) {
		if ( ! $item instanceof \WC_Order_Item_Product || ! current_user_can( 'edit_shop_orders' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce capability.
			return;
		}
		$saved = $item->get_meta( '_addonly' );
		if ( ! is_array( $saved ) ) {
			return;
		}
		foreach ( $saved as $e ) {
			if ( ! empty( $e['file'] ) ) {
				printf(
					'<p class="cb addonly-file-link" data-theme="light"><a class="cb-btn cb-btn--secondary cb-btn--sm" href="%1$s">%2$s</a></p>',
					esc_url( Uploads::download_url( $e['file'], $e['value'] ) ),
					/* translators: 1: field label, 2: file name. */
					esc_html( sprintf( __( 'Download %1$s: %2$s', 'addonly' ), $e['label'], $e['value'] ) )
				);
			}
		}
	}
}
