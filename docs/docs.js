const reference = document.querySelector('#aside-reference');

function showActive() {
	const item = reference.querySelector('[aria-current="page"]');
	if (!item || !reference.getClientRects().length) return;
	const bounds = reference.getBoundingClientRect();
	const link = item.getBoundingClientRect();
	if (link.bottom > bounds.bottom) reference.scrollTop += link.bottom - bounds.bottom;
	if (link.top < bounds.top) reference.scrollTop -= bounds.top - link.top;
}

function updateIntro() {
	if (location.pathname === '/' || location.pathname === '/index.html') {
		const quickstart = location.hash === '#empieza';
		const intro = reference.querySelector('a[href="/"]');
		const quick = reference.querySelector('a[href="/#empieza"]');
		intro.toggleAttribute('aria-current', !quickstart);
		if (!quickstart) intro.setAttribute('aria-current', 'page');
		quick.toggleAttribute('aria-current', quickstart);
		if (quickstart) quick.setAttribute('aria-current', 'page');
	}
	requestAnimationFrame(showActive);
}

updateIntro();
window.addEventListener('hashchange', updateIntro);
window.addEventListener('resize', showActive);
window.addEventListener('pageshow', updateIntro);
