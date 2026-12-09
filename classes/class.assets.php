<?php
/** Runtime compilation and enqueue for ordered theme assets. */

declare(strict_types=1);

namespace Rm_Portfolio;

final class Assets {
	private const BUNDLES = array(
		'css/theme.css' => 'css/index.php',
		'css/style-editor-extra.css' => 'css/editor-extra/index.php',
		'js/theme.js' => 'js/index.php',
		'css/admin.css' => 'admin/css/index.php',
		'css/site-options.css' => 'admin/site-options/site-options.css',
		'js/site-options.js' => 'admin/site-options/site-options.js',
	);

	private bool $debug;
	private string $theme_path;
	private string $theme_url;
	private array $asset_paths = array();

	public function __construct() {
		$this->debug = in_array(wp_get_environment_type(), array('local', 'development'), true)
			|| (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG);
		$this->theme_path = get_stylesheet_directory();
		$this->theme_url = get_stylesheet_directory_uri();

		add_action('after_setup_theme', array($this, 'register_editor_canvas_stylesheets'), 11);
		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
		add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_browser_sync'), 100);
		add_action('admin_enqueue_scripts', array($this, 'maybe_enqueue_browser_sync'), 100);
		add_filter('wp_resource_hints', array($this, 'resource_hints_google_fonts'), 10, 2);
		add_action('wp_enqueue_scripts', array($this, 'remove_wp_block_library_css'), 100);
	}

	public function remove_wp_block_library_css(): void {
		wp_dequeue_style('wp-block-library');
		wp_dequeue_style('wp-block-library-theme');
	}

	public function resource_hints_google_fonts(array $urls, string $relation_type): array {
		if ('' !== Constants::GOOGLE_FONTS_CSS && 'dns-prefetch' === $relation_type) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = 'https://fonts.gstatic.com';
		}
		return $urls;
	}

	public function register_editor_canvas_stylesheets(): void {
		$styles = '' === Constants::GOOGLE_FONTS_CSS ? array() : array(Constants::GOOGLE_FONTS_CSS);
		$styles = array_merge($styles, $this->paths_for('css/theme.css'), $this->paths_for('css/style-editor-extra.css'));
		if ($styles) {
			add_editor_style($styles);
		}
	}

	public function enqueue_scripts(): void {
		$slug = Constants::SLUG;
		$deps = array();
		if ('' !== Constants::GOOGLE_FONTS_CSS) {
			$deps[] = $slug . '-fonts';
			wp_enqueue_style($slug . '-fonts', Constants::GOOGLE_FONTS_CSS, array(), null);
		}
		$this->enqueue('css/theme.css', $slug, $deps);
		$this->enqueue('js/theme.js', $slug);
	}

	public function enqueue_admin_scripts(string $hook_suffix = ''): void {
		$slug = Constants::SLUG;
		$admin_deps = $this->enqueue('css/admin.css', $slug . '-admin', array('colors'));

		if ('toplevel_page_' . $slug === $hook_suffix) {
			$this->enqueue('css/site-options.css', $slug . '-site-options', $admin_deps);
			$this->enqueue('js/site-options.js', $slug . '-site-options');
		}
	}

	public function maybe_enqueue_browser_sync(): void {
		if ('local' !== wp_get_environment_type()) {
			return;
		}

		$host = wp_parse_url(home_url(), PHP_URL_HOST);
		if (is_string($host) && '' !== $host) {
			wp_enqueue_script(
				Constants::SLUG . '-browser-sync',
				'https://' . $host . ':3000/browser-sync/browser-sync-client.js',
				array(),
				null,
				true
			);
		}
	}

	private function enqueue(string $bundle, string $final_handle, array $deps = array()): array {
		$paths = $this->paths_for($bundle);
		foreach ($paths as $i => $path) {
			$handle = $i === count($paths) - 1 ? $final_handle : $final_handle . '-part-' . $i;
			$mtime = @filemtime($this->theme_path . '/' . $path);
			$version = false === $mtime ? null : (string) $mtime;
			$url = $this->theme_url . '/' . $path;
			if (str_ends_with($bundle, '.css')) {
				wp_enqueue_style($handle, $url, $deps, $version);
			} else {
				wp_enqueue_script($handle, $url, $deps, $version, true);
			}
			$deps = array($handle);
		}
		return $deps;
	}

	private function paths_for(string $bundle): array {
		if (isset($this->asset_paths[$bundle])) {
			return $this->asset_paths[$bundle];
		}

		$input = 'assets/src/' . self::BUNDLES[$bundle];
		$manifest = str_ends_with($input, '.php');
		$entries = $manifest ? $this->read_manifest($input) : array(basename($input));
		$sources = array();
		foreach ($entries as $entry) {
			if (! is_string($entry) || '' === $entry) {
				continue;
			}
			$path = dirname($input) . '/' . str_replace('\\', '/', $entry);
			if ($this->is_readable_file($path)) {
				$sources[] = $path;
			}
		}

		$output = 'assets/build/' . $bundle;
		if (! $this->debug && $sources && count($entries) === count($sources)) {
			$inputs = $manifest ? array_merge($sources, array($input)) : $sources;
			if ('js/theme.js' === $bundle) {
				$inputs[] = 'assets/src/js/vendor/LICENSE-embla.txt';
			}
			if ($this->build_if_needed($output, $sources, $inputs)) {
				return $this->asset_paths[$bundle] = array($output);
			}
		}

		return $this->asset_paths[$bundle] = $sources;
	}

	private function read_manifest(string $path): array {
		if (! $this->is_readable_file($path)) {
			return array();
		}
		$entries = @include $this->theme_path . '/' . $path;
		return is_array($entries) ? $entries : array();
	}

	private function is_readable_file(string $path): bool {
		$absolute = $this->theme_path . '/' . $path;
		return is_file($absolute) && is_readable($absolute);
	}

	private function build_if_needed(string $output, array $sources, array $inputs): bool {
		$path = $this->theme_path . '/' . $output;
		$mtime = $this->is_readable_file($output) && @filesize($path) > 0 ? @filemtime($path) : false;
		$input_times = array();
		foreach ($inputs as $input) {
			$input_mtime = @filemtime($this->theme_path . '/' . $input);
			if (false === $input_mtime) {
				return false;
			}
			$input_times[$input] = $input_mtime;
			if (false !== $mtime && $input_mtime > $mtime) {
				$mtime = false;
			}
		}
		if (false !== $mtime) {
			return true;
		}

		$parts = array();
		foreach ($sources as $source) {
			$content = @file_get_contents($this->theme_path . '/' . $source);
			if (false === $content) {
				return false;
			}
			$parts[] = $content;
		}

		// Separate script expressions even when a source omits its final semicolon.
		if ('' === trim(implode('', $parts))) {
			return false;
		}
		$content = implode(str_ends_with($output, '.js') ? "\n;\n" : "\n", $parts);
		if ('assets/build/js/theme.js' === $output) {
			$license = @file_get_contents($this->theme_path . '/assets/src/js/vendor/LICENSE-embla.txt');
			if (false === $license) {
				return false;
			}
			$content = "/*! Embla Carousel and Embla Carousel Class Names\n" . $license . "*/\n" . $content;
		}

		return $this->replace_bundle($path, $content . "\n", $input_times);
	}

	private function replace_bundle(string $path, string $content, array $input_times): bool {
		$directory = dirname($path);
		if (! wp_mkdir_p($directory)) {
			return false;
		}

		$temp = @tempnam($directory, '.rm-assets-');
		if (false === $temp) {
			return false;
		}

		try {
			// tempnam() can fall back to the system directory.
			if (realpath(dirname($temp)) !== realpath($directory)
				|| strlen($content) !== @file_put_contents($temp, $content)
				|| ! @chmod($temp, 0644)) {
				return false;
			}
			foreach ($input_times as $input => $mtime) {
				$source = $this->theme_path . '/' . $input;
				clearstatcache(true, $source);
				if (@filemtime($source) !== $mtime) {
					return false;
				}
			}
			return @rename($temp, $path);
		} finally {
			if (is_file($temp)) {
				@unlink($temp);
			}
			clearstatcache(true, $path);
		}
	}
}

new Assets();
