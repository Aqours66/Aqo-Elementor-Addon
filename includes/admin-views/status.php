<?php
/**
 * Admin view: System Status
 *
 * Expects from Admin_Menu::render_status(): $tab, $groups, $tally, $report.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$state_labels = array(
	System_Status::STATUS_OK    => __( 'OK', 'elementor-addon' ),
	System_Status::STATUS_WARN  => __( 'Check', 'elementor-addon' ),
	System_Status::STATUS_ERROR => __( 'Problem', 'elementor-addon' ),
);

// Everything that is not fine, problems first, so it is read before the full list.
$attention = array();
foreach ( array( System_Status::STATUS_ERROR, System_Status::STATUS_WARN ) as $wanted ) {
	foreach ( $groups as $group ) {
		foreach ( $group['rows'] as $row ) {
			if ( $wanted === $row['status'] ) {
				$attention[] = $row;
			}
		}
	}
}
?>
<div class="wrap eaa-wrap eaa-sys">

	<?php
	Admin_Menu::render_masthead(
		'status',
		__( 'System Status', 'elementor-addon' ),
		__( 'Versions, server limits and anything that looks wrong. Send the copied report when you ask for support.', 'elementor-addon' )
	);
	?>

	<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/status-tabs.php'; ?>

	<section class="eaa-sys-summary eaa-corners">
		<dl class="eaa-sys-counts">
			<div class="is-error"><dt><?php esc_html_e( 'Problems', 'elementor-addon' ); ?></dt><dd><?php echo (int) $tally[ System_Status::STATUS_ERROR ]; ?></dd></div>
			<div class="is-warn"><dt><?php esc_html_e( 'To check', 'elementor-addon' ); ?></dt><dd><?php echo (int) $tally[ System_Status::STATUS_WARN ]; ?></dd></div>
			<div class="is-ok"><dt><?php esc_html_e( 'Passed', 'elementor-addon' ); ?></dt><dd><?php echo (int) $tally[ System_Status::STATUS_OK ]; ?></dd></div>
		</dl>
		<p>
			<button type="button" class="button button-primary" id="eaa-status-copy" data-done="<?php esc_attr_e( 'Copied', 'elementor-addon' ); ?>"><?php esc_html_e( 'Copy report', 'elementor-addon' ); ?></button>
			<span class="screen-reader-text" id="eaa-status-copy-live" role="status" aria-live="polite"></span>
		</p>
	</section>

	<?php if ( $tally[ System_Status::STATUS_ERROR ] > 0 ) : ?>
		<div class="eaa-callout eaa-callout--error" role="alert">
			<span class="dashicons dashicons-warning" aria-hidden="true"></span>
			<p>
				<?php
				printf(
					/* translators: %d: number of problems */
					esc_html( _n( '%d problem needs fixing before the widgets can work properly.', '%d problems need fixing before the widgets can work properly.', $tally[ System_Status::STATUS_ERROR ], 'elementor-addon' ) ),
					(int) $tally[ System_Status::STATUS_ERROR ]
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( $attention ) : ?>
		<section class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Needs attention', 'elementor-addon' ); ?></h2>
			</header>
			<ul class="eaa-sys-list">
				<?php foreach ( $attention as $row ) : ?>
					<li>
						<span class="eaa-status-pill is-<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( $state_labels[ $row['status'] ] ); ?></span>
						<strong><?php echo esc_html( $row['label'] ); ?></strong>
						<span><?php echo esc_html( $row['value'] ); ?></span>
						<?php if ( '' !== $row['note'] ) : ?>
							<p class="eaa-status-note"><?php echo esc_html( $row['note'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<div class="eaa-sys-grid">
		<?php foreach ( $groups as $group ) : ?>
			<section class="eaa-card eaa-corners">
				<header class="eaa-card-head">
					<h2><?php echo esc_html( $group['title'] ); ?></h2>
				</header>
				<dl class="eaa-sys-rows">
					<?php foreach ( $group['rows'] as $row ) : ?>
						<div>
							<dt><?php echo esc_html( $row['label'] ); ?></dt>
							<dd>
								<?php echo esc_html( $row['value'] ); ?>
								<?php if ( isset( $state_labels[ $row['status'] ] ) ) : ?>
									<span class="eaa-status-pill is-<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( $state_labels[ $row['status'] ] ); ?></span>
								<?php endif; ?>
								<?php if ( '' !== $row['note'] && System_Status::STATUS_INFO === $row['status'] ) : ?>
									<p class="eaa-status-note"><?php echo esc_html( $row['note'] ); ?></p>
								<?php endif; ?>
							</dd>
						</div>
					<?php endforeach; ?>
				</dl>
			</section>
		<?php endforeach; ?>
	</div>

	<details class="eaa-intro eaa-corners">
		<summary><?php esc_html_e( 'Plain-text report', 'elementor-addon' ); ?></summary>
		<div class="eaa-field">
			<textarea id="eaa-status-report" class="eaa-status-report large-text code" rows="12" readonly aria-label="<?php esc_attr_e( 'Plain-text report', 'elementor-addon' ); ?>"><?php echo esc_textarea( $report ); ?></textarea>
			<p class="description"><?php esc_html_e( 'The report holds versions and settings only. It has no passwords, API keys or visitor data.', 'elementor-addon' ); ?></p>
		</div>
	</details>

</div>
