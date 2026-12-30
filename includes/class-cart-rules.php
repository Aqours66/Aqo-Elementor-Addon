<?php
/**
 * Cart Rules
 *
 * Imagint Addons > WooCommerce > Cart rules.
 *
 * "If the cart is RM500 or more, give 10% off", "add RM10 when the cart is under RM100",
 * "free shipping for Peninsular Malaysia over RM200". The shop owner builds a list of rules;
 * each rule has CONDITIONS (all of them must match) and ONE ACTION:
 *
 *   discount_percent  % off the cart (shown as a negative line in the cart totals)
 *   discount_fixed    a fixed amount off the cart
 *   fee_percent       a % extra cost on the cart
 *   fee_fixed         a fixed extra cost (handling fee, small order fee...)
 *   bogo              buy X get Y: in every group of X+Y matching items the cheapest Y are free
 *                     (or a % off), e.g. buy 2 get 1 free, or the cheapest of 3 items free
 *   free_shipping     every shipping method costs 0
 *   shipping_add      a fixed amount is added to every shipping method
 *   order_bump        a "tick to add" offer above the Place order button, at a price set in the rule
 *   free_gift         a chosen product is added to the cart at 0 when the conditions match
 *   qty_tiers         quantity levels per product: 3+ pieces 5% off, 10+ pieces 10% off
 *   hide_shipping     hide some shipping methods, or show only some (e.g. only Free Shipping)
 *   hide_payment      hide some payment methods, or show only some (e.g. no Cash on delivery from RM500)
 *   tax_exempt        no tax for certain user roles (B2B)
 *   coupon            when the order is paid (or completed), a one-time WooCommerce coupon is generated
 *                     for the customer to use on the next order, e.g. spend RM300 get a RM20 coupon
 *   block_minimum     block checkout while the cart is under a minimum order value (RM100) or a minimum
 *                     number of pieces (6), with the shop owner's own message. With the customer group,
 *                     role or user meta conditions it gives wholesale accounts their own minimum (RM500).
 *
 * Conditions: the customer's history (first order only, at least N previous orders, lifetime spend over RM X: the
 * base for welcome and loyalty rules; paid orders of the logged-in customer, a guest counts as new), the payment method picked at checkout (2% off for bank transfer, a fee for cash on delivery;
 * classic checkout, where the totals refresh when the method changes), a user meta value / customer group (wholesale or membership level kept in user meta, for example
 * membership = gold; other plugins can supply a value with the imagint_cart_rules_user_meta filter), coupons in the cart (apply the rule only when a given coupon is used, or never when it is;
 * "*" means any coupon), cart subtotal (min / max), number of items (min / max), who is buying (anyone,
 * guests, logged in, certain roles), what is in the cart (specific products, categories, tags,
 * brands, attribute values, shipping classes: \"if the cart has product X, then...\"), shipping
 * country, state and postcode (single codes, ranges like 88000-91999, or prefixes like 88*),
 * the shipping method the customer picked, a start / end date, and the day of the week and time of day
 * (weekends only, a happy hour from 14:00 to 17:00).
 *
 * A rule can also have usage limits: a most number of uses for the whole rule and / or a most number of uses
 * per customer. A use is an order that had the rule applied (Processing, On hold or Completed); the order
 * remembers it in the _imagint_cart_rule_use meta, so cancelled, failed and refunded orders free the use again.
 *
 * cart_tiers is one rule with several cart total levels ("200 = 5, 500 = 10": 5% off from RM200, 10% off from RM500).
 *
 * A discount can leave out the items that are on sale ("exclude_sale"): the percent or amount is then worked
 * out on the full-price items only, while the totals in the conditions still count the whole cart.
 *
 * A discount can be limited to the matching items only ("scope"), so the percent or amount is worked
 * out on those items and not on the whole cart.
 *
 * Amounts are worked out from the cart items before coupons. By default a coupon never changes whether
 * a rule applies. A rule can instead count its "Cart total" condition AFTER discounts (total_basis =
 * after): the cart total minus the WooCommerce coupons and minus the discounts of the rules that count
 * the total before discounts. Rules that count after discounts do not see each other's discounts, so
 * two of them can never depend on each other. When "tax display" in the cart is set to include tax,
 * the subtotal used for the conditions includes tax too, i.e. it matches the number the customer sees.
 *
 * Priority: the order of the list. A rule with "stop processing other rules" skips the offers below it once it
 * applies, and the admin shows which rules overlap and which one wins (see cart-rules/trait-priority.php).
 *
 * Stats: each rule shows how often it was used, the discount it gave and the revenue of the orders it
 * was used on, added up from the order log (see cart-rules/trait-stats.php).
 *
 * Storage: one option, imagint_cart_rules, not autoloaded, so nothing is read on pages that do
 * not need it. Nothing changes on a site with no rules.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/cart-rules/trait-bump.php';
require_once __DIR__ . '/cart-rules/trait-settings.php';
require_once __DIR__ . '/cart-rules/trait-admin.php';
require_once __DIR__ . '/cart-rules/trait-conditions.php';
require_once __DIR__ . '/cart-rules/trait-limits.php';
require_once __DIR__ . '/cart-rules/trait-discounts.php';
require_once __DIR__ . '/cart-rules/trait-shipping.php';
require_once __DIR__ . '/cart-rules/trait-gifts.php';
require_once __DIR__ . '/cart-rules/trait-minimum.php';
require_once __DIR__ . '/cart-rules/trait-coupons.php';
require_once __DIR__ . '/cart-rules/trait-log.php';
require_once __DIR__ . '/cart-rules/trait-stats.php';
require_once __DIR__ . '/cart-rules/trait-notices.php';
require_once __DIR__ . '/cart-rules/trait-priority.php';
require_once __DIR__ . '/cart-rules/trait-payments.php';

class Imagint_Cart_Rules {
	use Imagint_Cart_Rules_Settings;
	use Imagint_Cart_Rules_Admin;
	use Imagint_Cart_Rules_Conditions;
	use Imagint_Cart_Rules_Limits;
	use Imagint_Cart_Rules_Discounts;
	use Imagint_Cart_Rules_Shipping_Tax;
	use Imagint_Cart_Rules_Gifts;
	use Imagint_Cart_Rules_Minimum;
	use Imagint_Cart_Rules_Coupons;
	use Imagint_Cart_Rules_Log;
	use Imagint_Cart_Rules_Stats;
	use Imagint_Cart_Rules_Notices;
	use Imagint_Cart_Rules_Priority;
	use Imagint_Cart_Rules_Bump;
	use Imagint_Cart_Rules_Payments;

	/** Option holding array( 'stack' => 'best'|'all', 'nudge' => 'yes'|'no', 'ver' => int, 'rules' => array ). */
	const OPTION = 'imagint_cart_rules';

	/** Nonce action of the admin form. */
	const NONCE = 'imagint_cart_rules_save';

	/** Most rules that can be saved. */
	const MAX_RULES = 50;

	/** Nonce action of the admin "Test a cart" tool. */
	const TEST_NONCE = 'imagint_cart_rules_test';

	/** Order meta: the rules that were applied to the order (for the shop owner, shown on the order screen). */
	const META_APPLIED = '_imagint_cart_rules_applied';

	/** Order meta: the id (uid) of a rule that was applied to the order, one row per rule. The usage limits count these. */
	const META_USE = '_imagint_cart_rule_use';

	/** Order meta: the coupon rules this order qualified for (a copy, so editing a rule later changes nothing). */
	const META_RULES = '_imagint_coupon_rules';

	/** Transient holding the per-rule stats (times used, discount given, revenue influenced). */
	const STATS_CACHE = 'imagint_cr_stats';

	/** Most orders read when the stats are worked out (the newest ones; keeps the admin screen quick on big shops). */
	const STATS_MAX_ORDERS = 3000;

	/** Order meta: coupons already created for this order, rule id => coupon code. */
	const META_ISSUED = '_imagint_coupons_issued';

	/**
	 * Set while the admin "Test a cart" tool runs, so a made-up customer and date can be used instead of
	 * the real visitor: array( 'logged_in' => bool, 'roles' => string[], 'meta' => key => value, 'orders' => int, 'spent' => float, 'today' => 'Y-m-d' or '', 'time' => 'H:i' or '' ). Null otherwise.
	 *
	 * @var array|null
	 */
	private static $sim = null;

	/* ------------------------------------------------------------
	 * Registration
	 * ---------------------------------------------------------- */

	public static function init() {
		add_action( 'admin_post_imagint_cart_rules_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'wp_ajax_imagint_cart_rules_test', array( __CLASS__, 'ajax_test' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ), 20 );

		// Storefront. These only do work when a rule is switched on.
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'apply_fees' ), 20 );
		add_filter( 'woocommerce_package_rates', array( __CLASS__, 'apply_shipping' ), 100, 2 );
		add_filter( 'woocommerce_cart_shipping_packages', array( __CLASS__, 'shipping_cache_key' ) );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'print_reminder' ) );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'print_reminder' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'print_payment_refresh' ), 99 );

		// Hide shipping methods (after the cost changes above).
		add_filter( 'woocommerce_package_rates', array( __CLASS__, 'hide_shipping' ), 200, 2 );

		// Hide payment methods.
		add_filter( 'woocommerce_available_payment_gateways', array( __CLASS__, 'hide_payment_methods' ), 100 );

		// Free gift: added, kept in line and priced at 0 while the rule matches.
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'sync_gifts' ), 5 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'price_gifts' ), 99 );
		add_filter( 'woocommerce_cart_item_remove_link', array( __CLASS__, 'gift_remove_link' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'gift_quantity' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_editable', array( __CLASS__, 'gift_editable' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'gift_name' ), 10, 3 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'gift_order_meta' ), 10, 3 );

		// Order bump: a "tick to add" offer at checkout.
		self::bump_init();

		// Coupon for the next order: remember at checkout, create when the order is paid or completed.
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'remember_coupon_rules' ), 20, 2 );

		// Which rules were applied to an order: remembered at checkout, shown on the order screen.
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'record_applied_rules' ), 25, 2 );
		// The block checkout does not fire woocommerce_checkout_create_order: save the same details from its own hook.
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'block_checkout_order' ), 20 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'show_order_rules' ) );

		// Per-rule stats are cached; an order changing status or being refunded makes them stale.
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'flush_stats' ) );
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'flush_stats' ) );
		add_action( 'woocommerce_delete_order', array( __CLASS__, 'flush_stats' ) );
		add_action( 'woocommerce_trash_order', array( __CLASS__, 'flush_stats' ) );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'issue_coupons' ), 5 );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'issue_coupons' ), 5 );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'print_coupon_promise' ), 6 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'print_coupon_promise' ), 6 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'print_order_coupons' ), 20 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_order_coupons' ), 20, 4 );

		// Minimum order: a notice in the cart and checkout, the classic and block checkout validation, no checkout
		// button in the cart, and a redirect from the checkout page back to the cart.
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_minimum_notice' ) );
		add_action( 'woocommerce_store_api_cart_errors', array( __CLASS__, 'minimum_store_api_errors' ), 10, 1 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'minimum_checkout_validation' ), 10, 2 );
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'maybe_remove_checkout_button' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'minimum_redirect' ), 20 );

		// Tax exempt roles: checked early on every page and again whenever the cart is worked out.
		add_action( 'wp_loaded', array( __CLASS__, 'sync_tax_exempt' ), 30 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'sync_tax_exempt' ), 1 );
	}
}
