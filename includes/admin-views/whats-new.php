<?php
/**
 * Admin view: the "What's new" box on the Dashboard.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wn_entries = Imagint_Changelog::entries();
if ( ! $wn_entries ) {
	return;
}
$wn_unread  = Imagint_Changelog::is_unread();
$wn_current = isset( $wn_entries[ ELEMENTOR_ADDON_VERSION ] ) ? ELEMENTOR_ADDON_VERSION : key( $wn_entries );
$wn_older   = array_diff_key( $wn_entries, array( $wn_current => true ) );
$wn_types   = array(
	'new'      => __( 'New', 'elementor-addon' ),
	'improved' => __( 'Improved', 'elementor-addon' ),
	'fixed'    => __( 'Fixed', 'elementor-addon' ),
);

$wn_list = function ( $entry ) use ( $wn_types ) {
	echo '<ul class="eaa-wn-list">';
	foreach ( $entry['notes'] as $note ) {
		list( $type, $text ) = $note;
		$type = isset( $wn_types[ $type ] ) ? $type : 'improved';
		echo '<li><span class="eaa-wn-tag eaa-wn-tag--' . esc_attr( $type ) . '">' . esc_html( $wn_types[ $type ] ) . '</span><span>' . esc_html( $text ) . '</span></li>';
	}
	echo '</ul>';
};
$wn_date = function ( $entry ) {
	if ( ! empty( $entry['date'] ) ) {
		echo '<span class="eaa-wn-date">' . esc_html( mysql2date( get_option( 'date_format' ), $entry['date'] . ' 00:00:00' ) ) . '</span>';
	}
};
?>
<details class="eaa-intro eaa-corners eaa-wn" id="eaa-whats-new"<?php echo $wn_unread ? ' open' : ''; ?>>
	<summary>
		<?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'What\'s new in version %s', 'elementor-addon' ), $wn_current ) ); ?>
		<?php if ( $wn_unread ) : ?>
			<span class="eaa-wn-tag eaa-wn-tag--new"><?php esc_html_e( 'Updated', 'elementor-addon' ); ?></span>
		<?php endif; ?>
		<?php $wn_date( $wn_entries[ $wn_current ] ); ?>
	</summary>

	<?php $wn_list( $wn_entries[ $wn_current ] ); ?>

	<?php if ( $wn_older ) : ?>
		<details class="eaa-wn-older">
			<summary><?php esc_html_e( 'Earlier versions', 'elementor-addon' ); ?></summary>
			<div class="eaa-wn-scroll">
				<?php foreach ( $wn_older as $wn_version => $wn_entry ) : ?>
					<h4><?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s', 'elementor-addon' ), $wn_version ) ); ?> <?php $wn_date( $wn_entry ); ?></h4>
					<?php $wn_list( $wn_entry ); ?>
				<?php endforeach; ?>
			</div>
		</details>
	<?php endif; ?>

	<?php if ( $wn_unread ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( Imagint_Changelog::ACTION ); ?>" />
			<?php wp_nonce_field( Imagint_Changelog::ACTION ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Got it', 'elementor-addon' ); ?></button>
		</form>
	<?php endif; ?>
</details>
<style>
	.eaa-wn .eaa-wn-list { margin: 10px 0; padding: 0; list-style: none; }
	.eaa-wn .eaa-wn-list li { display: flex; align-items: flex-start; gap: 8px; margin: 0 0 6px; }
	.eaa-wn-tag { display: inline-block; flex: 0 0 auto; min-width: 62px; padding: 1px 8px; border-radius: 99px; font-size: 11px; font-weight: 600; text-align: center; }
	.eaa-wn-tag--new { background: #e8f5e9; color: #1b5e20; }
	.eaa-wn-tag--improved { background: #e7f0fa; color: #0a4b78; }
	.eaa-wn-tag--fixed { background: #fff4d6; color: #7a4f01; }
	.eaa-wn-date { margin-left: 8px; color: #646970; font-size: 12px; font-weight: 400; }
	.eaa-wn-older { margin: 0 0 10px; }
	.eaa-wn-scroll { max-height: 280px; overflow: auto; }
</style>
<script>
	// The "What's new" link on the Plugins screen opens the box even when it was already read.
	if ( window.location.hash === '#eaa-whats-new' ) {
		document.getElementById( 'eaa-whats-new' ).open = true;
	}
</script>
