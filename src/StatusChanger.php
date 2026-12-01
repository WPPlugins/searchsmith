<?php
/**
 * Publishes a post, or moves it back to draft.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

defined( 'ABSPATH' ) || exit;

/**
 * The status write. Blaze publishes a new page once it passes its checks,
 * and moves a merged post back to draft. Moving to draft keeps the post
 * and its content: nothing Blaze does deletes a post or trashes it.
 */
final class StatusChanger {

	const STATUSES = array( 'publish', 'draft' );

	/**
	 * Changes the post's status.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $request {
	 *     The write.
	 *
	 *     @type string $status                `publish` or `draft`.
	 *     @type string $expected_modified_gmt The post's `modified_gmt` when Blaze read it.
	 *     @type string $op_key                 The write's op key.
	 * }
	 * @return array|\WP_Error
	 */
	public static function change( \WP_Post $post, array $request ) {
		$refusal = Guard::refusal( $post, $request['expected_modified_gmt'] );
		if ( $refusal ) {
			return $refusal;
		}

		$status   = (string) $request['status'];
		$previous = $post->post_status;

		$saved = wp_update_post(
			array(
				'ID'          => $post->ID,
				'post_status' => $status,
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		CachePurger::purge_post( $post->ID );

		$after  = get_post( $post->ID );
		$result = array(
			'id'              => $after->ID,
			'status'          => $after->post_status,
			'previous_status' => $previous,
			'slug'            => $after->post_name,
			'link'            => get_permalink( $after ),
			'modified_gmt'    => ContentEditor::modified( $after ),
			'op_key'          => (string) $request['op_key'],
		);

		OpKeys::record( $request['op_key'], 'status', $post->ID, $post->ID, $result );
		return $result;
	}
}
