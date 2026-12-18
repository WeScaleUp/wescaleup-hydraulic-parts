(function () {
	'use strict';

	function init(root) {
		var form = root.querySelector('.wsu-hp-search-form');
		var input = root.querySelector('.wsu-hp-search-input');
		var select = root.querySelector('.wsu-hp-brand-select');
		var list = root.querySelector('.wsu-hp-list');
		var status = root.querySelector('.wsu-hp-search-status');
		var more = root.querySelector('.wsu-hp-more');
		var timer = null;
		var counter = 0;

		function request(page, append) {
			var id = ++counter;
			var data = new FormData();
			data.append('action', 'wsu_hp_search');
			data.append('s', input.value);
			data.append('merk', select ? select.value : '');
			data.append('page', page);
			data.append('per_page', root.dataset.perPage || 20);
			data.append('quote_url', root.dataset.quoteUrl || '');
			data.append('request', root.dataset.request || '');
			data.append('none', root.dataset.none || '');
			data.append('hint', root.dataset.hint || '');

			status.textContent = wsuHpSearch.loading;

			fetch(wsuHpSearch.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (id !== counter) { return; }
					status.textContent = '';
					if (!res.success) { status.textContent = wsuHpSearch.error; return; }
					if (append) {
						list.insertAdjacentHTML('beforeend', res.data.html);
					} else {
						list.innerHTML = res.data.html;
					}
					more.dataset.page = page;
					more.dataset.pages = res.data.pages;
					more.hidden = !(res.data.pages > page);
				})
				.catch(function () {
					if (id === counter) { status.textContent = wsuHpSearch.error; }
				});
		}

		function run() { request(1, false); }

		form.addEventListener('submit', function (e) { e.preventDefault(); run(); });
		input.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(run, 250);
		});
		if (select) { select.addEventListener('change', run); }
		more.addEventListener('click', function () {
			request(parseInt(more.dataset.page, 10) + 1, true);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.wsu-hp-search').forEach(init);
	});
})();
