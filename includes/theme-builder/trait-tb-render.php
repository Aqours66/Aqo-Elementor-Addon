<?php
/**
 * Theme Builder: header / footer / single rendering
 *
 * Picks the active template for a type, builds its markup, previews, sticky/scroll header options and replaces the theme header, footer and block template parts.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Render {

	/** The HTML of the Single Post template for the current page ('' when none). */
	public static function single_markup() {
		$id = self::get_active_id( 'single' );
		return $id ? self::markup( 'single', $id ) : '';
	}

	/** The HTML of the template for the current page: Single Post, Single Product, Product Archive / Category, Author or Date Archive, Search Results or 404 ('' when none). */
	public static function page_markup() {
		$type = self::page_type();
		if ( '' === $type ) {
			return '';
		}
		$id = self::get_active_id( $type );
		return $id ? self::markup( $type, $id ) : '';
	}

	/**
	 * The template to use for a type on the current page.
	 *
	 * @return int Post ID, or 0 to keep the theme's own part.
	 */
	public static function get_active_id( $type ) {
		if ( ! self::context_ok() ) {
			return 0;
		}
		if ( 'single' === $type && ! self::single_context_ok() ) {
			return 0;
		}
		if ( 'single-product' === $type && ( ! self::single_context_ok() || ! self::product_context_ok() ) ) {
			return 0;
		}
		if ( 'product-archive' === $type && ! self::product_archive_context_ok() ) {
			return 0;
		}
		if ( 'product-category' === $type && ! self::product_category_context_ok() ) {
			return 0;
		}
		if ( 'author-archive' === $type && ! self::author_archive_context_ok() ) {
			return 0;
		}
		if ( 'date-archive' === $type && ! self::date_archive_context_ok() ) {
			return 0;
		}
		if ( 'cart' === $type && ! self::cart_context_ok() ) {
			return 0;
		}
		if ( 'checkout' === $type && ! self::checkout_context_ok() ) {
			return 0;
		}
		if ( 'my-account' === $type && ! self::account_context_ok() ) {
			return 0;
		}
		if ( 'order-received' === $type && ! self::order_received_context_ok() ) {
			return 0;
		}
		// These are matched by the page itself, whatever the saved conditions say.
		if ( 'search' === $type && ! is_search() ) {
			return 0;
		}
		if ( 'not-found' === $type && ! is_404() ) {
			return 0;
		}
		// A template chosen on the Imagint Addons > WooCommerce screen wins over the conditions below.
		$pin = self::woo_pin( $type );
		if ( -1 === $pin ) {
			return 0;
		}
		if ( $pin > 0 ) {
			return $pin;
		}

		if ( isset( self::$matched[ $type ] ) ) {
			return self::$matched[ $type ];
		}

		// No published template of this type: nothing to look up.
		if ( ! self::has_type( $type ) ) {
			self::$matched[ $type ] = 0;
			return 0;
		}

		$best_id    = 0;
		$best_score = -1;
		$best_prio  = -1;

		$templates = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'no_found_rows'  => true,
				'meta_key'       => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		foreach ( $templates as $tpl ) {
			// A template that was never built with Elementor would show an empty bar.
			if ( 'builder' !== get_post_meta( $tpl->ID, '_elementor_edit_mode', true ) ) {
				continue;
			}

			// A WooCommerce page template without the WooCommerce Page widget would hide the real cart / checkout: skip it.
			if ( in_array( $type, self::woo_page_types(), true ) && ! self::has_woo_widget( $tpl->ID ) ) {
				continue;
			}

			$score = isset( self::fixed_locations()[ $type ] )
				? 40
				: self::evaluate( get_post_meta( $tpl->ID, self::META_CONDITIONS, true ) );
			if ( $score < 0 ) {
				continue;
			}

			$prio = get_post_meta( $tpl->ID, self::META_PRIORITY, true );
			$prio = '' === $prio ? 10 : (int) $prio;

			if ( $score > $best_score || ( $score === $best_score && $prio > $best_prio ) ) {
				$best_id    = (int) $tpl->ID;
				$best_score = $score;
				$best_prio  = $prio;
			}
		}

		self::$matched[ $type ] = $best_id;
		return $best_id;
	}

	/**
	 * The choice made on the WooCommerce screen for a page type.
	 *
	 * @param string $type Template type.
	 * @return int -1 = keep the WooCommerce page (no template), above 0 = use this template,
	 *             0 = nothing chosen (or the chosen template cannot be used): the conditions decide.
	 */
	private static function woo_pin( $type ) {
		if ( ! class_exists( 'Imagint_Woo_Settings' ) || ! in_array( $type, Imagint_Woo_Settings::pinnable_types(), true ) ) {
			return 0;
		}

		$pin = Imagint_Woo_Settings::pinned( $type );
		if ( $pin <= 0 ) {
			return $pin;
		}

		// A template that was deleted, unpublished, changed to another type or lost its WooCommerce Page widget
		// is never used: the page goes back to the automatic choice instead of showing nothing.
		$post = get_post( $pin );
		if ( ! $post || self::CPT !== $post->post_type || 'publish' !== $post->post_status ) {
			return 0;
		}
		if ( get_post_meta( $pin, self::META_TYPE, true ) !== $type || '' !== self::template_problem( $pin, $type ) ) {
			return 0;
		}

		return (int) $pin;
	}

	/**
	 * Why a template cannot be used for its type ('' when it can).
	 *
	 * 'builder': it was never built with Elementor, so it would show an empty page.
	 * 'widget':  a Cart, Checkout, My Account or Thank You template without the WooCommerce Page widget
	 *            would hide the real cart / checkout.
	 *
	 * @param int    $id   Template ID.
	 * @param string $type Template type.
	 * @return string
	 */
	public static function template_problem( $id, $type ) {
		if ( 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			return 'builder';
		}
		if ( in_array( $type, self::woo_page_types(), true ) && ! self::has_woo_widget( $id ) ) {
			return 'widget';
		}
		return '';
	}

	/* ---------------------------------------------------------------
	 * Front end: output
	 * ------------------------------------------------------------- */

	/** The HTML of a template wrapped in <header> / <footer>. */
	private static function markup( $type, $id ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}

		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id );
		if ( '' === trim( (string) $html ) ) {
			return '';
		}

		$tag    = in_array( $type, array( 'header', 'footer' ), true ) ? $type : 'div';
		$class  = 'imagint-tb imagint-tb-' . $type;

		// Product page / shop: WooCommerce styles hang on ".woocommerce", and its notices ("added to cart", errors) print here.
		if ( in_array( $type, array( 'single-product', 'product-archive', 'product-category' ), true ) ) {
			$class .= ' woocommerce';
			if ( function_exists( 'wc_print_notices' ) ) {
				ob_start();
				wc_print_notices();
				$html = ob_get_clean() . $html; // WooCommerce output, already escaped.
			}
		}
		$extra  = '';
		$scroll = 'header' === $type && get_post_meta( $id, self::META_SCROLL, true );

		// A header that changes on scroll has to stay on screen, so it is sticky too.
		if ( 'header' === $type && ( $scroll || get_post_meta( $id, self::META_STICKY, true ) ) ) {
			$class .= ' is-sticky';
		}

		if ( $scroll ) {
			$at    = self::scroll_distance( $id );
			$color = self::scroll_color( $id );
			$class .= ' has-scroll';
			if ( get_post_meta( $id, self::META_SCROLL_SH, true ) ) {
				$class .= ' has-scroll-shadow';
			}
			$extra = sprintf( ' data-scroll-at="%1$d" style="--imagint-tb-scroll-bg:%2$s"', $at, esc_attr( $color ) );
		}

		return sprintf(
			'<%1$s class="%2$s" id="imagint-tb-%3$s" data-imagint-template="%4$d"%6$s>%5$s</%1$s>',
			$tag,
			esc_attr( $class ),
			esc_attr( $type ),
			(int) $id,
			$html, // Elementor output, already escaped by the widgets.
			$extra // Built above from integers and an escaped colour.
		);
	}

	/**
	 * Which post a loop item previews in the editor.
	 *
	 * @return array { type: post type slug or '', post: specific post ID or 0 }
	 */
	public static function preview_source( $id ) {
		$type = get_post_meta( $id, self::META_PREVIEW_PT, true );
		// A Single Product template previews a product unless another type was chosen.
		if ( ( ! is_string( $type ) || '' === $type ) && 'single-product' === get_post_meta( $id, self::META_TYPE, true ) && post_type_exists( 'product' ) ) {
			$type = 'product';
		}
		return array(
			'type' => is_string( $type ) && post_type_exists( $type ) ? $type : '',
			'post' => (int) get_post_meta( $id, self::META_PREVIEW_ID, true ),
		);
	}

	/**
	 * The real post a template shows while it is designed in the editor.
	 *
	 * A Loop Item template uses the post type / post chosen in its settings;
	 * any other template falls back to the newest blog post, then any public type.
	 *
	 * @param int|WP_Post $template The template post (this CPT or an Elementor library template).
	 * @return WP_Post|null
	 */
	public static function preview_post_for( $template ) {
		$template = get_post( $template );
		if ( ! $template ) {
			return null;
		}

		$src = self::CPT === $template->post_type
			? self::preview_source( $template->ID )
			: array( 'type' => '', 'post' => 0 );

		$skip = array( 'elementor_library', self::CPT );

		if ( $src['post'] ) {
			$picked = get_post( $src['post'] );
			if ( $picked && ! in_array( $picked->post_type, $skip, true ) ) {
				return $picked;
			}
		}

		static $cache = array();
		$key = $src['type'] ? $src['type'] : '*';

		if ( ! array_key_exists( $key, $cache ) ) {
			$cache[ $key ] = null;
			$any           = array_values( array_diff( get_post_types( array( 'public' => true ) ), array_merge( $skip, array( 'attachment' ) ) ) );
			$tries         = $src['type'] ? array( array( $src['type'] ) ) : array( array( 'post' ), $any );

			foreach ( $tries as $types ) {
				$found = get_posts(
					array(
						'post_type'        => $types,
						'post_status'      => 'publish',
						'numberposts'      => 1,
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => true,
					)
				);
				if ( $found ) {
					$cache[ $key ] = $found[0];
					break;
				}
			}
		}

		return $cache[ $key ];
	}

	/** Width in px of the editor preview of a loop item (default 400, 0 = full width). */
	public static function preview_width( $id ) {
		$w = get_post_meta( $id, self::META_PREVIEW_W, true );
		$w = '' === $w ? 400 : (int) $w;
		return max( 0, min( 1600, $w ) );
	}

	/** Scroll distance in px at which the header changes (default 50). */
	private static function scroll_distance( $id ) {
		$at = get_post_meta( $id, self::META_SCROLL_AT, true );
		$at = '' === $at ? 50 : (int) $at;
		return max( 1, min( 2000, $at ) );
	}

	/** Header background colour after scrolling (default white). */
	private static function scroll_color( $id ) {
		$color = sanitize_hex_color( (string) get_post_meta( $id, self::META_SCROLL_BG, true ) );
		return $color ? $color : '#ffffff';
	}

	public function enqueue_frontend() {
		if ( ! self::context_ok() ) {
			return;
		}

		$has_header = false;
		$any        = false;

		foreach ( array( 'header', 'footer', 'cart', 'checkout', 'my-account', 'order-received', 'single-product', 'product-category', 'product-archive', 'author-archive', 'date-archive', 'single', 'search', 'not-found' ) as $type ) {
			$id = self::get_active_id( $type );
			if ( ! $id ) {
				continue;
			}
			// Only one body template is used per page (a product page or a category page has its own, so the Single Post / Product Archive one is not loaded).
			if ( ! in_array( $type, array( 'header', 'footer' ), true ) && self::page_type() !== $type ) {
				continue;
			}
			$any = true;
			if ( 'header' === $type ) {
				$has_header = true;
			}
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				try {
					\Elementor\Core\Files\CSS\Post::create( $id )->enqueue();
				} catch ( \Throwable $e ) {
					// The CSS is then printed with the content instead.
					unset( $e );
				}
			}
		}

		// Pages that are not built with Elementor may not load Elementor's own CSS / JS,
		// but the header / footer widgets need them. Both calls are safe to repeat.
		if ( $any ) {
			try {
				$frontend = \Elementor\Plugin::$instance->frontend;
				if ( method_exists( $frontend, 'enqueue_styles' ) ) {
					$frontend->enqueue_styles();
				}
				if ( method_exists( $frontend, 'enqueue_scripts' ) ) {
					$frontend->enqueue_scripts();
				}
			} catch ( \Throwable $e ) {
				unset( $e );
			}
		}

		if ( self::get_active_id( 'search' ) || self::get_active_id( 'not-found' ) ) {
			wp_register_style( 'imagint-tb-page', false, array(), ELEMENTOR_ADDON_VERSION );
			wp_enqueue_style( 'imagint-tb-page' );
			wp_add_inline_style(
				'imagint-tb-page',
				'.imagint-search-form{display:flex;gap:8px;max-width:560px;width:100%}'
				. '.imagint-search-form__input{flex:1 1 auto;min-width:0;padding:12px 14px;border:1px solid #cfd4da;border-radius:6px;font:inherit}'
				. '.imagint-search-form__btn{flex:0 0 auto;padding:12px 22px;border:0;border-radius:6px;background:#1f2937;color:#fff;font:inherit;cursor:pointer}'
				. '.imagint-search-form__btn:hover{opacity:.9}'
			);
		}

		if ( $has_header ) {
			$css = '.imagint-tb{width:100%;box-sizing:border-box}'
				. '.imagint-tb-header.is-sticky{position:sticky;top:0;z-index:999}'
				. 'body.admin-bar .imagint-tb-header.is-sticky{top:32px}'
				. '@media screen and (max-width:782px){body.admin-bar .imagint-tb-header.is-sticky{top:46px}}';

			$header_id = self::get_active_id( 'header' );
			if ( get_post_meta( $header_id, self::META_SCROLL, true ) ) {
				// Top-level Elementor containers / sections of the header get the new colour.
				$inner = '.imagint-tb-header.has-scroll .elementor>.elementor-element,.imagint-tb-header.has-scroll .elementor-section-wrap>.elementor-element';
				$css  .= '.imagint-tb-header.has-scroll{transition:background-color .3s ease,box-shadow .3s ease}'
					. $inner . '{transition:background-color .3s ease}'
					. '.imagint-tb-header.has-scroll.is-scrolled{background-color:var(--imagint-tb-scroll-bg)}'
					. '.imagint-tb-header.has-scroll.is-scrolled .elementor>.elementor-element,.imagint-tb-header.has-scroll.is-scrolled .elementor-section-wrap>.elementor-element{background-color:var(--imagint-tb-scroll-bg)!important;background-image:none!important}'
					. '.imagint-tb-header.has-scroll-shadow.is-scrolled{box-shadow:0 2px 14px rgba(0,0,0,.14)}';

				wp_enqueue_script(
					'imagint-tb-header-scroll',
					Assets_Loader::url( 'assets/theme-builder/header-scroll.js' ),
					array(),
					Assets_Loader::version( 'assets/theme-builder/header-scroll.js' ),
					true
				);
			}

			wp_register_style( 'imagint-tb', false, array(), ELEMENTOR_ADDON_VERSION );
			wp_enqueue_style( 'imagint-tb' );
			wp_add_inline_style( 'imagint-tb', $css );
		}
	}

	/**
	 * Classic themes. get_header() fires this action before it loads header.php.
	 * We print the document start and our header, then load the theme's header.php
	 * into a buffer that is thrown away. get_header() then finds header.php already
	 * loaded (require_once) and prints nothing more.
	 */
	public function replace_header( $name = null ) {
		if ( ! empty( self::$done['header'] ) || ! self::context_ok() || self::is_block_theme() ) {
			return;
		}

		$id = self::get_active_id( 'header' );
		if ( ! $id ) {
			return;
		}

		$markup = self::markup( 'header', $id );
		if ( '' === $markup ) {
			return;
		}

		self::$done['header'] = true;
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">
		<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
		<?php
		wp_body_open();
		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.

		$templates = array();
		if ( is_string( $name ) && '' !== $name ) {
			$templates[] = "header-{$name}.php";
		}
		$templates[] = 'header.php';

		// wp_head() has just run; the theme's header must not run it a second time.
		remove_all_actions( 'wp_head' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Classic themes: same idea for the footer. Prints our footer, wp_footer()
	 * and the closing tags, then swallows the theme's footer.php.
	 */
	public function replace_footer( $name = null ) {
		if ( ! empty( self::$done['footer'] ) || ! self::context_ok() || self::is_block_theme() ) {
			return;
		}

		$id = self::get_active_id( 'footer' );
		if ( ! $id ) {
			return;
		}

		$markup = self::markup( 'footer', $id );
		if ( '' === $markup ) {
			return;
		}

		self::$done['footer'] = true;

		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
		wp_footer();
		echo "</body>\n</html>";

		$templates = array();
		if ( is_string( $name ) && '' !== $name ) {
			$templates[] = "footer-{$name}.php";
		}
		$templates[] = 'footer.php';

		remove_all_actions( 'wp_footer' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Block themes: swap the header / footer template part for our template.
	 */
	public function replace_block( $content, $block ) {
		if ( ! is_array( $block ) || ! isset( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] ) {
			return $content;
		}

		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$slug  = isset( $attrs['slug'] ) ? (string) $attrs['slug'] : '';
		$area  = isset( $attrs['area'] ) ? (string) $attrs['area'] : '';

		$type = '';
		if ( 'header' === $area || 0 === strpos( $slug, 'header' ) ) {
			$type = 'header';
		} elseif ( 'footer' === $area || 0 === strpos( $slug, 'footer' ) ) {
			$type = 'footer';
		}

		if ( '' === $type || ! self::context_ok() ) {
			return $content;
		}

		// A second header / footer part of the same kind is removed, not repeated.
		if ( ! empty( self::$done[ $type ] ) ) {
			return '';
		}

		$id = self::get_active_id( $type );
		if ( ! $id ) {
			return $content;
		}

		$markup = self::markup( $type, $id );
		if ( '' === $markup ) {
			return $content;
		}

		self::$done[ $type ] = true;
		return $markup;
	}
}
