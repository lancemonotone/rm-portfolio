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
			$hash = @hash_file('sha256', $this->theme_path . '/' . $path);
			$version = false === $hash ? null : substr($hash, 0, 16);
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

		$sources = $this->sources_for($bundle, $complete);
		if (! $this->debug && $complete && $this->build_if_needed($bundle, $sources)) {
			return $this->asset_paths[$bundle] = array('assets/build/' . $bundle);
		}

		return $this->asset_paths[$bundle] = $sources;
	}

	private function sources_for(string $bundle, ?bool &$complete): array {
		$input = 'assets/src/' . self::BUNDLES[$bundle];
		$entries = str_ends_with($input, '.php') ? $this->read_manifest($input) : array(basename($input));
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

		$complete = $sources && count($entries) === count($sources);
		return $sources;
	}

	private function read_manifest(string $path): array {
		if (! $this->is_readable_file($path)) {
			return array();
		}
		$absolute = $this->theme_path . '/' . $path;
		// The PHP opcode cache can also miss manifest changes made in the same second.
		if (function_exists('opcache_invalidate')) {
			@opcache_invalidate($absolute, true);
		}
		$entries = @include $absolute;
		return is_array($entries) ? $entries : array();
	}

	private function is_readable_file(string $path): bool {
		$absolute = $this->theme_path . '/' . $path;
		return is_file($absolute) && is_readable($absolute);
	}

	private function build_if_needed(string $bundle, array $sources): bool {
		$path = $this->theme_path . '/assets/build/' . $bundle;
		$content = $this->bundle_content($bundle, $sources);
		if (null === $content) {
			return false;
		}

		if ($this->has_bundle_content($path, $content)) {
			return true;
		}

		$directory = dirname($path);
		if (! wp_mkdir_p($directory)) {
			clearstatcache(true, $directory);
			if (! is_dir($directory)) {
				return false;
			}
		}

		$lock = @fopen($path . '.lock', 'c');
		if (false === $lock) {
			return false;
		}

		try {
			if (! @flock($lock, LOCK_EX)) {
				return false;
			}

			// Read the current manifest and sources after waiting for another writer.
			$sources = $this->sources_for($bundle, $complete);
			$content = $complete ? $this->bundle_content($bundle, $sources) : null;
			return null !== $content
				&& ($this->has_bundle_content($path, $content) || $this->replace_bundle($path, $content));
		} finally {
			fclose($lock);
		}
	}

	private function has_bundle_content(string $path, string $content): bool {
		clearstatcache(true, $path);
		return is_file($path) && @hash_file('sha256', $path) === hash('sha256', $content);
	}

	private function bundle_content(string $bundle, array $sources): ?string {
		$parts = array();
		foreach ($sources as $source) {
			$content = @file_get_contents($this->theme_path . '/' . $source);
			if (false === $content) {
				return null;
			}
			$parts[] = $content;
		}

		// Separate script expressions even when a source omits its final semicolon.
		if ('' === trim(implode('', $parts))) {
			return null;
		}
		$content = implode(str_ends_with($bundle, '.js') ? "\n;\n" : "\n", $parts);
		if ('js/theme.js' === $bundle) {
			$license = @file_get_contents($this->theme_path . '/assets/src/js/vendor/LICENSE-embla.txt');
			if (false === $license) {
				return null;
			}
			$content = "/*! Embla Carousel and Embla Carousel Class Names\n" . $license . "*/\n" . $content;
		}

		return $content . "\n";
	}

	private function replace_bundle(string $path, string $content): bool {
		$directory = dirname($path);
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
