<?php
/**
 * Per-device switches for the animation extensions (Stagger, Hover Effects, Animated Gradient).
 *
 * Each of them gets two switches in its Advanced section, "Turn off on tablet" and "Turn off on
 * mobile" (desktop always stays on, like Elementor's own "Hide on" list). Magic Scroll has its
 * own "Apply Effects On" list; this class is for the three that did not have one.
 *
 * How it works:
 *  - Every switch adds a class (prefix_class), for example imagint-hfx-off-tablet-yes, so the
 *    Elementor editor shows the result live while you resize the preview.
 *  - The screen sizes come from the site's real Elementor breakpoints (custom breakpoints
 *    included), so the CSS printed here always agrees with the rest of the page.
 *  - gate_css() writes the "on" rules once per screen size, and adds a :not(.off-class) guard in
 *    the tablet and mobile blocks. The guard sits inside :where(), so it adds no specificity and
 *    the rules keep ranking exactly as before.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Device_Switch {

	/** Devices that can be switched off, in the order they are shown. Desktop is always on. */
	const SWITCHABLE = array( 'tablet', 'mobile' );

	/** All three, widest screens last in the CSS so the smaller ones can override. */
	const DEVICES = array( 'desktop', 'tablet', 'mobile' );

	/**
	 * Largest width (px) of mobile and of tablet, from Elementor's breakpoints.
	 *
	 * @return int[] array( 'mobile' => 767, 'tablet' => 1024 )
	 */
	public static function breakpoints() {
		$out = array(
			'mobile' => 767,
			'tablet' => 1024,
		);

		try {
			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->breakpoints ) ) {
				$manager = \Elementor\Plugin::$instance->breakpoints;
				if ( method_exists( $manager, 'get_breakpoints_config' ) ) {
					$config = $manager->get_breakpoints_config();
					foreach ( array_keys( $out ) as $key ) {
						if ( ! empty( $config[ $key ]['value'] ) && (int) $config[ $key ]['value'] > 0 ) {
							$out[ $key ] = (int) $config[ $key ]['value'];
						}
					}
				}
			}
		} catch ( \Throwable $e ) {
			return $out;
		}

		// A broken setup (tablet not wider than mobile) would make the ranges overlap.
		if ( $out['tablet'] <= $out['mobile'] ) {
			$out['tablet'] = $out['mobile'] + 1;
		}

		return $out;
	}

	/**
	 * The media condition of each screen size. They follow each other without a gap, and the
	 * ".98" keeps fractional widths (some zoomed or high density screens) from falling between.
	 *
	 * @param int|null $mobile_max Largest mobile width; null reads Elementor.
	 * @param int|null $tablet_max Largest tablet width; null reads Elementor.
	 * @return string[] device => media condition
	 */
	public static function ranges( $mobile_max = null, $tablet_max = null ) {
		if ( null === $mobile_max || null === $tablet_max ) {
			$bp         = self::breakpoints();
			$mobile_max = null === $mobile_max ? $bp['mobile'] : $mobile_max;
			$tablet_max = null === $tablet_max ? $bp['tablet'] : $tablet_max;
		}
		$mobile_max = max( 1, (int) $mobile_max );
		$tablet_max = max( $mobile_max + 1, (int) $tablet_max );

		return array(
			'desktop' => '(min-width:' . ( $tablet_max + 1 ) . 'px)',
			'tablet'  => '(min-width:' . ( $mobile_max + 1 ) . 'px) and (max-width:' . $tablet_max . '.98px)',
			'mobile'  => '(max-width:' . $mobile_max . '.98px)',
		);
	}

	/** Name of the control that turns the effect off on a device, e.g. imagint_hfx_off_tablet. */
	public static function control_name( $control_prefix, $device ) {
		return rtrim( $control_prefix, '_' ) . '_off_' . $device;
	}

	/** Class the switch puts on the element, e.g. imagint-hfx-off-tablet-yes. */
	public static function off_class( $class_prefix, $device ) {
		return rtrim( $class_prefix, '-' ) . '-off-' . $device . '-yes';
	}

	/**
	 * Add the two switches to a section being built.
	 *
	 * @param object $element        The Elementor element.
	 * @param string $control_prefix e.g. "imagint_hfx_".
	 * @param string $class_prefix   e.g. "imagint-hfx".
	 * @param array  $condition      Controls condition (the section's "enabled" switch).
	 * @param array  $extra          Extra control arguments, for example 'conditions' for an "or" rule.
	 */
	public static function add_controls( $element, $control_prefix, $class_prefix, array $condition = array(), array $extra = array() ) {
		$manager = \Elementor\Controls_Manager::class;
		$labels  = array(
			'tablet' => __( 'Turn Off On Tablet', 'elementor-addon' ),
			'mobile' => __( 'Turn Off On Mobile', 'elementor-addon' ),
		);

		foreach ( self::SWITCHABLE as $i => $device ) {
			$args = array(
				'label'        => $labels[ $device ],
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => rtrim( $class_prefix, '-' ) . '-off-' . $device . '-',
			);
			if ( $condition ) {
				$args['condition'] = $condition;
			}
			$args = array_merge( $args, $extra );
			if ( 0 === $i ) {
				$args['separator']   = 'before';
				$args['description'] = __( 'Uses your Elementor breakpoints. Resize the preview to see it. Desktop always keeps the effect.', 'elementor-addon' );
			}
			$element->add_control( self::control_name( $control_prefix, $device ), $args );
		}
	}

	/**
	 * Devices the effect is on for, from an element's settings.
	 *
	 * @param array  $settings       get_settings_for_display().
	 * @param string $control_prefix e.g. "imagint_hfx_".
	 * @return string[] Some of desktop, tablet, mobile (desktop is always there).
	 */
	public static function allowed( $settings, $control_prefix ) {
		$out = array( 'desktop' );
		foreach ( self::SWITCHABLE as $device ) {
			$key = self::control_name( $control_prefix, $device );
			if ( empty( $settings[ $key ] ) || 'yes' !== $settings[ $key ] ) {
				$out[] = $device;
			}
		}
		return $out;
	}

	/** True when every device is on, so nothing needs to be limited. */
	public static function is_everywhere( array $devices ) {
		return count( array_intersect( self::DEVICES, $devices ) ) === count( self::DEVICES );
	}

	/**
	 * Media conditions of the devices that are on, in a comma list: also what window.matchMedia() takes.
	 *
	 * @param string[] $devices Devices that are on.
	 * @return string
	 */
	public static function media( array $devices, $mobile_max = null, $tablet_max = null ) {
		$ranges = self::ranges( $mobile_max, $tablet_max );
		$list   = array();
		foreach ( self::DEVICES as $device ) {
			if ( in_array( $device, $devices, true ) ) {
				$list[] = $ranges[ $device ];
			}
		}
		return implode( ', ', $list );
	}

	/**
	 * Rules that apply only where the effect is on.
	 *
	 * @param string   $class_prefix e.g. "imagint-hfx".
	 * @param string[] $rules        Selector => declarations. Put %g right after the class that
	 *                               carries the effect; it becomes the off guard (or nothing on desktop).
	 * @param string   $extra_media  Optional extra condition added to every block, e.g. "(hover: hover)".
	 * @return string CSS
	 */
	public static function gate_css( $class_prefix, array $rules, $extra_media = '', $mobile_max = null, $tablet_max = null ) {
		$ranges = self::ranges( $mobile_max, $tablet_max );
		$css    = '';
		foreach ( self::DEVICES as $device ) {
			$guard = 'desktop' === $device ? '' : ':where(:not(.' . self::off_class( $class_prefix, $device ) . '))';
			$body  = '';
			foreach ( $rules as $selector => $declarations ) {
				$body .= str_replace( '%g', $guard, $selector ) . '{' . $declarations . '}';
			}
			$css .= '@media ' . ( '' !== $extra_media ? $extra_media . ' and ' : '' ) . $ranges[ $device ] . '{' . $body . '}';
		}
		return $css;
	}

	/**
	 * Rules that apply only where the effect is OFF (tablet and mobile).
	 *
	 * @param string   $class_prefix e.g. "imagint-hfx".
	 * @param string[] $rules        Selector => declarations. %c is the off class (with its dot).
	 * @return string CSS
	 */
	public static function off_css( $class_prefix, array $rules, $mobile_max = null, $tablet_max = null ) {
		$ranges = self::ranges( $mobile_max, $tablet_max );
		$css    = '';
		foreach ( self::SWITCHABLE as $device ) {
			$body = '';
			foreach ( $rules as $selector => $declarations ) {
				$body .= str_replace( '%c', '.' . self::off_class( $class_prefix, $device ), $selector ) . '{' . $declarations . '}';
			}
			$css .= '@media ' . $ranges[ $device ] . '{' . $body . '}';
		}
		return $css;
	}
}
