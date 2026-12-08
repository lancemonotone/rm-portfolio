<?php
/**
 * Header atom: primary navigation (fail empty if menu unassigned).
 *
 * Hybrid IA: assign Custom Links like `/#work` for front sections and normal
 * Pages for internal URLs in the same Primary menu (not a JS SPA).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

if ( ! has_nav_menu( 'primary' ) ) {
	return;
}
?>
<nav id="primary-nav" aria-label="<?php echo esc_attr__( 'Primary', 'rm-portfolio' ); ?>">
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'nav-links',
			'fallback_cb'    => false,
			'depth'          => 2,
		)
	);
	?>
</nav>
