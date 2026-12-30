<?php
/**
 * Person schema
 *
 * Builds and prints the schema.org Person data (JSON-LD) for the Team Member and Author Box widgets.
 * One place, so both widgets print the same clean markup.
 *
 *  - Only what the widget really shows goes in (the callers pass nothing that a visitor cannot see).
 *  - Empty things are left out, never printed empty.
 *  - Links that are not web addresses are dealt with: a mailto: link becomes the email, a "#" or tel:
 *    link is dropped, and only http(s) addresses go into sameAs.
 *  - The same person is printed once per page (a Loop Grid of posts by one author prints one Person).
 *
 * Filter:
 *   imagint_person_schema ( array $data, array $args ) change the data, or return an empty array to print nothing.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Person_Schema {

	/**
	 * Fingerprints of the people already printed on this page.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Build the Person data.
	 *
	 * @param array $args {
	 *     @type string $name        Full name (required).
	 *     @type string $job_title   Role or job title.
	 *     @type string $description Short bio.
	 *     @type string $image       Picture address.
	 *     @type string $url         The person's own page (profile or author archive).
	 *     @type array  $links       Raw links: social profiles, website, mailto:. Sorted out here.
	 *     @type string $works_for   Name of the organization.
	 * }
	 * @return array The data, or an empty array when there is no name.
	 */
	public static function build( array $args ) {
		$name = self::text( isset( $args['name'] ) ? $args['name'] : '' );
		if ( '' === $name ) {
			return array();
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Person',
			'name'     => $name,
		);

		$job = self::text( isset( $args['job_title'] ) ? $args['job_title'] : '' );
		if ( '' !== $job ) {
			$data['jobTitle'] = $job;
		}

		$about = self::text( isset( $args['description'] ) ? $args['description'] : '' );
		if ( '' !== $about ) {
			$data['description'] = $about;
		}

		$image = self::url( isset( $args['image'] ) ? $args['image'] : '' );
		if ( '' !== $image ) {
			$data['image'] = $image;
		}

		$url = self::url( isset( $args['url'] ) ? $args['url'] : '' );
		if ( '' !== $url ) {
			$data['url'] = $url;
		}

		$same  = array();
		$email = '';
		foreach ( isset( $args['links'] ) ? (array) $args['links'] : array() as $link ) {
			$link = trim( (string) $link );
			if ( 0 === stripos( $link, 'mailto:' ) ) {
				if ( '' === $email ) {
					$email = self::email( $link );
				}
				continue;
			}
			$link = self::url( $link );
			if ( '' !== $link && $link !== $url && ! in_array( $link, $same, true ) ) {
				$same[] = $link;
			}
		}
		if ( $same ) {
			$data['sameAs'] = $same;
		}
		if ( '' !== $email ) {
			$data['email'] = $email;
		}

		$works = self::text( isset( $args['works_for'] ) ? $args['works_for'] : '' );
		if ( '' !== $works ) {
			$data['worksFor'] = array(
				'@type' => 'Organization',
				'name'  => $works,
			);
		}

		$data = apply_filters( 'imagint_person_schema', $data, $args );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Print the data as a JSON-LD script. The same person is printed once per page.
	 *
	 * @param array $args See build().
	 * @return bool True when a script was printed.
	 */
	public static function render( array $args ) {
		$data = self::build( $args );
		if ( ! $data ) {
			return false;
		}

		$json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
		if ( ! $json ) {
			return false;
		}

		$key = md5( $json );
		if ( isset( self::$printed[ $key ] ) ) {
			return false;
		}
		self::$printed[ $key ] = true;

		echo '<script type="application/ld+json">' . $json . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD, tags and ampersands escaped by the encoder flags.

		return true;
	}

	/**
	 * Forget which people were printed (for tests).
	 */
	public static function reset() {
		self::$printed = array();
	}

	/** Plain text on one line. */
	private static function text( $value ) {
		$value = wp_strip_all_tags( (string) $value );
		$value = preg_replace( '/\s+/u', ' ', $value );

		return trim( (string) $value );
	}

	/** A full http(s) address, or an empty string. */
	private static function url( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value || '#' === $value[0] ) {
			return '';
		}
		if ( '/' === $value[0] && 0 !== strpos( $value, '//' ) ) {
			$value = rtrim( home_url(), '/' ) . $value;
		}

		return (string) esc_url_raw( $value, array( 'http', 'https' ) );
	}

	/** The first address of a mailto: link, or an empty string. */
	private static function email( $link ) {
		$address = explode( '?', substr( $link, 7 ), 2 );
		$address = explode( ',', rawurldecode( $address[0] ), 2 );
		$address = trim( $address[0] );

		return is_email( $address ) ? $address : '';
	}
}
