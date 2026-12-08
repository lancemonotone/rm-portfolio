<?php
/**
 * Main landmark + content atoms.
 *
 * Front page: section blocks own `.container` (Work full-bleed).
 * All other views: theme wraps title / content / project nav / gallery in `.container.entry`.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

$dir = __DIR__;
?>
<main id="main">
	<?php if ( is_front_page() ) : ?>
		<?php
		require $dir . '/title.php';
		require $dir . '/content.php';
		?>
	<?php else : ?>
		<div class="container entry">
			<?php
			require $dir . '/title.php';
			require $dir . '/content.php';
			require $dir . '/project-nav.php';
			require $dir . '/gallery.php';
			?>
		</div>
	<?php endif; ?>
</main>
