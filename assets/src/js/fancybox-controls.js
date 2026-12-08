/**
 * Side nav + close mount on the open wrap (outside white border).
 * Toolbar stays on the overlay: Fancybox destroys the old wrap on gallery
 * nav, and the buttons helper will not recreate #fancybox-buttons if its
 * refs go stale. Sync fixed position to the wrap so the bar does not hop
 * to the viewport top between images.
 */
(function () {
	function wrapEl() {
		return (
			document.querySelector('.fancybox-wrap.fancybox-opened') ||
			document.querySelector('.fancybox-wrap')
		);
	}

	function toolbarHost() {
		return document.querySelector('.fancybox-overlay') || document.body;
	}

	function moveOnto(parent, el) {
		if (!parent || !el) {
			return;
		}
		if (el.parentElement !== parent) {
			parent.appendChild(el);
		}
	}

	function cssLenToPx(value, rootFontPx) {
		var v = String(value || '').trim();
		if (!v) {
			return 0;
		}
		if (v.endsWith('rem')) {
			return parseFloat(v) * rootFontPx;
		}
		return parseFloat(v) || 0;
	}

	function controlOutPx() {
		var root = getComputedStyle(document.documentElement);
		var fontPx = parseFloat(root.fontSize) || 16;
		var size = cssLenToPx(root.getPropertyValue('--fb-control-size'), fontPx);
		var gap = cssLenToPx(root.getPropertyValue('--fb-control-gap'), fontPx);
		if (!size) {
			size = 2.5 * fontPx;
		}
		if (!gap) {
			gap = 0.35 * fontPx;
		}
		return size + gap;
	}

	/**
	 * If wrap already ate the toolbar, force the buttons helper to rebuild.
	 */
	function ensureButtonsAlive() {
		if (document.getElementById('fancybox-buttons')) {
			return;
		}

		var $ = window.jQuery;
		var F = $ && $.fancybox;
		var helper = F && F.helpers && F.helpers.buttons;
		if (!helper || !F.current) {
			return;
		}

		helper.list = null;
		helper.buttons = null;

		var opts = $.extend(
			true,
			{},
			helper.defaults,
			(F.current.helpers && F.current.helpers.buttons) || {}
		);
		helper.afterShow(opts, F.current);
	}

	function syncToolbarToWrap(buttons, wrap) {
		if (!buttons || !wrap) {
			return;
		}

		moveOnto(toolbarHost(), buttons);

		var wr = wrap.getBoundingClientRect();
		var out = controlOutPx();

		buttons.style.setProperty('--fb-sync-top', wr.top - out + 'px');
		buttons.style.setProperty('--fb-sync-left', wr.left + 'px');
		buttons.style.setProperty('--fb-sync-width', wr.width + 'px');
		buttons.classList.add('is-synced');
	}

	function mountControls() {
		var wrap = wrapEl();
		if (!wrap) {
			return;
		}

		ensureButtonsAlive();
		syncToolbarToWrap(document.getElementById('fancybox-buttons'), wrap);

		moveOnto(wrap, document.querySelector('a.fancybox-close'));
		moveOnto(wrap, document.querySelector('a.fancybox-nav.fancybox-prev'));
		moveOnto(wrap, document.querySelector('a.fancybox-nav.fancybox-next'));
	}

	function clearToolbarSync() {
		var buttons = document.getElementById('fancybox-buttons');
		if (!buttons) {
			return;
		}
		buttons.classList.remove('is-synced');
		buttons.style.removeProperty('--fb-sync-top');
		buttons.style.removeProperty('--fb-sync-left');
		buttons.style.removeProperty('--fb-sync-width');
	}

	function bind() {
		if (typeof window.jQuery === 'undefined') {
			return;
		}
		var $ = window.jQuery;
		$(document).on('afterShow onUpdate', mountControls);
		$(document).on('beforeClose', clearToolbarSync);
		$(window).on('resize.rmFancyboxControls', function () {
			if (document.querySelector('.fancybox-wrap')) {
				mountControls();
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bind);
	} else {
		bind();
	}
})();
