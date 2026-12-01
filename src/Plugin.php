<?php
/**
 * Wires the connector's pieces into WordPress.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

use Searchsmith\Rest\BlocksController;
use Searchsmith\Rest\ChangesController;
use Searchsmith\Rest\ContentController;
use Searchsmith\Rest\PostsController;
use Searchsmith\Rest\RedirectsController;
use Searchsmith\Rest\ResolveController;
use Searchsmith\Rest\SiteController;

defined( 'ABSPATH' ) || exit;

/**
 * Entry point. Everything the connector does starts from a hook added here.
 */
final class Plugin {

	/**
	 * The REST namespace every route lives under.
	 */
	const REST_NAMESPACE = 'searchsmith/v1';

	/**
	 * Registers the connector's hooks. Safe to call more than once.
	 */
	public static function boot() {
		static $booted = false;
		if ( $booted ) {
			return;
		}
		$booted = true;

		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );

		HeadOutput::register();
		RevisionLabeler::register();
		OpKeys::register();
		Redirects::register();
	}

	/**
	 * Registers every REST route.
	 */
	public static function register_routes() {
		( new SiteController() )->register_routes();
		( new ResolveController() )->register_routes();
		( new ContentController() )->register_routes();
		( new BlocksController() )->register_routes();
		( new ChangesController() )->register_routes();
		( new PostsController() )->register_routes();
		( new RedirectsController() )->register_routes();
	}
}
