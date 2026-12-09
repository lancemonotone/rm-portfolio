# RM Portfolio

The WordPress theme I built for [rusmiller.com](https://rusmiller.com/).

![RM Portfolio homepage showing the introduction and selected work section](screenshot.png)

## Why a hybrid theme?

I like the flexibility of the block editor for building pages, but I don't necessarily want the entire site to be built out of blocks. For my portfolio, I wanted to keep the site shell in PHP and let the block editor handle the page content.

The theme works alongside [RM Blocks](https://github.com/lancemonotone/rm-blocks), my collection of custom ACF Blocks. The plugin handles content structure, fields, and block markup; the theme handles layout, typography, and interactive behavior. Keeping those responsibilities separate means I can change the design without rebuilding the editing interface.

This approach grew out of my earlier [Monotone Flex Theme](https://github.com/lancemonotone/monotone-flex-theme), where I used ACF Flexible Content to build modular pages before the block editor matured. RM Blocks carries that idea into Gutenberg, and RM Portfolio is the theme I built to go with it.

## Under the hood

The theme loads namespaced PHP classes from a small bootstrap in `functions.php`. Header, footer, and main-content templates are assembled from smaller template parts.

I use native CSS, organized around shared design tokens, layout rules, and reusable components, with media queries alongside the rules they affect. JavaScript is vanilla JS, apart from the vendored Embla Carousel library used for the Work section.

A few details specific to this site:

- The header includes mobile navigation, section-aware navigation links, and a skip link.
- Project detail pages derive their previous and next links from the order of projects in the homepage Work block rather than publication dates.
- Project and photography galleries use the shared gallery renderer from RM Blocks, with optional Fancybox integration.
- The block editor loads the theme's CSS along with editor-specific styles.

The theme is intended for a portfolio of pages and projects, not a general-purpose blog. It removes the Posts and Comments admin menus and disables comments.

## Asset management

I wanted a small asset pipeline without requiring Node on the production server. PHP manifests define the order in which CSS and JavaScript files are loaded.

In local and development environments, or when `SCRIPT_DEBUG` is enabled, the theme enqueues source files directly. In compiled mode, it concatenates the sources into bundles under `assets/build/`. Missing, empty, or outdated bundles are rebuilt, and content hashes are used for cache busting.

Bundles are written to temporary files and renamed into place only after a successful write. If the build cannot complete, the theme falls back to the available source files in manifest order. The JavaScript dependency chain keeps Embla's core, its plugin, and the theme's initializer in the correct order.

The bundles preserve source contents rather than attempting to minify CSS or JavaScript with regular expressions. Generated assets aren't tracked in Git.

## Source structure

```text
classes/          Theme setup, assets, navigation, and integrations
parts/            Header, footer, and content template parts
assets/src/css/   Design tokens, layout, components, and page styles
assets/src/js/    Front-end behavior and vendored carousel scripts
assets/src/admin/ Admin and site settings styles and scripts
tests/            Standalone asset regression checks
```

## Requirements and installation

- WordPress 6.4+ and PHP 8.0+ for the theme.
- [RM Blocks](https://github.com/lancemonotone/rm-blocks) and ACF Pro 6.6+ for the complete portfolio editing experience. RM Blocks requires WordPress 6.5+.
- Contact Form 7 and Easy Fancybox are optional integrations.

Place the theme in `wp-content/themes/rm-portfolio/`, activate it, and install the companion plugin and its dependencies. Configure a static homepage, the navigation menus, and the portfolio content in WordPress. The repository contains the theme, not a copy of the site's database.

## Local development

Node is optional. I use BrowserSync for local development and npm to manage the vendored carousel dependencies.

```sh
npm ci
npm run dev
```

The included BrowserSync configuration is set up for my Windows installation of Local and `rusmiller.local`. Adjust the hostname and certificate paths to match your environment. The WordPress environment type must be `local` for the theme to load the BrowserSync client.

## Regression checks

```sh
php tests/assets.php
```

The standalone checks cover cold builds, empty bundles, changes to sources and manifests, build failures, ordered fallback, and recovery. They use temporary fixtures and lightweight WordPress stand-ins, so they don't require a database.

## Deployment

GitHub Actions runs PHP 8.0 lint, asset regression tests, JavaScript syntax checks, and whitespace validation on pull requests and before deployment. Production deployment requires a push to `main` or an authorized manual run from `main`. The current deployment uses FTP. The [deployment notes](docs/secure-deployment.md) describe the prerequisites for migrating to an encrypted transport.

Embla Carousel and its Class Names plugin are distributed under their [upstream MIT license](assets/src/js/vendor/LICENSE-embla.txt).

## License

Original theme code is copyright 2026 Rus Miller and licensed under the [GNU General Public License v2 or later](LICENSE). Third-party libraries retain their own licenses. Portfolio screenshots, client imagery, and trademarks are not covered by the theme code license.
