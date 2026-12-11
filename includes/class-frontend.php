<?php
/**
 * Product page: renders the fields before the add to cart button and loads the small script that shows
 * and hides fields and keeps the running total.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
class Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'woocommerce_product_add_to_cart_url', array( __CLASS__, 'loop_url' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'loop_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_description', array( __CLASS__, 'loop_description' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( __CLASS__, 'loop_ajax' ), 20, 3 );
	}

	/**
	 * Register (not enqueue) assets; render() enqueues them only where fields appear.
	 */
	public static function register_assets() {
		wp_register_style( 'addonly', ADDONLY_URL . 'assets/front/addonly.css', array(), ADDONLY_VERSION );
		wp_register_script( 'addonly', ADDONLY_URL . 'assets/front/addonly.js', array( 'jquery' ), ADDONLY_VERSION, true );
	}

	/**
	 * Whether a product has any fields.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function has_fields( $product ) {
		return (bool) Groups::fields_for_product( $product );
	}

	/**
	 * Shop pages: products with options link to the product page instead of adding straight to the cart.
	 *
	 * @param string      $url     URL.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function loop_url( $url, $product ) {
		if ( $product instanceof \WC_Product && $product->is_type( 'simple' ) && self::has_fields( $product ) ) {
			// Everywhere a theme links straight to add to cart (shop, related products, sticky bars),
			// go to the product's options instead. The single product form itself never uses this URL.
			return $product->get_permalink() . '#addonly-options';
		}
		return $url;
	}

	/**
	 * Screen reader label for those links.
	 *
	 * @param string      $text    Label.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function loop_description( $text, $product ) {
		if ( $product instanceof \WC_Product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && self::has_fields( $product ) ) {
			/* translators: %s: product name. */
			return sprintf( __( 'Select options for &ldquo;%s&rdquo;', 'addonly' ), $product->get_name() );
		}
		return $text;
	}

	/**
	 * Links that would add to cart directly: "Select options" label for products with options.
	 *
	 * @param string      $text    Label.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function loop_text( $text, $product ) {
		if ( $product instanceof \WC_Product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && self::has_fields( $product ) ) {
			return __( 'Select options', 'addonly' );
		}
		return $text;
	}

	/**
	 * Turn off AJAX add to cart in loops for products with options.
	 *
	 * @param bool        $supports Supports.
	 * @param string      $feature  Feature.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public static function loop_ajax( $supports, $feature, $product ) {
		if ( 'ajax_add_to_cart' === $feature && $product instanceof \WC_Product && self::has_fields( $product ) ) {
			return false;
		}
		return $supports;
	}

	/**
	 * Price ratio from stored prices to displayed prices (tax display setting).
	 *
	 * @param \WC_Product $product Product.
	 * @return float
	 */
	public static function display_ratio( $product ) {
		$shown = wc_get_price_to_display( $product, array( 'price' => 1000 ) );
		return $shown > 0 ? $shown / 1000 : 1.0;
	}

	/**
	 * Price label next to an option or field, in display prices.
	 *
	 * @param string $type  Price type.
	 * @param float  $price Amount or percentage.
	 * @param float  $ratio Display ratio.
	 * @return string Plain text (wc_price markup stripped).
	 */
	public static function price_label( $type, $price, $ratio ) {
		if ( 'none' === $type || (float) $price <= 0 ) {
			return '';
		}
		$money = wp_strip_all_tags( wc_price( (float) $price * $ratio ) );
		switch ( $type ) {
			case 'percent':
				/* translators: %s: percentage. */
				return sprintf( __( '+%s%%', 'addonly' ), wc_format_localized_decimal( (float) $price ) );
			case 'per_char':
				/* translators: %s: price per character. */
				return sprintf( __( '+%s per character', 'addonly' ), $money );
			case 'per_unit':
				/* translators: %s: price per unit. */
				return sprintf( __( '+%s each', 'addonly' ), $money );
			default:
				/* translators: %s: price. */
				return sprintf( __( '+%s', 'addonly' ), $money );
		}
	}

	/**
	 * Render the fields for the current product.
	 */
	public static function render() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$groups = Groups::for_product( $product );
		if ( ! $groups ) {
			return;
		}

		wp_enqueue_style( 'addonly' );
		wp_enqueue_script( 'addonly' );

		$ratio  = self::display_ratio( $product );
		$config = array(
			'ratio'    => $ratio,
			'base'     => (float) wc_get_price_to_display( $product ),
			'currency' => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
				'format'   => get_woocommerce_price_format(),
				'decimals' => wc_get_price_decimals(),
				'dsep'     => wc_get_price_decimal_separator(),
				'tsep'     => wc_get_price_thousand_separator(),
			),
			'i18n'     => array(
				'options'  => __( 'Options', 'addonly' ),
				'total'    => __( 'Total', 'addonly' ),
				'required' => __( 'This field is required.', 'addonly' ),
			),
			'groups'   => array(),
		);

		// Values posted back after a failed validation, so customers don't retype everything.
		// WooCommerce's add to cart form has no nonce; values are only echoed back, sanitized in initial_value() and escaped.
		$posted = ! Cart::$added && isset( $_POST['addonly'] ) && is_array( $_POST['addonly'] ) ? wp_unslash( $_POST['addonly'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		echo '<div class="addonly" id="addonly-options" data-addonly-form>';
		foreach ( $groups as $group ) {
			$gconf = array(
				'id'     => $group['id'],
				'fields' => array(),
			);
			echo '<div class="addonly-group" data-group="' . esc_attr( $group['id'] ) . '">';
			foreach ( $group['fields'] as $field ) {
				$field['group'] = $group['id'];
				$key            = Groups::input_key( $field );
				$data           = array(
					'id'         => $field['id'],
					'key'        => $key,
					'type'       => $field['type'],
					'required'   => (bool) $field['required'],
					'price_type' => $field['price_type'],
					'price'      => (float) $field['price'],
					'once'       => (bool) $field['price_once'],
					'options'    => array_map(
						static function ( $o ) {
							return array(
								'id'         => $o['id'],
								'price_type' => $o['price_type'],
								'price'      => (float) $o['price'],
							);
						},
						$field['options']
					),
					'conditions' => $field['conditions'],
				);
				/**
				 * Filters what the product page script gets for one field. Add-ons add their own settings here.
				 *
				 * @param array       $data    Field data.
				 * @param array       $field   Field.
				 * @param \WC_Product $product Product.
				 */
				$gconf['fields'][] = apply_filters( 'addonly_field_script_data', $data, $field, $product );
				self::render_field( $field, $key, $ratio, null === $posted ? null : ( isset( $posted[ $key ] ) ? $posted[ $key ] : '' ) );
			}
			echo '</div>';
			$config['groups'][] = $gconf;
		}
		echo '<div class="addonly-totals" aria-live="polite" hidden>';
		echo '<div class="addonly-totals__row"><span>' . esc_html__( 'Options', 'addonly' ) . '</span><span data-addonly-options-total></span></div>';
		echo '<div class="addonly-totals__row addonly-totals__row--total"><span>' . esc_html__( 'Total', 'addonly' ) . '</span><span data-addonly-grand-total></span></div>';
		echo '</div>';
		echo '<script type="application/json" class="addonly-config">' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
		echo '</div>';
	}

	/**
	 * Render one field.
	 *
	 * @param array      $field  Field.
	 * @param string     $key    Input key.
	 * @param float      $ratio  Display ratio.
	 * @param mixed|null $posted Posted value or null when the form wasn't posted.
	 */
	public static function render_field( array $field, $key, $ratio, $posted ) {
		$type  = $field['type'];
		$id    = 'addonly-' . $key;
		$name  = 'addonly[' . $key . ']';
		$label = self::price_label( $field['price_type'], $field['price'], $ratio );
		if ( '' !== $label && ! empty( $field['price_once'] ) ) {
			/* translators: %s: price label such as "+$5.00". */
			$label = sprintf( __( '%s once', 'addonly' ), $label );
		}
		$req = $field['required'];

		/**
		 * Lets add-ons render their own field types. Return true when the field was rendered.
		 *
		 * @param bool   $done  Whether it was rendered.
		 * @param array  $field Field.
		 * @param string $key   Input key.
		 * @param float  $ratio Display ratio.
		 * @param mixed  $posted Posted value.
		 */
		if ( apply_filters( 'addonly_render_field', false, $field, $key, $ratio, $posted ) ) {
			return;
		}

		$classes = 'addonly-field addonly-field--' . sanitize_html_class( $type ) . ( $req ? ' is-required' : '' );
		printf(
			'<div class="%1$s" data-key="%2$s" data-field="%3$s">',
			esc_attr( $classes ),
			esc_attr( $key ),
			esc_attr( $field['id'] )
		);

		if ( 'heading' === $type ) {
			if ( '' !== $field['label'] ) {
				echo '<p class="addonly-heading">' . esc_html( $field['label'] ) . '</p>';
			}
			if ( '' !== $field['description'] ) {
				echo '<div class="addonly-desc">' . wp_kses_post( $field['description'] ) . '</div>';
			}
			echo '</div>';
			return;
		}

		$choice   = Field_Types::is_choice( $type ) && 'select' !== $type;
		$req_mark = $req ? ' <abbr class="required" title="' . esc_attr__( 'required', 'addonly' ) . '">*</abbr>' : '';
		$price_el = '' !== $label ? ' <span class="addonly-price">' . esc_html( $label ) . '</span>' : '';

		if ( $choice ) {
			echo '<fieldset class="addonly-fieldset"' . ( $req ? ' aria-required="true"' : '' ) . '><legend class="addonly-label">' . esc_html( $field['label'] ) . $req_mark . $price_el . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $req_mark and $price_el are built from escaped parts above.
		} else {
			echo '<label class="addonly-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . $req_mark . $price_el . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above.
		}
		if ( '' !== $field['description'] ) {
			echo '<div class="addonly-desc" id="' . esc_attr( $id ) . '-desc">' . wp_kses_post( $field['description'] ) . '</div>';
		}

		$value    = self::initial_value( $field, $posted );
		$describe = '' !== $field['description'] ? ' aria-describedby="' . esc_attr( $id ) . '-desc"' : '';
		$required = $req ? ' required' : '';

		switch ( $type ) {
			case 'text':
				printf(
					'<input type="text" class="input-text addonly-input" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" autocomplete="off"%5$s%6$s%7$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $field['placeholder'] ),
					'' !== $field['maxlength'] && $field['maxlength'] > 0 ? ' maxlength="' . esc_attr( $field['maxlength'] ) . '"' : '',
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				break;
			case 'textarea':
				printf(
					'<textarea class="input-text addonly-input" id="%1$s" name="%2$s" rows="3" placeholder="%3$s" autocomplete="off"%4$s%5$s%6$s>%7$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $field['placeholder'] ),
					'' !== $field['maxlength'] && $field['maxlength'] > 0 ? ' maxlength="' . esc_attr( $field['maxlength'] ) . '"' : '',
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$describe, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					esc_textarea( $value )
				);
				break;
			case 'number':
				printf(
					'<input type="number" class="input-text addonly-input" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s"%5$s%6$s%7$s%8$s%9$s inputmode="decimal" autocomplete="off">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $field['placeholder'] ),
					'' !== $field['min'] ? ' min="' . esc_attr( $field['min'] ) . '"' : '',
					'' !== $field['max'] ? ' max="' . esc_attr( $field['max'] ) . '"' : '',
					' step="' . esc_attr( '' !== $field['step'] ? $field['step'] : 'any' ) . '"',
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				break;
			case 'date':
				printf(
					'<input type="date" class="input-text addonly-input" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				break;
			case 'file':
				$accept = '.' . str_replace( ',', ',.', $field['file_types'] );
				printf(
					'<input type="file" class="addonly-input addonly-file" id="%1$s" name="addonly_file_%2$s" accept="%3$s"%4$s%5$s>',
					esc_attr( $id ),
					esc_attr( $key ),
					esc_attr( $accept ),
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				printf(
					'<p class="addonly-hint">%s</p>',
					esc_html(
						sprintf(
							/* translators: 1: allowed file types, 2: size limit in MB. */
							__( 'Allowed: %1$s. Up to %2$s MB.', 'addonly' ),
							str_replace( ',', ', ', $field['file_types'] ),
							wc_format_localized_decimal( $field['file_max_mb'] )
						)
					)
				);
				break;
			case 'select':
				printf( '<select class="addonly-input" id="%1$s" name="%2$s"%3$s%4$s>', esc_attr( $id ), esc_attr( $name ), $required, $describe ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string / escaped above.
				echo '<option value="">' . esc_html__( 'Choose an option', 'addonly' ) . '</option>';
				foreach ( $field['options'] as $o ) {
					$pl = self::price_label( $o['price_type'], $o['price'], $ratio );
					printf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( $o['id'] ),
						selected( in_array( $o['id'], (array) $value, true ), true, false ),
						esc_html( $o['label'] . ( '' !== $pl ? ' (' . $pl . ')' : '' ) )
					);
				}
				echo '</select>';
				break;
			case 'radio':
			case 'checkbox':
			case 'color_swatch':
			case 'image_swatch':
				$input = 'checkbox' === $type ? 'checkbox' : 'radio';
				$nm    = 'checkbox' === $type ? $name . '[]' : $name;
				echo '<div class="addonly-choices addonly-choices--' . esc_attr( $type ) . '">';
				foreach ( $field['options'] as $o ) {
					$pl     = self::price_label( $o['price_type'], $o['price'], $ratio );
					$oid    = $id . '-' . $o['id'];
					$swatch = '';
					if ( 'color_swatch' === $type ) {
						$swatch = '<span class="addonly-swatch" style="--addonly-swatch:' . esc_attr( $o['color'] ? $o['color'] : '#cccccc' ) . '" aria-hidden="true"></span>';
					} elseif ( 'image_swatch' === $type ) {
						$img    = $o['image_id'] ? wp_get_attachment_image(
							$o['image_id'],
							'thumbnail',
							false,
							array(
								'alt'   => '',
								'class' => 'addonly-swatch-img',
							)
						) : '';
						$swatch = '<span class="addonly-swatch addonly-swatch--image" aria-hidden="true">' . $img . '</span>';
					}
					printf(
						'<label class="addonly-choice" for="%1$s"><input type="%2$s" id="%1$s" name="%3$s" value="%4$s"%5$s%6$s>%7$s<span class="addonly-choice__text">%8$s%9$s</span></label>',
						esc_attr( $oid ),
						esc_attr( $input ),
						esc_attr( $nm ),
						esc_attr( $o['id'] ),
						checked( in_array( $o['id'], (array) $value, true ), true, false ),
						'radio' === $input && $req ? ' required' : '',
						$swatch, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts / wp_get_attachment_image().
						esc_html( $o['label'] ),
						'' !== $pl ? ' <span class="addonly-price">' . esc_html( $pl ) . '</span>' : ''
					);
				}
				echo '</div>';
				break;
			default:
				/**
				 * Prints the input of a field type an add-on registered. The label, help text and wrapper are
				 * printed by Addonly around it; the input must use the given id and name.
				 *
				 * @param array $field Field.
				 * @param array $args  'id', 'name', 'value' (raw, escape it), 'required' (bool), 'describedby' (id or '').
				 */
				do_action(
					'addonly_render_input',
					$field,
					array(
						'id'          => $id,
						'name'        => $name,
						'value'       => is_array( $value ) ? '' : (string) $value,
						'required'    => (bool) $req,
						'describedby' => '' !== $field['description'] ? $id . '-desc' : '',
					)
				);
				break;
		}
		if ( $choice ) {
			echo '</fieldset>';
		}
		echo '</div>';
	}

	/**
	 * Initial value: what was posted, else the field's default.
	 *
	 * @param array      $field  Field.
	 * @param mixed|null $posted Posted value.
	 * @return string|array
	 */
	private static function initial_value( array $field, $posted ) {
		if ( null !== $posted ) {
			return is_array( $posted ) ? array_map( 'sanitize_text_field', $posted ) : sanitize_textarea_field( (string) $posted );
		}
		if ( Field_Types::is_choice( $field['type'] ) ) {
			$d = array();
			foreach ( $field['options'] as $o ) {
				if ( $o['default'] ) {
					$d[] = $o['id'];
				}
			}
			return $d;
		}
		return $field['default'];
	}
}
