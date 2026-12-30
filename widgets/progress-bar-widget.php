<?php
/**
 * Progress Bar Widget
 *
 * Skill bars and progress circles that fill up (and count up) when the visitor scrolls to them.
 * Two looks: horizontal bars (with the percentage on the title line or inside the bar, optional
 * stripes) and circles with the percentage in the middle.
 *
 * Without JavaScript, and for visitors who ask for reduced motion, every bar simply shows its
 * final value. The bar itself is a real progressbar for screen readers.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Progress_Bar_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_progress_bar';
	}

	public function get_title() {
		return __( 'Progress Bar', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-skill-bar';
	}

	public function get_keywords() {
		return array( 'progress', 'bar', 'skill', 'skills', 'percent', 'percentage', 'circle', 'meter', 'level' );
	}

	public function get_script_depends(): array {
		return array( 'progress-bar-script' );
	}

	public function get_style_depends(): array {
		return array( 'progress-bar-style' );
	}

	protected function register_controls() {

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
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Web Design', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'percent',
			array(
				'label'   => __( 'Percentage', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'step'    => 1,
				'default' => 80,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'value_text',
			array(
				'label'       => __( 'Text Instead Of Percentage', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'For example: Expert', 'elementor-addon' ),
				'description' => __( 'Optional. Shown in place of the number, such as "Expert" or "4 of 5". The bar still fills to the percentage above.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'color',
			array(
				'label'       => __( 'Color For This Item', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Optional. Leave empty to use the color from the Style tab.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title'   => __( 'Web Design', 'elementor-addon' ),
						'percent' => 90,
					),
					array(
						'title'   => __( 'Branding', 'elementor-addon' ),
						'percent' => 75,
					),
					array(
						'title'   => __( 'Marketing', 'elementor-addon' ),
						'percent' => 60,
					),
				),
				'title_field' => '{{{ title }}} - {{{ percent }}}%',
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
			'shape',
			array(
				'label'   => __( 'Look', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'    => __( 'Bars', 'elementor-addon' ),
					'circle' => __( 'Circles', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_percent',
			array(
				'label'        => __( 'Show The Number', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'percent_position',
			array(
				'label'     => __( 'Number Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'    => __( 'On the title line (right side)', 'elementor-addon' ),
					'inside' => __( 'Inside the bar', 'elementor-addon' ),
				),
				'condition' => array(
					'shape'        => 'bar',
					'show_percent' => 'yes',
				),
			)
		);

		$this->add_control(
			'percent_symbol',
			array(
				'label'       => __( 'Symbol After The Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '%',
				'description' => __( 'Usually %. Leave empty to show the bare number.', 'elementor-addon' ),
				'condition'   => array( 'show_percent' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Circles Per Row', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'      => array(
					'{{WRAPPER}} .ipb--circle .ipb-items' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
				'condition'      => array( 'shape' => 'circle' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'div',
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

		/* ---------------- Content: Animation ---------------- */
		$this->start_controls_section(
			'section_animation',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Fill When Scrolled Into View', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The bars start empty and fill up when the visitor reaches them. Switch off to show the final values straight away.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'count_up',
			array(
				'label'        => __( 'Count Up The Number', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'animate' => 'yes' ),
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'      => __( 'Duration (ms)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 200,
						'max'  => 4000,
						'step' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 1200,
				),
				'condition'  => array( 'animate' => 'yes' ),
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'       => __( 'Delay Between Items (ms)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 800,
						'step' => 50,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 150,
				),
				'description' => __( 'Items that come into view together start one after another with this pause between them.', 'elementor-addon' ),
				'condition'   => array( 'animate' => 'yes' ),
			)
		);

		$this->add_control(
			'repeat',
			array(
				'label'        => __( 'Animate Again Each Time It Is Seen', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'animate' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Bars / Circles ---------------- */
		$this->start_controls_section(
			'section_style_shape',
			array(
				'label' => __( 'Bars And Circles', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'fill_color',
			array(
				'label'     => __( 'Fill Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => array( '{{WRAPPER}} .ipb' => '--ipb-fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fill_color_2',
			array(
				'label'       => __( 'Second Fill Color (Gradient)', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Optional. Makes a bar fade from the first to the second color. Circles use the first color only.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ipb' => '--ipb-fill-2: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'     => __( 'Empty Part Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .ipb' => '--ipb-track: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => __( 'Bar Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 4,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array( '{{WRAPPER}} .ipb' => '--ipb-height: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'shape' => 'bar' ),
			)
		);

		$this->add_responsive_control(
			'bar_radius',
			array(
				'label'      => __( 'Bar Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 999,
				),
				'selectors'  => array( '{{WRAPPER}} .ipb' => '--ipb-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'shape' => 'bar' ),
			)
		);

		$this->add_control(
			'striped',
			array(
				'label'        => __( 'Stripes', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'shape' => 'bar' ),
			)
		);

		$this->add_control(
			'striped_move',
			array(
				'label'        => __( 'Moving Stripes', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'shape'   => 'bar',
					'striped' => 'yes',
				),
			)
		);

		$this->add_responsive_control(
			'ring_size',
			array(
				'label'      => __( 'Circle Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 60,
						'max' => 300,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 140,
				),
				'selectors'  => array( '{{WRAPPER}} .ipb' => '--ipb-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'shape' => 'circle' ),
			)
		);

		$this->add_control(
			'ring_thickness',
			array(
				'label'       => __( 'Circle Line Thickness', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min' => 2,
						'max' => 30,
					),
				),
				'default'     => array( 'size' => 8 ),
				'description' => __( 'A number from 2 to 30. It grows with the circle size.', 'elementor-addon' ),
				'condition'   => array( 'shape' => 'circle' ),
			)
		);

		$this->add_control(
			'ring_cap',
			array(
				'label'     => __( 'Circle Line Ends', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'round',
				'options'   => array(
					'round' => __( 'Round', 'elementor-addon' ),
					'butt'  => __( 'Flat', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ipb-ring-fill' => 'stroke-linecap: {{VALUE}};' ),
				'condition' => array( 'shape' => 'circle' ),
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 22,
				),
				'selectors'  => array( '{{WRAPPER}} .ipb' => '--ipb-gap: {{SIZE}}{{UNIT}};' ),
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

		$this->add_text_style( 'ipb_title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .ipb-title' );
		$this->add_text_style( 'ipb_pct', __( 'Number', 'elementor-addon' ), '{{WRAPPER}} .ipb-pct' );

		$this->add_control(
			'pct_inside_color',
			array(
				'label'     => __( 'Number Color Inside The Bar', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipb--pct-inside .ipb-fill .ipb-pct' => 'color: {{VALUE}};' ),
				'condition' => array(
					'shape'            => 'bar',
					'percent_position' => 'inside',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$shape    = ( isset( $settings['shape'] ) && 'circle' === $settings['shape'] ) ? 'circle' : 'bar';
		$show_pct = 'yes' === $settings['show_percent'];
		$pos      = ( isset( $settings['percent_position'] ) && 'inside' === $settings['percent_position'] ) ? 'inside' : 'top';
		$symbol   = isset( $settings['percent_symbol'] ) ? (string) $settings['percent_symbol'] : '%';
		$animate  = 'yes' === $settings['animate'];
		$count    = $animate && 'yes' === $settings['count_up'];
		$repeat   = $animate && 'yes' === $settings['repeat'];
		$duration = ! empty( $settings['duration']['size'] ) ? max( 100, min( 8000, (int) $settings['duration']['size'] ) ) : 1200;
		$stagger  = isset( $settings['stagger']['size'] ) ? max( 0, min( 2000, (int) $settings['stagger']['size'] ) ) : 150;
		$tag      = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['title_tag'] : 'div';

		$thickness = ! empty( $settings['ring_thickness']['size'] ) ? (float) $settings['ring_thickness']['size'] : 8;
		$thickness = max( 2, min( 30, $thickness ) );
		$radius    = 50 - $thickness / 2;

		$classes = array( 'ipb', 'ipb--' . $shape );
		if ( 'bar' === $shape ) {
			$classes[] = 'ipb--pct-' . $pos;
			if ( 'yes' === $settings['striped'] ) {
				$classes[] = 'ipb--striped';
				if ( 'yes' === $settings['striped_move'] ) {
					$classes[] = 'ipb--stripes-move';
				}
			}
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="--ipb-dur:<?php echo (int) $duration; ?>ms;--ipb-stagger:<?php echo (int) $stagger; ?>ms;"
			data-animate="<?php echo $animate ? 'true' : 'false'; ?>"
			data-count="<?php echo $count ? 'true' : 'false'; ?>"
			data-repeat="<?php echo $repeat ? 'true' : 'false'; ?>"
			data-stagger="<?php echo (int) $stagger; ?>"
			data-duration="<?php echo (int) $duration; ?>">
			<div class="ipb-items">
				<?php
				foreach ( $items as $index => $item ) :
					$title   = isset( $item['title'] ) ? (string) $item['title'] : '';
					$percent = isset( $item['percent'] ) && '' !== $item['percent'] ? (float) $item['percent'] : 0;
					$percent = max( 0, min( 100, $percent ) );
					$text    = isset( $item['value_text'] ) ? trim( (string) $item['value_text'] ) : '';
					$color   = isset( $item['color'] ) ? sanitize_hex_color( (string) $item['color'] ) : '';
					$shown   = rtrim( rtrim( number_format( $percent, 2, '.', '' ), '0' ), '.' );
					$style   = '--ipb-value:' . $shown . ';--ipb-i:' . (int) $index . ';';
					if ( $color ) {
						$style .= '--ipb-fill:' . $color . ';--ipb-fill-2:' . $color . ';';
					}
					$label = '' !== $text ? $text : $shown . $symbol;
					?>
					<div class="ipb-item" style="<?php echo esc_attr( $style ); ?>" data-value="<?php echo esc_attr( $shown ); ?>">
						<?php if ( 'circle' === $shape ) : ?>
							<div class="ipb-ring" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $shown ); ?>" aria-valuetext="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>">
								<svg class="ipb-svg" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
									<circle class="ipb-ring-track" cx="50" cy="50" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke-width="<?php echo esc_attr( $thickness ); ?>"></circle>
									<circle class="ipb-ring-fill" cx="50" cy="50" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke-width="<?php echo esc_attr( $thickness ); ?>" pathLength="100"></circle>
								</svg>
								<?php if ( $show_pct ) : ?>
									<span class="ipb-pct" aria-hidden="true"><?php echo $this->pct_html( $shown, $symbol, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== trim( $title ) ) : ?>
								<<?php echo esc_html( $tag ); ?> class="ipb-title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $tag ); ?>>
							<?php endif; ?>
						<?php else : ?>
							<?php if ( '' !== trim( $title ) || ( $show_pct && 'top' === $pos ) ) : ?>
								<div class="ipb-head">
									<<?php echo esc_html( $tag ); ?> class="ipb-title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $tag ); ?>>
									<?php if ( $show_pct && 'top' === $pos ) : ?>
										<span class="ipb-pct" aria-hidden="true"><?php echo $this->pct_html( $shown, $symbol, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<div class="ipb-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $shown ); ?>" aria-valuetext="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>">
								<span class="ipb-fill">
									<?php if ( $show_pct && 'inside' === $pos ) : ?>
										<span class="ipb-pct" aria-hidden="true"><?php echo $this->pct_html( $shown, $symbol, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<?php endif; ?>
								</span>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The number shown for one item: a counting number plus its symbol, or the custom text.
	 *
	 * @param string $value  Percentage as text, e.g. "87.5".
	 * @param string $symbol Symbol after the number, e.g. "%".
	 * @param string $text   Custom text that replaces the number (may be empty).
	 * @return string Safe HTML.
	 */
	private function pct_html( $value, $symbol, $text ) {
		if ( '' !== $text ) {
			return esc_html( $text );
		}
		return '<span class="ipb-num">' . esc_html( $value ) . '</span>' . esc_html( $symbol );
	}
}
