<?php
/**
 * Prints the SEO fields when no SEO plugin is printing them.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

use Searchsmith\Seo\Stores;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress itself prints no meta description and has no per-post title,
 * canonical or noindex setting. When nothing else prints the SEO fields,
 * this class prints them through core's own hooks, so themes need no
 * changes. That happens in two cases:
 *
 * - No SEO plugin is active. The fields come from the connector's own meta.
 * - An SEO plugin is active but silent: Rank Math before its setup is
 *   finished. The fields come from that plugin's meta, where Blaze writes
 *   them, so the plugin shows the same values once it starts printing.
 *
 * Every hook checks this at the moment it runs. As soon as the SEO plugin
 * prints, the connector prints nothing, so a page never carries two titles
 * or descriptions. Values that contain an SEO plugin's template variables,
 * such as `%title%` or `%%sep%%`, are never printed, because only that
 * plugin can expand them.
 */
final class HeadOutput {

	/**
	 * Adds the hooks.
	 */
	public static function register() {
		add_filter( 'pre_get_document_title', array( self::class, 'filter_title' ), 20 );
		add_action( 'wp_head', array( self::class, 'print_description' ), 1 );
		add_filter( 'get_canonical_url', array( self::class, 'filter_canonical' ), 20, 2 );
		add_filter( 'wp_robots', array( self::class, 'filter_robots' ), 20 );
	}

	/**
	 * Replaces the document title on a single post or page.
	 *
	 * @param string $title The title so far; empty means "let core build it".
	 * @return string
	 */
	public static function filter_title( $title ) {
		$stored = self::field( self::current_post_id(), 'title' );
		return null === $stored ? $title : $stored;
	}

	/**
	 * Prints the meta description on a single post or page.
	 */
	public static function print_description() {
		$description = self::field( self::current_post_id(), 'description' );
		if ( null === $description ) {
			return;
		}

		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	}

	/**
	 * Replaces the canonical URL core prints for a post.
	 *
	 * @param string   $canonical_url The canonical URL core computed.
	 * @param \WP_Post $post          The post.
	 * @return string
	 */
	public static function filter_canonical( $canonical_url, $post ) {
		if ( ! $post instanceof \WP_Post || ! self::active() ) {
			return $canonical_url;
		}

		$stored = self::field( $post->ID, 'canonical' );
		return null === $stored ? $canonical_url : $stored;
	}

	/**
	 * Adds noindex to the robots directives of a single post or page.
	 *
	 * @param array $robots Directives core will print.
	 * @return array
	 */
	public static function filter_robots( $robots ) {
		$post_id = self::current_post_id();
		if ( $post_id && true === self::fields( $post_id )['noindex'] ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/**
	 * Whether the connector should print anything at all: when an SEO store
	 * is available and no SEO plugin is printing the fields itself.
	 *
	 * @return bool
	 */
	private static function active() {
		return null !== Stores::current() && ! Environment::seo_plugin_prints_head();
	}

	/**
	 * The post being viewed, when the request is for one post or page and
	 * the connector is printing; otherwise 0.
	 *
	 * @return int
	 */
	private static function current_post_id() {
		if ( ! is_singular() || ! self::active() ) {
			return 0;
		}
		return (int) get_queried_object_id();
	}

	/**
	 * All SEO fields for a post, from the store Blaze writes to.
	 *
	 * @param int $post_id Post id.
	 * @return array
	 */
	private static function fields( $post_id ) {
		$store = Stores::current();
		return $store ? $store->read( $post_id ) : array( 'noindex' => false );
	}

	/**
	 * One printable text field, or null when it is unset, holds a template
	 * variable, or nothing should be printed for this post.
	 *
	 * @param int    $post_id Post id, or 0.
	 * @param string $name    Field name.
	 * @return string|null
	 */
	private static function field( $post_id, $name ) {
		if ( ! $post_id ) {
			return null;
		}

		$value = self::fields( $post_id )[ $name ] ?? null;
		if ( null === $value || preg_match( '/%%?[a-z0-9_]+%%?/i', $value ) ) {
			return null;
		}
		return $value;
	}
}
