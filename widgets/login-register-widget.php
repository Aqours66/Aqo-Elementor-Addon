<?php
/**
 * Login / Register Widget
 *
 * AJAX sign in, sign up and lost password, without the WooCommerce My Account
 * page. Server side: includes/class-auth.php.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Login_Register_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_login_register';
	}

	public function get_title() {
		return __( 'Login / Register', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-lock-user';
	}

	public function get_keywords() {
		return array( 'login', 'register', 'sign in', 'sign up', 'google', 'facebook', 'social', 'account', 'password', 'ajax' );
	}

	public function get_style_depends(): array {
		return array( 'login-register-style' );
	}

	public function get_script_depends(): array {
		return array( 'login-register-script' );
	}

	/** The output depends on who is looking, so Elementor must not cache it. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	private function text( $id, $label, $default, array $extra = array() ) {
		$this->add_control( $id, array_merge( array( 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default ), $extra ) );
	}

	private function toggle( $id, $label, $default = 'yes', array $extra = array() ) {
		$this->add_control( $id, array_merge( array( 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => $default ), $extra ) );
	}

	private function colour( $id, $label, $var ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-auth' => $var . ': {{VALUE}};' ),
			)
		);
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_auth', array( 'label' => __( 'Forms', 'elementor-addon' ) ) );
		$this->toggle( 'show_register', __( 'Registration', 'elementor-addon' ), 'yes', array( 'description' => __( 'Also needs "Anyone can register" (Settings > General) or account registration in WooCommerce.', 'elementor-addon' ) ) );
		$this->add_control(
			'default_tab',
			array(
				'label'     => __( 'Open On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'login',
				'options'   => array(
					'login'    => __( 'Sign in', 'elementor-addon' ),
					'register' => __( 'Register', 'elementor-addon' ),
				),
				'condition' => array( 'show_register' => 'yes' ),
			)
		);
		$this->toggle( 'show_name', __( 'Name Field', 'elementor-addon' ), 'yes', array( 'condition' => array( 'show_register' => 'yes' ) ) );
		$this->toggle( 'ask_password', __( 'Let Them Choose A Password', 'elementor-addon' ), 'yes', array( 'description' => __( 'Off: they get an email with a link to set one.', 'elementor-addon' ), 'condition' => array( 'show_register' => 'yes' ) ) );
		$this->toggle( 'show_remember', __( 'Remember Me', 'elementor-addon' ) );
		$this->toggle( 'show_lost', __( 'Lost Password', 'elementor-addon' ) );
		$this->add_control(
			'redirect',
			array(
				'label'       => __( 'Go To Afterwards', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'description' => __( 'A page on this site. Empty: reload the current page.', 'elementor-addon' ),
			)
		);
		$this->toggle( 'show_logged_in', __( 'Show A Message When Signed In', 'elementor-addon' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_social', array( 'label' => __( 'Social Login', 'elementor-addon' ) ) );
		$this->toggle( 'show_social', __( 'Social Buttons', 'elementor-addon' ), 'yes', array( 'description' => __( 'Needs keys in Imagint Addons > Settings > Forms.', 'elementor-addon' ) ) );
		$on = array( 'condition' => array( 'show_social' => 'yes' ) );
		$this->text( 'social_divider', __( 'Divider Text', 'elementor-addon' ), __( 'or', 'elementor-addon' ), $on );
		foreach ( array( 'google' => 'Google', 'facebook' => 'Facebook' ) as $provider => $name ) {
			/* translators: %s: Google or Facebook */
			$this->text( $provider . '_text', sprintf( __( '%s Button', 'elementor-addon' ), $name ), sprintf( __( 'Continue with %s', 'elementor-addon' ), $name ), $on );
			/* translators: %s: Google or Facebook */
			$this->add_control( $provider . '_logo', array_merge( array( 'label' => sprintf( __( '%s Logo', 'elementor-addon' ), $name ), 'type' => Controls_Manager::MEDIA ), $on ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_text', array( 'label' => __( 'Text', 'elementor-addon' ) ) );
		$this->text( 'login_label', __( 'Sign In Tab', 'elementor-addon' ), __( 'Sign in', 'elementor-addon' ) );
		$this->text( 'register_label', __( 'Register Tab', 'elementor-addon' ), __( 'Create account', 'elementor-addon' ) );
		$this->text( 'login_button', __( 'Sign In Button', 'elementor-addon' ), __( 'Sign in', 'elementor-addon' ) );
		$this->text( 'register_button', __( 'Register Button', 'elementor-addon' ), __( 'Create account', 'elementor-addon' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', array( 'label' => __( 'Form', 'elementor-addon' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->colour( 'accent', __( 'Accent Colour', 'elementor-addon' ), '--ia-accent' );
		$this->colour( 'button_text', __( 'Button Text Colour', 'elementor-addon' ), '--ia-button-text' );
		$this->colour( 'text_colour', __( 'Text Colour', 'elementor-addon' ), '--ia-text' );
		$this->colour( 'field_bg', __( 'Field Background', 'elementor-addon' ), '--ia-field-bg' );
		$this->colour( 'field_border', __( 'Field Border', 'elementor-addon' ), '--ia-border' );
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-auth' => '--ia-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Fields', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-auth' => '--ia-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'typography', 'selector' => '{{WRAPPER}} .imagint-auth, {{WRAPPER}} .imagint-auth input, {{WRAPPER}} .imagint-auth button' ) );
		$this->end_controls_section();
	}

	private function field( $form, $name, $label, $type, $autocomplete, $required = true ) {
		$id = 'imagint-auth-' . $this->get_id() . '-' . $form . '-' . $name;
		printf(
			'<p class="imagint-auth__field"><label for="%1$s">%2$s</label><input type="%3$s" id="%1$s" name="%4$s" autocomplete="%5$s"%6$s></p>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $autocomplete ),
			$required ? ' required' : ''
		);
	}

	private function open_form( $mode, $hidden, $redirect ) {
		printf(
			'<form class="imagint-auth__form" method="post" data-mode="%s"%s>',
			esc_attr( $mode ),
			$hidden ? ' hidden' : ''
		);
		printf( '<input type="hidden" name="mode" value="%s"><input type="hidden" name="redirect" value="%s">', esc_attr( $mode ), esc_url( $redirect ) );
		echo '<input type="text" name="imagint_hp" class="imagint-auth__hp" tabindex="-1" autocomplete="off" aria-hidden="true">';
	}

	private function close_form( $button ) {
		printf( '<button type="submit" class="imagint-auth__submit">%s</button></form>', esc_html( $button ) );
	}

	private function social( array $s, $redirect, $editing ) {
		if ( 'yes' !== ( isset( $s['show_social'] ) ? $s['show_social'] : 'yes' ) || ! class_exists( 'Imagint_Social_Login' ) ) {
			return;
		}
		$providers = Imagint_Social_Login::available();
		if ( ! $providers ) {
			if ( $editing ) {
				printf( '<p>%s</p>', esc_html__( 'Editor note: add Google or Facebook keys in Imagint Addons > Settings > Forms to show the social buttons.', 'elementor-addon' ) );
			}
			return;
		}
		echo '<div class="imagint-auth__social">';
		if ( ! empty( $s['social_divider'] ) ) {
			printf( '<p class="imagint-auth__divider"><span>%s</span></p>', esc_html( $s['social_divider'] ) );
		}
		foreach ( $providers as $provider => $name ) {
			/* translators: %s: Google or Facebook */
			$label = ! empty( $s[ $provider . '_text' ] ) ? $s[ $provider . '_text' ] : sprintf( __( 'Continue with %s', 'elementor-addon' ), $name );
			$logo  = ! empty( $s[ $provider . '_logo' ]['url'] ) ? sprintf( '<img src="%s" alt="" width="20" height="20">', esc_url( $s[ $provider . '_logo' ]['url'] ) ) : '';
			printf(
				'<a class="imagint-auth__provider imagint-auth__provider--%1$s" href="%2$s" rel="nofollow">%3$s<span>%4$s</span></a>',
				esc_attr( $provider ),
				esc_url( Imagint_Social_Login::start_url( $provider, $redirect ) ),
				$logo, // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
				esc_html( $label )
			);
		}
		echo '</div>';
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( is_user_logged_in() && ! $editing ) {
			if ( 'yes' === $s['show_logged_in'] ) {
				printf(
					'<div class="imagint-auth"><p>%s <a href="%s">%s</a></p></div>',
					/* translators: %s: the visitor's name */
					esc_html( sprintf( __( 'You are signed in as %s.', 'elementor-addon' ), wp_get_current_user()->display_name ) ),
					esc_url( wp_logout_url( get_permalink() ? get_permalink() : home_url( '/' ) ) ),
					esc_html__( 'Sign out', 'elementor-addon' )
				);
			}
			return;
		}

		$register = 'yes' === $s['show_register'] && class_exists( 'Imagint_Auth' ) && Imagint_Auth::can_register();
		$first    = $register && 'register' === $s['default_tab'] ? 'register' : 'login';
		$redirect = ! empty( $s['redirect']['url'] ) ? $s['redirect']['url'] : '';

		// Coming back from Google / Facebook without being signed in.
		$notice = '';
		if ( class_exists( 'Imagint_Social_Login' ) && isset( $_GET['imagint_social'], $_GET['imagint_provider'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$notice = Imagint_Social_Login::message( sanitize_key( wp_unslash( $_GET['imagint_social'] ) ), sanitize_key( wp_unslash( $_GET['imagint_provider'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( '' !== $notice ) {
			$first = 'login';
		}

		printf(
			'<div class="imagint-auth" data-ajax="%s" data-fallback="%s"%s>',
			esc_url( admin_url( 'admin-ajax.php', 'relative' ) ),
			esc_url( wp_login_url() ),
			$editing ? ' data-preview="1"' : ''
		);

		if ( $register ) {
			echo '<div class="imagint-auth__tabs">';
			foreach ( array( 'login' => $s['login_label'], 'register' => $s['register_label'] ) as $mode => $label ) {
				printf( '<button type="button" class="imagint-auth__tab" data-show="%s" aria-pressed="%s">%s</button>', esc_attr( $mode ), $mode === $first ? 'true' : 'false', esc_html( $label ) );
			}
			echo '</div>';
		}

		$this->open_form( 'login', 'login' !== $first, $redirect );
		$this->field( 'login', 'log', __( 'Username or email', 'elementor-addon' ), 'text', 'username' );
		$this->field( 'login', 'pwd', __( 'Password', 'elementor-addon' ), 'password', 'current-password' );
		if ( 'yes' === $s['show_remember'] || 'yes' === $s['show_lost'] ) {
			echo '<div class="imagint-auth__row">';
			if ( 'yes' === $s['show_remember'] ) {
				printf( '<label class="imagint-auth__check"><input type="checkbox" name="remember" value="1"> %s</label>', esc_html__( 'Remember me', 'elementor-addon' ) );
			}
			if ( 'yes' === $s['show_lost'] ) {
				printf( '<button type="button" class="imagint-auth__link" data-show="lost">%s</button>', esc_html__( 'Forgot password?', 'elementor-addon' ) );
			}
			echo '</div>';
		}
		$this->close_form( $s['login_button'] );

		if ( $register ) {
			$this->open_form( 'register', 'register' !== $first, $redirect );
			if ( 'yes' === $s['show_name'] ) {
				$this->field( 'register', 'name', __( 'Name', 'elementor-addon' ), 'text', 'name', false );
			}
			$this->field( 'register', 'email', __( 'Email', 'elementor-addon' ), 'email', 'email' );
			if ( 'yes' === $s['ask_password'] ) {
				$this->field( 'register', 'pwd', __( 'Password (8 characters or more)', 'elementor-addon' ), 'password', 'new-password' );
			}
			$this->close_form( $s['register_button'] );
		}

		if ( 'yes' === $s['show_lost'] ) {
			$this->open_form( 'lost', true, $redirect );
			$this->field( 'lost', 'log', __( 'Username or email', 'elementor-addon' ), 'text', 'username' );
			printf( '<div class="imagint-auth__row"><button type="button" class="imagint-auth__link" data-show="login">%s</button></div>', esc_html__( 'Back to sign in', 'elementor-addon' ) );
			$this->close_form( __( 'Send reset link', 'elementor-addon' ) );
		}

		$this->social( $s, $redirect, $editing );

		printf( '<p class="imagint-auth__message%s" role="status" aria-live="polite">%s</p>', '' !== $notice ? ' is-error' : '', esc_html( $notice ) );
		if ( $editing && 'yes' === $s['show_register'] && ! $register ) {
			printf( '<p>%s</p>', esc_html__( 'Editor note: registration is switched off in your site settings, so the Register tab is hidden.', 'elementor-addon' ) );
		}
		echo '</div>';
	}
}
