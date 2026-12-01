<?php
/**
 * Applies Blaze's edits to existing posts and pages, without overwriting a
 * person's work.
 *
 * @package Searchsmith
 */

namespace Searchsmith;

use Searchsmith\Seo\Fields;
use Searchsmith\Seo\Stores;

defined( 'ABSPATH' ) || exit;

/**
 * The guarded edit.
 *
 * WordPress's core REST API cannot refuse a write because the post changed
 * since the caller read it. Blaze sends the `modified_gmt` it read, and this
 * class checks it, checks that nobody has the post open in the editor, and
 * writes, all in the same request. A person saving during this request can
 * still slip in, because WordPress has no transaction around a post save;
 * that window lasts as long as this request, and Blaze's undo covers it.
 */
final class ContentEditor {

	/**
	 * Post fields Blaze may change, and the `wp_update_post()` key for each.
	 */
	const POST_FIELDS = array(
		'title'   => 'post_title',
		'content' => 'post_content',
		'excerpt' => 'post_excerpt',
	);

	/**
	 * Applies an edit.
	 *
	 * @param \WP_Post $post    The post to change.
	 * @param array    $request {
	 *     The edit.
	 *
	 *     @type string $expected_modified_gmt The post's `modified_gmt` when Blaze read it.
	 *     @type string $change_id             Blaze's id for this change.
	 *     @type string $title                 Optional new title.
	 *     @type string $content               Optional new content.
	 *     @type string $excerpt               Optional new excerpt.
	 *     @type array  $seo                   Optional SEO fields; see Fields.
	 * }
	 * @return array|\WP_Error The result, or why the edit was refused.
	 */
	public static function edit( \WP_Post $post, array $request ) {
		$refusal = self::refusal( $post, $request );
		if ( $refusal ) {
			return $refusal;
		}

		$seo   = isset( $request['seo'] ) ? Fields::sanitize( (array) $request['seo'] ) : array();
		$store = Stores::current();

		$update = array( 'ID' => $post->ID );
		foreach ( self::POST_FIELDS as $field => $column ) {
			if ( array_key_exists( $field, $request ) ) {
				$update[ $column ] = (string) $request[ $field ];
			}
		}

		list( $result, $revision_ids ) = RevisionLabeler::during(
			(string) $request['change_id'],
			static function () use ( $post, $seo, $store, $update ) {
				// SEO fields first: saving the post afterwards lets SEO plugins
				// that cache derived data (Yoast's indexables) rebuild it.
				if ( $seo && $store ) {
					$store->write( $post->ID, $seo );
				}

				// wp_update_post() unslashes its input, so slash it first.
				// Saving even when only SEO fields changed bumps modified_gmt,
				// which keeps Blaze's next version check meaningful.
				return wp_update_post( wp_slash( $update ), true );
			}
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		CachePurger::purge_post( $post->ID );

		$saved = get_post( $post->ID );
		return array(
			'id'           => $saved->ID,
			'modified_gmt' => self::rfc3339( $saved->post_modified_gmt ),
			'change_id'    => (string) $request['change_id'],
			'revision_ids' => $revision_ids,
			'seo'          => $store ? $store->read( $saved->ID ) : null,
		);
	}

	/**
	 * Formats a GMT database date the way the core REST API does.
	 *
	 * @param string $mysql_date Date in `Y-m-d H:i:s`.
	 * @return string
	 */
	public static function rfc3339( $mysql_date ) {
		return mysql_to_rfc3339( $mysql_date );
	}

	/**
	 * Why the edit must not happen, or null when it may.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $request The edit.
	 * @return \WP_Error|null
	 */
	private static function refusal( \WP_Post $post, array $request ) {
		if ( 'trash' === $post->post_status ) {
			return new \WP_Error( 'searchsmith_trashed', __( 'The post is in the trash.', 'searchsmith' ), array( 'status' => 409 ) );
		}

		$expected = self::parse_gmt( isset( $request['expected_modified_gmt'] ) ? (string) $request['expected_modified_gmt'] : '' );
		if ( null === $expected ) {
			return new \WP_Error( 'searchsmith_invalid_version', __( 'expected_modified_gmt is not a valid date.', 'searchsmith' ), array( 'status' => 400 ) );
		}
		if ( $expected !== $post->post_modified_gmt ) {
			return new \WP_Error(
				'searchsmith_stale',
				__( 'The post changed since it was read.', 'searchsmith' ),
				array(
					'status'       => 409,
					'modified_gmt' => self::rfc3339( $post->post_modified_gmt ),
				)
			);
		}

		if ( ! function_exists( 'wp_check_post_lock' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		$editing_user = wp_check_post_lock( $post->ID );
		if ( $editing_user ) {
			return new \WP_Error( 'searchsmith_locked', __( 'Someone has the post open in the editor.', 'searchsmith' ), array( 'status' => 423 ) );
		}

		if ( array_key_exists( 'content', $request ) ) {
			$builder = Environment::builder_for_post( $post->ID );
			if ( $builder ) {
				return new \WP_Error(
					'searchsmith_builder_page',
					__( 'The post is built with a page builder, so its content cannot be edited here.', 'searchsmith' ),
					array(
						'status'  => 409,
						'builder' => $builder,
					)
				);
			}
		}

		if ( ! empty( $request['seo'] ) && null === Stores::current() ) {
			return new \WP_Error(
				'searchsmith_seo_unsupported',
				__( 'The active SEO plugin is not supported yet.', 'searchsmith' ),
				array(
					'status'     => 422,
					'seo_plugin' => Environment::seo_plugin(),
				)
			);
		}

		return null;
	}

	/**
	 * Parses a date as UTC unless it names its own offset, and returns it in
	 * the database's `Y-m-d H:i:s` format.
	 *
	 * @param string $value Date such as `2026-11-16T10:00:00`.
	 * @return string|null
	 */
	private static function parse_gmt( $value ) {
		if ( '' === $value ) {
			return null;
		}
		try {
			$date = new \DateTimeImmutable( $value, new \DateTimeZone( 'UTC' ) );
		} catch ( \Exception $e ) {
			return null;
		}
		return $date->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}
}
