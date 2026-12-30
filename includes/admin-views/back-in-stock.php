<?php
/**
 * Admin view: Back In Stock tab of the WooCommerce screen (subscribers and email settings)
 *
 * Included by Imagint_Back_In_Stock_Admin::render_panel().
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen, every button has its own nonce.
$bis_tab     = isset( $_GET['bis_tab'] ) && 'email' === sanitize_key( wp_unslash( $_GET['bis_tab'] ) ) ? 'email' : 'subscribers';
$bis_product = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
$bis_search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$bis_paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$bis_code    = isset( $_GET['bis_notice'] ) ? sanitize_key( wp_unslash( $_GET['bis_notice'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$bis_notice = '' !== $bis_code ? Imagint_Back_In_Stock_Admin::notice( $bis_code ) : array();
if ( 'cleanup_done' === $bis_code ) {
	$bis_n      = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$bis_notice = array(
		'success',
		sprintf(
			/* translators: %s: number of signups removed */
			_n( '%s old signup was removed.', '%s old signups were removed.', $bis_n, 'elementor-addon' ),
			number_format_i18n( $bis_n )
		),
	);
}
$bis_totals = Imagint_Back_In_Stock_Admin::totals();

$bis_ret = array( 'tab' => $bis_tab );
if ( $bis_product ) {
	$bis_ret['product'] = $bis_product;
}
if ( '' !== $bis_search ) {
	$bis_ret['s'] = $bis_search;
}
?>
<div class="eaa-bis">

	<p class="eaa-bis-top">
		<?php esc_html_e( 'See who is waiting for a product, and change the email they get when it is back.', 'elementor-addon' ); ?>
		<a class="button" href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::export_url() ); ?>"><?php esc_html_e( 'Download all as CSV', 'elementor-addon' ); ?></a>
	</p>

	<?php if ( ! empty( $bis_notice ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $bis_notice[0] ); ?> is-dismissible">
			<p><?php echo esc_html( $bis_notice[1] ); ?></p>
		</div>
	<?php endif; ?>

	<div class="eaa-tabs eaa-tabs--sub">
		<a href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers' ) ) ); ?>" class="eaa-tab<?php echo 'subscribers' === $bis_tab ? ' is-active' : ''; ?>">
			<?php esc_html_e( 'Subscribers', 'elementor-addon' ); ?>
		</a>
		<a href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'email' ) ) ); ?>" class="eaa-tab<?php echo 'email' === $bis_tab ? ' is-active' : ''; ?>">
			<?php esc_html_e( 'Email settings', 'elementor-addon' ); ?>
		</a>
	</div>

<?php if ( 'subscribers' === $bis_tab ) : ?>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head">
			<h2>
				<?php
				if ( $bis_product ) {
					esc_html_e( 'Waiting list of one product', 'elementor-addon' );
				} elseif ( '' !== $bis_search ) {
					esc_html_e( 'Search results', 'elementor-addon' );
				} else {
					esc_html_e( 'Waiting lists', 'elementor-addon' );
				}
				?>
			</h2>
		</header>

		<div class="eaa-card-body">

		<p class="description" style="margin:0 0 12px;">
			<?php
			printf(
				/* translators: 1: number of people, 2: number of products */
				esc_html( _n( '%1$s person is waiting, across %2$s product.', '%1$s people are waiting, across %2$s products.', $bis_totals['people'], 'elementor-addon' ) ),
				esc_html( number_format_i18n( $bis_totals['people'] ) ),
				esc_html( number_format_i18n( $bis_totals['products'] ) )
			);
			?>
			<?php esc_html_e( 'Visitors join a list with the "Notify me" form of the Product Stock widget. Each person gets one email when the product is back, then is removed from the list.', 'elementor-addon' ); ?>
		</p>

		<form method="get" style="margin:0 0 16px;">
			<input type="hidden" name="page" value="<?php echo esc_attr( Imagint_Woo_Settings::slug() ); ?>" />
			<input type="hidden" name="tab" value="back-in-stock" />
			<input type="hidden" name="bis_tab" value="subscribers" />
			<label class="screen-reader-text" for="eaa-bis-search"><?php esc_html_e( 'Find an email address', 'elementor-addon' ); ?></label>
			<input type="search" id="eaa-bis-search" name="s" value="<?php echo esc_attr( $bis_search ); ?>" placeholder="<?php esc_attr_e( 'Find an email address', 'elementor-addon' ); ?>" class="regular-text" />
			<button type="submit" class="button"><?php esc_html_e( 'Search', 'elementor-addon' ); ?></button>
			<?php if ( '' !== $bis_search || $bis_product ) : ?>
				<a class="button-link" style="margin-left:8px;" href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers' ) ) ); ?>"><?php esc_html_e( 'Show all products', 'elementor-addon' ); ?></a>
			<?php endif; ?>
		</form>

		<?php
		$bis_rows = null;
		if ( $bis_product ) {
			$bis_rows = Imagint_Back_In_Stock_Admin::rows_of( $bis_product );
		} elseif ( '' !== $bis_search ) {
			$bis_rows = Imagint_Back_In_Stock_Admin::rows_matching( $bis_search );
		}
		?>

		<?php if ( null !== $bis_rows ) : ?>

			<?php if ( $bis_product ) : ?>
				<?php $bis_edit = Imagint_Back_In_Stock_Admin::edit_link( $bis_product ); ?>
				<p style="margin:0 0 12px;">
					<strong><?php echo esc_html( Imagint_Back_In_Stock_Admin::product_label( $bis_product ) ); ?></strong>
					<span class="description"> &middot; <?php echo esc_html( Imagint_Back_In_Stock_Admin::stock_label( $bis_product ) ); ?></span>
					<?php if ( $bis_edit ) : ?>
						&middot; <a href="<?php echo esc_url( $bis_edit ); ?>"><?php esc_html_e( 'Edit product', 'elementor-addon' ); ?></a>
					<?php endif; ?>
				</p>
				<p style="margin:0 0 12px;">
					<?php if ( ! empty( $bis_rows ) ) : ?>
						<?php echo Imagint_Back_In_Stock_Admin::button_form( 'imagint_bis_send_now', __( 'Send the emails now', 'elementor-addon' ), array( 'product_id' => $bis_product ), $bis_ret, '', 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
						<a class="button" href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::export_url( $bis_product ) ); ?>"><?php esc_html_e( 'Download CSV', 'elementor-addon' ); ?></a>
						<?php echo Imagint_Back_In_Stock_Admin::button_form( 'imagint_bis_clear', __( 'Clear the list', 'elementor-addon' ), array( 'product_id' => $bis_product ), $bis_ret, __( 'Remove everyone from this list? They will not get an email. This cannot be undone.', 'elementor-addon' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php if ( empty( $bis_rows ) ) : ?>
				<p><?php echo '' !== $bis_search ? esc_html__( 'No signup matches that address.', 'elementor-addon' ) : esc_html__( 'Nobody is waiting for this product.', 'elementor-addon' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Email', 'elementor-addon' ); ?></th>
							<?php if ( ! $bis_product ) : ?>
								<th><?php esc_html_e( 'Product', 'elementor-addon' ); ?></th>
							<?php endif; ?>
							<th><?php esc_html_e( 'Signed up', 'elementor-addon' ); ?></th>
							<th style="width:110px;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $bis_rows as $bis_row ) : ?>
							<?php list( $bis_time, $bis_email ) = Imagint_Back_In_Stock_Admin::split_row( $bis_row->meta_value ); ?>
							<tr>
								<td><?php echo esc_html( $bis_email ); ?></td>
								<?php if ( ! $bis_product ) : ?>
									<td><a href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers', 'product' => (int) $bis_row->post_id ) ) ); ?>"><?php echo esc_html( Imagint_Back_In_Stock_Admin::product_label( (int) $bis_row->post_id ) ); ?></a></td>
								<?php endif; ?>
								<td><?php echo Imagint_Back_In_Stock_Admin::format_time( $bis_time ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td>
								<td><?php echo Imagint_Back_In_Stock_Admin::button_form( 'imagint_bis_delete_row', __( 'Remove', 'elementor-addon' ), array( 'meta_id' => (int) $bis_row->meta_id ), $bis_ret, __( 'Remove this address from the list?', 'elementor-addon' ), 'button button-small' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

		<?php else : ?>

			<?php
			$bis_list  = Imagint_Back_In_Stock_Admin::waiting_products( $bis_paged );
			$bis_pages = (int) ceil( $bis_totals['products'] / Imagint_Back_In_Stock_Admin::PER_PAGE );
			?>
			<?php if ( empty( $bis_list ) ) : ?>
				<p><?php esc_html_e( 'Nobody is waiting for anything yet. Add the Product Stock widget to your product page and turn on "Show Email Signup": it appears when a product is out of stock.', 'elementor-addon' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Product', 'elementor-addon' ); ?></th>
							<th style="width:90px;"><?php esc_html_e( 'Waiting', 'elementor-addon' ); ?></th>
							<th><?php esc_html_e( 'Oldest signup', 'elementor-addon' ); ?></th>
							<th><?php esc_html_e( 'Stock now', 'elementor-addon' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $bis_list as $bis_item ) : ?>
							<?php $bis_id = (int) $bis_item->id; ?>
							<tr>
								<td><a href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers', 'product' => $bis_id ) ) ); ?>"><strong><?php echo esc_html( Imagint_Back_In_Stock_Admin::product_label( $bis_id ) ); ?></strong></a></td>
								<td><?php echo esc_html( number_format_i18n( (int) $bis_item->cnt ) ); ?></td>
								<td><?php echo Imagint_Back_In_Stock_Admin::format_time( (int) $bis_item->oldest ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td>
								<td><?php echo esc_html( Imagint_Back_In_Stock_Admin::stock_label( $bis_id ) ); ?></td>
								<td>
									<a class="button button-small" href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers', 'product' => $bis_id ) ) ); ?>"><?php esc_html_e( 'View list', 'elementor-addon' ); ?></a>
									<a class="button button-small" href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::export_url( $bis_id ) ); ?>"><?php esc_html_e( 'CSV', 'elementor-addon' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php if ( $bis_pages > 1 ) : ?>
					<div class="tablenav"><div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', Imagint_Back_In_Stock_Admin::page_url( array( 'bis_tab' => 'subscribers' ) ) ),
									'format'    => '',
									'current'   => $bis_paged,
									'total'     => $bis_pages,
									'prev_text' => '&laquo;',
									'next_text' => '&raquo;',
								)
							)
						);
						?>
					</div></div>
				<?php endif; ?>
			<?php endif; ?>

		<?php endif; ?>

		</div>
	</section>

	<?php if ( null === $bis_rows ) : ?>
		<?php $bis_keep = Imagint_Back_In_Stock::keep_days(); ?>
		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Old signups', 'elementor-addon' ); ?></h2>
			</header>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php echo Imagint_Back_In_Stock_Admin::hidden( 'imagint_bis_save_cleanup' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<div class="eaa-field">
					<label for="eaa-bis-keep"><?php esc_html_e( 'Remove a signup after this many days (0 = keep it until the email is sent)', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-bis-keep" name="keep_days" class="small-text" min="0" max="3650" step="1" value="<?php echo esc_attr( (string) $bis_keep ); ?>" />
					<p class="description"><?php esc_html_e( 'A product that never comes back would keep its list forever. With a number here, people who have waited longer than that are removed once a day, without an email. 180 days (about 6 months) is a common choice.', 'elementor-addon' ); ?></p>
				</div>
				<div class="eaa-card-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'elementor-addon' ); ?></button>
					<?php if ( $bis_keep > 0 ) : ?>
						<button type="submit" form="eaa-bis-run-cleanup" class="button"><?php esc_html_e( 'Remove old signups now', 'elementor-addon' ); ?></button>
					<?php endif; ?>
				</div>
			</form>
			<?php if ( $bis_keep > 0 ) : ?>
				<form method="post" id="eaa-bis-run-cleanup" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php echo Imagint_Back_In_Stock_Admin::hidden( 'imagint_bis_run_cleanup' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				</form>
			<?php endif; ?>
		</section>
	<?php endif; ?>

<?php else : ?>

	<?php
	$bis_cfg      = Imagint_Back_In_Stock::email_settings();
	$bis_defaults = Imagint_Back_In_Stock::email_defaults();
	$bis_sample   = Imagint_Back_In_Stock_Admin::sample_product();
	$bis_me       = wp_get_current_user();
	?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php echo Imagint_Back_In_Stock_Admin::hidden( 'imagint_bis_save_email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'The email', 'elementor-addon' ); ?></h2>
			</header>

			<p class="description eaa-card-intro">
				<?php esc_html_e( 'This is the one email a visitor gets when a product they waited for is back in stock. You can use {product} (the product name), {site} (your site name) and {link} (the product address) in the subject and the message. Leave a box empty to use the standard text.', 'elementor-addon' ); ?>
			</p>

			<div class="eaa-field">
				<label for="eaa-bis-subject"><?php esc_html_e( 'Subject', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-bis-subject" name="subject" class="large-text" value="<?php echo esc_attr( $bis_cfg['subject'] ); ?>" placeholder="<?php echo esc_attr( $bis_defaults['subject'] ); ?>" />
			</div>

			<div class="eaa-field">
				<label for="eaa-bis-heading"><?php esc_html_e( 'Opening line', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-bis-heading" name="heading" class="large-text" value="<?php echo esc_attr( $bis_cfg['heading'] ); ?>" placeholder="<?php echo esc_attr( $bis_defaults['heading'] ); ?>" />
			</div>

			<div class="eaa-field">
				<label for="eaa-bis-message"><?php esc_html_e( 'Message', 'elementor-addon' ); ?></label>
				<textarea id="eaa-bis-message" name="message" rows="4" class="large-text"><?php echo esc_textarea( $bis_cfg['message'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Plain text is fine. Simple HTML such as <strong> and <a href="{link}"> also works.', 'elementor-addon' ); ?></p>
			</div>

			<div class="eaa-field">
				<label for="eaa-bis-button"><?php esc_html_e( 'Button text', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-bis-button" name="button" class="regular-text" value="<?php echo esc_attr( $bis_cfg['button'] ); ?>" placeholder="<?php echo esc_attr( $bis_defaults['button'] ); ?>" />
				<input type="color" name="button_color" value="<?php echo esc_attr( $bis_cfg['button_color'] ); ?>" aria-label="<?php esc_attr_e( 'Button colour', 'elementor-addon' ); ?>" style="vertical-align:middle;margin-left:8px;" />
			</div>

			<div class="eaa-field">
				<label for="eaa-bis-note"><?php esc_html_e( 'Small note under the button', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-bis-note" name="note" class="large-text" value="<?php echo esc_attr( $bis_cfg['note'] ); ?>" placeholder="<?php echo esc_attr( $bis_defaults['note'] ); ?>" />
				<p class="description"><?php esc_html_e( 'The line about why they got this email and the Unsubscribe link always stay at the bottom. They are needed so people can opt out.', 'elementor-addon' ); ?></p>
			</div>
		</section>

		<div class="eaa-form-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save email settings', 'elementor-addon' ); ?></button>
			<button type="submit" name="reset" value="1" class="button" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Go back to the standard email text?', 'elementor-addon' ) ) ); ?>);"><?php esc_html_e( 'Use the standard text', 'elementor-addon' ); ?></button>
		</div>
	</form>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head">
			<h2><?php esc_html_e( 'Preview', 'elementor-addon' ); ?></h2>
		</header>
		<div class="eaa-card-body">
		<?php if ( $bis_sample ) : ?>
			<?php $bis_mail = Imagint_Back_In_Stock::render_email( $bis_sample, 'preview@example.com' ); ?>
			<p class="description" style="margin:0 0 8px;">
				<?php
				printf(
					/* translators: %s: subject line */
					esc_html__( 'Subject: %s', 'elementor-addon' ),
					'<strong>' . esc_html( $bis_mail['subject'] ) . '</strong>'
				);
				?>
				<br />
				<?php esc_html_e( 'Shown with your latest product and your saved settings. Save first to see changes.', 'elementor-addon' ); ?>
			</p>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:8px 20px;max-width:560px;font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222;">
				<?php echo $bis_mail['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by Imagint_Back_In_Stock::render_email(). ?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'Publish a product to see a preview.', 'elementor-addon' ); ?></p>
		<?php endif; ?>
		</div>
	</section>

	<section class="eaa-card eaa-corners">
		<header class="eaa-card-head">
			<h2><?php esc_html_e( 'Send a test email', 'elementor-addon' ); ?></h2>
		</header>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php echo Imagint_Back_In_Stock_Admin::hidden( 'imagint_bis_test_email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<div class="eaa-field">
				<label for="eaa-bis-test-to"><?php esc_html_e( 'Send it to', 'elementor-addon' ); ?></label>
				<input type="email" id="eaa-bis-test-to" name="test_to" class="regular-text" value="<?php echo esc_attr( $bis_me->user_email ); ?>" />
				<p class="description"><?php esc_html_e( 'Sends the saved email, with your latest product, so you can check how it looks in a real inbox.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-card-actions"><button type="submit" class="button"><?php esc_html_e( 'Send test email', 'elementor-addon' ); ?></button></div>
		</form>
	</section>

<?php endif; ?>

</div>
