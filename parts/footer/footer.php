<?php
/**
 * Footer assembler — requires atom partials only.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

$dir = __DIR__;
?>
<footer class="site-footer">
	<div class="container">
		<?php
		require $dir . '/nav.php';
		require $dir . '/legal-nav.php';
		require $dir . '/copyright.php';
		?>
	</div>
</footer>
