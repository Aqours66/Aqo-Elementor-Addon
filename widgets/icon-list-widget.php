<?php
/**
 * Icon List Widget
 *
 * A list where every item has an icon, a line of text (optionally a link and a small
 * description). The icons can be joined by a connector line, which makes the list read
 * like a path: delivery stages, features, contact details, a checklist with a thread
 * running through it.
 *
 * Vertical (one under another) or horizontal (side by side). A horizontal list can turn
 * vertical on tablets and phones. Pure CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Icon_List_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'text' => array( 'label' => __( 'Text', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'description' => array( 'label' => __( 'Small Text', 'elementor-addon' ), 'type' => 'text', 'post' => 'excerpt' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
			'defaults'   => array(
				'icon' => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_icon_list';
	}

	public function get_title() {
		return __( 'Icon List', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-bullet-list';
	}

	public function get_keywords() {
		return array( 'icon list', 'list', 'icons', 'checklist', 'features', 'connector', 'line', 'bullets', 'contact' );
	}

	public function get_style_depends(): array {
		return array( 'icon-list-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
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
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
			)
		);

		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'List item', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'       => __( 'Small Text Under It', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'label_block' => true,
				'description' => __( 'Optional. A second line in a lighter style.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'elementor-addon' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'item_icon_color',
			array(
				'label'     => __( 'Icon Color (This Item)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .iil-icon' => 'color: {{VALUE}};' ),
			)
		);

		$repeater->add_control(
			'item_icon_bg',
			array(
				'label'     => __( 'Icon Background (This Item)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .iil-icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array(
						'text'        => __( 'Order placed', 'elementor-addon' ),
						'description' => __( 'We have your order and are getting it ready.', 'elementor-addon' ),
						'icon'        => array( 'value' => 'fas fa-receipt', 'library' => 'fa-solid' ),
					),
					array(
						'text'        => __( 'Packed', 'elementor-addon' ),
						'description' => __( 'Checked, wrapped and labelled.', 'elementor-addon' ),
						'icon'        => array( 'value' => 'fas fa-box', 'library' => 'fa-solid' ),
					),
					array(
						'text'        => __( 'On the way', 'elementor-addon' ),
						'description' => __( 'With the courier. You get a tracking number.', 'elementor-addon' ),
						'icon'        => array( 'value' => 'fas fa-truck', 'library' => 'fa-solid' ),
					),
					array(
						'text'        => __( 'Delivered', 'elementor-addon' ),
						'description' => __( 'At your door.', 'elementor-addon' ),
						'icon'        => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ),
					),
				),
				'title_field' => '{{{ text }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'direction',
			array(
				'label'   => __( 'Direction', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'vertical',
				'options' => array(
					'vertical'   => __( 'Vertical (one under another)', 'elementor-addon' ),
					'horizontal' => __( 'Horizontal (side by side)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'stack_on',
			array(
				'label'       => __( 'Turn Vertical On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'tablet',
				'options'     => array(
					'tablet' => __( 'Tablet and phone', 'elementor-addon' ),
					'mobile' => __( 'Phone only', 'elementor-addon' ),
					'never'  => __( 'Never', 'elementor-addon' ),
				),
				'description' => __( 'Side-by-side items need room. Below this screen size they stack. Tablet is 1024px wide or less, phone is 767px or less.', 'elementor-addon' ),
				'condition'   => array( 'direction' => 'horizontal' ),
			)
		);

		$this->add_control(
			'equal',
			array(
				'label'        => __( 'Share The Row Equally', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Every item gets the same width, so the list fills the whole row.', 'elementor-addon' ),
				'condition'    => array( 'direction' => 'horizontal' ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'toggle'    => false,
				'options'   => array(
					'left'  => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'condition' => array( 'direction' => 'vertical' ),
			)
		);

		$this->add_control(
			'icon_shape',
			array(
				'label'   => __( 'Icon Shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle'  => __( 'Circle', 'elementor-addon' ),
					'rounded' => __( 'Rounded square', 'elementor-addon' ),
					'square'  => __( 'Square', 'elementor-addon' ),
					'none'    => __( 'No background, icon only', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_line',
			array(
				'label'        => __( 'Connector Line', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'elementor-addon' ),
				'label_off'    => __( 'Hide', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'A line from each icon to the next one.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Icon ---------------- */
		$this->start_controls_section(
			'section_style_icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'box_size',
			array(
				'label'      => __( 'Icon Box Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 120,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 40,
				),
				'selectors'  => array( '{{WRAPPER}} .iil' => '--iil-box: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 18,
				),
				'selectors'  => array( '{{WRAPPER}} .iil' => '--iil-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iil-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Icon Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iil-icon' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'icon_shape!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Connector line ---------------- */
		$this->start_controls_section(
			'section_style_line',
			array(
				'label'     => __( 'Connector Line', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_line' => 'yes' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iil' => '--iil-line-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_style',
			array(
				'label'     => __( 'Style', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'solid'  => __( 'Solid', 'elementor-addon' ),
					'dashed' => __( 'Dashed', 'elementor-addon' ),
					'dotted' => __( 'Dotted', 'elementor-addon' ),
					'double' => __( 'Double', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .iil' => '--iil-line-style: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_width',
			array(
				'label'      => __( 'Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 10,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors'  => array( '{{WRAPPER}} .iil' => '--iil-line-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'line_inset',
			array(
				'label'      => __( 'Space Between Line And Icon', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 6,
				),
				'selectors'  => array( '{{WRAPPER}} .iil' => '--iil-line-inset: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_text_style( 'iil_text', __( 'Text', 'elementor-addon' ), '{{WRAPPER}} .iil-text, {{WRAPPER}} .iil-text a' );

		$this->add_control(
			'text_hover_color',
			array(
				'label'     => __( 'Link Color On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iil-text a:hover, {{WRAPPER}} .iil-text a:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_text_style( 'iil_desc', __( 'Small Text', 'elementor-addon' ), '{{WRAPPER}} .iil-desc' );

		$this->end_controls_section();

		/* ---------------- Style: Spacing ---------------- */
		$this->start_controls_section(
			'section_style_spacing',
			array(
				'label' => __( 'Spacing', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'       => __( 'Space Between Items', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 120,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 28,
				),
				'description' => __( 'In a horizontal list this is also the length of the connector line.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .iil' => '--iil-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 14,
				),
				'selectors'  => array( '{{WRAPPER}} .iil' => '--iil-text-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'desc_space',
			array(
				'label'      => __( 'Space Above The Small Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .iil-desc' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['items'] = $dynamic;
		}
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$direction = ( isset( $settings['direction'] ) && 'horizontal' === $settings['direction'] ) ? 'horizontal' : 'vertical';
		$stack_on  = ( isset( $settings['stack_on'] ) && in_array( $settings['stack_on'], array( 'tablet', 'mobile', 'never' ), true ) ) ? $settings['stack_on'] : 'tablet';
		$shape     = ( isset( $settings['icon_shape'] ) && in_array( $settings['icon_shape'], array( 'circle', 'rounded', 'square', 'none' ), true ) ) ? $settings['icon_shape'] : 'circle';
		$line      = isset( $settings['show_line'] ) && 'yes' === $settings['show_line'];

		$classes = array( 'iil', 'iil--' . $direction, 'iil--shape-' . $shape );
		if ( 'horizontal' === $direction ) {
			$classes[] = 'iil--stack-' . $stack_on;
			if ( isset( $settings['equal'] ) && 'yes' === $settings['equal'] ) {
				$classes[] = 'iil--equal';
			}
		} elseif ( isset( $settings['icon_position'] ) && 'right' === $settings['icon_position'] ) {
			$classes[] = 'iil--icon-right';
		}
		if ( $line ) {
			$classes[] = 'iil--line';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<ul class="iil-list">
				<?php
				foreach ( $items as $index => $item ) :
					$text     = isset( $item['text'] ) ? (string) $item['text'] : '';
					$desc     = isset( $item['description'] ) ? (string) $item['description'] : '';
					$has_icon = ! empty( $item['icon']['value'] );
					$has_link = ! empty( $item['link']['url'] );
					$item_id  = isset( $item['_id'] ) ? sanitize_html_class( (string) $item['_id'] ) : (string) $index;

					$link_key = 'link_' . $index;
					if ( $has_link ) {
						$this->add_link_attributes( $link_key, $item['link'] );
					}
					?>
					<li class="iil-item elementor-repeater-item-<?php echo esc_attr( $item_id ); ?>">
						<span class="iil-icon" aria-hidden="true"><?php
							if ( $has_icon ) {
								Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) );
							}
						?></span>
						<div class="iil-body">
							<?php if ( '' !== trim( $text ) ) : ?>
								<span class="iil-text">
									<?php if ( $has_link ) : ?>
										<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( $text ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $text ); ?>
									<?php endif; ?>
								</span>
							<?php endif; ?>
							<?php if ( '' !== trim( $desc ) ) : ?>
								<span class="iil-desc"><?php echo esc_html( $desc ); ?></span>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
