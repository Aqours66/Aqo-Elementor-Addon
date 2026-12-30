<?php
/**
 * The visitor's IP address, used by every rate limit.
 *
 * Behind Cloudflare, REMOTE_ADDR is Cloudflare's own address, so many visitors would share one limit.
 * The CF-Connecting-IP header is believed only when the request really comes from Cloudflare,
 * otherwise anyone could fake it. Other proxies: use the `imagint_client_ip` filter.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Client_IP {

	// https://www.cloudflare.com/ips
	const CLOUDFLARE = array(
		'103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '104.16.0.0/13', '104.24.0.0/14',
		'108.162.192.0/18', '131.0.72.0/22', '141.101.64.0/18', '162.158.0.0/15', '172.64.0.0/13',
		'173.245.48.0/20', '188.114.96.0/20', '190.93.240.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);

	public static function get() {
		$ip = self::read( 'REMOTE_ADDR' );
		$cf = self::read( 'HTTP_CF_CONNECTING_IP' );
		if ( filter_var( $cf, FILTER_VALIDATE_IP ) && self::is_cloudflare( $ip ) ) {
			$ip = $cf;
		}
		return (string) apply_filters( 'imagint_client_ip', $ip );
	}

	public static function is_cloudflare( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		$bin = inet_pton( $ip );
		foreach ( self::CLOUDFLARE as $range ) {
			list( $net, $bits ) = explode( '/', $range );
			$net = inet_pton( $net );
			if ( strlen( $net ) !== strlen( $bin ) ) {
				continue; // IPv4 against IPv6.
			}
			$bytes = intdiv( (int) $bits, 8 );
			$rest  = (int) $bits % 8;
			$mask  = ( 0xff << ( 8 - $rest ) ) & 0xff;
			if ( substr( $bin, 0, $bytes ) === substr( $net, 0, $bytes )
				&& ( 0 === $rest || ( ord( $bin[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask ) ) ) {
				return true;
			}
		}
		return false;
	}

	private static function read( $key ) {
		return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}
}
