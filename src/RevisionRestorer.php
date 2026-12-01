<?php
/**
 * Undoes a Blaze change to a post's content by restoring a revision.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

defined( 'ABSPATH' ) || exit;

/**
 * The restore write.
 *
 * Finds the first revision labelled with the change id and restores the
 * revision before it, which holds the post as it was before the change:
 * its title, content and excerpt. The restore is guarded like any write,
 * and creates a revision of its own, labelled with the restore's label.
 */
final class RevisionRestorer {

	/**
	 * Restores the post as it was before one write, or before a change.
	 *
	 * With `undoes`, the op key of a content write, it restores the revision
	 * that write replaced. Blaze rolls back one write at a time, newest
	 * first, so each rollback undoes only its own write. Without it, it
	 * restores the post as it was before the first write of `change_id`.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $request {
	 *     The write.
	 *
	 *     @type string $expected_modified_gmt The post's `modified_gmt` when Blaze read it.
	 *     @type string $undoes                The op key of the write to undo, or ''.
	 *     @type string $change_id             The change to undo when `undoes` is empty.
	 *     @type string $op_key                 The restore's own op key.
	 * }
	 * @return array|\WP_Error
	 */
	public static function restore( \WP_Post $post, array $request ) {
		$refusal = Guard::refusal( $post, $request['expected_modified_gmt'] );
		if ( $refusal ) {
			return $refusal;
		}

		$undoes    = isset( $request['undoes'] ) ? (string) $request['undoes'] : '';
		$change_id = (string) $request['change_id'];
		$labelled  = '' !== $undoes ? self::revision_of_write( $post, $undoes ) : Revisions::labelled( $post->ID, $change_id );
		if ( is_wp_error( $labelled ) ) {
			return $labelled;
		}
		if ( ! $labelled ) {
			return new \WP_Error( 'searchsmith_change_not_found', __( 'No revision of this post is labelled with this change.', 'searchsmith' ), array( 'status' => 404 ) );
		}

		$before = Revisions::before( $post->ID, $labelled );
		if ( ! $before ) {
			return new \WP_Error( 'searchsmith_revision_gone', __( 'The revision from before this change no longer exists.', 'searchsmith' ), array( 'status' => 410 ) );
		}

		list( $restored, $revision_ids ) = RevisionLabeler::during(
			OpKeys::change_id_of( $request['op_key'] ),
			static function () use ( $before ) {
				return Guard::without_content_kses(
					static function () use ( $before ) {
						return wp_restore_post_revision( $before );
					}
				);
			}
		);
		if ( ! $restored || is_wp_error( $restored ) ) {
			return is_wp_error( $restored ) ? $restored : new \WP_Error( 'searchsmith_restore_failed', __( 'The revision could not be restored.', 'searchsmith' ), array( 'status' => 500 ) );
		}

		CachePurger::purge_post( $post->ID );

		$after  = get_post( $post->ID );
		$result = array(
			'id'                   => $after->ID,
			'modified_gmt'         => ContentEditor::modified( $after ),
			'change_id'            => $change_id,
			'undoes'               => '' !== $undoes ? $undoes : null,
			'op_key'               => (string) $request['op_key'],
			'restored_revision_id' => $before,
			'revision_ids'         => $revision_ids,
		);

		OpKeys::record( $request['op_key'], 'restore', $post->ID, $revision_ids ? $revision_ids[0] : $post->ID, $result );

		return $result;
	}

	/**
	 * The revision a content write created on the post.
	 *
	 * @param \WP_Post $post   The post.
	 * @param string   $op_key The write's op key.
	 * @return int|\WP_Error|null The revision id, a refusal, or null when no
	 *                            write with that op key touched the post.
	 */
	private static function revision_of_write( \WP_Post $post, $op_key ) {
		$found = OpKeys::find( $op_key );
		if ( null === $found || $found['post_id'] !== $post->ID ) {
			return null;
		}

		$object = get_post( $found['object_id'] );
		if ( $object && 'revision' === $object->post_type && (int) $object->post_parent === $post->ID ) {
			return $object->ID;
		}

		// Content writes always create a revision; only a pruned one is missing.
		if ( in_array( $found['kind'], array( 'operations', 'copy_blocks', 'restore' ), true ) ) {
			return new \WP_Error( 'searchsmith_revision_gone', __( 'The revision this write created no longer exists.', 'searchsmith' ), array( 'status' => 410 ) );
		}
		return new \WP_Error( 'searchsmith_not_a_content_write', __( 'This write did not change the post\'s content, so there is no revision to restore.', 'searchsmith' ), array( 'status' => 422 ) );
	}
}
