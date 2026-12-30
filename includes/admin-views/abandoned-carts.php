<?php
/**
 * Admin view: WooCommerce > Abandoned carts
 *
 * Numbers and the newest saved carts. The settings are in the Sales tools tab.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ac_on     = Imagint_Shop_Tools::is_on( 'recovery' );
$ac_stats  = Imagint_Cart_Recovery::stats( 30 );
$ac_rows   = Imagint_Cart_Recovery::recent( 50 );
$ac_money  = Imagint_Cart_Recovery::recovered_total( 30 );
$ac_notice = isset( $_GET['ac_notice'] ) ? sanitize_key( wp_unslash( $_GET['ac_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ac_labels = array(
	'active'    => __( 'In use', 'elementor-addon' ),
	'abandoned' => __( 'Abandoned', 'elementor-addon' ),
	'recovered' => __( 'Recovered', 'elementor-addon' ),
	'optout'    => __( 'Unsubscribed', 'elementor-addon' ),
);
?>
<div class="eaa-woo-carts">

	<?php if ( 'deleted' === $ac_notice || 'cleared' === $ac_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( 'cleared' === $ac_notice ? __( 'All saved carts were deleted.', 'elementor-addon' ) : __( 'The saved cart was deleted.', 'elementor-addon' ) ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $ac_on ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'Abandoned cart recovery is off, so no new carts are saved and no reminders are sent. Switch it on in the Sales tools tab.', 'elementor-addon' ); ?></p></div>
	<?php endif; ?>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head"><h2><?php esc_html_e( 'Last 30 days', 'elementor-addon' ); ?></h2></header>
		<table class="eaa-status-table">
			<tbody>
				<tr><th scope="row"><?php esc_html_e( 'Carts abandoned', 'elementor-addon' ); ?></th><td><?php echo esc_html( number_format_i18n( $ac_stats['abandoned'] + $ac_stats['recovered'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Reminder emails sent', 'elementor-addon' ); ?></th><td><?php echo esc_html( number_format_i18n( $ac_stats['reminders'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Carts recovered (an order followed)', 'elementor-addon' ); ?></th><td><?php echo esc_html( number_format_i18n( $ac_stats['recovered'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Value of those orders', 'elementor-addon' ); ?></th><td><?php echo wp_kses_post( wc_price( $ac_money ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Unsubscribed', 'elementor-addon' ); ?></th><td><?php echo esc_html( number_format_i18n( $ac_stats['optout'] ) ); ?></td></tr>
			</tbody>
		</table>
		<p class="description eaa-card-intro"><?php esc_html_e( '"Recovered" counts carts that were followed by an order from the same shopper, whether or not the reminder email was what brought them back.', 'elementor-addon' ); ?></p>
	</section>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head"><h2><?php esc_html_e( 'Newest saved carts', 'elementor-addon' ); ?></h2></header>
		<?php if ( ! $ac_rows ) : ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'No carts saved yet. A cart is saved once the shopper\'s email is known.', 'elementor-addon' ); ?></p>
		<?php else : ?>
			<table class="eaa-status-table eaa-data-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Email', 'elementor-addon' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Items', 'elementor-addon' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Total', 'elementor-addon' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'elementor-addon' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Reminders', 'elementor-addon' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Last change', 'elementor-addon' ); ?></th>
						<th scope="col"></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ac_rows as $ac_row ) : ?>
						<?php $ac_items = json_decode( (string) $ac_row['items'], true ); ?>
						<tr>
							<td><?php echo esc_html( $ac_row['email'] ); ?></td>
							<td><?php echo esc_html( is_array( $ac_items ) ? count( $ac_items ) : 0 ); ?></td>
							<td><?php echo wp_kses_post( wc_price( (float) $ac_row['total'], array( 'currency' => $ac_row['currency'] ) ) ); ?></td>
							<td><?php echo esc_html( isset( $ac_labels[ $ac_row['status'] ] ) ? $ac_labels[ $ac_row['status'] ] : $ac_row['status'] ); ?></td>
							<td><?php echo esc_html( (int) $ac_row['emails_sent'] ); ?></td>
							<td><?php echo esc_html( get_date_from_gmt( $ac_row['updated'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this saved cart?', 'elementor-addon' ) ); ?>');">
									<?php wp_nonce_field( Imagint_Cart_Recovery::ADMIN_NONCE ); ?>
									<input type="hidden" name="action" value="imagint_ac_delete" />
									<input type="hidden" name="token" value="<?php echo esc_attr( $ac_row['token'] ); ?>" />
									<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete', 'elementor-addon' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="eaa-row-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete every saved cart? This cannot be undone.', 'elementor-addon' ) ); ?>');">
					<?php wp_nonce_field( Imagint_Cart_Recovery::ADMIN_NONCE ); ?>
					<input type="hidden" name="action" value="imagint_ac_clear" />
					<button type="submit" class="button"><?php esc_html_e( 'Delete all saved carts', 'elementor-addon' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
	</section>
</div>
