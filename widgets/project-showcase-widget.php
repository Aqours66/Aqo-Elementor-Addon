<?php
/**
 * Project Showcase Widget
 *
 * Full-width hero slider: a big background image, the active title and a
 * button on top, and a looping strip of cards at the bottom. The cards
 * advance automatically, the background and title change with the active
 * card, and a counter + progress bar shows the position.
 *
 * Slides are pulled from any post type (default: "project"), so no shortcode
 * is needed.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Project_Showcase_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_project_showcase';
	}

	public function get_title() {
		return __( 'Project Showcase', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-slider-full-screen';
	}

	public function get_keywords() {
		return array( 'project', 'showcase', 'slider', 'hero', 'carousel', 'cards', 'portfolio' );
	}

	public function get_script_depends(): array {
		return array( 'project-showcase-script' );
	}

	public function get_style_depends(): array {
		return array( 'project-showcase-style' );
	}

	private function post_type_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'attachment' === $slug ) {
				continue;
			}
			$options[ $slug ] = $obj->labels->singular_name ? $obj->labels->singular_name : $slug;
		}
		return $options;
	}

	protected function register_controls() {

		/* ---------------- Content: Query ---------------- */
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'posts',
				'options' => array(
					'posts'  => __( 'Posts / Custom Post Type', 'elementor-addon' ),
					'manual' => __( 'Manual Items', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'post_type',
			array(
				'label'     => __( 'Post Type', 'elementor-addon' ),
				'description' => __( 'The kind of content to use: Posts, Pages, or a custom type such as Projects.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => post_type_exists( 'project' ) ? 'project' : 'post',
				'options'   => $this->post_type_options(),
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'       => __( 'Number of Slides', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => -1,
				'min'         => -1,
				'description' => __( '-1 shows all.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'     => __( 'Order By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'condition' => array( 'source' => 'posts' ),
				'default'   => 'date',
				'options' => array(
					'date'       => __( 'Date', 'elementor-addon' ),
					'title'      => __( 'Title', 'elementor-addon' ),
					'menu_order' => __( 'Menu Order', 'elementor-addon' ),
					'rand'       => __( 'Random', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'condition' => array( 'source' => 'posts' ),
				'default'   => 'DESC',
				'options' => array(
					'DESC' => __( 'Descending', 'elementor-addon' ),
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Manual Items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label'     => __( 'Items', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'source' => 'manual' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Project Title', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'   => __( 'Short Description', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Short description', 'elementor-addon' ),
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array( 'title' => __( 'Project One', 'elementor-addon' ) ),
					array( 'title' => __( 'Project Two', 'elementor-addon' ) ),
					array( 'title' => __( 'Project Three', 'elementor-addon' ) ),
					array( 'title' => __( 'Project Four', 'elementor-addon' ) ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Slider ---------------- */
		$this->start_controls_section(
			'section_slider',
			array(
				'label' => __( 'Slider', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Autoplay does not run inside the editor.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'interval',
			array(
				'label'     => __( 'Seconds per Slide', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 10,
				'min'       => 2,
				'max'       => 60,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'VIEW PROJECT', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label'   => __( 'Button Icon', 'elementor-addon' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-arrow-right',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'show_excerpt',
			array(
				'label'        => __( 'Show Excerpt on Cards', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_tracker',
			array(
				'label'        => __( 'Show Counter & Progress Bar', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Slider ---------------- */
		$this->start_controls_section(
			'style_slider',
			array(
				'label' => __( 'Slider', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'min_height',
			array(
				'label'      => __( 'Min Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 300, 'max' => 1600 ),
					'vh' => array( 'min' => 30, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-showcase' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'slider_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-showcase' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-overlay' => 'background: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Title ---------------- */
		$this->start_controls_section(
			'style_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .ps-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'title_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'px' => array( 'min' => 200, 'max' => 1400 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-title' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'top_offset',
			array(
				'label'      => __( 'Left Offset', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 600 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-top' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .ps-button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Icon Circle', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button-icon' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button:hover' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_bg_hover',
			array(
				'label'     => __( 'Icon Circle', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button:hover .ps-button-icon' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-button:hover .ps-button-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .ps-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-button' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Cards ---------------- */
		$this->start_controls_section(
			'style_cards',
			array(
				'label' => __( 'Cards', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'card_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 180, 'max' => 800 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-item' => 'flex: 0 0 {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 500 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-card' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-track' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-card' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_img_radius',
			array(
				'label'      => __( 'Image Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-card-img' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_blur',
			array(
				'label'      => __( 'Background Blur', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-card' => '-webkit-backdrop-filter: blur({{SIZE}}{{UNIT}}); backdrop-filter: blur({{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->start_controls_tabs( 'card_tabs' );

		$this->start_controls_tab( 'card_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-card' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-card' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'card_active', array( 'label' => __( 'Active', 'elementor-addon' ) ) );

		$this->add_control(
			'card_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-item.is-active .ps-card' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_border_active',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-item.is-active .ps-card' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Card Text ---------------- */
		$this->start_controls_section(
			'style_card_text',
			array(
				'label' => __( 'Card Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ps-card-title',
			)
		);

		$this->add_control(
			'card_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-card-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_title_color_hover',
			array(
				'label'     => __( 'Title Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-item:hover .ps-card-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'card_excerpt_typography',
				'label'     => __( 'Excerpt Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ps-card-excerpt',
				'separator' => 'before',
				'condition' => array( 'show_excerpt' => 'yes' ),
			)
		);

		$this->add_control(
			'card_excerpt_color',
			array(
				'label'     => __( 'Excerpt Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-card-excerpt' => 'color: {{VALUE}};' ),
				'condition' => array( 'show_excerpt' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Counter ---------------- */
		$this->start_controls_section(
			'style_tracker',
			array(
				'label'     => __( 'Counter & Progress', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_tracker' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tracker_typography',
				'selector' => '{{WRAPPER}} .ps-tracker',
			)
		);

		$this->add_responsive_control(
			'tracker_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'px' => array( 'min' => 100, 'max' => 800 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-tracker' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tracker_color',
			array(
				'label'     => __( 'Number Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-index' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tracker_total_color',
			array(
				'label'     => __( 'Total Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-total' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Bar Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-bar' => 'background: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Progress Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ps-progress' => 'background: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$placeholder = Utils::get_placeholder_image_src();
		$slides      = array();

		if ( 'manual' === ( isset( $s['source'] ) ? $s['source'] : 'posts' ) ) {
			$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
			foreach ( $items as $item ) {
				$img   = '';
				$thumb = '';
				if ( ! empty( $item['image']['id'] ) ) {
					$img   = wp_get_attachment_image_url( $item['image']['id'], 'full' );
					$thumb = wp_get_attachment_image_url( $item['image']['id'], 'large' );
				}
				if ( ! $img && ! empty( $item['image']['url'] ) ) {
					$img = $item['image']['url'];
				}
				if ( ! $img ) {
					$img = $placeholder;
				}
				$link     = isset( $item['link']['url'] ) ? $item['link']['url'] : '';
				$slides[] = array(
					'title'   => isset( $item['title'] ) ? $item['title'] : '',
					'link'    => '' !== $link ? $link : '#',
					'target'  => ! empty( $item['link']['is_external'] ) ? '_blank' : '',
					'img'     => $img,
					'thumb'   => $thumb ? $thumb : $img,
					'excerpt' => isset( $item['description'] ) ? wp_strip_all_tags( $item['description'] ) : '',
				);
			}
		} else {
			$post_type = ! empty( $s['post_type'] ) && post_type_exists( $s['post_type'] ) ? $s['post_type'] : 'post';
			$per_page  = isset( $s['posts_per_page'] ) && '' !== $s['posts_per_page'] ? (int) $s['posts_per_page'] : -1;
			$orderby   = ! empty( $s['orderby'] ) ? $s['orderby'] : 'date';
			$order     = 'ASC' === ( isset( $s['order'] ) ? $s['order'] : 'DESC' ) ? 'ASC' : 'DESC';

			$query = new WP_Query(
				array(
					'post_type'           => $post_type,
					'posts_per_page'      => $per_page,
					'orderby'             => $orderby,
					'order'               => $order,
					'post_status'         => 'publish',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);

			while ( $query->have_posts() ) {
				$query->the_post();
				$id       = get_the_ID();
				$img      = get_the_post_thumbnail_url( $id, 'full' );
				$thumb    = get_the_post_thumbnail_url( $id, 'large' );
				$slides[] = array(
					'title'   => get_the_title(),
					'link'    => get_permalink(),
					'target'  => '',
					'img'     => $img ? $img : $placeholder,
					'thumb'   => $thumb ? $thumb : ( $img ? $img : $placeholder ),
					'excerpt' => wp_strip_all_tags( get_the_excerpt() ),
				);
			}
			wp_reset_postdata();
		}

		if ( empty( $slides ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="ps-showcase"><div class="ps-overlay"></div><p class="ps-empty">' . esc_html__( 'No items found.', 'elementor-addon' ) . '</p></div>';
			}
			return;
		}

		$total        = count( $slides );
		$show_excerpt = 'yes' === ( isset( $s['show_excerpt'] ) ? $s['show_excerpt'] : 'yes' );
		$show_tracker = 'yes' === ( isset( $s['show_tracker'] ) ? $s['show_tracker'] : 'yes' );
		$autoplay     = 'yes' === ( isset( $s['autoplay'] ) ? $s['autoplay'] : 'yes' ) ? 'yes' : 'no';
		$interval     = isset( $s['interval'] ) && (float) $s['interval'] > 0 ? (float) $s['interval'] : 10;
		$btn_text     = isset( $s['button_text'] ) ? $s['button_text'] : '';
		$first        = $slides[0];
		?>
		<div class="ps-showcase" data-autoplay="<?php echo esc_attr( $autoplay ); ?>" data-interval="<?php echo esc_attr( $interval ); ?>">

			<div class="ps-bg" style="background-image:url('<?php echo esc_url( $first['img'] ); ?>')"></div>
			<div class="ps-overlay"></div>

			<div class="ps-top">
				<h2 class="ps-title"><?php echo esc_html( $first['title'] ); ?></h2>

				<a class="ps-button" href="<?php echo esc_url( $first['link'] ); ?>"<?php echo $first['target'] ? ' target="_blank" rel="noopener"' : ''; ?>>
					<?php if ( '' !== $btn_text ) : ?>
						<span class="ps-button-text"><?php echo esc_html( $btn_text ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $s['button_icon']['value'] ) ) : ?>
						<span class="ps-button-icon"><?php Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
					<?php endif; ?>
				</a>
			</div>

			<div class="ps-viewport">

				<?php if ( $show_tracker ) : ?>
					<div class="ps-tracker" aria-hidden="true">
						<div class="ps-index">01</div>
						<div class="ps-bar"><div class="ps-progress"></div></div>
						<div class="ps-total"><?php echo esc_html( str_pad( (string) $total, 2, '0', STR_PAD_LEFT ) ); ?></div>
					</div>
				<?php endif; ?>

				<div class="ps-track">
					<?php foreach ( $slides as $i => $slide ) : ?>
						<a class="ps-item<?php echo 0 === $i ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( $slide['link'] ); ?>"
							data-index="<?php echo esc_attr( $i ); ?>"
							<?php echo $slide['target'] ? 'target="_blank" rel="noopener"' : ''; ?>
							data-target="<?php echo esc_attr( $slide['target'] ); ?>"
							data-title="<?php echo esc_attr( $slide['title'] ); ?>"
							data-img="<?php echo esc_url( $slide['img'] ); ?>">

							<div class="ps-card">
								<div class="ps-card-img" style="background-image:url('<?php echo esc_url( $slide['thumb'] ); ?>')"></div>

								<div class="ps-card-content">
									<h3 class="ps-card-title"><?php echo esc_html( $slide['title'] ); ?></h3>
									<?php if ( $show_excerpt && '' !== $slide['excerpt'] ) : ?>
										<p class="ps-card-excerpt"><?php echo esc_html( $slide['excerpt'] ); ?></p>
									<?php endif; ?>
								</div>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
