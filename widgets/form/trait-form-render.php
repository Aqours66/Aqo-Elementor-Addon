<?php
/**
 * Form widget: front-end markup.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

trait Imagint_Form_Render {

	/** The SVG of a rating icon (fixed markup, nothing from the visitor). */
	private static function rating_icon( $icon ) {
		$path = 'heart' === $icon
			? 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z'
			: 'M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z';
		return '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="' . $path . '" fill="currentColor" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>';
	}

	/**
	 * "Country" and "Phone with country code" fields. The picker itself (flag button, search,
	 * list) is drawn by form.js from the list printed here; the markup below works as a plain
	 * number box if the script does not run.
	 */
	private function render_country_picker( array $f, $id, $name, $req, $ph, $desc ) {
		$is_phone = 'phone_country' === $f['type'];
		$sel      = ( $is_phone || ! empty( $f['cc_explicit'] ) ) ? $f['cc_default'] : '';
		$country  = '' !== $sel ? Imagint_Form_Countries::get( $sel ) : null;
		$flags    = Assets_Loader::url( 'assets/vendor/flags/' );
		$list     = wp_json_encode( Imagint_Form_Countries::for_script( $f['cc_only'] ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );

		echo '<div class="imagint-form__cc imagint-form__cc--' . ( $is_phone ? 'phone' : 'country' ) . '"'
			. ' data-mode="' . ( $is_phone ? 'phone' : 'country' ) . '"'
			. ' data-default="' . esc_attr( $sel ) . '"'
			. ' data-pref="' . esc_attr( implode( ',', $f['cc_pref'] ) ) . '"'
			. ' data-flags="' . esc_url( $flags ) . '"'
			. ' data-txt-search="' . esc_attr__( 'Search country', 'elementor-addon' ) . '"'
			. ' data-txt-none="' . esc_attr__( 'No country found', 'elementor-addon' ) . '"'
			. ' data-txt-pick="' . esc_attr( '' !== $f['placeholder'] ? $f['placeholder'] : __( 'Select a country', 'elementor-addon' ) ) . '"'
			. ' data-txt-label="' . esc_attr__( 'Country', 'elementor-addon' ) . '"'
			. ( $f['required'] ? ' data-required="1"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<button type="button" class="imagint-form__cc-btn" aria-haspopup="listbox" aria-expanded="false"' . ( $is_phone ? '' : ' id="' . esc_attr( $id ) . '" data-error-focus' ) . ( $f['required'] && ! $is_phone ? ' aria-required="true"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<img class="imagint-form__cc-flag" alt="" width="24" height="16"' . ( $country ? ' src="' . esc_url( $flags . $sel . '.svg' ) . '"' : ' hidden' ) . '>';
		echo '<span class="imagint-form__cc-text">' . esc_html( $country ? ( $is_phone ? '+' . $country['dial'] : $country['name'] ) : ( '' !== $f['placeholder'] ? $f['placeholder'] : __( 'Select a country', 'elementor-addon' ) ) ) . '</span>';
		echo '<span class="imagint-form__cc-caret" aria-hidden="true"></span>';
		echo '</button>';

		if ( $is_phone ) {
			echo '<input type="hidden" class="imagint-form__cc-iso" name="' . esc_attr( $name . '_cc' ) . '" value="' . esc_attr( $sel ) . '">';
			echo '<input class="imagint-form__input imagint-form__cc-number" type="tel" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" inputmode="tel" autocomplete="tel-national" data-error-focus' . $req . $ph . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<input type="hidden" class="imagint-form__cc-iso" name="' . esc_attr( $name ) . '" value="' . esc_attr( $sel ) . '">';
		}

		echo '<script type="application/json" class="imagint-form-countries-data">' . $list . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with HEX_TAG, built from the fixed country list.
		echo '</div>';
	}

	/** One field's input markup. */
	private function render_input( array $f, $uid, $describe ) {
		$id    = $uid . '-' . $f['id'];
		$name  = $f['name'];
		$req   = $f['required'] ? ' required aria-required="true"' : '';
		$ph    = '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
		$desc  = ' aria-describedby="' . esc_attr( $describe ) . '"';
		$value = ' value="' . esc_attr( $f['default'] ) . '"';

		// Length limits for text-like fields.
		$len = '';
		if ( $f['min_length'] > 0 ) {
			$len .= ' minlength="' . (int) $f['min_length'] . '"';
		}
		if ( $f['max_length'] > 0 ) {
			$len .= ' maxlength="' . (int) $f['max_length'] . '"';
		}

		switch ( $f['type'] ) {

			case 'textarea':
				echo '<textarea class="imagint-form__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) $f['rows'] . '"' . $len . $req . $ph . $desc . '>' . esc_textarea( $f['default'] ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;

			case 'select':
				echo '<span class="imagint-form__select"><select class="imagint-form__input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<option value="">' . esc_html( '' !== $f['placeholder'] ? $f['placeholder'] : __( '— Select —', 'elementor-addon' ) ) . '</option>';
				foreach ( $f['options'] as $opt ) {
					echo '<option value="' . esc_attr( $opt[1] ) . '">' . esc_html( $opt[0] ) . '</option>';
				}
				echo '</select></span>';
				break;

			case 'radio':
			case 'checkbox':
				$is_check = 'checkbox' === $f['type'];
				echo '<div class="imagint-form__options' . ( $f['inline'] ? ' imagint-form__options--inline' : '' ) . '">';
				foreach ( $f['options'] as $i => $opt ) {
					$oid = $id . '-' . $i;
					echo '<label class="imagint-form__option" for="' . esc_attr( $oid ) . '">';
					echo '<input type="' . esc_attr( $f['type'] ) . '" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $name . ( $is_check ? '[]' : '' ) ) . '" value="' . esc_attr( $opt[1] ) . '"' . ( ( ! $is_check && $f['required'] ) ? ' required' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
					echo '<span>' . esc_html( $opt[0] ) . '</span></label>';
				}
				echo '</div>';
				break;

			case 'rating':
				$max = (int) $f['stars'];
				echo '<div class="imagint-form__rating imagint-form__rating--' . esc_attr( $f['icon'] ) . '" data-max="' . (int) $max . '">';
				for ( $n = 1; $n <= $max; $n++ ) {
					$oid = $id . '-' . $n;
					/* translators: 1: the rating given, 2: the highest rating */
					$aria = sprintf( __( '%1$d of %2$d', 'elementor-addon' ), $n, $max );
					echo '<label class="imagint-form__star" for="' . esc_attr( $oid ) . '">';
					echo '<input class="imagint-form__star-input" type="radio" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $name ) . '" value="' . (int) $n . '" aria-label="' . esc_attr( $aria ) . '"' . ( $f['required'] ? ' required' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
					echo self::rating_icon( $f['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG markup.
					echo '</label>';
				}
				echo '</div>';
				break;

			case 'range':
				echo '<div class="imagint-form__range-wrap">';
				echo '<input class="imagint-form__range" type="range" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="' . esc_attr( $f['min'] ) . '" max="' . esc_attr( $f['max'] ) . '" step="' . esc_attr( $f['step'] ) . '"' . $value . ' data-unit="' . esc_attr( $f['unit'] ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<output class="imagint-form__range-out" for="' . esc_attr( $id ) . '">' . esc_html( $f['default'] . ( '' !== $f['unit'] ? ' ' . $f['unit'] : '' ) ) . '</output>';
				echo '</div>';
				echo '<div class="imagint-form__range-ends" aria-hidden="true"><span>' . esc_html( $f['min'] . ( '' !== $f['unit'] ? ' ' . $f['unit'] : '' ) ) . '</span><span>' . esc_html( $f['max'] . ( '' !== $f['unit'] ? ' ' . $f['unit'] : '' ) ) . '</span></div>';
				break;

			case 'time':
				$attrs = '';
				// A window that runs overnight (22:00 to 02:00) cannot be written as min / max; the script and the server check it.
				if ( ! ( '' !== $f['min'] && '' !== $f['max'] && strcmp( $f['min'], $f['max'] ) > 0 ) ) {
					$attrs .= '' !== $f['min'] ? ' min="' . esc_attr( $f['min'] ) . '"' : '';
					$attrs .= '' !== $f['max'] ? ' max="' . esc_attr( $f['max'] ) . '"' : '';
				}
				$attrs .= '' !== $f['step'] ? ' step="' . (int) $f['step'] . '"' : '';
				echo '<input class="imagint-form__input" type="time" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $value . $req . $attrs . ' data-min="' . esc_attr( $f['min'] ) . '" data-max="' . esc_attr( $f['max'] ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;

			case 'password':
				$eye = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3"/></svg>';
				$show = esc_attr__( 'Show password', 'elementor-addon' );
				$hide = esc_attr__( 'Hide password', 'elementor-addon' );
				echo '<div class="imagint-form__pw">';
				echo '<input class="imagint-form__input" type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" autocomplete="new-password" autocapitalize="off" spellcheck="false"' . $len . $req . $ph . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<button type="button" class="imagint-form__pw-toggle" aria-pressed="false" aria-label="' . $show . '" data-show="' . $show . '" data-hide="' . $hide . '">' . $eye . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div>';
				if ( $f['pw_confirm'] ) {
					echo '<div class="imagint-form__pw imagint-form__pw--confirm" data-msg-match="' . esc_attr__( 'The passwords do not match.', 'elementor-addon' ) . '">';
					echo '<input class="imagint-form__input" type="password" id="' . esc_attr( $id ) . '-confirm" name="' . esc_attr( $name . '_confirm' ) . '" autocomplete="new-password" autocapitalize="off" spellcheck="false" placeholder="' . esc_attr__( 'Repeat the password', 'elementor-addon' ) . '" aria-label="' . esc_attr__( 'Repeat the password', 'elementor-addon' ) . '"' . $req . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
					echo '<button type="button" class="imagint-form__pw-toggle" aria-pressed="false" aria-label="' . $show . '" data-show="' . $show . '" data-hide="' . $hide . '">' . $eye . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
					echo '</div>';
				}
				break;

			case 'signature':
				echo '<div class="imagint-form__sign" role="group" tabindex="-1" data-error-focus' . ( $f['required'] ? ' data-required="1"' : '' ) . ' data-height="' . (int) $f['sign_height'] . '" aria-label="' . esc_attr( $f['label'] ) . '"' . $desc . ' style="--imagint-sign-h:' . (int) $f['sign_height'] . 'px">'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<canvas class="imagint-form__sign-canvas" aria-label="' . esc_attr__( 'Signature pad: draw your signature with a mouse, finger or pen', 'elementor-addon' ) . '"></canvas>';
				echo '<span class="imagint-form__sign-hint" aria-hidden="true">' . esc_html__( 'Sign here', 'elementor-addon' ) . '</span>';
				echo '<button type="button" class="imagint-form__sign-clear" hidden>' . esc_html__( 'Clear', 'elementor-addon' ) . '</button>';
				echo '</div>';
				break;

			case 'image_choice':
				if ( empty( $f['options'] ) ) {
					if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
						echo '<div class="imagint-form-notice">' . esc_html__( 'Image choice: add pictures in the Pictures box of this field.', 'elementor-addon' ) . '</div>';
					}
					break;
				}
				$ctype = $f['choice_multi'] ? 'checkbox' : 'radio';
				echo '<div class="imagint-form__images imagint-form__images--c' . (int) $f['choice_cols'] . '" style="--imagint-img-cols:' . (int) $f['choice_cols'] . '">';
				foreach ( $f['options'] as $i => $opt ) {
					$oid = $id . '-' . $i;
					echo '<label class="imagint-form__image" for="' . esc_attr( $oid ) . '">';
					echo '<input class="imagint-form__image-input" type="' . esc_attr( $ctype ) . '" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $name . ( $f['choice_multi'] ? '[]' : '' ) ) . '" value="' . esc_attr( $opt[1] ) . '"' . ( ( ! $f['choice_multi'] && $f['required'] ) ? ' required' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
					echo '<span class="imagint-form__image-card">';
					echo '<img src="' . esc_url( $opt[2] ) . '" alt="' . ( $f['choice_text'] ? '' : esc_attr( $opt[0] ) ) . '" loading="lazy" decoding="async">';
					echo '<span class="imagint-form__image-check" aria-hidden="true"></span>';
					if ( $f['choice_text'] ) {
						echo '<span class="imagint-form__image-label">' . esc_html( $opt[0] ) . '</span>';
					}
					echo '</span></label>';
				}
				echo '</div>';
				break;

			case 'phone_country':
			case 'country':
				$this->render_country_picker( $f, $id, $name, $req, $ph, $desc );
				break;

			case 'file':
				$accept = empty( $f['file_exts'] ) ? '' : '.' . implode( ',.', $f['file_exts'] );
				$title  = $f['multiple'] ? __( 'Click to upload or drag and drop files', 'elementor-addon' ) : __( 'Click to upload or drag and drop', 'elementor-addon' );
				$hint   = sprintf(
					/* translators: 1: allowed file types, 2: size limit */
					__( '%1$s · max %2$s', 'elementor-addon' ),
					strtoupper( implode( ', ', $f['file_exts'] ) ),
					size_format( $f['file_max'] )
				);

				echo '<div class="imagint-form__dropzone" data-exts="' . esc_attr( implode( ',', $f['file_exts'] ) ) . '" data-max-bytes="' . (int) $f['file_max'] . '" data-max-files="' . ( $f['multiple'] ? (int) $f['max_files'] : 1 ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<input class="imagint-form__file" type="file" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name . ( $f['multiple'] ? '[]' : '' ) ) . '"' . ( $f['multiple'] ? ' multiple' : '' ) . ( '' !== $accept ? ' accept="' . esc_attr( $accept ) . '"' : '' ) . $req . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span class="imagint-form__dropzone-ui">';
				echo '<svg class="imagint-form__dropzone-icon" viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 16V4m0 0L8 8m4-4 4 4M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>';
				echo '<span class="imagint-form__dropzone-title">' . esc_html( $title ) . '</span>';
				echo '<span class="imagint-form__dropzone-hint">' . esc_html( $hint ) . '</span>';
				echo '</span></div>';
				echo '<ul class="imagint-form__filelist" aria-live="polite"></ul>';
				break;

			case 'acceptance':
				echo '<label class="imagint-form__option" for="' . esc_attr( $id ) . '">';
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . $req . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span>' . wp_kses_post( $f['text'] ) . '</span></label>';
				break;

			case 'date':
			case 'email':
			case 'tel':
			case 'url':
			case 'number':
			case 'text':
			default:
				$type = in_array( $f['type'], array( 'date', 'email', 'tel', 'url', 'number' ), true ) ? $f['type'] : 'text';
				$extra = $len;
				if ( '' !== $f['autocomplete'] ) {
					$extra .= ' autocomplete="' . esc_attr( $f['autocomplete'] ) . '"';
				}
				if ( 'email' === $type ) {
					$extra .= ' autocomplete="email"';
				} elseif ( 'tel' === $type ) {
					$extra .= ' autocomplete="tel" inputmode="tel"';
				} elseif ( 'number' === $type ) {
					$extra = ' step="any" inputmode="decimal"';
					if ( '' !== $f['min'] ) {
						$extra .= ' min="' . esc_attr( $f['min'] ) . '"';
					}
					if ( '' !== $f['max'] ) {
						$extra .= ' max="' . esc_attr( $f['max'] ) . '"';
					}
				}
				echo '<input class="imagint-form__input" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $value . $req . $ph . $extra . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
		}
	}

	/**
	 * Multi-step: the progress bar / numbered steps above the fields.
	 * form.js keeps it up to date; this is the state the page loads with.
	 */
	private function render_progress( array $steps, array $settings, $start ) {
		$type  = isset( $settings['ms_progress'] ) ? $settings['ms_progress'] : 'bar';
		$total = count( $steps );
		$count = isset( $settings['ms_count'] ) && 'yes' === $settings['ms_count'];
		$pct   = 'bar' === $type && isset( $settings['ms_percent'] ) && 'yes' === $settings['ms_percent'];

		if ( 'none' === $type && ! $count ) {
			return;
		}

		$format  = ! empty( $settings['ms_count_format'] ) ? $settings['ms_count_format'] : __( 'Step {current} of {total}', 'elementor-addon' );
		$current = $start + 1;
		$percent = (int) round( $current / $total * 100 );

		echo '<div class="imagint-form__progress imagint-form__progress--' . esc_attr( $type ) . '">';

		if ( $count || $pct ) {
			echo '<div class="imagint-form__progress-meta">';
			if ( $count ) {
				echo '<span class="imagint-form__progress-count" aria-live="polite">' . esc_html( str_replace( array( '{current}', '{total}' ), array( $current, $total ), $format ) ) . '</span>';
			}
			if ( $pct ) {
				echo '<span class="imagint-form__progress-percent">' . (int) $percent . '%</span>';
			}
			echo '</div>';
		}

		if ( 'bar' === $type ) {
			echo '<div class="imagint-form__progress-track" role="progressbar" aria-label="' . esc_attr__( 'Form progress', 'elementor-addon' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $percent . '"><div class="imagint-form__progress-fill" style="width:' . (int) $percent . '%"></div></div>';
		} elseif ( 'steps' === $type ) {
			echo '<ol class="imagint-form__stepper">';
			foreach ( $steps as $i => $s ) {
				/* translators: %d: step number */
				$label = '' !== $s['title'] ? $s['title'] : sprintf( __( 'Step %d', 'elementor-addon' ), $i + 1 );
				/* translators: 1: step number, 2: step title */
				$aria  = '' !== $s['title'] ? sprintf( __( 'Step %1$d: %2$s', 'elementor-addon' ), $i + 1, $s['title'] ) : $label;
				$cls   = 'imagint-form__stepper-item' . ( 0 === $i ? ' is-first' : '' ) . ( $i === $start ? ' is-active' : ( $i < $start ? ' is-done' : '' ) );

				echo '<li class="' . esc_attr( $cls ) . '" data-step="' . (int) $i . '">';
				echo '<button type="button" class="imagint-form__stepper-btn" data-goto="' . (int) $i . '" aria-label="' . esc_attr( $aria ) . '"' . ( $i === $start ? ' aria-current="step"' : '' ) . '>';
				echo '<span class="imagint-form__stepper-dot" aria-hidden="true"><span class="imagint-form__stepper-num">' . (int) ( $i + 1 ) . '</span></span>';
				echo '<span class="imagint-form__stepper-label" aria-hidden="true">' . esc_html( $label ) . '</span>';
				echo '</button></li>';
			}
			echo '</ol>';
		}

		echo '</div>';
	}

	/**
	 * Multi-step: opens one step (its wrapper, its heading and its fields grid).
	 * The caller closes the grid and the wrapper with two </div>.
	 */
	private function render_step_open( array $step, $i, $total, $start, $show_head ) {
		/* translators: 1: current step, 2: number of steps */
		$name = '' !== $step['title'] ? $step['title'] : sprintf( __( 'Step %1$d of %2$d', 'elementor-addon' ), $i + 1, $total );

		echo '<div class="imagint-form__step' . ( $i === $start ? ' is-active' : '' ) . '" data-step="' . (int) $i . '" role="group" tabindex="-1" aria-label="' . esc_attr( $name ) . '"' . ( $i === $start ? '' : ' hidden' ) . '>';

		if ( $show_head && ( '' !== $step['title'] || '' !== $step['desc'] ) ) {
			echo '<div class="imagint-form__step-head">';
			if ( '' !== $step['title'] ) {
				echo '<div class="imagint-form__step-title">' . esc_html( $step['title'] ) . '</div>';
			}
			if ( '' !== $step['desc'] ) {
				echo '<div class="imagint-form__step-desc">' . $step['desc'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized with wp_kses in Imagint_Form_Handler::step_layout().
			}
			echo '</div>';
		}

		echo '<div class="imagint-form__fields">';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$fields   = Imagint_Form_Handler::normalize_fields( isset( $settings['fields'] ) ? $settings['fields'] : array() );
		$is_edit  = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( empty( $fields ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-form-notice">' . esc_html__( 'Form: add at least one field in the widget settings.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		// The page or template that holds this widget (the handler reads the form's rules from it).
		$doc     = \Elementor\Plugin::$instance->documents->get_current();
		$post_id = $doc ? (int) $doc->get_main_id() : (int) get_the_ID();

		// Conditional logic: which fields start hidden (the script keeps it up to date from then on).
		// In the editor everything stays visible so each field can be edited.
		$initial = array();
		if ( ! $is_edit ) {
			$start = array();
			foreach ( $fields as $f ) {
				$start[ $f['name'] ] = '' !== $f['default'] ? array( $f['default'] ) : array();
			}
			$initial = Imagint_Form_Handler::field_visibility( $fields, $start );
		}

		$uid         = 'imagint-form-' . $this->get_id();
		$show_labels = 'yes' === $settings['show_labels'];
		$show_mark   = $show_labels && 'yes' === $settings['required_mark'];

		$captcha    = ( isset( $settings['captcha'] ) && Imagint_Form_Captcha::is_provider( $settings['captcha'] ) ) ? $settings['captcha'] : '';
		$captcha_ok = '' !== $captcha && Imagint_Form_Captcha::is_configured( $captcha );

		$this->add_render_attribute(
			'form',
			array(
				'class'                => 'imagint-form',
				'method'               => 'post',
				'action'               => '#',
				'data-ajax-url'        => admin_url( 'admin-ajax.php' ),
				'data-post-id'         => $post_id,
				'data-widget-id'       => $this->get_id(),
				'data-ts'              => time(),
				'data-loading-text'    => $settings['button_loading_text'],
				'data-msg-error'       => ! empty( $settings['error_message'] ) ? $settings['error_message'] : __( 'Sorry, your message could not be sent. Please try again later.', 'elementor-addon' ),
				'data-msg-required'    => ! empty( $settings['required_message'] ) ? $settings['required_message'] : __( 'This field is required.', 'elementor-addon' ),
				'data-form-name'       => ! empty( $settings['form_name'] ) ? $settings['form_name'] : '',
				'data-msg-invalid'     => ! empty( $settings['invalid_message'] ) ? $settings['invalid_message'] : __( 'Please check this field.', 'elementor-addon' ),
				'data-msg-fix'         => __( 'Please correct the highlighted fields.', 'elementor-addon' ),
				'data-msg-file-type'   => __( 'This file type is not allowed. Allowed: %s.', 'elementor-addon' ),
				'data-msg-file-size'   => __( 'This file is too large. The limit is %s.', 'elementor-addon' ),
				/* translators: %s: maximum number of files */
				'data-msg-file-count'  => __( 'You can upload up to %s files.', 'elementor-addon' ),
				/* translators: %s: file name */
				'data-msg-file-remove' => __( 'Remove %s', 'elementor-addon' ),
				'data-msg-editor'      => __( 'Submitting is turned off inside the editor. Preview the page to test the form.', 'elementor-addon' ),
			)
		);

		if ( $captcha_ok ) {
			$this->add_render_attribute(
				'form',
				array(
					'data-captcha'        => $captcha,
					'data-captcha-key'    => Imagint_Form_Captcha::key( $captcha, 'site' ),
					'data-captcha-action' => 'imagint_form',
					'data-msg-captcha'    => ! empty( $settings['captcha_message'] ) ? $settings['captcha_message'] : __( 'Please confirm that you are not a robot and try again.', 'elementor-addon' ),
				)
			);
		}

		// Multi-step: needs the switch on and at least two steps that have fields.
		$layout = ( isset( $settings['ms_enable'] ) && 'yes' === $settings['ms_enable'] ) ? Imagint_Form_Handler::step_layout( isset( $settings['fields'] ) ? $settings['fields'] : array() ) : null;
		$multi  = $layout && count( $layout['steps'] ) > 1;
		$total  = $multi ? count( $layout['steps'] ) : 0;
		$start  = 0;

		if ( $multi ) {
			if ( $is_edit && ! empty( $settings['ms_preview_step'] ) ) {
				$start = max( 0, min( $total - 1, (int) $settings['ms_preview_step'] - 1 ) );
			}
			$this->add_render_attribute(
				'form',
				array(
					'class'               => 'imagint-form--multistep',
					'data-multistep'      => '1',
					'data-ms-steps'       => $total,
					'data-ms-start'       => $start,
					'data-ms-animation'   => ( isset( $settings['ms_animation'] ) && in_array( $settings['ms_animation'], array( 'slide', 'fade', 'none' ), true ) ) ? $settings['ms_animation'] : 'slide',
					'data-ms-scroll'      => ( isset( $settings['ms_scroll'] ) && 'yes' !== $settings['ms_scroll'] ) ? 'no' : 'yes',
					'data-ms-count-format' => ! empty( $settings['ms_count_format'] ) ? $settings['ms_count_format'] : __( 'Step {current} of {total}', 'elementor-addon' ),
				)
			);
		}

		echo '<div class="imagint-form-wrap">';
		if ( $is_edit && '' !== $captcha && ! $captcha_ok ) {
			echo '<div class="imagint-form-notice">' . esc_html( sprintf( /* translators: %s: captcha name, e.g. Cloudflare Turnstile */ __( '%s is turned on but its keys are missing, so it is not shown. Add them in Imagint Addons > Settings.', 'elementor-addon' ), Imagint_Form_Captcha::label( $captcha ) ) ) . '</div>';
		}
		echo '<form ' . $this->get_render_attribute_string( 'form' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( $multi ) {
			$this->render_progress( $layout['steps'], $settings, $start );
		} else {
			echo '<div class="imagint-form__fields">';
		}

		$cur_step  = -1;
		$show_head = ! isset( $settings['ms_show_head'] ) || 'yes' === $settings['ms_show_head'];

		foreach ( $fields as $f ) {
			if ( 'hidden' === $f['type'] ) {
				continue;
			}

			// Multi-step: start a new step wrapper when this field belongs to the next one.
			if ( $multi ) {
				$si = isset( $layout['of'][ $f['id'] ] ) ? (int) $layout['of'][ $f['id'] ] : max( 0, $cur_step );
				if ( $si !== $cur_step ) {
					if ( $cur_step >= 0 ) {
						echo '</div></div>'; // fields grid + step.
					}
					$this->render_step_open( $layout['steps'][ $si ], $si, $total, $start, $show_head );
					$cur_step = $si;
				}
			}

			$fid      = $uid . '-' . $f['id'];
			$err_id   = $fid . '-error';
			$help_id  = $fid . '-help';
			$describe = ( '' !== $f['help'] ) ? $err_id . ' ' . $help_id : $err_id;
			$help     = ( '' !== $f['help'] ) ? '<div class="imagint-form__help" id="' . esc_attr( $help_id ) . '">' . $f['help'] . '</div>' : '';
			$grouped  = in_array( $f['type'], array( 'radio', 'checkbox', 'rating', 'image_choice' ), true );
			$is_accept = 'acceptance' === $f['type'];

			$class = 'imagint-form__field imagint-form__field--' . $f['type'] . ' imagint-form__w-' . $f['width'];

			// Conditional logic: the rules travel with the field; the script reads them.
			$logic_attr = '';
			if ( ! empty( $f['logic'] ) ) {
				$class     .= ' imagint-form__field--conditional';
				$rules_json = array();
				foreach ( $f['logic']['rules'] as $r ) {
					$rules_json[] = array( $r['field'], $r['op'], $r['value'] );
				}
				$logic_attr = ' data-logic="' . esc_attr(
					wp_json_encode(
						array(
							'a' => $f['logic']['action'],
							'm' => $f['logic']['match'],
							'r' => $rules_json,
						)
					)
				) . '"';
				if ( $is_edit ) {
					$logic_attr .= ' data-logic-label="' . esc_attr__( 'Conditional', 'elementor-addon' ) . '"';
				} elseif ( isset( $initial[ $f['name'] ] ) && ! $initial[ $f['name'] ] ) {
					$class .= ' is-cond-hidden';
				}
			}

			echo '<div class="' . esc_attr( $class ) . '" data-field="' . esc_attr( $f['name'] ) . '"' . $logic_attr . ( $grouped && $f['required'] ? ' data-group-required="1"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $logic_attr is built from escaped parts.

			$mark = ( $show_mark && $f['required'] ) ? ' <span class="imagint-form__req" aria-hidden="true">*</span>' : '';

			if ( $grouped ) {
				echo '<fieldset class="imagint-form__group" aria-describedby="' . esc_attr( $describe ) . '">';
				echo '<legend class="imagint-form__legend' . ( $show_labels ? '' : ' imagint-form__sr' ) . '">' . esc_html( $f['label'] ) . $mark . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput
				$this->render_input( $f, $uid, $describe );
				echo $help; // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized with wp_kses in normalize_fields().
				echo '</fieldset>';
			} else {
				if ( ! $is_accept ) {
					echo '<label class="imagint-form__label' . ( $show_labels ? '' : ' imagint-form__sr' ) . '" for="' . esc_attr( $fid ) . '">' . esc_html( $f['label'] ) . $mark . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				$this->render_input( $f, $uid, $describe );
				echo $help; // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized with wp_kses in normalize_fields().
			}

			echo '<div class="imagint-form__error" id="' . esc_attr( $err_id ) . '" role="alert" hidden></div>';
			echo '</div>';
		}

		// Captcha box: reCAPTCHA v2, Turnstile and hCaptcha draw one (reCAPTCHA v3 is invisible and needs none).
		if ( $captcha_ok && Imagint_Form_Captcha::has_box( $captcha ) ) {
			if ( 'turnstile' === $captcha ) {
				$box_theme = isset( $settings['captcha_theme_ts'] ) && in_array( $settings['captcha_theme_ts'], array( 'auto', 'light', 'dark' ), true ) ? $settings['captcha_theme_ts'] : 'auto';
				$box_size  = isset( $settings['captcha_size_ts'] ) && in_array( $settings['captcha_size_ts'], array( 'normal', 'flexible', 'compact' ), true ) ? $settings['captcha_size_ts'] : 'normal';
			} else {
				$box_theme = ( isset( $settings['captcha_theme'] ) && 'dark' === $settings['captcha_theme'] ) ? 'dark' : 'light';
				$box_size  = ( isset( $settings['captcha_size'] ) && 'compact' === $settings['captcha_size'] ) ? 'compact' : 'normal';
			}

			echo '<div class="imagint-form__field imagint-form__field--captcha imagint-form__w-100" data-field="captcha">';
			if ( $is_edit ) {
				echo '<div class="imagint-form-notice">' . esc_html( sprintf( /* translators: %s: captcha name */ __( '%s appears here on the live page.', 'elementor-addon' ), Imagint_Form_Captcha::label( $captcha ) ) ) . '</div>';
			} else {
				echo '<div class="imagint-form__captcha" data-theme="' . esc_attr( $box_theme ) . '" data-size="' . esc_attr( $box_size ) . '"></div>';
			}
			echo '<div class="imagint-form__error" id="' . esc_attr( $uid . '-captcha-error' ) . '" role="alert" hidden></div>';
			echo '</div>';
		}

		echo '</div>'; // fields.
		if ( $multi && $cur_step >= 0 ) {
			echo '</div>'; // last step.
		}

		// Hidden fields (their values are set again on the server, so they can't be tampered with).
		foreach ( $fields as $f ) {
			if ( 'hidden' === $f['type'] ) {
				echo '<input type="hidden" name="' . esc_attr( $f['name'] ) . '" value="' . esc_attr( $f['default'] ) . '">';
			}
		}

		// Honeypot: invisible to people, tempting to bots.
		echo '<div class="imagint-form__hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'elementor-addon' ) . '<input type="text" name="imagint_hp" value="" tabindex="-1" autocomplete="off"></label></div>';

		$icon_html = '';
		if ( ! empty( $settings['button_icon']['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $settings['button_icon'], array( 'aria-hidden' => 'true' ) );
			$icon_html = '<span class="imagint-form__submit-icon">' . ob_get_clean() . '</span>';
		}
		$icon_after = ( isset( $settings['button_icon_position'] ) && 'after' === $settings['button_icon_position'] );

		$on_last = ( ! $multi || $start === $total - 1 );

		echo '<div class="imagint-form__actions">';
		if ( $multi ) {
			if ( ! isset( $settings['ms_prev_show'] ) || 'yes' === $settings['ms_prev_show'] ) {
				echo '<button type="button" class="imagint-form__submit imagint-form__prev"' . ( $start > 0 ? '' : ' hidden' ) . '><span class="imagint-form__submit-text">' . esc_html( ! empty( $settings['ms_prev_text'] ) ? $settings['ms_prev_text'] : __( 'Back', 'elementor-addon' ) ) . '</span></button>';
			}
			echo '<button type="button" class="imagint-form__submit imagint-form__next"' . ( $on_last ? ' hidden' : '' ) . '><span class="imagint-form__submit-text">' . esc_html( ! empty( $settings['ms_next_text'] ) ? $settings['ms_next_text'] : __( 'Next', 'elementor-addon' ) ) . '</span></button>';
		}
		echo '<button type="submit" class="imagint-form__submit"' . ( $on_last ? '' : ' hidden' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo ( $icon_html && ! $icon_after ) ? $icon_html : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- core icon markup.
		echo '<span class="imagint-form__submit-text">' . esc_html( $settings['button_text'] ) . '</span>';
		echo ( $icon_html && $icon_after ) ? $icon_html : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- core icon markup.
		echo '</button>';
		echo '</div>';

		echo '<div class="imagint-form__message" role="status" aria-live="polite" hidden></div>';

		echo '</form>';
		echo '</div>';
	}
}
