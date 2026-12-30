<?php
/**
 * My Account menu editor
 *
 * Imagint Addons > WooCommerce > "My Account menu": change the tabs of the WooCommerce My Account menu
 * without code.
 *
 *  - reorder the tabs, rename them, hide them, give them an icon;
 *  - add your own tabs: either a page of content (shortcodes, HTML and blocks all work, so an Elementor
 *    template shortcode, a form, a wishlist or a rewards shortcode can sit inside) or a plain link.
 *
 * It works on the normal WooCommerce account menu (the filters WooCommerce itself offers), so it also
 * works for plugins that add their own tabs: those show up in the list and can be moved or hidden too.
 *
 * Storage: option imagint_account_menu, a list of rows in menu order:
 *   key, label ('' = the WooCommerce / plugin name), icon ('' = default), enabled, custom, type
 *   (content|link), content, url.
 * A site that never saved the screen has no option and nothing changes.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Account_Menu {

	/** Option holding the rows. */
	const OPTION = 'imagint_account_menu';

	/** Flag: the rewrite rules must be rebuilt (a tab with its own address was added or removed). */
	const FLUSH = 'imagint_account_menu_flush';

	/** Icon value meaning "an image the owner uploaded" (the attachment ID is stored in icon_id). */
	const ICON_CUSTOM = 'custom';

	/** Nonce action of the form. */
	const NONCE = 'imagint_account_menu_save';

	/** True while the original WooCommerce list is asked for (the editor shows it unchanged). */
	private static $bypass = false;

	/** @var array|null Cleaned rows, read once. */
	private static $config = null;

	public static function init() {
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_items' ), 999 );
		add_filter( 'woocommerce_account_menu_item_classes', array( __CLASS__, 'item_classes' ), 10, 2 );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'endpoint_url' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'register_content' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'print_icon_css' ), 30 );

		if ( is_admin() ) {
			add_action( 'admin_post_imagint_account_menu_save', array( __CLASS__, 'handle_save' ) );
		}
	}

	/* ------------------------------------------------------------
	 * Data
	 * ---------------------------------------------------------- */

	/** The icons a tab can use (the drawings are in assets/woo-page/woo-page.css). name => label */
	public static function icons() {
		return array(
			'heart'    => __( 'Heart', 'elementor-addon' ),
			'star'     => __( 'Star', 'elementor-addon' ),
			'gift'     => __( 'Gift', 'elementor-addon' ),
			'bell'     => __( 'Bell', 'elementor-addon' ),
			'file'     => __( 'Document', 'elementor-addon' ),
			'help'     => __( 'Help', 'elementor-addon' ),
			'tag'      => __( 'Tag', 'elementor-addon' ),
			'truck'    => __( 'Delivery', 'elementor-addon' ),
			'shield'   => __( 'Shield', 'elementor-addon' ),
			'chat'     => __( 'Chat', 'elementor-addon' ),
			'settings' => __( 'Settings', 'elementor-addon' ),
			'link'     => __( 'Link', 'elementor-addon' ),
		);
	}

	/** Image types an uploaded icon may have (they are drawn as a one-colour mask, so they need transparency). */
	private static function icon_mimes() {
		return array( 'image/svg+xml', 'image/png', 'image/webp', 'image/gif' );
	}

	/**
	 * The address of an uploaded icon, '' when the attachment is gone or is not an allowed image.
	 *
	 * @param int $id Attachment ID.
	 * @return string
	 */
	public static function icon_url( $id ) {
		$id = absint( $id );
		if ( ! $id || 'attachment' !== get_post_type( $id ) || ! in_array( get_post_mime_type( $id ), self::icon_mimes(), true ) ) {
			return '';
		}
		$url = wp_get_attachment_url( $id );
		return $url ? (string) $url : '';
	}

	/** Addresses a custom tab may not use (WooCommerce's own and common WordPress ones). */
	private static function reserved() {
		return array(
			'dashboard',
			'orders',
			'downloads',
			'edit-address',
			'edit-account',
			'customer-logout',
			'payment-methods',
			'view-order',
			'add-payment-method',
			'delete-payment-method',
			'set-default-payment-method',
			'lost-password',
			'order-pay',
			'order-received',
			'page',
			'pagename',
			'name',
			'post',
			'attachment',
			'category',
			'tag',
			'author',
			's',
			'p',
			'feed',
			'embed',
			'search',
			'year',
			'month',
			'day',
			'order',
			'orderby',
			'paged',
			'preview',
			'cat',
			'comments',
			'static',
			'type',
		);
	}

	/** The saved rows, cleaned. */
	public static function config() {
		if ( null === self::$config ) {
			self::$config = array();
			$saved        = get_option( self::OPTION, array() );
			if ( is_array( $saved ) ) {
				foreach ( $saved as $row ) {
					$row = self::clean_row( $row );
					if ( $row ) {
						self::$config[] = $row;
					}
				}
			}
		}
		return self::$config;
	}

	private static function clean_row( $row ) {
		if ( ! is_array( $row ) || empty( $row['key'] ) ) {
			return null;
		}
		$icons = self::icons();
		$key   = sanitize_key( $row['key'] );
		if ( '' === $key ) {
			return null;
		}
		$icon_id = isset( $row['icon_id'] ) ? absint( $row['icon_id'] ) : 0;
		$icon    = ( isset( $row['icon'] ) && isset( $icons[ $row['icon'] ] ) ) ? $row['icon'] : '';
		if ( isset( $row['icon'] ) && self::ICON_CUSTOM === $row['icon'] && $icon_id ) {
			$icon = self::ICON_CUSTOM;
		}
		return array(
			'key'     => $key,
			'label'   => isset( $row['label'] ) ? (string) $row['label'] : '',
			'icon'    => $icon,
			'icon_id' => $icon_id,
			'enabled' => ! isset( $row['enabled'] ) || (bool) $row['enabled'],
			'custom'  => ! empty( $row['custom'] ),
			'type'    => ( isset( $row['type'] ) && 'link' === $row['type'] ) ? 'link' : 'content',
			'content' => isset( $row['content'] ) ? (string) $row['content'] : '',
			'url'     => isset( $row['url'] ) ? (string) $row['url'] : '',
		);
	}

	/**
	 * The saved rows laid over the list WooCommerce (and other plugins) built.
	 *
	 * @param array $items key => label as WooCommerce lists them.
	 * @return array rows in menu order, each with the keys of config() plus 'default' (the original name).
	 */
	public static function merge( array $items ) {
		$rows = array();
		$seen = array();

		foreach ( self::config() as $cfg ) {
			$key = $cfg['key'];
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			if ( $cfg['custom'] ) {
				if ( isset( $items[ $key ] ) ) {
					continue; // A plugin took this address since.
				}
				$cfg['default'] = '';
				$rows[]         = $cfg;
				$seen[ $key ]   = true;
				continue;
			}
			if ( ! isset( $items[ $key ] ) ) {
				continue; // A plugin that is gone.
			}
			$cfg['default'] = (string) $items[ $key ];
			$cfg['label']   = '' !== trim( $cfg['label'] ) ? $cfg['label'] : $cfg['default'];
			$rows[]         = $cfg;
			$seen[ $key ]   = true;
		}

		// Tabs the saved list does not know (a plugin added one later) go before the log out link.
		$extra = array();
		foreach ( $items as $key => $label ) {
			if ( ! isset( $seen[ $key ] ) ) {
				$extra[] = array(
					'key'     => (string) $key,
					'label'   => (string) $label,
					'default' => (string) $label,
					'icon'    => '',
					'icon_id' => 0,
					'enabled' => true,
					'custom'  => false,
					'type'    => 'content',
					'content' => '',
					'url'     => '',
				);
			}
		}
		if ( $extra ) {
			$at = count( $rows );
			foreach ( $rows as $i => $row ) {
				if ( 'customer-logout' === $row['key'] ) {
					$at = $i;
					break;
				}
			}
			array_splice( $rows, $at, 0, $extra );
		}

		return $rows;
	}

	/** The rows for the editor: always built from the original WooCommerce list. */
	public static function rows() {
		self::$bypass = true;
		$items        = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : array();
		self::$bypass = false;
		return self::merge( is_array( $items ) ? $items : array() );
	}

	/** True once the screen has been saved (the menu then follows it). */
	public static function is_customised() {
		return (bool) self::config();
	}

	/* ------------------------------------------------------------
	 * Front end
	 * ---------------------------------------------------------- */

	/** Custom content tabs become real My Account addresses (/my-account/<key>/). */
	public static function query_vars( $vars ) {
		if ( ! is_array( $vars ) ) {
			return $vars;
		}
		foreach ( self::config() as $row ) {
			if ( $row['custom'] && 'content' === $row['type'] && $row['enabled'] ) {
				$vars[ $row['key'] ] = $row['key'];
			}
		}
		return $vars;
	}

	/** The menu in the saved order, with the saved names, minus the hidden tabs. */
	public static function menu_items( $items ) {
		if ( self::$bypass || ! is_array( $items ) || ! self::config() ) {
			return $items;
		}
		$out = array();
		foreach ( self::merge( $items ) as $row ) {
			if ( $row['enabled'] ) {
				$out[ $row['key'] ] = $row['label'];
			}
		}
		return $out;
	}

	/** The icon class of a tab (the My Account widget draws it; other themes ignore it). */
	public static function item_classes( $classes, $endpoint ) {
		foreach ( self::config() as $row ) {
			if ( $row['key'] === $endpoint ) {
				if ( self::ICON_CUSTOM === $row['icon'] ) {
					$classes[] = 'iwp-icon-custom-' . $row['key'];
				} elseif ( '' !== $row['icon'] ) {
					$classes[] = 'iwp-icon-' . $row['icon'];
				}
				break;
			}
		}
		return $classes;
	}

	/**
	 * The drawing of every tab that has an uploaded icon (one small rule each).
	 * The image is used as a mask, like the built-in icons, so it takes the colour of the menu text
	 * (and turns white on the active tab).
	 */
	public static function print_icon_css() {
		$css = '';
		foreach ( self::config() as $row ) {
			if ( ! $row['enabled'] || self::ICON_CUSTOM !== $row['icon'] ) {
				continue;
			}
			$url = self::icon_url( $row['icon_id'] );
			if ( '' === $url ) {
				continue;
			}
			// Keep the address safe inside url('...').
			$url  = str_replace( array( "'", '"', '(', ')', '\\', ' ', "\n", "\r" ), array( '%27', '%22', '%28', '%29', '%5C', '%20', '', '' ), esc_url_raw( $url ) );
			$css .= sprintf(
				".imagint-woo-page.imagint-woo-page--ui.imagint-woo-page--modern .woocommerce-MyAccount-navigation li.iwp-icon-custom-%1\$s a::before{-webkit-mask:url('%2\$s') center/contain no-repeat;mask:url('%2\$s') center/contain no-repeat;}\n",
				sanitize_html_class( $row['key'] ),
				$url
			);
		}
		if ( '' !== $css ) {
			echo '<style id="imagint-account-menu-icons">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- key and address are cleaned above.
		}
	}

	/** A link tab points at its own address instead of a My Account page. */
	public static function endpoint_url( $url, $endpoint ) {
		foreach ( self::config() as $row ) {
			if ( $row['custom'] && 'link' === $row['type'] && $row['key'] === $endpoint && '' !== $row['url'] ) {
				return $row['url'];
			}
		}
		return $url;
	}

	/** Prints the content of every custom content tab on its own page. */
	public static function register_content() {
		foreach ( self::config() as $row ) {
			if ( ! $row['custom'] || 'content' !== $row['type'] || ! $row['enabled'] ) {
				continue;
			}
			$key = $row['key'];
			add_action(
				'woocommerce_account_' . $key . '_endpoint',
				function () use ( $row ) {
					Imagint_Account_Menu::print_content( $row['content'] );
				}
			);
			add_filter(
				'woocommerce_endpoint_' . $key . '_title',
				function () use ( $row ) {
					return $row['label'];
				}
			);
		}
	}

	/** Shortcodes, blocks and HTML: run like normal post content. */
	public static function print_content( $content ) {
		$html = do_shortcode( shortcode_unautop( wpautop( do_blocks( (string) $content ) ) ) );
		echo '<div class="imagint-account-custom">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- written by an administrator, filtered on save for users without unfiltered_html.
	}

	/** Rebuilds the rewrite rules once after the screen was saved. */
	public static function maybe_flush() {
		if ( get_option( self::FLUSH ) ) {
			delete_option( self::FLUSH );
			flush_rewrite_rules( false );
		}
	}

	/* ------------------------------------------------------------
	 * Saving
	 * ---------------------------------------------------------- */

	/** A safe address part: lower case letters, digits and dashes. */
	private static function slugify( $text ) {
		$text = strtolower( preg_replace( '/[^a-z0-9]+/i', '-', remove_accents( (string) $text ) ) );
		return substr( trim( $text, '-' ), 0, 40 );
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::NONCE );

		$target = Imagint_Woo_Settings::page_url( array( 'tab' => 'account' ) );

		if ( isset( $_POST['reset_menu'] ) ) {
			delete_option( self::OPTION );
			update_option( self::FLUSH, 1, false );
			wp_safe_redirect( add_query_arg( 'account_menu', 'reset', $target ) . '#eaa-account-menu' );
			exit;
		}

		self::$bypass = true;
		$items        = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : array();
		self::$bypass = false;
		$items        = is_array( $items ) ? $items : array();

		$reserved = self::reserved();
		$icons    = self::icons();
		$can_html = current_user_can( 'unfiltered_html' );
		$posted   = isset( $_POST['tabs'] ) && is_array( $_POST['tabs'] ) ? wp_unslash( $_POST['tabs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned below.
		ksort( $posted, SORT_NUMERIC );

		$rows = array();
		$used = array();

		foreach ( array_slice( $posted, 0, 60 ) as $p ) {
			if ( ! is_array( $p ) ) {
				continue;
			}
			$custom = ! empty( $p['custom'] );
			$label  = isset( $p['label'] ) ? sanitize_text_field( $p['label'] ) : '';
			$icon   = ( isset( $p['icon'] ) && isset( $icons[ $p['icon'] ] ) ) ? $p['icon'] : '';

			// An uploaded icon: only a real image of an allowed type counts, otherwise the default icon is used.
			$icon_id = isset( $p['icon_id'] ) ? absint( $p['icon_id'] ) : 0;
			if ( isset( $p['icon'] ) && self::ICON_CUSTOM === $p['icon'] && '' !== self::icon_url( $icon_id ) ) {
				$icon = self::ICON_CUSTOM;
			} else {
				$icon_id = 0;
			}

			$row = array(
				'icon'    => $icon,
				'icon_id' => $icon_id,
				'enabled' => ! empty( $p['enabled'] ),
				'custom'  => $custom,
				'type'    => 'content',
				'content' => '',
				'url'     => '',
			);

			if ( $custom ) {
				if ( '' === $label ) {
					continue;
				}
				$type    = ( isset( $p['type'] ) && 'link' === $p['type'] ) ? 'link' : 'content';
				$url     = isset( $p['url'] ) ? esc_url_raw( trim( (string) $p['url'] ) ) : '';
				$content = isset( $p['content'] ) ? (string) $p['content'] : '';
				$content = $can_html ? $content : wp_kses_post( $content );
				if ( 'link' === $type && '' === $url ) {
					continue;
				}

				$key = isset( $p['key'] ) ? self::slugify( $p['key'] ) : '';
				if ( '' === $key ) {
					$key = self::slugify( $label );
				}
				if ( '' === $key ) {
					$key = 'tab';
				}
				$base = $key;
				$n    = 2;
				while ( isset( $items[ $key ] ) || isset( $used[ $key ] ) || in_array( $key, $reserved, true ) ) {
					$key = $base . '-' . $n;
					++$n;
				}

				$row['key']     = $key;
				$row['label']   = $label;
				$row['type']    = $type;
				$row['content'] = $content;
				$row['url']     = $url;
			} else {
				$key = isset( $p['key'] ) ? sanitize_key( $p['key'] ) : '';
				if ( '' === $key || ! isset( $items[ $key ] ) || isset( $used[ $key ] ) ) {
					continue;
				}
				$default      = (string) $items[ $key ];
				$row['key']   = $key;
				$row['label'] = ( '' !== $label && $label !== $default ) ? $label : '';
			}

			$used[ $row['key'] ] = true;
			$rows[]              = $row;
		}

		update_option( self::OPTION, $rows, false );
		update_option( self::FLUSH, 1, false );

		wp_safe_redirect( add_query_arg( 'account_menu', 'saved', $target ) . '#eaa-account-menu' );
		exit;
	}
}
