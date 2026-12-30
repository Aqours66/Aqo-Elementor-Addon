<?php
/**
 * Flex Hover Cards – Elementor Widget (with links)
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Flex_Hover_Cards_Widget extends \Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'cards',
			'fields'     => array(
				'card_image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'card_title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'card_subtitle' => array( 'label' => __( 'Subtitle', 'elementor-addon' ), 'type' => 'text', 'post' => 'term' ),
				'card_link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
		);
	}


	public function get_name() {
		return 'flex_hover_cards';
	}

	public function get_title() {
		return __( 'Flex Hover Cards', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_keywords() {
		return array( 'gallery', 'hover', 'cards', 'flex', 'link' );
	}

	public function get_style_depends() {
		return array( 'flex-hover-cards-style' );
	}

	public function get_script_depends() {
		return array( 'flex-hover-cards-script' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Cards', 'elementor-addon' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'card_image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'card_title',
			array(
				'label'       => __( 'Title (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'card_subtitle',
			array(
				'label'       => __( 'Subtitle (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'card_link',
			array(
				'label'         => __( 'Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
				'default'       => array(
					'url'         => '',
					'is_external' => false,
					'nofollow'    => false,
				),
			)
		);

		$this->add_control(
			'cards',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array_fill( 0, 5, array() ),
				'title_field' => '{{{ card_title ? card_title : "Card" }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'card_thumb',
				'default'   => 'large',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
				'default' => 'h3',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Layout ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'container_max_width',
			array(
				'label'      => __( 'Max Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 300, 'max' => 2400 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 1440, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .flex-hover-container' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'container_padding',
			array(
				'label'      => __( 'Container Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'tablet_default' => array( 'top' => '0', 'right' => '2', 'bottom' => '0', 'left' => '2', 'unit' => 'rem', 'isLinked' => false ),
				'mobile_default' => array( 'top' => '0', 'right' => '1', 'bottom' => '0', 'left' => '1', 'unit' => 'rem', 'isLinked' => false ),
				'selectors'  => array(
					'{{WRAPPER}} .flex-hover-container' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'     => __( 'Card Spacing', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'default'   => array( 'size' => 4, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container .card__inner' => 'margin: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_height',
			array(
				'label'      => __( 'Image Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 100, 'max' => 1200 ),
					'vh' => array( 'min' => 10, 'max' => 150 ),
				),
				'default'        => array( 'size' => 600, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 500, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 400, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .flex-hover-container picture' => 'padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'hover_flex_basis',
			array(
				'label'      => __( 'Hover Expand (%)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 10, 'max' => 80 ) ),
				'default'    => array( 'size' => 30, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .flex-hover-container .card:hover' => 'flex-basis: {{SIZE}}%;',
				),
			)
		);

		$this->add_control(
			'transition_speed',
			array(
				'label'      => __( 'Transition Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 2000, 'step' => 50 ) ),
				'default'    => array( 'size' => 600, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .flex-hover-container .card' => 'transition-duration: {{SIZE}}ms;',
				),
			)
		);

		$this->add_control(
			'inactive_opacity',
			array(
				'label'       => __( 'Other Cards Opacity (on hover)', 'elementor-addon' ),
				'description' => __( 'How faded the cards you are not hovering become. 1 = no fading.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'default'     => array( 'size' => 0.2 ),
				'selectors'   => array(
					'{{WRAPPER}} .flex-hover-container .card:not(.is-active):not(:hover)' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Card ---------------- */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'     => __( 'Border Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container .card__inner' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container .card__inner' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Image Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'fill'    => __( 'Fill', 'elementor-addon' ),
				),
				'default'   => 'cover',
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container picture img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_position',
			array(
				'label'     => __( 'Image Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'center'        => __( 'Center', 'elementor-addon' ),
					'top'           => __( 'Top', 'elementor-addon' ),
					'bottom'        => __( 'Bottom', 'elementor-addon' ),
					'left'          => __( 'Left', 'elementor-addon' ),
					'right'         => __( 'Right', 'elementor-addon' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container picture img' => 'object-position: {{VALUE}};',
				),
			)
		);

		$this->start_controls_tabs( 'card_state_tabs' );

		$this->start_controls_tab( 'card_state_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .flex-hover-container .card__inner',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .flex-hover-container .card__inner',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'card_state_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'card_border_color_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container .card:hover .card__inner' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow_hover',
				'selector' => '{{WRAPPER}} .flex-hover-container .card:hover .card__inner',
			)
		);

		$this->add_control(
			'image_hover_scale',
			array(
				'label'     => __( 'Image Zoom', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 1.5, 'step' => 0.01 ) ),
				'selectors' => array(
					'{{WRAPPER}} .flex-hover-container .card:hover picture img' => 'transform: scale({{SIZE}});',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Caption ---------------- */
		$this->start_controls_section(
			'section_style_caption',
			array(
				'label' => __( 'Caption', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'caption_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'Captions show when you add a Title or Subtitle to a card.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'caption_show_on',
			array(
				'label'        => __( 'Show Only on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'fhc-caption-hover-',
			)
		);

		$this->add_responsive_control(
			'caption_position',
			array(
				'label'     => __( 'Vertical Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'center'     => array( 'title' => __( 'Middle', 'elementor-addon' ), 'icon' => 'eicon-v-align-middle' ),
					'flex-end'   => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'flex-end',
				'selectors' => array(
					'{{WRAPPER}} .fhc-caption' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'caption_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array(
					'{{WRAPPER}} .fhc-caption' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'caption_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'top'      => '20',
					'right'    => '20',
					'bottom'   => '20',
					'left'     => '20',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .fhc-caption' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'caption_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .fhc-caption',
				'fields_options' => array(
					'background' => array( 'default' => 'gradient' ),
					'color'      => array( 'default' => 'rgba(0,0,0,0)' ),
					'color_b'    => array( 'default' => 'rgba(0,0,0,0.65)' ),
					'gradient_angle' => array( 'default' => array( 'unit' => 'deg', 'size' => 180 ) ),
				),
			)
		);

		$this->add_control(
			'title_heading',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .fhc-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .fhc-title',
			)
		);

		$this->add_control(
			'subtitle_heading',
			array(
				'label'     => __( 'Subtitle', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'subtitle_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .fhc-subtitle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'subtitle_typography',
				'selector' => '{{WRAPPER}} .fhc-subtitle',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['cards'] = $dynamic;
		}

		if ( empty( $settings['cards'] ) ) {
			echo '<p>' . esc_html__( 'No cards defined.', 'elementor-addon' ) . '</p>';
			return;
		}

		$title_tag = Utils::validate_html_tag( $settings['title_tag'] );
		?>
		<div class="flex-hover-container">
			<?php
			foreach ( $settings['cards'] as $index => $item ) :
				$image_id = isset( $item['card_image']['id'] ) ? (int) $item['card_image']['id'] : 0;
				$img_url  = '';
				if ( $image_id ) {
					$img_url = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'card_thumb', $settings );
				}
				if ( ! $img_url && ! empty( $item['card_image']['url'] ) ) {
					$img_url = $item['card_image']['url'];
				}
				// Posts without a featured image would otherwise print an empty src.
				if ( ! $img_url ) {
					$img_url = Utils::get_placeholder_image_src();
				}

				$alt = $image_id ? (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';
				if ( '' === $alt && ! empty( $item['card_title'] ) ) {
					$alt = $item['card_title'];
				}

				$key      = 'card_' . $index;
				$has_link = ! empty( $item['card_link']['url'] );
				$this->add_render_attribute( $key, 'class', 'card' );
				if ( $has_link ) {
					$this->add_link_attributes( $key, $item['card_link'] );
				}
				$tag = $has_link ? 'a' : 'div';
				if ( ! $has_link ) {
					$this->add_render_attribute( $key, 'tabindex', '0' );
					if ( ! empty( $item['card_title'] ) ) {
						$this->add_render_attribute( $key, array( 'role' => 'group', 'aria-label' => $item['card_title'] ) );
					}
				}

				$has_caption = ! empty( $item['card_title'] ) || ! empty( $item['card_subtitle'] );
				?>
				<<?php echo esc_html( $tag ); ?> <?php $this->print_render_attribute_string( $key ); ?>>
					<div class="card__inner">
						<picture><img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async"></picture>
						<?php if ( $has_caption ) : ?>
							<div class="fhc-caption">
								<?php if ( ! empty( $item['card_title'] ) ) : ?>
									<<?php echo esc_html( $title_tag ); ?> class="fhc-title"><?php echo esc_html( $item['card_title'] ); ?></<?php echo esc_html( $title_tag ); ?>>
								<?php endif; ?>
								<?php if ( ! empty( $item['card_subtitle'] ) ) : ?>
									<span class="fhc-subtitle"><?php echo esc_html( $item['card_subtitle'] ); ?></span>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</<?php echo esc_html( $tag ); ?>>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
