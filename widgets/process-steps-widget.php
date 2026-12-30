<?php
/**
 * Process Steps Widget
 *
 * Numbered steps joined by a connecting line, for "how it works", onboarding and service
 * processes. Horizontal (steps side by side) or vertical (steps stacked), and a horizontal
 * layout can turn vertical on tablets and phones. Each step has a number (or an icon or your
 * own label), a title and a description. When scrolled into view the steps appear one after
 * another and the line draws itself.
 *
 * Without JavaScript, everything shows straight away.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Process_Steps_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'steps',
			'fields'     => array(
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'description' => array( 'label' => __( 'Description', 'elementor-addon' ), 'type' => 'html', 'post' => 'excerpt' ),
				'label' => array( 'label' => __( 'Own Label', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
			'defaults'   => array(
				'icon' => array( 'value' => '', 'library' => '' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_process_steps';
	}

	public function get_title() {
		return __( 'Process Steps', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-flow';
	}

	public function get_keywords() {
		return array( 'process', 'steps', 'step', 'how it works', 'workflow', 'stages', 'numbered', 'onboarding' );
	}

	public function get_script_depends(): array {
		return array( 'process-steps-script' );
	}

	public function get_style_depends(): array {
		return array( 'process-steps-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Steps ---------------- */
		$this->start_controls_section(
			'section_steps',
			array(
				'label' => __( 'Steps', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Step title', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => __( 'Say what happens in this step.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'icon',
			array(
				'label'       => __( 'Icon Instead Of Number', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Own Label Instead Of Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'For example: A, Start or ★', 'elementor-addon' ),
				'description' => __( 'Optional. Used in the marker in place of the number. An icon wins over a label.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'elementor-addon' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'steps',
			array(
				'label'       => __( 'Steps', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array(
						'title'       => __( 'Discover', 'elementor-addon' ),
						'description' => __( 'We learn about your goals, your audience and what success looks like.', 'elementor-addon' ),
					),
					array(
						'title'       => __( 'Design', 'elementor-addon' ),
						'description' => __( 'We sketch the solution and agree on it with you before building.', 'elementor-addon' ),
					),
					array(
						'title'       => __( 'Build', 'elementor-addon' ),
						'description' => __( 'We build it, test it on every device and fix what we find.', 'elementor-addon' ),
					),
					array(
						'title'       => __( 'Launch', 'elementor-addon' ),
						'description' => __( 'We go live, hand it over and stay available for support.', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'direction',
			array(
				'label'   => __( 'Direction', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal (side by side)', 'elementor-addon' ),
					'vertical'   => __( 'Vertical (one under another)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'stack_on',
			array(
				'label'       => __( 'Turn Vertical On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'tablet',
				'options'     => array(
					'tablet' => __( 'Tablet and phone', 'elementor-addon' ),
					'mobile' => __( 'Phone only', 'elementor-addon' ),
					'never'  => __( 'Never', 'elementor-addon' ),
				),
				'description' => __( 'Side-by-side steps need room. Below this screen size they stack. Tablet is 1024px wide or less, phone is 767px or less.', 'elementor-addon' ),
				'condition'   => array( 'direction' => 'horizontal' ),
			)
		);

		$this->add_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center',
				'options'   => array(
					'center' => __( 'Centered under each marker', 'elementor-addon' ),
					'left'   => __( 'Left, in line with the marker', 'elementor-addon' ),
				),
				'condition' => array( 'direction' => 'horizontal' ),
			)
		);

		$this->add_control(
			'number_format',
			array(
				'label'   => __( 'Marker Content', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'plain',
				'options' => array(
					'plain'  => __( 'Numbers: 1, 2, 3', 'elementor-addon' ),
					'zero'   => __( 'Numbers with zero: 01, 02, 03', 'elementor-addon' ),
					'letter' => __( 'Letters: A, B, C', 'elementor-addon' ),
					'none'   => __( 'Empty dot', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'start_at',
			array(
				'label'     => __( 'Start Counting At', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 99,
				'default'   => 1,
				'condition' => array( 'number_format' => array( 'plain', 'zero' ) ),
			)
		);

		$this->add_control(
			'show_line',
			array(
				'label'        => __( 'Connecting Line', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'elementor-addon' ),
				'label_off'    => __( 'Hide', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Appear One By One When Scrolled Into View', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The steps fade in one after another and the line draws itself. Switch off to show everything straight away.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'      => __( 'Delay Between Steps (ms)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0,
						'max'  => 800,
						'step' => 50,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 200,
				),
				'condition'  => array( 'animate' => 'yes' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Spacing ---------------- */
		$this->start_controls_section(
			'section_style_spacing',
			array(
				'label' => __( 'Spacing', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'step_gap',
			array(
				'label'      => __( 'Space Between Steps', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 120,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 32,
				),
				'selectors'  => array( '{{WRAPPER}} .ips' => '--ips-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_gap',
			array(
				'label'      => __( 'Space Between Marker And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 18,
				),
				'selectors'  => array( '{{WRAPPER}} .ips' => '--ips-text-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Marker ---------------- */
		$this->start_controls_section(
			'section_style_marker',
			array(
				'label' => __( 'Marker', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'marker_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 16,
						'max' => 140,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 56,
				),
				'selectors'  => array( '{{WRAPPER}} .ips' => '--ips-marker: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_radius',
			array(
				'label'      => __( 'Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 70,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 50,
				),
				'selectors'  => array( '{{WRAPPER}} .ips-marker' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'marker_typography',
				'selector' => '{{WRAPPER}} .ips-marker',
			)
		);

		$this->add_responsive_control(
			'marker_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ips-marker i'   => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ips-marker svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'marker_tabs' );

		$this->start_controls_tab( 'marker_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_color',
			array(
				'label'     => __( 'Text / Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .ips-marker' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => array( '{{WRAPPER}} .ips-marker' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'marker_tab_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_color_hover',
			array(
				'label'     => __( 'Text / Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ips-step:hover .ips-marker' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ips-step:hover .ips-marker' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'marker_border',
				'selector'  => '{{WRAPPER}} .ips-marker',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'marker_shadow',
				'selector' => '{{WRAPPER}} .ips-marker',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Line ---------------- */
		$this->start_controls_section(
			'section_style_line',
			array(
				'label'     => __( 'Connecting Line', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_line' => 'yes' ),
			)
		);

		$this->add_control(
			'line_style',
			array(
				'label'     => __( 'Style', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'solid'  => __( 'Solid', 'elementor-addon' ),
					'dashed' => __( 'Dashed', 'elementor-addon' ),
					'dotted' => __( 'Dotted', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ips' => '--ips-line-style: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#cbd5e1',
				'selectors' => array( '{{WRAPPER}} .ips' => '--ips-line-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'line_width',
			array(
				'label'      => __( 'Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 12,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors'  => array( '{{WRAPPER}} .ips' => '--ips-line-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'line_inset',
			array(
				'label'       => __( 'Space Between Line And Marker', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 8,
				),
				'selectors'   => array( '{{WRAPPER}} .ips' => '--ips-line-inset: {{SIZE}}{{UNIT}};' ),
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

		$this->add_text_style( 'ips_title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .ips-title, {{WRAPPER}} .ips-title a' );
		$this->add_text_style( 'ips_desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .ips-desc' );

		$this->add_responsive_control(
			'title_space',
			array(
				'label'      => __( 'Space Under The Title', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .ips-title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Text for the marker of one step.
	 *
	 * @param string $format One of plain, zero, letter, none.
	 * @param int    $index  Zero-based position of the step.
	 * @param int    $start  First number.
	 * @return string
	 */
	private function marker_text( $format, $index, $start ) {
		if ( 'none' === $format ) {
			return '';
		}
		if ( 'letter' === $format ) {
			// A..Z, then AA, AB ... if there are more than 26 steps.
			$n   = (int) $index;
			$out = '';
			do {
				$out = chr( 65 + ( $n % 26 ) ) . $out;
				$n   = (int) floor( $n / 26 ) - 1;
			} while ( $n >= 0 );
			return $out;
		}
		$number = $start + $index;
		return 'zero' === $format ? sprintf( '%02d', $number ) : (string) $number;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['steps'] = $dynamic;
		}
		$steps    = ! empty( $settings['steps'] ) && is_array( $settings['steps'] ) ? $settings['steps'] : array();

		if ( empty( $steps ) ) {
			return;
		}

		$direction = ( isset( $settings['direction'] ) && 'vertical' === $settings['direction'] ) ? 'vertical' : 'horizontal';
		$stack_on  = in_array( $settings['stack_on'], array( 'tablet', 'mobile', 'never' ), true ) ? $settings['stack_on'] : 'tablet';
		$align     = ( isset( $settings['align'] ) && 'left' === $settings['align'] ) ? 'left' : 'center';
		$format    = in_array( $settings['number_format'], array( 'plain', 'zero', 'letter', 'none' ), true ) ? $settings['number_format'] : 'plain';
		$start     = isset( $settings['start_at'] ) && '' !== $settings['start_at'] ? (int) $settings['start_at'] : 1;
		$line      = 'yes' === $settings['show_line'];
		$animate   = 'yes' === $settings['animate'];
		$stagger   = isset( $settings['stagger']['size'] ) ? max( 0, min( 2000, (int) $settings['stagger']['size'] ) ) : 200;
		$tag       = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['title_tag'] : 'h3';
		$count     = count( $steps );

		$classes = array( 'ips', 'ips--' . $direction, 'ips--align-' . $align );
		if ( 'horizontal' === $direction ) {
			$classes[] = 'ips--stack-' . $stack_on;
		}
		if ( ! $line ) {
			$classes[] = 'ips--no-line';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="--ips-count:<?php echo (int) $count; ?>;"
			data-animate="<?php echo $animate ? 'true' : 'false'; ?>"
			data-stagger="<?php echo (int) $stagger; ?>">
			<ol class="ips-steps">
				<?php
				foreach ( $steps as $index => $step ) :
					$title    = isset( $step['title'] ) ? (string) $step['title'] : '';
					$desc     = isset( $step['description'] ) ? (string) $step['description'] : '';
					$has_icon = ! empty( $step['icon']['value'] );
					$label    = isset( $step['label'] ) ? trim( (string) $step['label'] ) : '';
					$has_link = ! empty( $step['link']['url'] );

					$link_key = 'link_' . $index;
					if ( $has_link ) {
						$this->add_link_attributes( $link_key, $step['link'] );
					}
					?>
					<li class="ips-step">
						<span class="ips-marker<?php echo $has_icon ? ' ips-marker--icon' : ''; ?>" aria-hidden="true"><?php
							if ( $has_icon ) {
								Icons_Manager::render_icon( $step['icon'], array( 'aria-hidden' => 'true' ) );
							} elseif ( '' !== $label ) {
								echo esc_html( $label );
							} else {
								echo esc_html( $this->marker_text( $format, (int) $index, $start ) );
							}
						?></span>
						<div class="ips-body">
							<?php if ( '' !== trim( $title ) ) : ?>
								<<?php echo esc_html( $tag ); ?> class="ips-title">
									<?php if ( $has_link ) : ?>
										<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( $title ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $title ); ?>
									<?php endif; ?>
								</<?php echo esc_html( $tag ); ?>>
							<?php endif; ?>
							<?php if ( '' !== trim( wp_strip_all_tags( $desc ) ) ) : ?>
								<div class="ips-desc"><?php echo wp_kses_post( $desc ); ?></div>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}
}
