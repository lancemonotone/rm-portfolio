<?php
/**
 * Footer atom: legal / utility links (fail empty if unassigned).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if ( ! has_nav_menu( 'footer_legal' ) ) {
	return;
}
?>
<nav class="footer-legal" aria-label="<?php echo esc_attr__( 'Legal', 'rm-portfolio' ); ?>">
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'footer_legal',
			'container'      => false,
			'menu_class'     => 'nav-links',
			'fallback_cb'    => false,
			'depth'          => 1,
		)
	);
	?>
</nav>
