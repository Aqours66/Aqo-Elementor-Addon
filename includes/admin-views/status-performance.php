<?php
/**
 * Admin view: System Status > Performance
 *
 * Expects from Admin_Menu::render_status(): $tab, $perf (Performance_Report::collect()).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rescan_url = wp_nonce_url(
	add_query_arg(
		array(
			'action' => 'elementor_addon_rescan_usage',
			'return' => 'status',
		),
		admin_url( 'admin-post.php' )
	),
	Admin_Menu::NONCE_ACTION
);

/** "48.5 KB", or a dash when the size is not known. */
$fmt_size = function ( $bytes ) {
	return null === $bytes ? '—' : size_format( (int) $bytes, 1 );
};

/** One table of widgets. $rows are Performance_Report rows. */
$render_table = function ( array $rows ) use ( $fmt_size ) {
	?>
	<div class="eaa-perf-scroll">
		<table class="eaa-perf-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Widget', 'elementor-addon' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Used on', 'elementor-addon' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Files it loads', 'elementor-addon' ); ?></th>
					<th scope="col" class="eaa-perf-num"><?php esc_html_e( 'Size', 'elementor-addon' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $rows as $row ) :
					$is_off = Performance_Report::STATE_OFF === $row['state'];
					$files  = array();
					foreach ( $row['scripts'] as $asset ) {
						$files[] = array( 'JS', $asset );
					}
					foreach ( $row['styles'] as $asset ) {
						$files[] = array( 'CSS', $asset );
					}
					?>
					<tr>
						<th scope="row">
							<?php echo esc_html( $row['title'] ); ?>
							<?php if ( $is_off ) : ?>
								<span class="eaa-status-pill is-warn"><?php esc_html_e( 'Off', 'elementor-addon' ); ?></span>
							<?php endif; ?>
						</th>
						<td>
							<?php if ( null === $row['pages'] ) : ?>
								<span class="eaa-usage-none">&mdash;</span>
							<?php elseif ( 0 === $row['pages'] ) : ?>
								<span class="eaa-usage-none"><?php esc_html_e( 'Not used', 'elementor-addon' ); ?></span>
							<?php else : ?>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: number of pages */
										_n( '%s page', '%s pages', $row['pages'], 'elementor-addon' ),
										number_format_i18n( $row['pages'] )
									)
								);
								?>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $is_off ) : ?>
								<span class="eaa-usage-none">
									<?php
									echo $row['pages'] > 0
										? esc_html__( 'Switched off, so these pages lose it and it loads nothing.', 'elementor-addon' )
										: esc_html__( 'Switched off. Loads nothing.', 'elementor-addon' );
									?>
								</span>
							<?php elseif ( $files ) : ?>
								<details class="eaa-usage eaa-perf-files">
									<summary>
										<?php
										echo esc_html(
											sprintf(
												/* translators: %d: number of files */
												_n( '%d file', '%d files', count( $files ), 'elementor-addon' ),
												count( $files )
											)
										);
										?>
									</summary>
									<ul class="eaa-perf-list">
										<?php foreach ( $files as $item ) : ?>
											<li>
												<span class="eaa-perf-kind"><?php echo esc_html( $item[0] ); ?></span>
												<code class="eaa-perf-file"><?php echo esc_html( $item[1]['file'] ); ?></code>
												<span class="eaa-perf-size"><?php echo esc_html( $fmt_size( $item[1]['bytes'] ) ); ?></span>
												<?php if ( Performance_Report::VIA_DEPENDENCY === $item[1]['via'] ) : ?>
													<span class="eaa-perf-tag"><?php esc_html_e( 'needed by another file', 'elementor-addon' ); ?></span>
												<?php elseif ( Performance_Report::VIA_ON_DEMAND === $item[1]['via'] ) : ?>
													<span class="eaa-perf-tag"><?php esc_html_e( 'loads later, when the widget is near the screen', 'elementor-addon' ); ?></span>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
									</ul>
								</details>
							<?php else : ?>
								<span class="eaa-usage-none"><?php esc_html_e( 'None of its own', 'elementor-addon' ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $row['external'] ) ) : ?>
								<p class="eaa-perf-ext">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: comma separated script or style names */
											__( 'Also uses: %s (from WordPress, Elementor or WooCommerce)', 'elementor-addon' ),
											implode( ', ', $row['external'] )
										)
									);
									?>
								</p>
							<?php endif; ?>
						</td>
						<td class="eaa-perf-num">
							<?php if ( $is_off || ( ! $files && ! $row['bytes'] ) ) : ?>
								<span class="eaa-usage-none">&mdash;</span>
							<?php else : ?>
								<?php echo esc_html( $fmt_size( $row['bytes'] ) ); ?>
								<?php if ( $row['on_demand_bytes'] > 0 ) : ?>
									<span class="eaa-perf-later">
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: file size, e.g. "200 KB" */
												__( '+ %s later', 'elementor-addon' ),
												$fmt_size( $row['on_demand_bytes'] )
											)
										);
										?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
};

$groups = $perf['scanned'] ? Performance_Report::groups( $perf ) : null;
?>
<div class="wrap eaa-wrap eaa-sys">

	<?php
	Admin_Menu::render_masthead(
		'status',
		__( 'System Status', 'elementor-addon' ),
		__( 'Which widgets your pages use, and the files each one loads.', 'elementor-addon' )
	);
	?>

	<?php include ELEMENTOR_ADDON_PATH . 'includes/admin-views/status-tabs.php'; ?>

	<?php if ( isset( $_GET['rescanned'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Usage scan finished.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! $perf['scanned'] ) : ?>
		<div class="eaa-callout" role="status">
			<span class="dashicons dashicons-flag" aria-hidden="true"></span>
			<p>
				<?php esc_html_e( 'Pages have not been scanned yet, so it is not known which widgets they use. The files each widget loads are listed below. Scan to add how many pages use each one.', 'elementor-addon' ); ?>
				<a class="button button-secondary" href="<?php echo esc_url( $rescan_url ); ?>"><?php esc_html_e( 'Scan now', 'elementor-addon' ); ?></a>
			</p>
		</div>
	<?php elseif ( ! empty( $perf['stale'] ) ) : ?>
		<div class="eaa-callout" role="status">
			<span class="dashicons dashicons-flag" aria-hidden="true"></span>
			<p>
				<?php esc_html_e( 'Pages have changed since the last scan, so the page counts may be out of date.', 'elementor-addon' ); ?>
				<a class="button button-secondary" href="<?php echo esc_url( $rescan_url ); ?>"><?php esc_html_e( 'Rescan', 'elementor-addon' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<section class="eaa-card eaa-corners eaa-status-card">
		<header class="eaa-card-head">
			<h2><?php esc_html_e( 'Widgets and the files they load', 'elementor-addon' ); ?></h2>
		</header>
		<div class="eaa-perf-intro">
			<p><?php esc_html_e( 'A widget loads its files only on the pages where it appears. Sizes are the files as stored on the server, before your server compresses them. A file that several widgets share (GSAP, for example) is downloaded once per page, so do not add the sizes up across widgets.', 'elementor-addon' ); ?></p>

			<?php if ( $groups ) : ?>
				<p>
					<?php
					if ( $groups['used'] ) {
						echo esc_html(
							sprintf(
								/* translators: %d: number of widgets */
								_n( '%d widget is used on at least one page.', '%d widgets are used on at least one page.', count( $groups['used'] ), 'elementor-addon' ),
								count( $groups['used'] )
							)
						);
					}

					if ( $groups['idle'] ) {
						echo ' ' . esc_html(
							sprintf(
								/* translators: %d: number of widgets */
								_n( '%d more is switched on but used nowhere, so it loads nothing.', '%d more are switched on but used nowhere, so they load nothing.', count( $groups['idle'] ), 'elementor-addon' ),
								count( $groups['idle'] )
							)
						);
					}

					$heaviest = Performance_Report::heaviest( $groups['used'] );
					if ( $heaviest ) {
						echo ' ' . esc_html(
							sprintf(
								/* translators: 1: widget name, 2: file size, 3: number of pages */
								_n( 'Heaviest in use: %1$s, %2$s on %3$s page.', 'Heaviest in use: %1$s, %2$s on %3$s pages.', $heaviest['pages'], 'elementor-addon' ),
								$heaviest['title'],
								size_format( (int) $heaviest['bytes'], 1 ),
								number_format_i18n( $heaviest['pages'] )
							)
						);
					}
					?>
				</p>
				<p class="description">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: how long ago, e.g. "3 hours" */
							__( 'Page counts come from the usage scan of %s ago.', 'elementor-addon' ),
							human_time_diff( $perf['time'], time() )
						)
					);
					?>
					<?php if ( empty( $perf['stale'] ) ) : ?>
						<a href="<?php echo esc_url( $rescan_url ); ?>"><?php esc_html_e( 'Rescan', 'elementor-addon' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>

		<?php
		if ( $groups ) {
			if ( $groups['used'] ) {
				$render_table( $groups['used'] );
			} else {
				echo '<p class="eaa-perf-intro">' . esc_html__( 'No widget from this plugin is used on any page yet.', 'elementor-addon' ) . '</p>';
			}
		} else {
			$on_rows = array_filter(
				$perf['rows'],
				function ( $row ) {
					return Performance_Report::STATE_ON === $row['state'];
				}
			);
			$render_table( array_values( $on_rows ) );
		}
		?>
	</section>

	<?php if ( $groups && $groups['idle'] ) : ?>
		<section class="eaa-card eaa-corners eaa-status-card">
			<details class="eaa-perf-idle">
				<summary>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of widgets */
							_n( '%d widget is switched on but not used on any page', '%d widgets are switched on but not used on any page', count( $groups['idle'] ), 'elementor-addon' ),
							count( $groups['idle'] )
						)
					);
					?>
				</summary>
				<?php $render_table( $groups['idle'] ); ?>
			</details>
		</section>
	<?php endif; ?>

</div>
