<?php
/**
 * Nested Carousel: every slide is a container, so any widget can be dragged into it.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

// Needs Elementor's nested elements (the system behind its own Tabs widget).
if ( ! class_exists( '\Elementor\Modules\NestedElements\Base\Widget_Nested_Base' ) ) {
	return;
}

class Elementor_Nested_Carousel_Widget extends \Elementor\Modules\NestedElements\Base\Widget_Nested_Base {

	public function get_name() {
		return 'imagint-nested-carousel';
	}

	public function get_title() {
		return __( 'Nested Carousel', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_categories() {
		if ( apply_filters( 'imagint_split_widget_categories', true ) && class_exists( 'Admin_Menu' ) ) {
			return array( 'imagint-' . Admin_Menu::widget_group_key( 'nested-carousel-widget' ) );
		}
		return array( 'imagint-widgets' );
	}

	public function get_keywords() {
		return array( 'carousel', 'slider', 'nested', 'slides', 'imagint' );
	}

	public function get_style_depends() {
		return array( 'nested-carousel-style' );
	}

	public function get_script_depends() {
		return array( 'nested-carousel-script' );
	}

	private function slide( $number ) {
		return array(
			'elType'   => 'container',
			/* translators: %d: slide number. */
			'settings' => array( '_title' => sprintf( __( 'Slide #%d', 'elementor-addon' ), $number ) ),
		);
	}

	protected function get_default_children_elements() {
		return array( $this->slide( 1 ), $this->slide( 2 ), $this->slide( 3 ) );
	}

	protected function get_default_repeater_title_setting_key() {
		return 'item_title';
	}

	protected function get_default_children_title() {
		/* translators: %d: slide number. */
		return __( 'Slide #%d', 'elementor-addon' );
	}

	protected function get_default_children_placeholder_selector() {
		return '.imagint-nc__track';
	}

	protected function register_controls() {
		$repeater = new Repeater();
		$repeater->add_control(
			'item_title',
			array(
				'label' => __( 'Name', 'elementor-addon' ),
				'type'  => Controls_Manager::TEXT,
			)
		);

		$this->start_controls_section( 'section_slides', array( 'label' => __( 'Slides', 'elementor-addon' ) ) );
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Slides', 'elementor-addon' ),
				'type'        => \Elementor\Modules\NestedElements\Controls\Control_Nested_Repeater::CONTROL_TYPE,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'item_title' => __( 'Slide #1', 'elementor-addon' ) ),
					array( 'item_title' => __( 'Slide #2', 'elementor-addon' ) ),
					array( 'item_title' => __( 'Slide #3', 'elementor-addon' ) ),
				),
				'title_field' => '{{{ item_title }}}',
				'button_text' => __( 'Add Slide', 'elementor-addon' ),
			)
		);
		$this->add_responsive_control(
			'per_view',
			array(
				'label'          => __( 'Slides Per View', 'elementor-addon' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .imagint-nc' => '--nc-per: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'     => __( 'Gap (px)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 24 ),
				'selectors' => array( '{{WRAPPER}} .imagint-nc' => '--nc-gap: {{SIZE}}px;' ),
			)
		);
		foreach ( array(
			'arrows'   => array( __( 'Arrows', 'elementor-addon' ), 'yes' ),
			'dots'     => array( __( 'Dots', 'elementor-addon' ), 'yes' ),
			'loop'     => array( __( 'Loop', 'elementor-addon' ), '' ),
			'autoplay' => array( __( 'Autoplay', 'elementor-addon' ), '' ),
		) as $key => $switch ) {
			$this->add_control(
				$key,
				array(
					'label'        => $switch[0],
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => $switch[1],
				)
			);
		}
		$this->add_control(
			'interval',
			array(
				'label'     => __( 'Seconds Per Slide', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'default'   => 5,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		foreach ( array(
			'prev_icon' => __( 'Previous Icon', 'elementor-addon' ),
			'next_icon' => __( 'Next Icon', 'elementor-addon' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::ICONS,
					'condition' => array( 'arrows' => 'yes' ),
				)
			);
		}
		$this->add_control(
			'arrow_position',
			array(
				'label'     => __( 'Arrow Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'sides',
				'options'   => array(
					'sides'  => __( 'Sides', 'elementor-addon' ),
					'top'    => __( 'Above, Right', 'elementor-addon' ),
					'bottom' => __( 'Below, Center', 'elementor-addon' ),
				),
				'condition' => array( 'arrows' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_nav_style',
			array(
				'label' => __( 'Arrows & Dots', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		foreach ( array(
			'arrow_color' => array( __( 'Arrow Color', 'elementor-addon' ), '--nc-arrow' ),
			'arrow_bg'    => array( __( 'Arrow Background', 'elementor-addon' ), '--nc-arrow-bg' ),
			'dot_color'   => array( __( 'Dot Color', 'elementor-addon' ), '--nc-dot' ),
			'dot_active'  => array( __( 'Active Dot Color', 'elementor-addon' ), '--nc-dot-active' ),
		) as $key => $color ) {
			$this->add_control(
				$key,
				array(
					'label'     => $color[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-nc' => $color[1] . ': {{VALUE}};' ),
				)
			);
		}
		// key => label, CSS variable, min, max, switch it belongs to, extra condition.
		foreach ( array(
			'arrow_size'   => array( __( 'Arrow Button Size', 'elementor-addon' ), '--nc-arrow-size', 20, 100, 'arrows' ),
			'icon_size'    => array( __( 'Arrow Icon Size', 'elementor-addon' ), '--nc-icon-size', 8, 60, 'arrows' ),
			'arrow_radius' => array( __( 'Arrow Roundness', 'elementor-addon' ), '--nc-arrow-radius', 0, 50, 'arrows' ),
			'arrow_x'      => array( __( 'Arrow Side Offset', 'elementor-addon' ), '--nc-arrow-x', -100, 100, 'arrows' ),
			'arrow_y'      => array( __( 'Arrow Up / Down', 'elementor-addon' ), '--nc-arrow-y', -300, 300, 'arrows' ),
			'dot_size'     => array( __( 'Dot Size', 'elementor-addon' ), '--nc-dot-size', 4, 30, 'dots' ),
			'dot_width'    => array( __( 'Active Dot Width', 'elementor-addon' ), '--nc-dot-width', 4, 60, 'dots' ),
			'dot_gap'      => array( __( 'Space Between Dots', 'elementor-addon' ), '--nc-dot-gap', 0, 40, 'dots' ),
			'dot_distance' => array( __( 'Dots Distance From Slides', 'elementor-addon' ), '--nc-dot-distance', -100, 100, 'dots' ),
		) as $key => $slider ) {
			$this->add_responsive_control(
				$key,
				array(
					'label'     => $slider[0],
					'type'      => Controls_Manager::SLIDER,
					'range'     => array( 'px' => array( 'min' => $slider[2], 'max' => $slider[3] ) ),
					'selectors' => array( '{{WRAPPER}} .imagint-nc' => $slider[1] . ': {{SIZE}}px;' ),
					'condition' => array( $slider[4] => 'yes' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/** The chosen icon, or a built-in chevron that sits dead centre. */
	private function arrow_icon( $icon, $points ) {
		if ( ! empty( $icon['value'] ) ) {
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return;
		}
		echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="' . esc_attr( $points ) . '"/></svg>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$interval = 'yes' === $settings['autoplay'] ? max( 2, (float) $settings['interval'] ) * 1000 : 0;

		echo '<div class="imagint-nc imagint-nc--' . esc_attr( $settings['arrow_position'] ) . '" data-autoplay="' . esc_attr( $interval ) . '" data-loop="' . ( 'yes' === $settings['loop'] ? '1' : '' ) . '">';
		echo '<div class="imagint-nc__view">';
		echo '<div class="imagint-nc__track">';
		foreach ( array_keys( (array) $settings['items'] ) as $index ) {
			$this->print_child( $index );
		}
		echo '</div>';
		if ( 'yes' === $settings['arrows'] ) {
			echo '<button type="button" class="imagint-nc__arrow imagint-nc__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'elementor-addon' ) . '">';
			$this->arrow_icon( $settings['prev_icon'], '15 5 8 12 15 19' );
			echo '</button>';
			echo '<button type="button" class="imagint-nc__arrow imagint-nc__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'elementor-addon' ) . '">';
			$this->arrow_icon( $settings['next_icon'], '9 5 16 12 9 19' );
			echo '</button>';
		}
		echo '</div>';
		if ( 'yes' === $settings['dots'] ) {
			echo '<div class="imagint-nc__dots"></div>';
		}
		echo '</div>';
	}

	protected function content_template() {
		?>
		<#
		function ncIcon( icon, points ) {
			var html = icon && icon.value ? elementor.helpers.renderIcon( view, icon, { 'aria-hidden': true }, 'i', 'object' ) : null;
			return html && html.rendered ? html.value : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="' + points + '"/></svg>';
		}
		#>
		<div class="imagint-nc imagint-nc--{{ settings.arrow_position }}" data-autoplay="0" data-loop="{{ 'yes' === settings.loop ? '1' : '' }}">
			<div class="imagint-nc__view">
				<div class="imagint-nc__track"></div>
				<# if ( 'yes' === settings.arrows ) { #>
					<button type="button" class="imagint-nc__arrow imagint-nc__arrow--prev">{{{ ncIcon( settings.prev_icon, '15 5 8 12 15 19' ) }}}</button>
					<button type="button" class="imagint-nc__arrow imagint-nc__arrow--next">{{{ ncIcon( settings.next_icon, '9 5 16 12 9 19' ) }}}</button>
				<# } #>
			</div>
			<# if ( 'yes' === settings.dots ) { #>
				<div class="imagint-nc__dots"></div>
			<# } #>
		</div>
		<?php
	}
}
