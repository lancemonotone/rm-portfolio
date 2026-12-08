<?php
/**
 * Footer: nav menu locations.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Registers footer menu locations.
 */
final class Footer {

	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'register_nav_menus' ) );
	}

	public function register_nav_menus(): void {
		register_nav_menus(
			array(
				'footer'       => __( 'Footer — Quick links', 'rm-portfolio' ),
				'footer_legal' => __( 'Footer — Legal / utility links', 'rm-portfolio' ),
			)
		);
	}
}

new Footer();
