<?php
/**
 * Wishlist Button Widget
 *
 * A heart (or any icon / text) button that saves the current post, usually a
 * WooCommerce product, to the visitor's wishlist and takes it out again.
 *
 *  - Works inside a Loop Item template (Loop Grid / Loop Carousel), on a product
 *    page and on a Single Product template: it saves the post of the loop.
 *  - Saved in a cookie for visitors, and in the user meta of logged-in
 *    visitors (see Imagint_Wishlist).
 *  - The page only holds a neutral button; wishlist.js paints the saved state
 *    after load, so it also works on cached pages.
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

class Elementor_Wishlist_Button_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_wishlist_button';
	}

	public function get_title() {
		return __( 'Wishlist Button', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-heart-o';
	}

	public function get_keywords() {
		return array( 'wishlist', 'wish list', 'favorite', 'favourite', 'heart', 'save', 'like', 'product', 'woocommerce', 'loop', 'button' );
	}

	public function get_script_depends() {
		return array( 'wishlist-script', 'back-in-stock-script' );
	}

	public function get_style_depends() {
		return array( 'wishlist-style', 'product-data-style' );
	}

	/** Selector of the button. */
	private function btn( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-wl-btn' . $suffix;
	}

	protected function register_controls() {

		/* ---------------- Content: Item ---------------- */
		$this->start_controls_section(
			'section_item',
			array(
				'label' => __( 'Item', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'wl_source',
			array(
				'label'       => __( 'What To Save', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'current',
				'options'     => array(
					'current'  => __( 'The current post or product', 'elementor-addon' ),
					'specific' => __( 'A specific post or product', 'elementor-addon' ),
				),
				'description' => __( '\"The current post or product\" works on a product page and inside a Loop Grid / Loop Carousel item. Choose \"A specific\" one to put a button anywhere, for example on a landing page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'wl_post_id',
			array(
				'label'     => __( 'Post / Product ID', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'wl_source' => 'specific' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Back in stock ---------------- */
		$this->start_controls_section(
			'section_bis',
			array(
				'label' => __( 'Back In Stock Alert', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'bis_enable',
			array(
				'label'        => __( 'Offer An Email Alert', 'elementor-addon' ),
				'description'  => __( 'When a product that is out of stock is saved, a small "Notify me when it is back" form shows under the button (the visitor\'s own email is filled in when it is known). It uses the Back In Stock list: see who waits under Imagint Addons > Back In Stock. Needs the Back In Stock feature to be on in Imagint Addons > WooCommerce.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'bis_heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Saved! Want an email when it is back?', 'elementor-addon' ),
				'condition' => array( 'bis_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'bis_button',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Notify me', 'elementor-addon' ),
				'condition' => array( 'bis_enable' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Button ---------------- */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_text',
			array(
				'label'        => __( 'Show Text', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'text_add',
			array(
				'label'     => __( 'Text (Not Saved)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Add to wishlist', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'text_added',
			array(
				'label'     => __( 'Text (Saved)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Saved', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the built-in heart.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon_active',
			array(
				'label'       => __( 'Icon When Saved', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty to use the same icon (or a filled heart for the built-in one). Its colour changes in the Saved tab of the Style tab.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Text Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'after',
				'options'   => array(
					'after'  => __( 'After the icon', 'elementor-addon' ),
					'before' => __( 'Before the icon', 'elementor-addon' ),
				),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'pop',
			array(
				'label'        => __( 'Pop Effect When Saved', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Screen reader messages ---------------- */
		$this->start_controls_section(
			'section_a11y',
			array(
				'label' => __( 'Screen Reader Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'aria_add',
			array(
				'label'       => __( 'Button Name (Not Saved)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add to wishlist', 'elementor-addon' ),
				'description' => __( 'What a screen reader says for an icon-only button. When the text is shown, the text is used instead.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'aria_added',
			array(
				'label'   => __( 'Button Name (Saved)', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Remove from wishlist', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_added',
			array(
				'label'       => __( 'Message After Saving', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Added to your wishlist', 'elementor-addon' ),
				'description' => __( 'Read out loud by screen readers. It is not shown on the screen.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_removed',
			array(
				'label'   => __( 'Message After Removing', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Removed from your wishlist', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .imagint-wl' => '--imagint-wl-align: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 80 ),
					'em' => array( 'min' => 0.5, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array( $this->btn() => '--imagint-wl-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition'  => array( 'show_text' => 'yes' ),
				'selectors'  => array( $this->btn() => '--imagint-wl-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'text_typography',
				'selector'  => '{{WRAPPER}} .imagint-wl-btn__text',
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
				'saved'  => array( __( 'Saved', 'elementor-addon' ), '.is-active' ),
			) as $key => $state
		) {
			$sel = $this->btn( $state[1] );

			$this->start_controls_tab( 'tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'color_' . $key,
				array(
					'label'     => __( 'Icon And Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'border_color_' . $key,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => $this->btn(),
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $this->btn() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->btn() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => $this->btn(),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The icon of one state: the chosen icon, or the built-in heart.
	 *
	 * @param array|null $icon  Value of an ICONS control.
	 * @param bool       $filled True for the saved state of the built-in heart.
	 */
	private function icon_html( $icon, $filled ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return (string) ob_get_clean();
		}

		// Heart shape from the Feather icon set (MIT licence).
		return '<svg class="imagint-wl-heart" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->context_is_editing();

		// Which post?
		$post_id = 0;
		if ( 'specific' === $settings['wl_source'] ) {
			$post_id = isset( $settings['wl_post_id'] ) ? absint( $settings['wl_post_id'] ) : 0;
		} else {
			$post    = $this->resolve_post( $settings );
			$post_id = $post ? (int) $post->ID : 0;
		}

		if ( ! $post_id && ! $editing ) {
			return;
		}

		Imagint_Wishlist::print_config();

		$show_text = 'yes' === $settings['show_text'];
		$text_add  = (string) $settings['text_add'];
		$text_on   = (string) $settings['text_added'];

		$classes = array( 'imagint-wl-btn' );
		if ( 'yes' === $settings['pop'] ) {
			$classes[] = 'imagint-wl-btn--pop';
		}
		if ( $show_text && 'before' === $settings['icon_position'] ) {
			$classes[] = 'imagint-wl-btn--text-after';
		}

		$attrs = array(
			'type'           => 'button',
			'class'          => implode( ' ', $classes ),
			'data-wl-id'     => $post_id,
			'aria-pressed'   => 'false',
			'data-msg-added' => (string) $settings['msg_added'],
			'data-msg-removed' => (string) $settings['msg_removed'],
		);

		if ( $show_text ) {
			// The visible text is the button's name.
			$attrs['data-text-add']   = $text_add;
			$attrs['data-text-added'] = $text_on;
		} else {
			$attrs['aria-label']      = (string) $settings['aria_add'];
			$attrs['data-aria-add']   = (string) $settings['aria_add'];
			$attrs['data-aria-added'] = (string) $settings['aria_added'];
		}

		$html = '';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}

		$icon_off = $this->icon_html( $settings['icon'], false );
		$icon_on  = ( is_array( $settings['icon_active'] ) && ! empty( $settings['icon_active']['value'] ) )
			? $this->icon_html( $settings['icon_active'], true )
			: ( ( is_array( $settings['icon'] ) && ! empty( $settings['icon']['value'] ) ) ? $icon_off : $this->icon_html( null, true ) );

		echo '<div class="imagint-wl imagint-wl--button">';
		echo '<button' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped above.
		echo '<span class="imagint-wl-btn__icon imagint-wl-btn__icon--off">' . $icon_off . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup from Elementor or the built-in SVG.
		echo '<span class="imagint-wl-btn__icon imagint-wl-btn__icon--on">' . $icon_on . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $show_text ) {
			echo '<span class="imagint-wl-btn__text">' . esc_html( $text_add ) . '</span>';
		}
		echo '</button>';

		// Back In Stock: the "Notify me" form of an out of stock product. wishlist.js shows it while the product is saved.
		if ( 'yes' === ( isset( $settings['bis_enable'] ) ? $settings['bis_enable'] : '' ) && $post_id && class_exists( 'Imagint_Back_In_Stock' ) && function_exists( 'wc_get_product' ) ) {
			$product = 'product' === get_post_type( $post_id ) ? wc_get_product( $post_id ) : null;
			if ( $product instanceof WC_Product && ! $product->is_in_stock() ) {
				$form = Imagint_Back_In_Stock::form_html(
					$product,
					array(
						'heading' => isset( $settings['bis_heading'] ) ? (string) $settings['bis_heading'] : '',
						'button'  => isset( $settings['bis_button'] ) && '' !== $settings['bis_button'] ? (string) $settings['bis_button'] : __( 'Notify me', 'elementor-addon' ),
						'layout'  => 'stacked',
						'preview' => $editing,
					)
				);
				if ( '' !== $form ) {
					// Hidden until the product is saved. In the editor it stays open so it can be styled.
					echo '<div class="imagint-wl-bis"' . ( $editing ? '' : ' hidden' ) . '>' . $form . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside form_html().
				}
			}
		}

		echo '</div>';

		if ( $editing && ! $post_id ) {
			echo '<div class="imagint-wl-notice">' . esc_html__( 'Preview only. No post was found to save yet: the button works on a product page, in a Loop Item template or when you type a Post / Product ID.', 'elementor-addon' ) . '</div>';
		}
	}
}
