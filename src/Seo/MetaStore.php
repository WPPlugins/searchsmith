<?php
/**
 * A store that keeps each text field in one post meta key.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Shared behaviour for stores whose text fields map one-to-one onto post
 * meta keys. Subclasses name the keys and decide how `noindex` is stored,
 * since every plugin stores it differently.
 */
abstract class MetaStore implements Store {

	/**
	 * Post meta key for each text field.
	 *
	 * @return array{title: string, description: string, focus_keyword: string, canonical: string}
	 */
	abstract protected function keys();

	/**
	 * Whether the post is marked noindex.
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	abstract protected function read_noindex( $post_id );

	/**
	 * Marks the post noindex, or returns it to the site's default.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $noindex Whether to block indexing.
	 */
	abstract protected function write_noindex( $post_id, $noindex );

	/**
	 * {@inheritDoc}
	 *
	 * @param int $post_id Post id.
	 * @return array
	 */
	public function read( $post_id ) {
		$fields = array();
		foreach ( $this->keys() as $name => $key ) {
			$fields[ $name ] = Fields::nullable( get_post_meta( $post_id, $key, true ) );
		}
		$fields['noindex'] = $this->read_noindex( $post_id );
		return $fields;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param int   $post_id Post id.
	 * @param array $fields  Sanitized fields.
	 */
	public function write( $post_id, array $fields ) {
		foreach ( $this->keys() as $name => $key ) {
			if ( ! array_key_exists( $name, $fields ) ) {
				continue;
			}
			if ( '' === $fields[ $name ] ) {
				delete_post_meta( $post_id, $key );
			} else {
				// wp_slash because update_post_meta unslashes its value.
				update_post_meta( $post_id, $key, wp_slash( $fields[ $name ] ) );
			}
		}

		if ( array_key_exists( 'noindex', $fields ) ) {
			$this->write_noindex( $post_id, $fields['noindex'] );
		}
	}
}
