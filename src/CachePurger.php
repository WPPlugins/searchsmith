<?php
/**
 * Clears page caches after Blaze changes a post.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

defined( 'ABSPATH' ) || exit;

/**
 * Many cache plugins clear a post's cache when it is saved, but not when
 * only its meta changes. After every edit the connector asks each known
 * cache to clear the post through that cache's own public function, so
 * visitors and search engine crawlers see the change.
 */
final class CachePurger {

	/**
	 * Clears every known cache for one post.
	 *
	 * @param int $post_id Post id.
	 */
	public static function purge_post( $post_id ) {
		clean_post_cache( $post_id );

		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $post_id );
		}
		if ( defined( 'LSCWP_V' ) ) {
			do_action( 'litespeed_purge_post', $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed's own purge hook.
		}
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $post_id );
		}
		if ( function_exists( 'wp_cache_post_change' ) ) {
			wp_cache_post_change( $post_id );
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache( get_permalink( $post_id ) );
		}
		if ( class_exists( 'WpeCommon' ) && method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
			\WpeCommon::purge_varnish_cache( $post_id );
		}

		/**
		 * Fires after the connector has cleared the caches it knows about,
		 * so other caches can clear this post too.
		 *
		 * @param int $post_id Post id.
		 */
		do_action( 'searchsmith_purge_post', $post_id );
	}
}
