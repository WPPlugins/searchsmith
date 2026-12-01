<?php
/**
 * Checks and cleans the blocks Blaze asks to add to a post.
 *
 * @package Searchsmith
 */

namespace Searchsmith\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Blaze builds new blocks' markup itself, from text the owner saw on Plan.
 * The connector still accepts only paragraphs, headings and lists, keeps
 * only the attributes those blocks need, and passes their HTML through
 * `wp_kses_post()`.
 */
final class NewBlocks {

	/**
	 * Accepted blocks and the attributes kept for each.
	 */
	const ALLOWED = array(
		'core/paragraph' => array(),
		'core/heading'   => array( 'level' ),
		'core/list'      => array( 'ordered' ),
		'core/list-item' => array(),
	);

	/**
	 * Blocks that may appear at the top of what Blaze sends.
	 */
	const TOP_LEVEL = array( 'core/paragraph', 'core/heading', 'core/list' );

	/**
	 * Parses and cleans blocks.
	 *
	 * @param string|string[] $markup Serialized blocks, as one string or one string per block.
	 * @return array[]|\WP_Error Parsed blocks ready to insert.
	 */
	public static function prepare( $markup ) {
		$markup = is_array( $markup ) ? implode( "\n\n", array_map( 'strval', $markup ) ) : (string) $markup;

		$blocks = array();
		foreach ( parse_blocks( $markup ) as $block ) {
			if ( Tree::is_separator( $block ) ) {
				continue;
			}
			if ( ! in_array( $block['blockName'], self::TOP_LEVEL, true ) ) {
				return self::refusal( $block['blockName'] );
			}
			$clean = self::clean( $block );
			if ( is_wp_error( $clean ) ) {
				return $clean;
			}
			$blocks[] = $clean;
		}

		if ( ! $blocks ) {
			return new \WP_Error( 'searchsmith_no_blocks', __( 'No blocks to insert.', 'searchsmith' ), array( 'status' => 400 ) );
		}
		return $blocks;
	}

	/**
	 * Cleans one block and its inner blocks.
	 *
	 * @param array $block Parsed block.
	 * @return array|\WP_Error
	 */
	private static function clean( array $block ) {
		$name = $block['blockName'];
		if ( ! isset( self::ALLOWED[ $name ] ) ) {
			return self::refusal( $name );
		}

		$children = array(
			'core/list'      => 'core/list-item',
			'core/list-item' => 'core/list',
		);
		$inner    = array();
		foreach ( $block['innerBlocks'] as $child ) {
			if ( ! isset( $children[ $name ] ) || $children[ $name ] !== $child['blockName'] ) {
				return self::refusal( $child['blockName'] );
			}
			$clean = self::clean( $child );
			if ( is_wp_error( $clean ) ) {
				return $clean;
			}
			$inner[] = $clean;
		}

		$attrs = array_intersect_key( (array) $block['attrs'], array_flip( self::ALLOWED[ $name ] ) );
		if ( isset( $attrs['level'] ) ) {
			$attrs['level'] = min( 6, max( 1, (int) $attrs['level'] ) );
		}
		if ( isset( $attrs['ordered'] ) ) {
			$attrs['ordered'] = (bool) $attrs['ordered'];
		}

		$content = array();
		foreach ( $block['innerContent'] as $part ) {
			if ( null === $part ) {
				$content[] = null;
				continue;
			}
			if ( Text::has_registered_shortcode( $part ) ) {
				return new \WP_Error( 'searchsmith_shortcode_in_new_block', __( 'New blocks may not contain shortcodes.', 'searchsmith' ), array( 'status' => 422 ) );
			}
			$content[] = wp_kses_post( $part );
		}

		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => $inner,
			'innerHTML'    => implode( '', array_filter( $content, 'is_string' ) ),
			'innerContent' => $content,
		);
	}

	/**
	 * Refuses a block type.
	 *
	 * @param string|null $name Block name.
	 * @return \WP_Error
	 */
	private static function refusal( $name ) {
		return new \WP_Error(
			'searchsmith_block_type_not_allowed',
			__( 'Only paragraphs, headings and lists can be inserted.', 'searchsmith' ),
			array(
				'status' => 422,
				'type'   => null === $name ? 'core/freeform' : $name,
			)
		);
	}
}
