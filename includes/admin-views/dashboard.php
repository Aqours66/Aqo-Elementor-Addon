<?php
/**
 * Admin view: Dashboard
 *
 * Expects from Admin_Menu::render_dashboard():
 * $widgets, $disabled, $total, $active, $extensions, $disabled_extensions,
 * $ext_total, $ext_active, $groups, $has_tpl, $tpl_live, $tpl_draft, $still_used.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$widgets_url    = admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '-widgets' );
$extensions_url = add_query_arg( 'tab', 'extensions', $widgets_url );
$templates_url  = $has_tpl ? admin_url( 'edit.php?post_type=' . Imagint_Theme_Builder::CPT ) : '';
$new_tpl_url    = $has_tpl ? admin_url( 'post-new.php?post_type=' . Imagint_Theme_Builder::CPT ) : '';

$pct = function ( $on, $all ) {
	return $all > 0 ? (int) round( ( $on / $all ) * 100 ) : 0;
};

// Form entries (only when the Form handler is loaded).
$has_forms     = class_exists( 'Imagint_Form_Handler' );
$entries_url   = $has_forms ? admin_url( 'edit.php?post_type=' . Imagint_Form_Handler::CPT ) : '';
$entries_week  = 0;
$entries_total = 0;
$entries_days  = array(); // 'Y-m-d' => entries, oldest day first.
if ( $has_forms ) {
	$entry_counts  = wp_count_posts( Imagint_Form_Handler::CPT );
	$entries_total = isset( $entry_counts->publish ) ? (int) $entry_counts->publish : 0;
	$week_query    = new WP_Query(
		array(
			'post_type'              => Imagint_Form_Handler::CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => 500,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'date_query'             => array( array( 'after' => '7 days ago' ) ),
		)
	);
	$entries_week  = (int) $week_query->found_posts;
	for ( $i = 6; $i >= 0; $i-- ) {
		$entries_days[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
	}
	foreach ( $week_query->posts as $entry_id ) {
		$day = get_post_time( 'Y-m-d', false, $entry_id );
		if ( isset( $entries_days[ $day ] ) ) {
			++$entries_days[ $day ];
		}
	}
}
$entries_peak = $entries_days ? max( 1, max( $entries_days ) ) : 1;

// Recent activity: the latest form entries and the templates edited last.
$recent_entries   = array();
$recent_templates = array();
if ( $has_forms ) {
	$recent_q = new WP_Query(
		array(
			'post_type'              => Imagint_Form_Handler::CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => 5,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $recent_q->posts as $entry ) {
		$recent_entries[] = array(
			'title'  => get_the_title( $entry ),
			'url'    => get_edit_post_link( $entry->ID, 'raw' ),
			'time'   => (int) get_post_time( 'U', true, $entry ),
			'failed' => '1' === (string) get_post_meta( $entry->ID, Imagint_Form_Handler::META_PROBLEM, true ),
		);
	}
}
if ( $has_tpl ) {
	$tpl_types  = Imagint_Theme_Builder::types();
	$recent_tpl = new WP_Query(
		array(
			'post_type'              => Imagint_Theme_Builder::CPT,
			'post_status'            => array( 'publish', 'draft' ),
			'posts_per_page'         => 5,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $recent_tpl->posts as $tpl ) {
		$tpl_type           = (string) get_post_meta( $tpl->ID, Imagint_Theme_Builder::META_TYPE, true );
		$recent_templates[] = array(
			'title' => get_the_title( $tpl ),
			'url'   => get_edit_post_link( $tpl->ID, 'raw' ),
			'time'  => (int) get_post_modified_time( 'U', true, $tpl ),
			'type'  => isset( $tpl_types[ $tpl_type ] ) ? $tpl_types[ $tpl_type ] : '',
			'draft' => 'publish' !== $tpl->post_status,
		);
	}
}
$recent_class = ( $has_forms && $has_tpl ) ? 'is-w2' : 'is-w4';

$actions = array();
if ( $has_tpl ) {
	$actions[] = array(
		'label'   => __( 'Add template', 'elementor-addon' ),
		'url'     => $new_tpl_url,
		'primary' => true,
	);
}

$actions[] = array(
	'label' => __( 'Edit a page', 'elementor-addon' ),
	'url'   => admin_url( 'edit.php?post_type=page' ),
);
if ( class_exists( 'Dark_Mode' ) ) {
	$actions[] = array(
		'label' => __( 'Dark mode', 'elementor-addon' ),
		'url'   => admin_url( 'admin.php?page=' . Dark_Mode::PAGE_SLUG ),
	);
}
if ( class_exists( 'Imagint_Extend_Custom_JS' ) ) {
	$actions[] = array(
		'label' => __( 'Custom JS & PHP', 'elementor-addon' ),
		'url'   => admin_url( 'admin.php?page=' . Imagint_Extend_Custom_JS::PAGE_SLUG ),
	);
}

/* translators: %s: plugin version */
$subtitle = sprintf( __( 'Extra building blocks and tools for the Elementor page builder, made by Imagint. Version %s.', 'elementor-addon' ), ELEMENTOR_ADDON_VERSION );

$eaa_cat_label = Admin_Menu::get_settings();
$eaa_cat_label = ! empty( $eaa_cat_label['category_label'] ) ? $eaa_cat_label['category_label'] : __( 'Imagint Widgets', 'elementor-addon' );
?>
<div class="wrap eaa-wrap eaa-dash">

	<?php Admin_Menu::render_masthead( 'dashboard', __( 'Imagint Addons', 'elementor-addon' ), $subtitle, $actions ); ?>

			<?php if ( ! empty( $still_used ) ) : ?>
				<div class="eaa-callout is-warn" role="status">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: number of widgets, 2: list of widget names */
								_n(
									'%1$d widget is turned off but still used on pages: %2$s.',
									'%1$d widgets are turned off but still used on pages: %2$s.',
									count( $still_used ),
									'elementor-addon'
								),
								count( $still_used ),
								implode( ', ', $still_used )
							)
						);
						?>
						<a href="<?php echo esc_url( $widgets_url ); ?>"><?php esc_html_e( 'Review widgets', 'elementor-addon' ); ?></a>
					</p>
				</div>
			<?php endif; ?>

	<form class="eaa-dash-search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
		<input type="hidden" name="page" value="<?php echo esc_attr( Admin_Menu::MENU_SLUG . '-widgets' ); ?>" />
		<input type="search" name="q" aria-label="<?php esc_attr_e( 'Search widgets and extensions', 'elementor-addon' ); ?>" placeholder="<?php esc_attr_e( 'Search widgets and extensions', 'elementor-addon' ); ?>" />
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Search', 'elementor-addon' ); ?></button>
	</form>

			<section class="eaa-bento" aria-label="<?php esc_attr_e( 'Overview', 'elementor-addon' ); ?>">

				<div class="eaa-dash-stats is-w4">
				<a class="eaa-tile eaa-corners" href="<?php echo esc_url( $widgets_url ); ?>">
					<span class="eaa-tile-label"><?php esc_html_e( 'Widgets on', 'elementor-addon' ); ?></span>
					<span class="eaa-tile-note"><?php esc_html_e( 'Building blocks you can drag onto a page', 'elementor-addon' ); ?></span>
					<span class="eaa-tile-value"><?php echo esc_html( $active ); ?><small> / <?php echo esc_html( $total ); ?></small></span>
					<span class="eaa-meter" role="presentation"><span style="width:<?php echo esc_attr( $pct( $active, $total ) ); ?>%"></span></span>
					<span class="eaa-tile-link"><?php esc_html_e( 'Manage widgets', 'elementor-addon' ); ?></span>
				</a>

				<a class="eaa-tile eaa-corners" href="<?php echo esc_url( $extensions_url ); ?>">
					<span class="eaa-tile-label"><?php esc_html_e( 'Extensions on', 'elementor-addon' ); ?></span>
					<span class="eaa-tile-note"><?php esc_html_e( 'Effects and rules found in each widget’s Advanced tab', 'elementor-addon' ); ?></span>
					<span class="eaa-tile-value"><?php echo esc_html( $ext_active ); ?><small> / <?php echo esc_html( $ext_total ); ?></small></span>
					<span class="eaa-meter" role="presentation"><span style="width:<?php echo esc_attr( $pct( $ext_active, $ext_total ) ); ?>%"></span></span>
					<span class="eaa-tile-link"><?php esc_html_e( 'Manage extensions', 'elementor-addon' ); ?></span>
				</a>

				<?php if ( $has_tpl ) : ?>
					<a class="eaa-tile eaa-corners" href="<?php echo esc_url( $templates_url ); ?>">
						<span class="eaa-tile-label"><?php esc_html_e( 'Templates live', 'elementor-addon' ); ?></span>
						<span class="eaa-tile-value"><?php echo esc_html( $tpl_live ); ?></span>
						<span class="eaa-tile-note">
							<?php
							echo $tpl_draft > 0
								? esc_html(
									sprintf(
										/* translators: %d: number of draft templates */
										_n( '%d draft not shown on the site', '%d drafts not shown on the site', $tpl_draft, 'elementor-addon' ),
										$tpl_draft
									)
								)
								: esc_html__( 'Headers, footers, card designs, popups and special pages', 'elementor-addon' );
							?>
						</span>
						<span class="eaa-tile-link"><?php esc_html_e( 'Manage templates', 'elementor-addon' ); ?></span>
					</a>
				<?php endif; ?>

				<?php if ( $has_forms ) : ?>
					<a class="eaa-tile eaa-corners" href="<?php echo esc_url( $entries_url ); ?>">
						<span class="eaa-tile-label"><?php esc_html_e( 'Form entries, last 7 days', 'elementor-addon' ); ?></span>
					<span class="eaa-tile-note"><?php esc_html_e( 'Messages visitors sent through your forms', 'elementor-addon' ); ?></span>
						<span class="eaa-tile-value"><?php echo esc_html( $entries_week ); ?><small> / <?php echo esc_html( $entries_total ); ?> <?php esc_html_e( 'total', 'elementor-addon' ); ?></small></span>
						<span class="eaa-spark" role="img" aria-label="<?php esc_attr_e( 'Entries per day, last 7 days', 'elementor-addon' ); ?>">
							<?php foreach ( $entries_days as $day => $count ) : ?>
								<i class="<?php echo 0 === $count ? 'is-zero' : ''; ?>" style="height:<?php echo esc_attr( $count > 0 ? max( 8, (int) round( ( $count / $entries_peak ) * 100 ) ) : 6 ); ?>%" title="<?php echo esc_attr( $day . ': ' . $count ); ?>"></i>
							<?php endforeach; ?>
						</span>
						<span class="eaa-tile-link"><?php esc_html_e( 'View entries', 'elementor-addon' ); ?></span>
					</a>
				<?php endif; ?>

				</div>

				<?php if ( $has_forms ) : ?>
					<div class="eaa-bento-card <?php echo esc_attr( $recent_class ); ?> eaa-corners">
						<div class="eaa-section-top">
							<h2 class="eaa-section-heading"><?php esc_html_e( 'Latest form entries', 'elementor-addon' ); ?></h2>
							<a href="<?php echo esc_url( $entries_url ); ?>"><?php esc_html_e( 'View all', 'elementor-addon' ); ?></a>
						</div>
						<?php if ( empty( $recent_entries ) ) : ?>
							<p class="eaa-recent-empty"><?php esc_html_e( 'No entries yet.', 'elementor-addon' ); ?></p>
						<?php else : ?>
							<ul class="eaa-recent">
								<?php foreach ( $recent_entries as $row ) : ?>
									<li>
										<span class="eaa-recent-main">
											<?php if ( $row['url'] ) : ?>
												<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['title'] ); ?></a>
											<?php else : ?>
												<strong><?php echo esc_html( $row['title'] ); ?></strong>
											<?php endif; ?>
										</span>
										<?php if ( $row['failed'] ) : ?>
											<span class="eaa-state is-off"><?php esc_html_e( 'Delivery failed', 'elementor-addon' ); ?></span>
										<?php endif; ?>
										<span class="eaa-recent-time"><?php echo esc_html( sprintf( /* translators: %s: time span, e.g. "2 hours" */ __( '%s ago', 'elementor-addon' ), human_time_diff( $row['time'] ) ) ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( $has_tpl ) : ?>
					<div class="eaa-bento-card <?php echo esc_attr( $recent_class ); ?> eaa-corners">
						<div class="eaa-section-top">
							<h2 class="eaa-section-heading"><?php esc_html_e( 'Recently edited templates', 'elementor-addon' ); ?></h2>
							<a href="<?php echo esc_url( $templates_url ); ?>"><?php esc_html_e( 'View all', 'elementor-addon' ); ?></a>
						</div>
						<?php if ( empty( $recent_templates ) ) : ?>
							<p class="eaa-recent-empty"><?php esc_html_e( 'No templates yet.', 'elementor-addon' ); ?></p>
						<?php else : ?>
							<ul class="eaa-recent">
								<?php foreach ( $recent_templates as $row ) : ?>
									<li>
										<span class="eaa-recent-main">
											<?php if ( $row['url'] ) : ?>
												<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['title'] ); ?></a>
											<?php else : ?>
												<strong><?php echo esc_html( $row['title'] ); ?></strong>
											<?php endif; ?>
										</span>
										<?php if ( '' !== $row['type'] ) : ?>
											<span class="eaa-count"><?php echo esc_html( $row['type'] ); ?></span>
										<?php endif; ?>
										<?php if ( $row['draft'] ) : ?>
											<span class="eaa-state is-draft"><?php esc_html_e( 'Draft', 'elementor-addon' ); ?></span>
										<?php endif; ?>
										<span class="eaa-recent-time"><?php echo esc_html( sprintf( /* translators: %s: time span, e.g. "2 hours" */ __( '%s ago', 'elementor-addon' ), human_time_diff( $row['time'] ) ) ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="eaa-bento-card is-w4 eaa-corners">
					<div class="eaa-section-top">
						<h2 class="eaa-section-heading"><?php esc_html_e( 'Widgets by category', 'elementor-addon' ); ?></h2>
						<a href="<?php echo esc_url( $widgets_url ); ?>"><?php esc_html_e( 'See every widget', 'elementor-addon' ); ?></a>
					</div>
					<div class="eaa-dash-cats">
						<?php foreach ( $groups as $key => $group ) : ?>
							<?php $g_total = count( $group['items'] ); ?>
							<a href="<?php echo esc_url( $widgets_url . '#eaa-group-' . $key ); ?>">
								<span class="dashicons <?php echo esc_attr( $group['icon'] ); ?>" aria-hidden="true"></span>
								<?php echo esc_html( $group['label'] ); ?>
								<span class="eaa-count"><?php echo esc_html( ( $g_total - count( array_intersect( array_keys( $group['items'] ), $disabled ) ) ) . '/' . $g_total ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>

			</section>

			<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/whats-new.php'; ?>

			<details class="eaa-intro eaa-corners">
				<summary><?php esc_html_e( 'New here? What this plugin does and how to start', 'elementor-addon' ); ?></summary>
				<p><?php esc_html_e( 'Imagint Addons gives Elementor (the drag-and-drop page builder) extra building blocks, called widgets, such as sliders, galleries, forms, maps and menus. You do not need to write any code.', 'elementor-addon' ); ?></p>
				<ol>
					<li>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: name of the widget heading in the Elementor panel */
								__( 'Edit any page with Elementor. In the panel on the left, look for the heading "%s" (or type a widget name in the search box) and drag a widget onto the page.', 'elementor-addon' ),
								$eaa_cat_label
							)
						);
						?>
					</li>
					<li><?php esc_html_e( 'Click the widget. At the top of its Content tab, a blue "What is this?" box explains what it does and how to use it.', 'elementor-addon' ); ?></li>
					<li><?php esc_html_e( 'Click any widget or section and open its Advanced tab to find the extras from the Extensions list (scroll effects, tooltips, show or hide rules and more).', 'elementor-addon' ); ?></li>
					<li>
						<?php esc_html_e( 'Not using something? Switch it off on the Widgets page. It disappears from Elementor and your site loads less code.', 'elementor-addon' ); ?>
						<a href="<?php echo esc_url( $widgets_url ); ?>"><?php esc_html_e( 'Open the Widgets page', 'elementor-addon' ); ?></a>
					</li>
				</ol>
			</details>

	<p class="eaa-dash-foot">
		<a href="https://imagint.my" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Imagint website', 'elementor-addon' ); ?></a>
	</p>
</div>
