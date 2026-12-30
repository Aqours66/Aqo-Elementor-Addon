<?php
/**
 * Admin view: My Account menu editor (a section of the WooCommerce screen).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_media(); // The "Upload your own" icon picker.

$am_rows  = Imagint_Account_Menu::rows();
$am_icons = Imagint_Account_Menu::icons();
$am_state = isset( $_GET['account_menu'] ) ? sanitize_key( wp_unslash( $_GET['account_menu'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.

/**
 * One row of the list. $i is the field index (the script renumbers it on save).
 *
 * @param array|null $row Row, or null for the blank template row.
 * @param string     $i   Index used in the field names.
 */
$am_render_row = function ( $row, $i ) use ( $am_icons ) {
	$blank   = null === $row;
	$custom  = $blank ? true : ! empty( $row['custom'] );
	$type    = $blank ? 'content' : $row['type'];
	$enabled = $blank ? true : ! empty( $row['enabled'] );
	$icon    = $blank ? 'star' : $row['icon'];
	$icon_id = $blank ? 0 : ( isset( $row['icon_id'] ) ? (int) $row['icon_id'] : 0 );
	$icon_ur = $icon_id ? Imagint_Account_Menu::icon_url( $icon_id ) : '';
	$label   = $blank ? '' : ( $custom || $row['label'] !== $row['default'] ? $row['label'] : '' );
	$key     = $blank ? '' : $row['key'];
	$name    = 'tabs[' . $i . ']';
	?>
	<li class="eaa-am-row<?php echo $enabled ? '' : ' is-off'; ?><?php echo $custom ? ' is-custom' : ''; ?>">
		<div class="eaa-am-head">
			<span class="eaa-am-move">
				<button type="button" class="button-link eaa-am-up"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move up', 'elementor-addon' ); ?></span></button>
				<button type="button" class="button-link eaa-am-down"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move down', 'elementor-addon' ); ?></span></button>
			</span>
			<label class="eaa-switch" title="<?php esc_attr_e( 'Show this tab', 'elementor-addon' ); ?>">
				<input type="checkbox" class="eaa-am-enabled" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $enabled ); ?> />
				<span class="eaa-switch-slider"></span>
			</label>
			<input type="text" class="eaa-am-label" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr( $blank ? __( 'Tab name', 'elementor-addon' ) : $row['default'] ); ?>" aria-label="<?php esc_attr_e( 'Tab name', 'elementor-addon' ); ?>" />
			<select name="<?php echo esc_attr( $name ); ?>[icon]" aria-label="<?php esc_attr_e( 'Icon', 'elementor-addon' ); ?>">
				<option value=""><?php esc_html_e( 'Default icon', 'elementor-addon' ); ?></option>
				<?php foreach ( $am_icons as $icon_key => $icon_label ) : ?>
					<option value="<?php echo esc_attr( $icon_key ); ?>" <?php selected( $icon, $icon_key ); ?>><?php echo esc_html( $icon_label ); ?></option>
				<?php endforeach; ?>
				<option value="<?php echo esc_attr( Imagint_Account_Menu::ICON_CUSTOM ); ?>" <?php selected( $icon, Imagint_Account_Menu::ICON_CUSTOM ); ?>><?php esc_html_e( 'Upload your own…', 'elementor-addon' ); ?></option>
			</select>
			<span class="eaa-am-upload"<?php echo Imagint_Account_Menu::ICON_CUSTOM === $icon ? '' : ' hidden'; ?>>
				<span class="eaa-am-preview"><?php if ( $icon_ur ) : ?><img src="<?php echo esc_url( $icon_ur ); ?>" alt="" /><?php endif; ?></span>
				<button type="button" class="button eaa-am-pick"><?php esc_html_e( 'Choose image', 'elementor-addon' ); ?></button>
				<input type="hidden" class="eaa-am-icon-id" name="<?php echo esc_attr( $name ); ?>[icon_id]" value="<?php echo esc_attr( $icon_id ); ?>" />
			</span>
			<?php if ( $custom ) : ?>
				<span class="eaa-am-badge"><?php esc_html_e( 'Your tab', 'elementor-addon' ); ?></span>
				<button type="button" class="button-link button-link-delete eaa-am-del"><?php esc_html_e( 'Remove', 'elementor-addon' ); ?></button>
			<?php else : ?>
				<code class="eaa-am-key"><?php echo esc_html( $key ); ?></code>
			<?php endif; ?>
		</div>

		<?php if ( $custom ) : ?>
			<div class="eaa-am-body">
				<div class="eaa-am-field">
					<label><?php esc_html_e( 'What it does', 'elementor-addon' ); ?></label>
					<select class="eaa-am-type" name="<?php echo esc_attr( $name ); ?>[type]">
						<option value="content" <?php selected( $type, 'content' ); ?>><?php esc_html_e( 'Shows a page of content', 'elementor-addon' ); ?></option>
						<option value="link" <?php selected( $type, 'link' ); ?>><?php esc_html_e( 'Goes to a link', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-am-field eaa-am-content"<?php echo 'link' === $type ? ' hidden' : ''; ?>>
					<label><?php esc_html_e( 'Content', 'elementor-addon' ); ?></label>
					<textarea rows="6" name="<?php echo esc_attr( $name ); ?>[content]" placeholder="<?php esc_attr_e( 'Shortcodes, HTML and blocks all work here. Example: [elementor-template id="123"]', 'elementor-addon' ); ?>"><?php echo esc_textarea( $blank ? '' : $row['content'] ); ?></textarea>
				</div>
				<div class="eaa-am-field eaa-am-url"<?php echo 'link' === $type ? '' : ' hidden'; ?>>
					<label><?php esc_html_e( 'Link', 'elementor-addon' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $name ); ?>[url]" value="<?php echo esc_attr( $blank ? '' : $row['url'] ); ?>" placeholder="https://" />
				</div>
			</div>
		<?php endif; ?>

		<input type="hidden" name="<?php echo esc_attr( $name ); ?>[key]" value="<?php echo esc_attr( $key ); ?>" />
		<?php if ( $custom ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[custom]" value="1" />
		<?php endif; ?>
	</li>
	<?php
};
?>
<?php if ( 'saved' === $am_state ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'My Account menu saved.', 'elementor-addon' ); ?></p></div>
<?php elseif ( 'reset' === $am_state ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'My Account menu is back to the WooCommerce default.', 'elementor-addon' ); ?></p></div>
<?php endif; ?>

<form method="post" id="eaa-account-menu" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-settings eaa-am">
	<input type="hidden" name="action" value="imagint_account_menu_save" />
	<?php wp_nonce_field( Imagint_Account_Menu::NONCE ); ?>

	<section class="eaa-list-group eaa-corners">
		<header class="eaa-list-head">
			<span class="dashicons dashicons-menu-alt" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'My Account menu', 'elementor-addon' ); ?></h2>
		</header>
		<p class="eaa-list-note"><?php esc_html_e( 'The tabs of the menu on the My Account page. Use the arrows to change the order, the switch to hide a tab, and rename a tab or give it an icon. Add your own tab to show a page of content (shortcodes work) or to link somewhere else. Icons show with the Modern My Account look.', 'elementor-addon' ); ?></p>

		<ol class="eaa-am-list" id="eaa-am-list">
			<?php foreach ( $am_rows as $n => $am_row ) : ?>
				<?php $am_render_row( $am_row, (string) $n ); ?>
			<?php endforeach; ?>
		</ol>

		<template id="eaa-am-tpl">
			<?php $am_render_row( null, '__i__' ); ?>
		</template>

		<div class="eaa-am-actions">
			<button type="button" class="button" id="eaa-am-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add a tab', 'elementor-addon' ); ?></button>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save menu', 'elementor-addon' ); ?></button>
			<?php if ( Imagint_Account_Menu::is_customised() ) : ?>
				<button type="submit" name="reset_menu" value="1" class="button-link button-link-delete eaa-am-reset" data-confirm="<?php esc_attr_e( 'Go back to the WooCommerce default menu? Your own tabs will be deleted.', 'elementor-addon' ); ?>"><?php esc_html_e( 'Reset to default', 'elementor-addon' ); ?></button>
			<?php endif; ?>
		</div>
	</section>
</form>

<script>
( function () {
	var form = document.getElementById( 'eaa-account-menu' );
	if ( ! form ) { return; }
	var list = document.getElementById( 'eaa-am-list' );
	var tpl = document.getElementById( 'eaa-am-tpl' );

	function sync( row ) {
		var on = row.querySelector( '.eaa-am-enabled' );
		row.classList.toggle( 'is-off', on && ! on.checked );
		var sel = row.querySelector( '.eaa-am-head select' );
		var up = row.querySelector( '.eaa-am-upload' );
		if ( sel && up ) { up.hidden = sel.value !== 'custom'; }
		var type = row.querySelector( '.eaa-am-type' );
		if ( type ) {
			row.querySelector( '.eaa-am-content' ).hidden = type.value === 'link';
			row.querySelector( '.eaa-am-url' ).hidden = type.value !== 'link';
		}
	}

	list.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.eaa-am-row' );
		if ( ! row ) { return; }
		if ( e.target.closest( '.eaa-am-up' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
		} else if ( e.target.closest( '.eaa-am-down' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
		} else if ( e.target.closest( '.eaa-am-del' ) ) {
			row.remove();
		} else if ( e.target.closest( '.eaa-am-pick' ) ) {
			if ( ! window.wp || ! wp.media ) { return; }
			var frame = wp.media( {
				title: <?php echo wp_json_encode( __( 'Choose an icon', 'elementor-addon' ) ); ?>,
				button: { text: <?php echo wp_json_encode( __( 'Use as icon', 'elementor-addon' ) ); ?> },
				library: { type: [ 'image/png', 'image/svg+xml', 'image/webp', 'image/gif' ] },
				multiple: false
			} );
			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				row.querySelector( '.eaa-am-icon-id' ).value = att.id;
				var box = row.querySelector( '.eaa-am-preview' );
				box.innerHTML = '';
				var img = document.createElement( 'img' );
				img.src = att.url;
				img.alt = '';
				box.appendChild( img );
			} );
			frame.open();
		}
	} );

	list.addEventListener( 'change', function ( e ) {
		var row = e.target.closest( '.eaa-am-row' );
		if ( row ) { sync( row ); }
	} );

	document.getElementById( 'eaa-am-add' ).addEventListener( 'click', function () {
		var holder = document.createElement( 'div' );
		holder.innerHTML = tpl.innerHTML.replace( /__i__/g, 'n' + Date.now() );
		var row = holder.firstElementChild;
		if ( ! row ) { return; }
		list.appendChild( row );
		sync( row );
		var field = row.querySelector( '.eaa-am-label' );
		if ( field ) { field.focus(); }
	} );

	form.addEventListener( 'submit', function ( e ) {
		var reset = e.submitter && e.submitter.classList.contains( 'eaa-am-reset' );
		if ( reset && ! window.confirm( e.submitter.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
			return;
		}
		Array.prototype.forEach.call( list.children, function ( row, i ) {
			Array.prototype.forEach.call( row.querySelectorAll( '[name^="tabs["]' ), function ( el ) {
				el.name = el.name.replace( /^tabs\[[^\]]*\]/, 'tabs[' + i + ']' );
			} );
		} );
	} );

	Array.prototype.forEach.call( list.children, sync );
} )();
</script>
