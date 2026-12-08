/**
 * BrowserSync snippet mode: keep browsing https://rusmiller.local.
 * This process only watches files + serves the reload client on :3000.
 *
 * Run: npm run dev
 * Then open https://rusmiller.local (not localhost).
 *
 * injectChanges is off on purpose: the theme serves assets/build/*.min.css
 * (with ?ver=filemtime), not the src partials. Live CSS inject mismatches
 * those URLs and reloads look random. Full reload is reliable.
 */
const path = require('path');
const os = require('os');

const localCerts = path.join(
	os.homedir(),
	'AppData/Roaming/Local/run/router/nginx/certs'
);

module.exports = {
	files: [
		'**/*.{php,html,css,js,json}',
		'!node_modules/**',
		'!package-lock.json',
	],
	watchOptions: {
		ignoreInitial: true,
	},
	// Wait for src save + PHP/build write to settle, then one reload.
	reloadDebounce: 500,
	injectChanges: false,
	host: 'rusmiller.local',
	port: 3000,
	open: 'https://rusmiller.local',
	notify: false,
	https: {
		key: path.join(localCerts, 'rusmiller.local.key'),
		cert: path.join(localCerts, 'rusmiller.local.crt'),
	},
	ui: {
		port: 3001,
	},
};
