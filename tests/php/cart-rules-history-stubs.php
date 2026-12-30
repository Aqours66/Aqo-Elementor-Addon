<?php
/**
 * Stand-ins for CartRulesWhoWhereTest. Load BEFORE cart-rules-stubs.php, so this wc_get_orders() wins.
 */

$GLOBALS['eaa_history'] = array(
	'statuses' => array(), // One entry per past order of user 5.
	'spent'    => 0.0,
);

function wc_get_orders( $args ) {
	$total = 0;
	if ( 5 === $args['customer_id'] ) {
		$total = count( array_intersect( $GLOBALS['eaa_history']['statuses'], $args['status'] ) );
	}
	return (object) array( 'total' => $total, 'orders' => array() );
}
function wc_get_customer_total_spent( $user_id ) {
	return 5 === $user_id ? $GLOBALS['eaa_history']['spent'] : 0;
}
function wp_roles() {
	return new class() {
		public function get_names() {
			return array( 'customer' => 'Customer', 'wholesale_customer' => 'Wholesale' );
		}
	};
}
