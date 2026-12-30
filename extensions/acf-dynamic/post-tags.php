<?php
/**
 * Built-in post / site dynamic tags (Post URL, Post Title, Featured Image...).
 * Loaded by extend-acf-dynamic.php once Elementor's tag manager is ready.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Post_Tag_Trait {

	public function get_group() {
		return 'imagint-post';
	}

	/** The current post; in a template (editor) the preview post. */
	protected function context_post() {
		$post = get_post();
		if ( $post && in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true ) ) {
			return class_exists( 'Imagint_Theme_Builder' ) ? Imagint_Theme_Builder::preview_post_for( $post ) : null;
		}
		return $post ? $post : null;
	}
}

/* ---------------- URL tags ---------------- */

class Imagint_Post_Tag_URL extends Data_Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-url';
	}

	public function get_title() {
		return __( 'Post URL', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$post = $this->context_post();
		return $post ? (string) get_permalink( $post ) : '';
	}
}

class Imagint_Post_Tag_Author_URL extends Data_Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-author-url';
	}

	public function get_title() {
		return __( 'Author Posts URL', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$post = $this->context_post();
		return $post ? (string) get_author_posts_url( (int) $post->post_author ) : '';
	}
}

class Imagint_Post_Tag_Image_URL extends Data_Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-image-url';
	}

	public function get_title() {
		return __( 'Featured Image URL', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$post = $this->context_post();
		$url  = $post ? get_the_post_thumbnail_url( $post, 'full' ) : '';
		return $url ? (string) $url : '';
	}
}

class Imagint_Post_Tag_Site_URL extends Data_Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-site-url';
	}

	public function get_title() {
		return __( 'Site URL', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		return home_url( '/' );
	}
}

/* ---------------- Image ---------------- */

class Imagint_Post_Tag_Image extends Data_Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-image';
	}

	public function get_title() {
		return __( 'Featured Image', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::IMAGE_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Fallback image', 'elementor-addon' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	protected function get_value( array $options = array() ) {
		$post = $this->context_post();
		$id   = $post ? (int) get_post_thumbnail_id( $post ) : 0;
		$url  = $id ? wp_get_attachment_url( $id ) : '';

		if ( $url ) {
			return array(
				'id'  => $id,
				'url' => $url,
			);
		}

		$s = $this->get_settings();
		return ! empty( $s['fallback']['url'] ) ? $s['fallback'] : array();
	}
}

/* ---------------- Text tags ---------------- */

class Imagint_Post_Tag_Title extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-title';
	}

	public function get_title() {
		return __( 'Post Title', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$post = $this->context_post();
		if ( $post ) {
			echo wp_kses_post( get_the_title( $post ) );
		}
	}
}

class Imagint_Post_Tag_Excerpt extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-excerpt';
	}

	public function get_title() {
		return __( 'Post Excerpt', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$post = $this->context_post();
		if ( $post ) {
			echo wp_kses_post( get_the_excerpt( $post ) );
		}
	}
}

class Imagint_Post_Tag_Date extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-date';
	}

	public function get_title() {
		return __( 'Post Date', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'which',
			array(
				'label'   => __( 'Date', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'published',
				'options' => array(
					'published' => __( 'Published', 'elementor-addon' ),
					'modified'  => __( 'Last modified', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => __( 'Site default', 'elementor-addon' ),
					'human'   => __( 'Time ago (3 days ago)', 'elementor-addon' ),
					'custom'  => __( 'Custom', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'custom_format',
			array(
				'label'       => __( 'Custom format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'j F Y',
				'description' => __( 'PHP date format, e.g. j F Y or d/m/Y.', 'elementor-addon' ),
				'condition'   => array( 'format' => 'custom' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	public function render() {
		$post = $this->context_post();
		if ( ! $post ) {
			return;
		}

		$s        = $this->get_settings();
		$modified = isset( $s['which'] ) && 'modified' === $s['which'];
		$format   = isset( $s['format'] ) ? $s['format'] : 'default';

		if ( 'human' === $format ) {
			$time = $modified ? get_post_modified_time( 'U', false, $post ) : get_post_time( 'U', false, $post );
			/* translators: %s: time difference, e.g. "3 days" */
			echo esc_html( sprintf( __( '%s ago', 'elementor-addon' ), human_time_diff( (int) $time, time() ) ) );
			return;
		}

		$fmt = 'custom' === $format && ! empty( $s['custom_format'] ) ? $s['custom_format'] : '';
		echo esc_html( $modified ? get_the_modified_date( $fmt, $post ) : get_the_date( $fmt, $post ) );
	}
}

class Imagint_Post_Tag_Author extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-author';
	}

	public function get_title() {
		return __( 'Author Name', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$post = $this->context_post();
		if ( $post ) {
			echo esc_html( get_the_author_meta( 'display_name', (int) $post->post_author ) );
		}
	}
}

class Imagint_Post_Tag_Terms extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-post-terms';
	}

	public function get_title() {
		return __( 'Post Terms', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_controls() {
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'post_format' !== $slug ) {
				$taxonomies[ $slug ] = $obj->labels->name;
			}
		}

		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => isset( $taxonomies['category'] ) ? 'category' : key( $taxonomies ),
				'options' => $taxonomies,
			)
		);

		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
				'ai'      => array( 'active' => false ),
			)
		);
	}

	public function render() {
		$post = $this->context_post();
		$s    = $this->get_settings();
		$tax  = ! empty( $s['taxonomy'] ) ? $s['taxonomy'] : '';
		if ( ! $post || ! $tax || ! taxonomy_exists( $tax ) ) {
			return;
		}

		$terms = get_the_terms( $post, $tax );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}

		$sep = isset( $s['separator'] ) ? $s['separator'] : ', ';
		echo esc_html( implode( $sep, wp_list_pluck( $terms, 'name' ) ) );
	}
}

class Imagint_Post_Tag_Site_Title extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-site-title';
	}

	public function get_title() {
		return __( 'Site Title', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		echo esc_html( get_bloginfo( 'name' ) );
	}
}

class Imagint_Post_Tag_Today extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-today';
	}

	public function get_title() {
		return __( 'Current Date', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'custom_format',
			array(
				'label'       => __( 'Format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'j F Y',
				'description' => __( 'PHP date format, e.g. j F Y or d/m/Y.', 'elementor-addon' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	public function render() {
		$s   = $this->get_settings();
		$fmt = ! empty( $s['custom_format'] ) ? $s['custom_format'] : get_option( 'date_format' );
		echo esc_html( wp_date( $fmt ) );
	}
}

class Imagint_Post_Tag_Search_Query extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-search-query';
	}

	public function get_title() {
		return __( 'Search Query', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		if ( is_search() ) {
			echo esc_html( get_search_query( false ) );
			return;
		}
		// Only while a template is designed: show a sample so the heading is not empty.
		$post = get_post();
		if ( $post && in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true ) ) {
			esc_html_e( 'your search', 'elementor-addon' );
		}
	}
}

class Imagint_Post_Tag_Search_Count extends Tag {
	use Imagint_Post_Tag_Trait;

	public function get_name() {
		return 'imagint-search-count';
	}

	public function get_title() {
		return __( 'Search Results Count', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		global $wp_query;
		if ( is_search() && $wp_query ) {
			echo esc_html( number_format_i18n( (int) $wp_query->found_posts ) );
			return;
		}
		$post = get_post();
		if ( $post && in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true ) ) {
			echo esc_html( number_format_i18n( 12 ) );
		}
	}
}

/** Classes the extension registers. */
function imagint_post_tag_classes() {
	return array(
		'Imagint_Post_Tag_URL',
		'Imagint_Post_Tag_Author_URL',
		'Imagint_Post_Tag_Image_URL',
		'Imagint_Post_Tag_Site_URL',
		'Imagint_Post_Tag_Image',
		'Imagint_Post_Tag_Title',
		'Imagint_Post_Tag_Excerpt',
		'Imagint_Post_Tag_Date',
		'Imagint_Post_Tag_Author',
		'Imagint_Post_Tag_Terms',
		'Imagint_Post_Tag_Site_Title',
		'Imagint_Post_Tag_Today',
		'Imagint_Post_Tag_Search_Query',
		'Imagint_Post_Tag_Search_Count',
	);
}
