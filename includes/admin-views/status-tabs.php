<?php
/**
 * Admin view part: the tabs of the System Status screen.
 *
 * Plain links (each tab is its own page load, so a tab can be bookmarked or shared),
 * which is why it marks the current one with aria-current rather than as an ARIA tablist.
 *
 * Expects: $tab (the current tab key, from Admin_Menu::status_tab()).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status_url  = admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '-status' );
$status_tabs = array(
	'overview'    => array( __( 'Overview', 'elementor-addon' ), $status_url ),
	'performance' => array( __( 'Performance', 'elementor-addon' ), add_query_arg( 'tab', 'performance', $status_url ) ),
);
?>
<div class="eaa-toolbar eaa-corners eaa-status-tabs">
	<nav class="eaa-tabs" aria-label="<?php esc_attr_e( 'System Status sections', 'elementor-addon' ); ?>">
		<?php foreach ( $status_tabs as $key => $item ) : ?>
			<a href="<?php echo esc_url( $item[1] ); ?>" class="eaa-tab<?php echo $key === $tab ? ' is-active' : ''; ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>>
				<?php echo esc_html( $item[0] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
</div>
