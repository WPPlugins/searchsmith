<?php
/**
 * Yoast SEO's fields.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

use Searchsmith\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Yoast SEO keeps its per-post fields in post meta. Titles and descriptions
 * may contain Yoast variables such as `%%title%%`; they are read and written
 * as stored, without expanding them.
 *
 * Yoast also keeps a derived copy in its "indexables" table, which it
 * refreshes when the post is saved. The content editor therefore writes
 * these fields before saving the post.
 */
final class YoastStore extends MetaStore {

	/**
	 * Yoast's noindex meta: '1' blocks indexing, '2' forces it, '0' or no
	 * value follows the post type's default.
	 */
	const NOINDEX_KEY = '_yoast_wpseo_meta-robots-noindex';

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function slug() {
		return Environment::SEO_YOAST;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array
	 */
	protected function keys() {
		return array(
			'title'         => '_yoast_wpseo_title',
			'description'   => '_yoast_wpseo_metadesc',
			'focus_keyword' => '_yoast_wpseo_focuskw',
			'canonical'     => '_yoast_wpseo_canonical',
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	protected function read_noindex( $post_id ) {
		return '1' === (string) get_post_meta( $post_id, self::NOINDEX_KEY, true );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param int  $post_id Post id.
	 * @param bool $noindex Whether to block indexing.
	 */
	protected function write_noindex( $post_id, $noindex ) {
		if ( $noindex ) {
			update_post_meta( $post_id, self::NOINDEX_KEY, '1' );
		} else {
			delete_post_meta( $post_id, self::NOINDEX_KEY );
		}
	}
}
