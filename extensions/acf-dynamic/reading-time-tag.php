<?php
/**
 * Reading Time dynamic tag (and the word counter behind it).
 * Loaded by extend-acf-dynamic.php after post-tags.php, because the tag uses
 * Imagint_Post_Tag_Trait from there.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts the words (and images) of a post and turns them into minutes.
 *
 * Posts built with Elementor keep their text in the _elementor_data meta, so
 * both that and post_content are read and the larger count wins (never added
 * together, because Elementor may also store a rendered copy in post_content).
 */
class Imagint_Reading_Time {

	/** @var array Per request cache: "id:modified" => array( words, images ). */
	private static $cache = array();

	/** Elementor setting keys that hold visible text. */
	private static $text_keys = array(
		'editor',
		'title',
		'description',
		'text',
		'content',
		'description_text',
		'title_text',
		'tab_title',
		'tab_content',
		'item_title',
		'item_description',
		'caption',
		'heading',
		'sub_heading',
		'sub_title',
		'testimonial_content',
		'alert_title',
		'alert_description',
	);

	/**
	 * Words and images of a post.
	 *
	 * @param int|WP_Post $post Post or ID.
	 * @return array array( 'words' => int, 'images' => int )
	 */
	public static function stats( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return array( 'words' => 0, 'images' => 0 );
		}

		$key = $post->ID . ':' . $post->post_modified_gmt;
		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}

		$content = (string) $post->post_content;
		$words   = self::count_words( $content );
		$images  = substr_count( strtolower( $content ), '<img' );

		if ( 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) {
			$data = get_post_meta( $post->ID, '_elementor_data', true );
			if ( is_string( $data ) && '' !== $data ) {
				$data = json_decode( $data, true );
			}
			if ( is_array( $data ) ) {
				$buffer       = array();
				$data_images  = 0;
				self::collect( $data, $buffer, $data_images );
				$words  = max( $words, self::count_words( implode( ' ', $buffer ) ) );
				$images = max( $images, $data_images );
			}
		}

		self::$cache[ $key ] = array(
			'words'  => (int) $words,
			'images' => (int) $images,
		);
		return self::$cache[ $key ];
	}

	/**
	 * Minutes to read.
	 *
	 * @param int    $words  Word count.
	 * @param int    $images Image count (only used when $images_on is true).
	 * @param int    $wpm    Words per minute.
	 * @param string $mode   'ceil' (round up) or 'round'.
	 * @param bool   $images_on Add a few seconds per image.
	 * @return int 0 when there is nothing to read, otherwise at least 1.
	 */
	public static function minutes( $words, $images, $wpm, $mode = 'ceil', $images_on = false ) {
		if ( $words < 1 && ( ! $images_on || $images < 1 ) ) {
			return 0;
		}

		$wpm     = max( 50, (int) $wpm );
		$seconds = ( $words / $wpm ) * 60;

		if ( $images_on ) {
			// 12 s for the first image, 11 s for the second ... never below 3 s.
			for ( $i = 0; $i < $images; $i++ ) {
				$seconds += max( 3, 12 - $i );
			}
		}

		$minutes = 'round' === $mode ? round( $seconds / 60 ) : ceil( $seconds / 60 );
		return max( 1, (int) $minutes );
	}

	/** Words in a piece of HTML. Chinese, Japanese and Korean text has no spaces, so every 2 such characters count as one word. */
	private static function count_words( $html ) {
		$html = preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', ' ', (string) $html );
		$text = preg_replace( '/<[^>]+>/', ' ', (string) $html ); // A space, so "</p><p>" does not glue two words together.
		$text = html_entity_decode( strip_shortcodes( (string) $text ), ENT_QUOTES, 'UTF-8' );
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return 0;
		}

		$cjk = 0;
		if ( preg_match( '/[\x{3400}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u', $text ) ) {
			$text = preg_replace_callback(
				'/[\x{3400}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u',
				function () use ( &$cjk ) {
					$cjk++;
					return ' ';
				},
				$text
			);
		}

		$parts = preg_split( '/\s+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
		$count = is_array( $parts ) ? count( $parts ) : 0;
		return $count + (int) ceil( $cjk / 2 );
	}

	/** Walks Elementor's saved data and gathers the visible text. */
	private static function collect( array $nodes, array &$buffer, &$images ) {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( isset( $node['widgetType'] ) && 'image' === $node['widgetType'] ) {
				$images++;
			}
			if ( ! empty( $node['settings'] ) && is_array( $node['settings'] ) ) {
				foreach ( $node['settings'] as $key => $value ) {
					self::collect_value( $key, $value, $buffer );
				}
			}
			if ( ! empty( $node['elements'] ) && is_array( $node['elements'] ) ) {
				self::collect( $node['elements'], $buffer, $images );
			}
		}
	}

	private static function collect_value( $key, $value, array &$buffer ) {
		// Settings such as __dynamic__ and __globals__ never hold readable text.
		if ( is_string( $key ) && 0 === strpos( $key, '_' ) ) {
			return;
		}
		if ( is_array( $value ) ) {
			// Repeater rows (tabs, accordion items ...) are arrays of settings.
			foreach ( $value as $child_key => $child ) {
				self::collect_value( $child_key, $child, $buffer );
			}
			return;
		}
		if ( is_string( $value ) && in_array( $key, self::$text_keys, true ) && ! is_numeric( $value ) && 0 !== strpos( $value, '[elementor-tag' ) ) {
			$buffer[] = $value;
		}
	}
}

/**
 * Dynamic tag: estimated reading time of the current post.
 *
 * Output: a sentence ("5 min read"), only the minutes (number) or only the word
 * count (number). The "Before / After / Fallback" fields in the tag's Advanced
 * settings still work on top of this.
 */
class Imagint_Reading_Time_Tag extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-reading-time';
	}

	public function get_title() {
		return __( 'Reading Time', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY, Tags_Module::NUMBER_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'output',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'formatted',
				'options' => array(
					'formatted' => __( 'Text (5 min read)', 'elementor-addon' ),
					'minutes'   => __( 'Minutes only (number)', 'elementor-addon' ),
					'words'     => __( 'Word count (number)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'format',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '{minutes} min read', 'elementor-addon' ),
				'description' => __( 'Use {minutes} and {words}.', 'elementor-addon' ),
				'condition'   => array( 'output' => 'formatted' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'wpm',
			array(
				'label'       => __( 'Words per minute', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 200,
				'min'         => 50,
				'max'         => 600,
				'description' => __( 'Average adult reading speed is 200 to 250.', 'elementor-addon' ),
				'condition'   => array( 'output!' => 'words' ),
			)
		);

		$this->add_control(
			'rounding',
			array(
				'label'     => __( 'Rounding', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ceil',
				'options'   => array(
					'ceil'  => __( 'Round up', 'elementor-addon' ),
					'round' => __( 'Nearest minute', 'elementor-addon' ),
				),
				'condition' => array( 'output!' => 'words' ),
			)
		);

		$this->add_control(
			'images',
			array(
				'label'       => __( 'Add time for images', 'elementor-addon' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'About 12 seconds for the first image, a little less for each one after.', 'elementor-addon' ),
				'condition'   => array( 'output!' => 'words' ),
			)
		);
	}

	public function render() {
		$post = $this->context_post();

		if ( $post ) {
			$stats = Imagint_Reading_Time::stats( $post );
		} else {
			// Editing a template with no preview post: show a sample so the tag is visible.
			$current = get_post();
			if ( ! $current || ! in_array( $current->post_type, array( 'elementor_library', 'imagint_template' ), true ) ) {
				return;
			}
			$stats = array( 'words' => 1000, 'images' => 0 );
		}

		$s      = $this->get_settings();
		$output = isset( $s['output'] ) ? $s['output'] : 'formatted';

		if ( 'words' === $output ) {
			if ( $stats['words'] > 0 ) {
				echo (int) $stats['words'];
			}
			return;
		}

		$minutes = Imagint_Reading_Time::minutes(
			$stats['words'],
			$stats['images'],
			isset( $s['wpm'] ) && '' !== $s['wpm'] ? (int) $s['wpm'] : 200,
			isset( $s['rounding'] ) ? $s['rounding'] : 'ceil',
			isset( $s['images'] ) && 'yes' === $s['images']
		);
		if ( $minutes < 1 ) {
			return; // Nothing to read: let the tag's Fallback show.
		}

		if ( 'minutes' === $output ) {
			echo (int) $minutes;
			return;
		}

		$format = ! empty( $s['format'] ) ? $s['format'] : __( '{minutes} min read', 'elementor-addon' );
		echo esc_html(
			str_replace(
				array( '{minutes}', '{words}' ),
				array( number_format_i18n( $minutes ), number_format_i18n( $stats['words'] ) ),
				$format
			)
		);
	}
}
