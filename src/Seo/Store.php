<?php
/**
 * Where a site keeps its SEO fields.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the fields described in {@see Fields} for one storage
 * scheme: an SEO plugin's post meta, or the connector's own.
 */
interface Store {

	/**
	 * The store's slug, matching {@see \Searchsmith\Environment::seo_plugin()}.
	 *
	 * @return string
	 */
	public function slug();

	/**
	 * Reads every field for a post.
	 *
	 * @param int $post_id Post id.
	 * @return array All of Fields::NAMES.
	 */
	public function read( $post_id );

	/**
	 * Writes the given, already sanitized, fields for a post.
	 *
	 * @param int   $post_id Post id.
	 * @param array $fields  Output of Fields::sanitize().
	 */
	public function write( $post_id, array $fields );
}
