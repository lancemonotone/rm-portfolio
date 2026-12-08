<?php
/**
 * Header atom: mobile nav toggle (visible below 768px via CSS).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);
?>
<button
	type="button"
	class="mobile-toggle"
	data-mobile-toggle
	aria-expanded="false"
	aria-controls="primary-nav"
	aria-label="<?php echo esc_attr__( 'Toggle navigation menu', 'rm-portfolio' ); ?>"
>
	<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path fill="currentColor" d="M4 6.75h16v1.5H4v-1.5zm0 4.75h16v1.5H4v-1.5zm0 4.75h16v1.5H4v-1.5z"/>
	</svg>
</button>
