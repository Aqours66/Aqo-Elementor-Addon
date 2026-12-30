<?php
/**
 * Stack Cards Widget
 *
 * Cards that pile up as the visitor scrolls: each card sticks near the top of the screen and the
 * next one slides over it. Cards that get covered can shrink and darken a little for depth.
 * Each card has an optional image (left, right, top or alternating), a label, a title, a
 * description and a button.
 *
 * The pile is plain CSS position: sticky, so it is smooth and works without JavaScript. The
 * script only adds the shrink / darken effect and repairs parents that stop sticky from working
 * (a container set to Overflow: Hidden).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Stack_Cards_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'cards',
			'fields'     => array(
				'label' => array( 'label' => __( 'Small Label', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'description' => array( 'label' => __( 'Description', 'elementor-addon' ), 'type' => 'html', 'post' => 'excerpt' ),
				'image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'button_text' => array( 'label' => __( 'Button Text', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
				'link' => array( 'label' => __( 'Button Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
			'defaults'   => array(
				'button_text' => __( 'Read more', 'elementor-addon' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_stack_cards';
	}

	public function get_title() {
		return __( 'Stack Cards', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_keywords() {
		return array( 'stack', 'cards', 'pile', 'sticky', 'scroll', 'stacking', 'layers', 'deck' );
	}

	public function get_script_depends(): array {
		return array( 'stack-cards-script' );
	}

	public function get_style_depends(): array {
		return array( 'stack-cards-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Cards ---------------- */
		$this->start_controls_section(
			'section_cards',
			array(
				'label' => __( 'Cards', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Small Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '01',
				'description' => __( 'A short line above the title, such as a number or a category. Leave empty to hide it.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Card title', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => __( 'Write a few lines about this card.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'   => __( 'Button Link', 'elementor-addon' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'card_bg',
			array(
				'label'       => __( 'Background For This Card', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Optional. Overrides the card background from the Style tab for this card only. Cards cover each other, so keep the background solid.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'cards',
			array(
				'label'       => __( 'Cards', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array(
						'label'       => '01',
						'title'       => __( 'Plan', 'elementor-addon' ),
						'description' => __( 'We start by understanding what you need and writing a clear plan.', 'elementor-addon' ),
					),
					array(
						'label'       => '02',
						'title'       => __( 'Create', 'elementor-addon' ),
						'description' => __( 'We design and build it, sharing progress with you along the way.', 'elementor-addon' ),
					),
					array(
						'label'       => '03',
						'title'       => __( 'Deliver', 'elementor-addon' ),
						'description' => __( 'We launch, check that everything works and hand it over.', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Card Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'image_position',
			array(
				'label'   => __( 'Image Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'alternate',
				'options' => array(
					'alternate' => __( 'Alternate left and right', 'elementor-addon' ),
					'left'      => __( 'Left', 'elementor-addon' ),
					'right'     => __( 'Right', 'elementor-addon' ),
					'top'       => __( 'Top', 'elementor-addon' ),
					'none'      => __( 'No image', 'elementor-addon' ),
				),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image',
				'default'   => 'large',
				'separator' => 'none',
				'condition' => array( 'image_position!' => 'none' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Stacking ---------------- */
		$this->start_controls_section(
			'section_stacking',
			array(
				'label' => __( 'Stacking', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'sticky_top',
			array(
				'label'       => __( 'Distance From The Top Of The Screen', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 300,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 100,
				),
				'description' => __( 'Where the first card stops. Use the height of a fixed header if you have one.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .isc' => '--isc-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'stack_offset',
			array(
				'label'       => __( 'Peek Of Each Card Underneath', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 24,
				),
				'description' => __( 'Each new card stops this far below the one before, so the edge of the cards underneath stays visible. 0 stacks them exactly on top of each other.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .isc' => '--isc-offset: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'       => __( 'Scroll Distance Between Cards', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 600,
					),
					'vh' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 60,
				),
				'description' => __( 'The gap between cards before they stack. A bigger gap means the visitor scrolls further for each card.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .isc' => '--isc-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_height',
			array(
				'label'      => __( 'Card Minimum Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 900,
					),
					'vh' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 360,
				),
				'selectors'  => array( '{{WRAPPER}} .isc' => '--isc-min: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'stack_device',
			array(
				'label'       => __( 'On This Screen Size', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'sticky',
				'options'     => array(
					'sticky'   => __( 'Stack', 'elementor-addon' ),
					'relative' => __( 'Normal list (no stacking)', 'elementor-addon' ),
				),
				'description' => __( 'Stacked cards can take a lot of a small screen. Use the device icons to turn stacking off on tablets or phones.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .isc-card' => 'position: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'shrink',
			array(
				'label'        => __( 'Shrink Covered Cards', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'shrink_amount',
			array(
				'label'      => __( 'Shrink By (%)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 20,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 6,
				),
				'selectors'  => array( '{{WRAPPER}} .isc' => '--isc-shrink: calc({{SIZE}} / 100);' ),
				'condition'  => array( 'shrink' => 'yes' ),
			)
		);

		$this->add_control(
			'dim',
			array(
				'label'        => __( 'Darken Covered Cards', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'dim_amount',
			array(
				'label'      => __( 'Darken By (%)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array( '{{WRAPPER}} .isc' => '--isc-dim: calc({{SIZE}} / 100);' ),
				'condition'  => array( 'dim' => 'yes' ),
			)
		);

		$this->add_control(
			'repair',
			array(
				'label'        => __( 'Repair Parents That Block Sticky', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Stacking does not work inside a container set to Overflow: Hidden. This changes such a parent to the look-alike "clip" so the cards can stick. Switch off only if it changes your layout.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Card ---------------- */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_box_style( 'isc_card', '{{WRAPPER}} .isc-card' );

		$this->end_controls_section();

		/* ---------------- Style: Image ---------------- */
		$this->start_controls_section(
			'section_style_image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'image_position!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Image Width (Left / Right Layouts)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 20,
						'max' => 70,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 45,
				),
				'selectors'  => array( '{{WRAPPER}} .isc' => '--isc-img-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_top_height',
			array(
				'label'      => __( 'Image Height (Top Layout, Phones)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 80,
						'max' => 600,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 240,
				),
				'selectors'  => array( '{{WRAPPER}} .isc' => '--isc-img-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Image Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .isc-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_margin',
			array(
				'label'       => __( 'Space Around The Image', 'elementor-addon' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px' ),
				'description' => __( 'Use this to inset the image inside the card, for example 16px on all sides with rounded corners.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .isc-media' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Content ---------------- */
		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'body_padding',
			array(
				'label'      => __( 'Content Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .isc-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'body_align',
			array(
				'label'     => __( 'Vertical Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => __( 'Top', 'elementor-addon' ),
					'center'     => __( 'Middle', 'elementor-addon' ),
					'flex-end'   => __( 'Bottom', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .isc-body' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .isc-body' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_text_style( 'isc_label', __( 'Small Label', 'elementor-addon' ), '{{WRAPPER}} .isc-label' );
		$this->add_text_style( 'isc_title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .isc-title' );
		$this->add_text_style( 'isc_desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .isc-desc' );

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'btn_align',
			array(
				'label'                => __( 'Button Position', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .isc-btn' => 'align-self: {{VALUE}};' ),
			)
		);

		$this->add_button_style( 'isc_btn', '{{WRAPPER}} .isc-btn' );

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['cards'] = $dynamic;
		}
		$cards    = ! empty( $settings['cards'] ) && is_array( $settings['cards'] ) ? $settings['cards'] : array();

		if ( empty( $cards ) ) {
			return;
		}

		$position = in_array( $settings['image_position'], array( 'alternate', 'left', 'right', 'top', 'none' ), true ) ? $settings['image_position'] : 'alternate';
		$tag      = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['title_tag'] : 'h3';
		$shrink   = 'yes' === $settings['shrink'];
		$dim      = 'yes' === $settings['dim'];
		$repair   = 'yes' === $settings['repair'];

		$classes = array( 'isc' );
		if ( $shrink ) {
			$classes[] = 'isc--shrink';
		}
		if ( $dim ) {
			$classes[] = 'isc--dim';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" role="list"
			data-repair="<?php echo $repair ? 'true' : 'false'; ?>">
			<?php
			foreach ( $cards as $index => $card ) :
				$title    = isset( $card['title'] ) ? (string) $card['title'] : '';
				$label    = isset( $card['label'] ) ? trim( (string) $card['label'] ) : '';
				$desc     = isset( $card['description'] ) ? (string) $card['description'] : '';
				$btn_text = isset( $card['button_text'] ) ? trim( (string) $card['button_text'] ) : '';
				$has_img  = 'none' !== $position && ! empty( $card['image']['url'] );
				$has_btn  = '' !== $btn_text && ! empty( $card['link']['url'] );
				$bg       = isset( $card['card_bg'] ) ? sanitize_hex_color( (string) $card['card_bg'] ) : '';

				if ( 'alternate' === $position ) {
					$side = ( 0 === $index % 2 ) ? 'left' : 'right';
				} else {
					$side = $position;
				}
				if ( ! $has_img ) {
					$side = 'none';
				}

				$style = '--isc-i:' . (int) $index . ';';
				if ( $bg ) {
					$style .= 'background-color:' . $bg . ';';
				}

				$link_key = 'link_' . $index;
				if ( $has_btn ) {
					$this->add_link_attributes( $link_key, $card['link'] );
					$this->add_render_attribute( $link_key, 'class', 'isc-btn' );
				}
				?>
				<div class="isc-card isc-card--img-<?php echo esc_attr( $side ); ?>" style="<?php echo esc_attr( $style ); ?>" role="listitem">
					<div class="isc-inner">
						<?php if ( $has_img ) : ?>
							<div class="isc-media">
								<?php
								$image_settings = array(
									'image'      => $card['image'],
									'image_size' => isset( $settings['image_size'] ) ? $settings['image_size'] : 'large',
								);
								if ( isset( $settings['image_size'] ) && 'custom' === $settings['image_size'] && isset( $settings['image_custom_dimension'] ) ) {
									$image_settings['image_custom_dimension'] = $settings['image_custom_dimension'];
								}
								echo Group_Control_Image_Size::get_attachment_image_html( $image_settings, 'image', 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								?>
							</div>
						<?php endif; ?>
						<div class="isc-body">
							<?php if ( '' !== $label ) : ?>
								<span class="isc-label"><?php echo esc_html( $label ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== trim( $title ) ) : ?>
								<<?php echo esc_html( $tag ); ?> class="isc-title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $tag ); ?>>
							<?php endif; ?>
							<?php if ( '' !== trim( wp_strip_all_tags( $desc ) ) ) : ?>
								<div class="isc-desc"><?php echo wp_kses_post( $desc ); ?></div>
							<?php endif; ?>
							<?php if ( $has_btn ) : ?>
								<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( $btn_text ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
