<?php
/**
 * Admin view: Widgets manager
 *
 * Expects from Admin_Menu::render_widgets():
 * $widgets, $disabled, $extensions, $disabled_extensions, $usage, $groups, $tab.
 *
 * Both lists (widgets and extensions) are always inside the one form, so a save
 * never loses the list that is not on screen. The tabs only show one at a time.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_url       = admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '-widgets' );
$widgets_tab    = $page_url;
$extensions_tab = add_query_arg( 'tab', 'extensions', $page_url );
$rescan_url     = wp_nonce_url( add_query_arg( 'action', 'elementor_addon_rescan_usage', admin_url( 'admin-post.php' ) ), Admin_Menu::NONCE_ACTION );

/**
 * One "Used on" cell for a widget row.
 */
$render_usage = function ( $slug ) use ( $usage ) {
	if ( null === $usage ) {
		echo '<span class="eaa-usage-none">&mdash;</span>';
		return;
	}

	$used  = isset( $usage['data'][ $slug ] ) ? $usage['data'][ $slug ] : array( 'count' => 0, 'posts' => array() );
	$count = (int) $used['count'];

	if ( 0 === $count ) {
		echo '<span class="eaa-usage-none">' . esc_html__( 'Not used', 'elementor-addon' ) . '</span>';
		return;
	}
	?>
	<details class="eaa-usage">
		<summary>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of pages */
					_n( '%d page', '%d pages', $count, 'elementor-addon' ),
					$count
				)
			);
			?>
		</summary>
		<ul class="eaa-usage-list">
			<?php foreach ( $used['posts'] as $row ) :
				$view = Widget_Usage::view_url( $row );
				$name = '' !== trim( $row['title'] ) ? $row['title'] : sprintf( '#%d', $row['id'] );
				?>
				<li>
					<span class="eaa-usage-title"><?php echo esc_html( $name ); ?></span>
					<span class="eaa-usage-kind"><?php echo esc_html( Widget_Usage::kind_label( $row ) ); ?><?php echo 'publish' !== $row['status'] ? ' · ' . esc_html( $row['status'] ) : ''; ?></span>
					<a href="<?php echo esc_url( Widget_Usage::edit_url( $row ) ); ?>"><?php esc_html_e( 'Edit', 'elementor-addon' ); ?></a>
					<?php if ( $view ) : ?>
						<a href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'elementor-addon' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			<?php if ( $count > count( $used['posts'] ) ) : ?>
				<li class="eaa-usage-more">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of pages not listed */
							__( '+ %d more not listed', 'elementor-addon' ),
							$count - count( $used['posts'] )
						)
					);
					?>
				</li>
			<?php endif; ?>
		</ul>
	</details>
	<span class="eaa-usage-warn"><?php esc_html_e( 'Off, but still used. These pages will lose it.', 'elementor-addon' ); ?></span>
	<?php
};

$filter_cats   = Admin_Menu::widget_filter_categories();
$filter_counts = array();
foreach ( $widgets as $w_slug => $w_meta ) {
	$w_cat                   = Admin_Menu::widget_filter_key( $w_slug );
	$filter_counts[ $w_cat ] = isset( $filter_counts[ $w_cat ] ) ? $filter_counts[ $w_cat ] + 1 : 1;
}

$ext_on = count( $extensions ) - count( array_intersect( $disabled_extensions, array_keys( $extensions ) ) );
$w_on   = count( $widgets ) - count( array_intersect( $disabled, array_keys( $widgets ) ) );
?>
<div class="wrap eaa-wrap eaa-manager">

	<?php
	Admin_Menu::render_masthead(
		'widgets',
		__( 'Widgets & extensions', 'elementor-addon' ),
		__( 'Widgets are the building blocks you drag onto a page in Elementor (a slider, a form, a map ...). Switch on the ones you use. Anything switched off disappears from the Elementor editor and loads no code on your site, which keeps it fast. Click "How to use it" under any item to see the steps.', 'elementor-addon' ),
		array(
			array(
				'label' => __( 'Export / import', 'elementor-addon' ),
				'url'   => admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '-settings&tab=backup#eaa-backup' ),
			),
		)
	);
	?>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Changes saved.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['rescanned'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Usage scan finished.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/usage-cleanup.php'; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="eaa-manager-form">
		<input type="hidden" name="action" value="elementor_addon_save_widgets" />
		<input type="hidden" name="extensions_submitted" value="1" />
		<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" id="eaa-tab-field" />
		<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>

		<div class="eaa-toolbar eaa-corners">
			<div class="eaa-tabs" role="tablist">
				<a href="<?php echo esc_url( $widgets_tab ); ?>" class="eaa-tab<?php echo 'widgets' === $tab ? ' is-active' : ''; ?>" data-tab="widgets" role="tab" aria-selected="<?php echo 'widgets' === $tab ? 'true' : 'false'; ?>">
					<?php esc_html_e( 'Widgets', 'elementor-addon' ); ?>
					<span class="eaa-count" data-count-for="widgets"><?php echo esc_html( $w_on . '/' . count( $widgets ) ); ?></span>
				</a>
				<a href="<?php echo esc_url( $extensions_tab ); ?>" class="eaa-tab<?php echo 'extensions' === $tab ? ' is-active' : ''; ?>" data-tab="extensions" role="tab" aria-selected="<?php echo 'extensions' === $tab ? 'true' : 'false'; ?>">
					<?php esc_html_e( 'Extensions', 'elementor-addon' ); ?>
					<span class="eaa-count" data-count-for="extensions"><?php echo esc_html( $ext_on . '/' . count( $extensions ) ); ?></span>
				</a>
			</div>

			<div class="eaa-tools">
				<label class="screen-reader-text" for="eaa-search"><?php esc_html_e( 'Search', 'elementor-addon' ); ?></label>
				<input type="search" id="eaa-search" class="eaa-search" placeholder="<?php esc_attr_e( 'Search by name or what it does, for example slider or contact', 'elementor-addon' ); ?>" autocomplete="off" />

				<div class="eaa-seg" role="group" aria-label="<?php esc_attr_e( 'Show', 'elementor-addon' ); ?>">
					<button type="button" class="eaa-seg-btn is-active" data-status="all"><?php esc_html_e( 'All', 'elementor-addon' ); ?></button>
					<button type="button" class="eaa-seg-btn" data-status="on"><?php esc_html_e( 'On', 'elementor-addon' ); ?></button>
					<button type="button" class="eaa-seg-btn" data-status="off"><?php esc_html_e( 'Off', 'elementor-addon' ); ?></button>
<?php if ( null !== $usage ) : ?>
<button type="button" class="eaa-seg-btn" data-status="unused"><?php esc_html_e( 'Unused', 'elementor-addon' ); ?></button>
<?php endif; ?>
				</div>

				<div class="eaa-bulk">
					<button type="button" class="button button-secondary" data-bulk="on"><?php esc_html_e( 'Turn on shown', 'elementor-addon' ); ?></button>
					<button type="button" class="button button-secondary" data-bulk="off"><?php esc_html_e( 'Turn off shown', 'elementor-addon' ); ?></button>
				</div>
			</div>
		</div>

		<p class="eaa-usage-bar">
			<?php if ( null === $usage ) : ?>
				<?php esc_html_e( 'Usage has not been scanned yet. Your site has many Elementor pages, so it only scans when you ask.', 'elementor-addon' ); ?>
				<a href="<?php echo esc_url( $rescan_url ); ?>"><?php esc_html_e( 'Scan now', 'elementor-addon' ); ?></a>
			<?php else : ?>
				<?php
				printf(
					/* translators: %s: human readable time difference, e.g. "5 minutes" */
					esc_html__( 'Usage last scanned %s ago.', 'elementor-addon' ),
					esc_html( human_time_diff( $usage['time'], time() ) )
				);
				if ( Widget_Usage::is_stale() ) {
					echo ' <strong>' . esc_html__( 'Pages have changed since then.', 'elementor-addon' ) . '</strong>';
				}
				?>
				<a href="<?php echo esc_url( $rescan_url ); ?>"><?php esc_html_e( 'Rescan', 'elementor-addon' ); ?></a>
			<?php endif; ?>
		</p>

		<!-- Widgets -->
		<div class="eaa-pane" data-pane="widgets" id="eaa-pane-widgets" role="tabpanel"<?php echo 'widgets' === $tab ? '' : ' hidden'; ?>>
			<div class="eaa-board">
<nav class="eaa-cats" role="group" aria-label="<?php esc_attr_e( 'Filter by category', 'elementor-addon' ); ?>" hidden>
			<button type="button" class="eaa-cat is-active" data-cat="all" aria-pressed="true">
				<?php esc_html_e( 'All', 'elementor-addon' ); ?>
				<span class="eaa-cat-n" data-cat-count><?php echo esc_html( count( $widgets ) ); ?></span>
			</button>
			<?php foreach ( $filter_cats as $cat_key => $cat ) :
				if ( empty( $filter_counts[ $cat_key ] ) ) {
					continue;
				}
				?>
				<button type="button" class="eaa-cat" data-cat="<?php echo esc_attr( $cat_key ); ?>" aria-pressed="false">
					<span class="dashicons <?php echo esc_attr( $cat[1] ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $cat[0] ); ?>
					<span class="eaa-cat-n" data-cat-count><?php echo esc_html( $filter_counts[ $cat_key ] ); ?></span>
				</button>
			<?php endforeach; ?>
		</nav>
<div class="eaa-grid-col">
<?php foreach ( $groups as $group_key => $group ) :
				$g_total = count( $group['items'] );
				$g_on    = $g_total - count( array_intersect( array_keys( $group['items'] ), $disabled ) );
				?>
				<section class="eaa-list-group eaa-corners" id="eaa-group-<?php echo esc_attr( $group_key ); ?>">
					<header class="eaa-list-head">
						<span class="dashicons <?php echo esc_attr( $group['icon'] ); ?>" aria-hidden="true"></span>
						<h2><?php echo esc_html( $group['label'] ); ?></h2>
						<span class="eaa-count" data-group-count><?php echo esc_html( $g_on . '/' . $g_total ); ?></span>
					</header>
					<div class="eaa-rows">
						<?php foreach ( $group['items'] as $slug => $meta ) :
							$is_enabled = ! in_array( $slug, $disabled, true );
							$input_id   = 'eaa-w-' . $slug;
							$row_cat    = Admin_Menu::widget_filter_key( $slug );
							$used_count = isset( $usage['data'][ $slug ]['count'] ) ? (int) $usage['data'][ $slug ]['count'] : 0;
							?>
							<div class="eaa-row<?php echo $is_enabled ? '' : ' is-off'; ?>" data-cat="<?php echo esc_attr( $row_cat ); ?>"<?php echo null === $usage ? '' : ' data-used="' . (int) $used_count . '"'; ?>>
								<span class="dashicons <?php echo esc_attr( $meta['icon'] ); ?> eaa-row-icon" aria-hidden="true"></span>
								<div class="eaa-row-main">
<label class="eaa-row-name" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $meta['title'] ); ?></label>
<?php $blocked = class_exists( 'Imagint_Woo_Settings' ) && Imagint_Woo_Settings::widget_blocked( $slug ); ?>
<span class="eaa-row-use">
<?php
if ( $blocked ) {
	esc_html_e( 'Off in WooCommerce settings', 'elementor-addon' );
} elseif ( null !== $usage ) {
	echo esc_html( $used_count ? sprintf( /* translators: %d: number of pages */ _n( 'Used on %d page', 'Used on %d pages', $used_count, 'elementor-addon' ), $used_count ) : __( 'Not used', 'elementor-addon' ) );
}
?>
</span>
<div class="eaa-row-detail<?php echo $is_enabled ? '' : ' is-off'; ?>">
<span class="eaa-row-cat"><?php echo esc_html( $filter_cats[ $row_cat ][0] ); ?></span>
<p class="eaa-row-desc"><?php echo esc_html( Widget_Help::summary( 'widget', $slug, $meta['description'] ) ); ?></p>
<?php if ( $blocked ) : ?>
<p class="eaa-row-desc"><strong><?php esc_html_e( 'Switched off on the WooCommerce screen, so it is not available in Elementor.', 'elementor-addon' ); ?></strong> <a href="<?php echo esc_url( Imagint_Woo_Settings::page_url() ); ?>"><?php esc_html_e( 'Open WooCommerce', 'elementor-addon' ); ?></a></p>
<?php endif; ?>
<?php echo Widget_Help::admin_more( 'widget', $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
<div class="eaa-row-usage"><?php $render_usage( $slug ); ?></div>
</div>
</div>
<label class="eaa-switch">
									<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="enabled_widgets[]" value="<?php echo esc_attr( $slug ); ?>" data-initial="<?php echo $is_enabled ? '1' : '0'; ?>" <?php checked( $is_enabled ); ?> />
									<span class="eaa-switch-slider"></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
<aside class="eaa-detail" aria-live="polite" hidden><h2></h2></aside>
</div>
		</div>

		<!-- Extensions -->
		<div class="eaa-pane" data-pane="extensions" id="eaa-pane-extensions" role="tabpanel"<?php echo 'extensions' === $tab ? '' : ' hidden'; ?>>
			<section class="eaa-list-group eaa-corners">
				<header class="eaa-list-head">
					<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'Extensions', 'elementor-addon' ); ?></h2>
					<span class="eaa-count" data-group-count><?php echo esc_html( $ext_on . '/' . count( $extensions ) ); ?></span>
				</header>
				<p class="eaa-list-note"><?php esc_html_e( 'Extensions are extras that add new options to the widgets and containers you already use. You will find them in the Advanced tab when you click an element in Elementor, or on the Imagint Addons pages. Switch off the ones you do not need.', 'elementor-addon' ); ?></p>
				<div class="eaa-rows">
					<?php foreach ( $extensions as $slug => $meta ) :
						$is_enabled = ! in_array( $slug, $disabled_extensions, true );
						$input_id   = 'eaa-e-' . $slug;
						?>
						<div class="eaa-row<?php echo $is_enabled ? '' : ' is-off'; ?>">
							<span class="dashicons <?php echo esc_attr( $meta['icon'] ); ?> eaa-row-icon" aria-hidden="true"></span>
							<div class="eaa-row-main">
								<label class="eaa-row-name" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $meta['title'] ); ?></label>
								<p class="eaa-row-desc"><?php echo esc_html( Widget_Help::summary( 'extension', $slug, $meta['description'] ) ); ?></p>
								<?php echo Widget_Help::admin_more( 'extension', $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
							</div>
							<div class="eaa-row-usage"></div>
							<label class="eaa-switch">
								<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="enabled_extensions[]" value="<?php echo esc_attr( $slug ); ?>" data-initial="<?php echo $is_enabled ? '1' : '0'; ?>" <?php checked( $is_enabled ); ?> />
								<span class="eaa-switch-slider"></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		</div>

		<p class="eaa-empty" hidden><?php esc_html_e( 'Nothing matches. Clear the search or choose All.', 'elementor-addon' ); ?></p>

		<div class="eaa-savebar eaa-corners">
			<span class="eaa-savebar-status" aria-live="polite"><?php esc_html_e( 'No changes yet', 'elementor-addon' ); ?></span>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'elementor-addon' ); ?></button>
		</div>
	</form>

</div>
