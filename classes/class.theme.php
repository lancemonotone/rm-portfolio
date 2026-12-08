<?php

/**
 * Theme supports, body classes, SVG uploads, comments UI removal (pages/CPT-first; no blog).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Registers theme supports and filters.
 */
final class Theme {

	public function __construct() {
		add_action('after_setup_theme', array($this, 'add_theme_support'));
		add_filter('body_class', array($this, 'add_body_classes'));
		add_filter('upload_mimes', array($this, 'add_svg_upload_support'));
		add_action('admin_init', array($this, 'disable_admin_comments'));
		add_action('pre_get_posts', array($this, 'project_archive_query'));
	}

	public function add_theme_support(): void {
		add_theme_support('title-tag');
		add_theme_support('post-thumbnails');
		add_theme_support('editor-styles');
		add_theme_support('responsive-embeds');
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
			)
		);

		add_filter('comments_open', '__return_false', 20, 2);
		add_filter('pings_open', '__return_false', 20, 2);
		add_filter('comments_array', '__return_empty_array', 10, 2);

		add_action(
			'admin_menu',
			static function (): void {
				remove_menu_page('edit-comments.php');
				remove_menu_page('edit.php');
			}
		);

		add_action(
			'admin_menu',
			static function (): void {
				global $menu;
				if (! is_array($menu)) {
					return;
				}

				$page_slug  = 'edit.php?post_type=page';
				$media_slug = 'upload.php';

				$page_row  = null;
				$media_row = null;
				foreach ($menu as $k => $row) {
					if (! is_array($row) || ! isset($row[2])) {
						continue;
					}
					$slug = (string) $row[2];
					if ($slug === $page_slug) {
						$page_row = $row;
						unset($menu[$k]);
						continue;
					}
					if ($slug === $media_slug) {
						$media_row = $row;
						unset($menu[$k]);
					}
				}

				if (is_array($page_row)) {
					$menu['10'] = $page_row;
				}
				if (is_array($media_row)) {
					$menu['10.1'] = $media_row;
				}
			},
			1000
		);

		add_action(
			'admin_bar_menu',
			static function ($wp_admin_bar): void {
				if ($wp_admin_bar instanceof \WP_Admin_Bar) {
					$wp_admin_bar->remove_node('comments');
					$wp_admin_bar->remove_node('new-post');
				}
			},
			999
		);
	}

	public function disable_admin_comments(): void {
		global $pagenow;

		if ('edit-comments.php' === $pagenow) {
			wp_safe_redirect(admin_url());
			exit;
		}

		remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');

		foreach (get_post_types() as $post_type) {
			if (post_type_supports($post_type, 'comments')) {
				remove_post_type_support($post_type, 'comments');
				remove_post_type_support($post_type, 'trackbacks');
			}
		}
	}

	/**
	 * Project archive: show all projects (portfolio-scale set).
	 */
	public function project_archive_query( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( ! $query->is_post_type_archive( 'project' ) ) {
			return;
		}
		$query->set( 'posts_per_page', -1 );
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
	}

	/**
	 * @param list<string> $classes Body classes.
	 * @return list<string>
	 */
	public function add_body_classes(array $classes): array {
		if (is_page_template()) {
			$slug = get_page_template_slug();
			if (is_string($slug) && '' !== $slug) {
				$classes[] = 'page-template-' . sanitize_html_class(str_replace('.php', '', $slug));
			}
		}

		if (isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
			$classes[] = str_replace('.', '-', sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])));
		}

		if (defined('CURRENT_LANG') && is_string(CURRENT_LANG)) {
			$classes[] = 'lang-' . sanitize_html_class(CURRENT_LANG);
		}

		return $classes;
	}

	/**
	 * @param array<string, string> $mimes Mime types.
	 * @return array<string, string>
	 */
	public function add_svg_upload_support(array $mimes): array {
		$mimes['svg'] = 'image/svg+xml';
		return $mimes;
	}
}

new Theme();
