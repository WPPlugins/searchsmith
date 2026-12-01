<?php
/**
 * What Blaze reads before it places an edit in a post.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Blocks;

use Searchsmith\ContentEditor;
use Searchsmith\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * A snapshot of a post: its `modified_gmt` and every block, with its path,
 * plain text, markup hash and whether Blaze may change it. Blaze sends the
 * `modified_gmt` and the targeted blocks' hashes back with its operations,
 * so the connector can refuse them if anything changed in between.
 */
final class Snapshot {

	/**
	 * Why none of the post's content may change, or null when its blocks may.
	 *
	 * - `builder`: a page builder keeps the real layout outside the content.
	 * - `locked`: the post type locks its block template.
	 * - `classic`: the content has no blocks.
	 * - `round_trip`: parsing and writing the content back changes it.
	 * - `revisions_disabled`: WordPress keeps no revisions for the post, so a
	 *   change could not be undone.
	 *
	 * @param \WP_Post $post The post.
	 * @param Tree     $tree Its parsed content.
	 * @return string|null
	 */
	public static function post_reason( \WP_Post $post, Tree $tree ) {
		if ( Environment::builder_for_post( $post->ID ) ) {
			return 'builder';
		}
		$type = get_post_type_object( $post->post_type );
		if ( $type && ! empty( $type->template_lock ) ) {
			return 'locked';
		}
		if ( $tree->is_classic() ) {
			return 'classic';
		}
		if ( ! $tree->round_trips() ) {
			return 'round_trip';
		}
		if ( ! wp_revisions_enabled( $post ) ) {
			return 'revisions_disabled';
		}
		return null;
	}

	/**
	 * The snapshot of a post.
	 *
	 * @param \WP_Post $post The post.
	 * @return array
	 */
	public static function of( \WP_Post $post ) {
		$tree   = new Tree( $post->post_content );
		$reason = self::post_reason( $post, $tree );

		$blocks = array();
		foreach ( $tree->entries( $reason ) as $entry ) {
			$blocks[] = self::describe( $entry );
		}

		return array(
			'id'           => $post->ID,
			'post_type'    => $post->post_type,
			'status'       => $post->post_status,
			'title'        => $post->post_title,
			'modified_gmt' => ContentEditor::modified( $post ),
			'editable'     => null === $reason,
			'reason'       => $reason,
			'blocks'       => $blocks,
		);
	}

	/**
	 * One block of the snapshot.
	 *
	 * @param array $entry An entry from Tree::entries().
	 * @return array
	 */
	public static function describe( array $entry ) {
		$block       = $entry['block'];
		$type        = null === $block['blockName'] ? 'core/freeform' : $block['blockName'];
		$description = array(
			'path'     => $entry['path'],
			'type'     => $type,
			'text'     => Text::plain( Tree::own_html( $block ) ),
			'hash'     => Tree::hash( $block ),
			'editable' => $entry['editable'],
			'reason'   => $entry['reason'],
		);

		if ( 'core/heading' === $type ) {
			$description['level'] = isset( $block['attrs']['level'] ) ? (int) $block['attrs']['level'] : 2;
		}

		return $description;
	}
}
