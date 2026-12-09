/**
 * BrowserSync snippet mode: keep browsing https://rusmiller.local.
 * This process only watches files + serves the reload client on :3000.
 *
 * Run: npm run dev
 * Then open https://rusmiller.local (not localhost).
 *
 * Full reload keeps versioned source URLs in sync.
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
		'!assets/build/**',
		'!.scratch/**',
		'!package-lock.json',
	],
	watchOptions: {
		ignoreInitial: true,
	},
	// Coalesce file saves into one reload.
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
