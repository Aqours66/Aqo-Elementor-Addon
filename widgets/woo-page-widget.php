<?php
/**
 * WooCommerce Page Widget
 *
 * Prints the real WooCommerce content of the page being shown: the cart, the
 * checkout form, the My Account area or the order summary of the Thank You page.
 * It is the piece that makes the Cart, Checkout, My Account and Thank You
 * templates of the Theme Builder safe: the template designs everything around
 * it (headings, columns, banners, trust badges), while this widget keeps
 * WooCommerce's own forms, validation, payment methods and orders working
 * exactly as before. Nothing about the shop's process is replaced.
 *
 *  - It prints the content of the page itself, so it works with the classic
 *    shortcode pages and with the newer block Cart / Checkout. When a page has
 *    no WooCommerce content at all, the matching shortcode is printed instead.
 *  - It prints once per page, so the checkout form can never appear twice.
 *  - In the Elementor editor it shows a neutral sample, not the live form, so
 *    nothing is submitted and no payment script runs while you design.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Woo_Page_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_woo_page';
	}

	public function get_title() {
		return __( 'WooCommerce Page', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-woocommerce';
	}

	public function get_keywords() {
		return array( 'cart', 'checkout', 'account', 'my account', 'thank you', 'order', 'woocommerce', 'shop', 'payment' );
	}

	/**
	 * Only the stylesheets this page needs: the shared one always, then the classic (shortcode) or
	 * the block one for Cart, Checkout and Thank You. My Account needs only the shared one. In the
	 * editor, or when the page cannot be told, everything loads.
	 */
	public function get_style_depends() {
		$all = array( 'woo-page-style', 'woo-page-classic-style', 'woo-page-blocks-style' );

		$plugin = \Elementor\Plugin::$instance;
		if ( $plugin->editor->is_edit_mode() || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() ) ) {
			return $all;
		}

		$kind = self::current_kind();
		if ( '' === $kind ) {
			return $all;
		}
		if ( 'account' === $kind ) {
			return array( 'woo-page-style' );
		}

		$page_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' === $kind ? 'cart' : 'checkout' ) : 0;
		$post    = $page_id > 0 ? get_post( $page_id ) : null;
		if ( ! $post ) {
			return $all;
		}

		$has_block     = has_block( 'cart' === $kind ? 'woocommerce/cart' : 'woocommerce/checkout', $post->post_content );
		$has_shortcode = has_shortcode( $post->post_content, 'cart' === $kind ? 'woocommerce_cart' : 'woocommerce_checkout' );

		// Blocks only when the page holds the block; the shortcode (also the fallback for an empty page) is the classic markup.
		$handles = array( 'woo-page-style' );
		if ( ! $has_block || $has_shortcode ) {
			$handles[] = 'woo-page-classic-style';
		}
		if ( $has_block ) {
			$handles[] = 'woo-page-blocks-style';
		}
		return $handles;
	}

	/** Selector inside the widget. */
	private function sel( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-woo-page' . $suffix;
	}

	/** The same rule for several selectors. */
	private function sels( array $suffixes ) {
		$out = array();
		foreach ( $suffixes as $suffix ) {
			$out[] = $this->sel( $suffix );
		}
		return implode( ', ', $out );
	}

	/** Every kind of button WooCommerce prints on these pages (classic and block). */
	private function buttons( $state = '' ) {
		return $this->sels(
			array(
				' .button' . $state,
				' button.button' . $state,
				' #place_order' . $state,
				' .wc-block-components-button' . $state,
			)
		);
	}

	/** Every text box WooCommerce prints on these pages (classic and block). */
	private function fields() {
		return $this->sels(
			array(
				' input[type="text"]',
				' input[type="email"]',
				' input[type="tel"]',
				' input[type="password"]',
				' input[type="number"]',
				' select',
				' textarea',
				' .wc-block-components-text-input input',
			)
		);
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'WooCommerce Page', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'info',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'On the live site this prints the real WooCommerce page: the cart, the checkout form, the account area or the order summary, depending on the page. Put it once in the template, where that content should appear. Everything around it is yours to design.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'preview_as',
			array(
				'label'       => __( 'Sample Shown In The Editor', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'           => __( 'Match the template type', 'elementor-addon' ),
					'cart'           => __( 'Cart', 'elementor-addon' ),
					'checkout'       => __( 'Checkout', 'elementor-addon' ),
					'account'        => __( 'My Account', 'elementor-addon' ),
					'order-received' => __( 'Thank You', 'elementor-addon' ),
				),
				'description' => __( 'Only for the editor. Visitors always see the real page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'account_style',
			array(
				'label'       => __( 'My Account Look', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'plain',
				'options'     => array(
					'plain'  => __( 'Theme look (unchanged)', 'elementor-addon' ),
					'modern' => __( 'Modern (menu card and content card)', 'elementor-addon' ),
				),
				'description' => __( 'Only used on the My Account page. Modern draws the menu on the left as a card with icons and the content on the right as a card, and styles the tables, forms, buttons and the login / register boxes.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'shop_style',
			array(
				'label'       => __( 'Cart, Checkout and Thank You Look', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'plain',
				'options'     => array(
					'plain'  => __( 'Theme look (unchanged)', 'elementor-addon' ),
					'modern' => __( 'Modern (cards and pill buttons)', 'elementor-addon' ),
				),
				'description' => __( 'Only used on the Cart, Checkout and Thank You pages. Modern draws the cart and the order summary as cards, and styles the tables, forms, payment methods and buttons.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'account_accent',
			array(
				'label'      => __( 'Accent Colour', 'elementor-addon' ),
				'type'       => Controls_Manager::COLOR,
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'     => 'account_style',
							'operator' => '==',
							'value'    => 'modern',
						),
						array(
							'name'     => 'shop_style',
							'operator' => '==',
							'value'    => 'modern',
						),
					),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-woo-page' => '--iwp-accent: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Buttons ---------------- */
		$this->start_controls_section(
			'style_buttons',
			array(
				'label' => __( 'Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => $this->buttons(),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
			) as $key => $state
		) {
			$this->start_controls_tab( 'button_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'button_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $this->buttons( $state[1] ) => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'button_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $this->buttons( $state[1] ) => 'background-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'separator'  => 'before',
				'selectors'  => array( $this->buttons() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->buttons() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Fields ---------------- */
		$this->start_controls_section(
			'style_fields',
			array(
				'label' => __( 'Form Fields', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'field_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->fields() => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'field_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->fields() => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'field_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->fields() => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'field_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->fields() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'field_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->fields() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Boxes ---------------- */
		$this->start_controls_section(
			'style_boxes',
			array(
				'label' => __( 'Totals And Summary Boxes', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$boxes = $this->sels( array( ' .cart_totals', ' #order_review', ' .woocommerce-MyAccount-content', ' .woocommerce-order-overview' ) );

		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $boxes => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'box_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $boxes => 'border: 1px solid {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $boxes => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $boxes => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Headings, Text And Links', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$headings = $this->sels( array( ' h2', ' h3' ) );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading Typography', 'elementor-addon' ),
				'selector' => $headings,
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $headings => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( $this->sel() => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sels( array( ' a:not(.button):not(.wc-block-components-button)' ) ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Table Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					$this->sels( array( ' table.shop_table', ' table.shop_table th', ' table.shop_table td' ) ) => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Which page is being shown
	 * ---------------------------------------------------------- */

	/** cart, checkout, order-received, account, or '' when this is not one of the four WooCommerce pages. */
	private static function current_kind() {
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return 'order-received';
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return 'checkout';
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return 'cart';
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return 'account';
		}
		return '';
	}

	/** The shortcode that prints the page when its own content has none. */
	private static function shortcode_for( $kind ) {
		switch ( $kind ) {
			case 'cart':
				return '[woocommerce_cart]';
			case 'account':
				return '[woocommerce_my_account]';
			default:
				return '[woocommerce_checkout]'; // The Thank You page is the checkout page with an order endpoint.
		}
	}

	/** True when the content already holds the WooCommerce shortcode or block of this kind of page. */
	private static function has_woo_content( $kind, $content ) {
		switch ( $kind ) {
			case 'cart':
				return has_shortcode( $content, 'woocommerce_cart' ) || has_block( 'woocommerce/cart', $content );
			case 'account':
				return has_shortcode( $content, 'woocommerce_my_account' );
			default:
				return has_shortcode( $content, 'woocommerce_checkout' ) || has_block( 'woocommerce/checkout', $content );
		}
	}

	/**
	 * Safety net for the block Cart: a "Proceed to checkout" button that only shows when the
	 * block's own button is missing or hidden once the cart has loaded (theme/plugin conflicts,
	 * a Proceed to Checkout block removed from the page). Hidden otherwise, so it never doubles up.
	 */
	private static function checkout_fallback( $html ) {
		if ( false === strpos( $html, 'wp-block-woocommerce-cart' ) || ! function_exists( 'wc_get_page_id' ) || wc_get_page_id( 'checkout' ) <= 0 ) {
			return '';
		}
		$out  = '<a class="imagint-woo-checkout-fallback wc-block-components-button wp-element-button contained" href="' . esc_url( wc_get_checkout_url() ) . '" hidden>';
		$out .= '<span class="wc-block-components-button__text">' . esc_html__( 'Proceed to checkout', 'elementor-addon' ) . '</span></a>';
		$out .= '<script>(function(){var a=document.currentScript&&document.currentScript.previousElementSibling;if(!a)return;var root=a.closest(".imagint-woo-page");if(!root)return;var ready=false;'
			. 'function check(){if(!ready)return;var b=root.querySelector(".wc-block-cart__submit-button:not(.imagint-woo-checkout-fallback)");'
			. 'var ok=b&&b.offsetHeight>0&&b.offsetWidth>0&&getComputedStyle(b).visibility!=="hidden";'
			. 'var side=root.querySelector(".wc-block-cart__sidebar");var filled=root.querySelector(".wc-block-cart-items__row");'
			. 'if(ok||!side||!filled){a.hidden=true;return;}if(a.parentNode!==side)side.appendChild(a);a.hidden=false;}'
			. 'new MutationObserver(check).observe(root,{childList:true,subtree:true});'
			. 'function start(){setTimeout(function(){ready=true;check();},800);}'
			. 'if(document.readyState==="complete")start();else window.addEventListener("load",start);})();</script>';
		return $out;
	}

	/**
	 * The HTML of the real page. The page's own content is used (so the block versions of Cart and
	 * Checkout work too), run through the same steps WordPress uses for post content except the
	 * Elementor step. A page without WooCommerce content prints the matching shortcode instead.
	 */
	private static function page_html( $kind ) {
		$post    = get_post( get_queried_object_id() );
		$content = $post ? (string) $post->post_content : '';

		if ( ! self::has_woo_content( $kind, $content ) ) {
			return do_shortcode( self::shortcode_for( $kind ) );
		}

		// Block content (Cart / Checkout blocks) must not go through wpautop: it adds stray <p> and <br>
		// inside the block markup. WordPress itself skips wpautop for block content the same way.
		$is_blocks = function_exists( 'has_blocks' ) && has_blocks( $content );
		$content   = do_blocks( $content );
		if ( ! $is_blocks ) {
			$content = wpautop( $content );
			$content = shortcode_unautop( $content );
		}
		return do_shortcode( $content );
	}

	/**
	 * Modern My Account look: puts a profile header (avatar, name, email) at the top of the menu card and the
	 * name of the open section above the content. Works on the finished markup, so no template needs overriding.
	 */
	private static function decorate_account( $html ) {
		if ( ! is_user_logged_in() || false === strpos( $html, 'woocommerce-MyAccount-navigation' ) ) {
			return $html;
		}

		$user  = wp_get_current_user();
		$name  = '' !== trim( (string) $user->display_name ) ? $user->display_name : $user->user_login;
		$words = preg_split( '/\s+/u', trim( (string) $name ) );
		$init  = '';
		foreach ( array_slice( (array) $words, 0, 2 ) as $word ) {
			$init .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $word, 0, 1 ) ) : strtoupper( substr( $word, 0, 1 ) );
		}
		if ( '' === $init ) {
			$init = '?';
		}

		$chip = '<div class="imagint-account-user"><span class="imagint-account-user__avatar" aria-hidden="true">' . esc_html( $init ) . '</span><span class="imagint-account-user__text"><strong>' . esc_html( $name ) . '</strong><small>' . esc_html( $user->user_email ) . '</small></span></div>';

		$html = preg_replace_callback(
			'/<nav\b[^>]*class="[^"]*woocommerce-MyAccount-navigation[^"]*"[^>]*>/',
			function ( $m ) use ( $chip ) {
				return $m[0] . $chip;
			},
			$html,
			1
		);

		$endpoint = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
		$key      = '' === $endpoint ? 'dashboard' : $endpoint;
		$items    = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : array();
		if ( isset( $items[ $key ] ) && 'customer-logout' !== $key ) {
			$title = '<h2 class="imagint-account-title">' . esc_html( $items[ $key ] ) . '</h2>';
			$html  = preg_replace_callback(
				'/<div\b[^>]*class="[^"]*woocommerce-MyAccount-content[^"]*"[^>]*>/',
				function ( $m ) use ( $title ) {
					return $m[0] . $title;
				},
				$html,
				1
			);
		}

		return is_string( $html ) ? $html : '';
	}

	/* ------------------------------------------------------------
	 * Output
	 * ---------------------------------------------------------- */

	private function is_editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/** The kind of sample to show in the editor, from the setting or the template being designed. */
	private function sample_kind( $setting ) {
		if ( 'auto' !== $setting ) {
			return $setting;
		}
		$map = array(
			'cart'           => 'cart',
			'checkout'       => 'checkout',
			'my-account'     => 'account',
			'order-received' => 'order-received',
		);
		try {
			$doc = \Elementor\Plugin::$instance->documents->get_current();
			$id  = $doc ? (int) $doc->get_main_id() : 0;
			$type = $id ? (string) get_post_meta( $id, Imagint_Theme_Builder::META_TYPE, true ) : '';
			if ( isset( $map[ $type ] ) ) {
				return $map[ $type ];
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}
		return 'cart';
	}

	/** A neutral picture of each page for the editor. */
	private function sample_html( $kind ) {
		$row = function ( $name, $price ) {
			return '<tr><td class="imagint-woo-mock__thumb"><span></span></td><td>' . esc_html( $name ) . '</td><td>' . esc_html( $price ) . '</td></tr>';
		};
		$field = function ( $label ) {
			return '<div class="imagint-woo-mock__field"><label>' . esc_html( $label ) . '</label><span></span></div>';
		};

		switch ( $kind ) {
			case 'checkout':
				$html  = '<div class="imagint-woo-mock__cols"><div class="imagint-woo-mock__main"><h3>' . esc_html__( 'Billing details', 'elementor-addon' ) . '</h3>';
				$html .= '<div class="imagint-woo-mock__two">' . $field( __( 'First name', 'elementor-addon' ) ) . $field( __( 'Last name', 'elementor-addon' ) ) . '</div>';
				$html .= $field( __( 'Email address', 'elementor-addon' ) ) . $field( __( 'Street address', 'elementor-addon' ) );
				$html .= '<div class="imagint-woo-mock__two">' . $field( __( 'Town / City', 'elementor-addon' ) ) . $field( __( 'Postcode', 'elementor-addon' ) ) . '</div></div>';
				$html .= '<div class="imagint-woo-mock__box"><h3>' . esc_html__( 'Your order', 'elementor-addon' ) . '</h3><table>' . $row( __( 'Product name × 1', 'elementor-addon' ), '$49.00' ) . $row( __( 'Product name × 2', 'elementor-addon' ), '$36.00' ) . '</table>';
				$html .= '<p class="imagint-woo-mock__total"><span>' . esc_html__( 'Total', 'elementor-addon' ) . '</span><strong>$85.00</strong></p><span class="imagint-woo-mock__btn">' . esc_html__( 'Place order', 'elementor-addon' ) . '</span></div></div>';
				break;
			case 'account':
				$html  = '<div class="imagint-woo-mock__cols"><ul class="imagint-woo-mock__nav"><li>' . esc_html__( 'Dashboard', 'elementor-addon' ) . '</li><li>' . esc_html__( 'Orders', 'elementor-addon' ) . '</li><li>' . esc_html__( 'Addresses', 'elementor-addon' ) . '</li><li>' . esc_html__( 'Account details', 'elementor-addon' ) . '</li><li>' . esc_html__( 'Log out', 'elementor-addon' ) . '</li></ul>';
				$html .= '<div class="imagint-woo-mock__box imagint-woo-mock__main"><p>' . esc_html__( 'Hello, customer! From your account dashboard you can view your recent orders, manage your addresses and edit your password and account details.', 'elementor-addon' ) . '</p></div></div>';
				break;
			case 'order-received':
				$html  = '<p class="imagint-woo-mock__note">' . esc_html__( 'Thank you. Your order has been received.', 'elementor-addon' ) . '</p>';
				$html .= '<ul class="imagint-woo-mock__overview"><li>' . esc_html__( 'Order number', 'elementor-addon' ) . '<strong>1042</strong></li><li>' . esc_html__( 'Date', 'elementor-addon' ) . '<strong>6 Dec 2026</strong></li><li>' . esc_html__( 'Total', 'elementor-addon' ) . '<strong>$85.00</strong></li><li>' . esc_html__( 'Payment method', 'elementor-addon' ) . '<strong>' . esc_html__( 'Card', 'elementor-addon' ) . '</strong></li></ul>';
				$html .= '<div class="imagint-woo-mock__box"><h3>' . esc_html__( 'Order details', 'elementor-addon' ) . '</h3><table>' . $row( __( 'Product name × 1', 'elementor-addon' ), '$49.00' ) . $row( __( 'Product name × 2', 'elementor-addon' ), '$36.00' ) . '</table></div>';
				break;
			default: // Cart.
				$html  = '<div class="imagint-woo-mock__cols"><div class="imagint-woo-mock__main"><table>' . $row( __( 'Product name', 'elementor-addon' ), '$49.00' ) . $row( __( 'Product name', 'elementor-addon' ), '$36.00' ) . '</table></div>';
				$html .= '<div class="imagint-woo-mock__box"><h3>' . esc_html__( 'Cart totals', 'elementor-addon' ) . '</h3><p class="imagint-woo-mock__total"><span>' . esc_html__( 'Total', 'elementor-addon' ) . '</span><strong>$85.00</strong></p><span class="imagint-woo-mock__btn">' . esc_html__( 'Proceed to checkout', 'elementor-addon' ) . '</span></div></div>';
		}
		return $html;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( ! class_exists( 'WooCommerce' ) ) {
			if ( $this->is_editing() ) {
				echo '<div class="imagint-woo-page-notice">' . esc_html__( 'The WooCommerce Page widget needs WooCommerce.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		if ( $this->is_editing() ) {
			$kind = $this->sample_kind( (string) $settings['preview_as'] );
			echo '<div class="imagint-woo-page imagint-woo-mock imagint-woo-mock--' . esc_attr( $kind ) . '">';
			echo $this->sample_html( $kind ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped strings above.
			echo '</div>';
			echo '<div class="imagint-woo-page-notice">' . esc_html__( 'A sample, so the form is not live while you design. Visitors see the real WooCommerce page here, with everything working as usual.', 'elementor-addon' ) . '</div>';
			return;
		}

		// Printed once per page: the checkout form must never appear twice.
		static $printed = false;
		if ( $printed ) {
			return;
		}

		$kind = self::current_kind();
		if ( '' === $kind ) {
			return;
		}
		$printed = true;

		$modern      = 'account' === $kind && isset( $settings['account_style'] ) && 'modern' === $settings['account_style'];
		$shop_modern = 'account' !== $kind && isset( $settings['shop_style'] ) && 'modern' === $settings['shop_style'];

		$classes = 'imagint-woo-page imagint-woo-page--' . $kind;
		if ( $modern || $shop_modern ) {
			$classes .= ' imagint-woo-page--ui imagint-woo-page--modern';
		}

		echo '<div class="' . esc_attr( $classes ) . '">';
		$html = self::page_html( $kind );
		if ( $modern ) {
			$html = self::decorate_account( $html );
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's own output plus escaped additions.
		if ( 'cart' === $kind ) {
			echo self::checkout_fallback( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped strings.
		}
		echo '</div>';
	}
}
