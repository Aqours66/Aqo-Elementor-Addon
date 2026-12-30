<?php
/**
 * Loop Query: rendering
 *
 * Renders the items inside a normal WordPress loop: template items, the built-in card and the empty state.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Loop_Query_Render {

	/* ------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------- */

	/**
	 * Output every post of the query, each one wrapped in an item element.
	 *
	 * @param WP_Query      $q          The query.
	 * @param array         $s          Widget settings.
	 * @param string        $item_class Class of the wrapper element.
	 * @param callable|null $attr_cb    function ( $index, $total ) returning extra, already escaped attributes.
	 */
	protected function render_loop_items( WP_Query $q, array $s, $item_class, $attr_cb = null ) {
		$i     = 0;
		$total = (int) $q->post_count;

		while ( $q->have_posts() ) {
			$q->the_post();
			$extra = $attr_cb ? call_user_func( $attr_cb, $i, $total ) : '';

			printf(
				'<div class="%1$s" data-post-id="%2$d"%3$s>',
				esc_attr( $item_class ),
				(int) get_the_ID(),
				$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the caller.
			);
			$this->render_loop_item( $s );
			echo '</div>';

			++$i;
		}

		wp_reset_postdata();
	}

	/**
	 * Render a template for one post.
	 *
	 * Elementor's get_builder_content() makes the TEMPLATE the "current
	 * document". Widgets that ask Elementor for the current post (Post Title,
	 * Post Content and friends) then get the template instead of the loop
	 * post and print nothing. So the template's elements are printed here while
	 * the LOOP POST's document is the current one. If anything is missing, the
	 * normal Elementor way is used as a fallback.
	 */
	protected function render_loop_template_for_post( $tpl, $post_id ) {
		$content = '';
		$docs    = Plugin::$instance->documents;
		$editor  = Plugin::$instance->editor;
		$level   = ob_get_level();

		try {
			$tpl_doc  = $docs->get_doc_for_frontend( $tpl );
			$post_doc = $post_id ? $docs->get( $post_id ) : false;

			if ( $tpl_doc && $post_doc && method_exists( $tpl_doc, 'print_elements_with_wrapper' ) ) {
				$was_edit = $editor->is_edit_mode();
				$editor->set_edit_mode( false );
				$docs->switch_to_document( $post_doc );

				if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
					\Elementor\Core\Files\CSS\Post::create( $tpl )->enqueue();
				}

				ob_start();
				$tpl_doc->print_elements_with_wrapper( $tpl_doc->get_elements_data() );
				$content = ob_get_clean();

				$docs->restore_document();
				$editor->set_edit_mode( $was_edit );
			}
		} catch ( \Throwable $e ) {
			$content = '';
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}

		if ( '' === trim( (string) $content ) ) {
			$content = Plugin::$instance->frontend->get_builder_content_for_display( $tpl, true );
		}

		return $content;
	}

	/** One item: the chosen Elementor template, or the built-in card. */
	protected function render_loop_item( array $s ) {
		static $stack = array();

		$tpl = isset( $s['loop_template'] ) ? (int) $s['loop_template'] : 0;

		$is_own_item = class_exists( 'Imagint_Theme_Builder' ) && Imagint_Theme_Builder::is_loop_item( $tpl );

		if ( $tpl > 0 && 'publish' === get_post_status( $tpl ) && ( 'elementor_library' === get_post_type( $tpl ) || $is_own_item ) ) {
			// A template that contains this very widget would loop forever.
			if ( isset( $stack[ $tpl ] ) ) {
				return;
			}
			$stack[ $tpl ] = true;

			// Make sure WordPress' "current post" is really the loop post, so
			// Post Title, Post Content, Featured Image, ACF and every other
			// dynamic widget inside the template read the right post.
			$post_id = (int) get_the_ID();
			$post    = $post_id ? get_post( $post_id ) : null;
			if ( $post ) {
				$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				setup_postdata( $post );
			}

			// Many widgets / theme filters only run inside "the loop".
			global $wp_query;
			$was_in_loop = false;
			if ( $wp_query instanceof WP_Query ) {
				$was_in_loop            = $wp_query->in_the_loop;
				$wp_query->in_the_loop = true;
			}

			// Lets Post Content know it is inside a loop item, not inside its own page.
			$GLOBALS['imagint_loop_item_depth'] = ( isset( $GLOBALS['imagint_loop_item_depth'] ) ? (int) $GLOBALS['imagint_loop_item_depth'] : 0 ) + 1;
			$content = $this->render_loop_template_for_post( $tpl, $post_id );
			$GLOBALS['imagint_loop_item_depth'] = max( 0, (int) $GLOBALS['imagint_loop_item_depth'] - 1 );

			if ( $wp_query instanceof WP_Query ) {
				$wp_query->in_the_loop = $was_in_loop;
			}
			unset( $stack[ $tpl ] );

			if ( '' === trim( (string) $content ) && current_user_can( 'edit_posts' ) ) {
				// Only editors see this, visitors just get an empty item.
				echo '<div class="ilc-notice" style="padding:12px;border:1px dashed #d63638;color:#d63638;font-size:13px">'
					. esc_html(
						sprintf(
							/* translators: %d: template ID */
							__( 'Template #%d rendered nothing. Open it in Elementor, add content and click Update.', 'elementor-addon' ),
							$tpl
						)
					)
					. '</div>';
				return;
			}

			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
			return;
		}

		$this->render_loop_card( $s );
	}

	/**
	 * The chosen "no results" template, or '' when there is none / it renders nothing.
	 *
	 * @param int $tpl Elementor template ID.
	 */
	protected function render_loop_empty_template( $tpl ) {
		static $stack = array();

		$tpl = (int) $tpl;
		if ( $tpl < 1 || 'publish' !== get_post_status( $tpl ) || 'elementor_library' !== get_post_type( $tpl ) ) {
			return '';
		}
		// A template that contains this very widget would loop forever.
		if ( isset( $stack[ $tpl ] ) ) {
			return '';
		}
		$stack[ $tpl ] = true;

		$content = '';
		$level   = ob_get_level();
		try {
			$content = Plugin::$instance->frontend->get_builder_content_for_display( $tpl, true );
		} catch ( \Throwable $e ) {
			$content = '';
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}
		unset( $stack[ $tpl ] );

		return is_string( $content ) ? $content : '';
	}

	protected function render_loop_empty( array $s ) {
		// A designed "no results" template wins over the plain message.
		$tpl_id = isset( $s['loop_empty_template'] ) ? (int) $s['loop_empty_template'] : 0;
		if ( $tpl_id > 0 ) {
			$tpl_html = $this->render_loop_empty_template( $tpl_id );
			if ( '' !== trim( $tpl_html ) ) {
				echo '<div class="ilc-empty-tpl">' . $tpl_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
				return;
			}
		}

		$text = isset( $s['loop_empty_text'] ) ? $s['loop_empty_text'] : '';
		$has  = '' !== trim( (string) $text );

		if ( $has ) {
			echo '<p class="ilc-empty">' . esc_html( $text ) . '</p>';
		}

		// Editors get a hint, so an empty loop isn't just a blank area. Visitors never see it.
		// Shown when no message is set, and always inside the Elementor editor / preview.
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$in_editor = false;
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( Plugin::$instance->editor ) ) {
			$in_editor = Plugin::$instance->editor->is_edit_mode()
				|| ( isset( Plugin::$instance->preview ) && Plugin::$instance->preview->is_preview_mode() );
		}
		if ( $has && ! $in_editor ) {
			return;
		}
		echo '<div class="ilc-notice ilc-notice--empty" style="padding:12px;border:1px dashed #8c8f94;color:#50575e;font-size:13px">'
			. esc_html__( 'Nothing to show yet. Check the Query settings (post type, terms, offset) or add some posts. Only editors see this message.', 'elementor-addon' )
			. '</div>';
	}

	/** Terms to show as badges for the current post. */
	private function loop_card_terms( $post_id, $taxonomy ) {
		$type     = get_post_type( $post_id );
		$taxonomy = sanitize_key( $taxonomy );

		$candidates = array();
		if ( $taxonomy && taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( $type, $taxonomy ) ) {
			$candidates[] = $taxonomy;
		}
		foreach ( get_object_taxonomies( $type, 'objects' ) as $name => $obj ) {
			if ( $obj->public && 'post_format' !== $name && ! in_array( $name, $candidates, true ) ) {
				$candidates[] = $name;
			}
		}

		foreach ( $candidates as $name ) {
			$terms = get_the_terms( $post_id, $name );
			if ( $terms && ! is_wp_error( $terms ) ) {
				return array_slice( array_values( $terms ), 0, 2 );
			}
		}
		return array();
	}

	protected function render_loop_card( array $s ) {
		$on = function ( $key, $default = 'yes' ) use ( $s ) {
			return ( isset( $s[ $key ] ) ? $s[ $key ] : $default ) === 'yes';
		};

		$post_id  = get_the_ID();
		$url      = get_permalink( $post_id );
		$title    = get_the_title( $post_id );
		$link_all = $on( 'card_link_all', '' );

		// WooCommerce products get price, rating, badge, stock and SKU lines.
		// Posts, pages and every other post type have no product, so nothing changes for them.
		$product = null;
		if ( ! class_exists( 'Imagint_Product_Data' ) ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-product-data.php';
		}
		$product = Imagint_Product_Data::product_for_post( $post_id );

		echo '<article class="ilc-card' . ( $link_all ? ' ilc-card--link' : '' ) . '">';

		/* ---- Sale badge (on the corner of the card) ---- */
		if ( $product && $on( 'card_show_sale_badge' ) ) {
			$badge = Imagint_Product_Data::badge_html(
				$product,
				array(
					'type'           => isset( $s['card_badge_type'] ) ? $s['card_badge_type'] : 'text',
					'text'           => isset( $s['card_badge_text'] ) ? $s['card_badge_text'] : __( 'Sale!', 'elementor-addon' ),
					'percent_format' => '-{percent}%',
				)
			);
			if ( '' !== $badge ) {
				echo '<span class="ilc-card__badge">' . $badge . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Imagint_Product_Data.
			}
		}

		/* ---- Image ---- */
		if ( $on( 'card_show_image' ) ) {
			$thumb = get_post_thumbnail_id( $post_id );
			if ( $thumb || $on( 'card_placeholder' ) ) {
				echo '<a class="ilc-card__media' . ( $thumb ? '' : ' ilc-card__media--empty' ) . '" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';
				if ( $thumb ) {
					$size = ! empty( $s['card_image_size'] ) ? $s['card_image_size'] : 'large';
					echo wp_get_attachment_image( $thumb, $size, false, array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</a>';
			}
		}

		echo '<div class="ilc-card__body">';

		/* ---- Category badges ---- */
		if ( $on( 'card_show_terms' ) ) {
			$terms = $this->loop_card_terms( $post_id, isset( $s['card_term_tax'] ) ? $s['card_term_tax'] : 'category' );
			if ( $terms ) {
				echo '<div class="ilc-card__terms">';
				foreach ( $terms as $term ) {
					echo '<span class="ilc-card__term">' . esc_html( $term->name ) . '</span>';
				}
				echo '</div>';
			}
		}

		/* ---- Title ---- */
		if ( $on( 'card_show_title' ) ) {
			$tag = isset( $s['card_title_tag'] ) ? $s['card_title_tag'] : 'h3';
			if ( ! in_array( $tag, array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ) {
				$tag = 'h3';
			}
			printf(
				'<%1$s class="ilc-card__title"><a href="%2$s">%3$s</a></%1$s>',
				esc_attr( $tag ),
				esc_url( $url ),
				esc_html( $title )
			);
		}

		/* ---- Product: rating, price, stock, SKU ---- */
		if ( $product ) {
			$lines = array();

			if ( $on( 'card_show_rating', '' ) ) {
				$lines['rating'] = Imagint_Product_Data::rating_html(
					$product,
					array(
						'show_count' => true,
						'link'       => false,
						'show_empty' => true,
					)
				);
			}
			if ( $on( 'card_show_price' ) ) {
				$lines['price'] = Imagint_Product_Data::price_html( $product );
			}
			if ( $on( 'card_show_stock', '' ) ) {
				$lines['stock'] = Imagint_Product_Data::stock_html( $product );
			}
			if ( $on( 'card_show_sku', '' ) ) {
				$lines['sku'] = Imagint_Product_Data::sku_html( $product, __( 'SKU:', 'elementor-addon' ) );
			}

			foreach ( $lines as $key => $html ) {
				if ( '' !== $html ) {
					echo '<div class="imagint-pd ilc-card__pd ilc-card__pd--' . esc_attr( $key ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Imagint_Product_Data.
				}
			}
		}

		/* ---- Meta ---- */
		if ( $on( 'card_show_meta' ) ) {
			$items = isset( $s['card_meta_items'] ) ? (array) $s['card_meta_items'] : array( 'date' );
			$out   = array();

			if ( in_array( 'date', $items, true ) ) {
				$out[] = '<time datetime="' . esc_attr( get_the_date( 'c', $post_id ) ) . '">' . esc_html( get_the_date( '', $post_id ) ) . '</time>';
			}
			if ( in_array( 'author', $items, true ) ) {
				$out[] = '<span>' . esc_html( get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ) . '</span>';
			}
			if ( in_array( 'comments', $items, true ) ) {
				$count = (int) get_comments_number( $post_id );
				/* translators: %s: number of comments */
				$out[] = '<span>' . esc_html( sprintf( _n( '%s comment', '%s comments', $count, 'elementor-addon' ), number_format_i18n( $count ) ) ) . '</span>';
			}

			if ( $out ) {
				echo '<div class="ilc-card__meta">' . implode( '', $out ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
		}

		/* ---- Excerpt ---- */
		if ( $on( 'card_show_excerpt' ) ) {
			$words   = max( 5, (int) ( isset( $s['card_excerpt_length'] ) ? $s['card_excerpt_length'] : 20 ) );
			$post    = get_post( $post_id );
			$excerpt = $post && has_excerpt( $post ) ? $post->post_excerpt : ( $post ? wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) : '' );
			$excerpt = wp_trim_words( $excerpt, $words, '&hellip;' );
			if ( '' !== $excerpt ) {
				echo '<p class="ilc-card__excerpt">' . esc_html( html_entity_decode( $excerpt ) ) . '</p>';
			}
		}

		/* ---- Button ---- */
		if ( $on( 'card_show_button' ) ) {
			$text = ! empty( $s['card_button_text'] ) ? $s['card_button_text'] : __( 'Read more', 'elementor-addon' );
			if ( $link_all ) {
				echo '<span class="ilc-card__more">' . esc_html( $text ) . '</span>';
			} else {
				printf(
					'<a class="ilc-card__more" href="%1$s">%2$s<span class="elementor-screen-only"> %3$s</span></a>',
					esc_url( $url ),
					esc_html( $text ),
					esc_html( $title )
				);
			}
		}

		echo '</div></article>';
	}
}
