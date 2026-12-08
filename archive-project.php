<?php

/**
 * Project archive — grid of work cards (same markup as Home Work slider).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

use Rm_Blocks\Project_Card;

get_header();
?>
<main id="main">
	<div class="container entry">
		<?php
		$archive_title = post_type_archive_title('', false);
		if (is_string($archive_title) && '' !== $archive_title) :
		?>
			<div class="section-heading">
				<h2><?php echo esc_html($archive_title); ?></h2>
				<p class="section-instructions">Click image for gallery · Card for details</p>
			</div>
		<?php endif; ?>

		<?php if (have_posts()) : ?>
			<div class="work-grid">
				<?php
				while (have_posts()) {
					the_post();
					$post = get_post();
					if (! $post instanceof WP_Post) {
						continue;
					}
					if (! class_exists(Project_Card::class)) {
						continue;
					}
					$card = Project_Card::from_post($post);
					if (null === $card) {
						continue;
					}
					Project_Card::render($card);
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
