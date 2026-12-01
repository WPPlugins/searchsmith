<?php
/**
 * Rank Math's fields.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Seo;

use Searchsmith\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Rank Math keeps its per-post fields in post meta. Titles and descriptions
 * may contain Rank Math variables such as `%title%`; they are read and
 * written as stored.
 */
final class RankMathStore extends MetaStore {

	/**
	 * Rank Math's robots meta: an array of directives such as `index`,
	 * `noindex` or `nofollow`. No value follows the site's default.
	 */
	const ROBOTS_KEY = 'rank_math_robots';

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function slug() {
		return Environment::SEO_RANK_MATH;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array
	 */
	protected function keys() {
		return array(
			'title'         => 'rank_math_title',
			'description'   => 'rank_math_description',
			'focus_keyword' => 'rank_math_focus_keyword',
			'canonical'     => 'rank_math_canonical_url',
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	protected function read_noindex( $post_id ) {
		return in_array( 'noindex', $this->robots( $post_id ), true );
	}

	/**
	 * Changes only the index directive and keeps any others, such as
	 * `nofollow`, that the site owner set.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $noindex Whether to block indexing.
	 */
	protected function write_noindex( $post_id, $noindex ) {
		$robots = array_values( array_diff( $this->robots( $post_id ), array( 'index', 'noindex' ) ) );

		if ( $noindex ) {
			$robots[] = 'noindex';
		} elseif ( ! empty( $robots ) ) {
			$robots[] = 'index';
		}

		if ( empty( $robots ) ) {
			delete_post_meta( $post_id, self::ROBOTS_KEY );
		} else {
			update_post_meta( $post_id, self::ROBOTS_KEY, $robots );
		}
	}

	/**
	 * The stored robots directives.
	 *
	 * @param int $post_id Post id.
	 * @return string[]
	 */
	private function robots( $post_id ) {
		$robots = get_post_meta( $post_id, self::ROBOTS_KEY, true );
		return is_array( $robots ) ? array_map( 'strval', $robots ) : array();
	}
}
