<?php
/**
 * Reports what Blaze can do on this site.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Rest;

use Searchsmith\ContentOperations;
use Searchsmith\Environment;
use Searchsmith\Plugin;
use Searchsmith\Redirects;
use Searchsmith\Seo\Stores;

defined( 'ABSPATH' ) || exit;

/**
 * `GET /site`. Blaze calls it after connecting and before risky writes, and
 * shows the customer the result in plain language.
 */
final class SiteController {

	/**
	 * Capabilities Blaze's features depend on.
	 */
	const CAPABILITIES = array(
		'edit_posts',
		'edit_others_posts',
		'edit_published_posts',
		'publish_posts',
		'edit_pages',
		'edit_others_pages',
		'edit_published_pages',
		'publish_pages',
		'upload_files',
		'unfiltered_html',
		'install_plugins',
		'activate_plugins',
	);

	/**
	 * What this version of the connector can do, so Blaze offers only the
	 * operations a site's connector supports.
	 */
	const FEATURES = array(
		// Every write takes an op_key and applies it once; GET /changes/{op_key}.
		'op_keys',
		// GET /content/{id}/blocks.
		'blocks',
		// POST /content/{id}/operations.
		'operations',
		// POST /content/{id}/restore.
		'restore',
		// POST /posts, always as a draft.
		'drafts',
		// POST /content/{id}/status.
		'status',
		// POST /content/{id}/copy-blocks.
		'copy_blocks',
		// GET, POST and DELETE /redirects.
		'redirects',
	);

	/**
	 * Registers the route.
	 */
	public function register_routes() {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/site',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'report' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Who prints the SEO fields into pages.
	 *
	 * @return string `seo_plugin`, `searchsmith` or `none`.
	 */
	private static function head_output() {
		if ( Environment::seo_plugin_prints_head() ) {
			return 'seo_plugin';
		}
		return null !== Stores::current() ? 'searchsmith' : 'none';
	}

	/**
	 * Builds the report.
	 *
	 * @return \WP_REST_Response
	 */
	public function report() {
		global $wp_version;

		$user         = wp_get_current_user();
		$capabilities = array();
		foreach ( self::CAPABILITIES as $capability ) {
			$capabilities[ $capability ] = current_user_can( $capability );
		}

		return rest_ensure_response(
			array(
				'plugin_version'    => SEARCHSMITH_VERSION,
				'features'          => self::FEATURES,
				'operations'        => ContentOperations::OPS,
				'wordpress_version' => $wp_version,
				'php_version'       => PHP_VERSION,
				'multisite'         => is_multisite(),
				'environment_type'  => wp_get_environment_type(),
				'home_url'          => home_url( '/' ),
				'seo'               => array(
					'plugin'      => Environment::seo_plugin(),
					'version'     => Environment::seo_plugin_version(),
					'supported'   => null !== Stores::current(),
					// Who prints the SEO fields into pages: the SEO plugin, the
					// connector (no SEO plugin, or Rank Math before its setup is
					// finished), or nobody (an unsupported SEO plugin that is silent).
					'head_output' => self::head_output(),
				),
				'page_builders'     => Environment::page_builders(),
				'cache_plugins'     => Environment::cache_plugins(),
				'redirect_plugins'  => Redirects::active_plugins(),
				'user'              => array(
					'id'           => $user->ID,
					'roles'        => array_values( $user->roles ),
					'capabilities' => $capabilities,
				),
			)
		);
	}
}
