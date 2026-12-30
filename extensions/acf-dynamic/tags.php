<?php
/**
 * ACF / custom field dynamic tags. Loaded by extend-acf-dynamic.php once
 * Elementor's tag manager is ready (the classes extend Elementor classes).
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

/**
 * Shared controls and value reading.
 */
trait Imagint_ACF_Tag_Trait {

	/** ACF field types this tag offers in its picker. */
	abstract protected function acf_types();

	public function get_group() {
		return 'imagint-acf';
	}

	public function get_panel_template_setting_key() {
		return 'key';
	}

	public function is_settings_required() {
		return true;
	}

	/** Picker options grouped by ACF field group (empty when ACF is not active). */
	protected function field_groups() {
		$out = array(
			array(
				'label'   => __( 'Select', 'elementor-addon' ),
				'options' => array( '' => __( 'Select...', 'elementor-addon' ) ),
			),
		);

		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return $out;
		}

		$types = $this->acf_types();

		foreach ( (array) acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( $group );
			if ( empty( $fields ) ) {
				continue;
			}
			$options = array();
			foreach ( $fields as $field ) {
				if ( empty( $field['name'] ) || ! in_array( $field['type'], $types, true ) ) {
					continue;
				}
				$options[ $field['name'] ] = $field['label'] . ' (' . $field['name'] . ')';
			}
			if ( $options ) {
				$out[] = array(
					'label'   => $group['title'],
					'options' => $options,
				);
			}
		}

		return $out;
	}

	protected function register_controls() {
		$this->add_control(
			'key',
			array(
				'label'  => __( 'Field', 'elementor-addon' ),
				'type'   => Controls_Manager::SELECT,
				'groups' => $this->field_groups(),
			)
		);

		$this->add_control(
			'custom_key',
			array(
				'label'       => __( 'Or field name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Type the ACF field name (or a custom field key) when it is not in the list, e.g. a sub field or an options page field. It wins over the list.', 'elementor-addon' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Read from', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'Current post (the loop post in a Loop Item)', 'elementor-addon' ),
					'post_id' => __( 'A specific post (by ID)', 'elementor-addon' ),
					'option'  => __( 'ACF options page', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'source_post',
			array(
				'label'     => __( 'Post ID', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source' => 'post_id' ),
			)
		);

		$this->register_extra_controls();
	}

	protected function register_extra_controls() {}

	/* ------------------------------------------------------------
	 * Reading the value
	 * ---------------------------------------------------------- */

	/** The post the tag reads from. */
	protected function context_post() {
		$post = get_post();
		if ( $post && in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true ) ) {
			return class_exists( 'Imagint_Theme_Builder' ) ? Imagint_Theme_Builder::preview_post_for( $post ) : null;
		}
		return $post ? $post : null;
	}

	protected function raw_value() {
		$s    = $this->get_settings();
		$name = ! empty( $s['custom_key'] ) ? trim( $s['custom_key'] ) : ( isset( $s['key'] ) ? trim( $s['key'] ) : '' );
		if ( '' === $name ) {
			return null;
		}

		$source = isset( $s['source'] ) ? $s['source'] : 'current';

		if ( 'option' === $source ) {
			return function_exists( 'get_field' ) ? get_field( $name, 'option' ) : get_option( $name );
		}

		if ( 'post_id' === $source && ! empty( $s['source_post'] ) ) {
			$id = absint( $s['source_post'] );
		} else {
			$post = $this->context_post();
			if ( ! $post ) {
				return null;
			}
			$id = $post->ID;
		}

		return function_exists( 'get_field' ) ? get_field( $name, $id ) : get_post_meta( $id, $name, true );
	}

	/* ------------------------------------------------------------
	 * Converting the value
	 * ---------------------------------------------------------- */

	protected function to_text( $v ) {
		if ( null === $v || false === $v || '' === $v ) {
			return '';
		}
		if ( true === $v ) {
			return __( 'Yes', 'elementor-addon' );
		}
		if ( is_scalar( $v ) ) {
			return (string) $v;
		}
		if ( $v instanceof WP_Post ) {
			return get_the_title( $v );
		}
		if ( $v instanceof WP_Term ) {
			return $v->name;
		}
		if ( $v instanceof WP_User ) {
			return $v->display_name;
		}
		if ( is_array( $v ) ) {
			if ( isset( $v['label'], $v['value'] ) && is_scalar( $v['label'] ) ) {
				return (string) $v['label'];            // select / radio, "array" return format
			}
			if ( isset( $v['title'], $v['url'] ) ) {
				return (string) $v['title'];            // link field
			}
			if ( isset( $v['url'] ) && is_scalar( $v['url'] ) ) {
				return (string) $v['url'];              // image / file field
			}
			$parts = array();
			foreach ( $v as $item ) {
				$t = $this->to_text( $item );
				if ( '' !== $t ) {
					$parts[] = $t;
				}
			}
			return implode( ', ', $parts );
		}
		return '';
	}

	protected function to_url( $v ) {
		if ( is_array( $v ) ) {
			if ( isset( $v['url'] ) && is_scalar( $v['url'] ) ) {
				return (string) $v['url'];
			}
			$first = reset( $v );
			return false === $first ? '' : $this->to_url( $first );
		}
		if ( $v instanceof WP_Post ) {
			return (string) get_permalink( $v );
		}
		if ( $v instanceof WP_Term ) {
			$link = get_term_link( $v );
			return is_wp_error( $link ) ? '' : (string) $link;
		}
		if ( is_numeric( $v ) && (int) $v > 0 ) {
			$id = (int) $v;
			if ( 'attachment' === get_post_type( $id ) ) {
				return (string) wp_get_attachment_url( $id );
			}
			return get_post( $id ) ? (string) get_permalink( $id ) : '';
		}
		if ( is_string( $v ) ) {
			$v = trim( $v );
			return is_email( $v ) ? 'mailto:' . $v : $v;
		}
		return '';
	}

	/** Attachment ID of an image / file value, 0 when it is only a URL. */
	protected function to_attachment_id( $v ) {
		if ( is_array( $v ) ) {
			if ( isset( $v['ID'] ) ) {
				return (int) $v['ID'];
			}
			if ( isset( $v['id'] ) ) {
				return (int) $v['id'];
			}
			return 0;
		}
		return is_numeric( $v ) ? (int) $v : 0;
	}
}

/* ----------------------------------------------------------------
 * Text
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_Text extends Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-text';
	}

	public function get_title() {
		return __( 'ACF Field (text)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY, Tags_Module::POST_META_CATEGORY );
	}

	protected function acf_types() {
		return array( 'text', 'textarea', 'number', 'range', 'email', 'url', 'select', 'radio', 'checkbox', 'button_group', 'true_false', 'wysiwyg', 'date_picker', 'date_time_picker', 'time_picker', 'oembed', 'link', 'page_link', 'post_object', 'relationship', 'taxonomy', 'user', 'color_picker' );
	}

	public function render() {
		echo wp_kses_post( $this->to_text( $this->raw_value() ) );
	}
}

/* ----------------------------------------------------------------
 * URL (links, buttons, "link to" controls)
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_URL extends Data_Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-url';
	}

	public function get_title() {
		return __( 'ACF Field (URL)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function acf_types() {
		return array( 'url', 'email', 'link', 'page_link', 'file', 'image', 'post_object', 'text' );
	}

	protected function get_value( array $options = array() ) {
		return $this->to_url( $this->raw_value() );
	}
}

/* ----------------------------------------------------------------
 * Image
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_Image extends Data_Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-image';
	}

	public function get_title() {
		return __( 'ACF Field (image)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::IMAGE_CATEGORY );
	}

	protected function acf_types() {
		return array( 'image', 'file', 'url', 'text' );
	}

	protected function register_extra_controls() {
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Fallback image', 'elementor-addon' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	protected function get_value( array $options = array() ) {
		$raw = $this->raw_value();
		$id  = $this->to_attachment_id( $raw );
		$url = $this->to_url( $raw );

		if ( $id && '' === $url ) {
			$url = (string) wp_get_attachment_url( $id );
		}

		if ( '' !== $url ) {
			return array(
				'id'  => $id,
				'url' => $url,
			);
		}

		$s = $this->get_settings();
		return ! empty( $s['fallback']['url'] ) ? $s['fallback'] : array();
	}
}

/* ----------------------------------------------------------------
 * Gallery
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_Gallery extends Data_Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-gallery';
	}

	public function get_title() {
		return __( 'ACF Field (gallery)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::GALLERY_CATEGORY );
	}

	protected function acf_types() {
		return array( 'gallery' );
	}

	protected function get_value( array $options = array() ) {
		$raw   = $this->raw_value();
		$value = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				$id = $this->to_attachment_id( $item );
				if ( $id ) {
					$value[] = array( 'id' => $id );
				}
			}
		}

		return $value;
	}
}

/* ----------------------------------------------------------------
 * Number
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_Number extends Data_Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-number';
	}

	public function get_title() {
		return __( 'ACF Field (number)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY );
	}

	protected function acf_types() {
		return array( 'number', 'range', 'text' );
	}

	protected function get_value( array $options = array() ) {
		$raw = $this->raw_value();
		if ( is_string( $raw ) ) {
			$raw = str_replace( ',', '', trim( $raw ) );
		}
		return is_numeric( $raw ) ? $raw + 0 : '';
	}
}

/* ----------------------------------------------------------------
 * Color
 * -------------------------------------------------------------- */
class Imagint_ACF_Tag_Color extends Data_Tag {
	use Imagint_ACF_Tag_Trait;

	public function get_name() {
		return 'imagint-acf-color';
	}

	public function get_title() {
		return __( 'ACF Field (color)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::COLOR_CATEGORY );
	}

	protected function acf_types() {
		return array( 'color_picker', 'text' );
	}

	protected function get_value( array $options = array() ) {
		$raw = $this->raw_value();
		return is_string( $raw ) ? sanitize_text_field( $raw ) : '';
	}
}

/** Classes the extension registers. */
function imagint_acf_tag_classes() {
	return array(
		'Imagint_ACF_Tag_Text',
		'Imagint_ACF_Tag_URL',
		'Imagint_ACF_Tag_Image',
		'Imagint_ACF_Tag_Gallery',
		'Imagint_ACF_Tag_Number',
		'Imagint_ACF_Tag_Color',
	);
}
