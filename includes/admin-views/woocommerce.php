<?php
/**
 * Admin view: WooCommerce
 *
 * Expects from Imagint_Woo_Settings::render_page(): $features, $rows, $settings.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_builder = class_exists( 'Imagint_Theme_Builder' );
$cpt         = $has_builder ? Imagint_Theme_Builder::CPT : 'imagint_template';

$created = isset( $_GET['created'] ) ? absint( wp_unslash( $_GET['created'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
if ( $created && ( ! $has_builder || $cpt !== get_post_type( $created ) ) ) {
	$created = 0;
}

$problem_text = array(
	'builder' => __( 'it was never built with Elementor', 'elementor-addon' ),
	'widget'  => __( 'it needs the WooCommerce Page widget', 'elementor-addon' ),
);
?>
<div class="wrap eaa-wrap eaa-woo">

	<?php
	Admin_Menu::render_masthead(
		'woocommerce',
		__( 'WooCommerce', 'elementor-addon' ),
		__( 'Choose the template of each shop page and switch the shop features of the plugin on or off.', 'elementor-addon' )
	);
	?>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'WooCommerce settings saved.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['starterfail'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'The starter template could not be added.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $created ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php esc_html_e( 'Starter template added as a draft. Open it, change the texts to your own and publish it. After that it appears in the list below, ready to be chosen. Until then your normal page stays as it is.', 'elementor-addon' ); ?>
				<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $created . '&action=elementor' ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'elementor-addon' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<?php
require_once ELEMENTOR_ADDON_PATH . 'includes/class-woo-status.php';
// One plain-words box per tab: what the feature is, and where it shows up.
$eaa_about = function ( $tab ) {
	$about = array(
		'templates' => array( __( 'Pick a design for your shop pages (cart, checkout, shop, product and so on). Leave it on Automatic if you are not sure.', 'elementor-addon' ), __( 'The shop pages your customers visit.', 'elementor-addon' ) ),
		'features' => array( __( 'On/off switches for extras such as wishlist, compare and quick view. Switch off what you do not use.', 'elementor-addon' ), __( 'Mostly on product cards and product pages.', 'elementor-addon' ) ),
		'options' => array( __( 'Settings for the extras in Shop features, such as how the colour and size buttons look.', 'elementor-addon' ), __( 'On product cards and product pages.', 'elementor-addon' ) ),
		'cart-rules' => array( __( 'Automatic offers, for example a discount or free gift when the cart reaches a certain amount.', 'elementor-addon' ), __( 'In the cart and at checkout, without the customer typing a coupon.', 'elementor-addon' ) ),
		'account' => array( __( 'Rename, reorder or hide the links customers see in their account.', 'elementor-addon' ), __( 'The menu on the My Account page.', 'elementor-addon' ) ),
		'back-in-stock' => array( __( 'Customers leave their email on a sold-out product and are told when it returns. You see who is waiting here.', 'elementor-addon' ), __( 'The “Notify me” form on a sold-out product page. It needs the Product Stock widget with the form switched on.', 'elementor-addon' ) ),
		'gift' => array( __( 'Lets customers ask for gift wrapping (you can charge for it) and add a message with their order.', 'elementor-addon' ), __( 'A box under the order notes on the checkout page. You read the choice on the order.', 'elementor-addon' ) ),
		'size-charts' => array( __( 'Size tables you write once and attach to products or categories.', 'elementor-addon' ), __( 'A “Size chart” button on the product page.', 'elementor-addon' ) ),
		'quotes' => array( __( 'Requests from customers who asked for a price instead of paying. Switch the feature on under Sales tools.', 'elementor-addon' ), __( 'A “Request a quote” button on product pages or the cart. You get each request here and by email.', 'elementor-addon' ) ),
		'sales-tools' => array( __( 'Extra selling tools: pre-orders, delivery date picking, cart reminders, quote requests, sales pop-ups and gift cards. Each has its own switch.', 'elementor-addon' ), __( 'It depends on the tool: product pages, checkout or email.', 'elementor-addon' ) ),
		'abandoned-carts' => array( __( 'Shows carts that shoppers filled but did not pay for. Switch reminders on under Sales tools.', 'elementor-addon' ), __( 'Only here in the admin. Shoppers get the reminder by email.', 'elementor-addon' ) ),
		'gift-cards' => array( __( 'Prepaid codes with a money balance that customers spend in your shop. Create and check them here.', 'elementor-addon' ), __( 'The customer enters the code in the cart or at checkout.', 'elementor-addon' ) ),
	);
	printf(
		'<p class="description eaa-card-intro"><strong>%1$s</strong> %2$s%5$s<br /><strong>%3$s</strong> %4$s %6$s</p>',
		esc_html__( 'What it is:', 'elementor-addon' ),
		esc_html( $about[ $tab ][0] ),
		esc_html__( 'Where you see it:', 'elementor-addon' ),
		esc_html( $about[ $tab ][1] ),
		Imagint_Woo_Status::badge( $tab ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		Imagint_Woo_Status::links( $tab ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	);
};
?>
<?php
$woo_tab  = Imagint_Woo_Settings::current_tab();
$woo_tabs = Imagint_Woo_Settings::tabs();
$woo_here = array();
?>
	<div class="eaa-toolbar eaa-toolbar--tabs eaa-corners">
		<nav class="eaa-tabs" aria-label="<?php esc_attr_e( 'WooCommerce groups', 'elementor-addon' ); ?>">
			<?php foreach ( Imagint_Woo_Settings::tab_groups() as $woo_group ) : ?>
				<?php
				$woo_on = in_array( $woo_tab, $woo_group[1], true );
				if ( $woo_on ) {
					$woo_here = $woo_group[1];
				}
				?>
				<a href="<?php echo esc_url( Imagint_Woo_Settings::page_url( array( 'tab' => $woo_group[1][0] ) ) ); ?>" class="eaa-tab<?php echo $woo_on ? ' is-active' : ''; ?>"<?php echo $woo_on ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $woo_group[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<div class="eaa-toolbar eaa-toolbar--tabs eaa-corners" id="eaa-settings-tabs">
		<div class="eaa-tabs" role="tablist" aria-label="<?php esc_attr_e( 'WooCommerce sections', 'elementor-addon' ); ?>">
			<?php foreach ( $woo_here as $woo_key ) : ?>
				<?php $woo_meta = $woo_tabs[ $woo_key ]; ?>
				<a href="<?php echo esc_url( Imagint_Woo_Settings::page_url( array( 'tab' => $woo_key ) ) ); ?>" class="eaa-tab<?php echo $woo_tab === $woo_key ? ' is-active' : ''; ?>" data-tab="<?php echo esc_attr( $woo_key ); ?>"<?php echo $woo_meta[1] ? '' : ' data-nosave="1"'; ?> id="eaa-stab-<?php echo esc_attr( $woo_key ); ?>" role="tab" aria-controls="eaa-spane-<?php echo esc_attr( $woo_key ); ?>" aria-selected="<?php echo $woo_tab === $woo_key ? 'true' : 'false'; ?>">
					<?php echo esc_html( $woo_meta[0] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-settings">
		<input type="hidden" name="action" value="imagint_woo_save" />
		<?php wp_nonce_field( Imagint_Woo_Settings::NONCE ); ?>
		<input type="hidden" name="tab" value="<?php echo esc_attr( $woo_tab ); ?>" class="eaa-settings-tab-field" />

		<div class="eaa-pane" data-pane="templates" id="eaa-spane-templates" role="tabpanel" aria-labelledby="eaa-stab-templates"<?php echo 'templates' === $woo_tab ? '' : ' hidden'; ?>>
			<?php $eaa_about( 'templates' ); ?>

		<!-- 1. Page templates -->
		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Page templates', 'elementor-addon' ); ?></h2>
			</header>
			<input type="hidden" name="woo_tpl_present" value="1" />
			<p class="description eaa-card-intro">
				<?php esc_html_e( 'Pick the template that replaces each WooCommerce page. Templates are designed in Templates; this screen only chooses between them. "Automatic" keeps the old behaviour: the template whose "Where to show it" conditions match is used. "WooCommerce default" turns the replacement off for that page, so the normal WooCommerce page is shown again. The Cart, Checkout, Thank You and My Account templates always keep the real WooCommerce process working: the template only designs the page around the WooCommerce Page widget.', 'elementor-addon' ); ?>
			</p>

			<?php if ( ! $has_builder ) : ?>
				<p class="eaa-status-note eaa-card-intro"><?php esc_html_e( 'The Templates feature is not available, so there is nothing to choose here.', 'elementor-addon' ); ?></p>
			<?php else : ?>
				<table class="eaa-status-table eaa-woo-table">
					<tbody>
					<?php foreach ( $rows as $type => $row ) : ?>
						<?php
						$field_id = 'eaa-woo-tpl-' . $type;
						$starter  = Imagint_Woo_Settings::starter_for( $type );
						$notes    = array();

						// Published templates that can not be used, and why.
						foreach ( $row['templates'] as $tpl ) {
							if ( '' !== $tpl['problem'] && isset( $problem_text[ $tpl['problem'] ] ) ) {
								/* translators: 1: template name, 2: the reason */
								$notes[] = sprintf( __( '"%1$s" can not be used: %2$s.', 'elementor-addon' ), $tpl['title'], $problem_text[ $tpl['problem'] ] );
							}
						}
						?>
						<tr>
							<th scope="row">
								<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $row['title'] ); ?></label>
								<p class="eaa-status-note"><?php echo esc_html( $row['text'] ); ?></p>
							</th>
							<td>
								<select id="<?php echo esc_attr( $field_id ); ?>" name="tpl[<?php echo esc_attr( $type ); ?>]" class="eaa-woo-select">
									<option value="auto" <?php selected( 0, $row['pin'] ); ?>>
										<?php echo $row['woo'] ? esc_html__( 'Automatic (the newest template of this type)', 'elementor-addon' ) : esc_html__( 'Automatic (by each template\'s "Where to show it")', 'elementor-addon' ); ?>
									</option>
									<option value="default" <?php selected( -1, $row['pin'] ); ?>><?php esc_html_e( 'WooCommerce default (no template)', 'elementor-addon' ); ?></option>
									<?php foreach ( $row['templates'] as $tpl ) : ?>
										<?php
										$is_pin   = $tpl['id'] === $row['pin'];
										$disabled = '' !== $tpl['problem'] && ! $is_pin;
										$label    = $tpl['title'];
										if ( '' !== $tpl['problem'] && isset( $problem_text[ $tpl['problem'] ] ) ) {
											/* translators: %s: the reason a template can not be used */
											$label .= ' (' . sprintf( __( 'can not be used: %s', 'elementor-addon' ), $problem_text[ $tpl['problem'] ] ) . ')';
										}
										?>
										<option value="<?php echo esc_attr( $tpl['id'] ); ?>" <?php selected( $is_pin ); ?> <?php disabled( $disabled ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>

								<p class="eaa-woo-state">
									<?php if ( 'pinned' === $row['state'] ) : ?>
										<span class="eaa-status-pill is-ok"><?php esc_html_e( 'Template in use', 'elementor-addon' ); ?></span>
									<?php elseif ( 'off' === $row['state'] ) : ?>
										<span class="eaa-status-pill"><?php esc_html_e( 'WooCommerce page', 'elementor-addon' ); ?></span>
										<?php esc_html_e( 'No template is applied to this page.', 'elementor-addon' ); ?>
									<?php elseif ( 'pinned-bad' === $row['state'] ) : ?>
										<span class="eaa-status-pill is-warn"><?php esc_html_e( 'Check', 'elementor-addon' ); ?></span>
										<?php esc_html_e( 'The template chosen before can not be used any more (deleted, not published or missing the WooCommerce Page widget), so the automatic choice applies.', 'elementor-addon' ); ?>
									<?php elseif ( 'auto' === $row['state'] ) : ?>
										<span class="eaa-status-pill is-ok"><?php esc_html_e( 'Automatic', 'elementor-addon' ); ?></span>
										<?php if ( $row['woo'] && $row['current'] ) : ?>
											<?php
											/* translators: %s: template name */
											echo esc_html( sprintf( __( 'Uses "%s".', 'elementor-addon' ), get_the_title( $row['current'] ) ) );
											?>
										<?php else : ?>
											<?php esc_html_e( 'Each template decides where it is shown.', 'elementor-addon' ); ?>
										<?php endif; ?>
									<?php else : ?>
										<span class="eaa-status-pill"><?php esc_html_e( 'No template yet', 'elementor-addon' ); ?></span>
										<?php esc_html_e( 'The normal WooCommerce page is shown.', 'elementor-addon' ); ?>
									<?php endif; ?>
								</p>

								<?php foreach ( $notes as $note ) : ?>
									<p class="eaa-status-note"><?php echo esc_html( $note ); ?></p>
								<?php endforeach; ?>

								<?php if ( $row['drafts'] > 0 ) : ?>
									<p class="eaa-status-note">
										<?php
										/* translators: %d: number of draft templates */
										echo esc_html( sprintf( _n( '%d draft template of this type. Publish it to be able to choose it.', '%d draft templates of this type. Publish one to be able to choose it.', $row['drafts'], 'elementor-addon' ), (int) $row['drafts'] ) );
										?>
									</p>
								<?php endif; ?>

								<p class="eaa-woo-links">
									<?php if ( $row['current'] ) : ?>
										<a href="<?php echo esc_url( admin_url( 'post.php?post=' . (int) $row['current'] . '&action=elementor' ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'elementor-addon' ); ?></a>
										<span aria-hidden="true">&middot;</span>
									<?php endif; ?>
									<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . $cpt . '&imagint_type=' . $type ) ); ?>"><?php esc_html_e( 'Add a template', 'elementor-addon' ); ?></a>
									<?php if ( '' !== $row['view'] ) : ?>
										<span aria-hidden="true">&middot;</span>
										<a href="<?php echo esc_url( $row['view'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View the page', 'elementor-addon' ); ?></a>
									<?php endif; ?>
									<?php if ( '' !== $starter ) : ?>
										<span aria-hidden="true">&middot;</span>
										<button type="submit" form="eaa-woo-starter" name="starter" value="<?php echo esc_attr( $starter ); ?>" class="button-link"><?php esc_html_e( 'Create from starter', 'elementor-addon' ); ?></button>
									<?php endif; ?>
								</p>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>

		</div>

		<div class="eaa-pane" data-pane="features" id="eaa-spane-features" role="tabpanel" aria-labelledby="eaa-stab-features"<?php echo 'features' === $woo_tab ? '' : ' hidden'; ?>>
			<?php $eaa_about( 'features' ); ?>
		<!-- 2. Features -->
		<section class="eaa-list-group eaa-corners">
			<input type="hidden" name="woo_feat_present" value="1" />
			<header class="eaa-list-head">
				<span class="dashicons dashicons-cart" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Shop features', 'elementor-addon' ); ?></h2>
			</header>
			<p class="eaa-list-note"><?php esc_html_e( 'Switch off a feature you do not use. Its widgets leave the Elementor panel and its code stops running on your site. Pages that already use one of those widgets show nothing in its place until you switch the feature back on.', 'elementor-addon' ); ?></p>
			<div class="eaa-rows">
				<?php foreach ( $features as $key => $feature ) : ?>
					<?php
					$on       = Imagint_Woo_Settings::is_enabled( $key );
					$input_id = 'eaa-woo-f-' . $key;
					?>
					<div class="eaa-row<?php echo $on ? '' : ' is-off'; ?>">
						<span class="dashicons <?php echo esc_attr( $feature['icon'] ); ?> eaa-row-icon" aria-hidden="true"></span>
						<div class="eaa-row-main">
							<label class="eaa-row-name" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $feature['title'] ); ?></label><?php echo Imagint_Woo_Status::badge( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
							<p class="eaa-row-desc">
								<?php echo esc_html( $feature['text'] ); ?>
								<br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( $feature['where'] ); ?>
								<?php echo Imagint_Woo_Status::links( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
								<?php if ( 'back-in-stock' === $key && class_exists( 'Imagint_Back_In_Stock_Admin' ) ) : ?>
									<a href="<?php echo esc_url( Imagint_Back_In_Stock_Admin::page_url() ); ?>"><?php esc_html_e( 'Open Back In Stock', 'elementor-addon' ); ?></a>
								<?php endif; ?>
							</p>
						</div>
						<label class="eaa-switch">
							<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="feature[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $on ); ?> />
							<span class="eaa-switch-slider"></span>
						</label>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		</div>

		<div class="eaa-pane" data-pane="options" id="eaa-spane-options" role="tabpanel" aria-labelledby="eaa-stab-options"<?php echo 'options' === $woo_tab ? '' : ' hidden'; ?>>
			<?php $eaa_about( 'options' ); ?>
		<!-- Options of the features -->
		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Wishlist, Compare and Recently viewed', 'elementor-addon' ); ?></h2>
			</header>
			<div class="eaa-group">
				<div class="eaa-field">
					<label for="eaa-wl-storage"><?php esc_html_e( 'Where a wishlist is kept', 'elementor-addon' ); ?></label>
					<select id="eaa-wl-storage" name="wl_storage">
						<option value="auto" <?php selected( 'auto', $settings['wl_storage'] ); ?>><?php esc_html_e( 'In the account of a logged-in visitor, in a cookie for guests', 'elementor-addon' ); ?></option>
						<option value="cookie" <?php selected( 'cookie', $settings['wl_storage'] ); ?>><?php esc_html_e( 'In a cookie only', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-field">
					<label for="eaa-wl-max"><?php esc_html_e( 'Products a wishlist can hold', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-wl-max" name="wl_max" class="small-text" min="1" max="200" step="1" value="<?php echo esc_attr( (int) $settings['wl_max'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-cmp-max"><?php esc_html_e( 'Products that can be compared at once', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-cmp-max" name="cmp_max" class="small-text" min="2" max="8" step="1" value="<?php echo esc_attr( (int) $settings['cmp_max'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-rv-max"><?php esc_html_e( 'Recently viewed products to remember', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-rv-max" name="rv_max" class="small-text" min="4" max="40" step="1" value="<?php echo esc_attr( (int) $settings['rv_max'] ); ?>" />
				</div>
			</div>
		</section>

		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Variation swatches', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><?php esc_html_e( 'How the swatches look. They are shown only while "Variation swatches" is switched on above.', 'elementor-addon' ); ?></p>
			<div class="eaa-group">
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="sw_labels" value="yes" <?php checked( 'yes', $settings['sw_labels'] ); ?> />
						<?php esc_html_e( 'Also turn attributes without a colour or picture into text buttons', 'elementor-addon' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'For example Size: S, M, L. Untick it to keep the dropdown for those attributes.', 'elementor-addon' ); ?></p>
				</div>
				<div class="eaa-field">
					<label for="eaa-sw-shape"><?php esc_html_e( 'Shape of colour and picture swatches', 'elementor-addon' ); ?></label>
					<select id="eaa-sw-shape" name="sw_shape">
						<option value="circle" <?php selected( 'circle', $settings['sw_shape'] ); ?>><?php esc_html_e( 'Circle', 'elementor-addon' ); ?></option>
						<option value="rounded" <?php selected( 'rounded', $settings['sw_shape'] ); ?>><?php esc_html_e( 'Rounded square', 'elementor-addon' ); ?></option>
						<option value="square" <?php selected( 'square', $settings['sw_shape'] ); ?>><?php esc_html_e( 'Square', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-field">
					<label for="eaa-sw-size"><?php esc_html_e( 'Size (px)', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-sw-size" name="sw_size" class="small-text" min="20" max="80" step="1" value="<?php echo esc_attr( (int) $settings['sw_size'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-sw-selected"><?php esc_html_e( 'Color of the chosen swatch', 'elementor-addon' ); ?></label>
					<input type="color" id="eaa-sw-selected" name="sw_selected" value="<?php echo esc_attr( $settings['sw_selected'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-sw-unavailable"><?php esc_html_e( 'Combinations that are not available', 'elementor-addon' ); ?></label>
					<select id="eaa-sw-unavailable" name="sw_unavailable">
						<option value="cross" <?php selected( 'cross', $settings['sw_unavailable'] ); ?>><?php esc_html_e( 'Faded with a line through', 'elementor-addon' ); ?></option>
						<option value="blur" <?php selected( 'blur', $settings['sw_unavailable'] ); ?>><?php esc_html_e( 'Faded and blurred', 'elementor-addon' ); ?></option>
						<option value="hide" <?php selected( 'hide', $settings['sw_unavailable'] ); ?>><?php esc_html_e( 'Hidden', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="sw_tooltip" value="yes" <?php checked( 'yes', $settings['sw_tooltip'] ); ?> />
						<?php esc_html_e( 'Show the name when the mouse is over a swatch', 'elementor-addon' ); ?>
					</label>
				</div>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="sw_show_value" value="yes" <?php checked( 'yes', $settings['sw_show_value'] ); ?> />
						<?php esc_html_e( 'Show the chosen name next to the attribute name (Colour: Red)', 'elementor-addon' ); ?>
					</label>
				</div>
			</div>
		</section>

		</div>

		<div class="eaa-form-actions" id="eaa-main-actions"<?php echo Imagint_Woo_Settings::tabs()[ $woo_tab ][1] ? '' : ' hidden'; ?>>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save WooCommerce settings', 'elementor-addon' ); ?></button>
		</div>
	</form>

	<?php // Cart rules: discounts, costs and shipping changes that depend on the cart. It has its own form and Save button. ?>
	<div class="eaa-pane" data-pane="cart-rules" id="eaa-spane-cart-rules" role="tabpanel" aria-labelledby="eaa-stab-cart-rules"<?php echo 'cart-rules' === $woo_tab ? '' : ' hidden'; ?>>
		<?php $eaa_about( 'cart-rules' ); ?>
		<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/cart-rules.php'; ?>
	</div>

	<div class="eaa-pane" data-pane="account" id="eaa-spane-account" role="tabpanel" aria-labelledby="eaa-stab-account"<?php echo 'account' === $woo_tab ? '' : ' hidden'; ?>>
		<?php $eaa_about( 'account' ); ?>
		<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/account-menu.php'; ?>
	</div>

	<?php // Back In Stock moved here from its own menu item; its screen is a partial. ?>
	<div class="eaa-pane" data-pane="back-in-stock" id="eaa-spane-back-in-stock" role="tabpanel" aria-labelledby="eaa-stab-back-in-stock"<?php echo 'back-in-stock' === $woo_tab ? '' : ' hidden'; ?>>
		<?php $eaa_about( 'back-in-stock' ); ?>
		<?php if ( class_exists( 'Imagint_Back_In_Stock_Admin' ) ) : ?>
			<?php if ( ! Imagint_Woo_Settings::is_enabled( 'back-in-stock' ) ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php esc_html_e( 'The Back In Stock feature is switched off, so no new sign-ups are collected and no emails are sent.', 'elementor-addon' ); ?>
						<a href="<?php echo esc_url( Imagint_Woo_Settings::page_url( array( 'tab' => 'features' ) ) ); ?>"><?php esc_html_e( 'Open Shop features', 'elementor-addon' ); ?></a>
					</p>
				</div>
			<?php endif; ?>
			<?php Imagint_Back_In_Stock_Admin::render_panel(); ?>
		<?php endif; ?>
	</div>


	<div class="eaa-pane" data-pane="gift" id="eaa-spane-gift" role="tabpanel" aria-labelledby="eaa-stab-gift"<?php echo 'gift' === $woo_tab ? '' : ' hidden'; ?>>
		<?php $eaa_about( 'gift' ); ?>
		<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/gift-options.php'; ?>
	</div>

	<?php foreach ( array( 'sales-tools' => 'sales-tools', 'abandoned-carts' => 'abandoned-carts', 'gift-cards' => 'gift-cards', 'size-charts' => 'post-list', 'quotes' => 'post-list' ) as $eaa_pane_key => $eaa_pane_file ) : ?>
		<div class="eaa-pane" data-pane="<?php echo esc_attr( $eaa_pane_key ); ?>" id="eaa-spane-<?php echo esc_attr( $eaa_pane_key ); ?>" role="tabpanel" aria-labelledby="eaa-stab-<?php echo esc_attr( $eaa_pane_key ); ?>"<?php echo $eaa_pane_key === $woo_tab ? '' : ' hidden'; ?>>
			<?php $eaa_about( $eaa_pane_key ); ?>
			<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/' . $eaa_pane_file . '.php'; ?>
		</div>
	<?php endforeach; ?>

	<?php // Separate form (forms can't be nested); the "Create from starter" buttons above point at it with the form attribute. ?>
	<form method="post" id="eaa-woo-starter" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="imagint_woo_starter" />
		<?php wp_nonce_field( 'imagint_woo_starter' ); ?>
	</form>

</div>
