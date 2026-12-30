<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Shape Mask
 *
 * Adds an Advanced > Shape Mask section to widgets and containers:
 *  - Ready-made shapes (circle, hexagon, star, arrow, speech bubble, slanted
 *    edges, zigzag, torn edge, blobs, waves and more).
 *  - A custom clip-path (polygon(), inset(), circle()...) typed by hand.
 *  - Your own SVG / PNG as a mask.
 *  - A different shape on hover, with a smooth transition.
 *  - A different shape (or none) per device.
 *  - "Apply to": the whole element, or only the picture inside it.
 *
 * No JavaScript and no extra stylesheet: everything is written by Elementor as
 * normal CSS rules, so the extension adds nothing to the page weight.
 *
 * Note: clip-path / mask also cuts off box-shadow. For a shadow, put the
 * element inside a container and give that container a CSS drop-shadow filter.
 */
class Imagint_Extend_Shape_Mask {

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
	}

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' !== $element->get_name() ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}

		$this->register_controls( $element, $section_id );
	}

	/* -----------------------------------------------------------------
	 * Shape library
	 * --------------------------------------------------------------- */

	/**
	 * Clip-path shapes: key => array( label, css clip-path value ).
	 *
	 * @return array
	 */
	private function clip_shapes() {
		// Zigzag bottom edge: 10 teeth.
		$zig = array( '0 0', '100% 0' );
		for ( $i = 10; $i >= 0; $i-- ) {
			$zig[] = ( $i * 10 ) . '% ' . ( 0 === $i % 2 ? '100%' : '90%' );
		}

		// Torn bottom edge: fixed irregular heights, so it looks the same every time.
		$tear_y = array( 96, 90, 97, 88, 95, 91, 98, 89, 94, 92, 97, 90, 96, 88, 95, 92, 98, 91, 96, 93 );
		$torn   = array( '0 0', '100% 0' );
		$count  = count( $tear_y );
		for ( $i = $count - 1; $i >= 0; $i-- ) {
			$torn[] = round( ( $i + 1 ) * 100 / $count ) . '% ' . $tear_y[ $i ] . '%';
		}
		$torn[] = '0 ' . $tear_y[0] . '%';

		return array(
			'circle'       => array( __( 'Circle', 'elementor-addon' ), 'circle(50% at 50% 50%)' ),
			'ellipse'      => array( __( 'Ellipse / oval', 'elementor-addon' ), 'inset(0 round 50%)' ),
			'square'       => array( __( 'Square (no rounding)', 'elementor-addon' ), 'inset(0 round 0)' ),
			'rounded'      => array( __( 'Rounded corners', 'elementor-addon' ), 'inset(0 round 24px)' ),
			'pill'         => array( __( 'Pill', 'elementor-addon' ), 'inset(0 round 999px)' ),
			'arch'         => array( __( 'Arch (round top)', 'elementor-addon' ), 'inset(0 round 50% 50% 0 0)' ),
			'leaf'         => array( __( 'Leaf', 'elementor-addon' ), 'inset(0 round 0 50% 0 50%)' ),
			'triangle'     => array( __( 'Triangle (up)', 'elementor-addon' ), 'polygon(50% 0, 100% 100%, 0 100%)' ),
			'triangle-dn'  => array( __( 'Triangle (down)', 'elementor-addon' ), 'polygon(0 0, 100% 0, 50% 100%)' ),
			'diamond'      => array( __( 'Diamond', 'elementor-addon' ), 'polygon(50% 0, 100% 50%, 50% 100%, 0 50%)' ),
			'pentagon'     => array( __( 'Pentagon', 'elementor-addon' ), 'polygon(50% 0, 100% 38%, 82% 100%, 18% 100%, 0 38%)' ),
			'hexagon'      => array( __( 'Hexagon', 'elementor-addon' ), 'polygon(25% 5%, 75% 5%, 100% 50%, 75% 95%, 25% 95%, 0 50%)' ),
			'octagon'      => array( __( 'Octagon', 'elementor-addon' ), 'polygon(30% 0, 70% 0, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0 70%, 0 30%)' ),
			'star'         => array( __( 'Star', 'elementor-addon' ), 'polygon(50% 0, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%)' ),
			'cross'        => array( __( 'Cross / plus', 'elementor-addon' ), 'polygon(33% 0, 67% 0, 67% 33%, 100% 33%, 100% 67%, 67% 67%, 67% 100%, 33% 100%, 33% 67%, 0 67%, 0 33%, 33% 33%)' ),
			'parallelogram' => array( __( 'Parallelogram', 'elementor-addon' ), 'polygon(25% 0, 100% 0, 75% 100%, 0 100%)' ),
			'trapezoid'    => array( __( 'Trapezoid', 'elementor-addon' ), 'polygon(20% 0, 80% 0, 100% 100%, 0 100%)' ),
			'arrow'        => array( __( 'Arrow (right)', 'elementor-addon' ), 'polygon(0 20%, 60% 20%, 60% 0, 100% 50%, 60% 100%, 60% 80%, 0 80%)' ),
			'chevron'      => array( __( 'Chevron', 'elementor-addon' ), 'polygon(75% 0, 100% 50%, 75% 100%, 0 100%, 25% 50%, 0 0)' ),
			'bubble'       => array( __( 'Speech bubble', 'elementor-addon' ), 'polygon(0 0, 100% 0, 100% 75%, 75% 75%, 75% 100%, 50% 75%, 0 75%)' ),
			'cut-corners'  => array( __( 'Cut corners (ticket)', 'elementor-addon' ), 'polygon(0 0, 85% 0, 100% 15%, 100% 100%, 15% 100%, 0 85%)' ),
			'slant-bottom' => array( __( 'Slanted bottom edge', 'elementor-addon' ), 'polygon(0 0, 100% 0, 100% 85%, 0 100%)' ),
			'slant-top'    => array( __( 'Slanted top edge', 'elementor-addon' ), 'polygon(0 15%, 100% 0, 100% 100%, 0 100%)' ),
			'slant-both'   => array( __( 'Slanted top and bottom', 'elementor-addon' ), 'polygon(0 10%, 100% 0, 100% 90%, 0 100%)' ),
			'zigzag'       => array( __( 'Zigzag bottom edge', 'elementor-addon' ), 'polygon(' . implode( ', ', $zig ) . ')' ),
			'torn'         => array( __( 'Torn paper bottom edge', 'elementor-addon' ), 'polygon(' . implode( ', ', $torn ) . ')' ),
		);
	}

	/**
	 * Mask shapes drawn as SVG: key => array( label, svg markup ).
	 * They stretch to the size of the element.
	 *
	 * @return array
	 */
	private function mask_shapes() {
		$open = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' preserveAspectRatio='none'>";

		return array(
			'blob-1'      => array(
				__( 'Blob 1', 'elementor-addon' ),
				$open . "<path d='M83 22C93 38 98 58 88 74C78 90 56 98 38 92C20 86 6 68 6 50C6 30 22 10 42 6C60 3 73 7 83 22Z'/></svg>",
			),
			'blob-2'      => array(
				__( 'Blob 2', 'elementor-addon' ),
				$open . "<path d='M72 12C88 20 97 40 94 60C91 80 72 96 50 95C28 94 8 80 5 58C2 36 18 14 40 8C52 5 62 7 72 12Z'/></svg>",
			),
			'wave-bottom' => array(
				__( 'Wave bottom edge', 'elementor-addon' ),
				$open . "<path d='M0 0H100V90Q87.5 100 75 90T50 90T25 90T0 90Z'/></svg>",
			),
			'wave-top'    => array(
				__( 'Wave top edge', 'elementor-addon' ),
				$open . "<path d='M0 100H100V10Q87.5 20 75 10T50 10T25 10T0 10Z'/></svg>",
			),
			'wave-both'   => array(
				__( 'Wave top and bottom', 'elementor-addon' ),
				$open . "<path d='M0 8Q12.5 0 25 8T50 8T75 8T100 8V92Q87.5 100 75 92T50 92T25 92T0 92Z'/></svg>",
			),
		);
	}

	/**
	 * CSS declarations for a clip-path value.
	 */
	private function clip_decl( $value ) {
		return 'clip-path:' . $value . ';-webkit-clip-path:' . $value . ';-webkit-mask-image:none;mask-image:none;';
	}

	/**
	 * CSS declarations for an SVG mask.
	 */
	private function mask_decl( $svg ) {
		$url = 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';

		return 'clip-path:none;-webkit-clip-path:none;'
			. '-webkit-mask-image:' . $url . ';mask-image:' . $url . ';'
			. '-webkit-mask-size:100% 100%;mask-size:100% 100%;'
			. '-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;';
	}

	/**
	 * Options (for the dropdown) and dictionary (value => CSS) for one control.
	 *
	 * @param bool $with_off Add the "Off / reset" entry at the top.
	 * @return array array( options, dictionary )
	 */
	private function shape_choices( $with_off = true ) {
		$options    = array();
		$dictionary = array();

		if ( $with_off ) {
			$options['']     = __( '— Off —', 'elementor-addon' );
			$options['none'] = __( 'None (remove the shape on this device)', 'elementor-addon' );
			$dictionary['none'] = 'clip-path:none;-webkit-clip-path:none;-webkit-mask-image:none;mask-image:none;';
		}

		foreach ( $this->clip_shapes() as $key => $shape ) {
			$options[ $key ]    = $shape[0];
			$dictionary[ $key ] = $this->clip_decl( $shape[1] );
		}

		foreach ( $this->mask_shapes() as $key => $shape ) {
			$options[ $key ]    = $shape[0];
			$dictionary[ $key ] = $this->mask_decl( $shape[1] );
		}

		return array( $options, $dictionary );
	}

	/* -----------------------------------------------------------------
	 * Controls
	 * --------------------------------------------------------------- */

	public function register_controls( $element, $args ) {
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'imagint_shape' ) ) ) {
			return;
		}

		$manager      = \Elementor\Controls_Manager::class;
		$is_container = 'container' === $element->get_name();

		// Where the shape is drawn. Containers always use the whole element.
		$el  = '{{WRAPPER}}.imagint-shape-on-element';
		$img = '{{WRAPPER}}.imagint-shape-on-image img';

		list( $options, $dictionary ) = $this->shape_choices( true );

		// Two extra choices that are driven by their own controls below.
		$options['custom']    = __( 'Custom clip-path (type it)', 'elementor-addon' );
		$options['image']     = __( 'My own image / SVG mask', 'elementor-addon' );
		$dictionary['custom'] = '--imagint-shape:custom;-webkit-mask-image:none;mask-image:none;';
		$dictionary['image']  = '--imagint-shape:image;clip-path:none;-webkit-clip-path:none;';

		$selectors_main = array( $el => '{{VALUE}}' );
		if ( ! $is_container ) {
			$selectors_main[ $img ] = '{{VALUE}}';
		}

		$element->start_controls_section(
			'imagint_shape_section',
			array(
				'label' => __( 'Shape Mask', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		/* -------- Apply to -------- */
		if ( ! $is_container ) {
			$element->add_control(
				'imagint_shape_target',
				array(
					'label'        => __( 'Apply To', 'elementor-addon' ),
					'type'         => $manager::SELECT,
					'default'      => in_array( $element->get_name(), array( 'image' ), true ) ? 'image' : 'element',
					'options'      => array(
						'element' => __( 'The whole element', 'elementor-addon' ),
						'image'   => __( 'The picture inside only', 'elementor-addon' ),
					),
					'description'  => __( 'For an Image widget choose "The picture inside only", so the shape follows the picture and not the full-width box around it.', 'elementor-addon' ),
					'prefix_class' => 'imagint-shape-on-',
				)
			);
		} else {
			$element->add_control(
				'imagint_shape_target',
				array(
					'type'         => $manager::HIDDEN,
					'default'      => 'element',
					'prefix_class' => 'imagint-shape-on-',
				)
			);
		}

		/* -------- Shape -------- */
		$element->add_responsive_control(
			'imagint_shape',
			array(
				'label'                => __( 'Shape', 'elementor-addon' ),
				'type'                 => $manager::SELECT,
				'default'              => '',
				'options'              => $options,
				'selectors_dictionary' => $dictionary,
				'selectors'            => $selectors_main,
				'description'          => __( 'You can pick a different shape (or "None") for tablet and mobile with the device icon.', 'elementor-addon' ),
			)
		);

		/* -------- Custom clip-path -------- */
		$custom_selectors = array(
			$el => 'clip-path: {{VALUE}}; -webkit-clip-path: {{VALUE}};',
		);
		if ( ! $is_container ) {
			$custom_selectors[ $img ] = 'clip-path: {{VALUE}}; -webkit-clip-path: {{VALUE}};';
		}

		$element->add_control(
			'imagint_shape_custom',
			array(
				'label'       => __( 'Custom Clip-path', 'elementor-addon' ),
				'type'        => $manager::TEXTAREA,
				'rows'        => 3,
				'placeholder' => 'polygon(50% 0, 100% 50%, 50% 100%, 0 50%)',
				'description' => __( 'Any CSS clip-path value: polygon(), inset(), circle(), ellipse() or path(). Tip: Clippy (bennettfeely.com/clippy) draws one for you.', 'elementor-addon' ),
				'condition'   => array( 'imagint_shape' => 'custom' ),
				'selectors'   => $custom_selectors,
			)
		);

		/* -------- Own image / SVG mask -------- */
		$mask_img_el  = '-webkit-mask-image: url({{URL}}); mask-image: url({{URL}});';
		$mask_img_sel = array( $el => $mask_img_el );
		if ( ! $is_container ) {
			$mask_img_sel[ $img ] = $mask_img_el;
		}

		$element->add_control(
			'imagint_shape_mask_image',
			array(
				'label'       => __( 'Mask Image', 'elementor-addon' ),
				'type'        => $manager::MEDIA,
				'media_types' => array( 'image', 'svg' ),
				'description' => __( 'A PNG or SVG. The filled (non-transparent) part of the file stays visible; the rest is hidden. A black shape on a transparent background works best.', 'elementor-addon' ),
				'condition'   => array( 'imagint_shape' => 'image' ),
				'selectors'   => $mask_img_sel,
			)
		);

		$mask_prop_selectors = function ( $css ) use ( $el, $img, $is_container ) {
			$out = array( $el => $css );
			if ( ! $is_container ) {
				$out[ $img ] = $css;
			}
			return $out;
		};

		$element->add_control(
			'imagint_shape_mask_size',
			array(
				'label'     => __( 'Mask Size', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'contain',
				'options'   => array(
					'contain'  => __( 'Fit inside (contain)', 'elementor-addon' ),
					'cover'    => __( 'Fill (cover)', 'elementor-addon' ),
					'100% 100%' => __( 'Stretch to the element', 'elementor-addon' ),
					'auto'     => __( 'Original size', 'elementor-addon' ),
				),
				'condition' => array( 'imagint_shape' => 'image' ),
				'selectors' => $mask_prop_selectors( '-webkit-mask-size: {{VALUE}}; mask-size: {{VALUE}};' ),
			)
		);

		$element->add_control(
			'imagint_shape_mask_position',
			array(
				'label'     => __( 'Mask Position', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => __( 'Center', 'elementor-addon' ),
					'top center'    => __( 'Top', 'elementor-addon' ),
					'bottom center' => __( 'Bottom', 'elementor-addon' ),
					'center left'   => __( 'Left', 'elementor-addon' ),
					'center right'  => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array( 'imagint_shape' => 'image' ),
				'selectors' => $mask_prop_selectors( '-webkit-mask-position: {{VALUE}}; mask-position: {{VALUE}};' ),
			)
		);

		$element->add_control(
			'imagint_shape_mask_repeat',
			array(
				'label'     => __( 'Mask Repeat', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'no-repeat',
				'options'   => array(
					'no-repeat' => __( 'No repeat', 'elementor-addon' ),
					'repeat'    => __( 'Repeat', 'elementor-addon' ),
					'repeat-x'  => __( 'Repeat horizontally', 'elementor-addon' ),
					'repeat-y'  => __( 'Repeat vertically', 'elementor-addon' ),
				),
				'condition' => array( 'imagint_shape' => 'image' ),
				'selectors' => $mask_prop_selectors( '-webkit-mask-repeat: {{VALUE}}; mask-repeat: {{VALUE}};' ),
			)
		);

		/* -------- Hover -------- */
		list( $hover_options, $hover_dictionary ) = $this->shape_choices( false );
		$hover_options    = array( '' => __( '— Same as normal —', 'elementor-addon' ) ) + $hover_options;
		$hover_options['custom']     = __( 'Custom clip-path (type it)', 'elementor-addon' );
		$hover_dictionary['custom']  = '';

		$hover_selectors = array( '{{WRAPPER}}.imagint-shape-on-element:hover' => '{{VALUE}}' );
		if ( ! $is_container ) {
			$hover_selectors['{{WRAPPER}}.imagint-shape-on-image:hover img'] = '{{VALUE}}';
		}

		$element->add_control(
			'imagint_shape_hover_heading',
			array(
				'label'     => __( 'On Hover', 'elementor-addon' ),
				'type'      => $manager::HEADING,
				'separator' => 'before',
			)
		);

		$element->add_control(
			'imagint_shape_hover',
			array(
				'label'                => __( 'Shape on Hover', 'elementor-addon' ),
				'type'                 => $manager::SELECT,
				'default'              => '',
				'options'              => $hover_options,
				'selectors_dictionary' => $hover_dictionary,
				'selectors'            => $hover_selectors,
				'description'          => __( 'For a smooth change, choose a hover shape of the same kind as the normal one: for example Square to Circle, or Ellipse to Rounded corners. Shapes with a different number of points switch instantly.', 'elementor-addon' ),
			)
		);

		$hover_custom_selectors = array(
			'{{WRAPPER}}.imagint-shape-on-element:hover' => 'clip-path: {{VALUE}}; -webkit-clip-path: {{VALUE}};',
		);
		if ( ! $is_container ) {
			$hover_custom_selectors['{{WRAPPER}}.imagint-shape-on-image:hover img'] = 'clip-path: {{VALUE}}; -webkit-clip-path: {{VALUE}};';
		}

		$element->add_control(
			'imagint_shape_hover_custom',
			array(
				'label'       => __( 'Custom Hover Clip-path', 'elementor-addon' ),
				'type'        => $manager::TEXTAREA,
				'rows'        => 3,
				'placeholder' => 'polygon(50% 0, 100% 50%, 50% 100%, 0 50%)',
				'condition'   => array( 'imagint_shape_hover' => 'custom' ),
				'selectors'   => $hover_custom_selectors,
			)
		);

		$transition = 'transition: clip-path {{SIZE}}s ease, -webkit-clip-path {{SIZE}}s ease;';
		$speed_sel  = array( $el => $transition );
		if ( ! $is_container ) {
			$speed_sel[ $img ] = $transition;
		}

		$element->add_control(
			'imagint_shape_speed',
			array(
				'label'      => __( 'Transition Time (s)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 2, 'step' => 0.05 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 0.4 ),
				'condition'  => array( 'imagint_shape_hover!' => '' ),
				'selectors'  => $speed_sel,
			)
		);

		$element->end_controls_section();
	}
}

new Imagint_Extend_Shape_Mask();
