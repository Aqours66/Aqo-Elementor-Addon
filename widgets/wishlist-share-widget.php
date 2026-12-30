<?php
/**
 * Wishlist Share Widget
 *
 * A button that turns the visitor's wishlist into a link they can send to a
 * friend, and the banner a friend sees when they open that link.
 *
 *  - The link is the wishlist page plus the saved IDs in the address
 *    (?imagint_wl=12,34). Nothing is stored on the server, so it never expires
 *    and works for visitors who are not logged in.
 *  - On a phone or tablet the button opens the device's own share menu. On a
 *    computer it copies the link.
 *  - Opened from such a link, the Loop Grid / Loop Carousel with the source
 *    "Wishlist" shows the shared list (read-only), and this widget's banner
 *    offers to copy it into the friend's own wishlist.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Wishlist_Share_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_wishlist_share';
	}

	public function get_title() {
		return __( 'Wishlist Share', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-share';
	}

	public function get_keywords() {
		return array( 'wishlist', 'wish list', 'share', 'link', 'copy', 'send', 'gift', 'woocommerce' );
	}

	public function get_script_depends() {
		return array( 'wishlist-script' );
	}

	public function get_style_depends() {
		return array( 'wishlist-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Share button ---------------- */
		$this->start_controls_section(
			'section_share',
			array(
				'label' => __( 'Share Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'page',
			array(
				'label'       => __( 'Wishlist Page', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://your-site.com/wishlist',
				'description' => __( 'The page the shared link opens: the page with a Loop Grid whose Source is "Wishlist". Leave empty to use the page this button is on.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text',
			array(
				'label'   => __( 'Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Share my wishlist', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the built-in share icon.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'native',
			array(
				'label'        => __( 'Use The Phone Share Menu', 'elementor-addon' ),
				'description'  => __( 'On phones and tablets the button opens the device\'s own share menu (WhatsApp, Messages, Mail ...). On a computer it always copies the link.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'share_title',
			array(
				'label'     => __( 'Title In The Share Menu', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'My wishlist', 'elementor-addon' ),
				'condition' => array( 'native' => 'yes' ),
			)
		);

		$this->add_control(
			'msg_copied',
			array(
				'label'     => __( 'Message After Copying', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Link copied. Send it to anyone.', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'msg_empty',
			array(
				'label'   => __( 'Message When The List Is Empty', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Your wishlist is empty. Save something first.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_error',
			array(
				'label'   => __( 'Message When Copying Fails', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'The link could not be copied. Please try again.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Shared list banner ---------------- */
		$this->start_controls_section(
			'section_banner',
			array(
				'label' => __( 'Shared List Banner', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'banner',
			array(
				'label'        => __( 'Show A Banner On Shared Links', 'elementor-addon' ),
				'description'  => __( 'When somebody opens a shared link, this banner tells them they look at someone else\'s list and lets them copy it into their own wishlist. It is only visible on a shared link.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'banner_text',
			array(
				'label'     => __( 'Banner Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'You are looking at a shared wishlist.', 'elementor-addon' ),
				'condition' => array( 'banner' => 'yes' ),
			)
		);

		$this->add_control(
			'banner_save',
			array(
				'label'     => __( 'Copy Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Add all to my wishlist', 'elementor-addon' ),
				'condition' => array( 'banner' => 'yes' ),
			)
		);

		$this->add_control(
			'msg_saved',
			array(
				'label'     => __( 'Message After Copying The List', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Added to your wishlist.', 'elementor-addon' ),
				'condition' => array( 'banner' => 'yes' ),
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

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typography',
				'selector' => '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn',
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-share__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'btn_tabs' );

		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover, {{WRAPPER}} .imagint-wl .imagint-wl-share__btn:focus-visible' ),
		) as $key => $def ) {
			$this->start_controls_tab( 'btn_tab_' . $key, array( 'label' => $def[0] ) );

			$this->add_control(
				'btn_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn' . $def[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'btn_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn' . $def[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'btn_border_color_' . $key,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn' . $def[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'btn_border',
				'selector'  => '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'btn_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl .imagint-wl-share__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Banner and message ---------------- */
		$this->start_controls_section(
			'style_banner',
			array(
				'label' => __( 'Banner And Message', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'banner_typography',
				'selector' => '{{WRAPPER}} .imagint-wl-share__banner, {{WRAPPER}} .imagint-wl-share__msg',
			)
		);

		$this->add_control(
			'banner_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-wl-share__banner, {{WRAPPER}} .imagint-wl-share__msg' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'banner_bg',
			array(
				'label'     => __( 'Banner Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-wl-share__banner' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'banner_radius',
			array(
				'label'      => __( 'Banner Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-share__banner' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'banner_padding',
			array(
				'label'      => __( 'Banner Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-share__banner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();

		Imagint_Wishlist::print_config();

		$text = trim( (string) $settings['text'] );
		$url  = ( isset( $settings['page']['url'] ) && '' !== $settings['page']['url'] ) ? esc_url_raw( $settings['page']['url'] ) : '';

		$icon = '';
		if ( is_array( $settings['icon'] ) && ! empty( $settings['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) );
			$icon = (string) ob_get_clean();
		} else {
			$icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92S19.61 16.08 18 16.08z"/></svg>';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'           => 'imagint-wl imagint-wl--share imagint-wl-share',
				'data-url'        => $url,
				'data-native'     => 'yes' === $settings['native'] ? '1' : '0',
				'data-title'      => (string) $settings['share_title'],
				'data-msg-copied' => (string) $settings['msg_copied'],
				'data-msg-empty'  => (string) $settings['msg_empty'],
				'data-msg-error'  => (string) $settings['msg_error'],
				'data-msg-saved'  => (string) $settings['msg_saved'],
			)
		);

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string.

		echo '<button type="button" class="imagint-wl-share__btn"' . ( '' === $text ? ' aria-label="' . esc_attr__( 'Share my wishlist', 'elementor-addon' ) . '"' : '' ) . '>';
		echo '<span class="imagint-wl-share__icon">' . $icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup from Elementor or the built-in SVG.
		if ( '' !== $text ) {
			echo '<span class="imagint-wl-share__text">' . esc_html( $text ) . '</span>';
		}
		echo '</button>';

		// What happened (link copied, list empty ...): announced to screen readers and shown under the button.
		echo '<span class="imagint-wl-share__msg" role="status" aria-live="polite"></span>';

		if ( 'yes' === $settings['banner'] ) {
			// Hidden until wishlist.js sees a shared link in the address. In the editor it stays open so it can be styled.
			echo '<div class="imagint-wl-share__banner"' . ( $editing ? '' : ' hidden' ) . '>';
			echo '<span class="imagint-wl-share__banner-text">' . esc_html( (string) $settings['banner_text'] ) . '</span>';
			if ( '' !== trim( (string) $settings['banner_save'] ) ) {
				echo '<button type="button" class="imagint-wl-share__saveall">' . esc_html( (string) $settings['banner_save'] ) . '</button>';
			}
			echo '</div>';
		}

		echo '</div>';
	}
}
