<?php
/**
 * Form handler: field types, conditions and cleaning of posted values.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Form_Fields_Trait {

	/* =====================================================
	 * Field helpers (shared with the widget)
	 * =================================================== */

	public static function field_types() {
		return array(
			'text'       => __( 'Text', 'elementor-addon' ),
			'email'      => __( 'Email', 'elementor-addon' ),
			'tel'        => __( 'Phone', 'elementor-addon' ),
			'url'        => __( 'URL', 'elementor-addon' ),
			'number'     => __( 'Number', 'elementor-addon' ),
			'textarea'   => __( 'Textarea', 'elementor-addon' ),
			'select'     => __( 'Dropdown', 'elementor-addon' ),
			'radio'      => __( 'Radio buttons', 'elementor-addon' ),
			'checkbox'   => __( 'Checkboxes', 'elementor-addon' ),
			'acceptance' => __( 'Acceptance (single checkbox)', 'elementor-addon' ),
			'date'       => __( 'Date', 'elementor-addon' ),
			'time'       => __( 'Time', 'elementor-addon' ),
			'rating'     => __( 'Rating (stars)', 'elementor-addon' ),
			'range'      => __( 'Range slider', 'elementor-addon' ),
			'image_choice' => __( 'Image choice', 'elementor-addon' ),
			'phone_country' => __( 'Phone with country code (flag)', 'elementor-addon' ),
			'country'    => __( 'Country (flag)', 'elementor-addon' ),
			'password'   => __( 'Password', 'elementor-addon' ),
			'signature'  => __( 'Signature pad', 'elementor-addon' ),
			'file'       => __( 'File upload', 'elementor-addon' ),
			'hidden'     => __( 'Hidden', 'elementor-addon' ),
		);
	}

	/**
	 * The picture options of an Image choice field: list of array( label, value, image url ).
	 * Labels come from the "Labels" box (one per line, same order as the pictures), then the
	 * picture's caption, then its title. The value sent is the label.
	 */
	public static function parse_image_choices( $item ) {
		$images = ( isset( $item['image_choices'] ) && is_array( $item['image_choices'] ) ) ? $item['image_choices'] : array();
		$lines  = isset( $item['choice_labels'] ) ? preg_split( '/\r\n|\r|\n/', (string) $item['choice_labels'] ) : array();
		$out    = array();
		$seen   = array();

		foreach ( array_values( $images ) as $i => $img ) {
			$id  = ( is_array( $img ) && ! empty( $img['id'] ) ) ? absint( $img['id'] ) : 0;
			$url = '';
			if ( $id ) {
				$src = wp_get_attachment_image_url( $id, 'medium' );
				$url = $src ? $src : '';
			}
			if ( '' === $url && is_array( $img ) && ! empty( $img['url'] ) ) {
				$url = (string) $img['url'];
			}
			$url = esc_url_raw( $url );
			if ( '' === $url ) {
				continue;
			}

			$label = isset( $lines[ $i ] ) ? trim( wp_strip_all_tags( (string) $lines[ $i ] ) ) : '';
			if ( '' === $label && $id ) {
				$label = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
				if ( '' === $label ) {
					$label = trim( wp_strip_all_tags( (string) get_the_title( $id ) ) );
				}
			}
			if ( '' === $label ) {
				/* translators: %d: position of the picture in the list */
				$label = sprintf( __( 'Option %d', 'elementor-addon' ), count( $out ) + 1 );
			}

			$base  = $label;
			$extra = 2;
			while ( isset( $seen[ $label ] ) ) {
				$label = $base . ' (' . $extra++ . ')';
			}
			$seen[ $label ] = true;

			$out[] = array( $label, $label, $url );
		}

		return $out;
	}

	/** Tags allowed in a field's help text. */
	public static function help_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
		);
	}

	/** Browser autofill hint from the field key (text fields only; email / tel set their own). */
	public static function guess_autocomplete( $key ) {
		$map = array(
			'name'         => 'name',
			'full_name'    => 'name',
			'first_name'   => 'given-name',
			'last_name'    => 'family-name',
			'company'      => 'organization',
			'organization' => 'organization',
			'address'      => 'street-address',
			'city'         => 'address-level2',
			'zip'          => 'postal-code',
			'postcode'     => 'postal-code',
			'country'      => 'country-name',
		);
		return isset( $map[ $key ] ) ? $map[ $key ] : '';
	}

	/** First $len characters, safe for non-English text. */
	public static function cut( $text, $len ) {
		return function_exists( 'mb_substr' ) ? mb_substr( (string) $text, 0, $len ) : substr( (string) $text, 0, $len );
	}

	/** Character count that is safe for non-English text. */
	public static function str_len( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text ) : strlen( (string) $text );
	}

	/** "Label|value" per line (value is optional) => array( array( label, value ), ... ). */
	public static function parse_options( $text ) {
		$options = array();

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts   = explode( '|', $line, 2 );
			$label   = trim( wp_strip_all_tags( $parts[0] ) );
			$value   = isset( $parts[1] ) ? trim( wp_strip_all_tags( $parts[1] ) ) : $label;
			$options[] = array( $label, $value );
		}

		return $options;
	}

	/** Operators a conditional-logic rule can use (key => label). */
	public static function condition_operators() {
		return array(
			'eq'        => __( 'is equal to', 'elementor-addon' ),
			'neq'       => __( 'is not equal to', 'elementor-addon' ),
			'contains'  => __( 'contains', 'elementor-addon' ),
			'ncontains' => __( 'does not contain', 'elementor-addon' ),
			'gt'        => __( 'is greater than', 'elementor-addon' ),
			'lt'        => __( 'is less than', 'elementor-addon' ),
			'empty'     => __( 'is empty', 'elementor-addon' ),
			'nempty'    => __( 'is not empty', 'elementor-addon' ),
		);
	}

	/** Lower-case that works with or without mbstring. */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
	}

	/**
	 * Does one rule pass? $vals is the list of values the other field holds
	 * (one item for a text box or dropdown, several for checkboxes, none when empty).
	 * The browser script (form.js, function test) follows the same rules.
	 */
	public static function condition_test( $op, array $vals, $target ) {
		$t = trim( (string) $target );

		switch ( $op ) {
			case 'empty':
				return empty( $vals );
			case 'nempty':
				return ! empty( $vals );
			case 'eq':
			case 'neq':
				$hit = false;
				foreach ( $vals as $v ) {
					if ( self::lower( $v ) === self::lower( $t ) ) {
						$hit = true;
						break;
					}
				}
				return 'eq' === $op ? $hit : ! $hit;
			case 'contains':
			case 'ncontains':
				$hit = false;
				if ( '' !== $t ) {
					foreach ( $vals as $v ) {
						if ( false !== strpos( self::lower( $v ), self::lower( $t ) ) ) {
							$hit = true;
							break;
						}
					}
				}
				return 'contains' === $op ? $hit : ! $hit;
			case 'gt':
			case 'lt':
				if ( ! is_numeric( $t ) ) {
					return false;
				}
				foreach ( $vals as $v ) {
					if ( is_numeric( $v ) && ( 'gt' === $op ? (float) $v > (float) $t : (float) $v < (float) $t ) ) {
						return true;
					}
				}
				return false;
		}

		return false;
	}

	/**
	 * Which fields are visible, given what each field holds (name => list of values).
	 * A field that is hidden counts as empty for the fields that depend on it.
	 * The browser script (form.js, applyLogic) repeats these steps in the same order.
	 *
	 * @return array name => bool
	 */
	public static function field_visibility( array $fields, array $values ) {
		$visible = array();
		$logical = 0;
		foreach ( $fields as $f ) {
			$visible[ $f['name'] ] = true;
			if ( ! empty( $f['logic'] ) ) {
				$logical++;
			}
		}
		if ( ! $logical ) {
			return $visible;
		}

		for ( $pass = 0; $pass <= $logical; $pass++ ) {
			$changed = false;
			foreach ( $fields as $f ) {
				if ( empty( $f['logic'] ) ) {
					continue;
				}
				$results = array();
				foreach ( $f['logic']['rules'] as $r ) {
					$src       = $r['field'];
					$vals      = ( isset( $visible[ $src ] ) && ! $visible[ $src ] ) ? array() : ( isset( $values[ $src ] ) ? (array) $values[ $src ] : array() );
					$results[] = self::condition_test( $r['op'], $vals, $r['value'] );
				}
				$pass_all = 'any' === $f['logic']['match'] ? in_array( true, $results, true ) : ! in_array( false, $results, true );
				$show     = 'hide' === $f['logic']['action'] ? ! $pass_all : $pass_all;
				if ( $show !== $visible[ $f['name'] ] ) {
					$visible[ $f['name'] ] = $show;
					$changed               = true;
				}
			}
			if ( ! $changed ) {
				break;
			}
		}

		return $visible;
	}

	/**
	 * What the visitor sent for each field, as lists of trimmed strings, for the
	 * conditional-logic check (name => values). Nothing here is stored or shown.
	 */
	private static function posted_values( array $fields ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form endpoint, see the class comment.
		$out = array();

		foreach ( $fields as $f ) {
			$name = $f['name'];
			$vals = array();

			if ( 'hidden' === $f['type'] ) {
				if ( '' !== $f['default'] ) {
					$vals[] = $f['default'];
				}
			} elseif ( in_array( $f['type'], array( 'file', 'signature' ), true ) ) {
				if ( isset( $_FILES[ $name ]['name'] ) ) {
					$names = (array) $_FILES[ $name ]['name'];
					$errs  = isset( $_FILES[ $name ]['error'] ) ? (array) $_FILES[ $name ]['error'] : array();
					foreach ( $names as $i => $n ) {
						if ( is_scalar( $n ) && '' !== (string) $n && UPLOAD_ERR_NO_FILE !== (int) ( isset( $errs[ $i ] ) ? $errs[ $i ] : 0 ) ) {
							$vals[] = sanitize_text_field( (string) $n );
						}
					}
				}
			} elseif ( 'acceptance' === $f['type'] ) {
				if ( ! empty( $_POST[ $name ] ) && ! is_array( $_POST[ $name ] ) ) {
					$vals[] = 'yes';
				}
			} elseif ( isset( $_POST[ $name ] ) ) {
				foreach ( (array) wp_unslash( $_POST[ $name ] ) as $one ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized on the next line.
					if ( ! is_scalar( $one ) ) {
						continue;
					}
					$one = trim( sanitize_text_field( (string) $one ) );
					if ( '' !== $one ) {
						$vals[] = $one;
					}
				}
			}

			$out[ $name ] = $vals;
		}
		// phpcs:enable

		return $out;
	}

	/** 12.50 becomes "12.5", 3.0 becomes "3": numbers as they should look in an attribute or an email. */
	public static function trim_number( $n ) {
		$s = rtrim( rtrim( number_format( (float) $n, 6, '.', '' ), '0' ), '.' );
		return ( '' === $s || '-' === $s ) ? '0' : $s;
	}

	/** "9:5", "09:05" or "09:05:30" as "09:05"; empty when it is not a time of day. */
	public static function clean_time( $text ) {
		if ( preg_match( '/^\s*([01]?\d|2[0-3]):([0-5]?\d)(?::[0-5]?\d)?\s*$/', (string) $text, $m ) ) {
			return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
		}
		return '';
	}

	/**
	 * Turn the widget's repeater rows into clean field definitions.
	 * Both the widget (to draw the form) and this handler (to check the
	 * submission) use it, so they always agree.
	 */
	public static function normalize_fields( $items ) {
		$types  = array_keys( self::field_types() );
		$fields  = array();
		$used    = array();
		$pending = array(); // index in $fields => conditional-logic settings, resolved once every key is known.
		$ops     = array_keys( self::condition_operators() );

		foreach ( (array) $items as $i => $item ) {
			if ( empty( $item['_id'] ) ) {
				continue;
			}

			// A Step Break only splits the form into steps (see step_layout()); it holds no value.
			if ( isset( $item['field_type'] ) && 'step' === $item['field_type'] ) {
				continue;
			}

			$type  = ( isset( $item['field_type'] ) && in_array( $item['field_type'], $types, true ) ) ? $item['field_type'] : 'text';
			$label = isset( $item['label'] ) ? trim( wp_strip_all_tags( (string) $item['label'] ) ) : '';

			// The key is what you write in the email template, e.g. [email].
			$key = isset( $item['field_key'] ) ? sanitize_key( str_replace( '-', '_', (string) $item['field_key'] ) ) : '';
			if ( '' === $key ) {
				$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
			}
			if ( '' === $key ) {
				$key = 'field_' . ( $i + 1 );
			}
			$base = $key;
			$n    = 2;
			while ( isset( $used[ $key ] ) ) {
				$key = $base . '_' . $n++;
			}
			$used[ $key ] = true;

			$width = isset( $item['field_width'] ) ? (string) $item['field_width'] : '100';
			if ( ! in_array( $width, array( '100', '75', '66', '50', '33', '25' ), true ) ) {
				$width = '100';
			}

			$text_like = in_array( $type, array( 'text', 'email', 'tel', 'url', 'textarea', 'password' ), true );
			$is_file   = 'file' === $type;
			$is_sign   = 'signature' === $type;
			$is_range  = 'range' === $type;
			$is_choice = 'image_choice' === $type;
			$is_cc     = in_array( $type, array( 'phone_country', 'country' ), true );

			// Range slider: always has bounds and a starting value.
			$r_min = ( $is_range && isset( $item['num_min'] ) && is_numeric( $item['num_min'] ) ) ? (float) $item['num_min'] : 0.0;
			$r_max = ( $is_range && isset( $item['num_max'] ) && is_numeric( $item['num_max'] ) ) ? (float) $item['num_max'] : 100.0;
			if ( $r_max <= $r_min ) {
				$r_max = $r_min + 100;
			}
			$r_step = ( $is_range && isset( $item['range_step'] ) && is_numeric( $item['range_step'] ) && (float) $item['range_step'] > 0 ) ? (float) $item['range_step'] : 1.0;
			$r_def  = ( $is_range && isset( $item['default_value'] ) && is_numeric( $item['default_value'] ) ) ? (float) $item['default_value'] : ( $r_min + $r_max ) / 2;
			$r_def  = min( $r_max, max( $r_min, $r_def ) );

			$t_min = ( 'time' === $type && isset( $item['time_min'] ) ) ? self::clean_time( $item['time_min'] ) : '';
			$t_max = ( 'time' === $type && isset( $item['time_max'] ) ) ? self::clean_time( $item['time_max'] ) : '';
			$t_stp = ( 'time' === $type && isset( $item['time_step'] ) ) ? absint( $item['time_step'] ) : 0;

			$stars = ( 'rating' === $type && isset( $item['rating_max'] ) ) ? absint( $item['rating_max'] ) : 5;
			$stars = ( $stars >= 3 && $stars <= 10 ) ? $stars : 5;

			$cols = isset( $item['choice_cols'] ) ? absint( $item['choice_cols'] ) : 3;
			$cols = ( $cols >= 1 && $cols <= 6 ) ? $cols : 3;

			$only_cc = $is_cc && isset( $item['country_only'] ) ? Imagint_Form_Countries::parse_codes( $item['country_only'] ) : array();
			$pref_cc = $is_cc && isset( $item['country_pref'] ) ? Imagint_Form_Countries::parse_codes( $item['country_pref'] ) : array();
			$def_cc  = ( $is_cc && ! empty( $item['country_default'] ) && 'auto' !== $item['country_default'] ) ? strtoupper( (string) $item['country_default'] ) : '';
			if ( $is_cc && '' === $def_cc ) {
				$def_cc = Imagint_Form_Countries::site_default();
			}
			if ( $is_cc && null === Imagint_Form_Countries::get( $def_cc ) ) {
				$def_cc = 'US';
			}
			if ( $is_cc && $only_cc && ! in_array( $def_cc, $only_cc, true ) ) {
				$def_cc = $only_cc[0];
			}
			$max_files = isset( $item['file_max_files'] ) ? absint( $item['file_max_files'] ) : 0;
			$rows      = isset( $item['rows'] ) ? absint( $item['rows'] ) : 0;

			$fields[] = array(
				'id'          => (string) $item['_id'],
				'name'        => 'f_' . $item['_id'],
				'key'         => $key,
				'type'        => $type,
				'label'       => '' !== $label ? $label : $key,
				'placeholder' => isset( $item['placeholder'] ) ? wp_strip_all_tags( (string) $item['placeholder'] ) : '',
				'required'    => isset( $item['required'] ) && 'yes' === $item['required'],
				'width'       => $width,
				'options'     => $is_choice ? self::parse_image_choices( $item ) : ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ? self::parse_options( isset( $item['options'] ) ? $item['options'] : '' ) : array() ),
				'default'     => $is_range ? self::trim_number( $r_def ) : ( isset( $item['default_value'] ) ? wp_strip_all_tags( (string) $item['default_value'] ) : '' ),
				'text'        => isset( $item['acceptance_text'] ) ? (string) $item['acceptance_text'] : '',
				'help'        => isset( $item['help_text'] ) ? wp_kses( (string) $item['help_text'], self::help_html() ) : '',
				'min'         => $is_range ? self::trim_number( $r_min ) : ( 'time' === $type ? $t_min : ( ( 'number' === $type && isset( $item['num_min'] ) && is_numeric( $item['num_min'] ) ) ? (string) $item['num_min'] : '' ) ),
				'max'         => $is_range ? self::trim_number( $r_max ) : ( 'time' === $type ? $t_max : ( ( 'number' === $type && isset( $item['num_max'] ) && is_numeric( $item['num_max'] ) ) ? (string) $item['num_max'] : '' ) ),
				'step'        => $is_range ? self::trim_number( $r_step ) : ( 'time' === $type && $t_stp > 0 && $t_stp <= 120 ? (string) ( $t_stp * 60 ) : '' ),
				'unit'        => ( $is_range && isset( $item['range_unit'] ) ) ? wp_strip_all_tags( (string) $item['range_unit'] ) : '',
				'stars'       => $stars,
				'icon'        => ( 'rating' === $type && isset( $item['rating_icon'] ) && 'heart' === $item['rating_icon'] ) ? 'heart' : 'star',
				'pw_confirm'  => 'password' === $type && isset( $item['password_confirm'] ) && 'yes' === $item['password_confirm'],
				'pw_share'    => 'password' === $type && isset( $item['password_share'] ) && 'yes' === $item['password_share'],
				'choice_multi' => $is_choice && isset( $item['choice_multiple'] ) && 'yes' === $item['choice_multiple'],
				'choice_cols' => $cols,
				'choice_text' => ! isset( $item['choice_show_labels'] ) || 'yes' === $item['choice_show_labels'],
				'cc_default'  => $def_cc,
				'cc_explicit' => $is_cc && ! empty( $item['country_default'] ) && 'auto' !== $item['country_default'],
				'cc_only'     => $only_cc,
				'cc_pref'     => $pref_cc,
				'sign_height' => ( $is_sign && isset( $item['sign_height'] ) && absint( $item['sign_height'] ) >= 100 && absint( $item['sign_height'] ) <= 500 ) ? absint( $item['sign_height'] ) : 180,
				'min_length'  => ( $text_like && isset( $item['min_length'] ) ) ? absint( $item['min_length'] ) : 0,
				'max_length'  => ( $text_like && isset( $item['max_length'] ) ) ? absint( $item['max_length'] ) : 0,
				'rows'        => ( $rows >= 2 && $rows <= 20 ) ? $rows : 5,
				'inline'      => isset( $item['inline_options'] ) && 'yes' === $item['inline_options'],
				'autocomplete' => 'text' === $type ? self::guess_autocomplete( $key ) : '',
				'file_exts'   => $is_file ? Imagint_Form_Uploads::parse_extensions( isset( $item['file_exts'] ) ? $item['file_exts'] : '' ) : ( $is_sign ? array( 'png' ) : array() ),
				'file_max'    => $is_file ? Imagint_Form_Uploads::max_bytes( isset( $item['file_max_mb'] ) ? $item['file_max_mb'] : 5 ) : ( $is_sign ? Imagint_Form_Uploads::max_bytes( 1 ) : 0 ),
				'multiple'    => $is_file && isset( $item['file_multiple'] ) && 'yes' === $item['file_multiple'],
				'max_files'   => ( $max_files >= 1 && $max_files <= 10 ) ? $max_files : 3,
				'logic'       => null,
			);

			// Conditional logic: show or hide this field depending on other fields.
			if ( 'hidden' !== $type && isset( $item['cond_enable'] ) && 'yes' === $item['cond_enable'] ) {
				$rules = array();
				for ( $n = 1; $n <= self::MAX_RULES; $n++ ) {
					$rk = isset( $item[ 'cond_field_' . $n ] ) ? sanitize_key( str_replace( '-', '_', trim( (string) $item[ 'cond_field_' . $n ] ) ) ) : '';
					if ( '' === $rk ) {
						break; // Rules are filled in order; an empty one ends the list (as in the editor).
					}
					$op      = ( isset( $item[ 'cond_op_' . $n ] ) && in_array( $item[ 'cond_op_' . $n ], $ops, true ) ) ? $item[ 'cond_op_' . $n ] : 'eq';
					$rules[] = array(
						'key'   => $rk,
						'op'    => $op,
						'value' => isset( $item[ 'cond_value_' . $n ] ) ? trim( sanitize_text_field( (string) $item[ 'cond_value_' . $n ] ) ) : '',
					);
				}
				if ( $rules ) {
					$pending[ count( $fields ) - 1 ] = array(
						'action' => ( isset( $item['cond_action'] ) && 'hide' === $item['cond_action'] ) ? 'hide' : 'show',
						'match'  => ( isset( $item['cond_match'] ) && 'any' === $item['cond_match'] ) ? 'any' : 'all',
						'rules'  => $rules,
					);
				}
			}
		}

		// Point each rule at the field it names (by Field Key). Rules naming a missing field, or the field itself, are dropped.
		if ( $pending ) {
			$by_key = array();
			foreach ( $fields as $f ) {
				$by_key[ $f['key'] ] = $f['name'];
			}
			foreach ( $pending as $idx => $logic ) {
				$resolved = array();
				foreach ( $logic['rules'] as $r ) {
					if ( ! isset( $by_key[ $r['key'] ] ) || $by_key[ $r['key'] ] === $fields[ $idx ]['name'] ) {
						continue;
					}
					$resolved[] = array(
						'field' => $by_key[ $r['key'] ],
						'op'    => $r['op'],
						'value' => $r['value'],
					);
				}
				if ( $resolved ) {
					$logic['rules']          = $resolved;
					$fields[ $idx ]['logic'] = $logic;
				}
			}
		}

		return $fields;
	}

	/**
	 * Multi-step layout: which step each field sits in. Fields after a "Step Break" row belong
	 * to that step; fields above the first break form the first step. Hidden-type fields and
	 * steps without fields are left out. Used by the widget to draw the steps; the server does
	 * not need it to check a submission (every field is checked, whichever step it is on).
	 *
	 * @return array {
	 *     @type array $steps List of array( 'title' => string, 'desc' => string ).
	 *     @type array $of    Repeater row id => index in $steps.
	 * }
	 */
	public static function step_layout( $items ) {
		$steps = array();
		$of    = array();
		$cur   = -1;

		foreach ( (array) $items as $item ) {
			if ( empty( $item['_id'] ) ) {
				continue;
			}
			$type = isset( $item['field_type'] ) ? $item['field_type'] : '';

			if ( 'step' === $type ) {
				$title = isset( $item['step_title'] ) ? trim( wp_strip_all_tags( (string) $item['step_title'] ) ) : '';
				$desc  = isset( $item['step_description'] ) ? trim( wp_kses( (string) $item['step_description'], self::help_html() ) ) : '';
				if ( $cur >= 0 && 0 === $steps[ $cur ]['count'] ) {
					// Two breaks in a row: the later one names the step.
					$steps[ $cur ]['title'] = $title;
					$steps[ $cur ]['desc']  = $desc;
				} else {
					$steps[] = array( 'title' => $title, 'desc' => $desc, 'count' => 0 );
					$cur     = count( $steps ) - 1;
				}
				continue;
			}

			if ( 'hidden' === $type ) {
				continue;
			}

			if ( $cur < 0 ) {
				$steps[] = array( 'title' => '', 'desc' => '', 'count' => 0 );
				$cur     = 0;
			}
			$steps[ $cur ]['count']++;
			$of[ (string) $item['_id'] ] = $cur;
		}

		// Drop steps that ended up with no fields and renumber the rest.
		$map = array();
		$out = array();
		foreach ( $steps as $idx => $s ) {
			if ( $s['count'] < 1 ) {
				continue;
			}
			$map[ $idx ] = count( $out );
			$out[]       = array( 'title' => $s['title'], 'desc' => $s['desc'] );
		}
		foreach ( $of as $id => $idx ) {
			$of[ $id ] = isset( $map[ $idx ] ) ? $map[ $idx ] : 0;
		}

		return array( 'steps' => $out, 'of' => $of );
	}

	/* =====================================================
	 * Small utilities
	 * =================================================== */

	private function clean_output( $level ) {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
	}
}
