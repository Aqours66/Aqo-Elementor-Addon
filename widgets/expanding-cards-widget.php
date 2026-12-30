<?php
/**
 * Expanding Cards Widget
 *
 * @package Elementor_Addon
 */

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Expanding_Cards_Widget extends \Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'cards',
			'fields'     => array(
				'title'   => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'content' => array( 'label' => __( 'Content', 'elementor-addon' ), 'type' => 'text', 'post' => 'excerpt' ),
				'image'   => array( 'label' => __( 'Background Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'link'    => array( 'label' => __( 'Card URL', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
		);
	}



	public function get_name() {
		return 'expanding_cards';
	}

	public function get_title() {
		return __( 'Expanding Cards', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_keywords() {
		return array( 'cards', 'expand', 'accordion', 'image', 'hover' );
	}

	public function get_script_depends(): array {
		return array( 'expanding-cards-js' );
	}

	public function get_style_depends(): array {
		return array( 'expanding-cards-css' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Cards ---------------- */
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Cards', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => __( 'Card Title', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'dynamic' => array( 'active' => true ),
				'default' => __( 'Card content goes here.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Background Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'         => __( 'Card URL', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
			)
		);

		$this->add_control(
			'cards',
			array(
				'label'       => __( 'Cards', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(),
				'title_field' => '{{{ title }}}',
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
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
				'default' => 'h3',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Behavior ---------------- */
		$this->start_controls_section(
			'behavior_section',
			array(
				'label' => __( 'Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'expand_trigger',
			array(
				'label'   => __( 'Expand On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'click' => __( 'Click', 'elementor-addon' ),
					'hover' => __( 'Hover', 'elementor-addon' ),
				),
				'default' => 'click',
			)
		);

		$this->add_control(
			'default_active',
			array(
				'label'   => __( 'Open by Default', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'none'  => __( 'None', 'elementor-addon' ),
					'first' => __( 'First Card', 'elementor-addon' ),
				),
				'default' => 'none',
			)
		);

		$this->add_responsive_control(
			'expand_ratio',
			array(
				'label'      => __( 'Expanded Card Size (x)', 'elementor-addon' ),
				'description' => __( 'How many times bigger the open card is compared with a closed card. Can be set per device.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1.5, 'max' => 10, 'step' => 0.5 ) ),
				'default'    => array( 'size' => 5, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 4, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 4, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ecw-card.active' => 'flex: {{SIZE}};',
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
				'default'    => array( 'size' => 500, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ecw-card' => 'transition-duration: {{SIZE}}ms;',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Layout ---------------- */
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'     => __( 'Direction', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'row'    => array( 'title' => __( 'Horizontal', 'elementor-addon' ), 'icon' => 'eicon-arrow-right' ),
					'column' => array( 'title' => __( 'Vertical', 'elementor-addon' ), 'icon' => 'eicon-arrow-down' ),
				),
				'default'   => 'row',
				'tablet_default' => 'row',
				'mobile_default' => 'column',
				'toggle'    => false,
				'selectors' => array(
					'{{WRAPPER}} .ecw-expanding-cards' => 'flex-direction: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'     => __( 'Gap Between Cards', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 10, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .ecw-expanding-cards' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_height',
			array(
				'label'      => __( 'Widget Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 100, 'max' => 1000 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
				),
				'default'    => array( 'size' => 300, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 350, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 480, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ecw-expanding-cards' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Card ---------------- */
		$this->start_controls_section(
			'style_card_section',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'tablet_default' => array( 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px', 'isLinked' => true ),
				'mobile_default' => array( 'top' => '14', 'right' => '14', 'bottom' => '14', 'left' => '14', 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array(
					'{{WRAPPER}} .ecw-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_border_radius',
			array(
				'label'     => __( 'Border Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .ecw-card' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'bg_size',
			array(
				'label'     => __( 'Image Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'auto'    => __( 'Auto', 'elementor-addon' ),
				),
				'default'   => 'cover',
				'selectors' => array(
					'{{WRAPPER}} .ecw-card' => 'background-size: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'bg_position',
			array(
				'label'     => __( 'Image Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'center center' => __( 'Center', 'elementor-addon' ),
					'top center'    => __( 'Top', 'elementor-addon' ),
					'bottom center' => __( 'Bottom', 'elementor-addon' ),
					'center left'   => __( 'Left', 'elementor-addon' ),
					'center right'  => __( 'Right', 'elementor-addon' ),
				),
				'default'   => 'center center',
				'selectors' => array(
					'{{WRAPPER}} .ecw-card' => 'background-position: {{VALUE}};',
				),
			)
		);

		$this->start_controls_tabs( 'card_state_tabs' );

		$this->start_controls_tab( 'card_state_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ecw-card::before' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .ecw-card',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .ecw-card',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'card_state_active', array( 'label' => __( 'Open / Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'overlay_color_active',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ecw-card.active::before, {{WRAPPER}} .ecw-card:hover::before' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_border_color_active',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ecw-card.active, {{WRAPPER}} .ecw-card:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow_active',
				'selector' => '{{WRAPPER}} .ecw-card.active, {{WRAPPER}} .ecw-card:hover',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Content ---------------- */
		$this->start_controls_section(
			'style_content_section',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .ecw-card-content' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'content_v_align',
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
					'{{WRAPPER}} .ecw-card' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'content_gap',
			array(
				'label'     => __( 'Gap Between Title and Content', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .ecw-card .ecw-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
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
				'selectors' => array(
					'{{WRAPPER}} .ecw-card .ecw-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .ecw-card .ecw-title',
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'title_text_shadow',
				'selector' => '{{WRAPPER}} .ecw-card .ecw-title',
			)
		);

		$this->add_control(
			'text_heading',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'content_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ecw-card .ecw-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'content_typography',
				'selector' => '{{WRAPPER}} .ecw-card .ecw-text',
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'text_text_shadow',
				'selector' => '{{WRAPPER}} .ecw-card .ecw-text',
			)
		);

		$this->add_control(
			'inactive_content_opacity',
			array(
				'label'      => __( 'Content Opacity (closed card)', 'elementor-addon' ),
				'description' => __( '0 hides the text on closed cards. Raise it to keep titles visible.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'default'    => array( 'size' => 0 ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .ecw-card:not(.active) .ecw-card-content' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings[ 'cards' ] = $dynamic;
		}

		if ( empty( $settings['cards'] ) ) {
			return;
		}

		$title_tag = Utils::validate_html_tag( $settings['title_tag'] );

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'        => 'ecw-expanding-cards',
				'data-trigger' => ( isset( $settings['expand_trigger'] ) && 'hover' === $settings['expand_trigger'] ) ? 'hover' : 'click',
				'data-default' => ( isset( $settings['default_active'] ) && 'first' === $settings['default_active'] ) ? 'first' : 'none',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<?php
			foreach ( $settings['cards'] as $index => $card ) :
				$image_id = isset( $card['image']['id'] ) ? (int) $card['image']['id'] : 0;
				$img_url  = '';
				if ( $image_id ) {
					$img_url = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'card_thumb', $settings );
				}
				if ( ! $img_url && ! empty( $card['image']['url'] ) ) {
					$img_url = $card['image']['url'];
				}

				$link_key = 'card_link_' . $index;
				$has_link = ! empty( $card['link']['url'] );
				if ( $has_link ) {
					$this->add_render_attribute( $link_key, 'class', 'ecw-card-link' );
					$this->add_render_attribute( $link_key, 'aria-expanded', 'false' ); // Kept up to date by expanding-cards.js.
					$this->add_link_attributes( $link_key, $card['link'] );
				}

				$style = $img_url ? 'background-image: url(' . esc_url( $img_url ) . ');' : '';
				?>
				<?php if ( $has_link ) : ?>
					<a <?php $this->print_render_attribute_string( $link_key ); ?>>
				<?php endif; ?>
				<div class="ecw-card" style="<?php echo esc_attr( $style ); ?>" <?php echo $has_link ? '' : 'tabindex="0" role="button" aria-expanded="false"'; ?>>
					<div class="ecw-card-content">
						<?php if ( ! empty( $card['title'] ) ) : ?>
							<<?php echo esc_html( $title_tag ); ?> class="ecw-title"><?php echo esc_html( $card['title'] ); ?></<?php echo esc_html( $title_tag ); ?>>
						<?php endif; ?>
						<?php if ( ! empty( $card['content'] ) ) : ?>
							<p class="ecw-text"><?php echo esc_html( $card['content'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( $has_link ) : ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
