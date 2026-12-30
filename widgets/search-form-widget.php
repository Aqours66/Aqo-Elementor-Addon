<?php
/**
 * Search Form Widget
 *
 * A site search form with styling controls: separate or joined input + button,
 * icon / text button, clear button, post type filter and optional live
 * suggestions (uses WordPress' built-in REST search, no custom endpoint).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Search_Form_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_search_form';
	}

	public function get_title() {
		return __( 'Search Form', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_keywords() {
		return array( 'search', 'form', 'find', 'query', 'live', 'suggest', '404', 'results' );
	}

	public function get_style_depends(): array {
		return array( 'search-form-style' );
	}

	public function get_script_depends(): array {
		return array( 'search-form-script' );
	}

	/** Public post types the form can be limited to (slug => plural label). */
	private function post_type_options() {
		$out   = array();
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			unset( $types[ Imagint_Theme_Builder::CPT ] );
		}
		foreach ( $types as $slug => $obj ) {
			$out[ $slug ] = $obj->labels->name;
		}
		return $out;
	}

	protected function register_controls() {

		/* ---------------- Content: form ---------------- */

		$this->start_controls_section(
			'section_form',
			array(
				'label' => __( 'Search Form', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'classic',
				'options' => array(
					'classic' => __( 'Separate (field and button apart)', 'elementor-addon' ),
					'joined'  => __( 'Joined (one bar)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'       => __( 'Placeholder', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Search…', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_content',
			array(
				'label'     => __( 'Button Shows', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'separator' => 'before',
				'options'   => array(
					'text' => __( 'Text', 'elementor-addon' ),
					'icon' => __( 'Icon', 'elementor-addon' ),
					'both' => __( 'Icon and text', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search', 'elementor-addon' ),
				'condition' => array( 'button_content' => array( 'text', 'both' ) ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label'     => __( 'Button Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-search',
					'library' => 'fa-solid',
				),
				'condition' => array( 'button_content' => array( 'icon', 'both' ) ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'row',
				'toggle'    => false,
				'options'   => array(
					'row'         => array(
						'title' => __( 'Before text', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'row-reverse' => array(
						'title' => __( 'After text', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn' => 'flex-direction: {{VALUE}};',
				),
				'condition' => array( 'button_content' => 'both' ),
			)
		);

		$this->add_control(
			'show_clear',
			array(
				'label'        => __( 'Clear Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Shows a × inside the field once something is typed.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'prefill',
			array(
				'label'        => __( 'Fill In The Current Search', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'On a search results page the field shows what was searched for.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: what to search ---------------- */

		$this->start_controls_section(
			'section_scope',
			array(
				'label' => __( 'What To Search', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'post_types',
			array(
				'label'       => __( 'Only Search In', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->post_type_options(),
				'description' => __( 'Leave empty to search everything.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: live suggestions ---------------- */

		$this->start_controls_section(
			'section_live',
			array(
				'label' => __( 'Live Suggestions', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'live',
			array(
				'label'        => __( 'Show Suggestions While Typing', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Uses the WordPress REST API. If your host blocks it, the form still works as a normal search.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'live_count',
			array(
				'label'     => __( 'Suggestions', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 10,
				'default'   => 5,
				'condition' => array( 'live' => 'yes' ),
			)
		);

		$this->add_control(
			'live_min',
			array(
				'label'       => __( 'Start After (characters)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 10,
				'default'     => 2,
				'condition'   => array( 'live' => 'yes' ),
			)
		);

		$this->add_control(
			'live_show_type',
			array(
				'label'        => __( 'Show The Post Type', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'live' => 'yes' ),
			)
		);

		$this->add_control(
			'live_empty',
			array(
				'label'     => __( 'No Results Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'No results found', 'elementor-addon' ),
				'condition' => array( 'live' => 'yes' ),
			)
		);

		$this->add_control(
			'live_all',
			array(
				'label'       => __( 'View All Link Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'View all results', 'elementor-addon' ),
				'description' => __( 'Opens the full search results page. Leave empty to hide it.', 'elementor-addon' ),
				'condition'   => array( 'live' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: form ---------------- */

		$this->start_controls_section(
			'section_style_form',
			array(
				'label' => __( 'Form', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'form_width',
			array(
				'label'      => __( 'Max Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 100, 'max' => 1200 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'vw' => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'form_align',
			array(
				'label'              => __( 'Alignment', 'elementor-addon' ),
				'type'               => Controls_Manager::CHOOSE,
				'options'            => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'          => array(
					'{{WRAPPER}} .imagint-sf' => '{{VALUE}}',
				),
				'description'        => __( 'Only has an effect when Max Width is smaller than the column.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'form_gap',
			array(
				'label'      => __( 'Space Between Field And Button', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf--classic .imagint-sf__form' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'classic' ),
			)
		);

		$this->add_control(
			'form_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
					'em' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf' => '--imagint-sf-radius: {{SIZE}}{{UNIT}};',
				),
				'description' => __( 'Applies to the field and the button. In the joined layout only the outer corners are rounded.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: field ---------------- */

		$this->start_controls_section(
			'section_style_input',
			array(
				'label' => __( 'Field', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_typography',
				'selector' => '{{WRAPPER}} .imagint-sf__input',
			)
		);

		$this->add_responsive_control(
			'input_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'input_tabs' );

		$this->start_controls_tab(
			'input_tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'input_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_placeholder_color',
			array(
				'label'     => __( 'Placeholder Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input::placeholder' => 'color: {{VALUE}}; opacity: 1;',
				),
			)
		);

		$this->add_control(
			'input_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'input_border',
				'selector' => '{{WRAPPER}} .imagint-sf__input',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'input_shadow',
				'selector' => '{{WRAPPER}} .imagint-sf__input',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'input_tab_focus',
			array( 'label' => __( 'Focus', 'elementor-addon' ) )
		);

		$this->add_control(
			'input_color_focus',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_bg_focus',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input:focus' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_border_focus',
			array(
				'label'     => __( 'Border Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__input:focus' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'input_shadow_focus',
				'selector' => '{{WRAPPER}} .imagint-sf__input:focus',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'clear_color',
			array(
				'label'     => __( 'Clear Button Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__clear' => 'color: {{VALUE}};',
				),
				'condition' => array( 'show_clear' => 'yes' ),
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

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .imagint-sf__btn',
			)
		);

		$this->add_responsive_control(
			'button_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 60 ),
					'em' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__btn .imagint-sf__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-sf__btn svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'button_content' => array( 'icon', 'both' ) ),
			)
		);

		$this->add_responsive_control(
			'button_gap',
			array(
				'label'      => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__btn' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'button_content' => 'both' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text / Icon Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .imagint-sf__btn',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_tab_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text / Icon Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn:hover, {{WRAPPER}} .imagint-sf__btn:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn:hover, {{WRAPPER}} .imagint-sf__btn:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__btn:hover, {{WRAPPER}} .imagint-sf__btn:focus-visible' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: suggestions ---------------- */

		$this->start_controls_section(
			'section_style_results',
			array(
				'label'     => __( 'Suggestions', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'live' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'results_typography',
				'selector' => '{{WRAPPER}} .imagint-sf__results',
			)
		);

		$this->add_control(
			'results_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__results' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'results_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__item, {{WRAPPER}} .imagint-sf__all' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'results_type_color',
			array(
				'label'     => __( 'Post Type Label Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__type' => 'color: {{VALUE}};',
				),
				'condition' => array( 'live_show_type' => 'yes' ),
			)
		);

		$this->add_control(
			'results_hover_bg',
			array(
				'label'     => __( 'Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__item:hover, {{WRAPPER}} .imagint-sf__item.is-active, {{WRAPPER}} .imagint-sf__all:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'results_hover_color',
			array(
				'label'     => __( 'Hover Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-sf__item:hover, {{WRAPPER}} .imagint-sf__item.is-active, {{WRAPPER}} .imagint-sf__all:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'results_border',
				'selector'  => '{{WRAPPER}} .imagint-sf__results',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'results_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__results' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'results_shadow',
				'selector' => '{{WRAPPER}} .imagint-sf__results',
			)
		);

		$this->add_responsive_control(
			'results_item_padding',
			array(
				'label'      => __( 'Item Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__item, {{WRAPPER}} .imagint-sf__msg, {{WRAPPER}} .imagint-sf__all' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'results_offset',
			array(
				'label'      => __( 'Distance From The Field', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-sf__results' => 'top: calc(100% + {{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->end_controls_section();
	}

	/** Small magnifier used when no icon is chosen. */
	private function default_icon_svg() {
		return '<svg class="imagint-sf__icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$layout   = isset( $s['layout'] ) && 'joined' === $s['layout'] ? 'joined' : 'classic';
		$content  = isset( $s['button_content'] ) ? $s['button_content'] : 'text';
		$content  = in_array( $content, array( 'text', 'icon', 'both' ), true ) ? $content : 'text';
		$has_text = in_array( $content, array( 'text', 'both' ), true );
		$has_icon = in_array( $content, array( 'icon', 'both' ), true );
		$clear    = isset( $s['show_clear'] ) && 'yes' === $s['show_clear'];
		$live     = isset( $s['live'] ) && 'yes' === $s['live'];
		$prefill  = ! isset( $s['prefill'] ) || 'yes' === $s['prefill'];
		$value    = ( $prefill && is_search() ) ? get_search_query( false ) : '';
		$ph       = isset( $s['placeholder'] ) ? $s['placeholder'] : '';
		$btn_text = ( $has_text && ! empty( $s['button_text'] ) ) ? $s['button_text'] : __( 'Search', 'elementor-addon' );

		$options = $this->post_type_options();
		$types   = isset( $s['post_types'] ) && is_array( $s['post_types'] ) ? array_values( array_intersect( $s['post_types'], array_keys( $options ) ) ) : array();

		$uid = 'imagint-sf-' . $this->get_id();

		$this->add_render_attribute( 'wrap', 'class', array( 'imagint-sf', 'imagint-sf--' . $layout ) );
		$this->add_render_attribute( 'wrap', 'id', $uid );
		if ( $clear ) {
			$this->add_render_attribute( 'wrap', 'class', 'imagint-sf--clearable' );
		}
		if ( $live ) {
			$labels = array();
			foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
				$labels[ $slug ] = $obj->labels->singular_name;
			}

			$this->add_render_attribute(
				'wrap',
				array(
					'data-live'  => '1',
					'data-rest'  => esc_url_raw( rest_url( 'wp/v2/search' ) ),
					'data-home'  => esc_url_raw( home_url( '/' ) ),
					'data-types' => implode( ',', $types ),
					'data-count' => isset( $s['live_count'] ) ? max( 1, min( 10, (int) $s['live_count'] ) ) : 5,
					'data-min'   => isset( $s['live_min'] ) ? max( 1, min( 10, (int) $s['live_min'] ) ) : 2,
					'data-empty' => isset( $s['live_empty'] ) ? $s['live_empty'] : '',
					'data-all'   => isset( $s['live_all'] ) ? $s['live_all'] : '',
					'data-labels' => ( isset( $s['live_show_type'] ) && 'yes' === $s['live_show_type'] ) ? wp_json_encode( $labels ) : '',
				)
			);
		}
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<form class="imagint-sf__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<div class="imagint-sf__field">
					<input
						type="search"
						class="imagint-sf__input"
						name="s"
						value="<?php echo esc_attr( $value ); ?>"
						placeholder="<?php echo esc_attr( $ph ); ?>"
						aria-label="<?php echo esc_attr( '' !== $ph ? $ph : __( 'Search', 'elementor-addon' ) ); ?>"
						autocomplete="off"
						<?php if ( $live ) : ?>
							role="combobox"
							aria-autocomplete="list"
							aria-expanded="false"
							aria-controls="<?php echo esc_attr( $uid . '-results' ); ?>"
						<?php endif; ?>
					>
					<?php if ( $clear ) : ?>
						<button type="button" class="imagint-sf__clear" aria-label="<?php esc_attr_e( 'Clear search', 'elementor-addon' ); ?>"<?php echo '' === $value ? ' hidden' : ''; ?>>&times;</button>
					<?php endif; ?>
				</div>

				<?php if ( 1 === count( $types ) ) : ?>
					<input type="hidden" name="post_type" value="<?php echo esc_attr( $types[0] ); ?>">
				<?php else : ?>
					<?php foreach ( $types as $type ) : ?>
						<input type="hidden" name="post_type[]" value="<?php echo esc_attr( $type ); ?>">
					<?php endforeach; ?>
				<?php endif; ?>

				<button type="submit" class="imagint-sf__btn"<?php echo $has_text ? '' : ' aria-label="' . esc_attr__( 'Search', 'elementor-addon' ) . '"'; ?>>
					<?php
					if ( $has_icon ) {
						if ( ! empty( $s['button_icon']['value'] ) ) {
							Icons_Manager::render_icon(
								$s['button_icon'],
								array(
									'aria-hidden' => 'true',
									'class'       => 'imagint-sf__icon',
								)
							);
						} else {
							echo $this->default_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
						}
					}
					if ( $has_text ) {
						echo '<span class="imagint-sf__btn-text">' . esc_html( $btn_text ) . '</span>';
					}
					?>
				</button>
			</form>
			<?php if ( $live ) : ?>
				<div class="imagint-sf__results" id="<?php echo esc_attr( $uid . '-results' ); ?>" role="listbox" hidden></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
