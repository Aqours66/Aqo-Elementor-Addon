<?php
/**
 * Plain Tabs Widget
 *
 * A row of text tabs with a panel underneath: no image, no side layout. Each tab has a title
 * (and an optional small icon) and either text or a saved Elementor template as its content.
 * Four looks (underline, pill, outline, text only), a switch on click or hover, a fade or
 * slide-up on change, and a link such as #pricing opens that tab.
 *
 * The tabs are real buttons with the tablist / tab / tabpanel roles. The arrow keys, Home and
 * End move between them. On a small screen the row can scroll sideways, wrap, or stack.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/includes/trait-own-animation.php';

class Elementor_Plain_Tabs_Widget extends Imagint_Base_Widget {

	use Imagint_Own_Animation;

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'content' => array( 'label' => __( 'Content', 'elementor-addon' ), 'type' => 'html', 'post' => 'content' ),
				'item_id' => array( 'label' => __( 'Anchor ID', 'elementor-addon' ), 'type' => 'text', 'post' => 'slug' ),
			),
			'defaults'   => array(
				'source' => 'editor',
				'title_icon' => array( 'value' => '', 'library' => '' ),
				'template_id' => '',
				'open_default' => '',
			),
		);
	}


	public function get_name() {
		return 'imagint_plain_tabs';
	}

	public function get_title() {
		return __( 'Plain Tabs', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-tabs';
	}

	public function get_keywords() {
		return array( 'tabs', 'tab', 'plain', 'horizontal', 'switch', 'panel', 'toggle', 'content' );
	}

	public function get_script_depends(): array {
		return array( 'plain-tabs-script' );
	}

	public function get_style_depends(): array {
		return array( 'plain-tabs-style' );
	}

	/**
	 * Saved Elementor templates for the "Saved Template" content source.
	 */
	private function get_template_options() {
		$options = array( '' => __( '— Select a template —', 'elementor-addon' ) );

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$templates = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $templates as $template ) {
			$options[ $template->ID ] = $template->post_title ? $template->post_title : __( '(no title)', 'elementor-addon' );
		}

		return $options;
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Tabs ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Tab Title', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'title_icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$repeater->add_control(
			'source',
			array(
				'label'   => __( 'Content Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'editor',
				'options' => array(
					'editor'   => __( 'Text Editor', 'elementor-addon' ),
					'template' => __( 'Saved Template', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'content',
			array(
				'label'     => __( 'Content', 'elementor-addon' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'editor' ),
			)
		);

		$repeater->add_control(
			'template_id',
			array(
				'label'       => __( 'Template', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => $this->get_template_options(),
				'default'     => '',
				'condition'   => array( 'source' => 'template' ),
			)
		);

		$repeater->add_control(
			'open_default',
			array(
				'label'        => __( 'Open by Default', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Leave all off and the first tab opens.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'item_id',
			array(
				'label'       => __( 'Anchor ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Letters, numbers and dashes. A link to #this-id opens the tab.', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Tab Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title'        => __( 'Tab #1', 'elementor-addon' ),
						'open_default' => 'yes',
					),
					array(
						'title' => __( 'Tab #2', 'elementor-addon' ),
					),
					array(
						'title' => __( 'Tab #3', 'elementor-addon' ),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout & Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'look',
			array(
				'label'   => __( 'Tab Look', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'underline',
				'options' => array(
					'underline' => __( 'Underline', 'elementor-addon' ),
					'pill'      => __( 'Pill', 'elementor-addon' ),
					'outline'   => __( 'Outline', 'elementor-addon' ),
					'text'      => __( 'Text only', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Tabs Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'  => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'              => 'start',
				'selectors_dictionary' => array(
					'start'  => 'flex-start',
					'center' => 'center',
					'end'    => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'fill',
			array(
				'label'        => __( 'Tabs Fill The Row', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => '1',
				'default'      => '',
				'description'  => __( 'The tabs grow to share the full width.', 'elementor-addon' ),
				'selectors'    => array(
					'{{WRAPPER}} .imagint-ptabs__tab' => 'flex-grow: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'layout',
			array(
				'label'                => __( 'When The Tabs Do Not Fit', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'wrap',
				'tablet_default'       => 'scroll',
				'mobile_default'       => 'scroll',
				'options'              => array(
					'scroll' => __( 'Scroll sideways', 'elementor-addon' ),
					'wrap'   => __( 'Wrap onto more rows', 'elementor-addon' ),
					'stack'  => __( 'Stack, one under the other', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'scroll' => 'flex-direction: row; flex-wrap: nowrap; overflow-x: auto;',
					'wrap'   => 'flex-direction: row; flex-wrap: wrap; overflow-x: visible;',
					'stack'  => 'flex-direction: column; flex-wrap: nowrap; overflow-x: visible;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => '{{VALUE}}',
				),
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'     => __( 'Switch Tab On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'click',
				'options'   => array(
					'click' => __( 'Click', 'elementor-addon' ),
					'hover' => __( 'Hover (click on touch screens)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'   => __( 'Panel Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'none'  => __( 'None', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Fade and slide up', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'   => __( 'Icon Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the title', 'elementor-addon' ),
					'after'  => __( 'After the title', 'elementor-addon' ),
					'above'  => __( 'Above the title', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'use_hash',
			array(
				'label'        => __( 'Update The Address (#anchor)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Only tabs with an Anchor ID. Lets a visitor share a link to the tab they are on.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Tabs ---------------- */
		$this->start_controls_section(
			'section_style_tabs',
			array(
				'label' => __( 'Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_typography',
				'selector' => '{{WRAPPER}} .imagint-ptabs__tab',
			)
		);

		$this->add_responsive_control(
			'tab_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__tab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tab_gap',
			array(
				'label'      => __( 'Space Between Tabs', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
					'em' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space Between Icon And Title', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__tab' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 60 ),
					'em' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tab_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__tab' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'look' => array( 'pill', 'outline' ) ),
			)
		);

		$this->start_controls_tabs( 'tabs_colors' );

		$this->start_controls_tab(
			'tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'tab_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_border_color',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-border: {{VALUE}};',
				),
				'condition' => array( 'look' => 'outline' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'tab_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-color-h: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-bg-h: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_border_color_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-border-h: {{VALUE}};',
				),
				'condition' => array( 'look' => 'outline' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_active',
			array( 'label' => __( 'Active', 'elementor-addon' ) )
		);

		$this->add_control(
			'tab_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-color-a: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-bg-a: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_border_color_active',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs' => '--imagint-ptabs-border-a: {{VALUE}};',
				),
				'condition' => array( 'look' => 'outline' ),
			)
		);

		$this->add_control(
			'indicator_color',
			array(
				'label'     => __( 'Underline Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => '--imagint-ptabs-line: {{VALUE}};',
				),
				'condition' => array( 'look' => 'underline' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'indicator_heading',
			array(
				'label'     => __( 'Lines', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'look' => 'underline' ),
			)
		);

		$this->add_responsive_control(
			'indicator_size',
			array(
				'label'      => __( 'Active Underline Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 10 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => '--imagint-ptabs-line-h: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'look' => 'underline' ),
			)
		);

		$this->add_control(
			'nav_line_color',
			array(
				'label'     => __( 'Line Under All Tabs', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => '--imagint-ptabs-rule: {{VALUE}};',
				),
				'condition' => array( 'look' => 'underline' ),
			)
		);

		$this->add_responsive_control(
			'nav_line_size',
			array(
				'label'      => __( 'Line Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => '--imagint-ptabs-rule-h: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'look' => 'underline' ),
			)
		);

		$this->add_responsive_control(
			'nav_space',
			array(
				'label'      => __( 'Space Between Tabs And Content', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 100 ),
					'em' => array( 'min' => 0, 'max' => 6, 'step' => 0.1 ),
				),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__nav' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Content ---------------- */
		$this->start_controls_section(
			'section_style_panel',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_typography',
				'selector' => '{{WRAPPER}} .imagint-ptabs__body',
			)
		);

		$this->add_control(
			'panel_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs__body' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ptabs__panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .imagint-ptabs__panel',
			)
		);

		$this->add_control(
			'panel_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ptabs__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Icon markup (empty string when no icon is chosen).
	 */
	private function get_icon_html( $icon ) {
		if ( empty( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return trim( ob_get_clean() );
	}

	/**
	 * Render a saved Elementor template, guarding against a template that
	 * contains this very widget (infinite recursion).
	 */
	private function render_template_content( $template_id ) {
		static $rendering = array();

		$template_id = absint( $template_id );

		if ( ! $template_id || in_array( $template_id, $rendering, true ) || get_the_ID() === $template_id ) {
			return;
		}

		if ( 'publish' !== get_post_status( $template_id ) ) {
			return;
		}

		$rendering[] = $template_id;

		$is_edit = \Elementor\Plugin::$instance->editor->is_edit_mode();
		echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, $is_edit ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		array_pop( $rendering );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['items'] = $dynamic;
		}
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$wid       = $this->get_id();
		$look      = isset( $settings['look'] ) && in_array( $settings['look'], array( 'underline', 'pill', 'outline', 'text' ), true ) ? $settings['look'] : 'underline';
		$anim      = isset( $settings['animation'] ) && in_array( $settings['animation'], array( 'none', 'fade', 'slide' ), true ) ? $settings['animation'] : 'fade';
		$icon_pos  = isset( $settings['icon_position'] ) && in_array( $settings['icon_position'], array( 'before', 'after', 'above' ), true ) ? $settings['icon_position'] : 'before';
		$trigger   = isset( $settings['trigger'] ) && 'hover' === $settings['trigger'] ? 'hover' : 'click';
		$use_hash  = isset( $settings['use_hash'] ) && 'yes' === $settings['use_hash'];

		// The tab that starts open: the first one marked, otherwise the first tab.
		$active = 0;
		foreach ( $items as $i => $item ) {
			if ( isset( $item['open_default'] ) && 'yes' === $item['open_default'] ) {
				$active = $i;
				break;
			}
		}

		$classes = 'imagint-ptabs imagint-ptabs--' . $look . ' imagint-ptabs--anim-' . $anim . ' imagint-ptabs--icon-' . $icon_pos;

		echo '<div class="' . esc_attr( $classes ) . '"'
			. ' data-trigger="' . esc_attr( $trigger ) . '"'
			. ' data-hash="' . esc_attr( $use_hash ? 'yes' : 'no' ) . '">';

		/* ---- Tab row ---- */
		echo '<div class="imagint-ptabs__nav" role="tablist" aria-orientation="horizontal">';

		foreach ( $items as $i => $item ) {
			$n         = $i + 1;
			$is_active = ( $i === $active );
			$anchor    = ! empty( $item['item_id'] ) ? sanitize_title( $item['item_id'] ) : '';
			$tab_id    = '' !== $anchor ? $anchor : 'imagint-ptabs-' . $wid . '-t' . $n;
			$panel_id  = 'imagint-ptabs-' . $wid . '-p' . $n;
			$title     = isset( $item['title'] ) ? $item['title'] : '';
			$icon      = $this->get_icon_html( isset( $item['title_icon'] ) ? $item['title_icon'] : array() );

			echo '<button type="button" class="imagint-ptabs__tab' . ( $is_active ? ' is-active' : '' ) . '" role="tab"'
				. ' id="' . esc_attr( $tab_id ) . '"'
				. ' aria-selected="' . ( $is_active ? 'true' : 'false' ) . '"'
				. ' aria-controls="' . esc_attr( $panel_id ) . '"'
				. ' tabindex="' . ( $is_active ? '0' : '-1' ) . '"'
				. ( '' !== $anchor ? ' data-anchor="' . esc_attr( $anchor ) . '"' : '' )
				. '>';

			if ( '' !== $icon ) {
				echo '<span class="imagint-ptabs__icon" aria-hidden="true">' . $icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			echo '<span class="imagint-ptabs__title">' . wp_kses_post( $title ) . '</span>';
			echo '</button>';
		}

		echo '</div>';

		/* ---- Panels ---- */
		echo '<div class="imagint-ptabs__panels">';

		foreach ( $items as $i => $item ) {
			$n         = $i + 1;
			$is_active = ( $i === $active );
			$anchor    = ! empty( $item['item_id'] ) ? sanitize_title( $item['item_id'] ) : '';
			$tab_id    = '' !== $anchor ? $anchor : 'imagint-ptabs-' . $wid . '-t' . $n;
			$panel_id  = 'imagint-ptabs-' . $wid . '-p' . $n;
			$source    = isset( $item['source'] ) && 'template' === $item['source'] ? 'template' : 'editor';

			echo '<div class="imagint-ptabs__panel' . ( $is_active ? ' is-active' : '' ) . '" role="tabpanel"'
				. ' id="' . esc_attr( $panel_id ) . '"'
				. ' aria-labelledby="' . esc_attr( $tab_id ) . '"'
				. ' tabindex="0"'
				. ( $is_active ? '' : ' hidden' )
				. '>';
			echo '<div class="imagint-ptabs__body">';

			if ( 'template' === $source ) {
				$this->render_template_content( isset( $item['template_id'] ) ? $item['template_id'] : 0 );
			} else {
				$content = isset( $item['content'] ) ? $item['content'] : '';
				echo $this->parse_text_editor( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			echo '</div></div>';
		}

		echo '</div>';
		echo '</div>';
	}
}
