<?php
/**
 * Picks the store for the site's SEO setup.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

use Searchsmith\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Chooses where SEO fields live on this site.
 */
final class Stores {

	/**
	 * The store for the active SEO plugin, the connector's own store when
	 * there is none, or null when the active plugin is not supported yet.
	 *
	 * AIOSEO is unsupported: it keeps its fields in its own database table,
	 * which needs an adapter built against AIOSEO's code.
	 *
	 * @return Store|null
	 */
	public static function current() {
		switch ( Environment::seo_plugin() ) {
			case Environment::SEO_YOAST:
				return new YoastStore();
			case Environment::SEO_RANK_MATH:
				return new RankMathStore();
			case Environment::SEO_NONE:
				return new NativeStore();
			default:
				return null;
		}
	}
}
