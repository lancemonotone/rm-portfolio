<?php

/**
 * Main atom: singular title (non-pages). Fail empty on pages / non-singular.
 *
 * Projects with a featured image: image is the visual title; project name
 * stays the accessible name via img alt inside the h1. Optional project_color
 * paints a full-width field behind a centered image.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if (! is_singular() || is_page()) {
	return;
}

$post = get_queried_object();
if (! $post instanceof WP_Post) {
	return;
}

$title = get_the_title($post);
if ('' === $title) {
	return;
}

$is_project_image = ('project' === $post->post_type && ! post_password_required($post) && has_post_thumbnail($post));
?>
<?php if ($is_project_image) : ?>
	<?php
	$classes = array( 'entry-title', 'entry-title-image' );
	$style   = '';

	if (function_exists('get_field')) {
		$raw_color = get_field('project_color', $post->ID);
		$color     = is_string($raw_color) ? sanitize_hex_color($raw_color) : null;
		if (is_string($color) && '' !== $color) {
			$classes[] = 'has-project-color';
			$style     = '--project-color:' . $color;
		}
	}
	?>
	<h1
		class="<?php echo esc_attr(implode(' ', $classes)); ?>"
		<?php echo '' !== $style ? ' style="' . esc_attr($style) . '"' : ''; ?>
	>
		<?php
		echo get_the_post_thumbnail(
			$post,
			'large',
			array(
				'alt'      => $title,
				'loading'  => 'eager',
				'decoding' => 'async',
			)
		);
		?>
	</h1>
<?php else : ?>
	<h1 class="entry-title"><?php echo esc_html($title); ?></h1>
<?php endif; ?>
