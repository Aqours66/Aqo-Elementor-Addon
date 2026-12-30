<?php
/**
 * Loop Query trait
 *
 * Everything the Loop Grid and Loop Carousel widgets share:
 *
 *  - the Query controls (posts, current archive query, related posts,
 *    manual IDs, ACF relationship field) and the WP_Query builder,
 *  - the Item Template control (any Elementor template, e.g. a Loop Item,
 *    or a built-in card when no template is chosen),
 *  - the built-in card markup and its Style controls,
 *  - rendering of the items inside a normal WordPress loop, so dynamic tags
 *    inside a template read the current post.
 *
 * The code itself lives in includes/loop-query/ (filter state, controls, card
 * style, query builder, rendering); this trait only holds the shared state and
 * pulls those parts together, so the widgets still just `use Imagint_Loop_Query`.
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

require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-filter.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-controls.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-card-style.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-product-sources.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-builder.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/loop-query/trait-loop-render.php';

trait Imagint_Loop_Query {
	use Imagint_Loop_Query_Filter,
	    Imagint_Loop_Query_Controls,
	    Imagint_Loop_Query_Card_Style,
	    Imagint_Loop_Query_Product_Sources,
	    Imagint_Loop_Query_Builder,
	    Imagint_Loop_Query_Render;

	/** Filled while answering an AJAX request: array( 'doc' => int, 'ctx' => int ). */
	protected $loop_ajax = array();

	/** Extra tax_query clause set by the Loop Taxonomy Filter (or null). */
	protected $loop_filter = null;

	protected $loop_filter_tax = '';

	/** Comma separated term ids chosen in the filter ('' when none). */
	protected $loop_filter_term = '';

	/** 'or' or 'and': how several chosen terms combine. */
	protected $loop_filter_rel = 'or';

	/** meta_query clause set by the Loop Taxonomy Filter's ACF / custom field mode (or null). */
	protected $loop_mf = null;

	/** Which filter widget set it (array( doc, id, keys )), so "Load more" can ask for the same filter again. */
	protected $loop_mf_ref = array();

	/** Product Filters state (see Imagint_Product_Filter::normalize()), or an empty array. */
	protected $loop_pf = array();

	/** Sort key set by the Loop Dropdown Filter (see Imagint_Loop_Ajax::sort_options()), or ''. */
	protected $loop_sort = '';

	/** True while the Product Filters counts are worked out: the query then returns every matching ID and nothing else. */
	protected $loop_ids_only = false;
}
