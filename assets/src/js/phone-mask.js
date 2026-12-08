/**
 * US phone mask for CF7 tel fields: (xxx) xxx-xxxx
 */
(function () {
	var SELECTOR = '.wpcf7-form input[type="tel"]';

	function digitsOnly(value) {
		return String(value || '')
			.replace(/\D/g, '')
			.slice(0, 10);
	}

	function formatPhone(value) {
		var digits = digitsOnly(value);
		var len = digits.length;

		if (0 === len) {
			return '';
		}
		if (len < 4) {
			return '(' + digits;
		}
		if (len < 7) {
			return '(' + digits.slice(0, 3) + ') ' + digits.slice(3);
		}

		return (
			'(' +
			digits.slice(0, 3) +
			') ' +
			digits.slice(3, 6) +
			'-' +
			digits.slice(6)
		);
	}

	function applyMask(input) {
		var next = formatPhone(input.value);
		if (input.value !== next) {
			input.value = next;
		}
	}

	function onInput(event) {
		var target = event.target;
		if (!target || !target.matches || !target.matches(SELECTOR)) {
			return;
		}
		applyMask(target);
	}

	document.addEventListener('input', onInput);
	document.addEventListener('blur', onInput, true);
})();
