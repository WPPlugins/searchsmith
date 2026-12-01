<?php
/**
 * Plugin Name:       Searchsmith
 * Description:       Connects your site to Blaze.ai, which improves your content based on how it performs in Google Search.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Blaze.ai
 * Author URI:        https://www.blaze.ai
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       searchsmith
 *
 * @package Searchsmith
 */

defined( 'ABSPATH' ) || exit;

define( 'SEARCHSMITH_VERSION', '0.1.0' );
define( 'SEARCHSMITH_FILE', __FILE__ );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Searchsmith\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		$path     = __DIR__ . '/src/' . $relative . '.php';

		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

Searchsmith\Plugin::boot();
