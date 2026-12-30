<?php
/**
 * WooCommerce Product 360 View Widget
 *
 * Lets visitors turn a product around by dragging (or swiping, or with the arrow keys). It is a
 * "frame by frame" spin: it shows a series of photos taken around the product, so you photograph the
 * product from many angles (24 to 36 pictures is typical) and the widget plays them as a rotation.
 *
 * Where the pictures come from:
 *  - the product's own gallery (the main picture first, then the gallery pictures, in order), or
 *  - a list of pictures chosen in the widget.
 *
 * It starts loading the pictures when it comes into view, shows how far loading is, and works with
 * mouse, touch (a sideways swipe turns it, an up-down swipe still scrolls the page) and keyboard.
 * An optional Play button turns it by itself; visitors who ask for less motion never get autoplay.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_360_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	/** Most pictures used (more makes the page heavy for no gain). */
	const MAX_FRAMES = 120;

	public function get_name() {
		return 'imagint_product_360';
	}

	public function get_title() {
		return __( 'WooCommerce Product 360 View', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-spinner';
	}

	public function get_keywords() {
		return array( 'product', '360', 'spin', 'rotate', 'turn', 'view', 'degrees', 'woocommerce', 'shop', 'photos' );
	}

	public function get_script_depends() {
		return array( 'product-360-script' );
	}

	public function get_style_depends() {
		return array( 'product-360-style' );
	}

	protected function register_controls() {

		/* ---------------- Pictures ---------------- */
		$this->start_controls_section(
			'section_frames',
			array(
				'label' => __( 'Pictures', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'frames_source',
			array(
				'label'       => __( 'Pictures Come From', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'gallery',
				'options'     => array(
					'gallery' => __( 'The product gallery', 'elementor-addon' ),
					'custom'  => __( 'Pictures I choose', 'elementor-addon' ),
				),
				'description' => __( 'The pictures must go around the product in order, from the first angle to the last.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'include_main',
			array(
				'label'        => __( 'Start With The Main Picture', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'frames_source' => 'gallery' ),
			)
		);

		$this->add_control(
			'custom_images',
			array(
				'label'     => __( 'Pictures', 'elementor-addon' ),
				'type'      => Controls_Manager::GALLERY,
				'default'   => array(),
				'condition' => array( 'frames_source' => 'custom' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Picture Size', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium'       => __( 'Medium', 'elementor-addon' ),
					'medium_large' => __( 'Medium large', 'elementor-addon' ),
					'large'        => __( 'Large', 'elementor-addon' ),
					'full'         => __( 'Full', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Turning ---------------- */
		$this->start_controls_section(
			'section_turning',
			array(
				'label' => __( 'Turning', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Turn By Itself', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Starts turning when it comes into view, and stops as soon as the visitor touches it. Never on devices set to reduce motion.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'      => __( 'Speed (Pictures Per Second)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 30 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
			)
		);

		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Reverse The Drag Direction', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_button',
			array(
				'label'        => __( 'Show A Play / Pause Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'hint',
			array(
				'label'       => __( 'Hint Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Drag to turn', 'elementor-addon' ),
				'description' => __( 'Shown at the bottom until the visitor first turns it. Leave empty for no hint.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'preload',
			array(
				'label'       => __( 'Load The Pictures', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'visible',
				'options'     => array(
					'visible' => __( 'When it comes into view', 'elementor-addon' ),
					'click'   => __( 'Only when the visitor touches it (saves data)', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		$this->register_product_source_controls( array( 'frames_source' => 'gallery' ) );

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'auto'   => __( 'As the pictures are', 'elementor-addon' ),
					'1 / 1'  => '1:1',
					'4 / 3'  => '4:3',
					'3 / 4'  => '3:4',
					'16 / 9' => '16:9',
				),
				'selectors' => array( '{{WRAPPER}} .imagint-360' => 'aspect-ratio: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-360' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-360' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'fit',
			array(
				'label'     => __( 'Picture Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'contain',
				'options'   => array(
					'contain' => __( 'Show the whole picture', 'elementor-addon' ),
					'cover'   => __( 'Fill the box', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-360__img' => 'object-fit: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_controls',
			array(
				'label' => __( 'Button And Hint', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'ui_color',
			array(
				'label'     => __( 'Text And Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-360' => '--i360-fg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ui_bg',
			array(
				'label'     => __( 'Button And Hint Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-360' => '--i360-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Loading Bar Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-360' => '--i360-accent: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'hint_typography',
				'selector' => '{{WRAPPER}} .imagint-360__hint',
			)
		);

		$this->end_controls_section();
	}

	/** The picture IDs to show, in order. */
	private function frame_ids( $product, array $settings ) {
		$ids = array();

		if ( 'custom' === $settings['frames_source'] ) {
			foreach ( (array) $settings['custom_images'] as $img ) {
				if ( ! empty( $img['id'] ) ) {
					$ids[] = (int) $img['id'];
				}
			}
		} elseif ( $product ) {
			if ( 'yes' === $settings['include_main'] && $product->get_image_id() ) {
				$ids[] = (int) $product->get_image_id();
			}
			foreach ( $product->get_gallery_image_ids() as $id ) {
				$ids[] = (int) $id;
			}
		}

		return array_slice( array_values( array_unique( $ids ) ), 0, self::MAX_FRAMES );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = $this->product_ctx_editing();

		$product = null;
		if ( 'gallery' === $settings['frames_source'] ) {
			if ( ! $this->product_ctx_has_woocommerce() ) {
				if ( $is_edit ) {
					echo '<div class="imagint-360-notice">' . esc_html__( 'WooCommerce Product 360 View: WooCommerce is not active. Install it, or choose "Pictures I choose".', 'elementor-addon' ) . '</div>';
				}
				return;
			}
			$product = $this->resolve_product_for_widget( $settings );
			if ( ! $product ) {
				if ( $is_edit ) {
					echo '<div class="imagint-360-notice">' . esc_html__( 'WooCommerce Product 360 View: no product found. Use it on a product page or in a Single Product template, or choose "A specific product".', 'elementor-addon' ) . '</div>';
				}
				return;
			}
		}

		$ids   = $this->frame_ids( $product, $settings );
		$size  = in_array( $settings['image_size'], array( 'medium', 'medium_large', 'large', 'full' ), true ) ? $settings['image_size'] : 'large';
		$count = count( $ids );

		if ( $count < 3 ) {
			if ( $is_edit ) {
				echo '<div class="imagint-360-notice">' . esc_html__( 'WooCommerce Product 360 View needs at least 3 pictures taken around the product. Add more pictures to the product gallery, or choose "Pictures I choose".', 'elementor-addon' ) . '</div>';
			} elseif ( 1 === $count || 2 === $count ) {
				echo wp_get_attachment_image( $ids[0], $size ); // A single picture is better than nothing.
			}
			return;
		}

		$urls = array();
		foreach ( $ids as $id ) {
			$url = wp_get_attachment_image_url( $id, $size );
			if ( $url ) {
				$urls[] = $url;
			}
		}
		if ( count( $urls ) < 3 ) {
			return;
		}

		$name  = $product ? $product->get_name() : '';
		$speed = isset( $settings['speed']['size'] ) ? max( 1, min( 30, (int) $settings['speed']['size'] ) ) : 8;
		$first = wp_get_attachment_image(
			$ids[0],
			$size,
			false,
			array(
				'class'    => 'imagint-360__img',
				'alt'      => $name,
				'decoding' => 'async',
				'draggable' => 'false',
			)
		);

		$this->add_render_attribute(
			'box',
			array(
				'class'                => 'imagint-360',
				'role'                 => 'group',
				'aria-roledescription' => '360 view',
				'aria-label'           => '' !== $name ? sprintf( /* translators: %s: product name */ __( '%s: 360 degree view', 'elementor-addon' ), $name ) : __( '360 degree view', 'elementor-addon' ),
				'tabindex'             => '0',
				'data-frames'          => wp_json_encode( $urls ),
				'data-autoplay'        => 'yes' === $settings['autoplay'] ? '1' : '0',
				'data-speed'           => $speed,
				'data-reverse'         => 'yes' === $settings['reverse'] ? '1' : '0',
				'data-preload'         => 'click' === $settings['preload'] ? 'click' : 'visible',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'box' ); ?>>
			<?php echo $first; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
			<span class="imagint-360__progress" aria-hidden="true"><i></i></span>
			<?php if ( '' !== trim( (string) $settings['hint'] ) ) : ?>
				<span class="imagint-360__hint" aria-hidden="true"><?php echo esc_html( $settings['hint'] ); ?></span>
			<?php endif; ?>
			<?php if ( 'yes' === $settings['show_button'] ) : ?>
				<button type="button" class="imagint-360__play" aria-pressed="false" aria-label="<?php esc_attr_e( 'Play', 'elementor-addon' ); ?>" data-label-play="<?php esc_attr_e( 'Play', 'elementor-addon' ); ?>" data-label-pause="<?php esc_attr_e( 'Pause', 'elementor-addon' ); ?>"></button>
			<?php endif; ?>
		</div>
		<?php
	}
}
