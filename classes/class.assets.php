<?php

/**
 * Theme asset build + enqueue. No jQuery deps (project rule).
 *
 * On `init` (priority 5), missing bundles are concatenated from ordered manifests under
 * `assets/src/`, minified in PHP, and written to `assets/build/`. Debug mode enqueues
 * raw sources instead.
 *
 * Handles and site-options paths derive from {@see Constants::SLUG}.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/** @see file docblock for build methodology */
final class Assets {

	private bool $debug;

	private string $theme_path;

	private string $theme_url;

	private string $build_path;

	private string $build_url;

	public function __construct() {
		// Local: enqueue src CSS/JS so each save + BrowserSync full reload picks up changes.
		// (Built min.css + injectChanges was inconsistent with ?ver= and partial paths.)
		$this->debug      = true; //function_exists('wp_get_environment_type') && 'local' === wp_get_environment_type();
		$this->theme_path = get_stylesheet_directory();
		$this->theme_url  = get_stylesheet_directory_uri();
		$this->build_path = $this->theme_path . '/assets/build';
		$this->build_url  = $this->theme_url . '/assets/build';

		add_action('init', array($this, 'maybe_build_assets'), 5);
		add_action('after_setup_theme', array($this, 'register_editor_canvas_stylesheets'), 11);
		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
		add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_browser_sync'), 100);
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'), 10, 1);
		add_action('admin_enqueue_scripts', array($this, 'maybe_enqueue_browser_sync'), 100);
		add_filter('wp_resource_hints', array($this, 'resource_hints_google_fonts'), 10, 2);

		add_action('wp_enqueue_scripts', array($this, 'remove_wp_block_library_css'), 100);
	}

	public function remove_wp_block_library_css(): void {
		wp_dequeue_style('wp-block-library');
		wp_dequeue_style('wp-block-library-theme');
	}

	/**
	 * DNS prefetch for Google Fonts when a font URL is configured.
	 *
	 * @param list<string> $urls          URLs to print for relation type.
	 * @param string       $relation_type One of `wp_dependencies` relation types.
	 * @return list<string>
	 */
	public function resource_hints_google_fonts(array $urls, string $relation_type): array {
		if ('' === Constants::GOOGLE_FONTS_CSS) {
			return $urls;
		}
		if ('dns-prefetch' === $relation_type) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = 'https://fonts.gstatic.com';
		}
		return $urls;
	}

	private function enqueue_google_fonts(): void {
		if ('' === Constants::GOOGLE_FONTS_CSS) {
			return;
		}
		wp_enqueue_style(
			Constants::SLUG . '-fonts',
			Constants::GOOGLE_FONTS_CSS,
			array(),
			null
		);
	}

	/**
	 * Registers styles for the block editor content iframe.
	 */
	public function register_editor_canvas_stylesheets(): void {
		if ($this->debug) {
			$styles = array();
			if ('' !== Constants::GOOGLE_FONTS_CSS) {
				$styles[] = Constants::GOOGLE_FONTS_CSS;
			}

			$css_manifest = $this->theme_path . '/assets/src/css/index.php';
			if (is_file($css_manifest)) {
				$config = include $css_manifest;
				if (is_array($config)) {
					foreach ($config as $relative_path) {
						if (! is_string($relative_path) || '' === $relative_path) {
							continue;
						}
						$relative_path = str_replace('\\', '/', $relative_path);
						if (is_file($this->theme_path . '/assets/src/css/' . $relative_path)) {
							$styles[] = 'assets/src/css/' . $relative_path;
						}
					}
				}
			}

			$editor_extra_manifest = $this->theme_path . '/assets/src/css/editor-extra/index.php';
			if (is_file($editor_extra_manifest)) {
				$config = include $editor_extra_manifest;
				if (is_array($config)) {
					foreach ($config as $relative_path) {
						if (! is_string($relative_path) || '' === $relative_path) {
							continue;
						}
						$relative_path = str_replace('\\', '/', $relative_path);
						if (is_file($this->theme_path . '/assets/src/css/editor-extra/' . $relative_path)) {
							$styles[] = 'assets/src/css/editor-extra/' . $relative_path;
						}
					}
				}
			}

			if (array() !== $styles) {
				add_editor_style($styles);
			}
			return;
		}

		$editor_stack = array();
		if ('' !== Constants::GOOGLE_FONTS_CSS) {
			$editor_stack[] = Constants::GOOGLE_FONTS_CSS;
		}
		$editor_stack[] = 'assets/build/css/theme.min.css';
		$editor_stack[] = 'assets/build/css/style-editor-extra.css';
		add_editor_style($editor_stack);
	}

	public function maybe_build_assets(): void {
		if ($this->debug) {
			return;
		}

		if (! is_dir($this->build_path)) {
			wp_mkdir_p($this->build_path);
		}

		$this->build_theme_styles();
		$this->build_editor_canvas_styles();
		$this->build_theme_scripts();
		$this->build_admin_styles();
		$this->build_admin_scripts();
		$this->build_site_options_assets();
	}

	private function build_theme_styles(): void {
		$source_dir  = $this->theme_path . '/assets/src/css';
		$build_file  = $this->build_path . '/css/theme.min.css';
		$config_file = $source_dir . '/index.php';

		if (! is_dir($source_dir)) {
			return;
		}

		$css_files = $this->discover_css_files($source_dir);
		if (empty($css_files)) {
			return;
		}

		$sources_for_rebuild = $css_files;
		if (file_exists($config_file)) {
			$sources_for_rebuild[] = $config_file;
		}
		$sources_for_rebuild = array_values(array_unique($sources_for_rebuild));

		if ($this->needs_rebuild($build_file, $sources_for_rebuild)) {
			$css_content  = $this->concatenate_files($css_files);
			$minified_css = $this->minify_css($css_content);
			wp_mkdir_p(dirname($build_file));
			file_put_contents($build_file, $minified_css);
		}
	}

	private function build_editor_canvas_styles(): void {
		$extra_dir = $this->theme_path . '/assets/src/css/editor-extra';

		$extra_files = $this->load_editor_manifest_strict($extra_dir);

		$extra_config = $extra_dir . '/index.php';
		$extra_out    = $this->build_path . '/css/style-editor-extra.css';

		$extra_sources = array_merge($extra_files, array($extra_config));

		if ($this->needs_rebuild($extra_out, $extra_sources)) {
			$css = $this->minify_css($this->concatenate_files($extra_files, true));
			wp_mkdir_p(dirname($extra_out));
			file_put_contents($extra_out, $css);
		}
	}

	/**
	 * @return list<string>
	 */
	private function load_editor_manifest_strict(string $manifest_dir): array {
		$config_file = $manifest_dir . '/index.php';
		if (! is_file($config_file)) {
			throw new \RuntimeException('Editor CSS manifest missing: ' . $config_file);
		}

		$config = include $config_file;
		if (! is_array($config)) {
			throw new \RuntimeException('Editor CSS manifest must return array: ' . $config_file);
		}

		$files = array();
		foreach ($config as $relative_path) {
			if (! is_string($relative_path) || '' === $relative_path) {
				throw new \RuntimeException('Invalid editor CSS manifest entry in ' . $config_file);
			}
			$relative_path = str_replace('\\', '/', $relative_path);
			$full_path     = $manifest_dir . '/' . $relative_path;
			if (! is_file($full_path)) {
				throw new \RuntimeException('Editor CSS source missing: ' . $full_path);
			}
			$files[] = $full_path;
		}

		return $files;
	}

	private function build_theme_scripts(): void {
		$source_dir  = $this->theme_path . '/assets/src/js';
		$build_file  = $this->build_path . '/js/theme.min.js';
		$config_file = $source_dir . '/index.php';

		if (! is_dir($source_dir)) {
			return;
		}

		$js_files = $this->discover_js_files($source_dir);
		if (empty($js_files)) {
			return;
		}

		$sources_for_rebuild = $js_files;
		if (file_exists($config_file)) {
			$sources_for_rebuild[] = $config_file;
		}
		$sources_for_rebuild = array_values(array_unique($sources_for_rebuild));

		if ($this->needs_rebuild($build_file, $sources_for_rebuild)) {
			$js_content  = $this->concatenate_files($js_files);
			$minified_js = $this->minify_js($js_content);
			wp_mkdir_p(dirname($build_file));
			file_put_contents($build_file, $minified_js);
		}
	}

	private function build_admin_styles(): void {
		$source_dir = $this->theme_path . '/assets/src/admin/css';
		$build_file = $this->build_path . '/css/admin.min.css';

		if (! is_dir($source_dir)) {
			return;
		}

		$css_files = $this->discover_css_files($source_dir);
		if (empty($css_files)) {
			return;
		}

		if ($this->needs_rebuild($build_file, $css_files)) {
			$css_content  = $this->concatenate_files($css_files);
			$minified_css = $this->minify_css($css_content);
			wp_mkdir_p(dirname($build_file));
			file_put_contents($build_file, $minified_css);
		}
	}

	private function build_admin_scripts(): void {
		$source_dir = $this->theme_path . '/assets/src/admin/js';
		$build_file = $this->build_path . '/js/admin.min.js';

		if (! is_dir($source_dir)) {
			return;
		}

		$js_files = $this->discover_js_files($source_dir);
		if (empty($js_files)) {
			return;
		}

		if ($this->needs_rebuild($build_file, $js_files)) {
			$js_content  = $this->concatenate_files($js_files);
			$minified_js = $this->minify_js($js_content);
			wp_mkdir_p(dirname($build_file));
			file_put_contents($build_file, $minified_js);
		}
	}

	/**
	 * Site options screen assets (`toplevel_page_{slug}`).
	 */
	private function build_site_options_assets(): void {
		$dir       = $this->theme_path . '/assets/src/admin/site-options';
		$css_src   = $dir . '/site-options.css';
		$js_src    = $dir . '/site-options.js';
		$css_build = $this->build_path . '/css/' . Constants::SLUG . '-site-options.min.css';
		$js_build  = $this->build_path . '/js/' . Constants::SLUG . '-site-options.min.js';

		if (! is_readable($css_src) || ! is_readable($js_src)) {
			return;
		}

		if ($this->needs_rebuild($css_build, array($css_src))) {
			$css_raw = file_get_contents($css_src);
			if (false !== $css_raw) {
				wp_mkdir_p(dirname($css_build));
				file_put_contents($css_build, $this->minify_css($css_raw));
			}
		}
		if ($this->needs_rebuild($js_build, array($js_src))) {
			$js_raw = file_get_contents($js_src);
			if (false !== $js_raw) {
				wp_mkdir_p(dirname($js_build));
				file_put_contents($js_build, $this->minify_js($js_raw));
			}
		}
	}

	/**
	 * @param string $directory Absolute path to css root.
	 * @return list<string>
	 */
	private function discover_css_files(string $directory): array {
		$config_file = $directory . '/index.php';
		if (file_exists($config_file)) {
			return $this->load_sources_from_manifest($directory, $config_file);
		}

		$globbed = glob($directory . '/**/*.css');
		return is_array($globbed) ? $globbed : array();
	}

	/**
	 * @return list<string>
	 */
	private function load_sources_from_manifest(string $directory, string $config_file): array {
		$config = include $config_file;

		if (! is_array($config)) {
			return array();
		}

		$files = array();
		foreach ($config as $relative_path) {
			if (! is_string($relative_path) || '' === $relative_path) {
				continue;
			}
			$relative_path = str_replace('\\', '/', $relative_path);
			$full_path     = $directory . '/' . $relative_path;
			if (file_exists($full_path)) {
				$files[] = $full_path;
			}
		}

		return $files;
	}

	/**
	 * @return list<string>
	 */
	private function discover_js_files(string $directory): array {
		$config_file = $directory . '/index.php';
		if (file_exists($config_file)) {
			return $this->load_sources_from_manifest($directory, $config_file);
		}

		$globbed = glob($directory . '/**/*.js');
		return is_array($globbed) ? $globbed : array();
	}

	/**
	 * @param list<string> $source_files
	 */
	private function needs_rebuild(string $build_file, array $source_files): bool {
		if (! file_exists($build_file)) {
			return true;
		}

		$build_time = filemtime($build_file);
		if (false === $build_time) {
			return true;
		}

		foreach ($source_files as $source_file) {
			$m = filemtime($source_file);
			if (false !== $m && $m > $build_time) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param list<string> $files
	 */
	private function concatenate_files(array $files, bool $abort_on_read_failure = false): string {
		$content = '';
		foreach ($files as $file) {
			$file_content = file_get_contents($file);
			if (false === $file_content) {
				if ($abort_on_read_failure) {
					throw new \RuntimeException('Cannot read CSS source: ' . $file);
				}
				continue;
			}
			$content .= '/* Source: ' . basename($file) . " */\n";
			$content .= $file_content . "\n\n";
		}
		return $content;
	}

	private function minify_css(string $css): string {
		$css = (string) preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
		$css = str_replace(': ', ':', $css);
		$css = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', $css);
		$css = (string) preg_replace('/\s+/', ' ', $css);
		$css = str_replace(', ', ',', $css);
		$css = str_replace(' {', '{', $css);
		$css = str_replace('{ ', '{', $css);
		$css = str_replace(' }', '}', $css);
		$css = str_replace('} ', '}', $css);
		$css = str_replace(';}', '}', $css);
		return trim($css);
	}

	private function minify_js(string $js): string {
		$js = (string) preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $js);
		$js = (string) preg_replace('/\/\/.*\r?\n/', '', $js);

		/** @var array<string, string> $template_literals */
		$template_literals   = array();
		$placeholder_counter = 0;
		$js                  = (string) preg_replace_callback(
			'/\$\{[^}]+\}/',
			static function (array $matches) use (&$template_literals, &$placeholder_counter): string {
				$placeholder                       = '__TEMPLATE_LITERAL_' . $placeholder_counter . '__';
				$template_literals[$placeholder] = $matches[0];
				++$placeholder_counter;
				return $placeholder;
			},
			$js
		);

		$js = (string) preg_replace('/\s+/', ' ', $js);
		$js = str_replace(': ', ':', $js);
		$js = str_replace(', ', ',', $js);
		$js = str_replace('{ ', '{', $js);
		$js = str_replace(' {', '{', $js);
		$js = str_replace('} ', '}', $js);
		$js = str_replace(' }', '}', $js);
		$js = str_replace('; ', ';', $js);
		$js = str_replace(' ;', ';', $js);

		foreach ($template_literals as $placeholder => $original) {
			$js = str_replace($placeholder, (string) $original, $js);
		}

		return trim($js);
	}

	/**
	 * Local-only: BrowserSync client so https://{site}/ reloads when theme files change.
	 * Requires `npm run dev` in the theme root (snippet mode on :3000).
	 */
	public function maybe_enqueue_browser_sync(): void {
		if (! function_exists('wp_get_environment_type') || 'local' !== wp_get_environment_type()) {
			return;
		}

		$host = wp_parse_url(home_url(), PHP_URL_HOST);
		if (! is_string($host) || '' === $host) {
			return;
		}

		wp_enqueue_script(
			Constants::SLUG . '-browser-sync',
			'https://' . $host . ':3000/browser-sync/browser-sync-client.js',
			array(),
			null,
			true
		);
	}

	public function enqueue_scripts(): void {
		if ($this->debug) {
			$this->enqueue_source_files();
			return;
		}

		$this->enqueue_google_fonts();

		$css_file = $this->build_path . '/css/theme.min.css';
		$js_file  = $this->build_path . '/js/theme.min.js';
		$slug     = Constants::SLUG;
		$deps     = '' !== Constants::GOOGLE_FONTS_CSS ? array($slug . '-fonts') : array();

		if (file_exists($css_file)) {
			$css_version = filemtime($css_file);
			wp_enqueue_style($slug, $this->build_url . '/css/theme.min.css', $deps, false !== $css_version ? (string) $css_version : null);
		}

		if (file_exists($js_file)) {
			$js_version = filemtime($js_file);
			wp_enqueue_script($slug, $this->build_url . '/js/theme.min.js', array(), false !== $js_version ? (string) $js_version : null, true);
		}
	}

	private function enqueue_source_files(): void {
		$source_dir = $this->theme_path . '/assets/src';
		$slug       = Constants::SLUG;

		$this->enqueue_google_fonts();

		$css_config_file = $source_dir . '/css/index.php';
		if (file_exists($css_config_file)) {
			$css_files = include $css_config_file;
			if (is_array($css_files)) {
				$queue = array();
				foreach ($css_files as $css_file) {
					if (! is_string($css_file) || '' === $css_file) {
						continue;
					}
					$css_file  = str_replace('\\', '/', $css_file);
					$full_path = $source_dir . '/css/' . $css_file;
					if (file_exists($full_path)) {
						$queue[] = array(
							'relative' => $css_file,
							'full'     => $full_path,
						);
					}
				}

				$total = count($queue);
				if (0 < $total) {
					$deps = '' !== Constants::GOOGLE_FONTS_CSS ? array($slug . '-fonts') : array();
					foreach ($queue as $i => $item) {
						$handle  = ($i === $total - 1) ? $slug : $slug . '-part-' . (string) $i;
						$version = filemtime($item['full']);
						wp_enqueue_style(
							$handle,
							$this->theme_url . '/assets/src/css/' . $item['relative'],
							$deps,
							false !== $version ? (string) $version : null
						);
						$deps = array($handle);
					}
				}
			}
		}

		$js_config_file = $source_dir . '/js/index.php';
		if (file_exists($js_config_file)) {
			$js_files = include $js_config_file;
			if (is_array($js_files)) {
				foreach ($js_files as $js_file) {
					if (! is_string($js_file) || '' === $js_file) {
						continue;
					}
					$js_file     = str_replace('\\', '/', $js_file);
					$full_path   = $source_dir . '/js/' . $js_file;
					$relative_js = $js_file;
					if (file_exists($full_path)) {
						$handle  = $slug . '-' . str_replace(array('/', '.js'), array('-', ''), $relative_js);
						$version = filemtime($full_path);
						wp_enqueue_script($handle, $this->theme_url . '/assets/src/js/' . $relative_js, array(), false !== $version ? (string) $version : null, true);
					}
				}
			}
		}
	}

	public function enqueue_admin_scripts(string $hook_suffix = ''): void {
		$slug = Constants::SLUG;

		if ($this->debug) {
			$this->enqueue_admin_source_files();
			$this->enqueue_site_options_for_screen($hook_suffix, true);
			return;
		}

		$admin_css_file = $this->build_path . '/css/admin.min.css';
		$admin_js_file  = $this->build_path . '/js/admin.min.js';

		if (file_exists($admin_css_file)) {
			$v = filemtime($admin_css_file);
			wp_enqueue_style(
				$slug . '-admin',
				$this->build_url . '/css/admin.min.css',
				array('colors'),
				false !== $v ? (string) $v : null
			);
		}

		if (file_exists($admin_js_file)) {
			$v = filemtime($admin_js_file);
			wp_enqueue_script($slug . '-admin', $this->build_url . '/js/admin.min.js', array(), false !== $v ? (string) $v : null, true);
		}

		$this->enqueue_site_options_for_screen($hook_suffix, false);
	}

	/**
	 * Site options UI for the ACF options screen (built assets or raw sources in debug).
	 *
	 * @param bool $from_sources When true (debug), load from assets/src/admin/site-options/.
	 */
	private function enqueue_site_options_for_screen(string $hook_suffix, bool $from_sources): void {
		$slug      = Constants::SLUG;
		$hook_want = 'toplevel_page_' . $slug;
		if ($hook_want !== $hook_suffix) {
			return;
		}

		$handle = $slug . '-site-options';

		if ($from_sources) {
			$css_src = $this->theme_path . '/assets/src/admin/site-options/site-options.css';
			$js_src  = $this->theme_path . '/assets/src/admin/site-options/site-options.js';
			if (is_readable($css_src)) {
				$v = filemtime($css_src);
				wp_enqueue_style(
					$handle,
					$this->theme_url . '/assets/src/admin/site-options/site-options.css',
					array($slug . '-admin'),
					false !== $v ? (string) $v : null
				);
			}
			if (is_readable($js_src)) {
				$v = filemtime($js_src);
				wp_enqueue_script(
					$handle,
					$this->theme_url . '/assets/src/admin/site-options/site-options.js',
					array(),
					false !== $v ? (string) $v : null,
					true
				);
			}
			return;
		}

		$css = $this->build_path . '/css/' . $slug . '-site-options.min.css';
		$js  = $this->build_path . '/js/' . $slug . '-site-options.min.js';
		if (file_exists($css)) {
			$v = filemtime($css);
			wp_enqueue_style(
				$handle,
				$this->build_url . '/css/' . $slug . '-site-options.min.css',
				array($slug . '-admin'),
				false !== $v ? (string) $v : null
			);
		}
		if (file_exists($js)) {
			$v = filemtime($js);
			wp_enqueue_script(
				$handle,
				$this->build_url . '/js/' . $slug . '-site-options.min.js',
				array(),
				false !== $v ? (string) $v : null,
				true
			);
		}
	}

	private function enqueue_admin_source_files(): void {
		$admin_source_dir = $this->theme_path . '/assets/src/admin';
		$slug             = Constants::SLUG;

		$admin_css_dir = $admin_source_dir . '/css';
		if (is_dir($admin_css_dir)) {
			$manifest = $admin_css_dir . '/index.php';
			if (is_file($manifest)) {
				$config = include $manifest;
				if (is_array($config) && array() !== $config) {
					$queue = array();
					foreach ($config as $relative_path) {
						if (! is_string($relative_path) || '' === $relative_path) {
							continue;
						}
						$relative_path = str_replace('\\', '/', $relative_path);
						$full_path     = $admin_css_dir . '/' . $relative_path;
						if (! is_file($full_path)) {
							continue;
						}
						$queue[] = array(
							'relative' => $relative_path,
							'full'     => $full_path,
						);
					}
					$deps  = array('colors');
					$total = count($queue);
					foreach ($queue as $i => $item) {
						$handle  = ($i === $total - 1) ? $slug . '-admin' : $slug . '-admin-part-' . (string) $i;
						$version = filemtime($item['full']);
						wp_enqueue_style(
							$handle,
							$this->theme_url . '/assets/src/admin/css/' . $item['relative'],
							$deps,
							false !== $version ? (string) $version : null
						);
						$deps = array($handle);
					}
				}
			} else {
				$admin_css_files = glob($admin_css_dir . '/**/*.css');
				if (is_array($admin_css_files)) {
					foreach ($admin_css_files as $css_file) {
						$relative_path = str_replace($admin_css_dir . '/', '', $css_file);
						$handle        = $slug . '-admin-' . str_replace(array('/', '.css'), array('-', ''), $relative_path);
						$version       = filemtime($css_file);
						wp_enqueue_style($handle, $this->theme_url . '/assets/src/admin/css/' . $relative_path, array(), false !== $version ? (string) $version : null);
					}
				}
			}
		}

		$admin_js_dir = $admin_source_dir . '/js';
		if (is_dir($admin_js_dir)) {
			$admin_js_files = glob($admin_js_dir . '/**/*.js');
			if (is_array($admin_js_files)) {
				foreach ($admin_js_files as $js_file) {
					$relative_path = str_replace($admin_js_dir . '/', '', $js_file);
					$handle        = $slug . '-admin-' . str_replace(array('/', '.js'), array('-', ''), $relative_path);
					$version       = filemtime($js_file);
					wp_enqueue_script($handle, $this->theme_url . '/assets/src/admin/js/' . $relative_path, array(), false !== $version ? (string) $version : null, true);
				}
			}
		}
	}
}

new Assets();
