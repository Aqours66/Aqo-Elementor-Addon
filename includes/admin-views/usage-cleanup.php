<?php
/**
 * Admin view: widgets that are on but not used on any page, with a button to switch them off.
 *
 * Expects from widgets.php: $widgets, $disabled, $usage, $tab.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$uc_unused = null === $usage ? array() : Widget_Usage::unused( $usage['data'], $disabled );
$uc_last   = array_intersect( (array) get_option( Admin_Menu::OPTION_LAST_CLEANUP, array() ), $disabled );
$uc_done   = isset( $_GET['cleaned'] ) ? absint( $_GET['cleaned'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.

if ( null !== $uc_done ) :
	?>
	<div class="notice notice-success is-dismissible"><p>
		<?php
		echo esc_html(
			$uc_done
				/* translators: %d: number of widgets */
				? sprintf( _n( '%d unused widget switched off.', '%d unused widgets switched off.', $uc_done, 'elementor-addon' ), $uc_done )
				: __( 'Nothing was switched off: the new scan found no unused widgets among the ticked ones.', 'elementor-addon' )
		);
		?>
	</p></div>
	<?php
endif;

if ( 'widgets' !== $tab || ( ! $uc_unused && ! $uc_last ) ) {
	return;
}
?>
<div class="eaa-intro eaa-corners" id="eaa-cleanup">
	<?php if ( $uc_unused ) : ?>
		<details>
			<summary>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of widgets */
						_n( '%d widget is on but not used on any page', '%d widgets are on but not used on any page', count( $uc_unused ), 'elementor-addon' ),
						count( $uc_unused )
					)
				);
				?>
			</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm( this.getAttribute( 'data-confirm' ) );" data-confirm="<?php esc_attr_e( 'Switch off the ticked widgets? They disappear from the Elementor editor. You can undo this.', 'elementor-addon' ); ?>">
				<input type="hidden" name="action" value="elementor_addon_disable_unused" />
				<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>
				<p><?php esc_html_e( 'Untick any you plan to use. Your pages are scanned again before anything is switched off, so a widget that is now in use stays on. Pages in the Trash are not counted.', 'elementor-addon' ); ?></p>
				<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px 16px;margin:10px 0;">
					<?php foreach ( $uc_unused as $uc_slug ) : ?>
						<label><input type="checkbox" name="unused[]" value="<?php echo esc_attr( $uc_slug ); ?>" checked /> <?php echo esc_html( $widgets[ $uc_slug ]['title'] ); ?></label>
					<?php endforeach; ?>
				</div>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Disable all unused', 'elementor-addon' ); ?></button>
			</form>
		</details>
	<?php endif; ?>

	<?php if ( $uc_last ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px;">
			<input type="hidden" name="action" value="elementor_addon_undo_cleanup" />
			<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of widgets */
					_n( 'The last cleanup switched off %d widget.', 'The last cleanup switched off %d widgets.', count( $uc_last ), 'elementor-addon' ),
					count( $uc_last )
				)
			);
			?>
			<button type="submit" class="button-link"><?php esc_html_e( 'Undo', 'elementor-addon' ); ?></button>
		</form>
	<?php endif; ?>
</div>
