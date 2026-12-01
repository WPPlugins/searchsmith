<?php
/**
 * The connector's own fields, used when no SEO plugin is active.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

use Searchsmith\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Stores the fields in the connector's own post meta. {@see \Searchsmith\HeadOutput}
 * prints them into the page, but only while no SEO plugin is active.
 *
 * The keys start with an underscore, so WordPress treats them as protected
 * and does not show them in the editor's custom fields panel.
 */
final class NativeStore extends MetaStore {

	const TITLE_KEY         = '_searchsmith_seo_title';
	const DESCRIPTION_KEY   = '_searchsmith_seo_description';
	const FOCUS_KEYWORD_KEY = '_searchsmith_seo_focus_keyword';
	const CANONICAL_KEY     = '_searchsmith_seo_canonical';
	const NOINDEX_KEY       = '_searchsmith_seo_noindex';

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function slug() {
		return Environment::SEO_NONE;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array
	 */
	protected function keys() {
		return array(
			'title'         => self::TITLE_KEY,
			'description'   => self::DESCRIPTION_KEY,
			'focus_keyword' => self::FOCUS_KEYWORD_KEY,
			'canonical'     => self::CANONICAL_KEY,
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
