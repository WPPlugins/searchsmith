<?php
/**
 * Routes for one post or page: reading its SEO fields and editing it.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Rest;

use Searchsmith\ContentEditor;
use Searchsmith\Environment;
use Searchsmith\Plugin;
use Searchsmith\Seo\Fields;
use Searchsmith\Seo\Stores;

defined( 'ABSPATH' ) || exit;

/**
 * `GET /content/{id}/seo` and `POST /content/{id}/edit`.
 */
final class ContentController {

	/**
	 * Registers the routes.
	 */
	public function register_routes() {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/content/(?P<id>\d+)/seo',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'read_seo' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'args'                => array( 'id' => array( 'type' => 'integer' ) ),
			)
		);

		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/content/(?P<id>\d+)/edit',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'edit' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'args'                => array(
					'id'                    => array( 'type' => 'integer' ),
					'expected_modified_gmt' => array(
						'type'     => 'string',
						'required' => true,
					),
					'change_id'             => array(
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^[A-Za-z0-9_-]{1,64}$',
					),
					'title'                 => array( 'type' => 'string' ),
					'content'               => array( 'type' => 'string' ),
					'excerpt'               => array( 'type' => 'string' ),
					'seo'                   => Fields::schema(),
				),
			)
		);
	}

	/**
	 * Whether the caller may edit this post. A missing post is left to the
	 * handler, which answers 404, as long as the caller can edit posts at all.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_edit( \WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post ) {
			return current_user_can( 'edit_posts' );
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Returns a post's SEO fields and what the connector knows about it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function read_seo( \WP_REST_Request $request ) {
		$post = $this->supported_post( (int) $request['id'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$store = Stores::current();
		return rest_ensure_response(
			array(
				'id'           => $post->ID,
				'post_type'    => $post->post_type,
				'modified_gmt' => ContentEditor::rfc3339( $post->post_modified_gmt ),
				'seo_plugin'   => Environment::seo_plugin(),
				'supported'    => null !== $store,
				'builder'      => Environment::builder_for_post( $post->ID ),
				'seo'          => $store ? $store->read( $post->ID ) : null,
			)
		);
	}

	/**
	 * Applies a guarded edit.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function edit( \WP_REST_Request $request ) {
		$post = $this->supported_post( (int) $request['id'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$params = array_intersect_key(
			$request->get_params(),
			array_flip( array( 'expected_modified_gmt', 'change_id', 'title', 'content', 'excerpt', 'seo' ) )
		);

		$result = ContentEditor::edit( $post, $params );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * The post, when it exists and is a kind of content Blaze manages: a
	 * public post type shown in the REST API, other than attachments.
	 *
	 * @param int $id Post id.
	 * @return \WP_Post|\WP_Error
	 */
	private function supported_post( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'revision' === $post->post_type ) {
			return new \WP_Error( 'searchsmith_not_found', __( 'No such post.', 'searchsmith' ), array( 'status' => 404 ) );
		}

		$type = get_post_type_object( $post->post_type );
		if ( ! $type || 'attachment' === $post->post_type || ! $type->public || ! $type->show_in_rest ) {
			return new \WP_Error( 'searchsmith_unsupported_type', __( 'This kind of post is not managed by Blaze.', 'searchsmith' ), array( 'status' => 400 ) );
		}

		return $post;
	}
}
