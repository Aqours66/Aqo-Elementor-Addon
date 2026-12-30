<?php
/**
 * Pricing Table Widget
 *
 * A row of pricing plans with an optional Monthly / Yearly switch. Every plan has a title,
 * a price for each billing period (with an optional crossed-out old price), a feature list
 * and a button. One plan can be marked "featured" with a badge.
 *
 * Without JavaScript the table shows the default billing period; the switch only toggles a
 * CSS class, so the prices are always in the page HTML.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Pricing_Table_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'plans',
			'fields'     => array(
				'title' => array( 'label' => __( 'Plan Name', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'subtitle' => array( 'label' => __( 'Short Description', 'elementor-addon' ), 'type' => 'text', 'post' => 'excerpt' ),
				'price_monthly' => array( 'label' => __( 'Monthly Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'old_price_monthly' => array( 'label' => __( 'Old Monthly Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'price_yearly' => array( 'label' => __( 'Yearly Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'old_price_yearly' => array( 'label' => __( 'Old Yearly Price', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'features' => array( 'label' => __( 'Features (one per line)', 'elementor-addon' ), 'type' => 'lines', 'post' => '' ),
				'button_text' => array( 'label' => __( 'Button Text', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'button_link' => array( 'label' => __( 'Button Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
				'note' => array( 'label' => __( 'Small Note', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'featured' => array( 'label' => __( 'Featured Plan (true/false)', 'elementor-addon' ), 'type' => 'switch', 'post' => '' ),
				'badge' => array( 'label' => __( 'Badge', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
			'defaults'   => array(
				'icon' => array( 'value' => '', 'library' => '' ),
				'button_text' => __( 'Get started', 'elementor-addon' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_pricing_table';
	}

	public function get_title() {
		return __( 'Pricing Table', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-price-table';
	}

	public function get_keywords() {
		return array( 'pricing', 'price', 'plan', 'plans', 'table', 'subscription', 'monthly', 'yearly', 'package' );
	}

	public function get_script_depends(): array {
		return array( 'pricing-table-script' );
	}

	public function get_style_depends(): array {
		return array( 'pricing-table-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Plans ---------------- */
		$this->start_controls_section(
			'section_plans',
			array(
				'label' => __( 'Plans', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'   => __( 'Plan Name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Starter', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'subtitle',
			array(
				'label'   => __( 'Short Description', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'For individuals getting started', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$repeater->add_control(
			'price_monthly',
			array(
				'label'   => __( 'Monthly Price', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '19',
				'description' => __( 'A number, or a word such as Free or Custom (no currency is added to words).', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'old_price_monthly',
			array(
				'label'       => __( 'Old Monthly Price (crossed out)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'price_yearly',
			array(
				'label'       => __( 'Yearly Price', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '190',
				'description' => __( 'Only shown when the billing switch is on. Empty = same as monthly.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'old_price_yearly',
			array(
				'label'   => __( 'Old Yearly Price (crossed out)', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'features',
			array(
				'label'       => __( 'Features (one per line)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 7,
				'default'     => "1 project\nBasic reports\nEmail support\n-Priority support",
				'description' => __( 'Start a line with - to show it as not included (a cross instead of a tick).', 'elementor-addon' ),
			)
		);
		$repeater->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Get started', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'button_link',
			array(
				'label'   => __( 'Button Link', 'elementor-addon' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'note',
			array(
				'label'       => __( 'Small Note Under Button', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'No credit card needed', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'featured',
			array(
				'label'        => __( 'Featured Plan', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$repeater->add_control(
			'badge',
			array(
				'label'     => __( 'Badge', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Most popular', 'elementor-addon' ),
				'condition' => array( 'featured' => 'yes' ),
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'plans',
			array(
				'label'       => __( 'Plans', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title'         => __( 'Starter', 'elementor-addon' ),
						'subtitle'      => __( 'For individuals getting started', 'elementor-addon' ),
						'price_monthly' => '19',
						'price_yearly'  => '190',
						'features'      => "1 project\nBasic reports\nEmail support\n-Priority support\n-Custom domain",
						'button_text'   => __( 'Get started', 'elementor-addon' ),
					),
					array(
						'title'         => __( 'Pro', 'elementor-addon' ),
						'subtitle'      => __( 'For growing teams', 'elementor-addon' ),
						'price_monthly' => '49',
						'price_yearly'  => '490',
						'features'      => "10 projects\nAdvanced reports\nPriority support\nCustom domain\n-Dedicated manager",
						'button_text'   => __( 'Start free trial', 'elementor-addon' ),
						'featured'      => 'yes',
						'badge'         => __( 'Most popular', 'elementor-addon' ),
					),
					array(
						'title'         => __( 'Business', 'elementor-addon' ),
						'subtitle'      => __( 'For larger companies', 'elementor-addon' ),
						'price_monthly' => '99',
						'price_yearly'  => '990',
						'features'      => "Unlimited projects\nAdvanced reports\nPriority support\nCustom domain\nDedicated manager",
						'button_text'   => __( 'Contact sales', 'elementor-addon' ),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Billing switch ---------------- */
		$this->start_controls_section(
			'section_switch',
			array(
				'label' => __( 'Billing Switch', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_switch',
			array(
				'label'        => __( 'Show Monthly / Yearly Switch', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'default_period',
			array(
				'label'     => __( 'Start With', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'monthly',
				'options'   => array(
					'monthly' => __( 'Monthly', 'elementor-addon' ),
					'yearly'  => __( 'Yearly', 'elementor-addon' ),
				),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);
		$this->add_control(
			'label_monthly',
			array(
				'label'     => __( 'Monthly Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Monthly', 'elementor-addon' ),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);
		$this->add_control(
			'label_yearly',
			array(
				'label'     => __( 'Yearly Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Yearly', 'elementor-addon' ),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);
		$this->add_control(
			'save_text',
			array(
				'label'       => __( 'Saving Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Save 20%', 'elementor-addon' ),
				'description' => __( 'A small tag next to the Yearly button. Leave empty to hide it.', 'elementor-addon' ),
				'condition'   => array( 'show_switch' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Prices & layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Prices & Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'currency',
			array(
				'label'   => __( 'Currency Symbol', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$',
			)
		);
		$this->add_control(
			'currency_position',
			array(
				'label'   => __( 'Currency Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the price', 'elementor-addon' ),
					'after'  => __( 'After the price', 'elementor-addon' ),
				),
			)
		);
		$this->add_control(
			'period_monthly',
			array(
				'label'   => __( 'Monthly Period Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/month', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'period_yearly',
			array(
				'label'   => __( 'Yearly Period Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/year', 'elementor-addon' ),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'           => __( 'Columns', 'elementor-addon' ),
				'type'            => Controls_Manager::SELECT,
				'default'         => '3',
				'tablet_default'  => '2',
				'mobile_default'  => '1',
				'options'         => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'       => array(
					'{{WRAPPER}} .ipt-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
				'separator'       => 'before',
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
				),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ipt-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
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
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .ipt-plan' => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .ipt-price' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: card ---------------- */
		$this->start_controls_section(
			'style_card',
			array(
				'label' => __( 'Plan Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_box_style( 'card', '{{WRAPPER}} .ipt-plan' );
		$this->end_controls_section();

		$this->start_controls_section(
			'style_featured',
			array(
				'label' => __( 'Featured Plan', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_box_style( 'featured', '{{WRAPPER}} .ipt-plan.is-featured' );
		$this->add_responsive_control(
			'featured_scale',
			array(
				'label'     => __( 'Scale', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'min' => 0.9, 'max' => 1.2, 'step' => 0.01 ),
				),
				'selectors' => array(
					'{{WRAPPER}} .ipt-plan.is-featured' => 'transform: scale({{SIZE}});',
				),
			)
		);
		$this->add_control(
			'featured_btn_bg',
			array(
				'label'     => __( 'Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-plan.is-featured .ipt-btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'featured_btn_color',
			array(
				'label'     => __( 'Button Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-plan.is-featured .ipt-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */
		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Header & Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Plan Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ipt-icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .ipt-icon svg' => 'fill: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Plan Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 96 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipt-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_text_style( 'title', __( 'Plan Name', 'elementor-addon' ), '{{WRAPPER}} .ipt-title' );
		$this->add_text_style( 'subtitle', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .ipt-subtitle' );
		$this->add_text_style( 'price', __( 'Price', 'elementor-addon' ), '{{WRAPPER}} .ipt-amount, {{WRAPPER}} .ipt-cur' );
		$this->add_text_style( 'old_price', __( 'Old Price', 'elementor-addon' ), '{{WRAPPER}} .ipt-old' );
		$this->add_text_style( 'period', __( 'Period Text', 'elementor-addon' ), '{{WRAPPER}} .ipt-period' );
		$this->end_controls_section();

		$this->start_controls_section(
			'style_features',
			array(
				'label' => __( 'Features', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_text_style( 'feature', __( 'Feature Text', 'elementor-addon' ), '{{WRAPPER}} .ipt-ftxt' );
		$this->add_control(
			'feature_off_color',
			array(
				'label'     => __( 'Not Included Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-features li.is-off .ipt-ftxt' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tick_color',
			array(
				'label'     => __( 'Tick Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-features li.is-on .ipt-ico' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cross_color',
			array(
				'label'     => __( 'Cross Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-features li.is-off .ipt-ico' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'feature_gap',
			array(
				'label'      => __( 'Space Between Features', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipt-features' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button & Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_button_style( 'btn', '{{WRAPPER}} .ipt-btn' );
		$this->add_text_style( 'note', __( 'Small Note', 'elementor-addon' ), '{{WRAPPER}} .ipt-note' );
		$this->add_text_style( 'badge', __( 'Badge Text', 'elementor-addon' ), '{{WRAPPER}} .ipt-badge' );
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_switch',
			array(
				'label'     => __( 'Billing Switch', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);
		$this->add_control(
			'switch_bg',
			array(
				'label'     => __( 'Switch Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-switch' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'switch_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-switch-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'switch_active_bg',
			array(
				'label'     => __( 'Active Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-switch-btn.is-active' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'switch_active_color',
			array(
				'label'     => __( 'Active Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-switch-btn.is-active' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'save_bg',
			array(
				'label'     => __( 'Saving Tag Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-save' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'save_color',
			array(
				'label'     => __( 'Saving Tag Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipt-save' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'switch_space',
			array(
				'label'      => __( 'Space Below Switch', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipt-switch-row' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One price block (a number with currency and period, or a plain word).
	 */
	private function price_html( $amount, $old, $currency, $after, $period ) {
		$amount = trim( (string) $amount );
		if ( '' === $amount ) {
			return '';
		}
		$numeric = (bool) preg_match( '/\d/', $amount );
		$cur     = ( $numeric && '' !== $currency ) ? '<span class="ipt-cur">' . esc_html( $currency ) . '</span>' : '';

		$html = '<div class="ipt-price">';
		if ( '' !== trim( (string) $old ) ) {
			$html .= '<del class="ipt-old">' . esc_html( ( $numeric && ! $after ? $currency : '' ) . trim( (string) $old ) . ( $numeric && $after ? $currency : '' ) ) . '</del>';
		}
		$html .= '<span class="ipt-amount-wrap">' . ( $after ? '' : $cur ) . '<span class="ipt-amount">' . esc_html( $amount ) . '</span>' . ( $after ? $cur : '' ) . '</span>';
		if ( $numeric && '' !== trim( (string) $period ) ) {
			$html .= '<span class="ipt-period">' . esc_html( $period ) . '</span>';
		}
		$html .= '</div>';
		return $html;
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $s, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$s['plans'] = $dynamic;
		}
		$plans = ! empty( $s['plans'] ) && is_array( $s['plans'] ) ? $s['plans'] : array();
		if ( ! $plans ) {
			return;
		}

		$switch   = 'yes' === $s['show_switch'];
		$yearly   = $switch && 'yearly' === $s['default_period'];
		$currency = (string) $s['currency'];
		$after    = 'after' === $s['currency_position'];
		$save     = trim( (string) $s['save_text'] );

		$tick  = '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
		$cross = '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg>';

		$kses = array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);

		echo '<div class="ipt-wrap' . ( $yearly ? ' is-yearly' : '' ) . '" data-switch="' . ( $switch ? 'true' : 'false' ) . '">';

		if ( $switch ) {
			echo '<div class="ipt-switch-row"><div class="ipt-switch" role="group" aria-label="' . esc_attr__( 'Billing period', 'elementor-addon' ) . '">';
			echo '<button type="button" class="ipt-switch-btn' . ( $yearly ? '' : ' is-active' ) . '" data-period="monthly" aria-pressed="' . ( $yearly ? 'false' : 'true' ) . '">' . esc_html( $s['label_monthly'] ) . '</button>';
			echo '<button type="button" class="ipt-switch-btn' . ( $yearly ? ' is-active' : '' ) . '" data-period="yearly" aria-pressed="' . ( $yearly ? 'true' : 'false' ) . '">' . esc_html( $s['label_yearly'] ) . '</button>';
			echo '</div>';
			if ( '' !== $save ) {
				echo '<span class="ipt-save">' . esc_html( $save ) . '</span>';
			}
			echo '</div>';
		}

		echo '<div class="ipt-grid">';

		foreach ( $plans as $index => $plan ) {
			$featured = ! empty( $plan['featured'] ) && 'yes' === $plan['featured'];

			echo '<div class="ipt-plan' . ( $featured ? ' is-featured' : '' ) . '">';

			if ( $featured && ! empty( $plan['badge'] ) ) {
				echo '<span class="ipt-badge">' . esc_html( $plan['badge'] ) . '</span>';
			}

			echo '<div class="ipt-head">';
			if ( ! empty( $plan['icon']['value'] ) ) {
				echo '<span class="ipt-icon">';
				Icons_Manager::render_icon( $plan['icon'], array( 'aria-hidden' => 'true' ) );
				echo '</span>';
			}
			if ( ! empty( $plan['title'] ) ) {
				echo '<h3 class="ipt-title">' . esc_html( $plan['title'] ) . '</h3>';
			}
			if ( ! empty( $plan['subtitle'] ) ) {
				echo '<p class="ipt-subtitle">' . esc_html( $plan['subtitle'] ) . '</p>';
			}
			echo '</div>';

			// Prices: the monthly block always, the yearly one only when the switch is on.
			echo '<div class="ipt-prices">';
			echo '<div class="ipt-period-box" data-period="monthly">' . $this->price_html( $plan['price_monthly'], $plan['old_price_monthly'], $currency, $after, $s['period_monthly'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $switch ) {
				$has_year = '' !== trim( (string) $plan['price_yearly'] );
				$year_p   = $has_year ? $plan['price_yearly'] : $plan['price_monthly'];
				$year_old = $has_year ? $plan['old_price_yearly'] : $plan['old_price_monthly'];
				$year_per = $has_year ? $s['period_yearly'] : $s['period_monthly'];
				echo '<div class="ipt-period-box" data-period="yearly">' . $this->price_html( $year_p, $year_old, $currency, $after, $year_per ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';

			// Features.
			$lines = preg_split( '/\r\n|\r|\n/', (string) $plan['features'] );
			$items = '';
			foreach ( $lines as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				$on = true;
				if ( '-' === $line[0] ) {
					$on   = false;
					$line = trim( substr( $line, 1 ) );
				} elseif ( '+' === $line[0] ) {
					$line = trim( substr( $line, 1 ) );
				}
				if ( '' === $line ) {
					continue;
				}
				$items .= '<li class="' . ( $on ? 'is-on' : 'is-off' ) . '"><span class="ipt-ico" aria-hidden="true">' . ( $on ? $tick : $cross ) . '</span>'
					. '<span class="ipt-ftxt">' . wp_kses( $line, $kses ) . '</span>'
					. ( $on ? '' : '<span class="ipt-sr">' . esc_html__( '(not included)', 'elementor-addon' ) . '</span>' )
					. '</li>';
			}
			if ( '' !== $items ) {
				echo '<ul class="ipt-features">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			// Button.
			if ( ! empty( $plan['button_text'] ) ) {
				$key = 'ipt_btn_' . $index;
				$this->add_render_attribute( $key, 'class', 'ipt-btn' );
				if ( ! empty( $plan['button_link']['url'] ) ) {
					$this->add_link_attributes( $key, $plan['button_link'] );
				} else {
					$this->add_render_attribute( $key, 'href', '#' );
				}
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $plan['button_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( ! empty( $plan['note'] ) ) {
				echo '<p class="ipt-note">' . esc_html( $plan['note'] ) . '</p>';
			}

			echo '</div>';
		}

		echo '</div></div>';
	}
}
