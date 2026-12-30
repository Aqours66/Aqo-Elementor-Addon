<?php
/**
 * Admin view: Gift options (a section of the WooCommerce screen).
 *
 * Has its own form and Save button. Saved by Imagint_Gift_Options::handle_save().
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gift_s      = Imagint_Gift_Options::settings();
$gift_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';
$gift_saved  = isset( $_GET['gift_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
?>
<div class="eaa-gift">

	<?php if ( $gift_saved ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Gift options saved.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Imagint_Gift_Options::ACTION ); ?>" />
		<?php wp_nonce_field( Imagint_Gift_Options::NONCE ); ?>

		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Gift options at checkout', 'elementor-addon' ); ?></h2>
			</header>
			<div class="eaa-group">
				<p class="description eaa-card-intro">
					<?php esc_html_e( 'Shows a gift wrap tick box and a gift message under the order notes of the checkout (classic and block checkout). Gift wrap is added to the order as a fee. The wrap choice, the name and the message appear on the order screen, in the order emails and on the order page of the customer.', 'elementor-addon' ); ?>
				</p>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[enabled]" value="1" <?php checked( 'yes', $gift_s['enabled'] ); ?> />
						<strong><?php esc_html_e( 'Show gift options at checkout', 'elementor-addon' ); ?></strong>
					</label>
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-title"><?php esc_html_e( 'Box title', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-gift-title" class="regular-text" name="gift[title]" maxlength="60" value="<?php echo esc_attr( $gift_s['title'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[physical_only]" value="1" <?php checked( 'yes', $gift_s['physical_only'] ); ?> />
						<?php esc_html_e( 'Only show it when the order has something to ship (hide it for virtual and downloadable products)', 'elementor-addon' ); ?>
					</label>
				</div>
			</div>
		</section>

		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Gift wrap', 'elementor-addon' ); ?></h2>
			</header>
			<div class="eaa-group">
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[wrap]" value="1" <?php checked( 'yes', $gift_s['wrap'] ); ?> />
						<?php esc_html_e( 'Offer gift wrap', 'elementor-addon' ); ?>
					</label>
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-wrap-text"><?php esc_html_e( 'Tick box text', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-gift-wrap-text" class="regular-text" name="gift[wrap_text]" maxlength="120" value="<?php echo esc_attr( $gift_s['wrap_text'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-wrap-label"><?php esc_html_e( 'Name of the fee on the order', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-gift-wrap-label" class="regular-text" name="gift[wrap_label]" maxlength="60" value="<?php echo esc_attr( $gift_s['wrap_label'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-wrap-price">
						<?php
						/* translators: %s: currency symbol */
						echo esc_html( sprintf( __( 'Price (%s)', 'elementor-addon' ), $gift_symbol ) );
						?>
					</label>
					<input type="text" id="eaa-gift-wrap-price" class="small-text" name="gift[wrap_price]" inputmode="decimal" value="<?php echo esc_attr( $gift_s['wrap_price'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-styles"><?php esc_html_e( 'Wrap styles (optional)', 'elementor-addon' ); ?></label>
					<textarea id="eaa-gift-styles" class="large-text" rows="4" name="gift[wrap_styles]" placeholder="<?php esc_attr_e( "Kraft paper | 4\nRed ribbon | 6", 'elementor-addon' ); ?>"><?php echo esc_textarea( $gift_s['wrap_styles'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One style per line as "Name | price" (up to 6). With two or more lines the shopper chooses a style. Leave empty for one wrap at the price above.', 'elementor-addon' ); ?></p>
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-free">
						<?php
						/* translators: %s: currency symbol */
						echo esc_html( sprintf( __( 'Free when the cart subtotal reaches (%s)', 'elementor-addon' ), $gift_symbol ) );
						?>
					</label>
					<input type="text" id="eaa-gift-free" class="small-text" name="gift[free_over]" inputmode="decimal" value="<?php echo esc_attr( $gift_s['free_over'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Leave empty to always charge for it.', 'elementor-addon' ); ?></p>
				</div>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[taxable]" value="1" <?php checked( 'yes', $gift_s['taxable'] ); ?> />
						<?php esc_html_e( 'The fee is taxable', 'elementor-addon' ); ?>
					</label>
					<select name="gift[tax_class]">
						<?php foreach ( Imagint_Gift_Options::tax_classes() as $gift_slug => $gift_name ) : ?>
							<option value="<?php echo esc_attr( $gift_slug ); ?>" <?php selected( $gift_s['tax_class'], $gift_slug ); ?>><?php echo esc_html( $gift_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</section>

		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Gift message', 'elementor-addon' ); ?></h2>
			</header>
			<div class="eaa-group">
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[message]" value="1" <?php checked( 'yes', $gift_s['message'] ); ?> />
						<?php esc_html_e( 'Offer a gift message', 'elementor-addon' ); ?>
					</label>
				</div>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="gift[to_field]" value="1" <?php checked( 'yes', $gift_s['to_field'] ); ?> />
						<?php esc_html_e( 'Also ask who the gift is for (a "To" name)', 'elementor-addon' ); ?>
					</label>
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-msg-label"><?php esc_html_e( 'Message field label', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-gift-msg-label" class="regular-text" name="gift[message_label]" maxlength="60" value="<?php echo esc_attr( $gift_s['message_label'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-gift-max"><?php esc_html_e( 'Longest message (characters)', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-gift-max" class="small-text" name="gift[max_length]" min="50" max="500" step="10" value="<?php echo esc_attr( (int) $gift_s['max_length'] ); ?>" />
				</div>
			</div>
		</section>

		<div class="eaa-form-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save gift options', 'elementor-addon' ); ?></button>
		</div>
	</form>
</div>
