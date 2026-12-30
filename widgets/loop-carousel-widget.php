<?php
/**
 * Loop Carousel Widget
 *
 * The same query + item template system as the Loop Grid, shown as a
 * touch-friendly carousel. It is built on native CSS scroll-snap (no slider
 * library): swipe on touch, drag with a mouse, arrows, dots, keyboard
 * arrows, optional autoplay with a pause button.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Loop_Carousel_Widget extends Imagint_Base_Widget {

	use \Imagint_Loop_Query;

	public function get_name() {
		return 'imagint_loop_carousel';
	}

	public function get_title() {
		return __( 'Loop Carousel', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-slider';
	}

	public function get_keywords() {
		return array( 'loop', 'carousel', 'slider', 'posts', 'query', 'cards', 'testimonials', 'template', 'swipe' );
	}

	public function get_script_depends(): array {
		return array( 'loop-carousel-script', 'loop-recent-script', 'wishlist-script', 'back-in-stock-script' );
	}

	public function get_style_depends(): array {
		return array( 'loop-card-style', 'loop-carousel-style', 'product-data-style', 'wishlist-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Carousel ---------------- */
		$this->start_controls_section(
			'section_carousel',
			array(
				'label' => __( 'Carousel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'slides_to_show',
			array(
				'label'          => __( 'Slides Per View', 'elementor-addon' ),
				'description'    => __( 'Decimals show a peek of the next slide, e.g. 1.2 or 2.5.', 'elementor-addon' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .ilcr' => '--ilcr-n: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'slide_gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilcr' => '--ilcr-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'scroll_by',
			array(
				'label'   => __( 'Move Per Click', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1'    => __( '1 slide', 'elementor-addon' ),
					'page' => __( 'A full view', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'equal_height',
			array(
				'label'        => __( 'Equal Height Slides', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'drag',
			array(
				'label'        => __( 'Drag With Mouse', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'loop_rewind',
			array(
				'label'        => __( 'Loop (rewind to the start)', 'elementor-addon' ),
				'description'  => __( 'Next on the last slide goes back to the first, and the other way round.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Accessible Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Carousel', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Navigation ---------------- */
		$this->start_controls_section(
			'section_navigation',
			array(
				'label' => __( 'Navigation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Arrows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'arrows_position',
			array(
				'label'     => __( 'Arrows Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inside',
				'options'   => array(
					'inside'  => __( 'On the slides', 'elementor-addon' ),
					'outside' => __( 'Outside, at the sides', 'elementor-addon' ),
					'bottom'  => __( 'Below, next to the dots', 'elementor-addon' ),
				),
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'prev_icon',
			array(
				'label'       => __( 'Previous Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default chevron.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'next_icon',
			array(
				'label'       => __( 'Next Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default chevron.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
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
				'label'     => __( 'Time Between Slides (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'max'       => 30000,
				'step'      => 500,
				'default'   => 4000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_hover',
			array(
				'label'        => __( 'Pause On Hover / Focus', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'show_pause',
			array(
				'label'        => __( 'Pause / Play Button', 'elementor-addon' ),
				'description'  => __( 'Recommended for accessibility: lets visitors stop moving content.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Query / Item ---------------- */
		$this->register_loop_query_section( 8 );
		$this->register_loop_item_section();

		/* ---------------- Style: card ---------------- */
		$this->register_loop_card_style_sections();

		/* ---------------- Style: arrows ---------------- */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => __( 'Arrows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 80 ) ),
				'default'    => array( 'size' => 44, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .ilcr-arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ilcr-arrow i'   => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_offset',
			array(
				'label'      => __( 'Distance From Edge', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => -40, 'max' => 60 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-offset: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'arrows_position' => 'inside' ),
			)
		);

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_hover_color',
			array(
				'label'     => __( 'Hover Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-color-hover: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_hover_bg',
			array(
				'label'     => __( 'Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-arrow-bg-hover: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 50 ),
					'%'  => array( 'min' => 0, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .ilcr-arrow' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: dots ---------------- */
		$this->start_controls_section(
			'section_style_dots',
			array(
				'label'     => __( 'Dots', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_dots' => 'yes' ),
			)
		);

		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-dot-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'dot_active_color',
			array(
				'label'     => __( 'Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilcr' => '--ilcr-dot-active-bg: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'dot_space',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilcr-controls' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------- */

	public function slide_attrs( $index, $total ) {
		return sprintf(
			' role="group" aria-roledescription="%1$s" aria-label="%2$s"',
			esc_attr__( 'slide', 'elementor-addon' ),
			/* translators: 1: slide number, 2: number of slides */
			esc_attr( sprintf( __( '%1$d of %2$d', 'elementor-addon' ), $index + 1, $total ) )
		);
	}

	private function arrow_button( $dir, $settings ) {
		$prev = ( 'prev' === $dir );
		$path = $prev ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
		$icon = $prev ? ( $settings['prev_icon'] ?? array() ) : ( $settings['next_icon'] ?? array() );

		$default = sprintf(
			'<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="%s"/></svg>',
			esc_attr( $path )
		);

		// The icon picked in the editor, or the built-in chevron when none is set.
		$markup = $default;
		if ( ! empty( $icon['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			$custom = ob_get_clean();
			if ( $custom ) {
				$markup = $custom;
			}
		}

		return sprintf(
			'<button type="button" class="ilcr-arrow ilcr-%1$s" aria-label="%2$s">%3$s</button>',
			esc_attr( $dir ),
			$prev ? esc_attr__( 'Previous slide', 'elementor-addon' ) : esc_attr__( 'Next slide', 'elementor-addon' ),
			$markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- default is built from esc_attr(); custom markup comes from Icons_Manager::render_icon().
		);
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$ctx    = $this->loop_ctx_id();
		$doc_id = $this->loop_doc_id();

		// Recently viewed is different for every visitor: the page only holds an empty shell and loop-recent.js fills it in.
		$source = isset( $s['loop_source'] ) ? $s['loop_source'] : 'posts';
		if ( $this->loop_wants_lazy_shell( $source ) ) {
			$this->loop_lazy_shell( 'ilcr', 'ilcr-' . $this->get_id(), $doc_id, $ctx );
			return;
		}

		$q      = $this->get_loop_query( $s, 1, $ctx, false );

		if ( ! $q->have_posts() ) {
			wp_reset_postdata();
			echo '<div class="ilcr ilcr--empty" data-widget-id="' . esc_attr( $this->get_id() ) . '" data-doc-id="' . (int) $doc_id . '" data-ctx="' . (int) $ctx . '">';
			$this->render_loop_empty( $s );
			echo '</div>';
			return;
		}

		$arrows   = 'yes' === $s['show_arrows'];
		$position = $arrows ? $s['arrows_position'] : '';
		$dots     = 'yes' === $s['show_dots'];
		$autoplay = 'yes' === $s['autoplay'];
		$pause    = $autoplay && 'yes' === $s['show_pause'];

		$classes = array( 'ilcr' );
		if ( $arrows ) {
			$classes[] = 'ilcr--arrows-' . $position;
		}
		if ( 'yes' === $s['equal_height'] ) {
			$classes[] = 'ilcr--equal';
		}
		if ( 'yes' === $s['drag'] ) {
			$classes[] = 'ilcr--drag';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'              => $classes,
				'role'               => 'region',
				'aria-roledescription' => __( 'carousel', 'elementor-addon' ),
				'aria-label'         => ! empty( $s['aria_label'] ) ? $s['aria_label'] : __( 'Carousel', 'elementor-addon' ),
				'data-scroll-by'     => $s['scroll_by'],
				'data-widget-id'     => $this->get_id(),
				'data-doc-id'        => $doc_id,
				'data-ctx'           => $ctx,
				'data-loop'          => 'yes' === $s['loop_rewind'] ? 'yes' : 'no',
				'data-drag'          => 'yes' === $s['drag'] ? 'yes' : 'no',
				'data-autoplay'      => $autoplay ? max( 1000, (int) $s['autoplay_speed'] ) : 0,
				'data-pause-hover'   => 'yes' === $s['pause_hover'] ? 'yes' : 'no',
				/* translators: %d: slide group number */
				'data-lbl-dot'       => __( 'Go to slide group %d', 'elementor-addon' ),
				'data-lbl-pause'     => __( 'Pause autoplay', 'elementor-addon' ),
				'data-lbl-play'      => __( 'Start autoplay', 'elementor-addon' ),
			)
		);

		$show_controls = $dots || $pause || 'bottom' === $position;
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<div class="ilcr-stage">
				<div class="ilcr-viewport" tabindex="0" aria-label="<?php echo esc_attr__( 'Slides, use the left and right arrow keys to move', 'elementor-addon' ); ?>">
					<div class="ilcr-track">
						<?php $this->render_loop_items( $q, $s, 'ilcr-slide', array( $this, 'slide_attrs' ) ); ?>
					</div>
				</div>
				<?php
				if ( $arrows && 'bottom' !== $position ) {
					echo $this->arrow_button( 'prev', $s ) . $this->arrow_button( 'next', $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in arrow_button().
				}
				?>
			</div>

			<?php if ( $show_controls ) : ?>
				<div class="ilcr-controls">
					<?php
					if ( $arrows && 'bottom' === $position ) {
						echo $this->arrow_button( 'prev', $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					if ( $dots ) {
						echo '<div class="ilcr-dots"></div>';
					}
					if ( $pause ) {
						echo '<button type="button" class="ilcr-pause" aria-pressed="false" aria-label="' . esc_attr__( 'Pause autoplay', 'elementor-addon' ) . '">'
							. '<svg class="ilcr-icon-pause" viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>'
							. '<svg class="ilcr-icon-play" viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5l11 7-11 7z"/></svg>'
							. '</button>';
					}
					if ( $arrows && 'bottom' === $position ) {
						echo $this->arrow_button( 'next', $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
