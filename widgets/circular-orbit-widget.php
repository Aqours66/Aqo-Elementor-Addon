<?php
/**
 * Circular Orbit Image Rotator
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Circular_Orbit_Widget extends \Imagint_Base_Widget {
	use \Imagint_Lightbox_Support;


	public function get_name() {
		return 'circular_orbit_widget';
	}

	public function get_title() {
		return __( 'Circular Orbit Image Rotator', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-sync';
	}

	public function get_keywords() {
		return array( 'orbit', 'circle', 'rotate', 'logos', 'images' );
	}

	public function get_style_depends() {
		return array( 'circular-orbit-style' );
	}

	public function get_script_depends() {
		return array( 'circular-orbit-script' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'orbit_image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'orbit_alt',
			array(
				'label'       => __( 'Alt Text', 'elementor-addon' ),
				'description' => __( 'A short description of the picture, read aloud to visitors who cannot see it and used by search engines. Leave empty if the picture is only decoration.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'placeholder' => __( 'Describe the image', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'orbit_link',
			array(
				'label'         => __( 'Image Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder'   => __( 'https://your-link.com', 'elementor-addon' ),
				'default'       => array( 'url' => '' ),
				'show_external' => true,
			)
		);

		$this->add_control(
			'orbit_images',
			array(
				'label'       => __( 'Orbit Images', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ orbit_alt ? orbit_alt : "Image" }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'orbit_thumb',
				'default'   => 'medium',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Behavior ---------------- */
		$this->start_controls_section(
			'behavior_section',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'rotation_speed',
			array(
				'label'       => __( 'Time Between Steps (seconds)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 30,
				'default'     => 5,
			)
		);

		$this->add_control(
			'transition_duration',
			array(
				'label'      => __( 'Movement Duration (seconds)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0.1, 'max' => 5, 'step' => 0.1 ) ),
				'default'    => array( 'size' => 1, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'transition-duration: {{SIZE}}s;',
				),
			)
		);

		$this->add_control(
			'transition_easing',
			array(
				'label'     => __( 'Easing', 'elementor-addon' ),
				'description' => __( 'The speed pattern of the movement. "Ease in out" starts and ends gently and looks the most natural; "Linear" keeps one steady speed.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'ease-in-out'                => __( 'Ease In Out', 'elementor-addon' ),
					'linear'                     => __( 'Linear', 'elementor-addon' ),
					'ease-out'                   => __( 'Ease Out', 'elementor-addon' ),
					'cubic-bezier(.25,1,.5,1)'   => __( 'Smooth', 'elementor-addon' ),
					'cubic-bezier(.68,-.55,.27,1.55)' => __( 'Bounce', 'elementor-addon' ),
				),
				'default'   => 'ease-in-out',
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'transition-timing-function: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'   => __( 'Direction', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'clockwise'         => __( 'Clockwise', 'elementor-addon' ),
					'counterclockwise'  => __( 'Counter-clockwise', 'elementor-addon' ),
				),
				'default' => 'clockwise',
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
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
			'container_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 100, 'max' => 1000 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'vw' => array( 'min' => 10, 'max' => 100 ),
				),
				'default'    => array( 'size' => 300, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-container' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'container_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'   => 'center',
				'selectors_dictionary' => array(
					'left'   => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-container' => '{{VALUE}}',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'      => 'container_background',
				'types'     => array( 'classic', 'gradient' ),
				'selector'  => '{{WRAPPER}} .orbit-spotlight-container',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'container_border',
				'selector' => '{{WRAPPER}} .orbit-spotlight-container',
			)
		);

		$this->add_responsive_control(
			'container_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-container' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'container_shadow',
				'selector' => '{{WRAPPER}} .orbit-spotlight-container',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Orbit ---------------- */
		$this->start_controls_section(
			'style_orbit_section',
			array(
				'label' => __( 'Orbit', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'orbit_radius',
			array(
				'label'      => __( 'Orbit Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 50, 'max' => 500 ),
					'em' => array( 'min' => 1, 'max' => 30 ),
					'vw' => array( 'min' => 5, 'max' => 50 ),
				),
				'default'    => array( 'size' => 120, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-container' => '--orbit-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Images ---------------- */
		$this->start_controls_section(
			'style_images_section',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_size',
			array(
				'label'      => __( 'Image Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 250 ),
					'%'  => array( 'min' => 5, 'max' => 100 ),
					'em' => array( 'min' => 0.5, 'max' => 15 ),
				),
				'default'    => array( 'size' => 60, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'em' ),
				'range'      => array(
					'%'  => array( 'min' => 0, 'max' => 50 ),
					'px' => array( 'min' => 0, 'max' => 100 ),
					'em' => array( 'min' => 0, 'max' => 10 ),
				),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Object Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'fill'    => __( 'Fill', 'elementor-addon' ),
				),
				'default'   => 'cover',
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->start_controls_tabs( 'image_style_tabs' );

		$this->start_controls_tab( 'image_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'image_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'image_border',
				'selector' => '{{WRAPPER}} .orbit-spotlight-image',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .orbit-spotlight-image',
			)
		);

		$this->add_control(
			'image_opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'image_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'image_hover_scale',
			array(
				'label'     => __( 'Scale', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.5, 'max' => 2, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image:hover img' => 'transform: scale({{SIZE}});',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow_hover',
				'selector' => '{{WRAPPER}} .orbit-spotlight-image:hover',
			)
		);

		$this->add_control(
			'image_opacity_hover',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .orbit-spotlight-image:hover' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls();
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.orbit-spotlight-image',
			'exclude' => '.orbit-spotlight-image:has(a[href])',
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$images   = isset( $settings['orbit_images'] ) ? $settings['orbit_images'] : array();

		if ( empty( $images ) ) {
			return;
		}

		$total = count( $images );
		$speed = isset( $settings['rotation_speed'] ) ? max( 1, (float) $settings['rotation_speed'] ) : 5;

		// Direction per device: desktop value plus any tablet/mobile/etc. overrides.
		// The script cascades them the way Elementor does for the current breakpoint.
		$directions = array();
		foreach ( $settings as $key => $value ) {
			if ( 'direction' !== $key && 0 !== strpos( $key, 'direction_' ) ) {
				continue;
			}
			if ( in_array( $value, array( 'clockwise', 'counterclockwise' ), true ) ) {
				$directions[ $key ] = $value;
			}
		}

		$this->add_render_attribute(
			'container',
			array(
				'class'           => 'orbit-spotlight-container',
				'data-directions' => wp_json_encode( $directions ),
				'data-speed'      => (int) ( $speed * 1000 ),
				'data-direction'  => ( isset( $settings['direction'] ) && 'counterclockwise' === $settings['direction'] ) ? 'counterclockwise' : 'clockwise',
				'data-pause'      => ( isset( $settings['pause_on_hover'] ) && 'yes' === $settings['pause_on_hover'] ) ? 'yes' : 'no',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'container' ); ?>>
			<div class="orbit-spotlight-ring" role="list" data-total="<?php echo esc_attr( $total ); ?>">
				<?php
				foreach ( $images as $index => $item ) :
					$angle = deg2rad( ( 360 / $total ) * $index - 90 );
					$cx    = round( cos( $angle ), 5 );
					$cy    = round( sin( $angle ), 5 );

					$image_id = isset( $item['orbit_image']['id'] ) ? (int) $item['orbit_image']['id'] : 0;
					$url      = '';
					if ( $image_id ) {
						$url = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'orbit_thumb', $settings );
					}
					if ( ! $url && ! empty( $item['orbit_image']['url'] ) ) {
						$url = $item['orbit_image']['url'];
					}
					if ( ! $url ) {
						continue;
					}

					$alt = isset( $item['orbit_alt'] ) ? trim( $item['orbit_alt'] ) : '';
					if ( '' === $alt && $image_id ) {
						$alt = (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true );
					}

					$link_key = 'orbit_link_' . $index;
					$has_link = ! empty( $item['orbit_link']['url'] );
					if ( $has_link ) {
						$this->add_link_attributes( $link_key, $item['orbit_link'] );
						if ( '' === trim( (string) $alt ) ) {
							$this->add_render_attribute( $link_key, 'aria-label', sprintf( __( 'View image %d', 'elementor-addon' ), $index + 1 ) );
						}
					}
					?>
					<div class="orbit-spotlight-image" role="listitem" style="--cx: <?php echo esc_attr( $cx ); ?>; --cy: <?php echo esc_attr( $cy ); ?>;">
						<?php if ( $has_link ) : ?>
							<a <?php $this->print_render_attribute_string( $link_key ); ?>>
						<?php endif; ?>
						<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async">
						<?php if ( $has_link ) : ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
