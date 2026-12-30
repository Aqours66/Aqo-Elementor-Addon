<?php
/**
 * Text Path Widget
 *
 * Text that follows a curve: a wave, an arch, a smile, a circle (badge / stamp text) or any
 * SVG path the user pastes. The text stays real, selectable text (good for search engines and
 * screen readers), can be a link, and a circle can turn slowly.
 *
 * The drawing is one inline SVG, so it scales with the width of the widget. Font size is in
 * "path units": it is relative to the drawing, not to the screen, so the text always fits the
 * curve at every width.
 *
 * Pure SVG + CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Text_Path_Widget extends Imagint_Base_Widget {

	/** Counts the widgets printed in this request, so every path id is unique. */
	private static $printed = 0;

	public function get_name() {
		return 'imagint_text_path';
	}

	public function get_title() {
		return __( 'Text Path', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-t-letter';
	}

	public function get_keywords() {
		return array( 'text', 'path', 'curve', 'curved', 'circle', 'round', 'wave', 'arc', 'badge', 'stamp', 'svg', 'typography' );
	}

	public function get_style_depends(): array {
		return array( 'text-path-style' );
	}

	/**
	 * Built-in curves. Each one has a drawing size (viewBox) and the path text runs along.
	 * Text sits on the left of the direction of travel, i.e. above an open curve and outside a
	 * clockwise circle.
	 */
	private static function shapes() {
		return array(
			'wave'          => array(
				'label' => __( 'Wave', 'elementor-addon' ),
				'box'   => '0 0 400 200',
				'd'     => 'M 10,110 C 70,20 130,20 200,110 S 330,200 390,110',
			),
			'arch'          => array(
				'label' => __( 'Arch (curves up)', 'elementor-addon' ),
				'box'   => '0 0 400 200',
				'd'     => 'M 10,170 Q 200,-30 390,170',
			),
			'smile'         => array(
				'label' => __( 'Smile (curves down)', 'elementor-addon' ),
				'box'   => '0 0 400 200',
				'd'     => 'M 10,40 Q 200,240 390,40',
			),
			'circle'        => array(
				'label' => __( 'Circle, text outside', 'elementor-addon' ),
				'box'   => '0 0 300 300',
				'd'     => 'M 40,150 A 110,110 0 1,1 260,150 A 110,110 0 1,1 40,150',
			),
			'circle_inside' => array(
				'label' => __( 'Circle, text inside', 'elementor-addon' ),
				'box'   => '0 0 300 300',
				'd'     => 'M 40,150 A 110,110 0 1,0 260,150 A 110,110 0 1,0 40,150',
			),
			'custom'        => array(
				'label' => __( 'My own SVG path', 'elementor-addon' ),
				'box'   => '0 0 400 200',
				'd'     => '',
			),
		);
	}

	protected function register_controls() {

		$shapes  = self::shapes();
		$options = array();
		foreach ( $shapes as $slug => $shape ) {
			$options[ $slug ] = $shape['label'];
		}

		/* ---------------- Content: Text ---------------- */
		$this->start_controls_section(
			'section_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Text that follows a curve', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'repeat',
			array(
				'label'       => __( 'Repeat The Text', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 30,
				'step'        => 1,
				'default'     => 1,
				'description' => __( 'Say it several times, to fill a circle for example.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'separator',
			array(
				'label'       => __( 'Between Repeats', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => ' • ',
				'description' => __( 'Only used when the text is repeated. Spaces count.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Path ---------------- */
		$this->start_controls_section(
			'section_path',
			array(
				'label' => __( 'Curve', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'wave',
				'options' => $options,
			)
		);

		$this->add_control(
			'custom_path',
			array(
				'label'       => __( 'SVG Path Data', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'label_block' => true,
				'placeholder' => 'M 10,100 C 100,0 300,200 390,100',
				'description' => __( 'The d="..." value of a path from Figma, Illustrator or Inkscape. The text runs from the start of the path to its end.', 'elementor-addon' ),
				'condition'   => array( 'shape' => 'custom' ),
			)
		);

		$this->add_control(
			'custom_box',
			array(
				'label'       => __( 'Drawing Size (viewBox)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '0 0 400 200',
				'description' => __( 'Four numbers: left, top, width, height of the area your path lives in.', 'elementor-addon' ),
				'condition'   => array( 'shape' => 'custom' ),
			)
		);

		$this->add_control(
			'align',
			array(
				'label'       => __( 'Text Sits At', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'center',
				'options'     => array(
					'start'  => __( 'Start of the curve', 'elementor-addon' ),
					'center' => __( 'Middle of the curve', 'elementor-addon' ),
					'end'    => __( 'End of the curve', 'elementor-addon' ),
				),
				'description' => __( 'On a circle the middle is the top (or the bottom for text inside).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'offset',
			array(
				'label'       => __( 'Move Along The Curve', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => -50, 'max' => 100 ) ),
				'default'     => array( 'size' => 0, 'unit' => '%' ),
				'description' => __( 'Slides the text along the curve. On a circle it turns the text around.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_guide',
			array(
				'label'        => __( 'Draw The Curve Itself', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows the line the text runs along, under the text.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Motion ---------------- */
		$this->start_controls_section(
			'section_motion',
			array(
				'label' => __( 'Motion', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'spin',
			array(
				'label'       => __( 'Turn Slowly', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none' => __( 'No', 'elementor-addon' ),
					'cw'   => __( 'Clockwise', 'elementor-addon' ),
					'ccw'  => __( 'Counter-clockwise', 'elementor-addon' ),
				),
				'description' => __( 'Turns the whole drawing. Best with a circle. Visitors who ask their device for reduced motion see it still.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'spin_duration',
			array(
				'label'      => __( 'Seconds For One Turn', 'elementor-addon' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 3,
				'max'        => 120,
				'step'       => 1,
				'default'    => 20,
				'selectors'  => array( '{{WRAPPER}} .itp' => '--itp-dur: {{VALUE}}s;' ),
				'condition'  => array( 'spin!' => 'none' ),
			)
		);

		$this->add_control(
			'spin_pause',
			array(
				'label'        => __( 'Pause On Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'spin!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .itp-text',
				'exclude'  => array( 'font_size', 'line_height', 'text_decoration' ),
			)
		);

		$this->add_responsive_control(
			'font_size',
			array(
				'label'       => __( 'Font Size', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 6, 'max' => 120 ) ),
				'default'     => array( 'size' => 28, 'unit' => 'px' ),
				'description' => __( 'Measured inside the drawing, so the text grows and shrinks with the widget and always fits the curve.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .itp-text' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .itp-text' => 'fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'text_color_hover',
			array(
				'label'       => __( 'Hover Color (When It Is A Link)', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array( '{{WRAPPER}} .itp-link:hover .itp-text, {{WRAPPER}} .itp-link:focus-visible .itp-text' => 'fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'stroke_color',
			array(
				'label'     => __( 'Outline Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .itp-text' => 'stroke: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'stroke_width',
			array(
				'label'      => __( 'Outline Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10, 'step' => 0.5 ) ),
				'selectors'  => array( '{{WRAPPER}} .itp-text' => 'stroke-width: {{SIZE}}{{UNIT}}; paint-order: stroke fill;' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Drawing ---------------- */
		$this->start_controls_section(
			'section_style_drawing',
			array(
				'label' => __( 'Drawing', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'vw' ),
				'range'      => array(
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'px' => array( 'min' => 100, 'max' => 1400 ),
					'vw' => array( 'min' => 10, 'max' => 100 ),
				),
				'default'    => array( 'size' => 100, 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .itp-svg' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'drawing_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .itp' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'guide_color',
			array(
				'label'     => __( 'Curve Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#cbd5e1',
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .itp-guide' => 'stroke: {{VALUE}};' ),
				'condition' => array( 'show_guide' => 'yes' ),
			)
		);

		$this->add_control(
			'guide_width',
			array(
				'label'      => __( 'Curve Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0.5, 'max' => 12, 'step' => 0.5 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .itp-guide' => 'stroke-width: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_guide' => 'yes' ),
			)
		);

		$this->add_control(
			'guide_style',
			array(
				'label'     => __( 'Curve Line', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'solid'  => __( 'Solid', 'elementor-addon' ),
					'dashed' => __( 'Dashed', 'elementor-addon' ),
					'dotted' => __( 'Dotted', 'elementor-addon' ),
				),
				'condition' => array( 'show_guide' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Keep only what a path "d" attribute may hold: command letters, numbers, separators.
	 */
	private static function clean_path_data( $d ) {
		$d = preg_replace( '/[^MmLlHhVvCcSsQqTtAaZz0-9eE.,+\-\s]/', '', (string) $d );
		return trim( preg_replace( '/\s+/', ' ', $d ) );
	}

	/**
	 * A viewBox is four numbers; anything else falls back to the default.
	 */
	private static function clean_view_box( $box, $fallback = '0 0 400 200' ) {
		$parts = preg_split( '/[\s,]+/', trim( (string) $box ) );
		if ( ! is_array( $parts ) || 4 !== count( $parts ) ) {
			return $fallback;
		}
		foreach ( $parts as $part ) {
			if ( ! is_numeric( $part ) ) {
				return $fallback;
			}
		}
		if ( (float) $parts[2] <= 0 || (float) $parts[3] <= 0 ) {
			return $fallback;
		}
		return implode( ' ', array_map( 'floatval', $parts ) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$shapes   = self::shapes();
		$text     = isset( $settings['text'] ) ? (string) $settings['text'] : '';

		if ( '' === trim( $text ) ) {
			return;
		}

		$shape_key = ( isset( $settings['shape'] ) && isset( $shapes[ $settings['shape'] ] ) ) ? $settings['shape'] : 'wave';
		$is_circle = in_array( $shape_key, array( 'circle', 'circle_inside' ), true );

		if ( 'custom' === $shape_key ) {
			$d   = self::clean_path_data( isset( $settings['custom_path'] ) ? $settings['custom_path'] : '' );
			$box = self::clean_view_box( isset( $settings['custom_box'] ) ? $settings['custom_box'] : '' );
			if ( '' === $d ) {
				if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					echo '<div class="itp-note">' . esc_html__( 'Text Path: paste the SVG path data in Curve > SVG Path Data.', 'elementor-addon' ) . '</div>';
				}
				return;
			}
		} else {
			$d   = $shapes[ $shape_key ]['d'];
			$box = $shapes[ $shape_key ]['box'];
		}

		// Repeat the text; a separator also closes the loop, so a circle reads on without a gap.
		$repeat = isset( $settings['repeat'] ) ? max( 1, min( 30, (int) $settings['repeat'] ) ) : 1;
		if ( $repeat > 1 ) {
			$sep  = isset( $settings['separator'] ) ? (string) $settings['separator'] : ' • ';
			$full = str_repeat( $text . $sep, $repeat );
		} else {
			$full = $text;
		}

		// Where the text starts: start 0%, middle 50%, end 100%. A circle begins at its left edge
		// and goes round, so its middle (top, or bottom for inside text) is a quarter of the way.
		$align  = ( isset( $settings['align'] ) && in_array( $settings['align'], array( 'start', 'center', 'end' ), true ) ) ? $settings['align'] : 'center';
		$anchor = array(
			'start'  => 'start',
			'center' => 'middle',
			'end'    => 'end',
		);
		if ( $is_circle ) {
			$base = array(
				'start'  => 0,
				'center' => 25,
				'end'    => 50,
			);
		} else {
			$base = array(
				'start'  => 0,
				'center' => 50,
				'end'    => 100,
			);
		}

		$move = ( isset( $settings['offset']['size'] ) && is_numeric( $settings['offset']['size'] ) ) ? (float) $settings['offset']['size'] : 0.0;
		$at   = $base[ $align ] + $move;
		if ( $is_circle ) {
			// A closed path wraps round, so keep the number inside one lap.
			$at = fmod( fmod( $at, 100 ) + 100, 100 );
		}
		$at = round( $at, 2 );

		$spin = ( isset( $settings['spin'] ) && in_array( $settings['spin'], array( 'cw', 'ccw' ), true ) ) ? $settings['spin'] : 'none';

		$classes = array( 'itp' );
		if ( 'none' !== $spin ) {
			$classes[] = 'itp--spin-' . $spin;
			if ( isset( $settings['spin_pause'] ) && 'yes' === $settings['spin_pause'] ) {
				$classes[] = 'itp--pause';
			}
		}

		$guide = isset( $settings['show_guide'] ) && 'yes' === $settings['show_guide'];
		if ( $guide ) {
			$style = isset( $settings['guide_style'] ) ? $settings['guide_style'] : 'solid';
			$classes[] = 'itp--guide-' . ( in_array( $style, array( 'dashed', 'dotted' ), true ) ? $style : 'solid' );
		}

		$has_link = ! empty( $settings['link']['url'] );
		if ( $has_link ) {
			$this->add_link_attributes( 'link', $settings['link'] );
			$this->add_render_attribute( 'link', 'class', 'itp-link' );
		}

		++self::$printed;
		$path_id = 'itp-path-' . sanitize_html_class( (string) $this->get_id() ) . '-' . self::$printed;
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<svg class="itp-svg" viewBox="<?php echo esc_attr( $box ); ?>" preserveAspectRatio="xMidYMid meet" role="img" aria-label="<?php echo esc_attr( $text ); ?>" focusable="false">
				<defs>
					<path id="<?php echo esc_attr( $path_id ); ?>" d="<?php echo esc_attr( $d ); ?>" />
				</defs>
				<?php if ( $guide ) : ?>
					<path class="itp-guide" d="<?php echo esc_attr( $d ); ?>" fill="none" />
				<?php endif; ?>
				<?php if ( $has_link ) : ?>
					<a <?php $this->print_render_attribute_string( 'link' ); ?>>
				<?php endif; ?>
				<text class="itp-text" text-anchor="<?php echo esc_attr( $anchor[ $align ] ); ?>"><textPath href="#<?php echo esc_attr( $path_id ); ?>" startOffset="<?php echo esc_attr( $at ); ?>%"><?php echo esc_html( $full ); ?></textPath></text>
				<?php if ( $has_link ) : ?>
					</a>
				<?php endif; ?>
			</svg>
		</div>
		<?php
	}
}
