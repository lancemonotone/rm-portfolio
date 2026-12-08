/**
 * Site header: mobile nav, scroll-spy current section, sticky compact chrome.
 */
(function () {
	function initMobileNav() {
		var toggle = document.querySelector('[data-mobile-toggle]');
		var nav = document.getElementById('primary-nav');
		if (!toggle || !nav) {
			return;
		}

		var list = nav.querySelector('.nav-links');
		if (!list) {
			return;
		}

		function isMobile() {
			return window.matchMedia('(max-width: 767px)').matches;
		}

		function setOpen(open) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			list.classList.toggle('active', open);
		}

		function closeMenu() {
			if (toggle.getAttribute('aria-expanded') !== 'true') {
				return;
			}
			setOpen(false);
			try {
				toggle.focus();
			} catch (e) {
				/* ignore */
			}
		}

		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			setOpen(!open);
			if (!open && isMobile()) {
				var first = list.querySelector('a[href]');
				if (first) {
					try {
						first.focus();
					} catch (e) {
						/* ignore */
					}
				}
			}
		});

		list.querySelectorAll('a').forEach(function (link) {
			link.addEventListener('click', function () {
				if (isMobile()) {
					setOpen(false);
				}
			});
		});

		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape') {
				return;
			}
			if (!isMobile() || toggle.getAttribute('aria-expanded') !== 'true') {
				return;
			}
			e.preventDefault();
			closeMenu();
		});
	}

	/**
	 * Highlight primary-nav hash links for sections present on this page.
	 * Uses aria-current="true"; CSS maps that to accent color.
	 * Scroll position (not IO ratio) so tall sections do not bury short ones.
	 */
	function initNavCurrentSection() {
		var nav = document.getElementById('primary-nav');
		if (!nav) {
			return;
		}

		var list = nav.querySelector('.nav-links');
		if (!list) {
			return;
		}

		var header = document.querySelector('header.site-header');

		/** @type {Map<string, HTMLAnchorElement>} */
		var linkById = new Map();
		/** @type {HTMLElement[]} */
		var sections = [];

		list.querySelectorAll('a[href]').forEach(function (link) {
			var id = sectionIdFromHref(link.getAttribute('href'));
			if (!id || linkById.has(id)) {
				return;
			}
			var section = document.getElementById(id);
			if (!section) {
				return;
			}
			linkById.set(id, link);
			sections.push(section);
		});

		if (sections.length === 0) {
			return;
		}

		sections.sort(function (a, b) {
			if (a === b) {
				return 0;
			}
			return a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
		});

		function clearCurrent() {
			linkById.forEach(function (link) {
				link.removeAttribute('aria-current');
			});
		}

		function setCurrent(id) {
			clearCurrent();
			var link = linkById.get(id);
			if (link) {
				link.setAttribute('aria-current', 'true');
			}
		}

		function markerY() {
			/* Just under sticky header so the section “owns” the highlight. */
			if (header) {
				return header.getBoundingClientRect().bottom + 8;
			}
			return Math.round(window.innerHeight * 0.15);
		}

		function updateFromScroll() {
			var marker = markerY();
			var activeId = null;
			for (var i = 0; i < sections.length; i++) {
				if (sections[i].getBoundingClientRect().top <= marker) {
					activeId = sections[i].id;
				} else {
					break;
				}
			}
			if (activeId) {
				setCurrent(activeId);
			} else {
				clearCurrent();
			}
		}

		function syncFromHash() {
			var hash = window.location.hash.replace(/^#/, '');
			if (hash && linkById.has(hash)) {
				setCurrent(hash);
				return;
			}
			updateFromScroll();
		}

		var ticking = false;
		function onScroll() {
			if (ticking) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame(function () {
				ticking = false;
				updateFromScroll();
			});
		}

		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('hashchange', syncFromHash);
		syncFromHash();
	}

	/**
	 * @param {string|null} href
	 * @returns {string|null}
	 */
	function sectionIdFromHref(href) {
		if (!href || href.charAt(0) === '?') {
			return null;
		}
		try {
			var url = new URL(href, window.location.href);
			if (!url.hash || url.hash.length < 2) {
				return null;
			}
			/* Same-document or front-page hash targets only. */
			var here = window.location;
			var samePath =
				url.pathname.replace(/\/$/, '') === here.pathname.replace(/\/$/, '');
			var frontHash =
				(url.pathname === '/' || url.pathname === '') &&
				(here.pathname === '/' || here.pathname === '');
			if (!samePath && !frontHash) {
				return null;
			}
			return decodeURIComponent(url.hash.slice(1));
		} catch (e) {
			return null;
		}
	}

	/**
	 * Sticky compact: tall → narrow (n+1 / smooth-sticky-header skill).
	 * Sets paddingBlock to CSS vars so padding interpolates; logo uses concrete sizes.
	 * Buffer zone around threshold avoids flicker at the boundary.
	 */
	function initStickyCompact() {
		var header = document.querySelector('header.site-header');
		if (!header) {
			return;
		}

		var headerInitialHeight = header.offsetHeight;
		var bufferZone = 50;
		var throttleTimeout = null;

		header.style.paddingBlock = 'var(--header-max-padding-block)';

		window.addEventListener(
			'scroll',
			function () {
				if (throttleTimeout) {
					return;
				}

				throttleTimeout = setTimeout(function () {
					throttleTimeout = null;

					var scrollTop =
						window.scrollY ||
						document.documentElement.scrollTop ||
						document.body.scrollTop ||
						0;

					if (Math.abs(scrollTop - headerInitialHeight) <= bufferZone) {
						return;
					}

					if (scrollTop > headerInitialHeight) {
						header.style.paddingBlock = 'var(--header-min-padding-block)';
						header.classList.add('is-compact');
					} else {
						header.style.paddingBlock = 'var(--header-max-padding-block)';
						header.classList.remove('is-compact');
					}
				}, 200);
			},
			{ passive: true }
		);
	}

	function boot() {
		initMobileNav();
		initNavCurrentSection();
		initStickyCompact();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
