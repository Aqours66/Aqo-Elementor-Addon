<?php
/**
 * Theme Builder: popup settings form
 *
 * Form field helpers and the popup section of the template settings box.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Popup_Form {

	/** Small helper: one labelled field of the popup settings grid. */
	private function popup_field( $label, $inner, $show = '', $hint = '' ) {
		$attr = '';
		if ( '' !== $show ) {
			$attr = ' data-show-for="' . esc_attr( $show ) . '"';
		}
		echo '<div class="imagint-tb-pfield"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr is escaped above.
		if ( '' !== $label ) {
			echo '<label>' . esc_html( $label ) . '</label>';
		}
		echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by the callers with escaping.
		if ( '' !== $hint ) {
			echo '<span class="description">' . esc_html( $hint ) . '</span>';
		}
		echo '</div>';
	}

	private function popup_select( $name, array $options, $current, $id = '' ) {
		$out = '<select name="imagint_tb_popup[' . esc_attr( $name ) . ']"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>';
		foreach ( $options as $value => $label ) {
			$out .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $out . '</select>';
	}

	private function popup_number( $name, $value, $min, $max, $suffix = '' ) {
		return '<span class="imagint-tb-pinline"><input type="number" class="small-text" name="imagint_tb_popup[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="1">' . ( '' !== $suffix ? ' <span>' . esc_html( $suffix ) . '</span>' : '' ) . '</span>';
	}

	private function popup_color( $name, $value ) {
		return '<input type="color" name="imagint_tb_popup[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '">';
	}

	private function popup_check( $name, $checked, $label, $hint = '' ) {
		return '<label class="imagint-tb-check"><input type="checkbox" name="imagint_tb_popup[' . esc_attr( $name ) . ']" value="1"' . checked( (bool) $checked, true, false ) . '><span>' . esc_html( $label ) . ( '' !== $hint ? ' <small>' . esc_html( $hint ) . '</small>' : '' ) . '</span></label>';
	}

	/** The preset library: cards that fill the When / How often / Look / Closing fields (nothing is saved until Update). */
	private function render_popup_presets() {
		$presets = self::popup_presets();
		if ( ! $presets ) {
			return;
		}
		?>
		<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'Preset library', 'elementor-addon' ); ?></h4>
		<p class="imagint-tb-note">
			<?php esc_html_e( 'Pick a starting point. It fills in the trigger, how often, look and closing settings below, so you can still change anything. Where to show it, devices, visitors, URL / referrer rules, the schedule and the statistics are not touched. Nothing is saved until you click Update.', 'elementor-addon' ); ?>
		</p>
		<div class="imagint-tb-presets" role="group" aria-label="<?php esc_attr_e( 'Popup presets', 'elementor-addon' ); ?>">
			<?php
			foreach ( $presets as $key => $preset ) {
				if ( ! is_array( $preset ) || empty( $preset['label'] ) ) {
					continue;
				}
				$values = self::popup_preset_values( $preset );
				$pos    = $values['position'];
				?>
				<button type="button" class="imagint-tb-preset" data-preset="<?php echo esc_attr( $key ); ?>" data-values="<?php echo esc_attr( wp_json_encode( $values ) ); ?>">
					<span class="imagint-tb-preset__thumb imagint-tb-preset__thumb--<?php echo esc_attr( $pos ); ?><?php echo $values['overlay'] ? ' has-overlay' : ''; ?>" aria-hidden="true">
						<span class="imagint-tb-preset__shape"></span>
					</span>
					<span class="imagint-tb-preset__name"><?php echo esc_html( $preset['label'] ); ?></span>
					<?php if ( ! empty( $preset['desc'] ) ) : ?>
						<span class="imagint-tb-preset__desc"><?php echo esc_html( $preset['desc'] ); ?></span>
					<?php endif; ?>
				</button>
				<?php
			}
			?>
		</div>
		<p class="imagint-tb-preset-status description" role="status" aria-live="polite"></p>
		<?php
	}

	/** The "Popup settings" section of the template editor. */
	private function render_popup_section( $post ) {
		$s = self::popup_settings( $post->ID );
		$id = (int) $post->ID;
		?>
		<section class="imagint-tb-section imagint-tb-field imagint-tb-popup-only">
			<h3 class="imagint-tb-title"><?php esc_html_e( 'Popup settings', 'elementor-addon' ); ?></h3>
			<p class="imagint-tb-note">
				<?php esc_html_e( 'Build the popup content with Elementor (click Edit with Elementor). The page it appears on is chosen under "Where to show it". Any link or button can also open it: in its Link field click the dynamic (database) icon and pick Imagint Popup > Popup, or set the link to the address below, or give the element the CSS class below. A link or button inside the popup with the link #imagint-popup-close (or the CSS class imagint-popup-close) closes it.', 'elementor-addon' ); ?>
			</p>
			<div class="imagint-tb-pcodes">
				<span><?php esc_html_e( 'Open link', 'elementor-addon' ); ?> <code>#imagint-popup-<?php echo esc_html( $id ); ?></code></span>
				<span><?php esc_html_e( 'CSS class', 'elementor-addon' ); ?> <code>imagint-popup-open-<?php echo esc_html( $id ); ?></code></span>
			</div>

			<?php $this->render_popup_presets(); ?>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'When to open', 'elementor-addon' ); ?></h4>
			<div class="imagint-tb-pgrid">
				<?php
				$this->popup_field( __( 'Trigger', 'elementor-addon' ), $this->popup_select( 'trigger', self::popup_triggers(), $s['trigger'], 'imagint_tb_popup_trigger' ) );
				$this->popup_field( __( 'Open after', 'elementor-addon' ), $this->popup_number( 'delay', $s['delay'], 0, 300, __( 'seconds', 'elementor-addon' ) ), 'trigger:load' );
				$this->popup_field( __( 'Open after scrolling', 'elementor-addon' ), $this->popup_number( 'scroll', $s['scroll'], 1, 100, '%' ), 'trigger:scroll', __( 'Share of the page that has been scrolled.', 'elementor-addon' ) );
				$this->popup_field( __( 'Open after no activity for', 'elementor-addon' ), $this->popup_number( 'inactive', $s['inactive'], 1, 3600, __( 'seconds', 'elementor-addon' ) ), 'trigger:inactive' );
				$this->popup_field(
					__( 'Element to watch (CSS selector)', 'elementor-addon' ),
					'<input type="text" class="regular-text" name="imagint_tb_popup[view_selector]" value="' . esc_attr( $s['view_selector'] ) . '" placeholder="#pricing, .footer-cta">',
					'trigger:visible',
					__( 'Opens when the first element that matches is scrolled into view.', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Also open from this CSS selector', 'elementor-addon' ),
					'<input type="text" class="regular-text" name="imagint_tb_popup[selector]" value="' . esc_attr( $s['selector'] ) . '" placeholder=".my-button, #pricing-cta">',
					'',
					__( 'Optional. Clicking any element that matches opens the popup, whatever the trigger above.', 'elementor-addon' )
				);
				?>
			</div>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'How often', 'elementor-addon' ); ?></h4>
			<div class="imagint-tb-pgrid">
				<?php
				$this->popup_field(
					__( 'Show it', 'elementor-addon' ),
					$this->popup_select(
						'freq',
						array(
							'always'  => __( 'On every page view', 'elementor-addon' ),
							'session' => __( 'Once per visit (browser session)', 'elementor-addon' ),
							'days'    => __( 'Again after a number of days', 'elementor-addon' ),
							'once'    => __( 'Only once', 'elementor-addon' ),
							'confirm' => __( 'Until the visitor confirms (age gate)', 'elementor-addon' ),
						),
						$s['freq'],
						'imagint_tb_popup_freq'
					),
					'',
					__( 'Counted when the popup opens by itself. Opening it from a link always works. Saving the popup again starts the count over for everyone. "Until the visitor confirms" counts only when they click a button with the class imagint-popup-confirm (or a link to #imagint-popup-confirm) inside the popup, so a reload does not skip it.', 'elementor-addon' )
				);
				$this->popup_field( __( 'Wait', 'elementor-addon' ), $this->popup_number( 'days', $s['days'], 1, 365, __( 'days', 'elementor-addon' ) ), 'freq:days,confirm' );
				?>
			</div>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'Who sees it', 'elementor-addon' ); ?></h4>
			<div class="imagint-tb-pgrid">
				<?php
				$devices = '';
				foreach ( array( 'desktop' => __( 'Desktop', 'elementor-addon' ), 'tablet' => __( 'Tablet', 'elementor-addon' ), 'mobile' => __( 'Mobile', 'elementor-addon' ) ) as $key => $label ) {
					$devices .= '<label class="imagint-tb-pcheck"><input type="checkbox" name="imagint_tb_popup[devices][]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $s['devices'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
				}
				$this->popup_field( __( 'Devices', 'elementor-addon' ), '<span class="imagint-tb-pinline">' . $devices . '</span>', '', __( 'Mobile is up to 767 px wide, tablet up to 1024 px.', 'elementor-addon' ) );
				$this->popup_field(
					__( 'Visitors', 'elementor-addon' ),
					$this->popup_select(
						'users',
						array(
							'all' => __( 'Everyone', 'elementor-addon' ),
							'out' => __( 'Logged-out visitors only', 'elementor-addon' ),
							'in'  => __( 'Logged-in users only', 'elementor-addon' ),
						),
						$s['users']
					)
				);
				$this->popup_field(
					__( 'After pages viewed', 'elementor-addon' ),
					$this->popup_number( 'min_views', $s['min_views'], 0, 100, __( 'pages in the visit', 'elementor-addon' ) ),
					'',
					__( '0 = no minimum. Counts pages of the current visit that load a popup, so it is exact for popups set to "Entire site".', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Only with this URL parameter', 'elementor-addon' ),
					'<input type="text" class="regular-text" name="imagint_tb_popup[url_param]" value="' . esc_attr( $s['url_param'] ) . '" placeholder="utm_campaign=spring">',
					'',
					__( 'Optional. Use name or name=value. Checked on the address of the current page.', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Only from this referrer', 'elementor-addon' ),
					'<input type="text" class="regular-text" name="imagint_tb_popup[referrer]" value="' . esc_attr( $s['referrer'] ) . '" placeholder="google, facebook.com">',
					'',
					__( 'Optional. The visitor arrived from a site whose address contains this. Remembered for the whole visit.', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Start showing on', 'elementor-addon' ),
					'<input type="datetime-local" name="imagint_tb_popup[start]" value="' . esc_attr( $s['start'] ) . '">',
					'',
					__( 'Optional. Uses the time zone of the site.', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Stop showing on', 'elementor-addon' ),
					'<input type="datetime-local" name="imagint_tb_popup[end]" value="' . esc_attr( $s['end'] ) . '">',
					'',
					__( 'Optional.', 'elementor-addon' )
				);
				?>
			</div>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'Look', 'elementor-addon' ); ?></h4>
			<div class="imagint-tb-pgrid">
				<?php
				$this->popup_field(
					__( 'Position', 'elementor-addon' ),
					$this->popup_select(
						'position',
						array(
							'center'       => __( 'Center', 'elementor-addon' ),
							'top'          => __( 'Top', 'elementor-addon' ),
							'bottom'       => __( 'Bottom', 'elementor-addon' ),
							'left'         => __( 'Left side panel', 'elementor-addon' ),
							'right'        => __( 'Right side panel', 'elementor-addon' ),
							'bottom-left'  => __( 'Bottom left corner', 'elementor-addon' ),
							'bottom-right' => __( 'Bottom right corner', 'elementor-addon' ),
						),
						$s['position']
					)
				);
				$this->popup_field(
					__( 'Width', 'elementor-addon' ),
					'<span class="imagint-tb-pinline"><input type="number" class="small-text" name="imagint_tb_popup[width]" value="' . esc_attr( $s['width'] ) . '" min="1" max="2400" step="1"> '
					. $this->popup_select( 'width_unit', array( 'px' => 'px', '%' => '%' ), $s['width_unit'] ) . '</span>',
					'',
					__( 'Never wider than the screen. Side panels are always full height.', 'elementor-addon' )
				);
				$this->popup_field(
					__( 'Animation', 'elementor-addon' ),
					$this->popup_select(
						'anim',
						array(
							'zoom'        => __( 'Zoom in', 'elementor-addon' ),
							'fade'        => __( 'Fade', 'elementor-addon' ),
							'slide-up'    => __( 'Slide up', 'elementor-addon' ),
							'slide-down'  => __( 'Slide down', 'elementor-addon' ),
							'slide-left'  => __( 'Slide in from the right', 'elementor-addon' ),
							'slide-right' => __( 'Slide in from the left', 'elementor-addon' ),
							'none'        => __( 'None', 'elementor-addon' ),
						),
						$s['anim']
					)
				);
				$this->popup_field( __( 'Animation speed', 'elementor-addon' ), $this->popup_number( 'anim_ms', $s['anim_ms'], 0, 2000, 'ms' ) );
				$this->popup_field( __( 'Background color', 'elementor-addon' ), $this->popup_color( 'bg', $s['bg'] ) );
				$this->popup_field( __( 'Corner radius', 'elementor-addon' ), $this->popup_number( 'radius', $s['radius'], 0, 100, 'px' ) );
				$this->popup_field( __( 'Inner padding', 'elementor-addon' ), $this->popup_number( 'padding', $s['padding'], 0, 200, 'px' ), '', __( '0 lets your Elementor container control the spacing.', 'elementor-addon' ) );
				$this->popup_field( '', $this->popup_check( 'shadow', $s['shadow'], __( 'Soft shadow around the popup', 'elementor-addon' ) ) );
				?>
			</div>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'Overlay and closing', 'elementor-addon' ); ?></h4>
			<div class="imagint-tb-pgrid">
				<?php
				$this->popup_field( '', $this->popup_check( 'overlay', $s['overlay'], __( 'Dark overlay behind the popup', 'elementor-addon' ), __( 'Turn it off for banners and corner popups so the page stays usable.', 'elementor-addon' ) ) );
				$this->popup_field( __( 'Overlay color', 'elementor-addon' ), $this->popup_color( 'overlay_color', $s['overlay_color'] ) );
				$this->popup_field( __( 'Overlay opacity', 'elementor-addon' ), $this->popup_number( 'overlay_opacity', $s['overlay_opacity'], 0, 100, '%' ) );
				$this->popup_field(
					__( 'Close button', 'elementor-addon' ),
					$this->popup_select(
						'close_btn',
						array(
							'inside'  => __( 'Inside the popup', 'elementor-addon' ),
							'outside' => __( 'Outside the corner', 'elementor-addon' ),
							'none'    => __( 'No button', 'elementor-addon' ),
						),
						$s['close_btn']
					)
				);
				$this->popup_field( __( 'Close icon color', 'elementor-addon' ), $this->popup_color( 'close_color', $s['close_color'] ) );
				$this->popup_field( __( 'Close button background', 'elementor-addon' ), $this->popup_color( 'close_bg', $s['close_bg'] ) );
				$this->popup_field( '', $this->popup_check( 'close_overlay', $s['close_overlay'], __( 'Close when the overlay is clicked', 'elementor-addon' ) ) );
				$this->popup_field( '', $this->popup_check( 'close_esc', $s['close_esc'], __( 'Close with the Esc key', 'elementor-addon' ) ) );
				$this->popup_field( '', $this->popup_check( 'lock_scroll', $s['lock_scroll'], __( 'Stop the page from scrolling behind it', 'elementor-addon' ), __( 'Only when the overlay is on.', 'elementor-addon' ) ) );
				$this->popup_field( __( 'Close by itself after', 'elementor-addon' ), $this->popup_number( 'autoclose', $s['autoclose'], 0, 600, __( 'seconds', 'elementor-addon' ) ), '', __( '0 = stays open until it is closed.', 'elementor-addon' ) );
				?>
			</div>

			<h4 class="imagint-tb-ptitle"><?php esc_html_e( 'Statistics', 'elementor-addon' ); ?></h4>
			<?php $st = self::popup_stats( $id ); ?>
			<div class="imagint-tb-pgrid">
				<?php
				$this->popup_field( '', $this->popup_check( 'stats', $s['stats'], __( 'Count opens and clicks', 'elementor-addon' ), __( 'A click is any link or button inside the popup (not the close controls). Each is counted once per page view.', 'elementor-addon' ) ) );
				$this->popup_field(
					__( 'So far', 'elementor-addon' ),
					'<span><strong>' . esc_html( number_format_i18n( $st['opens'] ) ) . '</strong> ' . esc_html__( 'opens', 'elementor-addon' ) . ' &middot; <strong>' . esc_html( number_format_i18n( $st['clicks'] ) ) . '</strong> ' . esc_html__( 'clicks', 'elementor-addon' ) . ' &middot; <strong>' . esc_html( $st['rate'] ) . '%</strong> ' . esc_html__( 'click rate', 'elementor-addon' ) . '</span>'
				);
				$this->popup_field( '', '<label class="imagint-tb-check"><input type="checkbox" name="imagint_tb_popup_reset" value="1"><span>' . esc_html__( 'Reset the numbers when I save', 'elementor-addon' ) . '</span></label>' );
				?>
			</div>
		</section>
		<?php
	}
}
