<?php
/**
 * Marks the revisions Blaze's edits create.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

defined( 'ABSPATH' ) || exit;

/**
 * While Blaze's edit runs, every revision WordPress creates is labelled with
 * Blaze's change id, so the site's history shows which changes Blaze made
 * and Blaze can find the revision to undo.
 */
final class RevisionLabeler {

	const META_KEY = '_searchsmith_change_id';

	/**
	 * The change id of the edit in progress, or null outside an edit.
	 *
	 * @var string|null
	 */
	private static $change_id = null;

	/**
	 * The revisions created during the edit in progress.
	 *
	 * @var int[]
	 */
	private static $revision_ids = array();

	/**
	 * Adds the hook.
	 */
	public static function register() {
		add_action( '_wp_put_post_revision', array( self::class, 'label' ) );
	}

	/**
	 * Runs a callback with every revision it creates labelled with a change id.
	 *
	 * @param string   $change_id Blaze's id for the change.
	 * @param callable $callback  The edit.
	 * @return array{0: mixed, 1: int[]} The callback's result and the ids of the revisions it created.
	 */
	public static function during( $change_id, callable $callback ) {
		self::$change_id    = $change_id;
		self::$revision_ids = array();

		try {
			$result = $callback();
			return array( $result, self::$revision_ids );
		} finally {
			self::$change_id    = null;
			self::$revision_ids = array();
		}
	}

	/**
	 * Labels a newly created revision.
	 *
	 * Uses add_metadata() directly: add_post_meta() would redirect the value
	 * from the revision to its parent post.
	 *
	 * @param int $revision_id The revision's post id.
	 */
	public static function label( $revision_id ) {
		if ( null === self::$change_id ) {
			return;
		}

		add_metadata( 'post', $revision_id, self::META_KEY, self::$change_id, true );
		self::$revision_ids[] = (int) $revision_id;
	}
}
