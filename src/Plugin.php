<?php
/**
 * Wires the connector's pieces into WordPress.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

use Searchsmith\Rest\ContentController;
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
	}

	/**
	 * Registers every REST route.
	 */
	public static function register_routes() {
		( new SiteController() )->register_routes();
		( new ResolveController() )->register_routes();
		( new ContentController() )->register_routes();
	}
}
