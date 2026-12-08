/**
 * Work track via Embla Carousel (progressive enhance).
 * Markup: .work-scroll (viewport) > .work-track (container) > .work-card (slides).
 * Nav: .work-nav-prev / .work-nav-next on .work-stage.
 * --work-focus (0–1) drives scale + saturation toward the centered card.
 */
(function () {
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	/**
	 * @param {HTMLElement} stage
	 * @param {{ scrollPrev: Function, scrollNext: Function, canScrollPrev: Function, canScrollNext: Function, on: Function }} embla
	 * @param {HTMLButtonElement|null} prev
	 * @param {HTMLButtonElement|null} next
	 */
	function bindNav(stage, embla, prev, next) {
		function sync() {
			if (prev) {
				prev.disabled = !embla.canScrollPrev();
			}
			if (next) {
				next.disabled = !embla.canScrollNext();
			}
		}

		if (prev) {
			prev.addEventListener('click', function () {
				embla.scrollPrev();
			});
		}
		if (next) {
			next.addEventListener('click', function () {
				embla.scrollNext();
			});
		}

		embla.on('select', sync);
		embla.on('reInit', sync);
		sync();
		stage.classList.add('is-ready');
	}

	/**
	 * Distance from viewport center → --work-focus (1 = middle/big card).
	 * @param {{ slideNodes: Function }} embla
	 * @param {HTMLElement} viewport
	 */
	function tweenFocus(embla, viewport) {
		var slides = embla.slideNodes();
		if (reduceMotion.matches) {
			slides.forEach(function (slide) {
				slide.style.setProperty('--work-focus', '1');
			});
			return;
		}

		var bounds = viewport.getBoundingClientRect();
		var centerX = bounds.left + bounds.width / 2;

		slides.forEach(function (slide) {
			var rect = slide.getBoundingClientRect();
			var slideCenter = rect.left + rect.width / 2;
			var dist = Math.abs(slideCenter - centerX);
			/* Fall off across ~1.15 card widths so side peeks read quiet. */
			var range = Math.max(rect.width * 1.15, 1);
			var focus = 1 - Math.min(1, dist / range);
			slide.style.setProperty('--work-focus', focus.toFixed(3));
		});
	}

	function initWorkCarousel(viewport) {
		if (typeof EmblaCarousel !== 'function') {
			return;
		}

		var stage = viewport.closest('.work-stage');
		var container = viewport.querySelector('.work-track');
		if (!container || !container.querySelector('.work-card')) {
			return;
		}

		var plugins = [];
		if (typeof EmblaCarouselClassNames === 'function') {
			plugins.push(
				EmblaCarouselClassNames({
					snapped: 'is-snapped',
					inView: 'is-in-view',
					draggable: 'is-draggable',
					dragging: 'is-dragging',
				})
			);
		}

		var embla = EmblaCarousel(
			viewport,
			{
				align: 'center',
				containScroll: false,
				dragFree: false,
				loop: false,
				skipSnaps: false,
				startIndex: 0,
			},
			plugins
		);

		viewport.classList.add('is-embla');

		function onScroll() {
			tweenFocus(embla, viewport);
		}

		embla.on('scroll', onScroll);
		embla.on('reInit', onScroll);
		embla.on('select', onScroll);
		embla.on('settle', onScroll);
		onScroll();

		if (stage) {
			bindNav(
				stage,
				embla,
				stage.querySelector('.work-nav-prev'),
				stage.querySelector('.work-nav-next')
			);
		}
	}

	function boot() {
		document.querySelectorAll('.work-stage .work-scroll').forEach(initWorkCarousel);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
