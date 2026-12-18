(function () {
	'use strict';

	function init(root) {
		var input = root.querySelector('.wsu-hp-table-search');
		var select = root.querySelector('.wsu-hp-table-brand');
		var form = root.querySelector('.wsu-hp-table-form');
		var tbody = root.querySelector('tbody');
		var pager = root.querySelector('.wsu-hp-pager');
		var pdf = root.querySelector('.wsu-hp-pdf');
		var timer = null;
		var counter = 0;

		function request(page, scroll) {
			var id = ++counter;
			var data = new FormData();
			data.append('action', 'wsu_hp_table');
			data.append('page_id', root.dataset.pageId);
			data.append('per_page', root.dataset.perPage);
			data.append('qty', root.dataset.quantity === '1' ? '1' : '');
			data.append('none', root.dataset.none || '');
			data.append('s', input.value);
			data.append('merk', select ? select.value : '');
			data.append('page', page);

			root.classList.add('is-loading');

			fetch(wsuHpTable.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (id !== counter) { return; }
					root.classList.remove('is-loading');
					if (!res.success) { pager.textContent = wsuHpTable.error; return; }
					tbody.innerHTML = res.data.rows;
					pager.innerHTML = res.data.pager;
					if (pdf) { pdf.href = res.data.pdf; }
					if (scroll) { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
				})
				.catch(function () {
					if (id === counter) {
						root.classList.remove('is-loading');
						pager.textContent = wsuHpTable.error;
					}
				});
		}

		form.addEventListener('submit', function (e) { e.preventDefault(); request(1, false); });
		input.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(function () { request(1, false); }, 250);
		});
		if (select) { select.addEventListener('change', function () { request(1, false); }); }

		pager.addEventListener('click', function (e) {
			var a = e.target.closest('a[data-page]');
			if (!a) { return; }
			e.preventDefault();
			request(parseInt(a.dataset.page, 10), true);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.wsu-hp-table-wrap').forEach(init);
	});
})();
