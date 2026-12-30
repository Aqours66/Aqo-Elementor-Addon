<?php
/**
 * Admin view: WooCommerce > Sales tools
 *
 * One form for the settings of six features (pre-order, delivery date, abandoned carts, quotes,
 * sales notifications, gift cards). Saved by Imagint_Shop_Tools::handle_save(), which cleans every value.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$st      = Imagint_Shop_Tools::all();
$st_saved = isset( $_GET['st_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Shown under a field that has no help text of its own.
$st_examples = array(
	'po_button' => __( 'Example: Pre-order now.', 'elementor-addon' ),
	'dd_label' => __( 'Example: Choose your delivery date.', 'elementor-addon' ),
	'dd_days' => __( 'Example: 14 lets customers pick any allowed day in the next two weeks.', 'elementor-addon' ),
	'ac_wait' => __( 'Example: 60 counts a cart as abandoned after one hour.', 'elementor-addon' ),
	'ac_emails' => __( 'Example: 2 sends one reminder and one follow-up.', 'elementor-addon' ),
	'ac_delay2' => __( 'Example: 24 sends it one day after the first.', 'elementor-addon' ),
	'ac_delay3' => __( 'Example: 72 sends it three days after the second.', 'elementor-addon' ),
	'ac_coupon_percent' => __( 'Example: 10 gives 10% off.', 'elementor-addon' ),
	'ac_coupon_from' => __( 'Example: 2 keeps the first reminder without a discount.', 'elementor-addon' ),
	'ac_keep_days' => __( 'Example: 90 keeps about three months of carts.', 'elementor-addon' ),
	'qt_enabled' => __( 'Customers ask for a price by form instead of paying, useful for bulk or custom orders.', 'elementor-addon' ),
	'qt_label' => __( 'Example: Request a quote.', 'elementor-addon' ),
	'qt_hide_price' => __( 'For products you mark as Quote only.', 'elementor-addon' ),
	'sn_enabled' => __( 'Small pop-ups such as “Someone in Johor bought …”, taken from real orders.', 'elementor-addon' ),
	'sn_delay' => __( 'Example: 8.', 'elementor-addon' ),
	'sn_duration' => __( 'Example: 5.', 'elementor-addon' ),
	'sn_gap' => __( 'Example: 15.', 'elementor-addon' ),
	'gc_enabled' => __( 'Sell prepaid codes, for example a RM100 gift card.', 'elementor-addon' ),
);

$st_switch = function ( $key, $label, $help = '' ) use ( $st, $st_examples ) {
	if ( '' === $help && isset( $st_examples[ $key ] ) ) {
		$help = $st_examples[ $key ];
	}
	?>
	<div class="eaa-field">
		<label>
			<input type="checkbox" name="st[<?php echo esc_attr( $key ); ?>]" value="yes" <?php checked( 'yes', $st[ $key ] ); ?> />
			<?php echo esc_html( $label ); ?>
		</label>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

$st_text = function ( $key, $label, $help = '', $type = 'text', $attrs = '' ) use ( $st, $st_examples ) {
	if ( '' === $help && isset( $st_examples[ $key ] ) ) {
		$help = $st_examples[ $key ];
	}
	?>
	<div class="eaa-field">
		<label for="eaa-st-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<input type="<?php echo esc_attr( $type ); ?>" id="eaa-st-<?php echo esc_attr( $key ); ?>" name="st[<?php echo esc_attr( $key ); ?>]" class="<?php echo 'number' === $type ? 'small-text' : 'regular-text'; ?>" value="<?php echo esc_attr( $st[ $key ] ); ?>" <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute strings written in this file. ?> />
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

$st_area = function ( $key, $label, $help = '', $rows = 4 ) use ( $st, $st_examples ) {
	if ( '' === $help && isset( $st_examples[ $key ] ) ) {
		$help = $st_examples[ $key ];
	}
	?>
	<div class="eaa-field">
		<label for="eaa-st-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<textarea id="eaa-st-<?php echo esc_attr( $key ); ?>" name="st[<?php echo esc_attr( $key ); ?>]" rows="<?php echo (int) $rows; ?>" class="large-text"><?php echo esc_textarea( $st[ $key ] ); ?></textarea>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

$st_select = function ( $key, $label, array $options, $help = '' ) use ( $st, $st_examples ) {
	if ( '' === $help && isset( $st_examples[ $key ] ) ) {
		$help = $st_examples[ $key ];
	}
	?>
	<div class="eaa-field">
		<label for="eaa-st-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<select id="eaa-st-<?php echo esc_attr( $key ); ?>" name="st[<?php echo esc_attr( $key ); ?>]">
			<?php foreach ( $options as $value => $text ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $st[ $key ], (string) $value ); ?>><?php echo esc_html( $text ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

$st_card = function ( $title, $intro ) {
	?>
	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head"><h2><?php echo esc_html( $title ); ?></h2></header>
		<p class="description eaa-card-intro"><?php echo esc_html( $intro ); ?></p>
	<?php
};

$weekday_names = array(
	1 => __( 'Monday', 'elementor-addon' ),
	2 => __( 'Tuesday', 'elementor-addon' ),
	3 => __( 'Wednesday', 'elementor-addon' ),
	4 => __( 'Thursday', 'elementor-addon' ),
	5 => __( 'Friday', 'elementor-addon' ),
	6 => __( 'Saturday', 'elementor-addon' ),
	0 => __( 'Sunday', 'elementor-addon' ),
);
$days_on = array_map( 'intval', array_filter( explode( ',', (string) $st['dd_weekdays'] ), 'is_numeric' ) );
?>
<div class="eaa-woo-sales-tools">

	<?php if ( $st_saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Sales tools saved.', 'elementor-addon' ); ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php esc_html_e( 'Six tools for a shop. Each one is off until you switch it on here, and a tool that is off changes nothing on your site.', 'elementor-addon' ); ?>
		<?php esc_html_e( 'The Request a Quote Button and Product 360 View are widgets: find them in Elementor under Store.', 'elementor-addon' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Imagint_Shop_Tools::ACTION ); ?>" />
		<?php wp_nonce_field( Imagint_Shop_Tools::NONCE ); ?>

		<?php
		/* ---------------- Pre-order ---------------- */
		$st_card( __( 'Pre-order and coming soon', 'elementor-addon' ), __( 'Choose a sale mode on each product (Product data > General): Pre-order lets people buy a product that is out of stock, Coming soon keeps it from being bought yet. A release date ends the mode by itself.', 'elementor-addon' ) );
		$st_switch( 'po_enabled', __( 'Switch on pre-order and coming soon', 'elementor-addon' ) );
		$st_text( 'po_button', __( 'Pre-order button text', 'elementor-addon' ) );
		$st_text( 'po_badge', __( 'Pre-order badge', 'elementor-addon' ), __( 'Shown on the product and in the shop. Also the label of the line kept with the order item.', 'elementor-addon' ) );
		$st_text( 'po_note', __( 'Pre-order line', 'elementor-addon' ), __( '{date} becomes the release date.', 'elementor-addon' ) );
		$st_text( 'po_note_nodate', __( 'Pre-order line when there is no date', 'elementor-addon' ) );
		$st_text( 'cs_badge', __( 'Coming soon text (badge and button)', 'elementor-addon' ) );
		$st_text( 'cs_note', __( 'Coming soon line', 'elementor-addon' ), __( '{date} becomes the release date.', 'elementor-addon' ) );
		$st_text( 'cs_note_nodate', __( 'Coming soon line when there is no date', 'elementor-addon' ) );
		$st_switch( 'cs_hide_price', __( 'Hide the price of coming soon products', 'elementor-addon' ) );
		echo '</section>';

		/* ---------------- Delivery date ---------------- */
		$st_card( __( 'Delivery date and time slot', 'elementor-addon' ), __( 'Customers choose a delivery date (and a time slot, if you list some) at checkout. Only dates that follow your rules are offered, and the server checks the choice again when the order is placed. Works with the classic checkout and, on WooCommerce 8.9 or newer, with the block checkout.', 'elementor-addon' ) );
		$st_switch( 'dd_enabled', __( 'Switch on the delivery date picker', 'elementor-addon' ) );
		$st_switch( 'dd_required', __( 'The customer must choose', 'elementor-addon' ), __( 'Only enforced for orders that have something to ship.', 'elementor-addon' ) );
		$st_switch( 'dd_physical', __( 'Only for orders that need shipping', 'elementor-addon' ), __( 'Virtual and downloadable orders never see the picker.', 'elementor-addon' ) );
		$st_text( 'dd_label', __( 'Date field label', 'elementor-addon' ) );
		$st_text( 'dd_time_label', __( 'Time slot field label', 'elementor-addon' ) );
		$st_text( 'dd_days', __( 'Offer dates for the next (days)', 'elementor-addon' ), '', 'number', 'min="1" max="60"' );
		$st_text( 'dd_lead', __( 'Earliest delivery: days after today', 'elementor-addon' ), __( '0 allows delivery today.', 'elementor-addon' ), 'number', 'min="0" max="30"' );
		$st_text( 'dd_cutoff', __( 'Daily cut-off hour (0 to 23, optional)', 'elementor-addon' ), __( 'Orders placed from this hour (shop time) count as the next day. Leave empty for none.', 'elementor-addon' ), 'number', 'min="0" max="23"' );
		?>
		<div class="eaa-field">
			<label><?php esc_html_e( 'Delivery days', 'elementor-addon' ); ?></label>
			<?php foreach ( $weekday_names as $eaa_num => $eaa_name ) : ?>
				<label style="margin-right:12px"><input type="checkbox" class="eaa-st-weekday" value="<?php echo (int) $eaa_num; ?>" <?php checked( in_array( $eaa_num, $days_on, true ) ); ?> /> <?php echo esc_html( $eaa_name ); ?></label>
			<?php endforeach; ?>
			<input type="hidden" name="st[dd_weekdays]" id="eaa-st-dd_weekdays" value="<?php echo esc_attr( $st['dd_weekdays'] ); ?>" />
		</div>
		<?php
		$st_area( 'dd_blackout', __( 'Days without delivery', 'elementor-addon' ), __( 'One per line: a date like 2026-12-25, or a range like 2026-12-24..2026-12-26.', 'elementor-addon' ), 3 );
		$st_area( 'dd_slots', __( 'Time slots (optional)', 'elementor-addon' ), __( 'One per line, for example 09:00-12:00. Leave empty to ask for a date only.', 'elementor-addon' ), 3 );
		$st_text( 'dd_capacity', __( 'Most orders per day (0 for no limit)', 'elementor-addon' ), __( 'A day that is full is no longer offered.', 'elementor-addon' ), 'number', 'min="0" max="10000"' );
		echo '</section>';

		/* ---------------- Abandoned carts ---------------- */
		$st_card( __( 'Abandoned cart recovery', 'elementor-addon' ), __( 'Saves the carts of shoppers whose email is known and sends up to three reminders with a link that puts the cart back. See the Abandoned carts tab for the numbers.', 'elementor-addon' ) );
		$st_switch( 'ac_enabled', __( 'Switch on abandoned cart recovery', 'elementor-addon' ) );
		$st_switch( 'ac_guests', __( 'Remember guests too (the email they type at checkout)', 'elementor-addon' ), __( 'Untick to track logged-in customers only. If your country requires consent first, untick this or use the imagint_ac_capture_allowed filter with your consent tool.', 'elementor-addon' ) );
		$st_text( 'ac_wait', __( 'A cart is abandoned after (minutes)', 'elementor-addon' ), '', 'number', 'min="15" max="1440"' );
		$st_text( 'ac_emails', __( 'Number of reminders (1 to 3)', 'elementor-addon' ), '', 'number', 'min="1" max="3"' );
		$st_text( 'ac_delay2', __( 'Second reminder: hours after the first', 'elementor-addon' ), '', 'number', 'min="1" max="720"' );
		$st_text( 'ac_delay3', __( 'Third reminder: hours after the second', 'elementor-addon' ), '', 'number', 'min="1" max="720"' );
		$st_text( 'ac_from_name', __( 'Sender name (optional)', 'elementor-addon' ) );
		$st_text( 'ac_from_email', __( 'Sender email (optional)', 'elementor-addon' ), __( 'Leave both empty to use WordPress\'s defaults.', 'elementor-addon' ), 'email' );
		for ( $eaa_i = 1; $eaa_i <= 3; $eaa_i++ ) {
			/* translators: %d: reminder number */
			$st_text( 'ac_subject' . $eaa_i, sprintf( __( 'Reminder %d: subject', 'elementor-addon' ), $eaa_i ) );
			/* translators: %d: reminder number */
			$st_area( 'ac_body' . $eaa_i, sprintf( __( 'Reminder %d: message', 'elementor-addon' ), $eaa_i ), 1 === $eaa_i ? __( 'You can use {name}, {shop_name}, {cart_items}, {recover_link}, {coupon} and {coupon_percent}. An unsubscribe link is always added.', 'elementor-addon' ) : '', 5 );
		}
		$st_switch( 'ac_coupon', __( 'Include a single-use coupon', 'elementor-addon' ), __( 'A percentage coupon that only works for that email address.', 'elementor-addon' ) );
		$st_text( 'ac_coupon_percent', __( 'Coupon discount (%)', 'elementor-addon' ), '', 'number', 'min="1" max="90"' );
		$st_text( 'ac_coupon_days', __( 'Coupon valid for (days)', 'elementor-addon' ), '', 'number', 'min="1" max="90"' );
		$st_text( 'ac_coupon_from', __( 'Add the coupon from reminder number', 'elementor-addon' ), '', 'number', 'min="1" max="3"' );
		$st_text( 'ac_keep_days', __( 'Delete saved carts after (days)', 'elementor-addon' ), '', 'number', 'min="7" max="730"' );
		echo '</section>';

		/* ---------------- Quote ---------------- */
		$st_card( __( 'Request a quote', 'elementor-addon' ), __( 'A "Request a quote" button that opens a form. Requests are saved under Imagint Addons > WooCommerce > Quotes and emailed to you. Tick "Quote only" on a product to remove its Add to cart button and price.', 'elementor-addon' ) );
		$st_switch( 'qt_enabled', __( 'Switch on request a quote', 'elementor-addon' ) );
		$st_switch( 'qt_product_button', __( 'Show the button on product pages', 'elementor-addon' ) );
		$st_switch( 'qt_cart_button', __( 'Show the button in the cart', 'elementor-addon' ), __( 'Classic cart only. For the block cart use the Request a Quote Button widget.', 'elementor-addon' ) );
		$st_text( 'qt_label', __( 'Button text', 'elementor-addon' ) );
		$st_switch( 'qt_phone', __( 'Ask for a phone number', 'elementor-addon' ) );
		$st_switch( 'qt_company', __( 'Ask for a company', 'elementor-addon' ) );
		$st_switch( 'qt_hide_price', __( 'Hide the price of "Quote only" products', 'elementor-addon' ) );
		$st_text( 'qt_notify', __( 'Send requests to (optional)', 'elementor-addon' ), __( 'Leave empty for the site admin email.', 'elementor-addon' ), 'email' );
		$st_switch( 'qt_copy', __( 'Email a copy to the customer', 'elementor-addon' ) );
		$st_text( 'qt_success', __( 'Message after sending', 'elementor-addon' ) );
		echo '</section>';

		/* ---------------- Sales notifications ---------------- */
		$st_card( __( 'Sales notifications', 'elementor-addon' ), __( 'Small pop-ups such as "Someone from Johor Bahru bought Linen Shirt". They show real orders only: there is no option to invent sales, because made-up social proof misleads shoppers and is against consumer rules in many countries. Only the buyer detail you choose below is ever shown.', 'elementor-addon' ) );
		$st_switch( 'sn_enabled', __( 'Switch on sales notifications', 'elementor-addon' ) );
		$st_select(
			'sn_who',
			__( 'Show the buyer as', 'elementor-addon' ),
			array(
				'city'       => __( 'Someone from (city)', 'elementor-addon' ),
				'first_name' => __( 'First name from (city)', 'elementor-addon' ),
				'someone'    => __( 'Someone', 'elementor-addon' ),
			),
			__( 'Never an email, a surname, an order number or a street.', 'elementor-addon' )
		);
		$st_text( 'sn_text', __( 'Text', 'elementor-addon' ), __( '{who} and {product} are replaced.', 'elementor-addon' ) );
		$st_text( 'sn_days', __( 'Use orders from the last (days)', 'elementor-addon' ), '', 'number', 'min="1" max="30"' );
		$st_text( 'sn_max', __( 'Most notices kept', 'elementor-addon' ), '', 'number', 'min="1" max="20"' );
		$st_text( 'sn_min', __( 'Show nothing until there are at least', 'elementor-addon' ), __( 'A quiet shop should not announce "1 sale this week".', 'elementor-addon' ), 'number', 'min="1" max="10"' );
		$st_select(
			'sn_position',
			__( 'Position', 'elementor-addon' ),
			array(
				'bottom-left'  => __( 'Bottom left', 'elementor-addon' ),
				'bottom-right' => __( 'Bottom right', 'elementor-addon' ),
				'top-left'     => __( 'Top left', 'elementor-addon' ),
				'top-right'    => __( 'Top right', 'elementor-addon' ),
			)
		);
		$st_text( 'sn_delay', __( 'First one after (seconds)', 'elementor-addon' ), '', 'number', 'min="0" max="60"' );
		$st_text( 'sn_duration', __( 'Each one stays (seconds)', 'elementor-addon' ), '', 'number', 'min="2" max="30"' );
		$st_text( 'sn_gap', __( 'Pause between notices (seconds)', 'elementor-addon' ), '', 'number', 'min="2" max="120"' );
		$st_switch( 'sn_link', __( 'The notice links to the product', 'elementor-addon' ) );
		$st_switch( 'sn_hide_checkout', __( 'Hide on the cart and checkout', 'elementor-addon' ) );
		$st_switch( 'sn_hide_mobile', __( 'Hide on phones', 'elementor-addon' ) );
		echo '</section>';

		/* ---------------- Gift cards ---------------- */
		$st_card( __( 'Gift cards', 'elementor-addon' ), __( 'Tick "Gift card" on a product (Product data > General) to sell it as a gift card. The buyer enters who it is for; when the order is completed a code is made and emailed. The recipient types the code in the coupon box of the cart, and what is not spent stays on the card. Manage cards in the Gift cards tab.', 'elementor-addon' ) );
		$st_switch( 'gc_enabled', __( 'Switch on gift cards', 'elementor-addon' ) );
		$st_select(
			'gc_issue_on',
			__( 'Send the gift card when the order is', 'elementor-addon' ),
			array(
				'completed'  => __( 'Completed', 'elementor-addon' ),
				'processing' => __( 'Processing (paid)', 'elementor-addon' ),
			),
			__( 'Virtual products go straight to Completed in most shops, so "Completed" is usually fine.', 'elementor-addon' )
		);
		$st_text( 'gc_prefix', __( 'Code prefix (optional)', 'elementor-addon' ), __( 'Letters and digits, at most 6. A code looks like GC-7K3M-X9QD-4HTR.', 'elementor-addon' ) );
		$st_text( 'gc_expiry_days', __( 'Cards expire after (days, 0 for never)', 'elementor-addon' ), __( 'Some countries require a minimum validity: check the rules where you sell.', 'elementor-addon' ), 'number', 'min="0" max="3650"' );
		$st_switch( 'gc_message', __( 'Let the buyer add a message', 'elementor-addon' ) );
		$st_text( 'gc_from_name', __( 'Sender name (optional)', 'elementor-addon' ) );
		$st_text( 'gc_from_email', __( 'Sender email (optional)', 'elementor-addon' ), '', 'email' );
		$st_text( 'gc_subject', __( 'Email subject', 'elementor-addon' ) );
		$st_area( 'gc_body', __( 'Email message', 'elementor-addon' ), __( 'You can use {recipient}, {sender}, {message}, {code}, {amount}, {expires} and {shop_name}.', 'elementor-addon' ), 8 );
		echo '</section>';
		?>

		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save sales tools', 'elementor-addon' ); ?></button></p>
	</form>

	<script>
	// The delivery days are checkboxes that fill one hidden field (a list such as 1,2,3).
	(function () {
		var boxes = document.querySelectorAll('.eaa-st-weekday');
		var field = document.getElementById('eaa-st-dd_weekdays');
		function sync() {
			var on = [];
			Array.prototype.forEach.call(boxes, function (b) { if (b.checked) { on.push(b.value); } });
			field.value = on.join(',');
		}
		Array.prototype.forEach.call(boxes, function (b) { b.addEventListener('change', sync); });
	})();
	</script>
</div>
