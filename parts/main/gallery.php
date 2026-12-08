<?php
/**
 * Shared masonry gallery after singular content (Fail Fast if none).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if ( ! class_exists( \Rm_Blocks\Media_Gallery::class ) || ! function_exists( 'get_field' ) ) {
	return;
}

if ( ! is_singular() ) {
	return;
}

$post = get_queried_object();
if ( ! $post instanceof WP_Post ) {
	return;
}

$images     = array();
$group      = '';
$exclude_id = 0;

if ( 'project' === $post->post_type ) {
	$raw = get_field( 'project_gallery', $post->ID );
	$images = is_array( $raw ) ? $raw : array();
	$group  = 'gallery-' . (int) $post->ID;
	$exclude_id = (int) get_post_thumbnail_id( $post );
} elseif ( is_page( 'photography' ) ) {
	$raw = get_field( 'page_gallery', $post->ID );
	$images = is_array( $raw ) ? $raw : array();
	$group  = 'gallery-page-' . (int) $post->ID;
} else {
	return;
}

\Rm_Blocks\Media_Gallery::render( $images, $group, $exclude_id );
