<?php
/**
 * Cart Rules: Storefront: free / extra shipping, hidden shipping methods and tax exempt roles.
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 * The methods are the same ones the class always had, only moved here to keep the
 * big class easy to read. Constants and the $sim property stay in the class.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Shipping_Tax {

	/**
	 * Free shipping and shipping extra cost.
	 *
	 * A rule that names shipping methods is checked for each rate on its own, so "free shipping for
	 * Flat rate only" leaves the other methods alone.
	 *
	 * @param array $rates   WC_Shipping_Rate objects keyed by rate id.
	 * @param array $package The shipping package.
	 * @return array
	 */
	public static function apply_shipping( $rates, $package ) {
		if ( empty( $rates ) ) {
			return $rates;
		}
		$rules = self::rules_of_kind( 'shipping' );
		if ( ! $rules ) {
			return $rates;
		}
		$ctx = self::context( $package );
		if ( ! $ctx ) {
			return $rates;
		}

		foreach ( $rates as $rate ) {
			// Picking the order up in the shop costs nothing and stays that way.
			if ( 'local_pickup' === $rate->get_method_id() ) {
				continue;
			}
			$rate_ctx           = $ctx;
			$rate_ctx['chosen'] = array( (string) $rate->get_id() );

			$free = false;
			$add  = 0.0;
			$stop = self::stop_index( $rate_ctx );
			foreach ( $rules as $i => $rule ) {
				if ( self::is_stopped( $rule, $i, $stop ) || ! self::matches( $rule, $rate_ctx ) ) {
					continue;
				}
				if ( 'free_shipping' === $rule['action'] ) {
					$free = true;
				} else {
					$add += (float) $rule['amount'];
				}
			}
			if ( ! $free && $add <= 0 ) {
				continue;
			}

			$had_tax = (float) $rate->get_shipping_tax() > 0;
			$cost    = $free ? 0.0 : (float) $rate->get_cost() + $add;

			$rate->set_cost( $cost );
			if ( $cost > 0 && $had_tax && class_exists( 'WC_Tax' ) ) {
				$rate->set_taxes( WC_Tax::calc_shipping_tax( $cost, WC_Tax::get_shipping_tax_rates() ) );
			} elseif ( 0.0 === $cost ) {
				$rate->set_taxes( array() );
			}
		}
		return $rates;
	}

	/**
	 * Hide shipping methods.
	 *
	 * "Hide": the listed methods are removed. "Only": everything but the listed methods is removed,
	 * as long as at least one listed method is there (so "show only Free Shipping" keeps the normal
	 * choices while free shipping is not available). The customer is never left without a method.
	 *
	 * @param array $rates   WC_Shipping_Rate objects keyed by rate id.
	 * @param array $package The shipping package.
	 * @return array
	 */
	public static function hide_shipping( $rates, $package ) {
		if ( empty( $rates ) || count( $rates ) < 2 ) {
			return $rates;
		}
		$rules = self::rules_of_kind( 'hide' );
		if ( ! $rules ) {
			return $rates;
		}
		$ctx = self::context( $package );
		if ( ! $ctx ) {
			return $rates;
		}

		$visible = $rates;
		foreach ( $rules as $rule ) {
			if ( count( $visible ) < 2 || ! self::matches( $rule, $ctx ) ) {
				continue;
			}
			$listed = array();
			$others = array();
			foreach ( $visible as $id => $rate ) {
				if ( self::rate_in_list( $rate, (array) $rule['hide_methods'] ) ) {
					$listed[ $id ] = $rate;
				} else {
					$others[ $id ] = $rate;
				}
			}
			if ( 'only' === $rule['hide_mode'] ) {
				// Keep the listed ones, when there is one.
				if ( $listed ) {
					$visible = $listed;
				}
			} elseif ( $others ) {
				// Remove the listed ones, when something else is left.
				$visible = $others;
			}
		}
		return $visible;
	}

	/** Saving the rules changes this, so WooCommerce does not reuse shipping prices worked out under the old rules. */
	public static function shipping_cache_key( $packages ) {
		$ver = (int) self::get()['ver'];
		if ( $ver ) {
			// The roles are part of it too: logging in or out can change which rules match.
			$user = wp_get_current_user();
			$sig  = $ver . ':' . ( $user && $user->exists() ? implode( ',', (array) $user->roles ) : 'guest' ) . ':' . self::meta_signature() . ':' . self::history_signature() . ':' . self::schedule_signature() . ':' . self::usage_signature() . ':' . ( self::uses_payment() ? self::chosen_payment() : '' );
			foreach ( $packages as $i => $package ) {
				$packages[ $i ]['imagint_cart_rules'] = $sig;
			}
		}
		return $packages;
	}

	/**
	 * Switch the customer's "tax exempt" state on or off by the rules. Only a state set here is switched
	 * off again, so an exemption from another plugin is never removed.
	 */
	public static function sync_tax_exempt() {
		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->session ) {
			return;
		}
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		$rules = self::rules_of_kind( 'tax' );
		$flag  = (bool) WC()->session->get( 'imagint_tax_exempt' );
		if ( ! $rules && ! $flag ) {
			return;
		}

		$exempt = false;
		if ( $rules ) {
			$ctx = self::context();
			if ( $ctx ) {
				foreach ( $rules as $rule ) {
					if ( self::matches( $rule, $ctx ) ) {
						$exempt = true;
						break;
					}
				}
			}
		}

		$customer = WC()->customer;
		if ( $exempt ) {
			if ( ! $customer->get_is_vat_exempt() ) {
				$customer->set_is_vat_exempt( true );
				WC()->session->set( 'imagint_tax_exempt', 1 );
			}
		} elseif ( $flag ) {
			$customer->set_is_vat_exempt( false );
			WC()->session->set( 'imagint_tax_exempt', null );
		}
	}
}
