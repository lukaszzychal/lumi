/**
 * "After the visit" note: switches the visible sheet as soon as a visit is chosen (no reload).
 * Without JavaScript the page still works through the "Pokaż kartkę" button and ?wizyta= links.
 */
(function () {
	const root = document.querySelector('[data-lumi-notes]');
	if (!root) return;
	const select = root.querySelector('#lumi-visit');
	const status = root.querySelector('[data-lumi-note-status]');
	const sheets = root.querySelectorAll('.lumi-note-sheet');
	const links = root.querySelectorAll('.lumi-note-others a[data-note]');
	root.classList.add('is-enhanced');

	function show(id, announce) {
		let shown = null;
		sheets.forEach((sheet) => {
			const match = sheet.dataset.note === id;
			sheet.hidden = !match;
			if (match) shown = sheet;
		});
		if (!shown) return;
		select.value = id;
		links.forEach((a) => (a.dataset.note === id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
		const url = new URL(window.location.href);
		url.searchParams.set('wizyta', id);
		window.history.replaceState(null, '', url);
		if (announce) status.textContent = `Kartka ${shown.dataset.title}.`;
	}

	select.addEventListener('change', () => show(select.value, true));
	links.forEach((a) => a.addEventListener('click', (event) => {
		event.preventDefault();
		show(a.dataset.note, true);
		select.focus();
	}));
})();
