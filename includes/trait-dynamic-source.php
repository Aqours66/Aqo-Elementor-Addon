<?php
/**
 * Dynamic Source trait
 *
 * Lets a repeater-based widget take its items from WordPress posts or from an
 * ACF repeater / gallery field instead of the manual repeater. The widget keeps
 * its existing render code: it only swaps its items array for the one returned
 * by get_dynamic_items().
 *
 * Config array (returned by the widget's get_dynamic_config()):
 *
 *   'manual_key' => 'items'            Settings key of the manual repeater.
 *   'gallery'    => false              true = image-only widget (Gallery control).
 *   'fields'     => array(             Item keys the source can fill.
 *       'title' => array(
 *           'label' => 'Title',
 *           'type'  => 'text',         text | html | image | link
 *           'post'  => 'title',        title | excerpt | title_excerpt | date | image | link | term | ''
 *       ),
 *   ),
 *   'defaults'   => array(...)         Values for item keys the widget reads but the source can't fill.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Dynamic_Source {

	/* ------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------- */

	protected function register_dynamic_source_section( array $cfg ) {
		$gallery = ! empty( $cfg['gallery'] );
		$fields  = isset( $cfg['fields'] ) ? $cfg['fields'] : array();

		$this->start_controls_section(
			'imagint_dynamic_section',
			array(
				'label' => __( 'Content Source', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'dyn_source',
			array(
				'label'   => __( 'Items come from', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'manual' => __( 'Manual (add items below)', 'elementor-addon' ),
					'posts'  => $gallery ? __( 'WordPress posts (featured images)', 'elementor-addon' ) : __( 'WordPress posts', 'elementor-addon' ),
					'acf'    => $gallery ? __( 'ACF gallery field', 'elementor-addon' ) : __( 'ACF repeater field', 'elementor-addon' ),
				),
				'default' => 'manual',
			)
		);

		/* ---- Posts ---- */
		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'attachment' === $slug ) {
				continue;
			}
			$post_types[ $slug ] = $obj->labels->singular_name;
		}

		$this->add_control(
			'dyn_post_type',
			array(
				'label'     => __( 'Post Type', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $post_types,
				'default'   => 'post',
				'condition' => array( 'dyn_source' => 'posts' ),
			)
		);

		$this->add_control(
			'dyn_posts_per_page',
			array(
				'label'     => __( 'Number of Items', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 50,
				'default'   => 6,
				'condition' => array( 'dyn_source' => 'posts' ),
			)
		);

		$this->add_control(
			'dyn_orderby',
			array(
				'label'     => __( 'Order By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'date'       => __( 'Date', 'elementor-addon' ),
					'title'      => __( 'Title', 'elementor-addon' ),
					'menu_order' => __( 'Menu Order', 'elementor-addon' ),
					'rand'       => __( 'Random', 'elementor-addon' ),
				),
				'default'   => 'date',
				'condition' => array( 'dyn_source' => 'posts' ),
			)
		);

		$this->add_control(
			'dyn_order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'DESC' => __( 'Descending', 'elementor-addon' ),
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
				),
				'default'   => 'DESC',
				'condition' => array( 'dyn_source' => 'posts' ),
			)
		);

		$this->add_control(
			'dyn_terms',
			array(
				'label'       => __( 'Only These Category/Tag Slugs', 'elementor-addon' ),
				'description' => __( 'Comma separated slugs. Leave empty for all. Matches categories and tags.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'dyn_source' => 'posts' ),
			)
		);

		if ( ! $gallery && isset( $fields['date'] ) ) {
			$this->add_control(
				'dyn_date_format',
				array(
					'label'       => __( 'Date Format', 'elementor-addon' ),
					'description' => __( 'PHP date format, e.g. Y or F j, Y.', 'elementor-addon' ),
					'type'        => Controls_Manager::TEXT,
					'default'     => 'Y',
					'condition'   => array( 'dyn_source' => 'posts' ),
				)
			);
		}

		/* ---- ACF ---- */
		$this->add_control(
			'dyn_acf_notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => function_exists( 'get_field' )
					? __( 'Enter the ACF field name (not the label).', 'elementor-addon' )
					: __( 'Advanced Custom Fields is not active, so no items will be shown.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'dyn_source' => 'acf' ),
			)
		);

		$catalog = $this->dyn_acf_catalog();
		$pick    = $gallery ? $catalog['gallery'] : $catalog['repeater'];

		if ( $pick ) {
			$this->add_control(
				'dyn_acf_pick',
				array(
					'label'       => $gallery ? __( 'Gallery Field', 'elementor-addon' ) : __( 'Repeater Field', 'elementor-addon' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => array( '' => __( '— Select —', 'elementor-addon' ) ) + $pick,
					'default'     => '',
					'label_block' => true,
					'condition'   => array( 'dyn_source' => 'acf' ),
				)
			);
		}

		$this->add_control(
			'dyn_acf_field',
			array(
				'label'       => $pick
					? ( $gallery ? __( '…or type the gallery field name', 'elementor-addon' ) : __( '…or type the repeater field name', 'elementor-addon' ) )
					: ( $gallery ? __( 'Gallery Field Name', 'elementor-addon' ) : __( 'Repeater Field Name', 'elementor-addon' ) ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'my_field',
				'condition'   => array( 'dyn_source' => 'acf' ),
			)
		);

		$this->add_control(
			'dyn_acf_post_id',
			array(
				'label'       => __( 'Read Field From Post ID', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the current post, or enter "option" for an options page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'dyn_source' => 'acf' ),
			)
		);

		if ( ! $gallery ) {
			foreach ( $fields as $key => $field ) {
				$sub_pick = $this->dyn_acf_sub_options( $catalog, $field['type'] );

				if ( $sub_pick ) {
					$this->add_control(
						'dyn_acf_pick_sub_' . $key,
						array(
							/* translators: %s: item field label */
							'label'       => sprintf( __( 'Sub-field: %s', 'elementor-addon' ), $field['label'] ),
							'type'        => Controls_Manager::SELECT,
							'options'     => array( '' => __( '— Skip —', 'elementor-addon' ) ) + $sub_pick,
							'default'     => '',
							'label_block' => true,
							'condition'   => array( 'dyn_source' => 'acf' ),
						)
					);
				}

				$this->add_control(
					'dyn_acf_sub_' . $key,
					array(
						/* translators: %s: item field label */
						'label'       => $sub_pick
							? sprintf( __( '…or type sub-field name: %s', 'elementor-addon' ), $field['label'] )
							: sprintf( __( 'Sub-field: %s', 'elementor-addon' ), $field['label'] ),
						'type'        => Controls_Manager::TEXT,
						'placeholder' => __( 'Leave empty to skip', 'elementor-addon' ),
						'condition'   => array( 'dyn_source' => 'acf' ),
					)
				);
			}
		}

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Resolving items
	 * ---------------------------------------------------------- */

	/**
	 * @return array|null Items in the widget's own item shape, or null when the
	 *                    widget is set to manual (use the repeater as usual).
	 */
	protected function get_dynamic_items( array $settings, array $cfg ) {
		$source = isset( $settings['dyn_source'] ) ? $settings['dyn_source'] : 'manual';

		if ( 'posts' === $source ) {
			return $this->dyn_items_from_posts( $settings, $cfg );
		}
		if ( 'acf' === $source ) {
			return $this->dyn_items_from_acf( $settings, $cfg );
		}

		return null;
	}

	private function dyn_items_from_posts( array $settings, array $cfg ) {
		$post_type = ! empty( $settings['dyn_post_type'] ) ? sanitize_key( $settings['dyn_post_type'] ) : 'post';
		if ( ! post_type_exists( $post_type ) ) {
			$post_type = 'post';
		}

		$orderby = isset( $settings['dyn_orderby'] ) ? $settings['dyn_orderby'] : 'date';
		if ( ! in_array( $orderby, array( 'date', 'title', 'menu_order', 'rand' ), true ) ) {
			$orderby = 'date';
		}

		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 50, (int) ( isset( $settings['dyn_posts_per_page'] ) ? $settings['dyn_posts_per_page'] : 6 ) ) ),
			'orderby'             => $orderby,
			'order'               => ( isset( $settings['dyn_order'] ) && 'ASC' === $settings['dyn_order'] ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'has_password'        => false,
		);

		// Galleries only make sense for posts that have a featured image.
		if ( ! empty( $cfg['gallery'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$slugs = array_filter( array_map( 'sanitize_title', explode( ',', isset( $settings['dyn_terms'] ) ? (string) $settings['dyn_terms'] : '' ) ) );
		if ( $slugs ) {
			$tax_query = array( 'relation' => 'OR' );
			foreach ( get_object_taxonomies( $post_type ) as $taxonomy ) {
				$tax = get_taxonomy( $taxonomy );
				if ( $tax && $tax->public ) {
					$tax_query[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'slug',
						'terms'    => $slugs,
					);
				}
			}
			if ( count( $tax_query ) > 1 ) {
				$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			}
		}

		$posts = get_posts( $args );
		$items = array();

		foreach ( $posts as $post ) {
			if ( ! empty( $cfg['gallery'] ) ) {
				$image = $this->dyn_post_image( $post );
				if ( ! empty( $image['url'] ) ) {
					$items[] = $image;
				}
				continue;
			}

			$item = isset( $cfg['defaults'] ) ? $cfg['defaults'] : array();

			foreach ( $cfg['fields'] as $key => $field ) {
				if ( empty( $field['post'] ) ) {
					continue;
				}
				$item[ $key ] = $this->dyn_post_value( $post, $field['post'], $settings );
			}

			$items[] = $this->dyn_fill_shape( $item, $cfg );
		}

		return $items;
	}

	private function dyn_post_value( $post, $token, array $settings ) {
		switch ( $token ) {
			case 'title':
				return get_the_title( $post );
			case 'excerpt':
				return wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), 30 );
			case 'content':
				return $this->dyn_post_content( $post );
			case 'slug':
				return (string) $post->post_name;
			case 'title_excerpt':
				return '<strong>' . esc_html( get_the_title( $post ) ) . '</strong><br>' . esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), 30 ) );
			case 'date':
				$format = ! empty( $settings['dyn_date_format'] ) ? $settings['dyn_date_format'] : 'Y';
				return get_the_date( $format, $post );
			case 'image':
				return $this->dyn_post_image( $post );
			case 'link':
				return $this->dyn_link( get_permalink( $post ) );
			case 'term':
				return $this->dyn_post_term( $post );
		}
		return '';
	}

	/**
	 * Name of the post's first term in its first public taxonomy that has an
	 * admin UI (category for posts, the CPT's own taxonomy otherwise). Skips
	 * post formats. Empty string when the post has no terms.
	 */
	private function dyn_post_term( $post ) {
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( ! $tax->public || ! $tax->show_ui ) {
				continue;
			}
			$terms = get_the_terms( $post, $tax->name );
			if ( is_array( $terms ) && ! empty( $terms ) ) {
				return (string) reset( $terms )->name;
			}
		}
		return '';
	}

	private function dyn_post_image( $post ) {
		$id = (int) get_post_thumbnail_id( $post );
		if ( ! $id ) {
			return array( 'id' => 0, 'url' => '' );
		}
		return $this->dyn_image( $id );
	}

	private function dyn_items_from_acf( array $settings, array $cfg ) {
		$typed  = isset( $settings['dyn_acf_field'] ) ? trim( (string) $settings['dyn_acf_field'] ) : '';
		$picked = isset( $settings['dyn_acf_pick'] ) ? trim( (string) $settings['dyn_acf_pick'] ) : '';

		if ( ! function_exists( 'get_field' ) || ( '' === $typed && '' === $picked ) ) {
			return array();
		}

		// A typed name wins, so widgets saved before the picker existed keep working.
		$field_name = sanitize_text_field( '' !== $typed ? $typed : $picked );
		$post_id    = ! empty( $settings['dyn_acf_post_id'] ) ? $this->dyn_safe_acf_target( trim( (string) $settings['dyn_acf_post_id'] ) ) : false;
		if ( null === $post_id ) {
			return array();
		}

		$rows = get_field( $field_name, $post_id );
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return array();
		}

		$items = array();

		if ( ! empty( $cfg['gallery'] ) ) {
			foreach ( $rows as $row ) {
				$image = $this->dyn_image( $row );
				if ( ! empty( $image['url'] ) ) {
					$items[] = $image;
				}
			}
			return $items;
		}

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$item = isset( $cfg['defaults'] ) ? $cfg['defaults'] : array();

			foreach ( $cfg['fields'] as $key => $field ) {
				$sub = isset( $settings[ 'dyn_acf_sub_' . $key ] ) ? trim( (string) $settings[ 'dyn_acf_sub_' . $key ] ) : '';
				if ( '' === $sub && isset( $settings[ 'dyn_acf_pick_sub_' . $key ] ) ) {
					$sub = trim( (string) $settings[ 'dyn_acf_pick_sub_' . $key ] );
				}
				if ( '' === $sub || ! array_key_exists( $sub, $row ) ) {
					continue;
				}
				$item[ $key ] = $this->dyn_convert( $row[ $sub ], $field['type'] );
			}

			$items[] = $this->dyn_fill_shape( $item, $cfg );
		}

		return $items;
	}

	/**
	 * Decide whether an ACF "Post ID" typed into the widget may be read.
	 *
	 * Anyone who can edit with Elementor can type this value, so it must not
	 * become a way to read private data. Allowed: empty (current post), a
	 * published and not password-protected post ID, or an ACF options page.
	 * Blocked: draft/private/protected posts and user_/term_/comment_ targets.
	 * Developers can widen this with the 'imagint_dyn_acf_allow_target' filter.
	 *
	 * @param string $target Raw value from the widget.
	 * @return int|string|false|null False = current post, null = not allowed.
	 */
	private function dyn_safe_acf_target( $target ) {
		if ( '' === $target ) {
			return false;
		}

		$allowed = null;

		if ( ctype_digit( $target ) ) {
			$post = get_post( (int) $target );
			if ( $post && 'publish' === $post->post_status && '' === (string) $post->post_password && is_post_type_viewable( $post->post_type ) ) {
				$allowed = (int) $target;
			}
		} elseif ( in_array( $target, array( 'option', 'options' ), true ) ) {
			$allowed = $target;
		}

		return apply_filters( 'imagint_dyn_acf_allow_target', $allowed, $target );
	}

	/* ------------------------------------------------------------
	 * Normalising values to what Elementor controls would have saved
	 * ---------------------------------------------------------- */

	private function dyn_convert( $value, $type ) {
		switch ( $type ) {
			case 'image':
				return $this->dyn_image( $value );
			case 'link':
				return $this->dyn_link( $value );
			case 'html':
				return wp_kses_post( $this->dyn_flatten( $value ) );
			case 'switch':
				// ACF true / false (or "1", "yes") to the value an Elementor switcher saves.
				return ( true === $value || 1 === $value || in_array( strtolower( (string) ( is_scalar( $value ) ? $value : '' ) ), array( '1', 'yes', 'true', 'on' ), true ) ) ? 'yes' : '';
			case 'lines':
				return $this->dyn_flatten( $value, "\n" );
			case 'percent':
				// A number (0 to 100) to what an Elementor % slider saves.
				return $this->dyn_percent( $value );
			case 'text':
			default:
				return $this->dyn_flatten( $value );
		}
	}

	/**
	 * Turn an ACF value into a plain string: select / radio fields set to "Both" or
	 * "Array" return label + value, checkbox fields return a list.
	 */
	private function dyn_flatten( $value, $glue = ', ' ) {
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		if ( ! is_array( $value ) ) {
			return '';
		}
		if ( isset( $value['label'] ) && is_scalar( $value['label'] ) ) {
			return (string) $value['label'];
		}
		$parts = array();
		foreach ( $value as $part ) {
			if ( is_array( $part ) && isset( $part['label'] ) && is_scalar( $part['label'] ) ) {
				$parts[] = (string) $part['label'];
			} elseif ( is_scalar( $part ) && '' !== (string) $part ) {
				$parts[] = (string) $part;
			}
		}
		return implode( $glue, $parts );
	}

	/** 0-100 slider value; anything that is not a number falls back to the middle. */
	private function dyn_percent( $value ) {
		$size = ( is_scalar( $value ) && is_numeric( rtrim( (string) $value, '% ' ) ) ) ? (float) rtrim( (string) $value, '% ' ) : 50.0;
		return array(
			'unit'  => '%',
			'size'  => max( 0.0, min( 100.0, $size ) ),
			'sizes' => array(),
		);
	}

	/** Full post content for the "content" token, without letting a post render itself inside itself. */
	private function dyn_post_content( $post ) {
		static $busy = array();
		if ( isset( $busy[ $post->ID ] ) || (int) get_the_ID() === (int) $post->ID ) {
			return wp_kses_post( wpautop( get_the_excerpt( $post ) ) );
		}
		$busy[ $post->ID ] = true;
		$html              = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );
		unset( $busy[ $post->ID ] );
		return wp_kses_post( $html );
	}

	/* ------------------------------------------------------------
	 * ACF field lists for the editor pickers
	 * ---------------------------------------------------------- */

	/**
	 * Every ACF repeater, gallery and repeater sub-field, read once per request.
	 *
	 * @return array { repeater: name => label, gallery: name => label, subs: list of { parent, type, name, label } }
	 */
	private function dyn_acf_catalog() {
		static $catalog = null;
		if ( null !== $catalog ) {
			return $catalog;
		}

		$catalog = array(
			'repeater' => array(),
			'gallery'  => array(),
			'subs'     => array(),
		);

		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return $catalog;
		}

		foreach ( (array) acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( $group );
			if ( ! is_array( $fields ) ) {
				continue;
			}
			$group_title = isset( $group['title'] ) ? (string) $group['title'] : '';

			foreach ( $fields as $field ) {
				if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
					continue;
				}
				$label = ( '' !== $group_title ? $group_title . ' › ' : '' ) . ( isset( $field['label'] ) ? $field['label'] : $field['name'] );

				if ( 'gallery' === $field['type'] ) {
					$catalog['gallery'][ $field['name'] ] = $label . ' (' . $field['name'] . ')';
					continue;
				}
				if ( 'repeater' !== $field['type'] ) {
					continue;
				}

				$catalog['repeater'][ $field['name'] ] = $label . ' (' . $field['name'] . ')';

				foreach ( (array) ( isset( $field['sub_fields'] ) ? $field['sub_fields'] : array() ) as $sub ) {
					if ( empty( $sub['name'] ) || empty( $sub['type'] ) ) {
						continue;
					}
					$catalog['subs'][] = array(
						'parent' => isset( $field['label'] ) ? (string) $field['label'] : (string) $field['name'],
						'type'   => (string) $sub['type'],
						'name'   => (string) $sub['name'],
						'label'  => isset( $sub['label'] ) ? (string) $sub['label'] : (string) $sub['name'],
					);
				}
			}
		}

		return $catalog;
	}

	/**
	 * Sub-fields that suit one kind of widget field, as name => "Repeater › Label (name)".
	 * The value is the plain sub-field name, so it works exactly like typing it.
	 */
	private function dyn_acf_sub_options( array $catalog, $field_type ) {
		$text  = array( 'text', 'textarea', 'wysiwyg', 'number', 'range', 'email', 'url', 'select', 'radio', 'button_group', 'checkbox', 'true_false', 'date_picker', 'date_time_picker', 'time_picker', 'color_picker', 'oembed' );
		$image = array( 'image', 'file', 'url', 'text' );
		$link  = array( 'link', 'url', 'page_link', 'text' );

		switch ( $field_type ) {
			case 'image':
				$allowed = $image;
				break;
			case 'link':
				$allowed = $link;
				break;
			default:
				$allowed = $text;
		}

		$options = array();
		foreach ( $catalog['subs'] as $sub ) {
			if ( in_array( $sub['type'], $allowed, true ) && ! isset( $options[ $sub['name'] ] ) ) {
				$options[ $sub['name'] ] = $sub['parent'] . ' › ' . $sub['label'] . ' (' . $sub['name'] . ')';
			}
		}
		return $options;
	}

	/** Make sure every field has a value of the right shape so render code never hits an undefined index. */
	private function dyn_fill_shape( array $item, array $cfg ) {
		foreach ( $cfg['fields'] as $key => $field ) {
			if ( isset( $item[ $key ] ) ) {
				continue;
			}
			switch ( $field['type'] ) {
				case 'image':
					$item[ $key ] = array( 'id' => 0, 'url' => '' );
					break;
				case 'link':
					$item[ $key ] = array( 'url' => '', 'is_external' => '', 'nofollow' => '' );
					break;
				case 'percent':
					$item[ $key ] = $this->dyn_percent( '' );
					break;
				default:
					$item[ $key ] = '';
			}
		}
		return $item;
	}

	private function dyn_image( $value ) {
		$id  = 0;
		$url = '';

		if ( is_array( $value ) ) {
			$id  = isset( $value['ID'] ) ? (int) $value['ID'] : ( isset( $value['id'] ) ? (int) $value['id'] : 0 );
			$url = isset( $value['url'] ) ? (string) $value['url'] : '';
		} elseif ( is_numeric( $value ) ) {
			$id = (int) $value;
		} elseif ( is_string( $value ) ) {
			$url = $value;
		}

		if ( ! $url && $id ) {
			$url = (string) wp_get_attachment_image_url( $id, 'full' );
		}

		return array(
			'id'  => $id,
			'url' => esc_url_raw( $url ),
		);
	}

	private function dyn_link( $value ) {
		$url      = '';
		$external = '';

		if ( is_array( $value ) ) {
			$url      = isset( $value['url'] ) ? (string) $value['url'] : '';
			$external = ( isset( $value['target'] ) && '_blank' === $value['target'] ) ? 'on' : '';
		} elseif ( is_string( $value ) ) {
			$url = $value;
		}

		return array(
			'url'         => esc_url_raw( $url ),
			'is_external' => $external,
			'nofollow'    => '',
		);
	}
}
