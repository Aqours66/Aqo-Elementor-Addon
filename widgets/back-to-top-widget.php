<?php
/**
 * Back to Top Widget
 *
 * A button that scrolls the page back to the top (or to any element). It can
 * float in a corner of the screen and appear only after the visitor has scrolled
 * down, or sit inline where the widget is placed. It can show a ring that fills
 * as the page is read, an icon, a text label, or both.
 *
 * Place it once in a footer or a global template to have it on every page.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Back_To_Top_Widget extends Imagint_Base_Widget {

	/** Selector of the button. "button.class" keeps it above theme styles such as button:hover. */
	const BTN = '{{WRAPPER}} button.imagint-bttw';

	public function get_name() {
		return 'imagint_back_to_top';
	}

	public function get_title() {
		return __( 'Back to Top', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-arrow-up';
	}

	public function get_keywords() {
		return array( 'back', 'top', 'scroll', 'up', 'arrow', 'button', 'jump', 'floating' );
	}

	public function get_script_depends(): array {
		return array( 'back-to-top-script' );
	}

	public function get_style_depends(): array {
		return array( 'back-to-top-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: button ---------------- */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'elementor-addon' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-arrow-up',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Top', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Accessible name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Back to top', 'elementor-addon' ),
				'description' => __( 'Read out by screen readers. Useful when the button has no text.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_ring',
			array(
				'label'        => __( 'Progress ring', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'A ring around the button that fills as the visitor scrolls down the page. Best with the circle shape.', 'elementor-addon' ),
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: behaviour ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => __( 'Position & Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'placement',
			array(
				'label'   => __( 'Placement', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fixed',
				'options' => array(
					'fixed'  => __( 'Floating (fixed to the screen)', 'elementor-addon' ),
					'inline' => __( 'Inline (where the widget is placed)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'side',
			array(
				'label'     => __( 'Side', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right'  => __( 'Bottom right', 'elementor-addon' ),
					'left'   => __( 'Bottom left', 'elementor-addon' ),
					'center' => __( 'Bottom center', 'elementor-addon' ),
				),
				'description' => __( 'Pick the left side if a floating social widget already sits at the bottom right.', 'elementor-addon' ),
				'condition' => array( 'placement' => 'fixed' ),
			)
		);

		$this->add_control(
			'show_after',
			array(
				'label'       => __( 'Show after scrolling (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 400,
				'min'         => 0,
				'max'         => 5000,
				'step'        => 10,
				'description' => __( 'In the editor the button is always visible so you can style it.', 'elementor-addon' ),
				'condition'   => array( 'placement' => 'fixed' ),
			)
		);

		$this->add_control(
			'scroll_to',
			array(
				'label'     => __( 'Scroll to', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'      => __( 'Top of the page', 'elementor-addon' ),
					'selector' => __( 'An element (CSS selector)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'selector',
			array(
				'label'       => __( 'CSS selector', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '#site-header',
				'description' => __( 'The first matching element is scrolled to. A wrong selector scrolls to the top of the page.', 'elementor-addon' ),
				'condition'   => array( 'scroll_to' => 'selector' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'smooth',
			array(
				'label'       => __( 'Smooth scrolling', 'elementor-addon' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Visitors who prefer reduced motion always get an instant jump.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-bttw-holder' => 'text-align: {{VALUE}};',
				),
				'condition' => array( 'placement' => 'inline' ),
			)
		);

		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 120 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 44 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 20 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'edge_x',
			array(
				'label'      => __( 'Distance from the screen edge', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 24 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-x: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'placement' => 'fixed', 'side!' => 'center' ),
			)
		);

		$this->add_responsive_control(
			'edge_y',
			array(
				'label'      => __( 'Distance from the bottom', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 24 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-y: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'placement' => 'fixed' ),
			)
		);

		$this->add_control(
			'z_index',
			array(
				'label'       => __( 'Z-index', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 99980,
				'selectors'   => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-z: {{VALUE}};',
				),
				'condition'   => array( 'placement' => 'fixed' ),
			)
		);

		$this->start_controls_tabs( 'tabs_button_state' );

		$this->start_controls_tab(
			'tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'color',
			array(
				'label'     => __( 'Icon / text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					self::BTN => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'background',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => self::BTN,
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => '#6a4df0' ),
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'color_hover',
			array(
				'label'     => __( 'Icon / text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::BTN . ':hover, ' . self::BTN . ':focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'background_hover',
				'types'    => array( 'classic', 'gradient' ),
				'exclude'  => array( 'image' ),
				'selector' => self::BTN . ':hover, ' . self::BTN . ':focus-visible',
			)
		);

		$this->add_control(
			'border_color_hover',
			array(
				'label'     => __( 'Border color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::BTN . ':hover, ' . self::BTN . ':focus-visible' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow_hover',
				'selector' => self::BTN . ':hover, ' . self::BTN . ':focus-visible',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'border',
				'selector'  => self::BTN,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => 50,
					'right'    => 50,
					'bottom'   => 50,
					'left'     => 50,
					'unit'     => '%',
					'isLinked' => true,
				),
				'description' => __( '50% is a circle. Use a small px value for a rounded square.', 'elementor-addon' ),
				'selectors'  => array(
					self::BTN => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'box_shadow',
				'selector'       => self::BTN,
				'fields_options' => array(
					'box_shadow_type' => array( 'default' => 'yes' ),
					'box_shadow'      => array(
						'default' => array(
							'horizontal' => 0,
							'vertical'   => 4,
							'blur'       => 14,
							'spread'     => 0,
							'color'      => 'rgba(0,0,0,0.22)',
						),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'text!' => '' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .imagint-bttw__text',
			)
		);

		$this->add_responsive_control(
			'text_padding',
			array(
				'label'      => __( 'Side padding', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 18 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw.has-text' => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space between icon and text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bttw' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: ring ---------------- */
		$this->start_controls_section(
			'section_style_ring',
			array(
				'label'     => __( 'Progress Ring', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_ring' => 'yes' ),
			)
		);

		$this->add_control(
			'ring_color',
			array(
				'label'     => __( 'Ring color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-ring: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ring_track',
			array(
				'label'     => __( 'Track color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.3)',
				'selectors' => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-track: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'ring_width',
			array(
				'label'     => __( 'Thickness', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 6, 'step' => 0.5 ) ),
				'default'   => array( 'unit' => 'px', 'size' => 3 ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-bttw' => '--bttw-ring-w: {{SIZE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$fixed = ! isset( $s['placement'] ) || 'inline' !== $s['placement'];
		$side  = isset( $s['side'] ) && in_array( $s['side'], array( 'left', 'center', 'right' ), true ) ? $s['side'] : 'right';
		$text  = isset( $s['text'] ) ? trim( (string) $s['text'] ) : '';
		$label = isset( $s['aria_label'] ) && '' !== trim( (string) $s['aria_label'] ) ? trim( (string) $s['aria_label'] ) : __( 'Back to top', 'elementor-addon' );
		$ring  = isset( $s['show_ring'] ) && 'yes' === $s['show_ring'];

		$scroll_to = isset( $s['scroll_to'] ) && 'selector' === $s['scroll_to'] ? 'selector' : 'top';
		$selector  = 'selector' === $scroll_to && isset( $s['selector'] ) ? sanitize_text_field( $s['selector'] ) : '';
		if ( '' === $selector ) {
			$scroll_to = 'top';
		}

		$classes = array( 'imagint-bttw', $fixed ? 'imagint-bttw--fixed' : 'imagint-bttw--inline' );
		if ( $fixed ) {
			$classes[] = 'imagint-bttw--' . $side;
		}
		if ( '' !== $text ) {
			$classes[] = 'has-text';
		}
		if ( $ring ) {
			$classes[] = 'has-ring';
		}
		$editing = $this->is_editing();
		if ( $editing ) {
			$classes[] = 'is-editor';
		}

		$this->add_render_attribute(
			'btn',
			array(
				'type'           => 'button',
				'class'          => $classes,
				'aria-label'     => $label,
				'data-offset'    => $fixed ? max( 0, (int) ( isset( $s['show_after'] ) && '' !== $s['show_after'] ? $s['show_after'] : 400 ) ) : 0,
				'data-scroll-to' => $scroll_to,
				'data-selector'  => $selector,
				'data-smooth'    => isset( $s['smooth'] ) && 'yes' === $s['smooth'] ? 'yes' : 'no',
			)
		);

		if ( $fixed && $editing ) {
			echo '<div class="imagint-bttw-note"><i class="eicon-arrow-up" aria-hidden="true"></i> ';
			echo esc_html(
				'left' === $side
					? __( 'Back to Top — fixed to the bottom left of the page', 'elementor-addon' )
					: ( 'center' === $side
						? __( 'Back to Top — fixed to the bottom center of the page', 'elementor-addon' )
						: __( 'Back to Top — fixed to the bottom right of the page', 'elementor-addon' ) )
			);
			echo '</div>';
		}
		?>
		<div class="imagint-bttw-holder">
			<button <?php $this->print_render_attribute_string( 'btn' ); ?>>
				<?php if ( $ring ) : ?>
					<svg class="imagint-bttw__ring" viewBox="0 0 44 44" aria-hidden="true" focusable="false">
						<circle class="imagint-bttw__ring-track" cx="22" cy="22" r="21" pathLength="100"></circle>
						<circle class="imagint-bttw__ring-bar" cx="22" cy="22" r="21" pathLength="100"></circle>
					</svg>
				<?php endif; ?>
				<span class="imagint-bttw__icon">
					<?php
					if ( ! empty( $s['icon']['value'] ) ) {
						Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
					} else {
						echo '<svg class="imagint-bttw__fallback" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
					}
					?>
				</span>
				<?php if ( '' !== $text ) : ?>
					<span class="imagint-bttw__text"><?php echo esc_html( $text ); ?></span>
				<?php endif; ?>
			</button>
		</div>
		<?php
	}
}
