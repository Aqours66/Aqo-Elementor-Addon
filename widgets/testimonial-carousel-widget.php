<?php
/**
 * Testimonial Carousel Widget
 *
 * Customer quotes with a photo, name, role and star rating, shown in a swipeable carousel.
 * The carousel is plain CSS scroll-snap (touch swipe works natively) plus a small script for
 * the arrows, dots, autoplay and mouse dragging. Without JavaScript the visitor can still
 * swipe or scroll sideways.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Repeater;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Testimonial_Carousel_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'quote' => array( 'label' => __( 'Quote', 'elementor-addon' ), 'type' => 'text', 'post' => 'excerpt' ),
				'name' => array( 'label' => __( 'Name', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'role' => array( 'label' => __( 'Role / Company', 'elementor-addon' ), 'type' => 'text', 'post' => 'term' ),
				'image' => array( 'label' => __( 'Photo', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'rating' => array( 'label' => __( 'Rating (0-5)', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
			'defaults'   => array(
				'rating' => 0,
			),
		);
	}


	public function get_name() {
		return 'imagint_testimonial_carousel';
	}

	public function get_title() {
		return __( 'Testimonial Carousel', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-testimonial-carousel';
	}

	public function get_keywords() {
		return array( 'testimonial', 'review', 'reviews', 'quote', 'carousel', 'slider', 'customer', 'rating', 'stars' );
	}

	public function get_script_depends(): array {
		return array( 'testimonial-carousel-script' );
	}

	public function get_style_depends(): array {
		return array( 'testimonial-carousel-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Testimonials ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Testimonials', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'quote',
			array(
				'label'   => __( 'Quote', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'default' => __( 'A short sentence from a happy customer about what they liked.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Customer Name', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'role',
			array(
				'label'   => __( 'Role / Company', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Company', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'rating',
			array(
				'label'   => __( 'Rating (0 = none)', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 5,
				'step'    => 1,
				'default' => 5,
			)
		);

		$defaults = array();
		foreach ( array(
			array( __( 'Amira Rahman', 'elementor-addon' ), __( 'Marketing Lead', 'elementor-addon' ), __( 'Setting this up took one afternoon and the whole team picked it up straight away. Support answered every question within the hour.', 'elementor-addon' ) ),
			array( __( 'Daniel Tan', 'elementor-addon' ), __( 'Store Owner', 'elementor-addon' ), __( 'Our sales went up in the first month. The pages load fast and customers keep telling us how easy the checkout is.', 'elementor-addon' ) ),
			array( __( 'Priya Nair', 'elementor-addon' ), __( 'Designer', 'elementor-addon' ), __( 'Clean, flexible and nothing I had to fight with. It is the first tool that matched the design I had in my head.', 'elementor-addon' ) ),
			array( __( 'Lim Wei Jie', 'elementor-addon' ), __( 'Founder', 'elementor-addon' ), __( 'Great value. We moved our whole site over a weekend and have not looked back since.', 'elementor-addon' ) ),
		) as $row ) {
			$defaults[] = array(
				'name'   => $row[0],
				'role'   => $row[1],
				'quote'  => $row[2],
				'rating' => 5,
			);
		}

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'title_field' => '{{{ name }}}',
				'default'     => $defaults,
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'photo',
				'default' => 'thumbnail',
				'exclude' => array( 'custom' ),
			)
		);

		$this->add_control(
			'show_quote_icon',
			array(
				'label'        => __( 'Quote Mark', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'review_schema',
			array(
				'label'        => __( 'Review Schema (SEO)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'On', 'elementor-addon' ),
				'label_off'    => __( 'Off', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
				'description'  => __( 'Adds Review structured data for the items that have a name, a quote and a rating. Only use it for real customer reviews. Google does not show stars for a business reviewing itself, so it works best when the reviews are about a Product or Service.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'review_item_type',
			array(
				'label'     => __( 'What Is Being Reviewed', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'Product',
				'options'   => array(
					'Product'      => __( 'Product', 'elementor-addon' ),
					'Service'      => __( 'Service', 'elementor-addon' ),
					'Organization' => __( 'Organization', 'elementor-addon' ),
					'LocalBusiness' => __( 'Local business', 'elementor-addon' ),
				),
				'condition' => array( 'review_schema' => 'yes' ),
			)
		);

		$this->add_control(
			'review_item_name',
			array(
				'label'       => __( 'Name Of It', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Product, service or company name', 'elementor-addon' ),
				'description' => __( 'Required. Nothing is added while this is empty.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'review_schema' => 'yes' ),
			)
		);

		$this->add_control(
			'review_aggregate',
			array(
				'label'        => __( 'Add The Average Rating', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Also adds the average of the ratings above and the number of reviews. Only use it if these are all the reviews you have; a partial list gives a wrong average.', 'elementor-addon' ),
				'condition'    => array( 'review_schema' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Carousel ---------------- */
		$this->start_controls_section(
			'section_carousel',
			array(
				'label' => __( 'Carousel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'          => __( 'Slides Per View', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array(
					'{{WRAPPER}} .itc-wrap' => '--itc-spv: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .itc-wrap' => '--itc-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Arrows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Dots', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Go Back to the Start at the End', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'autoplay_speed',
			array(
				'label'     => __( 'Time Per Slide (ms)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1500,
				'max'       => 20000,
				'step'      => 100,
				'default'   => 5000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'carousel_label',
			array(
				'label'       => __( 'Accessible Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Customer testimonials', 'elementor-addon' ),
				'description' => __( 'Read out by screen readers. Not shown on the page.', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: card ---------------- */
		$this->start_controls_section(
			'style_card',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array(
					'{{WRAPPER}} .itc-card'   => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .itc-author' => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .itc-stars'  => 'justify-content: {{VALUE}};',
				),
			)
		);
		$this->add_box_style( 'card', '{{WRAPPER}} .itc-card' );
		$this->end_controls_section();

		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_text_style( 'quote', __( 'Quote', 'elementor-addon' ), '{{WRAPPER}} .itc-quote' );
		$this->add_text_style( 'name', __( 'Name', 'elementor-addon' ), '{{WRAPPER}} .itc-name' );
		$this->add_text_style( 'role', __( 'Role / Company', 'elementor-addon' ), '{{WRAPPER}} .itc-role' );
		$this->add_control(
			'quote_icon_color',
			array(
				'label'     => __( 'Quote Mark Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .itc-qmark' => 'color: {{VALUE}};' ),
				'condition' => array( 'show_quote_icon' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'quote_icon_size',
			array(
				'label'      => __( 'Quote Mark Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 16, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .itc-qmark' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_quote_icon' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_photo',
			array(
				'label' => __( 'Photo & Stars', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'avatar_size',
			array(
				'label'      => __( 'Photo Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 140 ) ),
				'default'    => array( 'size' => 52, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .itc-avatar-wrap' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'avatar_radius',
			array(
				'label'      => __( 'Photo Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 0, 'max' => 50 ),
					'px' => array( 'min' => 0, 'max' => 60 ),
				),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .itc-avatar-wrap' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'star_color',
			array(
				'label'     => __( 'Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .itc-star.is-on' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'star_off_color',
			array(
				'label'     => __( 'Empty Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .itc-star.is-off' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'star_size',
			array(
				'label'      => __( 'Star Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .itc-star' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_nav',
			array(
				'label' => __( 'Arrows & Dots', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .itc-arrow' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Arrow Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .itc-arrow' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => __( 'Arrow Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .itc-arrow:hover:not(:disabled), {{WRAPPER}} .itc-arrow:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Arrow Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 72 ) ),
				'selectors'  => array( '{{WRAPPER}} .itc-arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Dot Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .itc-dot' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'dot_active_color',
			array(
				'label'     => __( 'Active Dot Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .itc-dot.is-active' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $s, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$s['items'] = $dynamic;
		}
		$items = ! empty( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}

		$total  = count( $items );
		$star   = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2.5l2.9 6.1 6.6.9-4.8 4.6 1.2 6.6L12 17.4 6.1 20.7l1.2-6.6L2.5 9.5l6.6-.9z"/></svg>';
		$qmark  = '<svg class="itc-qmark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M9.6 5C6.5 6.4 4 9.5 4 13.4V19h6.6v-6.2H7.5c.1-2.2 1.1-3.8 3-4.8zm9 0c-3.1 1.4-5.6 4.5-5.6 8.4V19h6.6v-6.2h-3.1c.1-2.2 1.1-3.8 3-4.8z"/></svg>';
		$autop  = 'yes' === $s['autoplay'];
		$speed  = max( 1500, (int) $s['autoplay_speed'] );

		$this->add_render_attribute(
			'wrap',
			array(
				'class'              => 'itc-wrap',
				'role'               => 'region',
				'aria-roledescription' => 'carousel',
				'aria-label'         => '' !== (string) $s['carousel_label'] ? $s['carousel_label'] : __( 'Testimonials', 'elementor-addon' ),
				'data-autoplay'      => $autop ? 'true' : 'false',
				'data-speed'         => (string) $speed,
				'data-pause'         => 'yes' === $s['pause_on_hover'] ? 'true' : 'false',
				'data-loop'          => 'yes' === $s['loop'] ? 'true' : 'false',
			)
		);

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="itc-viewport"><div class="itc-track" tabindex="0">';

		foreach ( $items as $i => $item ) {
			$rating = isset( $item['rating'] ) ? max( 0, min( 5, (int) $item['rating'] ) ) : 0;

			echo '<figure class="itc-slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ __( '%1$d of %2$d', 'elementor-addon' ), $i + 1, $total ) ) . '">';
			echo '<div class="itc-card">';

			if ( 'yes' === $s['show_quote_icon'] ) {
				echo $qmark; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			if ( $rating > 0 ) {
				echo '<div class="itc-stars" role="img" aria-label="' . esc_attr( sprintf( /* translators: %d: rating out of 5 */ __( 'Rated %d out of 5', 'elementor-addon' ), $rating ) ) . '">';
				for ( $n = 1; $n <= 5; $n++ ) {
					echo '<span class="itc-star ' . ( $n <= $rating ? 'is-on' : 'is-off' ) . '">' . $star . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</div>';
			}

			if ( ! empty( $item['quote'] ) ) {
				echo '<blockquote class="itc-quote"><p>' . nl2br( esc_html( $item['quote'] ) ) . '</p></blockquote>';
			}

			if ( ! empty( $item['name'] ) || ! empty( $item['role'] ) || ! empty( $item['image']['url'] ) ) {
				echo '<figcaption class="itc-author">';
				if ( ! empty( $item['image']['url'] ) ) {
					// The photo size comes from the widget-level image size control; the photo itself from the item.
					$settings_for_img = array(
						'photo'      => $item['image'],
						'photo_size' => isset( $s['photo_size'] ) ? $s['photo_size'] : 'thumbnail',
					);
					$img = Group_Control_Image_Size::get_attachment_image_html( $settings_for_img, 'photo', 'photo' );
					if ( $img ) {
						// The name sits right next to the photo, so an empty alt (decorative) is correct here.
						echo '<span class="itc-avatar-wrap">' . $img . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
				}
				echo '<span class="itc-who">';
				if ( ! empty( $item['name'] ) ) {
					echo '<cite class="itc-name">' . esc_html( $item['name'] ) . '</cite>';
				}
				if ( ! empty( $item['role'] ) ) {
					echo '<span class="itc-role">' . esc_html( $item['role'] ) . '</span>';
				}
				echo '</span>';
				echo '</figcaption>';
			}

			echo '</div></figure>';
		}

		echo '</div></div>';

		if ( 'yes' === $s['show_arrows'] ) {
			echo '<div class="itc-arrows">';
			echo '<button type="button" class="itc-arrow itc-prev" aria-label="' . esc_attr__( 'Previous testimonial', 'elementor-addon' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6"/></svg></button>';
			echo '<button type="button" class="itc-arrow itc-next" aria-label="' . esc_attr__( 'Next testimonial', 'elementor-addon' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg></button>';
			echo '</div>';
		}

		if ( 'yes' === $s['show_dots'] ) {
			echo '<div class="itc-dots" aria-label="' . esc_attr__( 'Choose a testimonial', 'elementor-addon' ) . '"></div>';
		}

		echo '</div>';

		$this->render_review_schema( $s, $items );
	}

	/**
	 * Review structured data (JSON-LD) for the items that have a name, a quote and a rating.
	 * Nothing is printed in the editor, while "What is being reviewed" has no name, or when no
	 * item qualifies.
	 *
	 * @param array $s     Widget settings.
	 * @param array $items Repeater rows.
	 */
	private function render_review_schema( $s, $items ) {
		if ( empty( $s['review_schema'] ) || 'yes' !== $s['review_schema'] || \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}

		$name = isset( $s['review_item_name'] ) ? trim( wp_strip_all_tags( (string) $s['review_item_name'] ) ) : '';
		if ( '' === $name ) {
			return;
		}

		$type = isset( $s['review_item_type'] ) ? (string) $s['review_item_type'] : 'Product';
		if ( ! in_array( $type, array( 'Product', 'Service', 'Organization', 'LocalBusiness' ), true ) ) {
			$type = 'Product';
		}

		$reviews = array();
		$sum     = 0;
		foreach ( $items as $item ) {
			$author = isset( $item['name'] ) ? trim( wp_strip_all_tags( (string) $item['name'] ) ) : '';
			$body   = isset( $item['quote'] ) ? trim( wp_strip_all_tags( (string) $item['quote'] ) ) : '';
			$rating = isset( $item['rating'] ) ? max( 0, min( 5, (int) $item['rating'] ) ) : 0;
			if ( '' === $author || '' === $body || $rating < 1 ) {
				continue;
			}
			$sum      += $rating;
			$reviews[] = array(
				'@type'        => 'Review',
				'author'       => array(
					'@type' => 'Person',
					'name'  => $author,
				),
				'reviewBody'   => $body,
				'reviewRating' => array(
					'@type'       => 'Rating',
					'ratingValue' => $rating,
					'bestRating'  => 5,
					'worstRating' => 1,
				),
			);
		}

		if ( empty( $reviews ) ) {
			return;
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => $type,
			'name'     => $name,
			'review'   => $reviews,
		);

		if ( ! isset( $s['review_aggregate'] ) || 'yes' === $s['review_aggregate'] ) {
			$data['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => round( $sum / count( $reviews ), 1 ),
				'reviewCount' => count( $reviews ),
				'bestRating'  => 5,
				'worstRating' => 1,
			);
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
