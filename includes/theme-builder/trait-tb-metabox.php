<?php
/**
 * Theme Builder: template settings box and saving
 *
 * The "Template settings" meta box (type, conditions, header options) and the save handler.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Metabox {

	/* ---------------------------------------------------------------
	 * Admin: meta box
	 * ------------------------------------------------------------- */

	public function add_meta_boxes() {
		add_meta_box(
			'imagint_tb_settings',
			__( 'Template settings', 'elementor-addon' ),
			array( $this, 'render_metabox' ),
			self::CPT,
			'normal',
			'high'
		);
	}

	private function render_row( $index, $row ) {
		$mode = isset( $row['mode'] ) && 'exclude' === $row['mode'] ? 'exclude' : 'include';
		$loc  = isset( $row['loc'] ) ? $row['loc'] : 'all';
		$ids_arr = isset( $row['ids'] ) && is_array( $row['ids'] ) ? array_values( array_filter( array_map( 'absint', $row['ids'] ) ) ) : array();
		$ids      = implode( ', ', $ids_arr );
		$labels   = $ids_arr ? self::id_labels( $loc, $ids_arr ) : array();
		$name = 'imagint_tb_cond[' . $index . ']';
		?>
		<div class="imagint-tb-row">
			<select name="<?php echo esc_attr( $name ); ?>[mode]" class="imagint-tb-mode">
				<option value="include" <?php selected( $mode, 'include' ); ?>><?php esc_html_e( 'Include', 'elementor-addon' ); ?></option>
				<option value="exclude" <?php selected( $mode, 'exclude' ); ?>><?php esc_html_e( 'Exclude', 'elementor-addon' ); ?></option>
			</select>
			<select name="<?php echo esc_attr( $name ); ?>[loc]" class="imagint-tb-loc">
				<?php foreach ( self::location_groups() as $group => $items ) : ?>
					<optgroup label="<?php echo esc_attr( $group ); ?>">
						<?php foreach ( $items as $key => $item ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" data-ids="<?php echo $item['ids'] ? '1' : '0'; ?>" <?php selected( $loc, $key ); ?>><?php echo esc_html( $item['label'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<div class="imagint-tb-picker">
				<input type="hidden" class="imagint-tb-ids" name="<?php echo esc_attr( $name ); ?>[ids]" value="<?php echo esc_attr( $ids ); ?>">
				<div class="imagint-tb-chips">
					<?php foreach ( $ids_arr as $id ) : ?>
						<span class="imagint-tb-chip" data-id="<?php echo esc_attr( $id ); ?>"><span class="imagint-tb-chip-t"><?php echo esc_html( isset( $labels[ $id ] ) ? $labels[ $id ] : '#' . $id ); ?></span> <small>#<?php echo esc_html( $id ); ?></small><button type="button" class="imagint-tb-chip-x" aria-label="<?php esc_attr_e( 'Remove', 'elementor-addon' ); ?>">&times;</button></span>
					<?php endforeach; ?>
				</div>
				<input type="search" class="imagint-tb-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search by title or ID…', 'elementor-addon' ); ?>">
				<ul class="imagint-tb-results" hidden></ul>
			</div>
			<button type="button" class="button-link imagint-tb-remove" aria-label="<?php esc_attr_e( 'Remove this condition', 'elementor-addon' ); ?>">&times;</button>
		</div>
		<?php
	}

	/** The condition a new template starts with. */
	private static function default_location( $type ) {
		if ( 'single-product' === $type ) {
			return 'singular_pt:product';
		}
		if ( 'product-archive' === $type ) {
			return class_exists( 'WooCommerce' ) ? 'shop_all' : 'all';
		}
		if ( 'product-category' === $type ) {
			return class_exists( 'WooCommerce' ) ? 'tax:product_cat' : 'all';
		}
		return 'all';
	}

	public function render_metabox( $post ) {
		wp_nonce_field( self::NONCE_ACTION, 'imagint_tb_nonce' );

		$types = self::types();
		$type  = get_post_meta( $post->ID, self::META_TYPE, true );
		if ( ! isset( $types[ $type ] ) ) {
			$requested = isset( $_GET['imagint_type'] ) ? sanitize_key( wp_unslash( $_GET['imagint_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type      = isset( $types[ $requested ] ) ? $requested : 'header';
		}

		$hints     = self::type_hints();
		$rows = get_post_meta( $post->ID, self::META_CONDITIONS, true );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			$rows = 'auto-draft' === $post->post_status
				? array( array( 'mode' => 'include', 'loc' => self::default_location( $type ), 'ids' => array() ) )
				: array();
		}

		$priority = get_post_meta( $post->ID, self::META_PRIORITY, true );
		$priority = '' === $priority ? 10 : (int) $priority;
		$sticky   = (bool) get_post_meta( $post->ID, self::META_STICKY, true );
		$scroll   = (bool) get_post_meta( $post->ID, self::META_SCROLL, true );
		$scroll_at = self::scroll_distance( $post->ID );
		$scroll_bg = self::scroll_color( $post->ID );
		$preview_w = self::preview_width( $post->ID );
		$pv       = self::preview_source( $post->ID );
		$pv_post   = $pv['post'] ? get_post( $pv['post'] ) : null;
		$pv_types  = get_post_types( array( 'public' => true ), 'objects' );
		unset( $pv_types['attachment'], $pv_types[ self::CPT ] );
		$scroll_sh = 'auto-draft' === $post->post_status ? true : (bool) get_post_meta( $post->ID, self::META_SCROLL_SH, true );
		?>
		<div class="imagint-tb">

			<ol class="imagint-tb-steps">
				<li><?php esc_html_e( 'Give the template a title above', 'elementor-addon' ); ?></li>
				<li><?php esc_html_e( 'Set the options below, then Publish', 'elementor-addon' ); ?></li>
				<li><?php esc_html_e( 'Click Edit with Elementor to design it', 'elementor-addon' ); ?></li>
			</ol>
			<p class="description imagint-tb-steps-note"><?php esc_html_e( 'A template is only used on the site once it is published and has been built with Elementor.', 'elementor-addon' ); ?></p>

			<section class="imagint-tb-section">
				<h3 class="imagint-tb-title"><label for="imagint_tb_type"><?php esc_html_e( 'Template type', 'elementor-addon' ); ?></label></h3>
				<select name="imagint_tb_type" id="imagint_tb_type">
					<?php foreach ( $types as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" data-hint="<?php echo esc_attr( isset( $hints[ $slug ] ) ? $hints[ $slug ] : '' ); ?>" <?php selected( $type, $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description imagint-tb-type-hint"><?php echo esc_html( isset( $hints[ $type ] ) ? $hints[ $type ] : '' ); ?></p>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-cond-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Where to show it', 'elementor-addon' ); ?></h3>
				<p class="description"><?php esc_html_e( 'If more than one template fits a page, the most specific one wins (one page beats "Entire site"). A published template with no condition is not shown anywhere.', 'elementor-addon' ); ?></p>
				<div class="imagint-tb-rows">
					<?php
					foreach ( array_values( $rows ) as $i => $row ) {
						$this->render_row( $i, $row );
					}
					?>
				</div>
				<button type="button" class="button imagint-tb-add"><?php esc_html_e( 'Add condition', 'elementor-addon' ); ?></button>
				<template class="imagint-tb-row-template">
					<?php $this->render_row( '__i__', array( 'mode' => 'include', 'loc' => 'all', 'ids' => array() ) ); ?>
				</template>
				<p class="description imagint-tb-idhelp"><?php esc_html_e( 'Type a title (or an ID) in the search box and click a result to add it. You can add several.', 'elementor-addon' ); ?></p>

				<div class="imagint-tb-priority">
					<label for="imagint_tb_priority"><?php esc_html_e( 'Priority', 'elementor-addon' ); ?></label>
					<input type="number" name="imagint_tb_priority" id="imagint_tb_priority" value="<?php echo esc_attr( $priority ); ?>" min="0" step="1" class="small-text">
					<span class="description"><?php esc_html_e( 'Only used when two templates fit a page equally well: the higher number wins.', 'elementor-addon' ); ?></span>
				</div>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-header-only imagint-tb-scroll-box">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Header behavior', 'elementor-addon' ); ?></h3>
				<label class="imagint-tb-check">
					<input type="checkbox" name="imagint_tb_sticky" value="1" <?php checked( $sticky ); ?>>
					<span><?php esc_html_e( 'Sticky header', 'elementor-addon' ); ?> <small><?php esc_html_e( 'Stays at the top while scrolling.', 'elementor-addon' ); ?></small></span>
				</label>
				<label class="imagint-tb-check">
					<input type="checkbox" name="imagint_tb_scroll" value="1" class="imagint-tb-scroll-toggle" <?php checked( $scroll ); ?>>
					<span><?php esc_html_e( 'Change the background after scrolling', 'elementor-addon' ); ?> <small><?php esc_html_e( 'Also turns Sticky header on.', 'elementor-addon' ); ?></small></span>
				</label>
				<div class="imagint-tb-scroll-options">
					<div class="imagint-tb-inline">
						<label for="imagint_tb_scroll_at"><?php esc_html_e( 'Change after', 'elementor-addon' ); ?></label>
						<input type="number" name="imagint_tb_scroll_at" id="imagint_tb_scroll_at" value="<?php echo esc_attr( $scroll_at ); ?>" min="1" max="2000" step="1" class="small-text"> px
						<span class="description"><?php esc_html_e( '50 is a good start. Use 100 or more if your top section is tall.', 'elementor-addon' ); ?></span>
					</div>
					<div class="imagint-tb-inline">
						<label for="imagint_tb_scroll_bg"><?php esc_html_e( 'Background color', 'elementor-addon' ); ?></label>
						<input type="color" name="imagint_tb_scroll_bg" id="imagint_tb_scroll_bg" value="<?php echo esc_attr( $scroll_bg ); ?>">
						<span class="description"><?php esc_html_e( 'Replaces the background of the header\'s top-level container.', 'elementor-addon' ); ?></span>
					</div>
					<label class="imagint-tb-check">
						<input type="checkbox" name="imagint_tb_scroll_shadow" value="1" <?php checked( $scroll_sh ); ?>>
						<span><?php esc_html_e( 'Add a soft shadow under the header after scrolling', 'elementor-addon' ); ?></span>
					</label>
				</div>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-loop-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a loop item', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Loop Item is the design of ONE post card. It is not shown anywhere on its own, so it needs no condition. Build it with Elementor using the Post Title, Post Content, Post Excerpt, Post Featured Image and Post Meta widgets, then open a Loop Grid or Loop Carousel widget and pick it under Item Template. It must be published.', 'elementor-addon' ); ?>
				</p>
				<div class="imagint-tb-inline">
					<label for="imagint_tb_preview_w"><?php esc_html_e( 'Editor preview width', 'elementor-addon' ); ?></label>
					<input type="number" name="imagint_tb_preview_w" id="imagint_tb_preview_w" value="<?php echo esc_attr( $preview_w ); ?>" min="0" max="1600" step="10" class="small-text"> px
					<span class="description"><?php esc_html_e( 'Shows the card at a realistic width while you design it (editor only, not the site). 0 = full width.', 'elementor-addon' ); ?></span>
				</div>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-section-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a section', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Section is a reusable block. It is not shown anywhere on its own, so it needs no condition. Build it with Elementor, publish it, then show it wherever you like: add the Section Template widget and pick it from the list, or paste the shortcode below into any page, post or text widget. Edit it here and every place that shows it changes.', 'elementor-addon' ); ?>
				</p>
				<?php if ( 'auto-draft' !== $post->post_status ) : ?>
					<p class="imagint-tb-inline">
						<label for="imagint_tb_section_code"><?php esc_html_e( 'Shortcode', 'elementor-addon' ); ?></label>
						<input type="text" id="imagint_tb_section_code" class="regular-text code" readonly value="<?php echo esc_attr( '[' . self::SECTION_SHORTCODE . ' id="' . (int) $post->ID . '"]' ); ?>" onclick="this.select();">
					</p>
				<?php else : ?>
					<p class="imagint-tb-note"><?php esc_html_e( 'Save the template once and its shortcode appears here.', 'elementor-addon' ); ?></p>
				<?php endif; ?>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-single-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a single post template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Single Post template is the page of one post. It replaces the page body of the posts you pick under "Where to show it" (the theme header and footer stay, or your Header / Footer templates are used). Build it with the Post Title, Post Content, Post Featured Image, Post Meta and Loop widgets. A loop card opens it when its link uses the dynamic tag "Post URL". It must be published and built with Elementor.', 'elementor-addon' ); ?>
				</p>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-product-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a single product template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Single Product template is the page of one WooCommerce product. It replaces the page body of the products you pick under "Where to show it": "All Products" for every product, "Posts in specific Product categories" for one category, or "Specific pages / posts" for chosen products. The theme header and footer stay, or your Header / Footer templates are used. Build it with the Post Title, Post Featured Image, Post Content, WooCommerce Add to Cart, Breadcrumbs and Share Buttons widgets. If no Single Product template matches, a Single Post template (if any) or the theme\'s own product page is used. It must be published and built with Elementor.', 'elementor-addon' ); ?>
				</p>
				<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
					<p class="imagint-tb-note"><strong><?php esc_html_e( 'WooCommerce is not active on this site, so this template will not be used.', 'elementor-addon' ); ?></strong></p>
				<?php endif; ?>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-prodcat-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a product category template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Product Category template is the page of a WooCommerce product category. It replaces the page body of the categories you pick under "Where to show it": "All Product categories archives" or "Specific Product categories archives (by ID)". On those pages it is used instead of your Product Archive / Shop template; every other shop page keeps the Product Archive / Shop template. Build it with a Post Title set to "Archive heading", a Post Excerpt set to "Archive description" and a Loop Grid with Source "Current query" and a product Loop Item. It must be published and built with Elementor.', 'elementor-addon' ); ?>
				</p>
				<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
					<p class="imagint-tb-note"><strong><?php esc_html_e( 'WooCommerce is not active on this site, so this template will not be used.', 'elementor-addon' ); ?></strong></p>
				<?php endif; ?>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-author-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using an author archive template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'An Author Archive template is the page body of every author page (the list of posts by one author). It needs no condition. Build it with Elementor: a Post Title set to "Archive heading" for the author\'s name, a Post Excerpt set to "Archive description" for their biography (from the user profile), and a Loop Grid with Query source set to "Current query (blog, archive, search)". It must be published and built with Elementor. If you publish more than one, the newest is used.', 'elementor-addon' ); ?>
				</p>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-date-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a date archive template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Date Archive template is the page body of every year, month and day page (the list of posts from that period). It needs no condition. Build it with Elementor: a Post Title set to "Archive heading" for the date (for example "December 2026") and a Loop Grid with Query source set to "Current query (blog, archive, search)". It must be published and built with Elementor. If you publish more than one, the newest is used.', 'elementor-addon' ); ?>
				</p>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-search-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a search results template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A Search Results template is the page body of every site search. It needs no condition. Build it with Elementor: add a Heading with the dynamic tag "Search Query" (or "Search Results Count"), a Search Form widget for a new search, and a Loop Grid with Query source set to "Current query (blog, archive, search)". It must be published and built with Elementor. If you publish more than one, the newest is used.', 'elementor-addon' ); ?>
				</p>
			</section>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-notfound-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Using a 404 template', 'elementor-addon' ); ?></h3>
				<p class="imagint-tb-note">
					<?php esc_html_e( 'A 404 Page template is the page body shown when a page or post cannot be found. It needs no condition and the page still answers with a real 404 status. Build it with Elementor: a Heading, a short message, a button back home, and optionally a Search Form widget. It must be published and built with Elementor. If you publish more than one, the newest is used.', 'elementor-addon' ); ?>
				</p>
			</section>

			<?php $this->render_popup_section( $post ); ?>

			<section class="imagint-tb-section imagint-tb-field imagint-tb-preview-only">
				<h3 class="imagint-tb-title"><?php esc_html_e( 'Editor preview', 'elementor-addon' ); ?></h3>
				<div class="imagint-tb-inline">
					<label for="imagint_tb_preview_pt"><?php esc_html_e( 'Preview post type', 'elementor-addon' ); ?></label>
					<select name="imagint_tb_preview_pt" id="imagint_tb_preview_pt">
						<option value=""><?php esc_html_e( 'Automatic (newest blog post; newest product for a Single Product template)', 'elementor-addon' ); ?></option>
						<?php foreach ( $pv_types as $slug => $obj ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $pv['type'], $slug ); ?>><?php echo esc_html( $obj->labels->name . ' (' . $slug . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<p class="description"><?php esc_html_e( 'The editor shows the newest post of this type, so the dynamic widgets (title, image, excerpt, meta) fill with real data from your custom post type and its ACF fields. Visitors always see each real post.', 'elementor-addon' ); ?></p>

				<div class="imagint-tb-field">
					<strong class="imagint-tb-sub"><?php esc_html_e( 'Preview post (optional)', 'elementor-addon' ); ?></strong>
					<div class="imagint-tb-picker imagint-tb-prev-picker">
						<input type="hidden" class="imagint-tb-prev-id" name="imagint_tb_preview_post" value="<?php echo esc_attr( $pv['post'] ? $pv['post'] : '' ); ?>">
						<div class="imagint-tb-chips">
							<?php if ( $pv_post ) : ?>
								<span class="imagint-tb-chip" data-id="<?php echo esc_attr( $pv_post->ID ); ?>"><span class="imagint-tb-chip-t"><?php echo esc_html( get_the_title( $pv_post ) ); ?></span> <small>#<?php echo esc_html( $pv_post->ID ); ?></small><button type="button" class="imagint-tb-chip-x" aria-label="<?php esc_attr_e( 'Remove', 'elementor-addon' ); ?>">&times;</button></span>
							<?php endif; ?>
						</div>
						<input type="search" class="imagint-tb-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search a post by title or ID…', 'elementor-addon' ); ?>">
						<ul class="imagint-tb-results" hidden></ul>
					</div>
					<p class="description"><?php esc_html_e( 'Pick one exact post to preview (only posts of the chosen type are listed). Leave empty to use the newest one.', 'elementor-addon' ); ?></p>
				</div>
			</section>

		</div>
		<?php
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['imagint_tb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['imagint_tb_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$types = self::types();
		$type  = isset( $_POST['imagint_tb_type'] ) ? sanitize_key( wp_unslash( $_POST['imagint_tb_type'] ) ) : 'header';
		if ( ! isset( $types[ $type ] ) ) {
			$type = 'header';
		}
		update_post_meta( $post_id, self::META_TYPE, $type );

		$locations = self::flat_locations();
		$rows      = array();
		$raw       = isset( $_POST['imagint_tb_cond'] ) && is_array( $_POST['imagint_tb_cond'] )
			? wp_unslash( $_POST['imagint_tb_cond'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized below.
			: array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$loc = isset( $row['loc'] ) ? sanitize_text_field( $row['loc'] ) : '';
			if ( ! isset( $locations[ $loc ] ) ) {
				continue;
			}
			$ids = array();
			if ( $locations[ $loc ]['ids'] && isset( $row['ids'] ) ) {
				$ids = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( $row['ids'] ) ) ) ) ) );
			}
			$rows[] = array(
				'mode' => ( isset( $row['mode'] ) && 'exclude' === $row['mode'] ) ? 'exclude' : 'include',
				'loc'  => $loc,
				'ids'  => $ids,
			);
		}
		// A loop item or a section is picked in a widget (or shortcode), never by "Display on". Search Results, 404,
		// Author Archive and Date Archive templates are matched by the page itself, so their condition is fixed.
		$fixed = self::fixed_locations();
		if ( in_array( $type, array( 'loop-item', 'section' ), true ) ) {
			$rows = array();
		} elseif ( isset( $fixed[ $type ] ) ) {
			$rows = array( array( 'mode' => 'include', 'loc' => $fixed[ $type ], 'ids' => array() ) );
		}
		update_post_meta( $post_id, self::META_CONDITIONS, $rows );

		if ( 'loop-item' === $type ) {
			$pw = isset( $_POST['imagint_tb_preview_w'] ) ? absint( wp_unslash( $_POST['imagint_tb_preview_w'] ) ) : 400;
			update_post_meta( $post_id, self::META_PREVIEW_W, max( 0, min( 1600, $pw ) ) );
		}

		if ( in_array( $type, array( 'loop-item', 'single', 'single-product' ), true ) ) {
			$pv_types = get_post_types( array( 'public' => true ) );
			unset( $pv_types['attachment'], $pv_types[ self::CPT ] );
			$pt = isset( $_POST['imagint_tb_preview_pt'] ) ? sanitize_key( wp_unslash( $_POST['imagint_tb_preview_pt'] ) ) : '';
			$pt = isset( $pv_types[ $pt ] ) ? $pt : '';
			$pp = isset( $_POST['imagint_tb_preview_post'] ) ? absint( wp_unslash( $_POST['imagint_tb_preview_post'] ) ) : 0;
			$pp_post = $pp ? get_post( $pp ) : null;
			if ( ! $pp_post || ! isset( $pv_types[ $pp_post->post_type ] ) || ( $pt && $pp_post->post_type !== $pt ) ) {
				$pp = 0;
			}
			update_post_meta( $post_id, self::META_PREVIEW_PT, $pt );
			update_post_meta( $post_id, self::META_PREVIEW_ID, $pp );
		}

		if ( 'popup' === $type ) {
			$raw_popup = isset( $_POST['imagint_tb_popup'] ) && is_array( $_POST['imagint_tb_popup'] )
				? wp_unslash( $_POST['imagint_tb_popup'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned in sanitize_popup().
				: array();
			update_post_meta( $post_id, self::META_POPUP, self::sanitize_popup( $raw_popup ) );
			if ( ! empty( $_POST['imagint_tb_popup_reset'] ) ) {
				delete_post_meta( $post_id, self::META_OPENS );
				delete_post_meta( $post_id, self::META_CLICKS );
			}
		}

		$priority = isset( $_POST['imagint_tb_priority'] ) ? absint( wp_unslash( $_POST['imagint_tb_priority'] ) ) : 10;
		update_post_meta( $post_id, self::META_PRIORITY, $priority );

		if ( 'header' === $type && ! empty( $_POST['imagint_tb_scroll'] ) ) {
			update_post_meta( $post_id, self::META_SCROLL, 1 );
		} else {
			delete_post_meta( $post_id, self::META_SCROLL );
		}

		$scroll_at = isset( $_POST['imagint_tb_scroll_at'] ) ? absint( wp_unslash( $_POST['imagint_tb_scroll_at'] ) ) : 50;
		update_post_meta( $post_id, self::META_SCROLL_AT, max( 1, min( 2000, $scroll_at ? $scroll_at : 50 ) ) );

		$scroll_bg = isset( $_POST['imagint_tb_scroll_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['imagint_tb_scroll_bg'] ) ) : '';
		update_post_meta( $post_id, self::META_SCROLL_BG, $scroll_bg ? $scroll_bg : '#ffffff' );

		if ( ! empty( $_POST['imagint_tb_scroll_shadow'] ) ) {
			update_post_meta( $post_id, self::META_SCROLL_SH, 1 );
		} else {
			delete_post_meta( $post_id, self::META_SCROLL_SH );
		}

		if ( 'header' === $type && ! empty( $_POST['imagint_tb_sticky'] ) ) {
			update_post_meta( $post_id, self::META_STICKY, 1 );
		} else {
			delete_post_meta( $post_id, self::META_STICKY );
		}
	}
}
