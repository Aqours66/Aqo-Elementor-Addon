<?php
/**
 * Audio Player Widget
 *
 * One track or a playlist (podcasts, music samples, voice notes) with its own
 * controls. PHP prints a normal <audio controls>, so the sound still plays
 * without JavaScript; assets/audio-player/audio-player.js then swaps in the
 * styled controls.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Audio_Player_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_audio_player';
	}

	public function get_title() {
		return __( 'Audio Player', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-play';
	}

	public function get_keywords() {
		return array( 'audio', 'player', 'mp3', 'podcast', 'music', 'sound', 'playlist', 'voice' );
	}

	public function get_script_depends(): array {
		return array( 'audio-player-script' );
	}

	public function get_style_depends(): array {
		return array( 'audio-player-style' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_tracks', array( 'label' => __( 'Tracks', 'elementor-addon' ) ) );

		$r = new Repeater();
		$r->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'file',
				'options' => array(
					'file' => __( 'Media Library', 'elementor-addon' ),
					'url'  => __( 'Link (URL or custom field)', 'elementor-addon' ),
				),
			)
		);
		$r->add_control(
			'file',
			array(
				'label'       => __( 'Audio File', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'audio' ),
				'condition'   => array( 'source' => 'file' ),
			)
		);
		$r->add_control(
			'url',
			array(
				'label'         => __( 'Audio Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'options'       => false,
				'label_block'   => true,
				'placeholder'   => 'https://example.com/episode.mp3',
				'dynamic'       => array( 'active' => true ),
				'condition'     => array( 'source' => 'url' ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'artist',
			array(
				'label'       => __( 'Artist / Subtitle', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'cover',
			array(
				'label'   => __( 'Cover Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'tracks',
			array(
				'label'       => __( 'Tracks', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array( 'title' => __( 'Track title', 'elementor-addon' ) ) ),
				'title_field' => '{{{ title }}}',
				'description' => __( 'Add two or more tracks to get a playlist.', 'elementor-addon' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_player', array( 'label' => __( 'Player', 'elementor-addon' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Layout', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'row',
				'options'      => array(
					'row'     => __( 'Cover beside controls', 'elementor-addon' ),
					'stack'   => __( 'Cover on top', 'elementor-addon' ),
					'minimal' => __( 'Minimal (no cover)', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-ap-layout-',
				'render_type'  => 'template',
			)
		);
		$this->add_control(
			'progress_style',
			array(
				'label'       => __( 'Progress Style', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'bar',
				'options'     => array(
					'bar'  => __( 'Bar', 'elementor-addon' ),
					'wave' => __( 'Waveform', 'elementor-addon' ),
				),
				'description' => __( 'The waveform is read from the audio file. Files over 15 MB, or on another site that does not allow access, keep the normal bar.', 'elementor-addon' ),
				'render_type' => 'template',
			)
		);
		$this->add_responsive_control(
			'wave_height',
			array(
				'label'     => __( 'Waveform Height', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 24, 'max' => 160 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-ap' => '--ap-wave: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'progress_style' => 'wave' ),
			)
		);
		$toggles = array(
			'show_skip'     => array( __( 'Skip Back / Forward Buttons', 'elementor-addon' ), 'yes' ),
			'show_speed'    => array( __( 'Playback Speed Button', 'elementor-addon' ), 'yes' ),
			'show_volume'   => array( __( 'Volume', 'elementor-addon' ), 'yes' ),
			'show_download' => array( __( 'Download Link', 'elementor-addon' ), '' ),
			'loop'          => array( __( 'Repeat', 'elementor-addon' ), '' ),
			'autonext'      => array( __( 'Play the Next Track Automatically', 'elementor-addon' ), 'yes' ),
		);
		foreach ( $toggles as $key => $info ) {
			$this->add_control(
				$key,
				array(
					'label'        => $info[0],
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => $info[1],
				)
			);
		}
		$this->add_control(
			'skip_seconds',
			array(
				'label'     => __( 'Skip Seconds', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 15,
				'min'       => 5,
				'max'       => 60,
				'condition' => array( 'show_skip' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'style_box', array( 'label' => __( 'Box', 'elementor-addon' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$colors = array(
			'accent'   => array( __( 'Accent Color', 'elementor-addon' ), '--ap-accent' ),
			'on_accent' => array( __( 'Icon Color on Accent', 'elementor-addon' ), '--ap-on-accent' ),
			'bg'       => array( __( 'Background', 'elementor-addon' ), '--ap-bg' ),
			'text'     => array( __( 'Text Color', 'elementor-addon' ), '--ap-text' ),
		);
		foreach ( $colors as $key => $info ) {
			$this->add_control(
				'color_' . $key,
				array(
					'label'     => $info[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-ap' => $info[1] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-ap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'box_border', 'selector' => '{{WRAPPER}} .imagint-ap' ) );
		$this->add_control(
			'box_radius',
			array(
				'label'     => __( 'Corner Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-ap' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'box_shadow', 'selector' => '{{WRAPPER}} .imagint-ap' ) );
		$this->add_responsive_control(
			'cover_size',
			array(
				'label'     => __( 'Cover Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 48, 'max' => 320 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-ap' => '--ap-cover: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'layout!' => 'minimal' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'label' => __( 'Title Typography', 'elementor-addon' ), 'selector' => '{{WRAPPER}} .imagint-ap__title' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'artist_typo', 'label' => __( 'Subtitle Typography', 'elementor-addon' ), 'selector' => '{{WRAPPER}} .imagint-ap__artist' ) );
		$this->end_controls_section();
	}

	private function icon( $name ) {
		$paths = array(
			'play'  => '<path d="M8 5v14l11-7z"/>',
			'pause' => '<path d="M7 5h4v14H7zM13 5h4v14h-4z"/>',
			'back'  => '<path d="M11 6v12l-8.5-6zM21 6v12l-8.5-6z"/>',
			'fwd'   => '<path d="M3 6v12l8.5-6zM13 6v12l8.5-6z"/>',
			'vol'   => '<path d="M4 9v6h4l5 5V4L8 9zM15.5 8.5a5 5 0 010 7z"/>',
		);
		return '<svg class="imagint-ap__icon imagint-ap__icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$tracks = array();

		foreach ( (array) $s['tracks'] as $item ) {
			$src = 'url' === $item['source']
				? ( isset( $item['url']['url'] ) ? $item['url']['url'] : '' )
				: ( isset( $item['file']['url'] ) ? $item['file']['url'] : '' );
			$src = esc_url_raw( trim( (string) $src ) );
			if ( '' === $src ) {
				continue;
			}
			$title = trim( (string) $item['title'] );
			if ( '' === $title ) {
				$title = urldecode( pathinfo( (string) wp_parse_url( $src, PHP_URL_PATH ), PATHINFO_FILENAME ) );
			}
			$tracks[] = array(
				'src'    => $src,
				'title'  => $title,
				'artist' => trim( (string) $item['artist'] ),
				'cover'  => ! empty( $item['cover']['url'] ) ? esc_url_raw( $item['cover']['url'] ) : '',
			);
		}

		if ( empty( $tracks ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="imagint-ap-empty">' . esc_html__( 'Audio Player: choose an audio file or paste a link.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$first = $tracks[0];
		$cover = 'minimal' !== $s['layout'];
		$skip  = max( 5, min( 60, (int) $s['skip_seconds'] ? (int) $s['skip_seconds'] : 15 ) );
		$many  = count( $tracks ) > 1;
		?>
		<div class="imagint-ap" data-skip="<?php echo esc_attr( $skip ); ?>"
			data-loop="<?php echo 'yes' === $s['loop'] ? '1' : ''; ?>"
			data-wave="<?php echo isset( $s['progress_style'] ) && 'wave' === $s['progress_style'] ? '1' : ''; ?>"
			data-autonext="<?php echo 'yes' === $s['autonext'] ? '1' : ''; ?>">
			<audio class="imagint-ap__audio" controls preload="metadata" src="<?php echo esc_url( $first['src'] ); ?>"></audio>
			<div class="imagint-ap__main">
				<?php if ( $cover ) : ?>
					<img class="imagint-ap__cover" src="<?php echo esc_url( $first['cover'] ); ?>" alt="" <?php echo '' === $first['cover'] ? 'hidden' : ''; ?>>
				<?php endif; ?>
				<div class="imagint-ap__body">
					<div class="imagint-ap__title"><?php echo esc_html( $first['title'] ); ?></div>
					<div class="imagint-ap__artist" <?php echo '' === $first['artist'] ? 'hidden' : ''; ?>><?php echo esc_html( $first['artist'] ); ?></div>
					<div class="imagint-ap__ui" hidden>
						<div class="imagint-ap__timeline">
							<span class="imagint-ap__time imagint-ap__current">0:00</span>
							<input class="imagint-ap__seek" type="range" min="0" max="1000" value="0" step="1" aria-label="<?php esc_attr_e( 'Seek', 'elementor-addon' ); ?>">
							<span class="imagint-ap__time imagint-ap__duration">--:--</span>
						</div>
						<div class="imagint-ap__controls">
							<?php if ( 'yes' === $s['show_skip'] ) : ?>
								<button type="button" class="imagint-ap__btn imagint-ap__back" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: seconds */ __( 'Back %d seconds', 'elementor-addon' ), $skip ) ); ?>"><?php echo $this->icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							<?php endif; ?>
							<button type="button" class="imagint-ap__btn imagint-ap__play" aria-label="<?php esc_attr_e( 'Play', 'elementor-addon' ); ?>" data-play="<?php esc_attr_e( 'Play', 'elementor-addon' ); ?>" data-pause="<?php esc_attr_e( 'Pause', 'elementor-addon' ); ?>"><?php echo $this->icon( 'play' ) . $this->icon( 'pause' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							<?php if ( 'yes' === $s['show_skip'] ) : ?>
								<button type="button" class="imagint-ap__btn imagint-ap__fwd" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: seconds */ __( 'Forward %d seconds', 'elementor-addon' ), $skip ) ); ?>"><?php echo $this->icon( 'fwd' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							<?php endif; ?>
							<?php if ( 'yes' === $s['show_speed'] ) : ?>
								<button type="button" class="imagint-ap__btn imagint-ap__speed" aria-label="<?php esc_attr_e( 'Playback speed', 'elementor-addon' ); ?>">1×</button>
							<?php endif; ?>
							<?php if ( 'yes' === $s['show_volume'] ) : ?>
								<span class="imagint-ap__volume">
									<button type="button" class="imagint-ap__btn imagint-ap__mute" aria-pressed="false" aria-label="<?php esc_attr_e( 'Mute', 'elementor-addon' ); ?>"><?php echo $this->icon( 'vol' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
									<input class="imagint-ap__level" type="range" min="0" max="1" value="1" step="0.05" aria-label="<?php esc_attr_e( 'Volume', 'elementor-addon' ); ?>">
								</span>
							<?php endif; ?>
							<?php if ( 'yes' === $s['show_download'] ) : ?>
								<a class="imagint-ap__download" href="<?php echo esc_url( $first['src'] ); ?>" download><?php esc_html_e( 'Download', 'elementor-addon' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
			<?php if ( $many ) : ?>
				<ol class="imagint-ap__list">
					<?php foreach ( $tracks as $i => $t ) : ?>
						<li>
							<button type="button" class="imagint-ap__track<?php echo 0 === $i ? ' is-active' : ''; ?>" <?php echo 0 === $i ? 'aria-current="true"' : ''; ?>
								data-src="<?php echo esc_url( $t['src'] ); ?>" data-title="<?php echo esc_attr( $t['title'] ); ?>"
								data-artist="<?php echo esc_attr( $t['artist'] ); ?>" data-cover="<?php echo esc_url( $t['cover'] ); ?>">
								<span><?php echo esc_html( $t['title'] ); ?></span>
								<small><?php echo esc_html( $t['artist'] ); ?></small>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
		<?php
	}
}
