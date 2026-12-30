<?php
/**
 * Before & After Widget
 * Simple image comparison slider
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

class Elementor_Before_After_Widget extends \Imagint_Base_Widget {

	public function get_name() {
		return 'before_after_widget';
	}

	public function get_title() {
		return __( 'Before & After', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-image-before-after';
	}

	public function get_keywords() {
		return array( 'before', 'after', 'compare', 'comparison', 'slider', 'image' );
	}

	public function get_style_depends() {
		return array( 'before-after-style' );
	}

	public function get_script_depends() {
		return array( 'before-after-script' );
	}

	protected function register_controls() {

		/* ---------------- Content: Images ---------------- */
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'before_image',
			array(
				'label'   => __( 'Before Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$this->add_control(
			'after_image',
			array(
				'label'   => __( 'After Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'ba_thumb',
				'default' => 'full',
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'                => __( 'Direction', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'devices'              => array( 'desktop', 'tablet', 'mobile' ),
				'default'              => 'horizontal',
				'toggle'               => false,
				'options'              => array(
					'horizontal' => array(
						'title' => __( 'Horizontal (Left / Right)', 'elementor-addon' ),
						'icon'  => 'eicon-navigation-horizontal',
					),
					'vertical'   => array(
						'title' => __( 'Vertical (Top / Bottom)', 'elementor-addon' ),
						'icon'  => 'eicon-navigation-vertical',
					),
				),
				'description'          => __( 'Can be set per device, e.g. Left / Right on desktop and Top / Bottom on mobile.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'initial_position',
			array(
				'label'   => __( 'Initial Position (%)', 'elementor-addon' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default' => array( 'size' => 50 ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Labels ---------------- */
		$this->start_controls_section(
			'labels_section',
			array(
				'label' => __( 'Labels', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'   => __( 'Show Labels', 'elementor-addon' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'before_label_text',
			array(
				'label'       => __( 'Before Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => 'Before',
				'placeholder' => 'Before',
				'condition'   => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_control(
			'after_label_text',
			array(
				'label'       => __( 'After Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => 'After',
				'placeholder' => 'After',
				'condition'   => array( 'show_labels' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Container ---------------- */
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Container', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'container_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 150, 'max' => 1200 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 400, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container' => '--ba-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 100 ),
					'%'  => array( 'min' => 0, 'max' => 50 ),
				),
				'default'    => array( 'size' => 16, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container' => '--ba-radius: {{SIZE}}{{UNIT}};',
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
					'{{WRAPPER}} .ba-container .ba-slider-image' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'container_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ba-container' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'container_border',
				'selector'  => '{{WRAPPER}} .ba-container',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'container_shadow',
				'selector' => '{{WRAPPER}} .ba-container',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Handle ---------------- */
		$this->start_controls_section(
			'handle_style_section',
			array(
				'label' => __( 'Handle', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'handle_line_heading',
			array(
				'label' => __( 'Divider Line', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_responsive_control(
			'handle_width',
			array(
				'label'      => __( 'Line Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'    => array( 'size' => 4, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container' => '--ba-handle-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'handle_color',
			array(
				'label'     => __( 'Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ba-container' => '--ba-handle-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'handle_line_shadow',
				'selector' => '{{WRAPPER}} .ba-container .ba-slider-line',
			)
		);

		$this->add_control(
			'handle_button_heading',
			array(
				'label'     => __( 'Handle Button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'show_handle_button',
			array(
				'label'        => __( 'Show Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'handle_icon',
			array(
				'label'       => __( 'Handle Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => '',
					'library' => '',
				),
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty to use the default arrows.', 'elementor-addon' ),
				'condition'   => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'handle_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container' => '--ba-icon-size: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_control(
			'handle_button_bg',
			array(
				'label'       => __( 'Button Background', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the line color.', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}} .ba-container .ba-slider-button' => 'background-color: {{VALUE}};',
				),
				'condition'   => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_control(
			'handle_icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ba-container .ba-slider-button' => 'color: {{VALUE}};',
				),
				'condition' => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'handle_button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container .ba-slider-button' => 'padding: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'handle_button_border',
				'selector'  => '{{WRAPPER}} .ba-container .ba-slider-button',
				'condition' => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'handle_button_shadow',
				'selector'  => '{{WRAPPER}} .ba-container .ba-slider-button',
				'condition' => array( 'show_handle_button' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Labels ---------------- */
		$this->start_controls_section(
			'labels_style_section',
			array(
				'label'     => __( 'Labels', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_control(
			'label_vertical',
			array(
				'label'     => __( 'Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'top'    => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'bottom' => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'top',
				'toggle'    => false,
				'description' => __( 'Applies to the horizontal direction.', 'elementor-addon' ),
				'selectors_dictionary' => array(
					'top'    => 'top: 12px; bottom: auto;',
					'bottom' => 'bottom: 12px; top: auto;',
				),
				'selectors' => array(
					'{{WRAPPER}} .ba-container.ba-horizontal .ba-label' => '{{VALUE}}',
				),
			)
		);

		$this->add_control(
			'label_text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ba-container' => '--ba-label-text: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'label_bg_color',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0, 0, 0, 0.5)',
				'selectors' => array(
					'{{WRAPPER}} .ba-container' => '--ba-label-bg: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'           => 'label_typography',
				'selector'       => '{{WRAPPER}} .ba-container .ba-label',
				'fields_options' => array(
					'typography' => array( 'default' => 'custom' ),
					'font_size'  => array( 'default' => array( 'size' => 14, 'unit' => 'px' ) ),
					'font_weight' => array( 'default' => '600' ),
				),
			)
		);

		$this->add_responsive_control(
			'label_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container .ba-label' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'label_border',
				'selector' => '{{WRAPPER}} .ba-container .ba-label',
			)
		);

		$this->add_responsive_control(
			'label_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ba-container .ba-label' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Resolve an image URL for the chosen image size, falling back to the raw URL.
	 */
	private function get_image_url( $image, $settings ) {
		if ( empty( $image ) ) {
			return '';
		}

		$id = isset( $image['id'] ) ? (int) $image['id'] : 0;
		if ( $id ) {
			$url = Group_Control_Image_Size::get_attachment_image_src( $id, 'ba_thumb', $settings );
			if ( $url ) {
				return $url;
			}
		}

		return isset( $image['url'] ) ? $image['url'] : '';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$before_url = $this->get_image_url( isset( $s['before_image'] ) ? $s['before_image'] : array(), $s );
		$after_url  = $this->get_image_url( isset( $s['after_image'] ) ? $s['after_image'] : array(), $s );

		if ( ! $before_url || ! $after_url ) {
			echo '<p>' . esc_html__( 'Please select both before and after images', 'elementor-addon' ) . '</p>';
			return;
		}

		$initial_pos  = isset( $s['initial_position']['size'] ) ? max( 0, min( 100, (float) $s['initial_position']['size'] ) ) : 50;
		$direction    = ( isset( $s['direction'] ) && 'vertical' === $s['direction'] ) ? 'vertical' : 'horizontal';
		// Per-device overrides. An empty value inherits from the larger device (the JS resolves that).
		$dir_tablet = ( isset( $s['direction_tablet'] ) && in_array( $s['direction_tablet'], array( 'horizontal', 'vertical' ), true ) ) ? $s['direction_tablet'] : '';
		$dir_mobile = ( isset( $s['direction_mobile'] ) && in_array( $s['direction_mobile'], array( 'horizontal', 'vertical' ), true ) ) ? $s['direction_mobile'] : '';
		$dir_attrs  = ' data-dir-desktop="' . esc_attr( $direction ) . '"';
		if ( '' !== $dir_tablet ) {
			$dir_attrs .= ' data-dir-tablet="' . esc_attr( $dir_tablet ) . '"';
		}
		if ( '' !== $dir_mobile ) {
			$dir_attrs .= ' data-dir-mobile="' . esc_attr( $dir_mobile ) . '"';
		}
		$has_icon     = ! empty( $s['handle_icon']['value'] );
		$show_button  = ! isset( $s['show_handle_button'] ) || 'yes' === $s['show_handle_button'];
		$show_labels  = isset( $s['show_labels'] ) && 'yes' === $s['show_labels'];
		$before_label = isset( $s['before_label_text'] ) ? $s['before_label_text'] : 'Before';
		$after_label  = isset( $s['after_label_text'] ) ? $s['after_label_text'] : 'After';
		$widget_id    = 'ba-' . $this->get_id();

		// Only the slider position is set inline; everything else comes from the Elementor controls.
		$style = '--position: ' . $initial_pos . '%;';
		?>
		<div class="ba-container ba-<?php echo esc_attr( $direction ); ?>" id="<?php echo esc_attr( $widget_id ); ?>" style="<?php echo esc_attr( $style ); ?>"<?php echo $dir_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above. ?>>
			<div class="ba-image ba-after">
				<img class="ba-slider-image" src="<?php echo esc_url( $after_url ); ?>" alt="<?php echo esc_attr( $after_label ); ?>" draggable="false">
				<?php if ( $show_labels ) : ?>
					<span class="ba-label ba-label-after"><?php echo esc_html( $after_label ); ?></span>
				<?php endif; ?>
			</div>
			<div class="ba-image ba-before">
				<img class="ba-slider-image" src="<?php echo esc_url( $before_url ); ?>" alt="<?php echo esc_attr( $before_label ); ?>" draggable="false">
				<?php if ( $show_labels ) : ?>
					<span class="ba-label ba-label-before"><?php echo esc_html( $before_label ); ?></span>
				<?php endif; ?>
			</div>
			<input
				type="range"
				min="0"
				max="100"
				step="0.1"
				value="<?php echo esc_attr( $initial_pos ); ?>"
				aria-label="<?php esc_attr_e( 'Percentage of before image shown', 'elementor-addon' ); ?>"
				class="ba-slider">
			<div class="ba-slider-line" aria-hidden="true"></div>
			<?php if ( $show_button ) : ?>
				<div class="ba-slider-button" aria-hidden="true">
					<?php if ( $has_icon ) : ?>
						<?php \Elementor\Icons_Manager::render_icon( $s['handle_icon'], array( 'aria-hidden' => 'true' ) ); ?>
					<?php else : ?>
						<svg class="ba-default-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor">
							<rect width="256" height="256" fill="none"></rect>
							<line x1="128" y1="40" x2="128" y2="216" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"></line>
							<line x1="96" y1="128" x2="16" y2="128" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"></line>
							<polyline points="48 160 16 128 48 96" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"></polyline>
							<line x1="160" y1="128" x2="240" y2="128" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"></line>
							<polyline points="208 96 240 128 208 160" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"></polyline>
						</svg>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
