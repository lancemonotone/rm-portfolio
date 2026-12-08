<?php
/**
 * Footer atom: quick links menu (fail empty if unassigned).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if ( ! has_nav_menu( 'footer' ) ) {
	return;
}
?>
<nav class="footer-nav" aria-label="<?php echo esc_attr__( 'Footer', 'rm-portfolio' ); ?>">
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'container'      => false,
			'menu_class'     => 'nav-links',
			'fallback_cb'    => false,
			'depth'          => 1,
		)
	);
	?>
</nav>
