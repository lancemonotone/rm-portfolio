<?php
/**
 * Header assembler — requires atom partials only.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

$dir = __DIR__;
?>
<header class="site-header">
	<div class="container header-inner">
		<?php require $dir . '/logo.php'; ?>
		<div class="header-nav-row">
			<?php require $dir . '/mobile-toggle.php'; ?>
			<?php require $dir . '/nav.php'; ?>
		</div>
	</div>
</header>
