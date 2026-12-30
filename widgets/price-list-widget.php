<?php
/**
 * Price List / Menu Widget
 *
 * A menu or price list: the name on the left, a dotted line, the price on the right, and
 * a short description under it. Meant for restaurant and cafe menus, salon and spa price
 * lists, service rates and tickets.
 *
 * Each row can also carry a small badge (New, Vegan), an old price shown struck through,
 * a thumbnail and a link. A "Heading" row starts a new section (Starters, Mains ...).
 * The list can run in one, two or three columns, set per screen size. Pure CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Border;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Price_List_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'title' => array( 'label' => __( 'Name', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'price' => array( 'label' => __( 'Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'old_price' => array( 'label' => __( 'Old Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'description' => array( 'label' => __( 'Description', 'elementor-addon' ), 'type' => 'text', 'post' => 'excerpt' ),
				'badge' => array( 'label' => __( 'Badge', 'elementor-addon' ), 'type' => 'text', 'post' => 'term' ),
				'image' => array( 'label' => __( 'Picture', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
			'defaults'   => array(
				'item_type' => 'item',
			),
		);
	}


	public function get_name() {
		return 'imagint_price_list';
	}

	public function get_title() {
		return __( 'Price List / Menu', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-price-list';
	}

	public function get_keywords() {
		return array( 'price list', 'menu', 'prices', 'restaurant', 'cafe', 'food', 'drinks', 'services', 'rates', 'dotted' );
	}

	public function get_style_depends(): array {
		return array( 'price-list-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'item_type',
			array(
				'label'   => __( 'Row Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'item',
				'options' => array(
					'item'    => __( 'Item with a price', 'elementor-addon' ),
					'heading' => __( 'Section heading', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Item name', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'price',
			array(
				'label'       => __( 'Price', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'RM 12.00', 'elementor-addon' ),
				'description' => __( 'Type it the way it should show, with the currency. Also works for text such as "From RM 50" or "Ask us".', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'item_type' => 'item' ),
			)
		);

		$repeater->add_control(
			'old_price',
			array(
				'label'       => __( 'Old Price', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Shown crossed out before the price, for offers.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'item_type' => 'item' ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'       => __( 'Description', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'item_type' => 'item' ),
			)
		);

		$repeater->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'New, Vegan, Popular', 'elementor-addon' ),
				'description' => __( 'Optional. A small label next to the name.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'item_type' => 'item' ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'     => __( 'Picture', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'item_type' => 'item' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'     => __( 'Link', 'elementor-addon' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'item_type' => 'item' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Rows', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array(
						'item_type' => 'heading',
						'title'     => __( 'Coffee', 'elementor-addon' ),
					),
					array(
						'item_type'   => 'item',
						'title'       => __( 'Flat White', 'elementor-addon' ),
						'description' => __( 'Double shot with silky steamed milk.', 'elementor-addon' ),
						'price'       => __( 'RM 12.00', 'elementor-addon' ),
					),
					array(
						'item_type' => 'item',
						'title'     => __( 'Iced Latte', 'elementor-addon' ),
						'price'     => __( 'RM 13.00', 'elementor-addon' ),
						'badge'     => __( 'Popular', 'elementor-addon' ),
					),
					array(
						'item_type'   => 'item',
						'title'       => __( 'Cold Brew', 'elementor-addon' ),
						'description' => __( 'Steeped for 18 hours, served over ice.', 'elementor-addon' ),
						'price'       => __( 'RM 12.00', 'elementor-addon' ),
						'old_price'   => __( 'RM 15.00', 'elementor-addon' ),
					),
					array(
						'item_type' => 'heading',
						'title'     => __( 'Bites', 'elementor-addon' ),
					),
					array(
						'item_type'   => 'item',
						'title'       => __( 'Butter Croissant', 'elementor-addon' ),
						'description' => __( 'Baked every morning.', 'elementor-addon' ),
						'price'       => __( 'RM 8.00', 'elementor-addon' ),
					),
					array(
						'item_type' => 'item',
						'title'     => __( 'Kaya Toast Set', 'elementor-addon' ),
						'price'     => __( 'RM 10.00', 'elementor-addon' ),
						'badge'     => __( 'New', 'elementor-addon' ),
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

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'tablet_default' => '1',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
				'selectors'      => array( '{{WRAPPER}} .ipl' => '--ipl-cols: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'leader_style',
			array(
				'label'     => __( 'Line Between Name And Price', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dotted',
				'options'   => array(
					'dotted' => __( 'Dotted', 'elementor-addon' ),
					'dashed' => __( 'Dashed', 'elementor-addon' ),
					'solid'  => __( 'Solid', 'elementor-addon' ),
					'none'   => __( 'None (price stays on the right)', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ipl' => '--ipl-leader-style: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Name HTML Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h4',
				'options'   => array(
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Section Heading HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'div' => 'div',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Rows ---------------- */
		$this->start_controls_section(
			'section_style_rows',
			array(
				'label' => __( 'Rows', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Space Between Rows', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 22,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'col_gap',
			array(
				'label'      => __( 'Space Between Columns', 'elementor-addon' ),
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
					'size' => 48,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-col-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'row_border',
				'label'     => __( 'Divider Under Each Row', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ipl-item:not(.ipl-item--heading)',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'row_padding',
			array(
				'label'      => __( 'Row Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ipl-item:not(.ipl-item--heading)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Name, description, price ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_text_style( 'ipl_title', __( 'Name', 'elementor-addon' ), '{{WRAPPER}} .ipl-title, {{WRAPPER}} .ipl-title a' );

		$this->add_control(
			'title_hover_color',
			array(
				'label'     => __( 'Linked Name Color On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipl-title a:hover, {{WRAPPER}} .ipl-title a:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_text_style( 'ipl_desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .ipl-desc' );

		$this->add_responsive_control(
			'desc_space',
			array(
				'label'      => __( 'Space Above The Description', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .ipl-desc' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_text_style( 'ipl_price', __( 'Price', 'elementor-addon' ), '{{WRAPPER}} .ipl-now' );
		$this->add_text_style( 'ipl_old', __( 'Old Price', 'elementor-addon' ), '{{WRAPPER}} .ipl-old' );

		$this->end_controls_section();

		/* ---------------- Style: Line ---------------- */
		$this->start_controls_section(
			'section_style_leader',
			array(
				'label' => __( 'Line Between Name And Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'leader_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipl' => '--ipl-leader-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'leader_width',
			array(
				'label'      => __( 'Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 8,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-leader-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'leader_gap',
			array(
				'label'      => __( 'Space On Both Sides', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-leader-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'leader_offset',
			array(
				'label'       => __( 'Move Up Or Down', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => -12,
						'max' => 12,
					),
				),
				'description' => __( 'The line sits on the base of the text. Use a negative number to lift it to the middle of the letters.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ipl' => '--ipl-leader-offset: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Badge ---------------- */
		$this->start_controls_section(
			'section_style_badge',
			array(
				'label' => __( 'Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipl-badge' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_text_style( 'ipl_badge', __( 'Text', 'elementor-addon' ), '{{WRAPPER}} .ipl-badge' );

		$this->add_responsive_control(
			'badge_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ipl-badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .ipl-badge' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Picture ---------------- */
		$this->start_controls_section(
			'section_style_image',
			array(
				'label' => __( 'Picture', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 200,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 72,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-img: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_gap',
			array(
				'label'      => __( 'Space Between Picture And Text', 'elementor-addon' ),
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
					'size' => 16,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl' => '--ipl-img-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'  => array( '{{WRAPPER}} .ipl-img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Section headings ---------------- */
		$this->start_controls_section(
			'section_style_heading',
			array(
				'label' => __( 'Section Headings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_text_style( 'ipl_heading', __( 'Heading', 'elementor-addon' ), '{{WRAPPER}} .ipl-heading' );

		$this->add_control(
			'heading_line_color',
			array(
				'label'     => __( 'Line Under The Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipl-heading' => 'border-bottom-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'heading_space',
			array(
				'label'      => __( 'Space Above A Heading', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .ipl-item--heading:not(:first-child)' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Picture of one row (empty string when none).
	 *
	 * @param array $image Elementor media value.
	 * @return string
	 */
	private function picture_html( $image ) {
		if ( ! empty( $image['id'] ) ) {
			return wp_get_attachment_image(
				(int) $image['id'],
				'medium',
				false,
				array(
					'alt'      => $this->get_image_alt( $image ),
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
		}
		if ( ! empty( $image['url'] ) ) {
			return '<img src="' . esc_url( $image['url'] ) . '" alt="" loading="lazy" decoding="async" />';
		}
		return '';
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

		$tag     = ( isset( $settings['title_tag'] ) && in_array( $settings['title_tag'], array( 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ) ? $settings['title_tag'] : 'h4';
		$h_tag   = ( isset( $settings['heading_tag'] ) && in_array( $settings['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div' ), true ) ) ? $settings['heading_tag'] : 'h3';
		$leader  = ( isset( $settings['leader_style'] ) && 'none' === $settings['leader_style'] ) ? ' ipl--no-leader' : '';
		?>
		<div class="ipl<?php echo esc_attr( $leader ); ?>">
			<ul class="ipl-list">
				<?php
				foreach ( $items as $index => $item ) :
					$title = isset( $item['title'] ) ? (string) $item['title'] : '';

					if ( isset( $item['item_type'] ) && 'heading' === $item['item_type'] ) :
						if ( '' === trim( $title ) ) {
							continue;
						}
						?>
						<li class="ipl-item ipl-item--heading">
							<<?php echo esc_html( $h_tag ); ?> class="ipl-heading"><?php echo esc_html( $title ); ?></<?php echo esc_html( $h_tag ); ?>>
						</li>
						<?php
						continue;
					endif;

					$desc      = isset( $item['description'] ) ? (string) $item['description'] : '';
					$price     = isset( $item['price'] ) ? trim( (string) $item['price'] ) : '';
					$old_price = isset( $item['old_price'] ) ? trim( (string) $item['old_price'] ) : '';
					$badge     = isset( $item['badge'] ) ? trim( (string) $item['badge'] ) : '';
					$has_link  = ! empty( $item['link']['url'] );
					$picture   = ! empty( $item['image'] ) ? $this->picture_html( $item['image'] ) : '';
					$has_price = ( '' !== $price || '' !== $old_price );

					$link_key = 'link_' . $index;
					if ( $has_link ) {
						$this->add_link_attributes( $link_key, $item['link'] );
					}

					$item_class = 'ipl-item' . ( '' !== $picture ? ' ipl-item--has-img' : '' );
					?>
					<li class="<?php echo esc_attr( $item_class ); ?>">
						<?php if ( '' !== $picture ) : ?>
							<span class="ipl-img"><?php echo $picture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / escaped <img> built above. ?></span>
						<?php endif; ?>
						<div class="ipl-main">
							<div class="ipl-row">
								<div class="ipl-name">
									<?php if ( '' !== trim( $title ) ) : ?>
										<<?php echo esc_html( $tag ); ?> class="ipl-title">
											<?php if ( $has_link ) : ?>
												<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( $title ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $title ); ?>
											<?php endif; ?>
										</<?php echo esc_html( $tag ); ?>>
									<?php endif; ?>
									<?php if ( '' !== $badge ) : ?>
										<span class="ipl-badge"><?php echo esc_html( $badge ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( $has_price ) : ?>
									<span class="ipl-leader" aria-hidden="true"></span>
									<span class="ipl-price">
										<?php if ( '' !== $old_price ) : ?>
											<del class="ipl-old"><?php echo esc_html( $old_price ); ?></del>
										<?php endif; ?>
										<?php if ( '' !== $price ) : ?>
											<span class="ipl-now"><?php echo esc_html( $price ); ?></span>
										<?php endif; ?>
									</span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== trim( $desc ) ) : ?>
								<div class="ipl-desc"><?php echo esc_html( $desc ); ?></div>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
