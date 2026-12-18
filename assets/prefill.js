(function () {
	'use strict';
	if (typeof wsuHpPrefill === 'undefined') { return; }

	function fill() {
		var done = false;
		wsuHpPrefill.selectors.forEach(function (sel) {
			var fields;
			try { fields = document.querySelectorAll(sel); } catch (e) { return; }
			fields.forEach(function (el) {
				if (el.value) { return; }
				el.value = wsuHpPrefill.value;
				el.dispatchEvent(new Event('input', { bubbles: true }));
				el.dispatchEvent(new Event('change', { bubbles: true }));
				done = true;
			});
		});
		return done;
	}

	// Formulieren (ook in pop-ups) kunnen later laden: een paar keer proberen.
	var tries = 0;
	function attempt() {
		fill();
		if (++tries < 10) { setTimeout(attempt, 500); }
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', attempt);
	} else {
		attempt();
	}
})();
