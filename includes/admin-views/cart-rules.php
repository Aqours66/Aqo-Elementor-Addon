<?php
/**
 * Admin view: Cart rules (a section of the WooCommerce screen).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cr_data    = Imagint_Cart_Rules::get();
$cr_templates = Imagint_Cart_Rules::templates();
$cr_tpl_js    = array();
foreach ( $cr_templates as $cr_tpl_key => $cr_tpl ) {
	$cr_tpl_js[ $cr_tpl_key ] = array(
		'rule'  => $cr_tpl['rule'],
		'focus' => $cr_tpl['focus'],
	);
}
$cr_actions = Imagint_Cart_Rules::actions();
$cr_state   = isset( $_GET['cart_rules'] ) ? sanitize_key( wp_unslash( $_GET['cart_rules'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
$cr_symbol  = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';

// Choices for the "when" fields.
$cr_roles = function_exists( 'wp_roles' ) ? wp_roles()->get_names() : array();

$cr_cats = array();
$cr_terms = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
	)
);
if ( ! is_wp_error( $cr_terms ) ) {
	foreach ( $cr_terms as $cr_term ) {
		$cr_depth                  = count( get_ancestors( $cr_term->term_id, 'product_cat', 'taxonomy' ) );
		$cr_cats[ $cr_term->term_id ] = str_repeat( '— ', $cr_depth ) . $cr_term->name;
	}
	// Keep children under their parent: sort by the full path of names.
	$cr_paths = array();
	foreach ( $cr_terms as $cr_term ) {
		$cr_chain = array_reverse( get_ancestors( $cr_term->term_id, 'product_cat', 'taxonomy' ) );
		$cr_chain[] = $cr_term->term_id;
		$cr_names = array();
		foreach ( $cr_chain as $cr_id ) {
			$cr_t       = get_term( $cr_id, 'product_cat' );
			$cr_names[] = $cr_t && ! is_wp_error( $cr_t ) ? $cr_t->name : '';
		}
		$cr_paths[ $cr_term->term_id ] = strtolower( implode( '/', $cr_names ) );
	}
	asort( $cr_paths );
	$cr_sorted = array();
	foreach ( array_keys( $cr_paths ) as $cr_id ) {
		$cr_sorted[ $cr_id ] = $cr_cats[ $cr_id ];
	}
	$cr_cats = $cr_sorted;
}

// Tags.
$cr_tags  = array();
$cr_tterm = get_terms(
	array(
		'taxonomy'   => 'product_tag',
		'hide_empty' => false,
		'orderby'    => 'name',
	)
);
if ( ! is_wp_error( $cr_tterm ) ) {
	foreach ( $cr_tterm as $cr_term ) {
		$cr_tags[ $cr_term->term_id ] = $cr_term->name;
	}
}

// Brands (WooCommerce 9.6+ has them built in; the box is hidden when the site has none).
$cr_brands = array();
if ( taxonomy_exists( 'product_brand' ) ) {
	$cr_bterm = get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	if ( ! is_wp_error( $cr_bterm ) ) {
		foreach ( $cr_bterm as $cr_term ) {
			$cr_brands[ $cr_term->term_id ] = $cr_term->name;
		}
	}
}

// Attribute values, grouped by attribute: value is "pa_color:12".
$cr_attr_groups = array();
if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
	foreach ( (array) wc_get_attribute_taxonomies() as $cr_attr ) {
		$cr_tax = wc_attribute_taxonomy_name( $cr_attr->attribute_name );
		if ( ! taxonomy_exists( $cr_tax ) ) {
			continue;
		}
		$cr_aterms = get_terms(
			array(
				'taxonomy'   => $cr_tax,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $cr_aterms ) || ! $cr_aterms ) {
			continue;
		}
		$cr_group = array(
			'label' => $cr_attr->attribute_label ? $cr_attr->attribute_label : $cr_attr->attribute_name,
			'terms' => array(),
		);
		foreach ( $cr_aterms as $cr_term ) {
			$cr_group['terms'][ $cr_tax . ':' . $cr_term->term_id ] = $cr_term->name;
		}
		$cr_attr_groups[] = $cr_group;
	}
}

// Shipping classes.
$cr_classes = array();
if ( function_exists( 'WC' ) && WC()->shipping() ) {
	foreach ( (array) WC()->shipping()->get_shipping_classes() as $cr_class ) {
		$cr_classes[ (string) $cr_class->term_id ] = $cr_class->name;
	}
}

// Shipping methods: types (all Flat rate) and one method of a zone (Malaysia - Self Pickup).
$cr_methods = Imagint_Cart_Rules::shipping_method_choices();

/**
 * The <option> list of the shipping method boxes.
 *
 * @param array $selected  Saved keys.
 * @param bool  $with_free Add "any rate that costs nothing" (the hide rule only).
 */
$cr_method_options = function ( $selected, $with_free ) use ( $cr_methods ) {
	$selected = array_map( 'strval', (array) $selected );
	if ( $with_free ) {
		?>
		<option value="__free" <?php selected( in_array( '__free', $selected, true ) ); ?>><?php esc_html_e( 'Any free method (costs 0, pickup not included)', 'elementor-addon' ); ?></option>
		<?php
	}
	if ( $cr_methods['types'] ) {
		?>
		<optgroup label="<?php esc_attr_e( 'Method type (every place)', 'elementor-addon' ); ?>">
			<?php foreach ( $cr_methods['types'] as $key => $title ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( (string) $key, $selected, true ) ); ?>><?php echo esc_html( $title ); ?></option>
			<?php endforeach; ?>
		</optgroup>
		<?php
	}
	if ( $cr_methods['places'] ) {
		?>
		<optgroup label="<?php esc_attr_e( 'One method of a shipping zone', 'elementor-addon' ); ?>">
			<?php foreach ( $cr_methods['places'] as $key => $title ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( (string) $key, $selected, true ) ); ?>><?php echo esc_html( $title ); ?></option>
			<?php endforeach; ?>
		</optgroup>
		<?php
	}
};

$cr_countries = array();
if ( function_exists( 'WC' ) && WC()->countries ) {
	$cr_countries = WC()->countries->get_shipping_countries();
	if ( ! $cr_countries ) {
		$cr_countries = WC()->countries->get_countries();
	}
}

/**
 * Condition cards. A condition is shown only when it has a value (or after "Add condition"), so a rule
 * lists just what it uses. The field names are the same as before.
 */
$cr_cond_open = function ( $key, $label, $group, $active ) {
	?>
	<div class="eaa-cr-cond" data-cond="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $label ); ?>" data-group="<?php echo esc_attr( $group ); ?>"<?php echo $active ? '' : ' hidden'; ?>>
		<div class="eaa-cr-cond-head">
			<span class="eaa-cr-cond-title"><?php echo esc_html( $label ); ?></span>
			<button type="button" class="button-link eaa-cr-cond-x" title="<?php esc_attr_e( 'Remove this condition', 'elementor-addon' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Remove this condition', 'elementor-addon' ); ?></span></button>
		</div>
	<?php
};
$cr_cond_close = function () {
	echo '</div>';
};

// Actions in groups, each with a one-line explanation shown under the picker.
$cr_action_groups = array(
	__( 'Discounts', 'elementor-addon' )     => array( 'discount_percent', 'discount_fixed', 'cart_tiers', 'qty_tiers', 'bogo' ),
	__( 'Extra costs', 'elementor-addon' )   => array( 'fee_fixed', 'fee_percent' ),
	__( 'Shipping', 'elementor-addon' )      => array( 'free_shipping', 'shipping_add', 'hide_shipping' ),
	__( 'Payment', 'elementor-addon' )       => array( 'hide_payment' ),
	__( 'Offers', 'elementor-addon' )        => array( 'order_bump' ),
	__( 'Gifts and tax', 'elementor-addon' ) => array( 'free_gift', 'tax_exempt' ),
	__( 'Coupons', 'elementor-addon' )       => array( 'coupon' ),
	__( 'Checkout limits', 'elementor-addon' ) => array( 'block_minimum' ),
);
$cr_action_help = array(
	'discount_percent' => __( 'Takes a percent off the cart, or off only the matching items.', 'elementor-addon' ),
	'discount_fixed'   => __( 'Takes a fixed amount off the cart, or off only the matching items.', 'elementor-addon' ),
	'cart_tiers'       => __( 'Spend more, save more in one rule: for example a cart of RM200 gets 5% off and a cart of RM500 gets 10% off. Put every level in the same rule.', 'elementor-addon' ),
	'qty_tiers'        => __( 'Buy more of a product, pay less for it: for example 3 or more pieces 5% off, 10 or more 10% off.', 'elementor-addon' ),
	'bogo'             => __( 'Buy X get Y: in every group the cheapest items are free or cheaper.', 'elementor-addon' ),
	'fee_fixed'        => __( 'Adds a fixed cost to the cart, such as a small order fee.', 'elementor-addon' ),
	'fee_percent'      => __( 'Adds a cost that is a percent of the cart.', 'elementor-addon' ),
	'free_shipping'    => __( 'Every shipping method costs 0 (pickup stays as it is).', 'elementor-addon' ),
	'shipping_add'     => __( 'Adds a fixed amount to every shipping method, such as a Sabah surcharge.', 'elementor-addon' ),
	'hide_payment'     => __( 'Hides some payment methods at checkout, or shows only the ones you pick. The customer is never left without a method.', 'elementor-addon' ),
	'hide_shipping'    => __( 'Hides some shipping methods, or shows only the ones you pick. The customer is never left without a method.', 'elementor-addon' ),
	'order_bump'       => __( 'Shows a tick box above the Place order button, for example "Add this for RM9", while the conditions match.', 'elementor-addon' ),
	'free_gift'        => __( 'Adds a product at 0 to the cart while the conditions match.', 'elementor-addon' ),
	'tax_exempt'       => __( 'No tax for the user roles you pick, for example Wholesale customers.', 'elementor-addon' ),
	'coupon'           => __( 'When the conditions match and the order is paid, a one-time coupon is created for the customer to use on their next order.', 'elementor-addon' ),
	'block_minimum'    => __( 'Customers cannot check out until the cart reaches a minimum order value or a minimum number of pieces. Add "Who is buying" or "User meta / customer group" under When to give one group its own minimum, for example RM500 for wholesale.', 'elementor-addon' ),
);
// A worked example under each action.
$cr_examples = array(
	'discount_percent' => __( 'Example: 10, with “Cart total at least 200”, gives 10% off orders of RM200 or more.', 'elementor-addon' ),
	'discount_fixed' => __( 'Example: 15 takes RM15 off the cart.', 'elementor-addon' ),
	'cart_tiers' => __( 'Example: two lines, 200 = 5 and 500 = 10.', 'elementor-addon' ),
	'qty_tiers' => __( 'Example: two lines, 3 = 5 and 10 = 10.', 'elementor-addon' ),
	'bogo' => __( 'Example: buy 2, get 1, discount 100 means every third item is free.', 'elementor-addon' ),
	'fee_fixed' => __( 'Example: 2 adds RM2 to small orders, with “Cart total at most 30”.', 'elementor-addon' ),
	'fee_percent' => __( 'Example: 3 adds 3% of the cart.', 'elementor-addon' ),
	'free_shipping' => __( 'Example: add “Cart total at least 150” for free shipping over RM150.', 'elementor-addon' ),
	'shipping_add' => __( 'Example: 10 adds RM10 for East Malaysia, with a state condition.', 'elementor-addon' ),
	'hide_payment' => __( 'Example: hide cash on delivery when the cart is at least 500.', 'elementor-addon' ),
	'hide_shipping' => __( 'Example: hide same-day delivery for bulky categories.', 'elementor-addon' ),
	'order_bump' => __( 'Example: offer a RM9 cleaning cloth when shoes are in the cart.', 'elementor-addon' ),
	'free_gift' => __( 'Example: a free tote bag, with “Cart total at least 200”.', 'elementor-addon' ),
	'tax_exempt' => __( 'Example: pick the Wholesale role.', 'elementor-addon' ),
	'coupon' => __( 'Example: spend RM300 now, get RM20 off the next order.', 'elementor-addon' ),
	'block_minimum' => __( 'Example: a minimum of 50 stops orders below RM50.', 'elementor-addon' ),
);
foreach ( $cr_examples as $cr_key => $cr_example ) {
	$cr_action_help[ $cr_key ] .= ' ' . $cr_example;
}
$cr_amount_for = array();
foreach ( $cr_actions as $cr_key => $cr_meta ) {
	if ( 'none' !== $cr_meta[2] ) {
		$cr_amount_for[] = $cr_key;
	}
}

/**
 * One rule. $i is the field index (the script renumbers it on save).
 *
 * @param array|null $rule Rule, or null for the blank template row.
 * @param string     $i    Index used in the field names.
 */
$cr_render_row = function ( $rule, $i ) use ( $cr_actions, $cr_action_groups, $cr_action_help, $cr_amount_for, $cr_symbol, $cr_roles, $cr_cats, $cr_countries, $cr_tags, $cr_brands, $cr_attr_groups, $cr_classes, $cr_method_options, $cr_cond_open, $cr_cond_close ) {
	$blank = null === $rule;
	$rule  = $blank ? Imagint_Cart_Rules::blank_rule() : $rule;
	$name  = 'rules[' . $i . ']';
	$unit  = isset( $cr_actions[ $rule['action'] ] ) ? $cr_actions[ $rule['action'] ][2] : 'percent';
	$kind  = isset( $cr_actions[ $rule['action'] ] ) ? $cr_actions[ $rule['action'] ][1] : 'discount';

	// Hide a block unless the chosen action is one of those listed.
	$for = function ( $actions ) use ( $rule ) {
		return in_array( $rule['action'], explode( ' ', $actions ), true ) ? '' : ' hidden';
	};
	$has = function ( $key ) use ( $rule ) {
		return ! empty( $rule[ $key ] );
	};

	$act_total = '' !== $rule['min_subtotal'] || '' !== $rule['max_subtotal'];
	$act_pay   = ! empty( $rule['payment_methods'] );
	$act_meta  = '' !== $rule['meta_key'];
	$act_hist  = '' !== $rule['hist_min_orders'] || '' !== $rule['hist_max_orders'] || '' !== $rule['hist_min_spent'] || '' !== $rule['hist_max_spent'];
	$act_cpn   = ! empty( $rule['cart_coupons'] );
	$act_qty   = '' !== $rule['min_qty'] || '' !== $rule['max_qty'];
	$act_dates = '' !== $rule['date_from'] || '' !== $rule['date_to'];
	$act_sched = ! empty( $rule['days'] ) || '' !== $rule['time_from'] || '' !== $rule['time_to'];
	$act_limit = '' !== $rule['limit_total'] || '' !== $rule['limit_customer'];
	// How often the rule has been used so far (only worth asking when there is a total limit).
	$cr_used   = ! $blank && $act_limit && '' !== $rule['limit_total'] && '' !== $rule['uid'] ? Imagint_Cart_Rules::usage_count( $rule['uid'] ) : null;
	$cr_stat   = ! $blank && '' !== $rule['uid'] ? Imagint_Cart_Rules::stats_line( $rule['uid'] ) : null;
	$act_who   = 'all' !== $rule['who'];
	$act_place = ! empty( $rule['countries'] ) || '' !== $rule['states'] || '' !== $rule['postcodes'];
	?>
	<li class="eaa-cr-row<?php echo $rule['enabled'] ? '' : ' is-off'; ?><?php echo $blank ? '' : ' is-collapsed'; ?>" data-unit="<?php echo esc_attr( $unit ); ?>" data-kind="<?php echo esc_attr( $kind ); ?>" data-action="<?php echo esc_attr( $rule['action'] ); ?>">
		<div class="eaa-cr-head">
			<button type="button" class="button-link eaa-cr-drag" title="<?php esc_attr_e( 'Drag to change the order', 'elementor-addon' ); ?>"><span class="dashicons dashicons-menu" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Drag to change the order', 'elementor-addon' ); ?></span></button>
			<span class="eaa-am-move">
				<button type="button" class="button-link eaa-cr-up"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move up', 'elementor-addon' ); ?></span></button>
				<button type="button" class="button-link eaa-cr-down"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move down', 'elementor-addon' ); ?></span></button>
			</span>
			<label class="eaa-switch" title="<?php esc_attr_e( 'Switch this rule on or off', 'elementor-addon' ); ?>">
				<input type="checkbox" class="eaa-cr-enabled" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $rule['enabled'] ); ?> />
				<span class="eaa-switch-slider"></span>
			</label>
			<div class="eaa-cr-title">
				<input type="text" class="eaa-cr-name" name="<?php echo esc_attr( $name ); ?>[name]" value="<?php echo esc_attr( $rule['name'] ); ?>" placeholder="<?php esc_attr_e( 'Rule name, shown to the customer. Example: 10% off orders over RM500', 'elementor-addon' ); ?>" aria-label="<?php esc_attr_e( 'Rule name', 'elementor-addon' ); ?>" />
				<span class="eaa-cr-sum"></span>
				<?php if ( $cr_stat ) : ?>
					<span class="eaa-cr-stats"<?php echo '' !== $cr_stat['title'] ? ' title="' . esc_attr( $cr_stat['title'] ) . '"' : ''; ?>><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span><?php echo esc_html( $cr_stat['text'] ); ?></span>
				<?php endif; ?>
			</div>
			<button type="button" class="button eaa-cr-toggle" aria-expanded="<?php echo $blank ? 'true' : 'false'; ?>"><span class="eaa-cr-toggle-open"><?php esc_html_e( 'Edit', 'elementor-addon' ); ?></span><span class="eaa-cr-toggle-close"><?php esc_html_e( 'Done', 'elementor-addon' ); ?></span></button>
			<button type="button" class="button-link eaa-cr-dup" title="<?php esc_attr_e( 'Make a copy of this rule (the copy is switched off until you switch it on)', 'elementor-addon' ); ?>"><?php esc_html_e( 'Duplicate', 'elementor-addon' ); ?></button>
			<button type="button" class="button-link button-link-delete eaa-cr-del"><?php esc_html_e( 'Remove', 'elementor-addon' ); ?></button>
		</div>

		<div class="eaa-cr-body">
			<?php // 1. Then. ?>
			<section class="eaa-cr-sec">
				<h3 class="eaa-cr-sec-title"><span class="eaa-cr-num">1</span><?php esc_html_e( 'What should happen', 'elementor-addon' ); ?></h3>
				<div class="eaa-cr-field">
					<select class="eaa-cr-action" name="<?php echo esc_attr( $name ); ?>[action]" aria-label="<?php esc_attr_e( 'What happens', 'elementor-addon' ); ?>">
						<?php foreach ( $cr_action_groups as $group_label => $group_keys ) : ?>
							<optgroup label="<?php echo esc_attr( $group_label ); ?>">
								<?php foreach ( $group_keys as $key ) : ?>
									<?php $meta = $cr_actions[ $key ]; ?>
									<option value="<?php echo esc_attr( $key ); ?>" data-unit="<?php echo esc_attr( $meta[2] ); ?>" data-kind="<?php echo esc_attr( $meta[1] ); ?>" data-help="<?php echo esc_attr( isset( $cr_action_help[ $key ] ) ? $cr_action_help[ $key ] : '' ); ?>" <?php selected( $rule['action'], $key ); ?>><?php echo esc_html( $meta[0] ); ?></option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
					<span class="description eaa-cr-action-help"><?php echo esc_html( isset( $cr_action_help[ $rule['action'] ] ) ? $cr_action_help[ $rule['action'] ] : '' ); ?></span>
				</div>

				<div class="eaa-cr-opts">
					<div class="eaa-cr-field eaa-cr-opt" data-for="<?php echo esc_attr( implode( ' ', $cr_amount_for ) ); ?>"<?php echo $for( implode( ' ', $cr_amount_for ) ); ?>>
						<label>
							<span class="eaa-cr-unit-percent"<?php echo 'percent' === $unit ? '' : ' hidden'; ?>><?php esc_html_e( 'Percent (%)', 'elementor-addon' ); ?></span>
							<span class="eaa-cr-unit-money"<?php echo 'money' === $unit ? '' : ' hidden'; ?>><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Amount (%s)', 'elementor-addon' ), $cr_symbol ) ); ?></span>
						</label>
						<input type="text" class="eaa-cr-amount-input" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[amount]" value="<?php echo esc_attr( $rule['amount'] ); ?>" placeholder="10" />
					</div>
					<div class="eaa-cr-field eaa-cr-opt" data-for="discount_percent cart_tiers"<?php echo $for( 'discount_percent cart_tiers' ); ?>>
						<label><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Biggest discount (%s)', 'elementor-addon' ), $cr_symbol ) ); ?></label>
						<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[max_discount]" value="<?php echo esc_attr( $rule['max_discount'] ); ?>" placeholder="<?php esc_attr_e( 'No limit', 'elementor-addon' ); ?>" />
					</div>
					<div class="eaa-cr-field eaa-cr-opt" data-for="discount_percent discount_fixed cart_tiers"<?php echo $for( 'discount_percent discount_fixed cart_tiers' ); ?>>
						<label><?php esc_html_e( 'Taken from', 'elementor-addon' ); ?></label>
						<select name="<?php echo esc_attr( $name ); ?>[scope]">
							<option value="cart" <?php selected( $rule['scope'], 'cart' ); ?>><?php esc_html_e( 'The whole cart', 'elementor-addon' ); ?></option>
							<option value="matching" <?php selected( $rule['scope'], 'matching' ); ?>><?php esc_html_e( 'Only the matching items', 'elementor-addon' ); ?></option>
						</select>
						<span class="description"><?php esc_html_e( '"Only the matching items" uses the product, category, tag, brand, attribute and shipping class conditions below to choose the items. The totals in the conditions then count only those items.', 'elementor-addon' ); ?></span>
					</div>
					<div class="eaa-cr-field eaa-cr-opt" data-for="fee_fixed fee_percent"<?php echo $for( 'fee_fixed fee_percent' ); ?>>
						<label class="eaa-cr-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[taxable]" value="1" <?php checked( $rule['taxable'] ); ?> /> <?php esc_html_e( 'Add tax on top of this cost', 'elementor-addon' ); ?></label>
					</div>

					<div class="eaa-cr-field eaa-cr-opt" data-for="discount_percent discount_fixed cart_tiers bogo qty_tiers"<?php echo $for( 'discount_percent discount_fixed cart_tiers bogo qty_tiers' ); ?>>
						<label class="eaa-cr-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[exclude_sale]" value="1" <?php checked( $rule['exclude_sale'] ); ?> /> <?php esc_html_e( 'Do not discount items that are on sale', 'elementor-addon' ); ?></label>
						<span class="description"><?php esc_html_e( 'Only full-price items get the discount. The totals in the conditions still count the whole cart.', 'elementor-addon' ); ?></span>
					</div>

					<?php // Quantity levels. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="qty_tiers"<?php echo $for( 'qty_tiers' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Quantity levels (one per line)', 'elementor-addon' ); ?></label>
								<textarea rows="4" name="<?php echo esc_attr( $name ); ?>[tiers]" placeholder="3 = 5&#10;10 = 10"><?php echo esc_textarea( $rule['tiers'] ); ?></textarea>
								<span class="description"><?php esc_html_e( 'Write "pieces = value". 3 = 5 and 10 = 10 means 5 off from 3 pieces and 10 off from 10 pieces. Each product is counted on its own and gets the highest level it reaches.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'The value is', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[tier_type]">
									<option value="percent" <?php selected( $rule['tier_type'], 'percent' ); ?>><?php esc_html_e( 'Percent (%) off the product', 'elementor-addon' ); ?></option>
									<option value="fixed" <?php selected( $rule['tier_type'], 'fixed' ); ?>><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Amount (%s) off each piece', 'elementor-addon' ), $cr_symbol ) ); ?></option>
								</select>
								<span class="description"><?php esc_html_e( 'Which products count: the ones picked in the product, category, tag, brand, attribute and shipping class conditions below. With none, every product counts.', 'elementor-addon' ); ?></span>
							</div>
						</div>
					</div>

					<?php // Cart total levels. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="cart_tiers"<?php echo $for( 'cart_tiers' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Cart total levels (one per line)', 'elementor-addon' ); ?></label>
								<textarea rows="4" name="<?php echo esc_attr( $name ); ?>[levels]" placeholder="200 = 5&#10;500 = 10"><?php echo esc_textarea( $rule['levels'] ); ?></textarea>
								<span class="description"><?php esc_html_e( 'Write "cart total = value". 200 = 5 and 500 = 10 means 5 off for a cart of 200 or more and 10 off for a cart of 500 or more. The highest level the cart reaches is used, so one rule is enough for all the levels.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'The value is', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[level_type]">
									<option value="percent" <?php selected( $rule['level_type'], 'percent' ); ?>><?php esc_html_e( 'Percent (%) off', 'elementor-addon' ); ?></option>
									<option value="fixed" <?php selected( $rule['level_type'], 'fixed' ); ?>><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Amount (%s) off', 'elementor-addon' ), $cr_symbol ) ); ?></option>
								</select>
								<span class="description"><?php esc_html_e( 'The cart total is what the customer sees (items only). To count it after coupons and other discounts, add the condition "Cart total" and set "Count the total". To count and discount only some items, set "Taken from" to the matching items and add an "Items in the cart" condition. The cart reminder shows the next level; {amount} and {discount} work in the reminder text.', 'elementor-addon' ); ?></span>
							</div>
						</div>
					</div>

					<?php // Buy X get Y. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="bogo"<?php echo $for( 'bogo' ); ?>>
						<div class="eaa-cr-four">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Customer buys (items)', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>[bogo_buy]" value="<?php echo esc_attr( $rule['bogo_buy'] ); ?>" placeholder="2" />
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Customer gets (items)', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>[bogo_get]" value="<?php echo esc_attr( $rule['bogo_get'] ); ?>" placeholder="1" />
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Discount on those (%)', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[bogo_percent]" value="<?php echo esc_attr( $rule['bogo_percent'] ); ?>" placeholder="100" />
								<span class="description"><?php esc_html_e( '100 = free.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label class="eaa-cr-check eaa-cr-check--pad"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[bogo_repeat]" value="1" <?php checked( $rule['bogo_repeat'] ); ?> /> <?php esc_html_e( 'Repeat for every group', 'elementor-addon' ); ?></label>
							</div>
						</div>
						<span class="description"><?php esc_html_e( 'Buy 2 get 1 free: the cheapest item in each group of 3 is free, so 6 items give 2 free. The customer has to add all the items (buy + get). Which items count: the product, category, tag, brand, attribute and shipping class conditions below. With none, every item counts.', 'elementor-addon' ); ?></span>
					</div>

					<?php // Order bump. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="order_bump"<?php echo $for( 'order_bump' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Product to offer', 'elementor-addon' ); ?></label>
								<select class="wc-product-search" name="<?php echo esc_attr( $name ); ?>[bump_product]" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'elementor-addon' ); ?>" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true">
									<?php if ( '' !== $rule['bump_product'] ) : ?>
										<?php $cr_bump = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $rule['bump_product'] ) : null; ?>
										<option value="<?php echo esc_attr( (int) $rule['bump_product'] ); ?>" selected="selected"><?php echo $cr_bump ? wp_kses_post( $cr_bump->get_formatted_name() ) : esc_html( '#' . (int) $rule['bump_product'] ); ?></option>
									<?php endif; ?>
								</select>
								<span class="description"><?php esc_html_e( 'A simple product, or one variation. Not shown if it is already in the cart.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Offer price', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[bump_price]" value="<?php echo esc_attr( $rule['bump_price'] ); ?>" placeholder="9" />
								<span class="description"><?php esc_html_e( 'Enter it the same way as your product prices. Blank = the normal price.', 'elementor-addon' ); ?></span>
							</div>
						</div>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Tick box text', 'elementor-addon' ); ?></label>
							<input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[bump_text]" value="<?php echo esc_attr( $rule['bump_text'] ); ?>" placeholder="<?php esc_attr_e( 'Add {product} for only {price}', 'elementor-addon' ); ?>" />
						</div>
					</div>

					<?php // Free gift. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="free_gift"<?php echo $for( 'free_gift' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Gift product', 'elementor-addon' ); ?></label>
								<select class="wc-product-search" name="<?php echo esc_attr( $name ); ?>[gift_product]" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'elementor-addon' ); ?>" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true">
									<?php if ( '' !== $rule['gift_product'] ) : ?>
										<?php $cr_gift = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $rule['gift_product'] ) : null; ?>
										<option value="<?php echo esc_attr( (int) $rule['gift_product'] ); ?>" selected="selected"><?php echo $cr_gift ? wp_kses_post( $cr_gift->get_formatted_name() ) : esc_html( '#' . (int) $rule['gift_product'] ); ?></option>
									<?php endif; ?>
								</select>
								<span class="description"><?php esc_html_e( 'A simple product, or one variation. It must be in stock. The customer cannot remove it or change its quantity.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Gift quantity', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>[gift_qty]" value="<?php echo esc_attr( $rule['gift_qty'] ); ?>" placeholder="1" />
								<span class="description"><?php esc_html_e( 'Add the threshold as the condition "Cart total" below. The gift itself does not count in any total.', 'elementor-addon' ); ?></span>
							</div>
						</div>
					</div>

					<?php // Coupon for the next order. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="coupon"<?php echo $for( 'coupon' ); ?>>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>[uid]" value="<?php echo esc_attr( $rule['uid'] ); ?>" />
						<div class="eaa-cr-four">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'The coupon gives', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[coupon_type]">
									<option value="percent" <?php selected( $rule['coupon_type'], 'percent' ); ?>><?php esc_html_e( 'Percent (%) off', 'elementor-addon' ); ?></option>
									<option value="fixed" <?php selected( $rule['coupon_type'], 'fixed' ); ?>><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Fixed amount (%s) off', 'elementor-addon' ), $cr_symbol ) ); ?></option>
								</select>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Value', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[coupon_amount]" value="<?php echo esc_attr( $rule['coupon_amount'] ); ?>" placeholder="10" />
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Valid for (days)', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>[coupon_days]" value="<?php echo esc_attr( $rule['coupon_days'] ); ?>" placeholder="30" />
								<span class="description"><?php esc_html_e( '0 = never expires.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Coupon minimum spend (%s)', 'elementor-addon' ), $cr_symbol ) ); ?></label>
								<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[coupon_min]" value="<?php echo esc_attr( $rule['coupon_min'] ); ?>" placeholder="<?php esc_attr_e( 'No minimum', 'elementor-addon' ); ?>" />
							</div>
						</div>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Coupon code starts with', 'elementor-addon' ); ?></label>
								<input type="text" name="<?php echo esc_attr( $name ); ?>[coupon_prefix]" value="<?php echo esc_attr( $rule['coupon_prefix'] ); ?>" placeholder="THANKS" />
								<span class="description"><?php esc_html_e( 'Each customer gets their own code, like THANKS-K7P2QX.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Give the coupon', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[coupon_when]">
									<option value="paid" <?php selected( $rule['coupon_when'], 'paid' ); ?>><?php esc_html_e( 'When the order is paid (Processing)', 'elementor-addon' ); ?></option>
									<option value="completed" <?php selected( $rule['coupon_when'], 'completed' ); ?>><?php esc_html_e( 'When the order is Completed', 'elementor-addon' ); ?></option>
								</select>
							</div>
						</div>
						<label class="eaa-cr-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[coupon_email]" value="1" <?php checked( $rule['coupon_email'] ); ?> /> <?php esc_html_e( 'Only this customer can use it (locked to their billing email)', 'elementor-addon' ); ?></label>
						<label class="eaa-cr-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[coupon_once]" value="1" <?php checked( $rule['coupon_once'] ); ?> /> <?php esc_html_e( 'Give it only once per customer (matched by billing email)', 'elementor-addon' ); ?></label>
						<span class="description"><?php esc_html_e( 'The coupon can be used one time. The customer sees it on the thank you page and in the order email, and you find it under Marketing > Coupons. Use the conditions below for the rule, for example Cart total at least 300. The conditions are checked when the customer places the order.', 'elementor-addon' ); ?></span>
					</div>

					<?php // Minimum order: block checkout. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="block_minimum"<?php echo $for( 'block_minimum' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'The minimum is', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[block_by]">
									<option value="amount" <?php selected( $rule['block_by'], 'amount' ); ?>><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'An order value (%s)', 'elementor-addon' ), $cr_symbol ) ); ?></option>
									<option value="qty" <?php selected( $rule['block_by'], 'qty' ); ?>><?php esc_html_e( 'A number of pieces', 'elementor-addon' ); ?></option>
								</select>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Minimum', 'elementor-addon' ); ?></label>
								<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[block_min]" value="<?php echo esc_attr( $rule['block_min'] ); ?>" placeholder="100" />
								<span class="description"><?php esc_html_e( 'Order value: the items in the cart as the customer sees them (shipping and free gifts are not counted). Pieces: all items added together.', 'elementor-addon' ); ?></span>
							</div>
						</div>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Message to the customer', 'elementor-addon' ); ?></label>
								<input type="text" name="<?php echo esc_attr( $name ); ?>[block_message]" value="<?php echo esc_attr( $rule['block_message'] ); ?>" placeholder="<?php esc_attr_e( 'The minimum order is {minimum}. Add {missing} more to check out.', 'elementor-addon' ); ?>" />
								<span class="description"><?php esc_html_e( '{minimum} is the minimum, {current} what the cart has now and {missing} what is still needed. Leave empty for the text shown in the box.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Count the order value', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[block_basis]">
									<option value="before" <?php selected( $rule['block_basis'], 'before' ); ?>><?php esc_html_e( 'Before discounts', 'elementor-addon' ); ?></option>
									<option value="after" <?php selected( $rule['block_basis'], 'after' ); ?>><?php esc_html_e( 'After coupons and discounts', 'elementor-addon' ); ?></option>
								</select>
								<span class="description"><?php esc_html_e( 'Only for an order value. "After" means a coupon can bring the customer back under the minimum.', 'elementor-addon' ); ?></span>
							</div>
						</div>
						<span class="description"><?php esc_html_e( 'The customer sees the message in the cart and at checkout, the checkout button is removed from the cart, and the order cannot be placed (classic and block checkout). If several minimums of the same kind are not reached, only the biggest one is shown. Without conditions the minimum applies to every customer.', 'elementor-addon' ); ?></span>
					</div>

					<?php // Hide shipping methods. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="hide_shipping"<?php echo $for( 'hide_shipping' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'What to do', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[hide_mode]">
									<option value="hide" <?php selected( $rule['hide_mode'], 'hide' ); ?>><?php esc_html_e( 'Hide the methods I pick', 'elementor-addon' ); ?></option>
									<option value="only" <?php selected( $rule['hide_mode'], 'only' ); ?>><?php esc_html_e( 'Show only the methods I pick (when one is available)', 'elementor-addon' ); ?></option>
								</select>
								<span class="description"><?php esc_html_e( 'To show only Free Shipping when it is available: choose "Show only" and pick "Free shipping". While it is not available, the other methods stay.', 'elementor-addon' ); ?></span>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Shipping methods', 'elementor-addon' ); ?></label>
								<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[hide_methods][]">
									<?php $cr_method_options( $rule['hide_methods'], true ); ?>
								</select>
								<span class="description"><?php esc_html_e( 'Hold Ctrl (Cmd on Mac) to pick several.', 'elementor-addon' ); ?></span>
							</div>
						</div>
					</div>

					<?php // Hide payment methods. ?>
					<div class="eaa-cr-opt eaa-cr-opt--wide" data-for="hide_payment"<?php echo $for( 'hide_payment' ); ?>>
						<div class="eaa-cr-two">
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'What to do', 'elementor-addon' ); ?></label>
								<select name="<?php echo esc_attr( $name ); ?>[hide_pay_mode]">
									<option value="hide" <?php selected( $rule['hide_pay_mode'], 'hide' ); ?>><?php esc_html_e( 'Hide the methods I pick', 'elementor-addon' ); ?></option>
									<option value="only" <?php selected( $rule['hide_pay_mode'], 'only' ); ?>><?php esc_html_e( 'Show only the methods I pick (when one is available)', 'elementor-addon' ); ?></option>
								</select>
							</div>
							<div class="eaa-cr-field">
								<label><?php esc_html_e( 'Payment methods', 'elementor-addon' ); ?></label>
								<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[hide_pay_methods][]">
									<?php foreach ( Imagint_Cart_Rules::payment_gateway_choices() as $gateway_id => $gateway_title ) : ?>
										<option value="<?php echo esc_attr( $gateway_id ); ?>" <?php selected( in_array( (string) $gateway_id, array_map( 'strval', (array) $rule['hide_pay_methods'] ), true ) ); ?>><?php echo esc_html( $gateway_title ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="description"><?php esc_html_e( 'Hold Ctrl (Cmd on Mac) to pick several.', 'elementor-addon' ); ?></span>
							</div>
						</div>
					</div>

					<p class="description eaa-cr-opt eaa-cr-opt--wide" data-for="tax_exempt"<?php echo $for( 'tax_exempt' ); ?>><?php esc_html_e( 'Add the condition "Who is buying", choose "Certain user roles" and pick the roles (or add "User meta / customer group" with a value). Those customers pay no tax in the shop, cart and checkout (shipping tax too). Without roles the rule does nothing, so nobody is made tax exempt by mistake.', 'elementor-addon' ); ?></p>
				</div>

				<div class="eaa-cr-field eaa-cr-opt eaa-cr-stop" data-for="<?php echo esc_attr( implode( ' ', array_diff( array_keys( $cr_actions ), array( 'block_minimum', 'order_bump' ) ) ) ); ?>"<?php echo $for( implode( ' ', array_diff( array_keys( $cr_actions ), array( 'block_minimum', 'order_bump' ) ) ) ); ?>>
					<label class="eaa-cr-check"><input type="checkbox" class="eaa-cr-stop-input" name="<?php echo esc_attr( $name ); ?>[stop]" value="1" <?php checked( $rule['stop'] ); ?> /> <?php esc_html_e( 'Stop processing other rules', 'elementor-addon' ); ?></label>
					<span class="description"><?php esc_html_e( 'When this rule applies, discounts, free shipping, free gifts and next-order coupons BELOW it in the list are skipped. Costs, minimum order, hidden shipping or payment methods and tax exemption still run.', 'elementor-addon' ); ?></span>
				</div>
			</section>

			<?php // 2. When. ?>
			<section class="eaa-cr-sec">
				<h3 class="eaa-cr-sec-title"><span class="eaa-cr-num">2</span><?php esc_html_e( 'When (all of these must match)', 'elementor-addon' ); ?></h3>
				<p class="eaa-cr-none description"><?php esc_html_e( 'No conditions yet: the rule applies to every cart. Use "Add a condition" to narrow it down.', 'elementor-addon' ); ?></p>

				<div class="eaa-cr-conds">
					<?php $cr_cond_open( 'total', sprintf( /* translators: %s: currency symbol */ __( 'Cart total (%s)', 'elementor-addon' ), $cr_symbol ), __( 'Cart', 'elementor-addon' ), $act_total ); ?>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'At least', 'elementor-addon' ); ?></label><input type="text" inputmode="decimal" data-pre="≥ " name="<?php echo esc_attr( $name ); ?>[min_subtotal]" value="<?php echo esc_attr( $rule['min_subtotal'] ); ?>" placeholder="500" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'At most', 'elementor-addon' ); ?></label><input type="text" inputmode="decimal" data-pre="≤ " name="<?php echo esc_attr( $name ); ?>[max_subtotal]" value="<?php echo esc_attr( $rule['max_subtotal'] ); ?>" placeholder="<?php esc_attr_e( 'Any', 'elementor-addon' ); ?>" /></div>
						</div>
						<?php // The first option has the value "all" so the summary line does not repeat it; it is saved as "before". ?>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Count the total', 'elementor-addon' ); ?></label>
							<select name="<?php echo esc_attr( $name ); ?>[total_basis]">
								<option value="all" <?php selected( $rule['total_basis'], 'before' ); ?>><?php esc_html_e( 'Before discounts', 'elementor-addon' ); ?></option>
								<option value="after" <?php selected( $rule['total_basis'], 'after' ); ?>><?php esc_html_e( 'After discounts', 'elementor-addon' ); ?></option>
							</select>
							<span class="description"><?php esc_html_e( '"After discounts" takes off the coupons and the discounts of the rules that count before discounts, so a customer who already got a discount may no longer reach the amount. Rules set to "After" do not count each other\'s discounts. For a discount on matching items only, the total of those items is used.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'cart_coupons', __( 'Coupon used in the cart', 'elementor-addon' ), __( 'Cart', 'elementor-addon' ), $act_cpn ); ?>
						<?php // The first option has the value "all" so the summary line does not repeat it; it is saved as "with". ?>
						<div class="eaa-cr-field">
							<select name="<?php echo esc_attr( $name ); ?>[cart_coupon_mode]">
								<option value="all" <?php selected( $rule['cart_coupon_mode'], 'with' ); ?>><?php esc_html_e( 'Apply only when one of these coupons is used', 'elementor-addon' ); ?></option>
								<option value="without" <?php selected( $rule['cart_coupon_mode'], 'without' ); ?>><?php esc_html_e( 'Do not apply when one of these coupons is used', 'elementor-addon' ); ?></option>
							</select>
						</div>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Coupon codes', 'elementor-addon' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $name ); ?>[cart_coupons]" value="<?php echo esc_attr( implode( ', ', (array) $rule['cart_coupons'] ) ); ?>" placeholder="welcome10, vip20" />
							<span class="description"><?php esc_html_e( 'Separate codes with commas. Use * for any coupon.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'payment', __( 'Payment method', 'elementor-addon' ), __( 'Cart', 'elementor-addon' ), $act_pay ); ?>
						<div class="eaa-cr-field">
							<select multiple size="4" name="<?php echo esc_attr( $name ); ?>[payment_methods][]">
								<?php foreach ( Imagint_Cart_Rules::payment_gateway_choices() as $gateway_id => $gateway_title ) : ?>
									<option value="<?php echo esc_attr( $gateway_id ); ?>" <?php selected( in_array( (string) $gateway_id, array_map( 'strval', (array) $rule['payment_methods'] ), true ) ); ?>><?php echo esc_html( $gateway_title ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="description"><?php esc_html_e( 'Hold Ctrl (Cmd on Mac) to pick several. The method is known at checkout, so the rule shows there when the customer picks it (the totals refresh when they change the method). On the cart page, before a method is picked, it does not apply. The Checkout block does not refresh the totals when the method changes; use the classic checkout for this.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'qty', __( 'Number of items', 'elementor-addon' ), __( 'Cart', 'elementor-addon' ), $act_qty ); ?>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'At least', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="≥ " name="<?php echo esc_attr( $name ); ?>[min_qty]" value="<?php echo esc_attr( $rule['min_qty'] ); ?>" placeholder="<?php esc_attr_e( 'Any', 'elementor-addon' ); ?>" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'At most', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="≤ " name="<?php echo esc_attr( $name ); ?>[max_qty]" value="<?php echo esc_attr( $rule['max_qty'] ); ?>" placeholder="<?php esc_attr_e( 'Any', 'elementor-addon' ); ?>" /></div>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'user_meta', __( 'User meta / customer group', 'elementor-addon' ), __( 'Customer and dates', 'elementor-addon' ), $act_meta ); ?>
						<?php // The first option has the value "all" so the summary line does not repeat it; it is saved as "is". ?>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'User meta key', 'elementor-addon' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $name ); ?>[meta_key]" value="<?php echo esc_attr( $rule['meta_key'] ); ?>" placeholder="membership_level" />
						</div>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field">
								<select name="<?php echo esc_attr( $name ); ?>[meta_op]">
									<option value="all" <?php selected( $rule['meta_op'], 'is' ); ?>><?php esc_html_e( 'Is (one of)', 'elementor-addon' ); ?></option>
									<option value="is_not" <?php selected( $rule['meta_op'], 'is_not' ); ?>><?php esc_html_e( 'Is not (any of)', 'elementor-addon' ); ?></option>
									<option value="not_empty" <?php selected( $rule['meta_op'], 'not_empty' ); ?>><?php esc_html_e( 'Has any value', 'elementor-addon' ); ?></option>
									<option value="empty" <?php selected( $rule['meta_op'], 'empty' ); ?>><?php esc_html_e( 'Is empty', 'elementor-addon' ); ?></option>
								</select>
							</div>
							<div class="eaa-cr-field">
								<input type="text" name="<?php echo esc_attr( $name ); ?>[meta_value]" value="<?php echo esc_attr( $rule['meta_value'] ); ?>" placeholder="gold, silver" />
							</div>
						</div>
						<span class="description"><?php esc_html_e( 'Use it for wholesale or membership levels stored in the customer\'s user meta. Separate several values with commas; capitals do not matter. Guests have no value. A plugin can supply the value with the imagint_cart_rules_user_meta filter.', 'elementor-addon' ); ?></span>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'history', __( 'Customer history (previous orders, total spent)', 'elementor-addon' ), __( 'Customer and dates', 'elementor-addon' ), $act_hist ); ?>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Previous orders, at least', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="orders ≥ " name="<?php echo esc_attr( $name ); ?>[hist_min_orders]" value="<?php echo esc_attr( $rule['hist_min_orders'] ); ?>" placeholder="1" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Previous orders, at most', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="orders ≤ " name="<?php echo esc_attr( $name ); ?>[hist_max_orders]" value="<?php echo esc_attr( $rule['hist_max_orders'] ); ?>" placeholder="<?php esc_attr_e( 'Any', 'elementor-addon' ); ?>" /></div>
						</div>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Total spent so far (%s), at least', 'elementor-addon' ), $cr_symbol ) ); ?></label><input type="text" inputmode="decimal" data-pre="spent ≥ " name="<?php echo esc_attr( $name ); ?>[hist_min_spent]" value="<?php echo esc_attr( $rule['hist_min_spent'] ); ?>" placeholder="1000" /></div>
							<div class="eaa-cr-field"><label><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Total spent so far (%s), at most', 'elementor-addon' ), $cr_symbol ) ); ?></label><input type="text" inputmode="decimal" data-pre="spent ≤ " name="<?php echo esc_attr( $name ); ?>[hist_max_spent]" value="<?php echo esc_attr( $rule['hist_max_spent'] ); ?>" placeholder="<?php esc_attr_e( 'Any', 'elementor-addon' ); ?>" /></div>
						</div>
						<span class="description"><?php esc_html_e( 'First order only: put 0 in "Previous orders, at most". Orders counted are the customer\'s Processing, On hold and Completed orders (not the one being placed); total spent is their paid orders with tax and shipping. Leave a box empty to not check it. Only a logged-in customer has a history: a guest counts as new, with no orders and nothing spent, so use "Who is buying" too if a rule must not reach guests.', 'elementor-addon' ); ?></span>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'who', __( 'Who is buying', 'elementor-addon' ), __( 'Customer and dates', 'elementor-addon' ), $act_who ); ?>
						<div class="eaa-cr-field">
							<select class="eaa-cr-who" name="<?php echo esc_attr( $name ); ?>[who]">
								<option value="all" <?php selected( $rule['who'], 'all' ); ?>><?php esc_html_e( 'Everyone', 'elementor-addon' ); ?></option>
								<option value="logged_in" <?php selected( $rule['who'], 'logged_in' ); ?>><?php esc_html_e( 'Logged-in customers', 'elementor-addon' ); ?></option>
								<option value="guest" <?php selected( $rule['who'], 'guest' ); ?>><?php esc_html_e( 'Guests (not logged in)', 'elementor-addon' ); ?></option>
								<option value="roles" <?php selected( $rule['who'], 'roles' ); ?>><?php esc_html_e( 'Certain user roles', 'elementor-addon' ); ?></option>
							</select>
						</div>
						<div class="eaa-cr-field eaa-cr-roles"<?php echo 'roles' === $rule['who'] ? '' : ' hidden'; ?>>
							<label><?php esc_html_e( 'Roles', 'elementor-addon' ); ?></label>
							<select multiple size="4" name="<?php echo esc_attr( $name ); ?>[roles][]">
								<?php foreach ( $cr_roles as $role_key => $role_name ) : ?>
									<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( in_array( $role_key, (array) $rule['roles'], true ) ); ?>><?php echo esc_html( translate_user_role( $role_name ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'dates', __( 'Dates', 'elementor-addon' ), __( 'Customer and dates', 'elementor-addon' ), $act_dates ); ?>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Starts on', 'elementor-addon' ); ?></label><input type="date" data-pre="<?php esc_attr_e( 'from ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[date_from]" value="<?php echo esc_attr( $rule['date_from'] ); ?>" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Ends on (day included)', 'elementor-addon' ); ?></label><input type="date" data-pre="<?php esc_attr_e( 'to ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[date_to]" value="<?php echo esc_attr( $rule['date_to'] ); ?>" /></div>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'schedule', __( 'Day and time', 'elementor-addon' ), __( 'Customer and dates', 'elementor-addon' ), $act_sched ); ?>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Days of the week', 'elementor-addon' ); ?></label>
							<div class="eaa-cr-days">
								<?php foreach ( array( 1, 2, 3, 4, 5, 6, 7 ) as $cr_day ) : ?>
									<label class="eaa-cr-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[days][]" value="<?php echo (int) $cr_day; ?>" <?php checked( in_array( $cr_day, array_map( 'intval', (array) $rule['days'] ), true ) ); ?> /> <?php echo esc_html( Imagint_Cart_Rules::day_name( $cr_day ) ); ?></label>
								<?php endforeach; ?>
							</div>
							<span class="description"><?php esc_html_e( 'Tick Sat and Sun for weekends only. Tick none for every day.', 'elementor-addon' ); ?></span>
						</div>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'From', 'elementor-addon' ); ?></label><input type="time" data-pre="<?php esc_attr_e( 'from ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[time_from]" value="<?php echo esc_attr( $rule['time_from'] ); ?>" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Until (not included)', 'elementor-addon' ); ?></label><input type="time" data-pre="<?php esc_attr_e( 'until ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[time_to]" value="<?php echo esc_attr( $rule['time_to'] ); ?>" /></div>
						</div>
						<span class="description"><?php esc_html_e( 'Happy hour: from 14:00 until 17:00. The time is the shop\'s time (Settings > General > Timezone), and 14:00 until 17:00 stops at 17:00. An end earlier than the start crosses midnight (22:00 until 02:00; the days are then the day it starts). Leave the times empty to use the whole day.', 'elementor-addon' ); ?></span>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'limits', __( 'Usage limit', 'elementor-addon' ), __( 'Limits', 'elementor-addon' ), $act_limit ); ?>
						<div class="eaa-cr-two eaa-cr-two--tight">
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Most uses of this rule', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="<?php esc_attr_e( 'max ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[limit_total]" value="<?php echo esc_attr( $rule['limit_total'] ); ?>" placeholder="<?php esc_attr_e( 'No limit', 'elementor-addon' ); ?>" /></div>
							<div class="eaa-cr-field"><label><?php esc_html_e( 'Most uses per customer', 'elementor-addon' ); ?></label><input type="text" inputmode="numeric" data-pre="<?php esc_attr_e( 'per customer ', 'elementor-addon' ); ?>" name="<?php echo esc_attr( $name ); ?>[limit_customer]" value="<?php echo esc_attr( $rule['limit_customer'] ); ?>" placeholder="<?php esc_attr_e( 'No limit', 'elementor-addon' ); ?>" /></div>
						</div>
						<?php if ( null !== $cr_used ) : ?>
							<p class="description"><strong><?php echo esc_html( sprintf( /* translators: 1: times used so far, 2: most uses */ __( 'Used so far: %1$d of %2$d.', 'elementor-addon' ), (int) $cr_used, (int) $rule['limit_total'] ) ); ?></strong></p>
						<?php endif; ?>
						<span class="description"><?php esc_html_e( 'A use is an order that got this rule and is Processing, On hold or Completed. A cancelled, failed or refunded order gives the use back. One use per customer: use 1. A logged-in customer is recognised by their account, a guest by the billing email (once it is typed at checkout). Only orders placed after this update are counted, an order still waiting for payment is not, and "Test a cart" checks the total limit but not the per-customer one.', 'elementor-addon' ); ?></span>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'ship_methods', __( 'Shipping method picked', 'elementor-addon' ), __( 'Shipping', 'elementor-addon' ), $has( 'ship_methods' ) ); ?>
						<div class="eaa-cr-field">
							<select multiple size="5" name="<?php echo esc_attr( $name ); ?>[ship_methods][]">
								<?php $cr_method_options( $rule['ship_methods'], false ); ?>
							</select>
							<span class="description"><?php esc_html_e( 'Example: only when the customer picks Self Pickup. For "Make shipping free" and "Add a cost to shipping" it limits the rule to those methods.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'place', __( 'Shipping place', 'elementor-addon' ), __( 'Shipping', 'elementor-addon' ), $act_place ); ?>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Country', 'elementor-addon' ); ?></label>
							<select multiple size="4" name="<?php echo esc_attr( $name ); ?>[countries][]">
								<?php foreach ( $cr_countries as $code => $country_name ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( in_array( $code, (array) $rule['countries'], true ) ); ?>><?php echo esc_html( $country_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'State codes', 'elementor-addon' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $name ); ?>[states]" value="<?php echo esc_attr( $rule['states'] ); ?>" placeholder="SBH, SWK, LBN" />
							<span class="description"><?php esc_html_e( 'Malaysia: JHR KDH KTN MLK NSN PHG PRK PLS PNG SBH SWK SGR TRG KUL LBN PJY', 'elementor-addon' ); ?></span>
						</div>
						<div class="eaa-cr-field">
							<label><?php esc_html_e( 'Postcodes', 'elementor-addon' ); ?></label>
							<textarea rows="2" name="<?php echo esc_attr( $name ); ?>[postcodes]" placeholder="88000-91309, 93000-98859"><?php echo esc_textarea( $rule['postcodes'] ); ?></textarea>
							<span class="description"><?php esc_html_e( 'Single code (50450), range (88000-91309) or start (88*), separated by commas.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'products', __( 'Cart has these products', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'products' ) ); ?>
						<div class="eaa-cr-field">
							<select class="wc-product-search" multiple="multiple" name="<?php echo esc_attr( $name ); ?>[products][]" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'elementor-addon' ); ?>" data-action="woocommerce_json_search_products_and_variations">
								<?php foreach ( (array) $rule['products'] as $cr_pid ) : ?>
									<?php $cr_product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $cr_pid ) : null; ?>
									<option value="<?php echo esc_attr( (int) $cr_pid ); ?>" selected="selected"><?php echo $cr_product ? wp_kses_post( $cr_product->get_formatted_name() ) : esc_html( '#' . (int) $cr_pid ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="description"><?php esc_html_e( 'Type at least 3 letters. A variable product counts all its variations.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'cats', __( 'Cart has a product from these categories', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'cats' ) ); ?>
						<div class="eaa-cr-field">
							<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[cats][]">
								<?php foreach ( $cr_cats as $cat_id => $cat_name ) : ?>
									<option value="<?php echo esc_attr( $cat_id ); ?>" <?php selected( in_array( (int) $cat_id, array_map( 'intval', (array) $rule['cats'] ), true ) ); ?>><?php echo esc_html( $cat_name ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="description"><?php esc_html_e( 'Hold Ctrl (Cmd on Mac) to pick several.', 'elementor-addon' ); ?></span>
						</div>
					<?php $cr_cond_close(); ?>

					<?php $cr_cond_open( 'tags', __( 'Cart has a product with these tags', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'tags' ) ); ?>
						<div class="eaa-cr-field">
							<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[tags][]">
								<?php foreach ( $cr_tags as $tag_id => $tag_name ) : ?>
									<option value="<?php echo esc_attr( $tag_id ); ?>" <?php selected( in_array( (int) $tag_id, array_map( 'intval', (array) $rule['tags'] ), true ) ); ?>><?php echo esc_html( $tag_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php $cr_cond_close(); ?>

					<?php if ( $cr_brands ) : ?>
						<?php $cr_cond_open( 'brands', __( 'Cart has a product from these brands', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'brands' ) ); ?>
							<div class="eaa-cr-field">
								<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[brands][]">
									<?php foreach ( $cr_brands as $brand_id => $brand_name ) : ?>
										<option value="<?php echo esc_attr( $brand_id ); ?>" <?php selected( in_array( (int) $brand_id, array_map( 'intval', (array) $rule['brands'] ), true ) ); ?>><?php echo esc_html( $brand_name ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php $cr_cond_close(); ?>
					<?php endif; ?>

					<?php if ( $cr_attr_groups ) : ?>
						<?php $cr_cond_open( 'attrs', __( 'Cart has a product with these attributes', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'attrs' ) ); ?>
							<div class="eaa-cr-field">
								<select multiple size="6" name="<?php echo esc_attr( $name ); ?>[attrs][]">
									<?php foreach ( $cr_attr_groups as $cr_group ) : ?>
										<optgroup label="<?php echo esc_attr( $cr_group['label'] ); ?>">
											<?php foreach ( $cr_group['terms'] as $attr_value => $attr_name ) : ?>
												<option value="<?php echo esc_attr( $attr_value ); ?>" <?php selected( in_array( (string) $attr_value, array_map( 'strval', (array) $rule['attrs'] ), true ) ); ?>><?php echo esc_html( $attr_name ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									<?php endforeach; ?>
								</select>
								<span class="description"><?php esc_html_e( 'Example: Color - Red. For a variable product only the value the customer chose counts.', 'elementor-addon' ); ?></span>
							</div>
						<?php $cr_cond_close(); ?>
					<?php endif; ?>

					<?php $cr_cond_open( 'ship_classes', __( 'Cart has a product with this shipping class', 'elementor-addon' ), __( 'Items in the cart', 'elementor-addon' ), $has( 'ship_classes' ) ); ?>
						<div class="eaa-cr-field">
							<select multiple size="5" name="<?php echo esc_attr( $name ); ?>[ship_classes][]">
								<option value="none" <?php selected( in_array( 'none', array_map( 'strval', (array) $rule['ship_classes'] ), true ) ); ?>><?php esc_html_e( 'No shipping class', 'elementor-addon' ); ?></option>
								<?php foreach ( $cr_classes as $class_id => $class_name ) : ?>
									<option value="<?php echo esc_attr( $class_id ); ?>" <?php selected( in_array( (string) $class_id, array_map( 'strval', (array) $rule['ship_classes'] ), true ) ); ?>><?php echo esc_html( $class_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php $cr_cond_close(); ?>
				</div>

				<div class="eaa-cr-addcond">
					<select class="eaa-cr-addcond-select" aria-label="<?php esc_attr_e( 'Add a condition', 'elementor-addon' ); ?>"></select>
					<span class="description"><?php esc_html_e( 'The "Items in the cart" conditions also choose the items that Buy X get Y, quantity levels and "only the matching items" discounts work on.', 'elementor-addon' ); ?></span>
				</div>
			</section>

			<?php // 3. Reminder. ?>
			<details class="eaa-cr-sec eaa-cr-remind"<?php echo '' !== $rule['reminder'] ? ' open' : ''; ?>>
				<summary><span class="eaa-cr-num">3</span><?php esc_html_e( 'Reminder in the cart (optional)', 'elementor-addon' ); ?></summary>
				<div class="eaa-cr-field">
					<input type="text" name="<?php echo esc_attr( $name ); ?>[reminder]" value="<?php echo esc_attr( $rule['reminder'] ); ?>" placeholder="<?php esc_attr_e( 'Add {amount} more to get 10% off!', 'elementor-addon' ); ?>" aria-label="<?php esc_attr_e( 'Reminder text', 'elementor-addon' ); ?>" />
					<span class="description"><?php esc_html_e( 'Shown while the cart total is below the "at least" amount. {amount} becomes what is still missing, and {discount} what the next level gives (cart total levels). Leave empty for an automatic text.', 'elementor-addon' ); ?></span>
				</div>
			</details>
		</div>
	</li>
	<?php
};
?>
<?php if ( 'saved' === $cr_state ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Cart rules saved.', 'elementor-addon' ); ?></p></div>
<?php endif; ?>

<form method="post" id="eaa-cart-rules" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-settings eaa-cr">
	<input type="hidden" name="action" value="imagint_cart_rules_save" />
	<?php wp_nonce_field( Imagint_Cart_Rules::NONCE ); ?>

	<section class="eaa-list-group eaa-corners">
		<header class="eaa-list-head">
			<span class="dashicons dashicons-tag" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'Cart rules', 'elementor-addon' ); ?></h2>
		</header>
		<p class="eaa-list-note">
			<?php esc_html_e( 'Each rule says what should happen (a discount, a cost, free shipping, a free gift, hidden shipping methods, no tax...) and when. Click Edit on a rule to change it, drag the handle on its left (or use the arrows) to change the order, and use Duplicate to copy it. Under "When", add only the conditions you need; a rule without conditions applies to every cart. Discounts and costs show as their own line in the cart and checkout, named after the rule, and are worked out before coupons.', 'elementor-addon' ); ?>
		</p>

		<div class="eaa-cr-settings">
			<div class="eaa-cr-field">
				<label for="eaa-cr-stack"><?php esc_html_e( 'If several discounts match', 'elementor-addon' ); ?></label>
				<select id="eaa-cr-stack" name="stack">
					<option value="best" <?php selected( $cr_data['stack'], 'best' ); ?>><?php esc_html_e( 'Give only the biggest one (good for "spend more, save more" levels)', 'elementor-addon' ); ?></option>
					<option value="all" <?php selected( $cr_data['stack'], 'all' ); ?>><?php esc_html_e( 'Give all of them', 'elementor-addon' ); ?></option>
				</select>
				<span class="description"><?php esc_html_e( 'Costs and shipping rules always all apply.', 'elementor-addon' ); ?></span>
			</div>
			<div class="eaa-cr-field eaa-cr-field--check">
				<label class="eaa-cr-check"><input type="checkbox" name="nudge" value="1" <?php checked( 'yes', $cr_data['nudge'] ); ?> /> <?php esc_html_e( 'Show a "spend more to unlock" reminder in the cart and checkout', 'elementor-addon' ); ?></label>
			</div>
		</div>

		<?php
		$cr_all_stats = $cr_data['rules'] ? Imagint_Cart_Rules::rule_stats() : null;
		if ( $cr_all_stats && $cr_all_stats['rules'] ) :
			?>
			<p class="description eaa-cr-statnote">
				<?php esc_html_e( 'The line under each rule name counts orders that are Processing, On hold or Completed. Revenue is the order total minus refunds. The discount is counted from orders placed since this was added, older orders only count as uses and revenue. Numbers refresh when an order changes status.', 'elementor-addon' ); ?>
				<?php if ( ! empty( $cr_all_stats['capped'] ) ) : ?>
					<strong><?php echo esc_html( sprintf( /* translators: %d: number of newest orders counted */ __( 'Only the newest %d orders are counted.', 'elementor-addon' ), (int) Imagint_Cart_Rules::STATS_MAX_ORDERS ) ); ?></strong>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<p class="eaa-cr-empty"<?php echo $cr_data['rules'] ? ' hidden' : ''; ?>><?php esc_html_e( 'No rules yet. Click "Add a rule" to make your first one, or "Use a template" to start from an example.', 'elementor-addon' ); ?></p>

		<ol class="eaa-cr-list" id="eaa-cr-list">
			<?php foreach ( $cr_data['rules'] as $n => $cr_rule ) : ?>
				<?php $cr_render_row( $cr_rule, (string) $n ); ?>
			<?php endforeach; ?>
		</ol>

		<template id="eaa-cr-tpl">
			<?php $cr_render_row( null, '__i__' ); ?>
		</template>

		<div class="eaa-cr-tpls" id="eaa-cr-tpls" hidden>
			<p class="eaa-cr-tpls-note description"><?php esc_html_e( 'Pick an example to start from. It is added as a new rule that is switched off: change the amounts and the name to what you need, switch it on, then save.', 'elementor-addon' ); ?></p>
			<div class="eaa-cr-tpl-grid">
				<?php foreach ( $cr_templates as $cr_tpl_key => $cr_tpl ) : ?>
					<div class="eaa-cr-tpl-card">
						<strong><?php echo esc_html( $cr_tpl['title'] ); ?></strong>
						<span class="description"><?php echo esc_html( $cr_tpl['desc'] ); ?></span>
						<button type="button" class="button button-small eaa-cr-tpl-use" data-tpl="<?php echo esc_attr( $cr_tpl_key ); ?>"><?php esc_html_e( 'Use this template', 'elementor-addon' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="eaa-am-actions">
			<button type="button" class="button" id="eaa-cr-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add a rule', 'elementor-addon' ); ?></button>
			<button type="button" class="button" id="eaa-cr-tpl-toggle" aria-expanded="false" aria-controls="eaa-cr-tpls"><span class="dashicons dashicons-category" aria-hidden="true"></span> <?php esc_html_e( 'Use a template', 'elementor-addon' ); ?></button>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save cart rules', 'elementor-addon' ); ?></button>
		</div>
	</section>
</form>

<?php
// Which saved rules overlap, and who wins.
$cr_report = Imagint_Cart_Rules::overlap_report();
$cr_shown  = array_slice( $cr_report['pairs'], 0, 60 );
$cr_tones  = array(
	'win'     => __( 'One wins', 'elementor-addon' ),
	'depends' => __( 'Depends on cart', 'elementor-addon' ),
	'both'    => __( 'Both apply', 'elementor-addon' ),
);
?>
<section class="eaa-list-group eaa-corners eaa-cr" id="eaa-cr-overlap">
	<header class="eaa-list-head">
		<span class="dashicons dashicons-randomize" aria-hidden="true"></span>
		<h2><?php esc_html_e( 'Priority and conflicts', 'elementor-addon' ); ?></h2>
	</header>
	<p class="eaa-list-note">
		<?php esc_html_e( 'The list order is the priority: the top rule is #1. These saved rules can apply to the same cart. Rules that can never meet (different dates, countries, cart totals...) are not listed. Save to refresh.', 'elementor-addon' ); ?>
	</p>
	<div class="eaa-cr-test-body">
		<?php foreach ( $cr_report['warnings'] as $cr_warning ) : ?>
			<p class="eaa-cr-warning"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php echo esc_html( $cr_warning ); ?></p>
		<?php endforeach; ?>
		<?php if ( ! $cr_shown ) : ?>
			<p class="description"><?php esc_html_e( 'No overlapping rules.', 'elementor-addon' ); ?></p>
		<?php else : ?>
			<div class="eaa-cr-test-scroll">
				<table class="eaa-cr-test-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Rules that overlap', 'elementor-addon' ); ?></th>
							<th><?php esc_html_e( 'Result', 'elementor-addon' ); ?></th>
							<th><?php esc_html_e( 'Which one wins', 'elementor-addon' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $cr_shown as $cr_pair ) : ?>
							<tr>
								<td><strong><?php echo esc_html( '#' . $cr_pair['a'] . ' ' . $cr_pair['name_a'] ); ?></strong><br /><strong><?php echo esc_html( '#' . $cr_pair['b'] . ' ' . $cr_pair['name_b'] ); ?></strong></td>
								<td><span class="eaa-cr-tone eaa-cr-tone--<?php echo esc_attr( $cr_pair['tone'] ); ?>"><?php echo esc_html( $cr_tones[ $cr_pair['tone'] ] ); ?></span></td>
								<td><?php echo esc_html( $cr_pair['text'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ( count( $cr_report['pairs'] ) > count( $cr_shown ) ) : ?>
				<p class="description"><?php echo esc_html( sprintf( /* translators: 1: shown, 2: all */ __( 'Showing %1$d of %2$d overlaps.', 'elementor-addon' ), count( $cr_shown ), count( $cr_report['pairs'] ) ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>

<?php
// The "Test a cart" tool: made-up products and customer, checked against the saved rules.
$cr_base_country = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '';
?>
<section class="eaa-list-group eaa-corners eaa-cr" id="eaa-cr-test">
	<header class="eaa-list-head">
		<span class="dashicons dashicons-search" aria-hidden="true"></span>
		<h2><?php esc_html_e( 'Test a cart', 'elementor-addon' ); ?></h2>
	</header>
	<p class="eaa-list-note">
		<?php esc_html_e( 'Pick some products and a customer, and see which of your saved rules would apply, what they take off, and why the others do not. Nothing is added to a real cart. Save your rules first: the test uses the saved rules, not what is on the screen.', 'elementor-addon' ); ?>
	</p>
	<div class="eaa-cr-test-body">
		<div class="eaa-cr-test-lines" id="eaa-cr-test-lines"></div>
		<p><button type="button" class="button" id="eaa-cr-test-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add a product', 'elementor-addon' ); ?></button></p>

		<div class="eaa-cr-test-grid">
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-who"><?php esc_html_e( 'Customer', 'elementor-addon' ); ?></label>
				<select id="eaa-cr-test-who">
					<option value="guest"><?php esc_html_e( 'Guest (not logged in)', 'elementor-addon' ); ?></option>
					<?php foreach ( $cr_roles as $cr_role_key => $cr_role_name ) : ?>
						<option value="role:<?php echo esc_attr( $cr_role_key ); ?>" <?php selected( 'customer', $cr_role_key ); ?>><?php echo esc_html( sprintf( /* translators: %s: user role */ __( 'Logged in as %s', 'elementor-addon' ), translate_user_role( $cr_role_name ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-country"><?php esc_html_e( 'Ship to country', 'elementor-addon' ); ?></label>
				<select id="eaa-cr-test-country">
					<option value=""><?php esc_html_e( 'Not set', 'elementor-addon' ); ?></option>
					<?php foreach ( $cr_countries as $cr_code => $cr_country_name ) : ?>
						<option value="<?php echo esc_attr( $cr_code ); ?>" <?php selected( $cr_base_country, $cr_code ); ?>><?php echo esc_html( $cr_country_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-state"><?php esc_html_e( 'State code', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-cr-test-state" placeholder="SBH" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-postcode"><?php esc_html_e( 'Postcode', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-cr-test-postcode" placeholder="88000" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-method"><?php esc_html_e( 'Shipping method picked', 'elementor-addon' ); ?></label>
				<select id="eaa-cr-test-method">
					<option value=""><?php esc_html_e( 'Not picked', 'elementor-addon' ); ?></option>
					<?php if ( $cr_methods['places'] ) : ?>
						<optgroup label="<?php esc_attr_e( 'One method of a shipping zone', 'elementor-addon' ); ?>">
							<?php foreach ( $cr_methods['places'] as $cr_key => $cr_title ) : ?>
								<option value="<?php echo esc_attr( $cr_key ); ?>"><?php echo esc_html( $cr_title ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
				</select>
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-date"><?php esc_html_e( 'Pretend today is (optional)', 'elementor-addon' ); ?></label>
				<input type="date" id="eaa-cr-test-date" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-time"><?php esc_html_e( 'Pretend the time is (optional)', 'elementor-addon' ); ?></label>
				<input type="time" id="eaa-cr-test-time" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-coupons"><?php esc_html_e( 'Coupons used (optional)', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-cr-test-coupons" placeholder="welcome10" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-usermeta"><?php esc_html_e( 'User meta (optional, key=value)', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-cr-test-usermeta" placeholder="membership_level=gold" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-orders"><?php esc_html_e( 'Previous orders (logged-in customer)', 'elementor-addon' ); ?></label>
				<input type="text" inputmode="numeric" id="eaa-cr-test-orders" placeholder="0" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-spent"><?php esc_html_e( 'Total spent so far (logged-in customer)', 'elementor-addon' ); ?></label>
				<input type="text" inputmode="decimal" id="eaa-cr-test-spent" placeholder="0" />
			</div>
			<div class="eaa-cr-field">
				<label for="eaa-cr-test-payment"><?php esc_html_e( 'Payment method picked', 'elementor-addon' ); ?></label>
				<select id="eaa-cr-test-payment">
					<option value=""><?php esc_html_e( 'None yet', 'elementor-addon' ); ?></option>
					<?php foreach ( Imagint_Cart_Rules::payment_gateway_choices() as $gateway_id => $gateway_title ) : ?>
						<option value="<?php echo esc_attr( $gateway_id ); ?>"><?php echo esc_html( $gateway_title ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<p><button type="button" class="button button-primary" id="eaa-cr-test-run"><?php esc_html_e( 'Check the rules', 'elementor-addon' ); ?></button></p>
		<div id="eaa-cr-test-out" aria-live="polite"></div>
	</div>

	<template id="eaa-cr-test-line-tpl">
		<div class="eaa-cr-test-line">
			<select class="wc-product-search eaa-cr-test-product" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'elementor-addon' ); ?>" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true"><option></option></select>
			<input type="number" class="eaa-cr-test-qty" min="1" step="1" value="1" aria-label="<?php esc_attr_e( 'Quantity', 'elementor-addon' ); ?>" />
			<button type="button" class="button-link button-link-delete eaa-cr-test-x"><?php esc_html_e( 'Remove', 'elementor-addon' ); ?></button>
		</div>
	</template>
</section>

<style>
	/* Keeps the show/hide of the rule editor working even if a cached stylesheet is loaded. */
	#eaa-cart-rules [hidden] { display: none !important; }
	/* Priority number on every rule, following the order on screen. */
	#eaa-cr-list { counter-reset: eaa-cr-prio; }
	#eaa-cr-list > .eaa-cr-row { counter-increment: eaa-cr-prio; }
	#eaa-cr-list .eaa-cr-title::before { content: "#" counter(eaa-cr-prio); font-weight: 600; color: #646970; }
	.eaa-cr-tone { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 12px; font-weight: 600; white-space: nowrap; }
	.eaa-cr-tone--win { background: #e8f5e9; color: #1b5e20; }
	.eaa-cr-tone--depends { background: #fff4d6; color: #7a4f01; }
	.eaa-cr-tone--both { background: #e7f0fa; color: #0a4b78; }
	.eaa-cr-st--stopped { background: #fde8e8; color: #8a1f1f; }
	#eaa-cr-overlap { margin-top: 20px; }
	.eaa-cr-warning { background: #fff4d6; color: #5c3b00; padding: 8px 12px; border-radius: 4px; }
	#eaa-cart-rules .eaa-cr-days { display: flex; flex-wrap: wrap; gap: 4px 14px; margin: 4px 0; }
</style>

<script>
( function () {
	var form = document.getElementById( 'eaa-cart-rules' );
	if ( ! form ) { return; }
	var list = document.getElementById( 'eaa-cr-list' );
	var tpl = document.getElementById( 'eaa-cr-tpl' );
	var empty = form.querySelector( '.eaa-cr-empty' );
	var symbol = <?php echo wp_json_encode( $cr_symbol ); ?>;
	var L = {
		pick: <?php echo wp_json_encode( __( '+ Add a condition…', 'elementor-addon' ) ); ?>,
		whenAll: <?php echo wp_json_encode( __( 'Always', 'elementor-addon' ) ); ?>,
		when: <?php echo wp_json_encode( __( 'When', 'elementor-addon' ) ); ?>,
		off: <?php echo wp_json_encode( __( '(switched off)', 'elementor-addon' ) ); ?>,
		copy: <?php echo wp_json_encode( __( '(copy)', 'elementor-addon' ) ); ?>,
		pieces: <?php echo wp_json_encode( __( 'pieces', 'elementor-addon' ) ); ?>,
		stops: <?php echo wp_json_encode( __( 'Stops other rules', 'elementor-addon' ) ); ?>
	};
	var TPL = <?php echo wp_json_encode( $cr_tpl_js ); ?>;

	function each( nodes, fn ) { Array.prototype.forEach.call( nodes, fn ); }

	/** Short text of what a condition holds, for the summary line. */
	function condValue( cond ) {
		var parts = [];
		// Ticked boxes (the days of the week).
		var ticked = [];
		each( cond.querySelectorAll( 'input[type="checkbox"]:checked' ), function ( el ) {
			var lab = el.closest( 'label' );
			ticked.push( lab ? lab.textContent.trim() : el.value );
		} );
		if ( ticked.length ) { parts.push( ticked.join( ', ' ) ); }
		each( cond.querySelectorAll( 'input[type="text"], input[type="date"], input[type="time"], textarea' ), function ( el ) {
			if ( el.value.trim() !== '' && ! el.closest( '.select2-container' ) ) {
				parts.push( ( el.getAttribute( 'data-pre' ) || '' ) + el.value.trim() );
			}
		} );
		each( cond.querySelectorAll( 'select' ), function ( sel ) {
			if ( sel.multiple ) {
				var t = Array.prototype.map.call( sel.selectedOptions, function ( o ) { return o.textContent.trim(); } );
				if ( t.length ) { parts.push( t.length > 2 ? t.slice( 0, 2 ).join( ', ' ) + ' +' + ( t.length - 2 ) : t.join( ', ' ) ); }
			} else if ( sel.value !== 'all' && sel.selectedIndex > -1 ) {
				parts.push( sel.options[ sel.selectedIndex ].textContent.trim() );
			}
		} );
		return parts.join( ' ' );
	}

	function summarize( row ) {
		var sel = row.querySelector( '.eaa-cr-action' );
		var out = sel.options[ sel.selectedIndex ].textContent.trim();
		var amount = row.querySelector( '.eaa-cr-amount-input' );
		if ( amount && amount.value.trim() !== '' && ! amount.closest( '.eaa-cr-opt' ).hidden ) {
			out += ': ' + ( row.getAttribute( 'data-unit' ) === 'percent' ? amount.value.trim() + '%' : symbol + amount.value.trim() );
		}
		// A minimum order shows its minimum too, like "Block checkout...: RM100".
		if ( sel.value === 'block_minimum' ) {
			var bm = row.querySelector( '[name$="[block_min]"]' );
			var bb = row.querySelector( '[name$="[block_by]"]' );
			if ( bm && bm.value.trim() !== '' ) {
				out += ': ' + ( bb && bb.value === 'qty' ? bm.value.trim() + ' ' + L.pieces : symbol + bm.value.trim() );
			}
		}
		var chips = [];
		each( row.querySelectorAll( '.eaa-cr-cond:not([hidden])' ), function ( c ) {
			var v = condValue( c );
			chips.push( c.getAttribute( 'data-label' ) + ( v ? ' ' + v : '' ) );
		} );
		out += ' · ' + ( chips.length ? L.when + ' ' + chips.join( ', ' ) : L.whenAll );
		var stop = row.querySelector( '.eaa-cr-stop-input' );
		if ( stop && stop.checked && sel.value !== 'block_minimum' ) { out += ' · ' + L.stops; }
		var on = row.querySelector( '.eaa-cr-enabled' );
		if ( on && ! on.checked ) { out += ' ' + L.off; }
		row.querySelector( '.eaa-cr-sum' ).textContent = out;
	}

	/** Rebuild the "Add a condition" list: the conditions that are not shown yet, grouped. */
	function refreshAdd( row ) {
		var box = row.querySelector( '.eaa-cr-addcond-select' );
		var groups = {};
		var order = [];
		var action = row.querySelector( '.eaa-cr-action' ).value;
		var unused = { hide_shipping: 'ship_methods', hide_payment: 'payment' }[ action ];
		each( row.querySelectorAll( '.eaa-cr-cond[hidden]' ), function ( c ) {
			if ( c.getAttribute( 'data-cond' ) === unused ) { return; }
			var g = c.getAttribute( 'data-group' );
			if ( ! groups[ g ] ) { groups[ g ] = []; order.push( g ); }
			groups[ g ].push( c );
		} );
		box.innerHTML = '';
		var first = document.createElement( 'option' );
		first.value = '';
		first.textContent = L.pick;
		box.appendChild( first );
		order.forEach( function ( g ) {
			var og = document.createElement( 'optgroup' );
			og.label = g;
			groups[ g ].forEach( function ( c ) {
				var o = document.createElement( 'option' );
				o.value = c.getAttribute( 'data-cond' );
				o.textContent = c.getAttribute( 'data-label' );
				og.appendChild( o );
			} );
			box.appendChild( og );
		} );
		box.hidden = order.length === 0;
		row.querySelector( '.eaa-cr-none' ).hidden = row.querySelectorAll( '.eaa-cr-cond:not([hidden])' ).length > 0;
	}

	function sync( row ) {
		var on = row.querySelector( '.eaa-cr-enabled' );
		row.classList.toggle( 'is-off', on && ! on.checked );
		var sel = row.querySelector( '.eaa-cr-action' );
		var opt = sel.options[ sel.selectedIndex ];
		var action = sel.value;
		var unit = opt.getAttribute( 'data-unit' );
		row.setAttribute( 'data-unit', unit );
		row.setAttribute( 'data-kind', opt.getAttribute( 'data-kind' ) );
		row.setAttribute( 'data-action', action );
		row.querySelector( '.eaa-cr-action-help' ).textContent = opt.getAttribute( 'data-help' ) || '';
		each( row.querySelectorAll( '.eaa-cr-opt' ), function ( el ) {
			el.hidden = ( ' ' + el.getAttribute( 'data-for' ) + ' ' ).indexOf( ' ' + action + ' ' ) === -1;
		} );
		var up = row.querySelector( '.eaa-cr-unit-percent' );
		var um = row.querySelector( '.eaa-cr-unit-money' );
		if ( up ) { up.hidden = unit !== 'percent'; }
		if ( um ) { um.hidden = unit !== 'money'; }
		// The shipping method condition is not used by the hide rule (it has its own list).
		var sm = row.querySelector( '.eaa-cr-cond[data-cond="ship_methods"]' );
		if ( sm && action === 'hide_shipping' ) { sm.hidden = true; }
		// A "hide payment methods" rule cannot depend on the picked payment method.
		var pm = row.querySelector( '.eaa-cr-cond[data-cond="payment"]' );
		if ( pm && action === 'hide_payment' ) { pm.hidden = true; }
		var who = row.querySelector( '.eaa-cr-who' );
		row.querySelector( '.eaa-cr-roles' ).hidden = who.value !== 'roles';
		refreshAdd( row );
		summarize( row );
	}

	function showCond( row, key ) {
		var c = row.querySelector( '.eaa-cr-cond[data-cond="' + key + '"]' );
		if ( ! c ) { return; }
		c.hidden = false;
		if ( key === 'who' ) {
			var who = c.querySelector( '.eaa-cr-who' );
			if ( who.value === 'all' ) { who.value = 'roles'; }
		}
		if ( window.jQuery ) { window.jQuery( document.body ).trigger( 'wc-enhanced-select-init' ); }
		sync( row );
		var f = c.querySelector( 'input, select, textarea' );
		if ( f ) { f.focus(); }
	}

	function clearCond( c ) {
		each( c.querySelectorAll( 'input[type="text"], input[type="date"], input[type="time"], textarea' ), function ( el ) { el.value = ''; } );
		each( c.querySelectorAll( 'input[type="checkbox"]' ), function ( el ) { el.checked = false; } );
		each( c.querySelectorAll( 'select' ), function ( sel ) {
			if ( sel.classList.contains( 'eaa-cr-who' ) ) { sel.value = 'all'; return; }
			each( sel.options, function ( o ) { o.selected = false; } );
			if ( window.jQuery && window.jQuery( sel ).hasClass( 'enhanced' ) ) { window.jQuery( sel ).val( null ).trigger( 'change' ); }
		} );
	}

	function setOpen( row, open ) {
		row.classList.toggle( 'is-collapsed', ! open );
		row.querySelector( '.eaa-cr-toggle' ).setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open && window.jQuery ) { window.jQuery( document.body ).trigger( 'wc-enhanced-select-init' ); }
	}

	function refreshEmpty() {
		if ( empty ) { empty.hidden = list.children.length > 0; }
	}

	/** Put a value into the field(s) named like the key: text, number, date, checkbox or (multi) select. */
	function fillField( row, key, val ) {
		each( row.querySelectorAll( '[name$="[' + key + ']"], [name$="[' + key + '][]"]' ), function ( el ) {
			if ( el.type === 'checkbox' ) {
				el.checked = Array.isArray( val ) ? val.map( String ).indexOf( el.value ) > -1 : ( !! val && val !== '0' );
			} else if ( el.tagName === 'SELECT' && el.multiple ) {
				var wanted = Array.isArray( val ) ? val.map( String ) : [];
				each( el.options, function ( o ) { o.selected = wanted.indexOf( o.value ) > -1; } );
			} else {
				el.value = Array.isArray( val ) ? '' : String( val );
			}
		} );
	}

	/** A new rule row, optionally filled from a template ( { rule: {...}, focus: 'field' } ). */
	function addRule( preset ) {
		var holder = document.createElement( 'div' );
		holder.innerHTML = tpl.innerHTML.replace( /__i__/g, 'n' + Date.now() );
		var row = holder.firstElementChild;
		if ( ! row ) { return null; }
		if ( preset && preset.rule ) {
			Object.keys( preset.rule ).forEach( function ( key ) { fillField( row, key, preset.rule[ key ] ); } );
			// Show the conditions the template filled in, hide the rest.
			each( row.querySelectorAll( '.eaa-cr-cond' ), function ( c ) { c.hidden = condValue( c ) === ''; } );
			var remind = row.querySelector( '.eaa-cr-remind' );
			if ( remind && preset.rule.reminder ) { remind.open = true; }
		}
		list.appendChild( row );
		sync( row );
		refreshEmpty();
		// Turn the new row's product boxes into WooCommerce's searchable picker.
		if ( window.jQuery ) { window.jQuery( document.body ).trigger( 'wc-enhanced-select-init' ); }
		var field = row.querySelector( '[name$="[' + ( preset && preset.focus ? preset.focus : 'name' ) + ']"]' );
		if ( row.scrollIntoView ) { row.scrollIntoView( { behavior: 'smooth', block: 'center' } ); }
		if ( field && field.type !== 'hidden' ) { try { field.focus( { preventScroll: true } ); } catch ( err ) { field.focus(); } }
		return row;
	}

	/** A copy of a rule right under it. It starts switched off and gets a new id (for the coupon "once per customer" check). */
	function duplicateRule( row ) {
		var copy = row.cloneNode( true );
		// Product pickers are rebuilt from the plain selects below.
		each( copy.querySelectorAll( '.select2-container' ), function ( n ) { n.parentNode.removeChild( n ); } );
		each( copy.querySelectorAll( 'select' ), function ( sel ) {
			sel.classList.remove( 'enhanced', 'select2-hidden-accessible' );
			[ 'data-select2-id', 'tabindex', 'aria-hidden' ].forEach( function ( a ) { sel.removeAttribute( a ); } );
			each( sel.options, function ( o ) { o.removeAttribute( 'data-select2-id' ); } );
		} );
		// What was typed or picked lives in properties, so copy it over by position.
		var from = row.querySelectorAll( 'input, textarea, select' );
		var to = copy.querySelectorAll( 'input, textarea, select' );
		each( from, function ( src, i ) {
			var dst = to[ i ];
			if ( ! dst ) { return; }
			if ( src.tagName === 'SELECT' ) {
				each( src.options, function ( o, j ) { if ( dst.options[ j ] ) { dst.options[ j ].selected = o.selected; } } );
			} else if ( src.type === 'checkbox' || src.type === 'radio' ) {
				dst.checked = src.checked;
			} else {
				dst.value = src.value;
			}
		} );
		var uid = copy.querySelector( '[name$="[uid]"]' );
		if ( uid ) { uid.value = ''; }
		each( copy.querySelectorAll( '.eaa-cr-stats' ), function ( n ) { n.parentNode.removeChild( n ); } );
		var on = copy.querySelector( '.eaa-cr-enabled' );
		if ( on ) { on.checked = false; }
		var name = copy.querySelector( '.eaa-cr-name' );
		if ( name ) { name.value = ( name.value.trim() + ' ' + L.copy ).trim(); }
		copy.classList.remove( 'is-dragging' );
		copy.draggable = false;
		row.parentNode.insertBefore( copy, row.nextSibling );
		setOpen( copy, true );
		sync( copy );
		refreshEmpty();
		if ( window.jQuery ) { window.jQuery( document.body ).trigger( 'wc-enhanced-select-init' ); }
		if ( name ) { name.focus(); name.select(); }
	}

	// Drag to reorder: the handle makes its row draggable, the row follows the pointer up and down the list.
	var dragRow = null;
	var dragWasOpen = false;
	list.addEventListener( 'mousedown', function ( e ) {
		var handle = e.target.closest( '.eaa-cr-drag' );
		var row = handle ? handle.closest( '.eaa-cr-row' ) : null;
		if ( row ) { row.draggable = true; }
	} );
	document.addEventListener( 'mouseup', function () {
		if ( ! dragRow ) { each( list.children, function ( r ) { r.draggable = false; } ); }
	} );
	list.addEventListener( 'dragstart', function ( e ) {
		var row = e.target;
		if ( ! row || ! row.classList || ! row.classList.contains( 'eaa-cr-row' ) || ! row.draggable ) { return; }
		dragRow = row;
		dragWasOpen = ! row.classList.contains( 'is-collapsed' );
		if ( e.dataTransfer ) {
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', 'cart-rule' );
		}
		// Fold a long rule after the browser took its picture, so it is easy to drop between the others.
		setTimeout( function () {
			if ( ! dragRow ) { return; }
			row.classList.add( 'is-dragging' );
			setOpen( row, false );
		}, 0 );
	} );
	list.addEventListener( 'dragover', function ( e ) {
		if ( ! dragRow ) { return; }
		e.preventDefault();
		if ( e.dataTransfer ) { e.dataTransfer.dropEffect = 'move'; }
		var over = e.target.closest ? e.target.closest( '.eaa-cr-row' ) : null;
		if ( ! over || over === dragRow ) { return; }
		var box = over.getBoundingClientRect();
		var after = e.clientY > box.top + box.height / 2;
		var ref = after ? over.nextElementSibling : over;
		if ( ref !== dragRow ) { list.insertBefore( dragRow, ref ); }
	} );
	list.addEventListener( 'drop', function ( e ) {
		if ( dragRow ) { e.preventDefault(); }
	} );
	list.addEventListener( 'dragend', function () {
		if ( ! dragRow ) { return; }
		dragRow.classList.remove( 'is-dragging' );
		dragRow.draggable = false;
		setOpen( dragRow, dragWasOpen );
		dragRow = null;
	} );

	list.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.eaa-cr-row' );
		if ( ! row ) { return; }
		if ( e.target.closest( '.eaa-cr-dup' ) ) {
			duplicateRule( row );
		} else if ( e.target.closest( '.eaa-cr-up' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
		} else if ( e.target.closest( '.eaa-cr-down' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
		} else if ( e.target.closest( '.eaa-cr-del' ) ) {
			row.remove();
			refreshEmpty();
		} else if ( e.target.closest( '.eaa-cr-toggle' ) ) {
			setOpen( row, row.classList.contains( 'is-collapsed' ) );
		} else if ( e.target.closest( '.eaa-cr-cond-x' ) ) {
			var c = e.target.closest( '.eaa-cr-cond' );
			clearCond( c );
			c.hidden = true;
			sync( row );
		}
	} );

	list.addEventListener( 'change', function ( e ) {
		var row = e.target.closest( '.eaa-cr-row' );
		if ( ! row ) { return; }
		if ( e.target.classList.contains( 'eaa-cr-addcond-select' ) ) {
			var key = e.target.value;
			e.target.value = '';
			if ( key ) { showCond( row, key ); }
			return;
		}
		// A tax exempt rule needs roles: open "Who is buying" with roles picked.
		if ( e.target.classList.contains( 'eaa-cr-action' ) && e.target.value === 'tax_exempt' ) {
			var wc = row.querySelector( '.eaa-cr-cond[data-cond="who"]' );
			var who = row.querySelector( '.eaa-cr-who' );
			if ( wc && who && who.value === 'all' ) { wc.hidden = false; who.value = 'roles'; }
		}
		sync( row );
	} );

	list.addEventListener( 'input', function ( e ) {
		var row = e.target.closest( '.eaa-cr-row' );
		if ( row ) { summarize( row ); }
	} );

	document.getElementById( 'eaa-cr-add' ).addEventListener( 'click', function () { addRule( null ); } );

	var tplPanel = document.getElementById( 'eaa-cr-tpls' );
	var tplToggle = document.getElementById( 'eaa-cr-tpl-toggle' );
	tplToggle.addEventListener( 'click', function () {
		tplPanel.hidden = ! tplPanel.hidden;
		tplToggle.setAttribute( 'aria-expanded', tplPanel.hidden ? 'false' : 'true' );
	} );
	tplPanel.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.eaa-cr-tpl-use' );
		var key = btn ? btn.getAttribute( 'data-tpl' ) : '';
		if ( ! key || ! TPL[ key ] ) { return; }
		addRule( TPL[ key ] );
		tplPanel.hidden = true;
		tplToggle.setAttribute( 'aria-expanded', 'false' );
	} );

	form.addEventListener( 'submit', function () {
		each( list.children, function ( row, i ) {
			each( row.querySelectorAll( '[name^="rules["]' ), function ( el ) {
				el.name = el.name.replace( /^rules\[[^\]]*\]/, 'rules[' + i + ']' );
			} );
		} );
	} );

	each( list.children, sync );
} )();

// Test a cart: sends made-up products and a customer to the server, which says what each saved rule does.
( function () {
	var box = document.getElementById( 'eaa-cr-test' );
	if ( ! box ) { return; }
	var lines = document.getElementById( 'eaa-cr-test-lines' );
	var tpl = document.getElementById( 'eaa-cr-test-line-tpl' );
	var out = document.getElementById( 'eaa-cr-test-out' );
	var run = document.getElementById( 'eaa-cr-test-run' );
	var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce = <?php echo wp_json_encode( wp_create_nonce( Imagint_Cart_Rules::TEST_NONCE ) ); ?>;
	var L = {
		running: <?php echo wp_json_encode( __( 'Checking…', 'elementor-addon' ) ); ?>,
		failed: <?php echo wp_json_encode( __( 'The test could not be run. Reload the page and try again.', 'elementor-addon' ) ); ?>,
		noRules: <?php echo wp_json_encode( __( 'There are no saved rules yet.', 'elementor-addon' ) ); ?>,
		cart: <?php echo wp_json_encode( __( 'Cart total (what the customer sees)', 'elementor-addon' ) ); ?>,
		items: <?php echo wp_json_encode( __( 'items', 'elementor-addon' ) ); ?>,
		discounts: <?php echo wp_json_encode( __( 'Discounts', 'elementor-addon' ) ); ?>,
		costs: <?php echo wp_json_encode( __( 'Extra costs', 'elementor-addon' ) ); ?>,
		after: <?php echo wp_json_encode( __( 'Estimated total after the rules (before shipping and tax)', 'elementor-addon' ) ); ?>,
		rule: <?php echo wp_json_encode( __( 'Rule', 'elementor-addon' ) ); ?>,
		result: <?php echo wp_json_encode( __( 'Result', 'elementor-addon' ) ); ?>,
		details: <?php echo wp_json_encode( __( 'What it does, or why not', 'elementor-addon' ) ); ?>,
		state: {
			applied: <?php echo wp_json_encode( __( 'Applied', 'elementor-addon' ) ); ?>,
			matched: <?php echo wp_json_encode( __( 'Matches, no effect', 'elementor-addon' ) ); ?>,
			no: <?php echo wp_json_encode( __( 'Does not apply', 'elementor-addon' ) ); ?>,
			off: <?php echo wp_json_encode( __( 'Switched off', 'elementor-addon' ) ); ?>,
			stopped: <?php echo wp_json_encode( __( 'Stopped', 'elementor-addon' ) ); ?>,
			incomplete: <?php echo wp_json_encode( __( 'Not complete', 'elementor-addon' ) ); ?>
		}
	};

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined ) { n.textContent = text; }
		return n;
	}

	function addLine() {
		var holder = document.createElement( 'div' );
		holder.innerHTML = tpl.innerHTML;
		var line = holder.firstElementChild;
		lines.appendChild( line );
		if ( window.jQuery ) { window.jQuery( document.body ).trigger( 'wc-enhanced-select-init' ); }
	}

	function show( node ) {
		out.innerHTML = '';
		out.appendChild( node );
	}

	function message( text, cls ) {
		show( el( 'p', cls || 'description', text ) );
	}

	function render( data ) {
		var wrap = el( 'div', 'eaa-cr-test-result' );

		var sum = el( 'dl', 'eaa-cr-test-sum' );
		function sumRow( label, value, strong ) {
			var dt = el( 'dt', '', label );
			var dd = el( 'dd', strong ? 'is-total' : '', value );
			sum.appendChild( dt );
			sum.appendChild( dd );
		}
		sumRow( L.cart, data.subtotal + ' (' + data.qty + ' ' + L.items + ')' );
		if ( data.discount ) { sumRow( L.discounts, data.discount ); }
		if ( data.cost ) { sumRow( L.costs, data.cost ); }
		sumRow( L.after, data.after, true );
		wrap.appendChild( sum );

		( data.notes || [] ).forEach( function ( n ) { wrap.appendChild( el( 'p', 'description', n ) ); } );

		if ( ! data.rows || ! data.rows.length ) {
			wrap.appendChild( el( 'p', 'description', L.noRules ) );
			show( wrap );
			return;
		}

		var scroller = el( 'div', 'eaa-cr-test-scroll' );
		var table = el( 'table', 'eaa-cr-test-table' );
		var head = el( 'tr' );
		[ L.rule, L.result, L.details ].forEach( function ( h ) { head.appendChild( el( 'th', '', h ) ); } );
		table.appendChild( el( 'thead' ) ).appendChild( head );
		var body = el( 'tbody' );
		data.rows.forEach( function ( row ) {
			var tr = el( 'tr' );
			var name = el( 'td' );
			name.appendChild( el( 'strong', '', row.name ) );
			if ( row.what ) { name.appendChild( el( 'br' ) ); name.appendChild( el( 'span', 'description', row.what ) ); }
			var st = el( 'td' );
			st.appendChild( el( 'span', 'eaa-cr-st eaa-cr-st--' + row.state, L.state[ row.state ] || row.state ) );
			var info = el( 'td', '', row.text );
			if ( row.amount ) { info.insertBefore( el( 'strong', 'eaa-cr-test-amount', row.amount + ' ' ), info.firstChild ); }
			tr.appendChild( name );
			tr.appendChild( st );
			tr.appendChild( info );
			body.appendChild( tr );
		} );
		table.appendChild( body );
		scroller.appendChild( table );
		wrap.appendChild( scroller );
		show( wrap );
	}

	document.getElementById( 'eaa-cr-test-add' ).addEventListener( 'click', addLine );
	lines.addEventListener( 'click', function ( e ) {
		var x = e.target.closest( '.eaa-cr-test-x' );
		if ( x ) { x.closest( '.eaa-cr-test-line' ).remove(); }
	} );

	run.addEventListener( 'click', function () {
		var fd = new FormData();
		fd.append( 'action', 'imagint_cart_rules_test' );
		fd.append( 'nonce', nonce );
		var n = 0;
		Array.prototype.forEach.call( lines.querySelectorAll( '.eaa-cr-test-line' ), function ( line ) {
			var id = line.querySelector( '.eaa-cr-test-product' ).value;
			if ( ! id ) { return; }
			fd.append( 'items[' + n + '][id]', id );
			fd.append( 'items[' + n + '][qty]', line.querySelector( '.eaa-cr-test-qty' ).value || '1' );
			n++;
		} );
		fd.append( 'who', document.getElementById( 'eaa-cr-test-who' ).value );
		fd.append( 'country', document.getElementById( 'eaa-cr-test-country' ).value );
		fd.append( 'state', document.getElementById( 'eaa-cr-test-state' ).value );
		fd.append( 'postcode', document.getElementById( 'eaa-cr-test-postcode' ).value );
		fd.append( 'method', document.getElementById( 'eaa-cr-test-method' ).value );
		fd.append( 'date', document.getElementById( 'eaa-cr-test-date' ).value );
		fd.append( 'time', document.getElementById( 'eaa-cr-test-time' ).value );
		fd.append( 'coupons', document.getElementById( 'eaa-cr-test-coupons' ).value );
		fd.append( 'usermeta', document.getElementById( 'eaa-cr-test-usermeta' ).value );
		fd.append( 'orders', document.getElementById( 'eaa-cr-test-orders' ).value );
		fd.append( 'spent', document.getElementById( 'eaa-cr-test-spent' ).value );
		fd.append( 'payment', document.getElementById( 'eaa-cr-test-payment' ).value );

		run.disabled = true;
		message( L.running );
		fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( res && res.success ) {
					render( res.data );
				} else {
					var text = res && res.data && res.data.message ? res.data.message : L.failed;
					var wrap = el( 'div' );
					wrap.appendChild( el( 'p', 'description', text ) );
					( res && res.data && res.data.notes ? res.data.notes : [] ).forEach( function ( note ) { wrap.appendChild( el( 'p', 'description', note ) ); } );
					show( wrap );
				}
			} )
			.catch( function () { message( L.failed ); } )
			.then( function () { run.disabled = false; } );
	} );

	addLine();
} )();
</script>
