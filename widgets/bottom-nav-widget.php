<?php
/**
 * Mobile Bottom Nav Widget
 *
 * An app-style navigation bar fixed to the bottom of the screen on phones
 * (and optionally tablets): icon + label per item, active page highlight,
 * optional WooCommerce cart count, "hide on scroll down" and a full-width or
 * floating pill style. Any item can open an Off-Canvas panel by linking to
 * "#panel-id".
 *
 * Place it once in a global footer template so it shows on every page.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Bottom_Nav_Widget extends Imagint_Base_Widget {

	const BAR = '{{WRAPPER}} .imagint-bn';

	public function get_name() {
		return 'imagint_bottom_nav';
	}

	public function get_title() {
		return __( 'Mobile Bottom Nav', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_keywords() {
		return array( 'bottom', 'nav', 'navigation', 'mobile', 'tab bar', 'app', 'menu', 'footer', 'cart' );
	}

	public function get_script_depends(): array {
		return array( 'bottom-nav-script' );
	}

	public function get_style_depends(): array {
		return array( 'bottom-nav-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Menu Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'elementor-addon' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-circle',
					'library' => 'fa-solid',
				),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Item', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com',
				'description' => __( 'Use #panel-id to open an Off-Canvas panel. Leave empty on a Cart item to use the WooCommerce cart page.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'is_cart',
			array(
				'label'        => __( 'Show cart count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Adds a badge with the number of items in the WooCommerce cart. Needs WooCommerce.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'force_active',
			array(
				'label'        => __( 'Always show as active', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Normally the current page is highlighted automatically.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => array(
					array(
						'label' => __( 'Home', 'elementor-addon' ),
						'icon'  => array( 'value' => 'fas fa-home', 'library' => 'fa-solid' ),
						'link'  => array( 'url' => '/' ),
					),
					array(
						'label' => __( 'Shop', 'elementor-addon' ),
						'icon'  => array( 'value' => 'fas fa-th-large', 'library' => 'fa-solid' ),
						'link'  => array( 'url' => '/shop/' ),
					),
					array(
						'label' => __( 'Search', 'elementor-addon' ),
						'icon'  => array( 'value' => 'fas fa-search', 'library' => 'fa-solid' ),
						'link'  => array( 'url' => '#search' ),
					),
					array(
						'label'   => __( 'Cart', 'elementor-addon' ),
						'icon'    => array( 'value' => 'fas fa-shopping-cart', 'library' => 'fa-solid' ),
						'is_cart' => 'yes',
					),
					array(
						'label' => __( 'Account', 'elementor-addon' ),
						'icon'  => array( 'value' => 'fas fa-user', 'library' => 'fa-solid' ),
						'link'  => array( 'url' => '/my-account/' ),
					),
				),
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show labels', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'   => __( 'Accessible name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Mobile navigation', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: behaviour ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => __( 'Layout & Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'visible_on',
			array(
				'label'   => __( 'Show on', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mobile',
				'options' => array(
					'mobile' => __( 'Mobile only (up to 767px)', 'elementor-addon' ),
					'tablet' => __( 'Tablet and mobile (up to 1024px)', 'elementor-addon' ),
					'all'    => __( 'All screen sizes', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'bar_style',
			array(
				'label'   => __( 'Bar style', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => array(
					'full'  => __( 'Full width bar', 'elementor-addon' ),
					'float' => __( 'Floating pill', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'indicator',
			array(
				'label'   => __( 'Active indicator', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'line',
				'options' => array(
					'line' => __( 'Line on top', 'elementor-addon' ),
					'pill' => __( 'Pill behind icon', 'elementor-addon' ),
					'none' => __( 'Color only', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'hide_on_scroll',
			array(
				'label'        => __( 'Hide on scroll down', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Slides the bar away while scrolling down and brings it back when scrolling up.', 'elementor-addon' ),
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'add_padding',
			array(
				'label'        => __( 'Keep page content clear of the bar', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'description'  => __( 'Adds space at the bottom of the page so the bar never covers the footer.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: bar ---------------- */
		$this->start_controls_section(
			'section_style_bar',
			array(
				'label' => __( 'Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'bar_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( self::BAR . ' .imagint-bn__nav' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_border',
			array(
				'label'     => __( 'Border color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( self::BAR . ' .imagint-bn__nav' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 44, 'max' => 120 ) ),
				'default'    => array( 'size' => 62, 'unit' => 'px' ),
				'selectors'  => array( self::BAR . ' .imagint-bn__item' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'float_offset',
			array(
				'label'      => __( 'Distance from screen edges', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 14, 'unit' => 'px' ),
				'condition'  => array( 'bar_style' => 'float' ),
				'selectors'  => array( self::BAR . '.imagint-bn--float' => '--imagint-bn-offset: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_radius',
			array(
				'label'      => __( 'Corner radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'default'    => array( 'size' => 30, 'unit' => 'px' ),
				'condition'  => array( 'bar_style' => 'float' ),
				'selectors'  => array( self::BAR . '.imagint-bn--float .imagint-bn__nav' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'bar_shadow',
				'selector' => self::BAR . ' .imagint-bn__nav',
			)
		);

		$this->add_control(
			'z_index',
			array(
				'label'     => __( 'Z-index', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 9998,
				'selectors' => array( self::BAR => 'z-index: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: items ---------------- */
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6b7280',
				'selectors' => array( self::BAR . ' a.imagint-bn__item' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'color_active',
			array(
				'label'     => __( 'Active color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => array(
					self::BAR . ' a.imagint-bn__item.is-active, ' . self::BAR . ' a.imagint-bn__item:hover, ' . self::BAR . ' a.imagint-bn__item:focus-visible' => 'color: {{VALUE}};',
					self::BAR . ' .imagint-bn__item.is-active::before' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pill_bg',
			array(
				'label'     => __( 'Pill color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(37,99,235,0.12)',
				'condition' => array( 'indicator' => 'pill' ),
				'selectors' => array( self::BAR . '.imagint-bn--ind-pill .imagint-bn__item.is-active .imagint-bn__icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 40 ) ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array(
					self::BAR . ' .imagint-bn__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					self::BAR . ' .imagint-bn__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'label_typography',
				'selector'  => self::BAR . ' .imagint-bn__label',
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: badge ---------------- */
		$this->start_controls_section(
			'section_style_badge',
			array(
				'label' => __( 'Cart Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ef4444',
				'selectors' => array( self::BAR . ' .imagint-mc__count' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( self::BAR . ' .imagint-mc__count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_hide_empty',
			array(
				'label'        => __( 'Hide when the cart is empty', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	/**
	 * Is the item's link the page being viewed?
	 */
	private function is_current( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || '#' === $url[0] ) {
			return false;
		}
		$item_path = wp_parse_url( $url, PHP_URL_PATH );
		$item_host = wp_parse_url( $url, PHP_URL_HOST );
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $item_host && $site_host && strtolower( $item_host ) !== strtolower( $site_host ) ) {
			return false;
		}
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the path is compared.
		$cur     = untrailingslashit( (string) wp_parse_url( $request, PHP_URL_PATH ) );
		$item    = untrailingslashit( (string) $item_path );

		// Strip a sub-folder install (https://site.com/blog) from both paths.
		$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		if ( '' !== $base ) {
			if ( 0 === strpos( $cur, $base ) ) {
				$cur = substr( $cur, strlen( $base ) );
			}
			if ( 0 === strpos( $item, $base ) ) {
				$item = substr( $item, strlen( $base ) );
			}
		}

		if ( '' === $item ) {
			return '' === $cur; // Home matches only the home page.
		}
		return $cur === $item || 0 === strpos( $cur, $item . '/' );
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$editing = $this->is_editing();
		$has_wc  = function_exists( 'WC' ) && function_exists( 'wc_get_cart_url' );

		foreach ( $items as $it ) {
			if ( 'yes' === ( $it['is_cart'] ?? '' ) && $has_wc ) {
				if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
					wc_load_cart();
				}
				wp_enqueue_script( 'wc-cart-fragments' );
				break;
			}
		}

		$visible = isset( $s['visible_on'] ) && in_array( $s['visible_on'], array( 'mobile', 'tablet', 'all' ), true ) ? $s['visible_on'] : 'mobile';
		$float   = isset( $s['bar_style'] ) && 'float' === $s['bar_style'];
		$ind     = isset( $s['indicator'] ) && in_array( $s['indicator'], array( 'line', 'pill', 'none' ), true ) ? $s['indicator'] : 'line';
		$labels  = 'yes' === ( $s['show_labels'] ?? 'yes' );

		$classes = array( 'imagint-bn', 'imagint-bn--' . $visible, 'imagint-bn--ind-' . $ind );
		if ( $float ) {
			$classes[] = 'imagint-bn--float';
		}
		if ( $editing ) {
			$classes[] = 'is-editor';
		}
		if ( 'yes' === ( $s['badge_hide_empty'] ?? 'yes' ) ) {
			$classes[] = 'hide-empty-badge';
		}

		$this->add_render_attribute(
			'bar',
			array(
				'class'          => $classes,
				'data-hide'      => 'yes' === ( $s['hide_on_scroll'] ?? '' ) ? 'yes' : 'no',
				'data-pad'       => 'yes' === ( $s['add_padding'] ?? 'yes' ) ? 'yes' : 'no',
				'data-visible'   => $visible,
			)
		);

		// Auto-highlight: the manual override wins, otherwise the longest matching path.
		$active_idx = -1;
		$best_len   = -1;
		foreach ( $items as $i => $it ) {
			if ( 'yes' === ( $it['force_active'] ?? '' ) ) {
				$active_idx = $i;
				break;
			}
			$url = isset( $it['link']['url'] ) ? $it['link']['url'] : '';
			if ( $this->is_current( $url ) ) {
				$len = strlen( untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
				if ( $len > $best_len ) {
					$best_len   = $len;
					$active_idx = $i;
				}
			}
		}

		$aria = isset( $s['aria_label'] ) && '' !== trim( (string) $s['aria_label'] ) ? $s['aria_label'] : __( 'Mobile navigation', 'elementor-addon' );
		?>
		<div <?php $this->print_render_attribute_string( 'bar' ); ?>>
			<?php if ( $editing ) : ?>
				<div class="imagint-bn__note"><?php echo esc_html__( 'Mobile Bottom Nav: on the live site this bar is fixed to the bottom of the screen.', 'elementor-addon' ); ?></div>
			<?php endif; ?>
			<nav class="imagint-bn__nav" aria-label="<?php echo esc_attr( $aria ); ?>">
				<?php
				foreach ( $items as $i => $it ) {
					$is_cart = 'yes' === ( $it['is_cart'] ?? '' );
					$url     = isset( $it['link']['url'] ) ? trim( (string) $it['link']['url'] ) : '';
					if ( '' === $url && $is_cart && $has_wc ) {
						$url = wc_get_cart_url();
					}
					if ( '' === $url ) {
						$url = '#';
					}
					$text   = isset( $it['label'] ) ? (string) $it['label'] : '';
					$key    = 'item_' . $i;
					$active = ( $i === $active_idx );

					$this->add_render_attribute(
						$key,
						array(
							'class' => array( 'imagint-bn__item', $active ? 'is-active' : '' ),
							'href'  => esc_url( $url ),
						)
					);
					if ( $active ) {
						$this->add_render_attribute( $key, 'aria-current', 'page' );
					}
					if ( ! $labels && '' !== $text ) {
						$this->add_render_attribute( $key, 'aria-label', $text );
					}
					if ( ! empty( $it['link']['is_external'] ) ) {
						$this->add_render_attribute( $key, 'target', '_blank' );
					}
					$rel = array();
					if ( ! empty( $it['link']['is_external'] ) ) {
						$rel[] = 'noopener';
					}
					if ( ! empty( $it['link']['nofollow'] ) ) {
						$rel[] = 'nofollow';
					}
					if ( $rel ) {
						$this->add_render_attribute( $key, 'rel', implode( ' ', $rel ) );
					}
					?>
					<a <?php $this->print_render_attribute_string( $key ); ?>>
						<span class="imagint-bn__icon">
							<?php
							if ( ! empty( $it['icon']['value'] ) ) {
								Icons_Manager::render_icon( $it['icon'], array( 'aria-hidden' => 'true' ) );
							}
							if ( $is_cart && $has_wc ) {
								echo Mini_Cart_Fragments::count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
							}
							?>
						</span>
						<?php if ( $labels && '' !== $text ) : ?>
							<span class="imagint-bn__label"><?php echo esc_html( $text ); ?></span>
						<?php endif; ?>
					</a>
					<?php
				}
				?>
			</nav>
		</div>
		<?php
	}
}
