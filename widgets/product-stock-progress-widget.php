<?php
/**
 * WooCommerce Product Stock Progress Widget
 *
 * A progress bar for urgency and social proof: "42 sold, 18 left" with a bar that fills as the
 * product sells.
 *
 * Two ways to work out the bar:
 *  - Sold vs stock: sold = units sold so far, left = stock quantity (needs "Manage stock").
 *    The bar is sold / (sold + left).
 *  - Sold vs target: sold = units sold so far, the total is a number you type (for example the
 *    stock you had when a sale started). Works for products that do not manage stock.
 *
 * The text can use {sold}, {left}, {total} and {percent}. It can switch colour when only a few
 * are left, and it can stay hidden until a few have sold (nobody wants to see "1 sold").
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Stock_Progress_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_stock_progress';
	}

	public function get_title() {
		return __( 'WooCommerce Stock Progress Bar', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-progress-tracker';
	}

	public function get_keywords() {
		return array( 'product', 'stock', 'progress', 'bar', 'sold', 'units sold', 'urgency', 'left', 'woocommerce', 'shop' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_progress',
			array(
				'label' => __( 'Progress Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Bar Shows', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stock',
				'options' => array(
					'stock'  => __( 'Sold out of (sold + stock left)', 'elementor-addon' ),
					'target' => __( 'Sold out of a number I type', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => __( 'Total Units', 'elementor-addon' ),
				'description' => __( 'For example the stock you had when the sale started. The bar is units sold divided by this number.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 100,
				'condition'   => array( 'mode' => 'target' ),
			)
		);

		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'description' => __( 'You can use {sold}, {left}, {total} and {percent}.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '{sold} sold, {left} left', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'text_position',
			array(
				'label'     => __( 'Text Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'above',
				'options'   => array(
					'above' => __( 'Above the bar', 'elementor-addon' ),
					'below' => __( 'Below the bar', 'elementor-addon' ),
					'none'  => __( 'No text', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'sold_out_text',
			array(
				'label'       => __( 'Sold Out Text', 'elementor-addon' ),
				'description' => __( 'Shown instead of the text when nothing is left.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Sold out', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'min_sold',
			array(
				'label'       => __( 'Show Only After This Many Sold', 'elementor-addon' ),
				'description' => __( 'Hides the bar until at least this many units have sold. 0 always shows it.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'low_threshold',
			array(
				'label'       => __( 'Low Stock When This Many Are Left', 'elementor-addon' ),
				'description' => __( 'The bar and text switch to the "low" colour. 0 turns it off.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style_progress',
			array(
				'label' => __( 'Progress Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typo',
				'selector' => '{{WRAPPER}} .ipsp__text',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipsp__text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fill_color',
			array(
				'label'     => __( 'Bar Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipsp__fill' => 'background-color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'     => __( 'Track Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipsp__bar' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'low_color',
			array(
				'label'     => __( 'Low Stock Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ipsp--low .ipsp__fill' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .ipsp--low .ipsp__text' => 'color: {{VALUE}};',
				),
				'condition' => array( 'low_threshold!' => 0 ),
			)
		);

		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => __( 'Bar Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipsp__bar' => 'height: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);

		$this->add_responsive_control(
			'bar_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipsp__bar, {{WRAPPER}} .ipsp__fill' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Text And Bar', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipsp' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Stock left, or null when the product does not count its stock. A variable product that
	 * keeps stock on its variations adds them up (the first 50 are enough).
	 */
	private function units_left( $product ) {
		if ( $product->managing_stock() ) {
			return max( 0, (int) $product->get_stock_quantity() );
		}

		if ( $product->is_type( 'variable' ) ) {
			$sum = 0;
			$any = false;
			foreach ( array_slice( $product->get_children(), 0, 50 ) as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && $child->managing_stock() ) {
					$any  = true;
					$sum += max( 0, (int) $child->get_stock_quantity() );
				}
			}
			return $any ? $sum : null;
		}

		return null;
	}

	/**
	 * The numbers behind the bar.
	 *
	 * @return array|null array( sold, left, total, percent ), or null when they can not be worked out.
	 */
	public static function figures( $sold, $left, $mode, $target ) {
		$sold = max( 0, (int) $sold );

		if ( 'target' === $mode ) {
			$total = (int) $target;
			if ( $total < 1 ) {
				return null;
			}
			$left = max( 0, $total - $sold );
		} else {
			if ( null === $left ) {
				return null;
			}
			$left  = max( 0, (int) $left );
			$total = $sold + $left;
		}

		$percent = $total > 0 ? (int) min( 100, round( $sold / $total * 100 ) ) : 100;

		return array(
			'sold'    => $sold,
			'left'    => $left,
			'total'   => $total,
			'percent' => $percent,
		);
	}

	/** {sold} {left} {total} {percent} in a text. */
	public static function fill_text( $text, array $f ) {
		return strtr(
			(string) $text,
			array(
				'{sold}'    => number_format_i18n( $f['sold'] ),
				'{left}'    => number_format_i18n( $f['left'] ),
				'{total}'   => number_format_i18n( $f['total'] ),
				'{percent}' => number_format_i18n( $f['percent'] ),
			)
		);
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = $this->pd_product( $s );
		if ( ! $product ) {
			return;
		}

		$mode   = ( isset( $s['mode'] ) && 'target' === $s['mode'] ) ? 'target' : 'stock';
		$editor = Imagint_Product_Data::editing();

		$left = ( 'stock' === $mode ) ? $this->units_left( $product ) : null;
		$f    = self::figures( $product->get_total_sales(), $left, $mode, isset( $s['target'] ) ? $s['target'] : 0 );

		if ( ! $f ) {
			if ( $editor ) {
				$msg = ( 'target' === $mode )
					? __( 'Type the Total Units to see the bar.', 'elementor-addon' )
					: __( 'This product does not count its stock, so there is nothing to compare the sales with. Turn on "Manage stock" in the product, or choose "Sold out of a number I type".', 'elementor-addon' );
				echo Imagint_Product_Data::editor_notice( $msg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
			}
			return;
		}

		// Hidden until enough have sold. The editor still shows it so it can be styled.
		$min_sold = isset( $s['min_sold'] ) ? max( 0, (int) $s['min_sold'] ) : 0;
		if ( $f['sold'] < $min_sold && ! $editor ) {
			return;
		}

		$sold_out = ( 0 === $f['left'] ) || ( 'stock' === $mode && ! $product->is_in_stock() );
		if ( $sold_out ) {
			$f['percent'] = 100;
		}

		$low_at = isset( $s['low_threshold'] ) ? max( 0, (int) $s['low_threshold'] ) : 0;
		$low    = ! $sold_out && $low_at > 0 && $f['left'] <= $low_at;

		$template = isset( $s['text'] ) ? (string) $s['text'] : '';
		if ( $sold_out && ! empty( $s['sold_out_text'] ) ) {
			$template = (string) $s['sold_out_text'];
		}
		$text     = trim( self::fill_text( $template, $f ) );
		$position = isset( $s['text_position'] ) ? $s['text_position'] : 'above';

		$classes = array( 'ipsp' );
		if ( $low ) {
			$classes[] = 'ipsp--low';
		}
		if ( $sold_out ) {
			$classes[] = 'ipsp--out';
		}

		$label_html = ( '' !== $text && 'none' !== $position ) ? '<div class="ipsp__text">' . esc_html( $text ) . '</div>' : '';

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" style="--ipsp-w:' . (int) $f['percent'] . '%">';
		$html .= 'above' === $position ? $label_html : '';
		$html .= '<div class="ipsp__bar" role="progressbar" aria-label="' . esc_attr__( 'Units sold', 'elementor-addon' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $f['percent'] . '"'
			. ( '' !== $text ? ' aria-valuetext="' . esc_attr( $text ) . '"' : '' ) . '><span class="ipsp__fill"></span></div>';
		$html .= 'below' === $position ? $label_html : '';
		$html .= '</div>';

		$this->pd_print( 'stock-progress', $html );
	}
}
