<?php
/**
 * Admin view: WooCommerce > Gift cards
 *
 * Make a card by hand, and see, switch off, adjust or resend the cards. Settings are in Sales tools.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gc_on     = Imagint_Shop_Tools::is_on( 'giftcard' );
$gc_rows   = Imagint_Gift_Card::recent( 100 );
$gc_notice = isset( $_GET['gc_notice'] ) ? sanitize_key( wp_unslash( $_GET['gc_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$gc_notes  = array(
	'created' => __( 'The gift card was created.', 'elementor-addon' ),
	'saved'   => __( 'Saved.', 'elementor-addon' ),
	'sent'    => __( 'The gift card was emailed again.', 'elementor-addon' ),
);
?>
<div class="eaa-woo-giftcards">

	<?php if ( isset( $gc_notes[ $gc_notice ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $gc_notes[ $gc_notice ] ); ?></p></div>
	<?php elseif ( 'invalid' === $gc_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'That did not work. Check the amount and the email address.', 'elementor-addon' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $gc_on ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'Gift cards are off, so they cannot be sold or used. Cards you already made are kept. Switch them on in the Sales tools tab.', 'elementor-addon' ); ?></p></div>
	<?php endif; ?>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head"><h2><?php esc_html_e( 'Make a gift card', 'elementor-addon' ); ?></h2></header>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-gc-form">
			<?php wp_nonce_field( Imagint_Gift_Card::ADMIN_NONCE ); ?>
			<input type="hidden" name="action" value="imagint_gc_create" />
			<p><label><?php esc_html_e( 'Amount', 'elementor-addon' ); ?><input type="number" name="amount" min="0.01" step="0.01" required /></label></p>
			<p><label><?php esc_html_e( 'Recipient name', 'elementor-addon' ); ?><input type="text" name="to_name" maxlength="100" /></label></p>
			<p><label><?php esc_html_e( 'Recipient email (optional)', 'elementor-addon' ); ?><input type="email" name="to_email" maxlength="190" /></label></p>
			<p class="eaa-gc-send"><label><input type="checkbox" name="send_email" value="1" /> <?php esc_html_e( 'Email it now', 'elementor-addon' ); ?></label></p>
			<p class="eaa-gc-submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Make gift card', 'elementor-addon' ); ?></button></p>
		</form>
	</section>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head"><h2><?php esc_html_e( 'Gift cards', 'elementor-addon' ); ?></h2></header>
		<?php if ( ! $gc_rows ) : ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'No gift cards yet.', 'elementor-addon' ); ?></p>
		<?php else : ?>
			<ul class="eaa-gc-list">
				<?php foreach ( $gc_rows as $gc ) : ?>
					<?php
					$gc_usable = Imagint_Gift_Card::is_usable( $gc, time() );
					$gc_off    = 'disabled' === $gc['status'];
					$gc_status = $gc_off ? __( 'Switched off', 'elementor-addon' ) : ( (float) $gc['balance'] <= 0 ? __( 'Used up', 'elementor-addon' ) : ( $gc_usable ? __( 'Active', 'elementor-addon' ) : __( 'Expired', 'elementor-addon' ) ) );
					$gc_pill   = $gc_off ? 'is-error' : ( $gc_usable ? 'is-ok' : 'is-warn' );
					$gc_left   = (float) $gc['initial'] > 0 ? max( 0, min( 100, 100 * (float) $gc['balance'] / (float) $gc['initial'] ) ) : 0;
					?>
					<li class="eaa-gc-item<?php echo $gc_usable ? '' : ' is-inactive'; ?>">
						<div class="eaa-gc-top">
							<code class="eaa-gc-code"><?php echo esc_html( $gc['code'] ); ?></code>
							<span class="eaa-status-pill <?php echo esc_attr( $gc_pill ); ?>"><?php echo esc_html( $gc_status ); ?></span>
						</div>
						<dl class="eaa-gc-facts">
							<div>
								<dt><?php esc_html_e( 'Balance', 'elementor-addon' ); ?></dt>
								<dd>
									<strong><?php echo wp_kses_post( wc_price( (float) $gc['balance'], array( 'currency' => $gc['currency'] ) ) ); ?></strong>
									<span class="description">/ <?php echo wp_kses_post( wc_price( (float) $gc['initial'], array( 'currency' => $gc['currency'] ) ) ); ?></span>
									<span class="eaa-gc-bar" aria-hidden="true"><span style="width:<?php echo (int) $gc_left; ?>%"></span></span>
								</dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Recipient', 'elementor-addon' ); ?></dt>
								<dd>
									<?php echo '' === trim( $gc['recipient_name'] . $gc['recipient_email'] ) ? '&ndash;' : esc_html( $gc['recipient_name'] ); ?>
									<span class="description eaa-gc-email"><?php echo esc_html( $gc['recipient_email'] ); ?></span>
								</dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Order', 'elementor-addon' ); ?></dt>
								<dd><?php echo $gc['order_id'] ? '<a href="' . esc_url( get_edit_post_link( (int) $gc['order_id'] ) ? get_edit_post_link( (int) $gc['order_id'] ) : admin_url( 'admin.php?page=wc-orders&action=edit&id=' . (int) $gc['order_id'] ) ) . '">#' . (int) $gc['order_id'] . '</a>' : '&ndash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the link and the number are escaped above. ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Expires', 'elementor-addon' ); ?></dt>
								<dd><?php echo ! empty( $gc['expires'] ) ? esc_html( get_date_from_gmt( $gc['expires'], get_option( 'date_format' ) ) ) : '&ndash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd>
							</div>
						</dl>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-gc-manage">
							<?php wp_nonce_field( Imagint_Gift_Card::ADMIN_NONCE ); ?>
							<input type="hidden" name="id" value="<?php echo (int) $gc['id']; ?>" />
							<input type="number" name="change" step="0.01" placeholder="+/-" aria-label="<?php esc_attr_e( 'Add or remove an amount', 'elementor-addon' ); ?>" />
							<button type="submit" name="action" value="imagint_gc_adjust" class="button"><?php esc_html_e( 'Change balance', 'elementor-addon' ); ?></button>
							<button type="submit" name="action" value="imagint_gc_toggle" class="button"><?php echo esc_html( 'disabled' === $gc['status'] ? __( 'Switch on', 'elementor-addon' ) : __( 'Switch off', 'elementor-addon' ) ); ?></button>
							<?php if ( is_email( $gc['recipient_email'] ) ) : ?>
								<button type="submit" name="action" value="imagint_gc_resend" class="button"><?php esc_html_e( 'Resend', 'elementor-addon' ); ?></button>
							<?php endif; ?>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
</div>
