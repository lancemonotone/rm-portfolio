<?php
/** Run with php tests/assets.php. */

declare(strict_types=1);

if ('cli' !== PHP_SAPI) {
	exit;
}

use Rm_Portfolio\Assets;

$root = sys_get_temp_dir() . '/rm-portfolio-' . bin2hex(random_bytes(8));
$environment = 'production';
$styles = array();
$scripts = array();
$editor_styles = array();

function get_stylesheet_directory(): string { return $GLOBALS['root']; }
function get_stylesheet_directory_uri(): string { return 'https://example.test'; }
function wp_get_environment_type(): string { return $GLOBALS['environment']; }
function add_action(): void {}
function add_filter(): void {}
function wp_mkdir_p(string $path): bool { return is_dir($path) || @mkdir($path, 0777, true); }
function add_editor_style(array $paths): void { $GLOBALS['editor_styles'] = $paths; }

function wp_enqueue_style(string $handle, string $url, array $deps, ?string $version): void {
	$GLOBALS['styles'][$handle] = array($url, $deps, $version);
}

function wp_enqueue_script(string $handle, string $url, array $deps, ?string $version, bool $footer): void {
	$GLOBALS['scripts'][$handle] = array($url, $deps, $version, $footer);
}

function check(bool $condition, string $message): void {
	if (! $condition) {
		throw new RuntimeException($message);
	}
}

function fixture(string $path, string $content): void {
	wp_mkdir_p(dirname($path));
	check(strlen($content) === file_put_contents($path, $content), 'Could not write fixture.');
	clearstatcache(true, $path);
}

require dirname(__DIR__) . '/classes/class.constants.php';
require dirname(__DIR__) . '/classes/class.assets.php';

try {
	$css = $root . '/assets/src/css';
	$js = $root . '/assets/src/js';
	$build_css = $root . '/assets/build/css/theme.css';
	$build_js = $root . '/assets/build/js/theme.js';
	$first = 'a { content: "/* literal */  two spaces"; }';
	$second = 'b { color: red; }';
	$core = 'window.EmblaCarousel = () => "https://example.test" // keep URL';
	$plugin = '(function () { window.EmblaCarouselClassNames = window.EmblaCarousel })()';

	fixture($css . '/index.php', '<?php return ["first.css", "second.css"];');
	fixture($css . '/first.css', $first);
	fixture($css . '/second.css', $second);
	fixture($css . '/editor-extra/index.php', '<?php return ["canvas.css"];');
	fixture($css . '/editor-extra/canvas.css', 'h1 { color: red; }');
	fixture($js . '/index.php', '<?php return ["vendor/core.js", "vendor/plugin.js"];');
	fixture($js . '/vendor/core.js', $core);
	fixture($js . '/vendor/plugin.js', $plugin);
	fixture($js . '/vendor/LICENSE-embla.txt', "License fixture\n");

	$assets = new Assets();
	$assets->register_editor_canvas_stylesheets();
	$assets->enqueue_scripts();
	check(file_get_contents($build_css) === "$first\n$second\n", 'Cold build changed CSS bytes or order.');
	check(str_ends_with(file_get_contents($build_js), "$core\n;\n$plugin\n"), 'Cold build changed JS bytes or order.');
	check(in_array('assets/build/css/style-editor-extra.css', $editor_styles, true), 'Editor canvas bundle missing.');
	check(str_ends_with($scripts['rm-portfolio'][0], '/build/js/theme.js'), 'Front-end bundle missing.');

	fixture($build_css, '');
	(new Assets())->enqueue_scripts();
	check(file_get_contents($build_css) === "$first\n$second\n", 'Empty bundle was not repaired.');

	$version = $styles['rm-portfolio'][2];
	$stamp = filemtime($build_css);
	fixture($css . '/index.php', '<?php return ["second.css", "first.css"];');
	touch($css . '/index.php', $stamp);
	(new Assets())->enqueue_scripts();
	check(file_get_contents($build_css) === "$second\n$first\n", 'Same-timestamp manifest change was missed.');
	check($styles['rm-portfolio'][2] !== $version, 'Bundle version did not change after reordering.');

	$version = $styles['rm-portfolio'][2];
	$stamp = filemtime($build_css);
	fixture($css . '/first.css', $first . " /* changed */");
	touch($css . '/first.css', $stamp);
	(new Assets())->enqueue_scripts();
	check(str_contains(file_get_contents($build_css), '/* changed */'), 'Same-timestamp source change was missed.');
	check($styles['rm-portfolio'][2] !== $version, 'Bundle version did not change after editing a source.');

	touch($build_css, time() + 60);
	fixture($css . '/first.css', $first);
	touch($css . '/first.css', time() - 60);
	(new Assets())->enqueue_scripts();
	check(file_get_contents($build_css) === "$second\n$first\n", 'A newer stale bundle survived deployment.');

	unlink($build_css);
	mkdir($build_css);
	$styles = array();
	$assets = new Assets();
	$assets->register_editor_canvas_stylesheets();
	$assets->enqueue_scripts();
	check(in_array('assets/src/css/second.css', $editor_styles, true), 'Editor did not fall back to sources.');
	check(str_ends_with($styles['rm-portfolio-part-0'][0], '/second.css'), 'First fallback asset is out of order.');
	check($styles['rm-portfolio'][1] === array('rm-portfolio-part-0'), 'Fallback dependency chain is broken.');
	check(glob(dirname($build_css) . '/.rm-assets-*') === array(), 'Failed build left a temporary file.');

	rmdir($build_css);
	(new Assets())->enqueue_scripts();
	check(is_file($build_css), 'Bundle did not recover when the build path became available.');

	unlink($css . '/first.css');
	$styles = array();
	(new Assets())->enqueue_scripts();
	check(str_ends_with($styles['rm-portfolio'][0], '/second.css'), 'A bundle with missing inputs was served.');

	$environment = 'local';
	$scripts = array();
	(new Assets())->enqueue_scripts();
	check(str_ends_with($scripts['rm-portfolio-part-0'][0], '/core.js'), 'Source mode did not load vendor core first.');
	check($scripts['rm-portfolio'][1] === array('rm-portfolio-part-0'), 'Source scripts are not chained.');
	echo "Asset checks passed.\n";
} finally {
	if (is_dir($root)) {
		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ($files as $file) {
			$file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
		}
		rmdir($root);
	}
}
