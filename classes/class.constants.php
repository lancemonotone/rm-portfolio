<?php
/**
 * Theme path constants.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Defines THEME_* and CURRENT_LANG on after_setup_theme priority 0.
 */
final class Constants {

	/**
	 * Theme slug: script/style handles, ACF options menu slug, text domain.
	 */
	public const SLUG = 'rm-portfolio';

	/**
	 * Google Fonts: Newsreader (display), IBM Plex Sans (UI/body), IBM Plex Mono (sparing).
	 */
	public const GOOGLE_FONTS_CSS = 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:ital,wght@0,400;0,500&family=IBM+Plex+Sans:ital,wght@0,400;0,500;0,600;1,400&family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&display=swap';

	public string $assets      = '/assets';
	public string $build       = '/assets/build';
	public string $layouts     = '/layouts';
	public string $admin_build = '/assets/build-admin';
	public string $classes     = '/classes';

	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'add_constants' ), 0 );
	}

	public function add_constants(): void {
		define( 'THEME_PATH', get_template_directory() );
		define( 'THEME_ASSETS_PATH', get_template_directory() . $this->assets );
		define( 'THEME_ASSETS_URI', get_template_directory_uri() . $this->assets );
		define( 'THEME_BUILD_PATH', get_template_directory() . $this->build );
		define( 'THEME_BUILD_URI', get_template_directory_uri() . $this->build );
		define( 'THEME_LAYOUT_PATH', get_template_directory() . $this->layouts );
		define( 'THEME_LAYOUT_URI', get_template_directory_uri() . $this->layouts );
		define( 'THEME_ADMIN_BUILD_PATH', get_template_directory() . $this->admin_build );
		define( 'THEME_ADMIN_BUILD_URI', get_template_directory_uri() . $this->admin_build );
		define( 'THEME_CLASSES_PATH', get_template_directory() . $this->classes );
		define( 'THEME_CLASSES_URI', get_template_directory_uri() . $this->classes );
		$wpml_lang = apply_filters( 'wpml_current_language', null );
		define( 'CURRENT_LANG', $wpml_lang ? (string) $wpml_lang : 'en' );
	}
}

new Constants();
