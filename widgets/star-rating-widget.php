<?php
/**
 * Star Rating Widget
 *
 * A standalone rating that does not need WooCommerce: type a number (or use a dynamic tag such
 * as an ACF field) and it shows that many shapes filled, out of 3 to 10. The shapes are drawn
 * with a CSS mask, so any fraction is exact (4.3 fills 86% of five stars) and no icon font is
 * loaded. Four shapes (star, heart, circle, diamond), optional rating text such as "4.5 / 5"
 * and an optional caption such as "Based on 128 reviews".
 *
 * Pure CSS, no script. The wrapper is role="img" with a text label for screen readers.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Star_Rating_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_star_rating';
	}

	public function get_title() {
		return __( 'Star Rating', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-star';
	}

	public function get_keywords() {
		return array( 'star', 'stars', 'rating', 'review', 'reviews', 'score', 'testimonial', 'heart', 'rate' );
	}

	public function get_style_depends(): array {
		return array( 'star-rating-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Rating ---------------- */
		$this->start_controls_section(
			'section_rating',
			array(
				'label' => __( 'Rating', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'rating',
			array(
				'label'       => __( 'Rating', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 10,
				'step'        => 0.1,
				'default'     => 4.5,
				'description' => __( 'Decimals are fine, for example 4.3. A dynamic tag (such as a custom field) can fill this in.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'scale',
			array(
				'label'   => __( 'Out Of', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 3,
				'max'     => 10,
				'step'    => 1,
				'default' => 5,
			)
		);

		$this->add_control(
			'rounding',
			array(
				'label'   => __( 'Fill The Shapes', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'exact',
				'options' => array(
					'exact' => __( 'Exactly (4.3 fills 86%)', 'elementor-addon' ),
					'half'  => __( 'To the nearest half', 'elementor-addon' ),
					'whole' => __( 'To the nearest whole shape', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'star',
				'options' => array(
					'star'    => __( 'Star', 'elementor-addon' ),
					'heart'   => __( 'Heart', 'elementor-addon' ),
					'circle'  => __( 'Circle', 'elementor-addon' ),
					'diamond' => __( 'Diamond', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Text ---------------- */
		$this->start_controls_section(
			'section_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_text',
			array(
				'label'        => __( 'Show The Rating As Text', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'text_format',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '{rating} / {max}',
				'description' => __( '{rating} and {max} are replaced by the numbers, for example "Rated {rating} out of {max}".', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'text_position',
			array(
				'label'     => __( 'Text Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'after',
				'options'   => array(
					'after'  => __( 'After the shapes', 'elementor-addon' ),
					'before' => __( 'Before the shapes', 'elementor-addon' ),
					'below'  => __( 'Below the shapes', 'elementor-addon' ),
					'above'  => __( 'Above the shapes', 'elementor-addon' ),
				),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Based on 128 reviews', 'elementor-addon' ),
				'description' => __( 'Optional small text next to the rating.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Shapes ---------------- */
		$this->start_controls_section(
			'section_style_shapes',
			array(
				'label' => __( 'Shapes', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Start', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'End', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-sr' => 'justify-content: {{VALUE}}; --sr-ai: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 80 ),
					'em' => array( 'min' => 0.5, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array( '{{WRAPPER}} .imagint-sr' => '--sr-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Shapes', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 30 ),
					'em' => array( 'min' => 0, 'max' => 2, 'step' => 0.05 ),
				),
				'selectors'  => array( '{{WRAPPER}} .imagint-sr' => '--sr-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'color_on',
			array(
				'label'     => __( 'Filled Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-sr' => '--sr-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'color_off',
			array(
				'label'     => __( 'Empty Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-sr' => '--sr-off: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space To The Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-sr' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label'     => __( 'Rating Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-sr__text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typo',
				'selector' => '{{WRAPPER}} .imagint-sr__text',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Caption ---------------- */
		$this->start_controls_section(
			'section_style_caption',
			array(
				'label' => __( 'Caption', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-sr__caption' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typo',
				'selector' => '{{WRAPPER}} .imagint-sr__caption',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * A number for the text: no decimals for a whole number, one decimal otherwise (4, 4.5).
	 *
	 * @param float $n Number.
	 * @return string
	 */
	private static function format_number( $n ) {
		return number_format_i18n( $n, abs( $n - round( $n ) ) < 0.005 ? 0 : 1 );
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$max = isset( $s['scale'] ) && is_numeric( $s['scale'] ) ? max( 3, min( 10, (int) $s['scale'] ) ) : 5;

		$raw = isset( $s['rating'] ) && is_numeric( $s['rating'] ) ? (float) $s['rating'] : 0.0;
		$raw = max( 0.0, min( (float) $max, $raw ) );

		// What the shapes show can be rounded; the text keeps the number that was typed.
		$rounding = isset( $s['rounding'] ) ? $s['rounding'] : 'exact';
		$fill     = $raw;
		if ( 'half' === $rounding ) {
			$fill = round( $raw * 2 ) / 2;
		} elseif ( 'whole' === $rounding ) {
			$fill = round( $raw );
		}
		$fill = max( 0.0, min( (float) $max, $fill ) );
		$full = (int) floor( $fill );
		$frac = $full >= $max ? 0.0 : round( $fill - $full, 3 );

		$shape = isset( $s['shape'] ) && in_array( $s['shape'], array( 'star', 'heart', 'circle', 'diamond' ), true ) ? $s['shape'] : 'star';

		$show_text = isset( $s['show_text'] ) && 'yes' === $s['show_text'];
		$position  = isset( $s['text_position'] ) && in_array( $s['text_position'], array( 'after', 'before', 'below', 'above' ), true ) ? $s['text_position'] : 'after';
		$format    = isset( $s['text_format'] ) ? trim( (string) $s['text_format'] ) : '';
		$caption   = isset( $s['caption'] ) ? trim( (string) $s['caption'] ) : '';

		$rating_txt = self::format_number( $raw );
		$max_txt    = number_format_i18n( $max );

		$text = '';
		if ( $show_text && '' !== $format ) {
			$text = str_replace( array( '{rating}', '{max}' ), array( $rating_txt, $max_txt ), $format );
		}

		$classes = 'imagint-sr imagint-sr--' . $shape;
		if ( $show_text && ( 'below' === $position || 'above' === $position ) ) {
			$classes .= ' imagint-sr--col';
		}

		$label = sprintf(
			/* translators: 1: rating, 2: highest rating. */
			__( 'Rated %1$s out of %2$s', 'elementor-addon' ),
			$rating_txt,
			$max_txt
		);
		if ( '' !== $caption ) {
			$label .= ', ' . $caption;
		}

		$style = sprintf(
			'--sr-n:%1$d;--sr-full:%2$d;--sr-frac:%3$s;',
			$max,
			$full,
			number_format( $frac, 3, '.', '' )
		);

		$text_html    = '' !== $text ? '<span class="imagint-sr__text" aria-hidden="true">' . esc_html( $text ) . '</span>' : '';
		$caption_html = '' !== $caption ? '<span class="imagint-sr__caption" aria-hidden="true">' . esc_html( $caption ) . '</span>' : '';
		$stars_html   = '<span class="imagint-sr__stars" aria-hidden="true"><span class="imagint-sr__fill"></span></span>';

		echo '<div class="' . esc_attr( $classes ) . '" role="img" aria-label="' . esc_attr( $label ) . '" style="' . esc_attr( $style ) . '">';

		if ( 'before' === $position || 'above' === $position ) {
			echo $text_html . $stars_html . $caption_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		} else {
			echo $stars_html . $text_html . $caption_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}

		echo '</div>';
	}
}
