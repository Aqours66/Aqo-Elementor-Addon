<?php
/**
 * Photo Album Stack Widget
 *
 * An album shown as a pile of photo prints. The cover photo sits on top and
 * blank sheets peek out from behind it, scattered at different angles. On hover
 * the pile tidies itself into a neat stack (or the other way round, see
 * "Hover Effect"). Clicking the album opens every image in the shared lightbox.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Photo_Album_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;
	use \Imagint_Lightbox_Support;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'gallery_images',
			'gallery'    => true,
			'fields'     => array(),
		);
	}

	public function get_name() {
		return 'imagint_photo_album';
	}

	public function get_title() {
		return __( 'Photo Album Stack', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-gallery-group';
	}

	public function get_keywords() {
		return array( 'album', 'photo', 'gallery', 'stack', 'pile', 'polaroid', 'images', 'hover', 'lightbox' );
	}

	public function get_style_depends(): array {
		return array( 'photo-album-style' );
	}

	public function get_script_depends(): array {
		return array( 'photo-album-script' );
	}

	/**
	 * How each sheet behind the cover is scattered (rotation, x and y factors),
	 * in the order the sheets are stacked. Multiplied by the Scatter controls.
	 */
	private static function sheet_factors() {
		return array(
			array( -1.0, -0.5, 0.4 ),
			array( 0.85, 0.6, 0.6 ),
			array( -0.45, 0.25, -0.5 ),
			array( 1.25, -0.9, 0.3 ),
			array( -1.45, 0.9, -0.3 ),
		);
	}

	protected function register_controls() {

		$this->register_dynamic_source_section( $this->get_dynamic_config() );

		/* ---------------- Content: Album ---------------- */
		$this->start_controls_section(
			'section_album',
			array(
				'label' => __( 'Album', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'gallery_images',
			array(
				'label'     => __( 'Images', 'elementor-addon' ),
				'type'      => Controls_Manager::GALLERY,
				'dynamic' => array( 'active' => true ),
				'condition' => array( 'dyn_source' => 'manual' ),
				'default'   => array(),
			)
		);

		$this->add_control(
			'gallery_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'The first image is the cover on top of the pile. All images open in the lightbox when the album is clicked.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'thumbnail',
				'default'   => 'large',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'album_title',
			array(
				'label'     => __( 'Album Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'My Album', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Photo Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'count_format',
			array(
				'label'       => __( 'Count Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '{count} photos', 'elementor-addon' ),
				'description' => __( '{count} is replaced by the number of images.', 'elementor-addon' ),
				'condition'   => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'enable_lightbox',
			array(
				'label'        => __( 'Open Images In Lightbox', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'album_link',
			array(
				'label'       => __( 'Album Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'enable_lightbox!' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Stack effect ---------------- */
		$this->start_controls_section(
			'section_stack',
			array(
				'label' => __( 'Stack Effect', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'hover_mode',
			array(
				'label'   => __( 'Hover Effect', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tidy',
				'options' => array(
					'tidy'    => __( 'Scattered pile → neat stack on hover', 'elementor-addon' ),
					'scatter' => __( 'Neat stack → scattered pile on hover', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'sheets',
			array(
				'label'   => __( 'Sheets Behind The Cover', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 5,
				'default' => 3,
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 500,
				'selectors' => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'toggle'    => false,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .pa-wrap' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Album ---------------- */
		$this->start_controls_section(
			'section_style_album',
			array(
				'label' => __( 'Album', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'album_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 120, 'max' => 900 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 340, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'photo_ratio',
			array(
				'label'     => __( 'Photo Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 3',
				'options'   => array(
					'4 / 3'  => __( 'Landscape 4:3', 'elementor-addon' ),
					'3 / 2'  => __( 'Landscape 3:2', 'elementor-addon' ),
					'16 / 9' => __( 'Wide 16:9', 'elementor-addon' ),
					'1 / 1'  => __( 'Square 1:1', 'elementor-addon' ),
					'3 / 4'  => __( 'Portrait 3:4', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'frame_size',
			array(
				'label'      => __( 'White Frame Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-frame: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'paper_color',
			array(
				'label'     => __( 'Frame & Sheet Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-paper: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 6, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'photo_radius',
			array(
				'label'      => __( 'Photo Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-photo-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'label'    => __( 'Cover Shadow', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .pa-card',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'sheet_shadow',
				'label'    => __( 'Sheet Shadow', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .pa-sheet',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Pile ---------------- */
		$this->start_controls_section(
			'section_style_pile',
			array(
				'label' => __( 'Scatter & Stack', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'scatter_angle',
			array(
				'label'      => __( 'Scatter Angle', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'deg' ),
				'range'      => array( 'deg' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'deg' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-angle: {{SIZE}}deg;',
				),
			)
		);

		$this->add_responsive_control(
			'scatter_spread',
			array(
				'label'      => __( 'Scatter Spread', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-spread: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tidy_offset',
			array(
				'label'      => __( 'Neat Stack Layer Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 2, 'max' => 24 ) ),
				'default'    => array( 'size' => 6, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-tidy: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'room',
			array(
				'label'       => __( 'Space Around Album', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'     => array( 'size' => 30, 'unit' => 'px' ),
				'description' => __( 'Room for the scattered sheets so they are not cut off.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .pa-wrap' => '--pa-room: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Caption ---------------- */
		$this->start_controls_section(
			'section_style_caption',
			array(
				'label' => __( 'Title & Count', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'caption_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'toggle'    => false,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .pa-caption' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'caption_gap',
			array(
				'label'       => __( 'Space Above', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'description' => __( 'Leave empty for automatic spacing that clears the scattered sheets.', 'elementor-addon' ),
				'selectors'  => array(
					'{{WRAPPER}} .pa-caption' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .pa-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .pa-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'count_typography',
				'label'     => __( 'Count Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .pa-count',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Count Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .pa-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls(
			array(
				'toggle'    => false,
				'condition' => array( 'enable_lightbox' => 'yes' ),
			)
		);
	}

	/**
	 * The lightbox follows this widget's own switch.
	 */
	protected function imagint_lightbox_enabled( $settings ) {
		return isset( $settings['enable_lightbox'] ) && 'yes' === $settings['enable_lightbox'];
	}

	/**
	 * The whole album is one item; the full image list is handed over as JSON.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item'      => '.pa-album',
			'itemsAttr' => 'data-lb-items',
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['gallery_images'] = $dynamic;
		}

		$images = ! empty( $settings['gallery_images'] ) && is_array( $settings['gallery_images'] ) ? array_values( $settings['gallery_images'] ) : array();

		if ( empty( $images ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="pa-empty">' . esc_html__( 'Add images in the panel to preview the Photo Album Stack.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$total = count( $images );
		$title = isset( $settings['album_title'] ) ? trim( (string) $settings['album_title'] ) : '';

		// Cover photo (first image) at the chosen size.
		$cover     = $images[0];
		$cover_id  = isset( $cover['id'] ) ? (int) $cover['id'] : 0;
		$cover_url = '';
		if ( $cover_id ) {
			$cover_url = Group_Control_Image_Size::get_attachment_image_src( $cover_id, 'thumbnail', $settings );
		}
		if ( ! $cover_url && ! empty( $cover['url'] ) ) {
			$cover_url = $cover['url'];
		}
		if ( ! $cover_url ) {
			$cover_url = \Elementor\Utils::get_placeholder_image_src();
		}
		$cover_alt = $this->get_image_alt( $cover );
		if ( '' === $cover_alt ) {
			$cover_alt = $title;
		}

		$lightbox = 'yes' === $settings['enable_lightbox'];
		$mode     = 'scatter' === $settings['hover_mode'] ? 'scatter' : 'tidy';

		$this->add_render_attribute( 'wrap', 'class', array( 'pa-wrap', 'pa-mode-' . $mode ) );

		if ( $lightbox ) {
			$slides = array();
			foreach ( $images as $image ) {
				if ( empty( $image['url'] ) ) {
					continue;
				}
				$alt      = $this->get_image_alt( $image );
				$slides[] = array(
					'src'     => $image['url'],
					'alt'     => $alt,
					'caption' => $alt,
				);
			}
			$this->add_render_attribute( 'wrap', 'data-lb-items', wp_json_encode( $slides ) );
		}

		// The album itself: a link when the lightbox is off and a link is set, otherwise a plain block.
		$tag = 'div';
		$this->add_render_attribute( 'album', 'class', 'pa-album' );
		if ( $lightbox ) {
			$this->add_render_attribute( 'album', 'data-lb-index', '0' );
			$label = '' !== $title ? $title : __( 'Photo album', 'elementor-addon' );
			$this->add_render_attribute( 'album', 'aria-label', sprintf( /* translators: 1: album title, 2: number of photos */ _n( '%1$s, %2$d photo. Open album.', '%1$s, %2$d photos. Open album.', $total, 'elementor-addon' ), $label, $total ) );
		} elseif ( ! empty( $settings['album_link']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( 'album', $settings['album_link'] );
		}

		$factors = self::sheet_factors();
		$sheets  = max( 0, min( 5, (int) $settings['sheets'] ) );

		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>

			<<?php echo esc_html( $tag ); ?> <?php $this->print_render_attribute_string( 'album' ); ?>>

				<?php
				for ( $i = 1; $i <= $sheets; $i++ ) {
					list( $k, $kx, $ky ) = $factors[ $i - 1 ];

					$scale = 1 - 0.015 * $i;
					$lift  = ( 1 - $scale ) * 50; // percent of the sheet's height, keeps its bottom edge on the stack.

					// Plain dot-decimal numbers, whatever the server locale is.
					$n = function ( $value ) {
						return rtrim( rtrim( number_format( (float) $value, 3, '.', '' ), '0' ), '.' );
					};

					// Scattered pose and neat-stack pose use the same transform functions so they animate smoothly.
					$scatter = 'translate(calc(var(--pa-spread) * ' . $n( $kx ) . '), calc(var(--pa-spread) * ' . $n( $ky ) . ')) rotate(calc(var(--pa-angle) * ' . $n( $k ) . ')) scale(1)';
					$tidy    = 'translate(0px, calc(var(--pa-tidy) * ' . (int) $i . ' + ' . $n( $lift ) . '%)) rotate(0deg) scale(' . $n( $scale ) . ')';

					echo '<span class="pa-sheet" aria-hidden="true" style="--pa-i:' . (int) $i . ';--pa-sc:' . esc_attr( $scatter ) . ';--pa-td:' . esc_attr( $tidy ) . ';"></span>';
				}
				?>

				<span class="pa-card">
					<img class="pa-photo" src="<?php echo esc_url( $cover_url ); ?>" alt="<?php echo esc_attr( $cover_alt ); ?>" loading="lazy" decoding="async">
				</span>

			</<?php echo esc_html( $tag ); ?>>

			<?php
			$show_count = 'yes' === $settings['show_count'];
			if ( '' !== $title || $show_count ) :
				?>
				<div class="pa-caption">
					<?php if ( '' !== $title ) : ?>
						<span class="pa-title"><?php echo esc_html( $title ); ?></span>
					<?php endif; ?>
					<?php if ( $show_count ) : ?>
						<span class="pa-count"><?php echo esc_html( str_replace( '{count}', (string) $total, (string) $settings['count_format'] ) ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

		</div>
		<?php
	}
}
