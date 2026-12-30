<?php
/**
 * Admin view: WooCommerce > Size charts / Quotes. The newest entries with links to the full WordPress list.
 * Expects $eaa_pane_key ('size-charts' or 'quotes').
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eaa_type = Imagint_Woo_Settings::post_tabs()[ $eaa_pane_key ];
?>
<section class="eaa-card eaa-corners eaa-post-list">
	<?php if ( ! post_type_exists( $eaa_type ) ) : ?>
		<p class="description"><?php esc_html_e( 'This feature is switched off. Switch it on under Shop features.', 'elementor-addon' ); ?></p>
	<?php else : ?>
		<?php $eaa_posts = get_posts( array( 'post_type' => $eaa_type, 'post_status' => 'any', 'posts_per_page' => 10 ) ); ?>
		<div class="eaa-group">
			<?php if ( ! $eaa_posts ) : ?>
				<p class="description"><?php esc_html_e( 'Nothing here yet.', 'elementor-addon' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( $eaa_posts as $eaa_post ) : ?>
						<li><a href="<?php echo esc_url( (string) get_edit_post_link( $eaa_post->ID, 'raw' ) ); ?>"><?php echo esc_html( get_the_title( $eaa_post ) ); ?></a> <span class="description"><?php echo esc_html( get_the_date( '', $eaa_post ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . $eaa_type ) ); ?>"><?php esc_html_e( 'See all', 'elementor-addon' ); ?></a>
				<?php if ( 'size-charts' === $eaa_pane_key ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . $eaa_type ) ); ?>"><?php esc_html_e( 'Add new', 'elementor-addon' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	<?php endif; ?>
</section>
