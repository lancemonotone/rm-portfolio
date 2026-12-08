<?php
/**
 * Main atom: post / page content (Fail Fast empty if none).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if ( is_singular() ) {
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	setup_postdata( $post );
	the_content();
	wp_reset_postdata();
	return;
}

rewind_posts();
if ( ! have_posts() ) {
	return;
}

while ( have_posts() ) {
	the_post();
	the_content();
}
