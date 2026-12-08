<?php
/**
 * Header: nav menus, skip link, custom logo.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Registers menus / custom logo and outputs skip link.
 */
final class Header {

	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'register' ) );
		add_action( 'wp_body_open', array( $this, 'skip_link' ), 5 );
		add_filter( 'get_custom_logo', array( $this, 'custom_logo_logo_class' ) );
		add_filter( 'nav_menu_css_class', array( $this, 'strip_current_from_section_hashes' ), 10, 2 );
	}

	/**
	 * Front-page section hashes (`/#work`) must not all look “current”.
	 * Scroll-spy owns highlight via aria-current on the link.
	 *
	 * @param string[] $classes Menu item classes.
	 * @param object   $item    Menu item.
	 * @return string[]
	 */
	public function strip_current_from_section_hashes( array $classes, $item ): array {
		$url = ( is_object( $item ) && isset( $item->url ) ) ? (string) $item->url : '';
		if ( $url === '' || ! str_contains( $url, '#' ) ) {
			return $classes;
		}

		$strip = array(
			'current-menu-item',
			'current_page_item',
			'current-menu-ancestor',
			'current-menu-parent',
			'current_page_parent',
			'current_page_ancestor',
		);

		return array_values( array_diff( $classes, $strip ) );
	}

	/**
	 * Add `logo` class on the custom logo anchor for shared header CSS hooks.
	 */
	public function custom_logo_logo_class( string $html ): string {
		if ( '' === $html || preg_match( '/\blogo\b/', $html ) ) {
			return $html;
		}
		return (string) preg_replace( '/class="custom-logo-link"/', 'class="custom-logo-link logo"', $html, 1 );
	}

	public function register(): void {
		register_nav_menus(
			array(
				'primary' => __( 'Primary (header)', 'rm-portfolio' ),
			)
		);

		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 360,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
	}

	/**
	 * Site logo: Customizer Site Logo only (no theme file fallback).
	 *
	 * @param string $anchor_class Space-separated classes on the home link.
	 */
	public static function site_logo_anchor_html( string $anchor_class ): string {
		$home = home_url( '/' );

		if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
			$id  = (int) get_theme_mod( 'custom_logo' );
			$img = wp_get_attachment_image( $id, 'full', false, array( 'class' => 'custom-logo' ) );
			if ( is_string( $img ) && $img !== '' ) {
				return sprintf(
					'<a href="%s" class="%s" rel="home">%s</a>',
					esc_url( $home ),
					esc_attr( $anchor_class ),
					$img
				);
			}
		}

		return '';
	}

	public function skip_link(): void {
		echo '<a href="#main" class="skip-link">' . esc_html__( 'Skip to main content', 'rm-portfolio' ) . '</a>';
	}
}

new Header();
