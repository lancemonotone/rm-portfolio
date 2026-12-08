<?php
/**
 * Registers the top-level ACF Options page (site options).
 *
 * Field groups attach to `options_page` matching {@see Constants::SLUG}.
 * Plugins add fields to this page (or load JSON that targets the same slug).
 *
 * `apply_filters( 'rm_portfolio_acf_options_parent_slug', '' )` returns the
 * registered slug when available.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Owns the site options top-level admin screen (ACF options page).
 */
final class Acf_Site_Options {

	/**
	 * Validated slug from {@see acf_add_options_page()} return value.
	 *
	 * @var string|null
	 */
	private static ?string $parent_slug = null;

	public function __construct() {
		add_action( 'acf/init', array( $this, 'register_parent' ), 5 );
		add_filter( 'rm_portfolio_acf_options_parent_slug', array( $this, 'filter_parent_slug' ), 10, 1 );
		add_action( 'admin_menu', array( $this, 'insert_separator_below_site_options' ), 100 );
		add_action( 'admin_menu', array( $this, 'rename_first_submenu_to_settings' ), 999 );
	}

	/**
	 * Visual separator between site options (position 1) and Dashboard (position 2).
	 */
	public function insert_separator_below_site_options(): void {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return;
		}

		$menu['1.96'] = array( '', 'read', 'separator-rm-portfolio-dashboard', '', 'wp-menu-separator' );
	}

	/**
	 * WordPress mirrors the parent as the first submenu item; relabel it to "Settings"
	 * without changing the top-level menu title.
	 */
	public function rename_first_submenu_to_settings(): void {
		global $submenu;

		$slug = Constants::SLUG;
		if ( ! isset( $submenu[ $slug ][0] ) || ! is_array( $submenu[ $slug ][0] ) ) {
			return;
		}

		$row = $submenu[ $slug ][0];
		if ( isset( $row[2] ) && $slug === $row[2] ) {
			$submenu[ $slug ][0][0] = __( 'Settings', 'rm-portfolio' );
		}
	}

	public function register_parent(): void {
		if ( ! function_exists( 'acf_add_options_page' ) ) {
			return;
		}

		$result = acf_add_options_page(
			array(
				'page_title' => __( 'Site Settings', 'rm-portfolio' ),
				'menu_title' => __( 'Site Settings', 'rm-portfolio' ),
				'menu_slug'  => Constants::SLUG,
				'capability' => 'manage_options',
				'redirect'   => false,
				'position'   => 1,
				'icon_url'   => 'dashicons-admin-site-alt3',
			)
		);

		if ( is_array( $result ) && ! empty( $result['menu_slug'] ) ) {
			self::$parent_slug = (string) $result['menu_slug'];
		}
	}

	/**
	 * @param string $unused Default from callers; ignored when site options registered.
	 */
	public function filter_parent_slug( string $unused ): string {
		return self::$parent_slug ?? '';
	}
}

new Acf_Site_Options();
