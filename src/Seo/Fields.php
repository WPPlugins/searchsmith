<?php
/**
 * The SEO fields Blaze reads and writes, independent of where they are stored.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Names, REST schema and sanitizing for the SEO fields.
 *
 * Every store reads into, and writes from, the same shape:
 *
 * - `title`: the title search engines show. A string, or null when unset.
 * - `description`: the meta description. A string, or null when unset.
 * - `focus_keyword`: the phrase the post targets. A string, or null when unset.
 * - `canonical`: an absolute URL that overrides the canonical link, or null.
 * - `noindex`: true when search engines are told not to index the post.
 *
 * On write, a field that is absent is left unchanged, an empty string (or
 * false for `noindex`) clears it, and any other value replaces it.
 */
final class Fields {

	const NAMES = array( 'title', 'description', 'focus_keyword', 'canonical', 'noindex' );

	/**
	 * JSON schema for the `seo` object accepted and returned by the REST API.
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'title'         => array( 'type' => array( 'string', 'null' ) ),
				'description'   => array( 'type' => array( 'string', 'null' ) ),
				'focus_keyword' => array( 'type' => array( 'string', 'null' ) ),
				'canonical'     => array( 'type' => array( 'string', 'null' ) ),
				'noindex'       => array( 'type' => 'boolean' ),
			),
		);
	}

	/**
	 * Keeps only known fields and sanitizes their values for storage.
	 *
	 * @param array $input Raw fields from a request.
	 * @return array Sanitized fields; absent fields stay absent.
	 */
	public static function sanitize( array $input ) {
		$clean = array();

		foreach ( array( 'title', 'description', 'focus_keyword' ) as $name ) {
			if ( array_key_exists( $name, $input ) ) {
				$clean[ $name ] = null === $input[ $name ] ? '' : sanitize_text_field( (string) $input[ $name ] );
			}
		}

		if ( array_key_exists( 'canonical', $input ) ) {
			$clean['canonical'] = null === $input['canonical'] ? '' : esc_url_raw( (string) $input['canonical'], array( 'http', 'https' ) );
		}

		if ( array_key_exists( 'noindex', $input ) ) {
			$clean['noindex'] = (bool) $input['noindex'];
		}

		return $clean;
	}

	/**
	 * Turns a stored string into the read shape: null when empty.
	 *
	 * @param mixed $value Stored value.
	 * @return string|null
	 */
	public static function nullable( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		return '' === $value ? null : $value;
	}
}
