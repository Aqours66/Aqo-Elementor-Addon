<?php
/**
 * Admin view: Settings
 *
 * Expects $settings from Admin_Menu::render_settings().
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap eaa-wrap">

	<?php
	Admin_Menu::render_masthead(
		'settings',
		__( 'Settings', 'elementor-addon' ),
		__( 'General settings for the Imagint Addons plugin.', 'elementor-addon' )
	);
	?>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['cache_cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Loop cache cleared.', 'elementor-addon' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['css_regenerated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<?php if ( '1' === sanitize_key( wp_unslash( $_GET['css_regenerated'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Elementor CSS cleared. Each page rebuilds its styles the next time it is opened.', 'elementor-addon' ); ?></p>
			</div>
		<?php else : ?>
			<div class="notice notice-error is-dismissible">
				<p><?php esc_html_e( 'Elementor is not available, so its CSS could not be cleared.', 'elementor-addon' ); ?></p>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( isset( $_GET['eaa_imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<?php
		$eaa_part_labels = array(
			'widgets'    => __( 'widgets', 'elementor-addon' ),
			'extensions' => __( 'extensions', 'elementor-addon' ),
			'settings'   => __( 'settings', 'elementor-addon' ),
		);
		$eaa_parts = array();
		foreach ( explode( ',', sanitize_text_field( wp_unslash( $_GET['eaa_imported'] ) ) ) as $eaa_part ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $eaa_part_labels[ $eaa_part ] ) ) {
				$eaa_parts[] = $eaa_part_labels[ $eaa_part ];
			}
		}
		$eaa_skipped = isset( $_GET['eaa_skipped'] ) ? absint( wp_unslash( $_GET['eaa_skipped'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				/* translators: %s: list of imported parts, e.g. "widgets, settings" */
				printf( esc_html__( 'Imported: %s.', 'elementor-addon' ), esc_html( implode( ', ', $eaa_parts ) ) );
				if ( $eaa_skipped ) {
					echo ' ';
					/* translators: %d: number of entries ignored */
					printf( esc_html( _n( '%d entry in the file was not recognised and was skipped.', '%d entries in the file were not recognised and were skipped.', $eaa_skipped, 'elementor-addon' ) ), (int) $eaa_skipped );
				}
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php
	if ( isset( $_GET['eaa_import_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$eaa_errors = Settings_Transfer::error_messages();
		$eaa_code   = sanitize_key( wp_unslash( $_GET['eaa_import_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo esc_html( isset( $eaa_errors[ $eaa_code ] ) ? $eaa_errors[ $eaa_code ] : $eaa_errors['invalid'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php
	$eaa_tabs = array(
		'general'  => __( 'General', 'elementor-addon' ),
		'forms'    => __( 'Forms', 'elementor-addon' ),
		'advanced' => __( 'Advanced', 'elementor-addon' ),
		'backup'   => __( 'Export & import', 'elementor-addon' ),
	);
	$eaa_tab = Admin_Menu::settings_tab();
	?>
	<div class="eaa-toolbar eaa-toolbar--tabs eaa-corners" id="eaa-settings-tabs">
		<div class="eaa-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'elementor-addon' ); ?>">
			<?php foreach ( $eaa_tabs as $eaa_key => $eaa_label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'page' => Admin_Menu::MENU_SLUG . '-settings', 'tab' => $eaa_key ), admin_url( 'admin.php' ) ) ); ?>" class="eaa-tab<?php echo $eaa_tab === $eaa_key ? ' is-active' : ''; ?>" data-tab="<?php echo esc_attr( $eaa_key ); ?>"<?php echo 'backup' === $eaa_key ? ' data-nosave="1"' : ''; ?> id="eaa-stab-<?php echo esc_attr( $eaa_key ); ?>" role="tab" aria-controls="eaa-spane-<?php echo esc_attr( $eaa_key ); ?>" aria-selected="<?php echo $eaa_tab === $eaa_key ? 'true' : 'false'; ?>">
					<?php echo esc_html( $eaa_label ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-settings" data-sections data-search="<?php esc_attr_e( 'Search settings', 'elementor-addon' ); ?>">
		<input type="hidden" name="action" value="elementor_addon_save_settings" />
		<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>
		<input type="hidden" name="tab" value="<?php echo esc_attr( $eaa_tab ); ?>" class="eaa-settings-tab-field" />

		<div class="eaa-pane" data-pane="general" id="eaa-spane-general" role="tabpanel" aria-labelledby="eaa-stab-general"<?php echo 'general' === $eaa_tab ? '' : ' hidden'; ?>>
		<section data-group="<?php esc_attr_e( 'Design', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Elementor editor', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'How these widgets are grouped while you build a page. It does not change anything visitors see.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'In the Elementor editor, in the widget panel on the left.', 'elementor-addon' ) ); ?></p>
			<div class="eaa-field">
				<label for="eaa-category-label"><?php esc_html_e( 'Widget category name', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-category-label" name="category_label" class="regular-text"
					value="<?php echo esc_attr( $settings['category_label'] ); ?>" />
				<p class="description"><?php esc_html_e( 'The heading shown above these widgets in the Elementor panel.', 'elementor-addon' ); ?></p>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Design', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Maps', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'The key that lets Google Maps load. Skip this if you do not use Google Maps.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On pages with a Map Locator widget.', 'elementor-addon' ) ); ?></p>
			<div class="eaa-field">
				<label for="eaa-google-maps-key"><?php esc_html_e( 'Google Maps API key', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-google-maps-key" name="google_maps_api_key" class="regular-text" autocomplete="off"
					value="<?php echo esc_attr( $settings['google_maps_api_key'] ); ?>" />
				<p class="description"><?php esc_html_e( 'A key is a code from Google that allows its map to load on your site. You only need it if a Map Locator widget is set to Google Maps. Leave it empty to use OpenStreetMap, a map that works without any key or account.', 'elementor-addon' ); ?></p>
				<details class="eaa-help">
					<summary><?php esc_html_e( 'How to get a key', 'elementor-addon' ); ?></summary>
					<p><?php esc_html_e( '1) Open console.cloud.google.com, sign in and create a project (Google asks for a payment method). 2) Under APIs & Services, turn on "Maps JavaScript API" (and "Geocoding API" if you add locations by address). 3) Under Credentials, create an API key and copy it here. 4) Edit the key and, under HTTP referrers, allow only this website\'s address, so nobody else can use your key.', 'elementor-addon' ); ?></p>
				</details>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Visitor experience', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Page helpers', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Small extras added to pages without dragging in a widget, such as a bar that fills up as the visitor reads.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On the live site, at the edge of the page.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="ph_present" value="1" />
			<?php if ( ! Admin_Menu::is_extension_enabled( 'extend-page-helpers' ) ) : ?>
				<p class="description eaa-card-intro"><?php esc_html_e( 'The Page Helpers extension is turned off, so nothing below shows on the site. Turn it on under Extensions.', 'elementor-addon' ); ?></p>
			<?php endif; ?>

			<?php if ( 'yes' === $settings['btt_enabled'] ) : ?>
				<?php // Only shown on sites that switched the old button on; everyone else sees nothing, Back to top is a widget now. ?>
				<div class="eaa-group">
					<h3 class="eaa-subhead"><?php esc_html_e( 'Back to top button', 'elementor-addon' ); ?></h3>
					<input type="hidden" name="btt_present" value="1" />
					<div class="eaa-field">
						<label>
							<input type="checkbox" name="btt_enabled" value="yes" checked="checked" />
							<?php esc_html_e( 'Keep the old Back to top button', 'elementor-addon' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Back to top is now a widget. Add the Back to Top widget to your footer template, then untick this box.', 'elementor-addon' ); ?></p>
					</div>
				</div>

			<?php endif; ?>
			<div class="eaa-group">
				<h3 class="eaa-subhead"><?php esc_html_e( 'Reading progress bar', 'elementor-addon' ); ?></h3>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="rp_enabled" value="yes" <?php checked( 'yes', $settings['rp_enabled'] ); ?> />
						<?php esc_html_e( 'Show a reading progress bar', 'elementor-addon' ); ?>
					</label>
				</div>
				<div class="eaa-field">
					<label for="eaa-rp-scope"><?php esc_html_e( 'Show on', 'elementor-addon' ); ?></label>
					<select id="eaa-rp-scope" name="rp_scope">
						<option value="posts" <?php selected( 'posts', $settings['rp_scope'] ); ?>><?php esc_html_e( 'Blog posts only', 'elementor-addon' ); ?></option>
					<option value="singular" <?php selected( 'singular', $settings['rp_scope'] ); ?>><?php esc_html_e( 'Every single post, page and custom post type', 'elementor-addon' ); ?></option>
						<option value="all" <?php selected( 'all', $settings['rp_scope'] ); ?>><?php esc_html_e( 'Every page of the site', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-field">
					<label for="eaa-rp-position"><?php esc_html_e( 'Position', 'elementor-addon' ); ?></label>
					<select id="eaa-rp-position" name="rp_position">
						<option value="top" <?php selected( 'top', $settings['rp_position'] ); ?>><?php esc_html_e( 'Top of the screen', 'elementor-addon' ); ?></option>
						<option value="bottom" <?php selected( 'bottom', $settings['rp_position'] ); ?>><?php esc_html_e( 'Bottom of the screen', 'elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="eaa-field">
					<label for="eaa-rp-height"><?php esc_html_e( 'Height (px)', 'elementor-addon' ); ?></label>
					<input type="number" id="eaa-rp-height" name="rp_height" class="small-text" min="1" max="16" step="1" value="<?php echo esc_attr( (int) $settings['rp_height'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-rp-color"><?php esc_html_e( 'Bar color', 'elementor-addon' ); ?></label>
					<input type="color" id="eaa-rp-color" name="rp_color" value="<?php echo esc_attr( $settings['rp_color'] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-rp-selector"><?php esc_html_e( 'Measure only this element (optional)', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-rp-selector" name="rp_selector" class="regular-text" autocomplete="off" placeholder=".entry-content"
						value="<?php echo esc_attr( $settings['rp_selector'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Leave this empty to measure the whole page. Advanced: type the name of one area of the page as a CSS selector, for example .entry-content, and the bar then fills only while the visitor reads that area (such as the article text).', 'elementor-addon' ); ?></p>
				</div>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Design', 'elementor-addon' ); ?>" class="eaa-card eaa-card--stylekit eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Style kit', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Shared colours and shapes for the shop widgets, so you set the look once.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On shop buttons, product cards, the mini cart and sale badges.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="sk_present" value="1" />
			<p class="description eaa-card-intro"><?php esc_html_e( 'One place for the look of your shop widgets: button colour, card colours, corner roundness and shadow. Change it here and the Add to Cart, Wishlist, Compare, Quick View, Frequently Bought, Recently Viewed, Cross-sells, Mini Cart and sale badge update together. Leave a colour unticked to keep the widget\'s own colour. A colour you pick inside a widget\'s Style tab always wins over the kit.', 'elementor-addon' ); ?></p>
			<div class="eaa-swatches">
			<?php
			$eaa_sk_fields = array(
				'sk_primary'    => array( __( 'Main colour (buttons)', 'elementor-addon' ), '#6a4df0' ),
				'sk_on_primary' => array( __( 'Text on buttons (empty = picked automatically)', 'elementor-addon' ), '#ffffff' ),
				'sk_text'       => array( __( 'Text', 'elementor-addon' ), '#111827' ),
				'sk_surface'    => array( __( 'Card background', 'elementor-addon' ), '#ffffff' ),
				'sk_border'     => array( __( 'Lines around cards', 'elementor-addon' ), '#e5e7eb' ),
				'sk_accent'     => array( __( 'Badges, saved heart, cart count', 'elementor-addon' ), '#e11d48' ),
			);
			foreach ( $eaa_sk_fields as $eaa_sk_key => $eaa_sk_def ) :
				$eaa_sk_val = isset( $settings[ $eaa_sk_key ] ) ? (string) $settings[ $eaa_sk_key ] : '';
				?>
				<div class="eaa-field">
					<label>
						<input type="checkbox" name="use_<?php echo esc_attr( $eaa_sk_key ); ?>" value="1" data-sk-use="<?php echo esc_attr( $eaa_sk_key ); ?>" <?php checked( '' !== $eaa_sk_val ); ?> />
						<?php echo esc_html( $eaa_sk_def[0] ); ?>
					</label>
					<input type="color" name="<?php echo esc_attr( $eaa_sk_key ); ?>" data-sk="<?php echo esc_attr( $eaa_sk_key ); ?>" value="<?php echo esc_attr( '' !== $eaa_sk_val ? $eaa_sk_val : $eaa_sk_def[1] ); ?>" />
				</div>
			<?php endforeach; ?>
			</div>
			<div class="eaa-field">
				<label for="eaa-sk-radius"><?php esc_html_e( 'Corner roundness (pixels, 0 to 40, empty = widget default)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-sk-radius" name="sk_radius" min="0" max="40" step="1" class="small-text" data-sk="sk_radius" value="<?php echo esc_attr( (string) $settings['sk_radius'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-sk-shadow"><?php esc_html_e( 'Shadow on cards and panels', 'elementor-addon' ); ?></label>
				<select id="eaa-sk-shadow" name="sk_shadow" data-sk="sk_shadow">
					<option value="" <?php selected( '', (string) $settings['sk_shadow'] ); ?>><?php esc_html_e( 'Widget default', 'elementor-addon' ); ?></option>
					<option value="none" <?php selected( 'none', (string) $settings['sk_shadow'] ); ?>><?php esc_html_e( 'None', 'elementor-addon' ); ?></option>
					<option value="soft" <?php selected( 'soft', (string) $settings['sk_shadow'] ); ?>><?php esc_html_e( 'Soft', 'elementor-addon' ); ?></option>
					<option value="medium" <?php selected( 'medium', (string) $settings['sk_shadow'] ); ?>><?php esc_html_e( 'Medium', 'elementor-addon' ); ?></option>
					<option value="strong" <?php selected( 'strong', (string) $settings['sk_shadow'] ); ?>><?php esc_html_e( 'Strong', 'elementor-addon' ); ?></option>
				</select>
			</div>

			<p class="description"><?php esc_html_e( 'Preview (updates as you change the values above):', 'elementor-addon' ); ?></p>
			<div id="eaa-sk-preview">
				<div style="width:200px;padding:14px;background:var(--imagint-surface,#fff);color:var(--imagint-text,#111827);border:1px solid var(--imagint-border,#e5e7eb);border-radius:var(--imagint-radius,12px);box-shadow:var(--imagint-shadow,none);">
					<span style="display:inline-block;padding:2px 10px;border-radius:999px;background:var(--imagint-accent,#e11d48);color:#fff;font-size:12px;">-20%</span>
					<p style="margin:10px 0;font-weight:600;"><?php esc_html_e( 'Sample product', 'elementor-addon' ); ?></p>
					<span style="display:inline-block;padding:9px 16px;border-radius:var(--imagint-radius,6px);background:var(--imagint-primary,#6a4df0);color:var(--imagint-on-primary,#fff);font-size:14px;"><?php esc_html_e( 'Add to cart', 'elementor-addon' ); ?></span>
				</div>
			</div>
			<script>
			( function () {
				var box = document.getElementById( 'eaa-sk-preview' );
				if ( ! box ) { return; }
				var shadows = <?php echo wp_json_encode( Imagint_Style_Kit::shadows() ); ?>;
				var map = { sk_primary: '--imagint-primary', sk_on_primary: '--imagint-on-primary', sk_text: '--imagint-text', sk_surface: '--imagint-surface', sk_border: '--imagint-border', sk_accent: '--imagint-accent' };
				function darkText( hex ) {
					var n = parseInt( hex.slice( 1 ), 16 ), r = n >> 16, g = ( n >> 8 ) & 255, b = n & 255;
					return ( 0.2126 * r + 0.7152 * g + 0.0722 * b ) / 255 > 0.6 ? '#111827' : '#ffffff';
				}
				function paint() {
					var on = {};
					Object.keys( map ).forEach( function ( k ) {
						var use = document.querySelector( '[data-sk-use="' + k + '"]' );
						var inp = document.querySelector( '[data-sk="' + k + '"]' );
						if ( use && inp && use.checked ) { on[ k ] = inp.value; box.style.setProperty( map[ k ], inp.value ); } else { box.style.removeProperty( map[ k ] ); }
					} );
					if ( on.sk_primary && ! on.sk_on_primary ) { box.style.setProperty( '--imagint-on-primary', darkText( on.sk_primary ) ); }
					var rad = document.querySelector( '[data-sk="sk_radius"]' ).value;
					if ( rad !== '' ) { box.style.setProperty( '--imagint-radius', Math.max( 0, Math.min( 40, parseInt( rad, 10 ) || 0 ) ) + 'px' ); } else { box.style.removeProperty( '--imagint-radius' ); }
					var sh = document.querySelector( '[data-sk="sk_shadow"]' ).value;
					if ( sh && shadows[ sh ] ) { box.style.setProperty( '--imagint-shadow', shadows[ sh ] ); } else { box.style.removeProperty( '--imagint-shadow' ); }
				}
				document.querySelectorAll( '[data-sk], [data-sk-use]' ).forEach( function ( el ) {
					// Picking a colour ticks its box, so the pick is not silently ignored.
					if ( el.type === 'color' ) {
						el.addEventListener( 'input', function () {
							document.querySelector( '[data-sk-use="' + el.getAttribute( 'data-sk' ) + '"]' ).checked = true;
						} );
					}
					el.addEventListener( 'input', paint );
					el.addEventListener( 'change', paint );
				} );
				paint();
			}() );
			</script>
		</section>

		<section data-group="<?php esc_attr_e( 'Visitor experience', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Smooth scroll', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Makes mouse wheel scrolling glide instead of jumping.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On every page of the live site, when using a mouse or keyboard.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="sm_present" value="1" />
			<?php if ( ! Admin_Menu::is_extension_enabled( 'extend-smooth-scroll' ) ) : ?>
				<p class="description eaa-card-intro"><?php esc_html_e( 'The Smooth Scroll extension is turned off, so nothing below shows on the site. Turn it on under Extensions.', 'elementor-addon' ); ?></p>
			<?php endif; ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'Gives every page soft, eased scrolling with the mouse wheel and keyboard, instead of the browser\'s step-by-step jumps. It never runs inside the Elementor editor, and it switches itself off for visitors who asked their device for less motion.', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="sm_enabled" value="yes" <?php checked( 'yes', $settings['sm_enabled'] ); ?> />
					<?php esc_html_e( 'Turn on smooth scrolling', 'elementor-addon' ); ?>
				</label>
			</div>
			<div class="eaa-field">
				<label for="eaa-sm-duration"><?php esc_html_e( 'Glide time (milliseconds)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-sm-duration" name="sm_duration" class="small-text" min="300" max="3000" step="100" value="<?php echo esc_attr( (int) $settings['sm_duration'] ); ?>" />
				<p class="description"><?php esc_html_e( 'How long one scroll movement keeps gliding. Higher feels softer and slower, lower feels snappier. 1200 is a good start.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-sm-wheel"><?php esc_html_e( 'Wheel speed (%)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-sm-wheel" name="sm_wheel" class="small-text" min="30" max="300" step="10" value="<?php echo esc_attr( (int) $settings['sm_wheel'] ); ?>" />
				<p class="description"><?php esc_html_e( '100 is the normal distance per wheel click. 150 scrolls half as far again.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="sm_anchors" value="yes" <?php checked( 'yes', $settings['sm_anchors'] ); ?> />
					<?php esc_html_e( 'Glide to #anchor links too', 'elementor-addon' ); ?>
				</label>
			</div>
			<div class="eaa-field">
				<label for="eaa-sm-offset"><?php esc_html_e( 'Space above an anchor (px)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-sm-offset" name="sm_offset" class="small-text" min="0" max="400" step="1" value="<?php echo esc_attr( (int) $settings['sm_offset'] ); ?>" />
				<p class="description"><?php esc_html_e( 'If you have a sticky header, type its height here so an anchor does not stop underneath it.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="sm_touch" value="yes" <?php checked( 'yes', $settings['sm_touch'] ); ?> />
					<?php esc_html_e( 'Also smooth touch screens', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Leave this off unless you have a reason: phones and tablets already scroll smoothly, and turning it on can feel different from other apps.', 'elementor-addon' ); ?></p>
			</div>
			<p class="description"><?php esc_html_e( 'To keep one scrollable box (such as a list inside a popup) scrolling on its own, add the attribute data-lenis-prevent to it.', 'elementor-addon' ); ?></p>
		</section>

		<section data-group="<?php esc_attr_e( 'Visitor experience', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Page transitions', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'An animation between one page and the next.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On the live site, after clicking a link to another of your pages.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="pt_present" value="1" />
			<?php if ( ! Admin_Menu::is_extension_enabled( 'extend-page-transitions' ) ) : ?>
				<p class="description eaa-card-intro"><?php esc_html_e( 'The Page Transitions extension is turned off, so nothing below shows on the site. Turn it on under Extensions.', 'elementor-addon' ); ?></p>
			<?php endif; ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'Plays a short effect when a visitor clicks a link to another page of your site: the page covers over, the new page loads, then the cover lifts. The first visit to the site shows no effect. Links that open in a new tab, downloads, #anchors, the admin bar and WooCommerce actions are left alone.', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="pt_enabled" value="yes" <?php checked( 'yes', $settings['pt_enabled'] ); ?> />
					<?php esc_html_e( 'Turn on page transitions', 'elementor-addon' ); ?>
				</label>
			</div>
			<div class="eaa-field">
				<label for="eaa-pt-style"><?php esc_html_e( 'Effect', 'elementor-addon' ); ?></label>
				<select id="eaa-pt-style" name="pt_style">
					<option value="fade" <?php selected( 'fade', $settings['pt_style'] ); ?>><?php esc_html_e( 'Fade', 'elementor-addon' ); ?></option>
					<option value="slide" <?php selected( 'slide', $settings['pt_style'] ); ?>><?php esc_html_e( 'Slide up', 'elementor-addon' ); ?></option>
					<option value="curtain" <?php selected( 'curtain', $settings['pt_style'] ); ?>><?php esc_html_e( 'Curtain (two panels)', 'elementor-addon' ); ?></option>
				</select>
			</div>
			<div class="eaa-field">
				<label for="eaa-pt-color"><?php esc_html_e( 'Cover color', 'elementor-addon' ); ?></label>
				<input type="color" id="eaa-pt-color" name="pt_color" value="<?php echo esc_attr( $settings['pt_color'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-pt-duration"><?php esc_html_e( 'Speed (milliseconds per half)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-pt-duration" name="pt_duration" class="small-text" min="150" max="1500" step="50" value="<?php echo esc_attr( (int) $settings['pt_duration'] ); ?>" />
				<p class="description"><?php esc_html_e( 'The effect has two halves (cover, then reveal). Keep it short: 400 to 600 feels quick without making visitors wait.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-pt-exclude"><?php esc_html_e( 'Skip these links (optional)', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-pt-exclude" name="pt_exclude" class="regular-text" autocomplete="off" placeholder=".no-fade, a[href*=&quot;/shop/&quot;]"
					value="<?php echo esc_attr( $settings['pt_exclude'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Advanced: a CSS selector for links that should load normally. You can also add the class no-transition to any single link.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="pt_morph" value="yes" <?php checked( 'yes', $settings['pt_morph'] ); ?> />
					<?php esc_html_e( 'Morph card images into the next page', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Clicking a product, post or loop card grows its image into the main image of the page it opens, and Back shrinks it again. Other links keep the effect above. Browsers without view transitions use the effect above for every link.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-pt-morph-selector"><?php esc_html_e( 'Main image selector (optional)', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-pt-morph-selector" name="pt_morph_selector" class="regular-text" autocomplete="off" placeholder=".my-hero img"
					value="<?php echo esc_attr( $settings['pt_morph_selector'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Only needed if your product or post template is not detected. You can also add the class imagint-morph-target to the image widget.', 'elementor-addon' ); ?></p>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Visitor experience', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Page preloader', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'A loading screen shown while the page is still loading.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On the live site, when a visitor first arrives.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="pl_present" value="1" />
			<?php if ( ! Admin_Menu::is_extension_enabled( 'extend-preloader' ) ) : ?>
				<p class="description eaa-card-intro"><?php esc_html_e( 'The Page Preloader extension is turned off, so nothing below shows on the site. Turn it on under Extensions.', 'elementor-addon' ); ?></p>
			<?php endif; ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'A cover that stays on screen while the first page of a visit loads, then leaves with a fade, a slide or a curtain. It never shows inside the Elementor editor, and never for visitors who ask their device for less motion. Your theme needs to call wp_body_open() (Hello Elementor does).', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="pl_enabled" value="yes" <?php checked( 'yes', $settings['pl_enabled'] ); ?> />
					<?php esc_html_e( 'Show a preloader', 'elementor-addon' ); ?>
				</label>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-style"><?php esc_html_e( 'Animation', 'elementor-addon' ); ?></label>
				<select id="eaa-pl-style" name="pl_style">
					<?php foreach ( Admin_Menu::preloader_styles() as $eaa_val => $eaa_label ) : ?>
						<option value="<?php echo esc_attr( $eaa_val ); ?>" <?php selected( $eaa_val, $settings['pl_style'] ); ?>><?php echo esc_html( $eaa_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-exit"><?php esc_html_e( 'How it leaves', 'elementor-addon' ); ?></label>
				<select id="eaa-pl-exit" name="pl_exit">
					<?php foreach ( Admin_Menu::preloader_exits() as $eaa_val => $eaa_label ) : ?>
						<option value="<?php echo esc_attr( $eaa_val ); ?>" <?php selected( $eaa_val, $settings['pl_exit'] ); ?>><?php echo esc_html( $eaa_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-bg"><?php esc_html_e( 'Background color', 'elementor-addon' ); ?></label>
				<input type="color" id="eaa-pl-bg" name="pl_bg" value="<?php echo esc_attr( $settings['pl_bg'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-color"><?php esc_html_e( 'Animation and text color', 'elementor-addon' ); ?></label>
				<input type="color" id="eaa-pl-color" name="pl_color" value="<?php echo esc_attr( $settings['pl_color'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-logo"><?php esc_html_e( 'Logo (optional)', 'elementor-addon' ); ?></label>
				<input type="url" id="eaa-pl-logo" name="pl_logo" class="regular-text" autocomplete="off" placeholder="https://" value="<?php echo esc_attr( $settings['pl_logo'] ); ?>" />
				<button type="button" class="button eaa-pick-image" data-target="eaa-pl-logo"><?php esc_html_e( 'Choose image', 'elementor-addon' ); ?></button>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-text"><?php esc_html_e( 'Text under the animation (optional)', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-pl-text" name="pl_text" class="regular-text" maxlength="60" autocomplete="off" value="<?php echo esc_attr( $settings['pl_text'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-size"><?php esc_html_e( 'Size (pixels)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-pl-size" name="pl_size" class="small-text" min="24" max="300" step="4" value="<?php echo esc_attr( (int) $settings['pl_size'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-min"><?php esc_html_e( 'Shortest time on screen (milliseconds)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-pl-min" name="pl_min" class="small-text" min="0" max="5000" step="100" value="<?php echo esc_attr( (int) $settings['pl_min'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Even on a fast page it stays this long, so it does not flash. 0 lets it leave the moment the page has loaded.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-max"><?php esc_html_e( 'Longest time on screen (milliseconds)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-pl-max" name="pl_max" class="small-text" min="1000" max="15000" step="500" value="<?php echo esc_attr( (int) $settings['pl_max'] ); ?>" />
				<p class="description"><?php esc_html_e( 'A slow or broken file can never keep visitors waiting longer than this.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="pl_once" value="yes" <?php checked( 'yes', $settings['pl_once'] ); ?> />
					<?php esc_html_e( 'Only on the first page of a visit', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Recommended. Untick it to show the cover on every page load.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-pl-scope"><?php esc_html_e( 'Where', 'elementor-addon' ); ?></label>
				<select id="eaa-pl-scope" name="pl_scope">
					<option value="all" <?php selected( 'all', $settings['pl_scope'] ); ?>><?php esc_html_e( 'Every page', 'elementor-addon' ); ?></option>
					<option value="home" <?php selected( 'home', $settings['pl_scope'] ); ?>><?php esc_html_e( 'Home page only', 'elementor-addon' ); ?></option>
				</select>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Visitor experience', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Cookie consent', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'The cookie notice that asks visitors for permission before tracking them.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On the live site, as a notice to visitors who have not chosen yet.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="cc_present" value="1" />
			<?php if ( ! Admin_Menu::is_extension_enabled( 'extend-cookie-consent' ) ) : ?>
				<p class="description eaa-card-intro"><?php esc_html_e( 'The Cookie Consent extension is turned off, so nothing below shows on the site. Turn it on under Extensions.', 'elementor-addon' ); ?></p>
			<?php endif; ?>
			<p class="description eaa-card-intro"><?php esc_html_e( 'Asks visitors which cookies they allow, remembers the answer, and holds back the scripts you list below until they agree. It never shows inside the Elementor editor. This tool does the asking and the holding back; it does not scan your site, and it is not legal advice, so check the wording and the categories against what your site really uses.', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="cc_enabled" value="yes" <?php checked( 'yes', $settings['cc_enabled'] ); ?> />
					<?php esc_html_e( 'Show the cookie notice', 'elementor-addon' ); ?>
				</label>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-layout"><?php esc_html_e( 'Layout', 'elementor-addon' ); ?></label>
				<select id="eaa-cc-layout" name="cc_layout">
					<option value="bar-bottom" <?php selected( 'bar-bottom', $settings['cc_layout'] ); ?>><?php esc_html_e( 'Bar at the bottom', 'elementor-addon' ); ?></option>
					<option value="bar-top" <?php selected( 'bar-top', $settings['cc_layout'] ); ?>><?php esc_html_e( 'Bar at the top', 'elementor-addon' ); ?></option>
					<option value="box-left" <?php selected( 'box-left', $settings['cc_layout'] ); ?>><?php esc_html_e( 'Box in the bottom left corner', 'elementor-addon' ); ?></option>
					<option value="box-right" <?php selected( 'box-right', $settings['cc_layout'] ); ?>><?php esc_html_e( 'Box in the bottom right corner', 'elementor-addon' ); ?></option>
					<option value="modal" <?php selected( 'modal', $settings['cc_layout'] ); ?>><?php esc_html_e( 'Dialog in the middle (dims the page)', 'elementor-addon' ); ?></option>
				</select>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="cc_reject" value="yes" <?php checked( 'yes', $settings['cc_reject'] ); ?> />
					<?php esc_html_e( 'Show a Reject all button next to Accept all', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Keep this on for visitors in the EU and the UK: regulators expect refusing to be as easy as accepting. Both buttons look the same on purpose.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label><?php esc_html_e( 'Ask about these categories', 'elementor-addon' ); ?></label>
				<div class="eaa-cc-cats">
				<label><input type="checkbox" value="yes" checked disabled /> <?php esc_html_e( 'Strictly necessary (always on, not asked)', 'elementor-addon' ); ?></label>
				<label><input type="checkbox" name="cc_cat_preferences" value="yes" <?php checked( 'yes', $settings['cc_cat_preferences'] ); ?> /> <?php esc_html_e( 'Preferences (language, region, saved choices)', 'elementor-addon' ); ?></label>
				<label><input type="checkbox" name="cc_cat_analytics" value="yes" <?php checked( 'yes', $settings['cc_cat_analytics'] ); ?> /> <?php esc_html_e( 'Statistics (Google Analytics, Clarity and similar)', 'elementor-addon' ); ?></label>
				<label><input type="checkbox" name="cc_cat_marketing" value="yes" <?php checked( 'yes', $settings['cc_cat_marketing'] ); ?> /> <?php esc_html_e( 'Marketing (Meta Pixel, Google Ads, TikTok and similar)', 'elementor-addon' ); ?></label>
				</div>
				<p class="description"><?php esc_html_e( 'Only list what your site really uses. Changing this asks every visitor again.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-title"><?php esc_html_e( 'Title', 'elementor-addon' ); ?></label>
				<p class="description"><?php esc_html_e( 'Leave a text box empty to use the built-in text, which follows the site language. Fill it in to write your own (for example in Malay or Chinese).', 'elementor-addon' ); ?></p>
				<input type="text" id="eaa-cc-title" name="cc_title" class="regular-text" maxlength="100" autocomplete="off" placeholder="<?php esc_attr_e( 'We value your privacy', 'elementor-addon' ); ?>" value="<?php echo esc_attr( $settings['cc_title'] ); ?>" />
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-message"><?php esc_html_e( 'Message', 'elementor-addon' ); ?></label>
				<textarea id="eaa-cc-message" name="cc_message" class="large-text" rows="3" maxlength="600"><?php echo esc_textarea( $settings['cc_message'] ); ?></textarea>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-accept"><?php esc_html_e( 'Button texts', 'elementor-addon' ); ?></label>
				<div class="eaa-cc-buttons">
					<label><span><?php esc_html_e( 'Accept all', 'elementor-addon' ); ?></span>
						<input type="text" id="eaa-cc-accept" name="cc_accept_label" class="regular-text" maxlength="40" autocomplete="off" placeholder="<?php esc_attr_e( 'Accept all', 'elementor-addon' ); ?>" value="<?php echo esc_attr( $settings['cc_accept_label'] ); ?>" />
					</label>
					<label><span><?php esc_html_e( 'Reject all', 'elementor-addon' ); ?></span>
						<input type="text" name="cc_reject_label" class="regular-text" maxlength="40" autocomplete="off" placeholder="<?php esc_attr_e( 'Reject all', 'elementor-addon' ); ?>" value="<?php echo esc_attr( $settings['cc_reject_label'] ); ?>" />
					</label>
					<label><span><?php esc_html_e( 'Customize', 'elementor-addon' ); ?></span>
						<input type="text" name="cc_customize_label" class="regular-text" maxlength="40" autocomplete="off" placeholder="<?php esc_attr_e( 'Customize', 'elementor-addon' ); ?>" value="<?php echo esc_attr( $settings['cc_customize_label'] ); ?>" />
					</label>
					<label><span><?php esc_html_e( 'Save choices', 'elementor-addon' ); ?></span>
						<input type="text" name="cc_save_label" class="regular-text" maxlength="40" autocomplete="off" placeholder="<?php esc_attr_e( 'Save choices', 'elementor-addon' ); ?>" value="<?php echo esc_attr( $settings['cc_save_label'] ); ?>" />
					</label>
				</div>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-policy"><?php esc_html_e( 'Cookie / privacy policy page (optional)', 'elementor-addon' ); ?></label>
				<input type="url" id="eaa-cc-policy" name="cc_policy_url" class="regular-text" autocomplete="off" placeholder="https://" value="<?php echo esc_attr( $settings['cc_policy_url'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Shown as a link in the notice. Empty uses the privacy policy page chosen in Settings > Privacy, if there is one.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-days"><?php esc_html_e( 'Remember the choice for (days)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-cc-days" name="cc_days" class="small-text" min="30" max="395" step="1" value="<?php echo esc_attr( (int) $settings['cc_days'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Six months (180) is common in Europe. After that the visitor is asked again.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-version"><?php esc_html_e( 'Version', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-cc-version" name="cc_version" class="small-text" maxlength="20" autocomplete="off" value="<?php echo esc_attr( $settings['cc_version'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Change it (1, 2, 3 ...) after you add a new tracker or change your policy, so every visitor is asked again. If you use a caching plugin, clear its cache after saving.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="cc_fab" value="yes" <?php checked( 'yes', $settings['cc_fab'] ); ?> />
					<?php esc_html_e( 'Show a small cookie button to change the choice later', 'elementor-addon' ); ?>
				</label>
				<select name="cc_fab_pos" aria-label="<?php esc_attr_e( 'Position of the cookie button', 'elementor-addon' ); ?>">
					<option value="left" <?php selected( 'left', $settings['cc_fab_pos'] ); ?>><?php esc_html_e( 'Bottom left', 'elementor-addon' ); ?></option>
					<option value="right" <?php selected( 'right', $settings['cc_fab_pos'] ); ?>><?php esc_html_e( 'Bottom right', 'elementor-addon' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'Visitors must be able to withdraw consent as easily as they gave it. If you turn the button off, put a link in your footer instead: add the shortcode [imagint_cookie_settings], or give any button or link the CSS class imagint-cookie-settings.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="cc_gcm" value="yes" <?php checked( 'yes', $settings['cc_gcm'] ); ?> />
					<?php esc_html_e( 'Google Consent Mode v2', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Tells Google tags (Analytics, Ads, Tag Manager) that every kind of storage is denied until the visitor agrees, then sends their choice. Needed if you run Google Ads or Analytics for visitors in the EU / EEA.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-bg"><?php esc_html_e( 'Colors', 'elementor-addon' ); ?></label>
				<span style="display:inline-flex;gap:14px;flex-wrap:wrap;align-items:center">
					<label style="font-weight:400"><input type="color" id="eaa-cc-bg" name="cc_bg" value="<?php echo esc_attr( $settings['cc_bg'] ); ?>" /> <?php esc_html_e( 'Background', 'elementor-addon' ); ?></label>
					<label style="font-weight:400"><input type="color" name="cc_text" value="<?php echo esc_attr( $settings['cc_text'] ); ?>" /> <?php esc_html_e( 'Text', 'elementor-addon' ); ?></label>
					<label style="font-weight:400"><input type="color" name="cc_accent" value="<?php echo esc_attr( $settings['cc_accent'] ); ?>" /> <?php esc_html_e( 'Buttons', 'elementor-addon' ); ?></label>
					<label style="font-weight:400"><input type="color" name="cc_on_accent" value="<?php echo esc_attr( $settings['cc_on_accent'] ); ?>" /> <?php esc_html_e( 'Button text', 'elementor-addon' ); ?></label>
				</span>
			</div>
			<div class="eaa-field">
				<label for="eaa-cc-radius"><?php esc_html_e( 'Corner roundness (px)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-cc-radius" name="cc_radius" class="small-text" min="0" max="40" step="1" value="<?php echo esc_attr( (int) $settings['cc_radius'] ); ?>" />
			</div>

			<h3 class="eaa-subhead"><?php esc_html_e( 'Scripts held back until the visitor agrees', 'elementor-addon' ); ?></h3>
			<?php if ( current_user_can( 'unfiltered_html' ) ) : ?>
				<p class="description"><?php esc_html_e( 'Paste the tracking snippets here, in the category they belong to. Only the <script> tags are kept (a <noscript> pixel cannot be held back). They do not run until the visitor allows that category, and they run in the order you wrote them. Remove the same snippet from anywhere else on the site (Google Site Kit, WPCode, your theme), or it will still run without consent.', 'elementor-addon' ); ?></p>
				<?php
				foreach ( array(
					'preferences' => __( 'Preferences scripts', 'elementor-addon' ),
					'analytics'   => __( 'Statistics scripts (for example Google Analytics, Microsoft Clarity)', 'elementor-addon' ),
					'marketing'   => __( 'Marketing scripts (for example Meta Pixel, Google Ads, TikTok Pixel)', 'elementor-addon' ),
				) as $eaa_cc_cat => $eaa_cc_label ) :
					?>
					<div class="eaa-field">
						<label for="eaa-cc-scripts-<?php echo esc_attr( $eaa_cc_cat ); ?>"><?php echo esc_html( $eaa_cc_label ); ?></label>
						<textarea id="eaa-cc-scripts-<?php echo esc_attr( $eaa_cc_cat ); ?>" name="cc_scripts_<?php echo esc_attr( $eaa_cc_cat ); ?>" class="large-text code" rows="5" spellcheck="false" autocomplete="off" placeholder="&lt;script async src=&quot;https://...&quot;&gt;&lt;/script&gt;"><?php echo esc_textarea( $settings[ 'cc_scripts_' . $eaa_cc_cat ] ); ?></textarea>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Only an administrator who is allowed to post unfiltered HTML can edit these scripts. What is saved keeps working.', 'elementor-addon' ); ?></p>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Other code on a page can be held back too: give a script tag type="text/plain" and data-imagint-consent="analytics" (or marketing, preferences), or write an iframe with data-src instead of src and the same data-imagint-consent attribute. A choice you withdraw reloads the page so its scripts stop; cookies they already set stay in the browser until they expire.', 'elementor-addon' ); ?></p>
		</section>

		<section data-group="<?php esc_attr_e( 'Tools', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Duplicate posts & pages', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Copy a page or post in one click instead of rebuilding it.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'In the WordPress admin, under each title in the Pages and Posts lists.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="dup_present" value="1" />
			<p class="description eaa-card-intro"><?php esc_html_e( 'Adds a Duplicate link under each title in the Posts, Pages and custom post type lists, a Duplicate choice in the Bulk actions menu, and a Duplicate this link in the editor. The copy keeps the content, custom fields (Elementor layout, ACF, SEO), featured image, categories and tags.', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="dup_enabled" value="yes" <?php checked( 'yes', $settings['dup_enabled'] ); ?> />
					<?php esc_html_e( 'Show the Duplicate link', 'elementor-addon' ); ?>
				</label>
			</div>
			<?php
			$eaa_dup_off = array_filter( array_map( 'sanitize_key', explode( ',', (string) $settings['dup_off'] ) ) );
			?>
			<div class="eaa-field">
				<label><?php esc_html_e( 'Show it on', 'elementor-addon' ); ?></label>
				<div class="eaa-dup-types">
				<?php foreach ( Imagint_Duplicate_Post::all_types() as $eaa_dup_type => $eaa_dup_label ) : ?>
					<label>
						<input type="checkbox" name="dup_types[]" value="<?php echo esc_attr( $eaa_dup_type ); ?>" <?php checked( ! in_array( $eaa_dup_type, $eaa_dup_off, true ) ); ?> />
						<span><?php echo esc_html( $eaa_dup_label ); ?> <code><?php echo esc_html( $eaa_dup_type ); ?></code></span>
					</label>
				<?php endforeach; ?>
				</div>
				<p class="description"><?php esc_html_e( 'WooCommerce products are not listed because WooCommerce already has its own Duplicate link for them.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-dup-status"><?php esc_html_e( 'Status of the copy', 'elementor-addon' ); ?></label>
				<select id="eaa-dup-status" name="dup_status">
					<option value="draft" <?php selected( 'draft', $settings['dup_status'] ); ?>><?php esc_html_e( 'Draft (recommended)', 'elementor-addon' ); ?></option>
					<option value="pending" <?php selected( 'pending', $settings['dup_status'] ); ?>><?php esc_html_e( 'Pending review', 'elementor-addon' ); ?></option>
					<option value="same" <?php selected( 'same', $settings['dup_status'] ); ?>><?php esc_html_e( 'Same as the original', 'elementor-addon' ); ?></option>
				</select>
			</div>
			<div class="eaa-field">
				<label for="eaa-dup-suffix"><?php esc_html_e( 'Added to the title of the copy', 'elementor-addon' ); ?></label>
				<input type="text" id="eaa-dup-suffix" name="dup_suffix" class="regular-text" maxlength="40" autocomplete="off" value="<?php echo esc_attr( $settings['dup_suffix'] ); ?>" />
				<p class="description"><?php esc_html_e( 'For example (Copy). Leave it empty to keep the same title.', 'elementor-addon' ); ?></p>
			</div>
			<div class="eaa-field">
				<label for="eaa-dup-after"><?php esc_html_e( 'After duplicating one item', 'elementor-addon' ); ?></label>
				<select id="eaa-dup-after" name="dup_after">
					<option value="list" <?php selected( 'list', $settings['dup_after'] ); ?>><?php esc_html_e( 'Stay on the list', 'elementor-addon' ); ?></option>
					<option value="edit" <?php selected( 'edit', $settings['dup_after'] ); ?>><?php esc_html_e( 'Open the copy in the editor', 'elementor-addon' ); ?></option>
				</select>
			</div>
		</section>

		</div>

		<div class="eaa-pane" data-pane="forms" id="eaa-spane-forms" role="tabpanel" aria-labelledby="eaa-stab-forms"<?php echo 'forms' === $eaa_tab ? '' : ' hidden'; ?>>
		<section data-group="<?php esc_attr_e( 'Forms', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Form spam protection (captcha)', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Stops spam robots from sending your forms. You only need the keys of the service you use.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On your forms. Choose the captcha in the form widget’s settings.', 'elementor-addon' ) ); ?></p>
			<p class="description eaa-card-intro"><?php esc_html_e( 'A captcha is a small check (a tick box or an invisible test) that stops spam robots from using your forms. Services such as Google reCAPTCHA, Cloudflare Turnstile and hCaptcha give you two keys for your website, which you paste here. Skip this section if you do not use a captcha. Used by the Form widget when you pick a captcha in its Spam Protection settings. Fill in only the ones you use; you can keep several and choose per form. For Google reCAPTCHA use keys of the matching type: a v2 "Checkbox" key pair for the checkbox, a v3 key pair for the invisible check.', 'elementor-addon' ); ?></p>
			<?php
			foreach (
				array(
					'v2' => __( 'reCAPTCHA v2 (checkbox)', 'elementor-addon' ),
					'v3' => __( 'reCAPTCHA v3 (invisible)', 'elementor-addon' ),
					'turnstile' => __( 'Cloudflare Turnstile', 'elementor-addon' ),
					'hcaptcha'  => __( 'hCaptcha', 'elementor-addon' ),
				) as $ver => $title
			) :
				$names       = Imagint_Form_Captcha::names( $ver );
				$site_name   = $names[1] . '_site';
				$secret_name = $names[1] . '_secret';
				$const_site  = $names[0] . '_SITE_KEY';
				$const_sec   = $names[0] . '_SECRET_KEY';
				$from_config = defined( $const_site ) && defined( $const_sec );
				?>
				<div class="eaa-group">
				<h3 class="eaa-subhead"><?php echo esc_html( $title ); ?></h3>
				<?php if ( $from_config ) : ?>
					<p class="description eaa-subnote">
						<?php
						printf(
							/* translators: %s: PHP constant names */
							esc_html__( 'Keys are set in wp-config.php (%s) and override anything saved here.', 'elementor-addon' ),
							esc_html( $const_site . ', ' . $const_sec )
						);
						?>
					</p>
				<?php endif; ?>
				<div class="eaa-field">
					<label for="eaa-<?php echo esc_attr( $site_name ); ?>"><?php esc_html_e( 'Site key', 'elementor-addon' ); ?></label>
					<input type="text" id="eaa-<?php echo esc_attr( $site_name ); ?>" name="<?php echo esc_attr( $site_name ); ?>" class="regular-text" autocomplete="off"
						value="<?php echo esc_attr( $settings[ $site_name ] ); ?>" />
				</div>
				<div class="eaa-field">
					<label for="eaa-<?php echo esc_attr( $secret_name ); ?>"><?php esc_html_e( 'Secret key', 'elementor-addon' ); ?></label>
					<input type="password" id="eaa-<?php echo esc_attr( $secret_name ); ?>" name="<?php echo esc_attr( $secret_name ); ?>" class="regular-text" autocomplete="new-password"
						placeholder="<?php echo '' !== $settings[ $secret_name ] ? esc_attr__( 'A secret key is saved. Type to replace it.', 'elementor-addon' ) : ''; ?>" value="" />
					<?php if ( '' !== $settings[ $secret_name ] ) : ?>
						<p>
							<label>
								<input type="checkbox" name="clear_<?php echo esc_attr( $secret_name ); ?>" value="1" />
								<?php esc_html_e( 'Remove the saved secret key', 'elementor-addon' ); ?>
							</label>
						</p>
					<?php endif; ?>
				</div>
				</div>
			<?php endforeach; ?>
			<details class="eaa-help eaa-help--card">
				<summary><?php esc_html_e( 'How to get keys', 'elementor-addon' ); ?></summary>
				<p><?php esc_html_e( 'reCAPTCHA: go to google.com/recaptcha/admin, register this website with the type you need (v2 "I am not a robot" Checkbox, or v3), add your domain, then copy the Site key and Secret key here. Use a separate key pair for each type.', 'elementor-addon' ); ?></p>
				<p><?php esc_html_e( 'Cloudflare Turnstile: in the Cloudflare dashboard open Turnstile, add a widget for this domain, then copy its Site key and Secret key.', 'elementor-addon' ); ?></p>
				<p><?php esc_html_e( 'hCaptcha: in the hCaptcha dashboard add a new site for this domain to get the Site key, and copy your Secret key from the account settings.', 'elementor-addon' ); ?></p>
			</details>
		</section>

		<section data-group="<?php esc_attr_e( 'Forms', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Social login', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Sign in with Google or Facebook, so visitors do not need a new password.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'On the Login / Register widget.', 'elementor-addon' ) ); ?></p>
			<input type="hidden" name="social_present" value="1" />
			<p class="description eaa-card-intro"><?php esc_html_e( 'Lets visitors use the Login / Register widget with Google or Facebook. A button appears once both of its keys are saved. Your site must use HTTPS.', 'elementor-addon' ); ?></p>
			<?php
			$eaa_social_labels = array(
				'google'   => array( __( 'Client ID', 'elementor-addon' ), __( 'Client secret', 'elementor-addon' ), __( 'Address to add as "Authorized redirect URI"', 'elementor-addon' ) ),
				'facebook' => array( __( 'App ID', 'elementor-addon' ), __( 'App secret', 'elementor-addon' ), __( 'Address to add under "Valid OAuth Redirect URIs"', 'elementor-addon' ) ),
			);
			foreach ( Imagint_Social_Login::providers() as $eaa_provider => $eaa_name ) :
				$eaa_keys   = Imagint_Social_Login::key_names( $eaa_provider );
				$eaa_secret = $eaa_keys['secret'];
				?>
				<div class="eaa-group">
					<h3 class="eaa-subhead"><?php echo esc_html( $eaa_name ); ?></h3>
					<div class="eaa-field">
						<label for="eaa-<?php echo esc_attr( $eaa_keys['id'] ); ?>"><?php echo esc_html( $eaa_social_labels[ $eaa_provider ][0] ); ?></label>
						<input type="text" id="eaa-<?php echo esc_attr( $eaa_keys['id'] ); ?>" name="<?php echo esc_attr( $eaa_keys['id'] ); ?>" class="regular-text" autocomplete="off" value="<?php echo esc_attr( $settings[ $eaa_keys['id'] ] ); ?>" />
					</div>
					<div class="eaa-field">
						<label for="eaa-<?php echo esc_attr( $eaa_secret ); ?>"><?php echo esc_html( $eaa_social_labels[ $eaa_provider ][1] ); ?></label>
						<input type="password" id="eaa-<?php echo esc_attr( $eaa_secret ); ?>" name="<?php echo esc_attr( $eaa_secret ); ?>" class="regular-text" autocomplete="new-password" value=""
							placeholder="<?php echo '' !== $settings[ $eaa_secret ] ? esc_attr__( 'A secret key is saved. Type to replace it.', 'elementor-addon' ) : ''; ?>" />
						<?php if ( '' !== $settings[ $eaa_secret ] ) : ?>
							<p><label><input type="checkbox" name="clear_<?php echo esc_attr( $eaa_secret ); ?>" value="1" /> <?php esc_html_e( 'Remove the saved secret key', 'elementor-addon' ); ?></label></p>
						<?php endif; ?>
					</div>
					<div class="eaa-field">
						<label><?php echo esc_html( $eaa_social_labels[ $eaa_provider ][2] ); ?></label>
						<p><code><?php echo esc_html( Imagint_Social_Login::callback_url( $eaa_provider ) ); ?></code></p>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="social_autolink" value="yes" <?php checked( 'yes', $settings['social_autolink'] ); ?> />
					<?php esc_html_e( 'Connect existing accounts automatically (Gmail and Google Workspace only)', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Off is the safe choice: someone whose email already has an account signs in with their password once, then the accounts are connected. Staff accounts never use social login.', 'elementor-addon' ); ?></p>
			</div>
			<details class="eaa-help eaa-help--card">
				<summary><?php esc_html_e( 'How to get keys', 'elementor-addon' ); ?></summary>
				<p><?php esc_html_e( 'Google: at console.cloud.google.com create a project, set up the OAuth consent screen (Google Auth Platform) and publish it, then create an OAuth client of type "Web application" and add the redirect address above.', 'elementor-addon' ); ?></p>
				<p><?php esc_html_e( 'Facebook: at developers.facebook.com create an app with Facebook Login, allow the email permission, add the redirect address above, fill in the privacy policy and data deletion addresses, then switch the app to Live.', 'elementor-addon' ); ?></p>
			</details>
		</section>
		</div>

		<div class="eaa-pane" data-pane="advanced" id="eaa-spane-advanced" role="tabpanel" aria-labelledby="eaa-stab-advanced"<?php echo 'advanced' === $eaa_tab ? '' : ' hidden'; ?>>
		<section data-group="<?php esc_attr_e( 'Tools', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Performance', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Speed settings and a way to refresh page styles that look wrong.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'No visible change. Use it when pages are slow or look unstyled after an update.', 'elementor-addon' ) ); ?></p>
			<div class="eaa-field">
				<label for="eaa-loop-cache-ttl"><?php esc_html_e( 'Loop cache (seconds, 0 = off)', 'elementor-addon' ); ?></label>
				<input type="number" id="eaa-loop-cache-ttl" name="loop_cache_ttl" class="small-text" min="0" max="<?php echo esc_attr( DAY_IN_SECONDS ); ?>" step="1"
					value="<?php echo esc_attr( (int) $settings['loop_cache_ttl'] ); ?>" />
				<p class="description"><?php esc_html_e( 'Keeps a saved copy of the lists that Loop Grid shows when a visitor clicks "Load more", scrolls down or uses a filter, so repeat requests are instant and your site works less. It is only used for visitors who are not logged in. Saved copies are cleared automatically when you edit a post, category or template, so a short time such as 300 (5 minutes) is safe. Set 0 to turn it off.', 'elementor-addon' ); ?></p>
				<p>
					<button type="submit" form="eaa-clear-loop-cache" class="button"><?php esc_html_e( 'Clear loop cache', 'elementor-addon' ); ?></button>
				</p>
			</div>
			<div class="eaa-field">
				<label><?php esc_html_e( 'Elementor CSS', 'elementor-addon' ); ?></label>
				<p class="description"><?php esc_html_e( 'Elementor saves each page\'s styles in a file. If a page looks unstyled or out of date after an update, clear them here: Elementor rebuilds each page\'s styles the next time it is opened. Nothing you designed is changed. This does the same as Elementor > Tools > Regenerate CSS & Data.', 'elementor-addon' ); ?></p>
				<p>
					<button type="submit" form="eaa-regenerate-css" class="button"><?php esc_html_e( 'Regenerate Elementor CSS', 'elementor-addon' ); ?></button>
				</p>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Tools', 'elementor-addon' ); ?>" class="eaa-card eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'Data & privacy', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Decides what happens to saved data if this plugin is deleted.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Only when you delete the plugin from the Plugins screen.', 'elementor-addon' ) ); ?></p>
			<div class="eaa-field">
				<label>
					<input type="checkbox" name="delete_data_on_uninstall" value="yes" <?php checked( 'yes', $settings['delete_data_on_uninstall'] ); ?> />
					<?php esc_html_e( 'Delete all data when the plugin is deleted', 'elementor-addon' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Off is the safe choice. If you switch it on, deleting this plugin from the Plugins screen also deletes every saved Form Submission and every file visitors uploaded through your forms, and this cannot be undone. Leave it off if you only plan to reinstall or update the plugin. The plugin\'s settings are always removed.', 'elementor-addon' ); ?></p>
			</div>
		</section>

		<section data-group="<?php esc_attr_e( 'Tools', 'elementor-addon' ); ?>" class="eaa-card eaa-card--api eaa-corners">
			<header class="eaa-card-head">
				<h2><?php esc_html_e( 'REST API and WP-CLI', 'elementor-addon' ); ?></h2>
			</header>
			<p class="description eaa-card-intro"><strong><?php esc_html_e( 'What it is:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'For developers who manage sites with scripts. Most people can ignore this.', 'elementor-addon' ) ); ?><br /><strong><?php esc_html_e( 'Where you see it:', 'elementor-addon' ); ?></strong> <?php echo esc_html( __( 'Not visible on the site.', 'elementor-addon' ) ); ?></p>
			<p class="description eaa-card-intro"><?php esc_html_e( 'For deployment scripts and dashboards. Both do what this screen does, and both need an administrator: the REST API takes an Application Password (Users > Profile), WP-CLI runs as the shell user.', 'elementor-addon' ); ?></p>
			<div class="eaa-field">
				<label><?php esc_html_e( 'REST API', 'elementor-addon' ); ?></label>
				<p class="eaa-code"><code><?php echo esc_html( rest_url( 'imagint/v1/' ) ); ?></code></p>
				<ul class="eaa-chips">
					<li><code>status</code></li>
					<li><code>widgets</code></li>
					<li><code>extensions</code></li>
					<li><code>settings</code></li>
					<li><code>export</code></li>
					<li><code>import</code></li>
					<li><code>cache/loop</code></li>
					<li><code>cache/css</code></li>
					<li><code>usage</code></li>
				</ul>
				<p class="eaa-code"><code>curl -u admin:APP-PASSWORD <?php echo esc_html( rest_url( 'imagint/v1/status' ) ); ?></code></p>
			</div>
			<div class="eaa-field">
				<label><?php esc_html_e( 'WP-CLI', 'elementor-addon' ); ?></label>
				<ul class="eaa-commands">
					<li><code>wp imagint status</code></li>
					<li><code>wp imagint widget list</code></li>
					<li><code>wp imagint extension enable extend-preloader</code></li>
					<li><code>wp imagint settings set pl_enabled yes</code></li>
					<li><code>wp imagint settings export backup.json</code></li>
					<li><code>wp imagint cache clear</code></li>
					<li><code>wp imagint usage --unused</code></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Add --help to any command for its options. To switch the REST API off, return false from the imagint_rest_enabled filter.', 'elementor-addon' ); ?></p>
			</div>
		</section>

		</div>

		<div class="eaa-form-actions" id="eaa-main-actions"<?php echo 'backup' === $eaa_tab ? ' hidden' : ''; ?>>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'elementor-addon' ); ?></button>
		</div>
	</form>

	<?php // Separate form (forms can't be nested); the "Clear loop cache" button above points at it with the form attribute. ?>
	<form method="post" id="eaa-clear-loop-cache" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="tab" value="advanced" />
		<input type="hidden" name="action" value="elementor_addon_clear_loop_cache" />
		<?php wp_nonce_field( Admin_Menu::NONCE_ACTION, '_wpnonce', false ); ?>
	</form>

	<form method="post" id="eaa-regenerate-css" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="tab" value="advanced" />
		<input type="hidden" name="action" value="elementor_addon_regenerate_css" />
		<?php wp_nonce_field( Admin_Menu::NONCE_ACTION, '_wpnonce', false ); ?>
	</form>

	<div class="eaa-pane" data-pane="backup" id="eaa-spane-backup" role="tabpanel" aria-labelledby="eaa-stab-backup"<?php echo 'backup' === $eaa_tab ? '' : ' hidden'; ?>>
	<section data-group="<?php esc_attr_e( 'Tools', 'elementor-addon' ); ?>" class="eaa-card eaa-corners" id="eaa-backup">
		<header class="eaa-card-head">
			<h2><?php esc_html_e( 'Export & import', 'elementor-addon' ); ?></h2>
		</header>
		<p class="description eaa-card-intro"><?php esc_html_e( 'Move this setup to another site or keep a backup: which widgets and extensions are on and the values on this page. Templates, popups and Form Submissions are not included (use Tools > Export for templates and popups).', 'elementor-addon' ); ?></p>

		<div class="eaa-bk-grid">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-bk-panel">
				<input type="hidden" name="action" value="elementor_addon_export" />
				<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>
				<header class="eaa-bk-head">
					<span class="eaa-bk-icon"><span class="dashicons dashicons-download" aria-hidden="true"></span></span>
					<div>
						<h3><?php esc_html_e( 'Export', 'elementor-addon' ); ?></h3>
						<p><?php esc_html_e( 'Download your setup as a file.', 'elementor-addon' ); ?></p>
					</div>
				</header>

				<div class="eaa-bk-body">
					<label class="eaa-bk-option">
						<input type="checkbox" name="include_secrets" value="1" />
						<span>
							<strong><?php esc_html_e( 'Include secret keys (captcha, social login)', 'elementor-addon' ); ?></strong>
							<em><?php esc_html_e( 'Off by default. Anyone who gets the file could read the keys, so only tick it for a private backup.', 'elementor-addon' ); ?></em>
						</span>
					</label>
				</div>

				<footer class="eaa-bk-foot">
					<button type="submit" class="button button-secondary"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download settings file', 'elementor-addon' ); ?></button>
				</footer>
			</form>

			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eaa-bk-panel">
				<input type="hidden" name="action" value="elementor_addon_import" />
				<?php wp_nonce_field( Admin_Menu::NONCE_ACTION ); ?>
				<header class="eaa-bk-head">
					<span class="eaa-bk-icon"><span class="dashicons dashicons-upload" aria-hidden="true"></span></span>
					<div>
						<h3><?php esc_html_e( 'Import', 'elementor-addon' ); ?></h3>
						<p><?php esc_html_e( 'Load a settings file from this or another site.', 'elementor-addon' ); ?></p>
					</div>
				</header>

				<div class="eaa-bk-body">
					<input type="file" class="eaa-bk-file" name="eaa_import_file" accept=".json,application/json" required aria-label="<?php esc_attr_e( 'Settings file (.json)', 'elementor-addon' ); ?>" />

					<div class="eaa-bk-parts">
						<span class="eaa-bk-label"><?php esc_html_e( 'What to import', 'elementor-addon' ); ?></span>
						<label class="eaa-bk-check"><input type="checkbox" name="import_parts[]" value="widgets" checked /> <?php esc_html_e( 'Widgets and extensions on / off', 'elementor-addon' ); ?></label>
						<label class="eaa-bk-check"><input type="checkbox" name="import_parts[]" value="settings" checked /> <?php esc_html_e( 'Settings on this page', 'elementor-addon' ); ?></label>
					</div>

					<p class="eaa-bk-note"><?php esc_html_e( 'Importing replaces the matching values on this site. Widgets or settings that are not in the file stay as they are, and the "delete data on uninstall" switch is never changed.', 'elementor-addon' ); ?></p>
				</div>

				<footer class="eaa-bk-foot">
					<button type="submit" class="button button-primary"><span class="dashicons dashicons-upload" aria-hidden="true"></span> <?php esc_html_e( 'Import settings', 'elementor-addon' ); ?></button>
				</footer>
			</form>
		</div>
	</section>
	</div>

	<p class="eaa-footnote">
		<?php
		printf(
			wp_kses(
				/* translators: %s: support link */
				__( 'Need help? Contact Imagint at <a href="%s" target="_blank" rel="noopener noreferrer">imagint.my</a>.', 'elementor-addon' ),
				array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
			),
			'https://imagint.my'
		);
		?>
	</p>

</div>
