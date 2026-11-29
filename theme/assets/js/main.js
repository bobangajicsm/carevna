/* Carevna – ponašanje stranica (bez biblioteka). */
(function () {
	'use strict';

	var body = document.body;
	var lastFocus = null;

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function lock(on) { body.classList.toggle('is-locked', on); }

	/* ---------- Mobilni meni ---------- */
	var menu = $('#mobile-menu');
	function openMenu() {
		if (!menu) { return; }
		lastFocus = document.activeElement;
		menu.hidden = false;
		lock(true);
		$$('.js-menu-open').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
		var close = $('.js-menu-close', menu);
		if (close) { close.focus(); }
	}
	function closeMenu() {
		if (!menu || menu.hidden) { return; }
		menu.hidden = true;
		lock(false);
		$$('.js-menu-open').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
		if (lastFocus) { lastFocus.focus(); }
	}
	$$('.js-menu-open').forEach(function (b) { b.addEventListener('click', openMenu); });
	$$('.js-menu-close').forEach(function (b) { b.addEventListener('click', closeMenu); });

	/* ---------- Pretraga ---------- */
	var search = $('#search-panel');
	$$('.js-search-toggle').forEach(function (b) {
		b.addEventListener('click', function () {
			if (!search) { return; }
			var open = search.hidden;
			search.hidden = !open;
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { var input = $('input[type="search"]', search); if (input) { input.focus(); } }
		});
	});

	/* ---------- Filteri ---------- */
	var drawer = $('#filter-panel');
	function openDrawer() {
		if (!drawer) { return; }
		lastFocus = document.activeElement;
		drawer.hidden = false;
		lock(true);
		requestAnimationFrame(function () { drawer.classList.add('is-open'); });
		$$('.js-filter-open').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
		var first = $('.drawer__head button', drawer);
		if (first) { first.focus(); }
	}
	function closeDrawer() {
		if (!drawer || drawer.hidden) { return; }
		drawer.classList.remove('is-open');
		$$('.js-filter-open').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
		setTimeout(function () { drawer.hidden = true; lock(false); }, 300);
		if (lastFocus) { lastFocus.focus(); }
	}
	$$('.js-filter-open').forEach(function (b) { b.addEventListener('click', openDrawer); });
	$$('.js-filter-close').forEach(function (b) { b.addEventListener('click', closeDrawer); });

	// Cena: brzi raspon i polja Od/Do ne smeju da se svađaju.
	$$('.js-price-range').forEach(function (radio) {
		radio.addEventListener('change', function () {
			var parts = radio.value.split('-');
			var min = $('#f-min'); var max = $('#f-max');
			if (min) { min.value = parts[0] || ''; }
			if (max) { max.value = parts[1] || ''; }
		});
	});
	$$('.js-price-input').forEach(function (input) {
		input.addEventListener('input', function () {
			$$('.js-price-range').forEach(function (r) { r.checked = false; });
		});
	});
	if (drawer) {
		var form = $('form', drawer);
		form.addEventListener('submit', function () {
			// Prazna polja ne šaljemo, da URL ostane čist.
			$$('input', form).forEach(function (i) {
				if ((i.type === 'text' || i.type === 'number') && !i.value) { i.disabled = true; }
			});
			var range = $('.js-price-range:checked', form);
			if (range) { $$('.js-price-input', form).forEach(function (i) { i.disabled = true; }); }
		});
	}

	// Sortiranje: menja se odmah.
	$$('.js-sort').forEach(function (select) {
		select.addEventListener('change', function () { select.form.submit(); });
	});

	/* ---------- Escape zatvara sve ---------- */
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		closeDrawer();
		closeMenu();
		if (search && !search.hidden) { search.hidden = true; }
	});

	/* ---------- Omiljeno (čuva se u pregledaču) ---------- */
	var WISH_KEY = 'carevna_wish';
	function getWish() {
		try { return JSON.parse(localStorage.getItem(WISH_KEY) || '[]'); } catch (e) { return []; }
	}
	function setWish(list) {
		try { localStorage.setItem(WISH_KEY, JSON.stringify(list)); } catch (e) { /* privatni režim */ }
	}
	function paintWish(ctx) {
		var list = getWish();
		$$('.js-wish', ctx).forEach(function (b) {
			var on = list.indexOf(String(b.dataset.product)) !== -1;
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
	}
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.js-wish') : null;
		if (!btn) { return; }
		e.preventDefault();
		var id = String(btn.dataset.product);
		var list = getWish();
		var i = list.indexOf(id);
		if (i === -1) { list.push(id); } else { list.splice(i, 1); }
		setWish(list);
		paintWish();
	});
	paintWish();

	/* ---------- Učitaj još (telefon) ---------- */
	document.addEventListener('click', function (e) {
		var more = e.target.closest ? e.target.closest('.js-load-more') : null;
		if (!more || !window.fetch || !window.DOMParser) { return; }
		e.preventDefault();
		if (more.classList.contains('is-loading')) { return; }
		more.classList.add('is-loading');
		more.textContent = 'Učitavam…';
		fetch(more.href, { credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var grid = $('.product-grid');
				$$('.product-grid > li', doc).forEach(function (li) { grid.appendChild(li); });
				paintWish(grid);
				var oldPager = more.closest('.pager');
				var newPager = $('.pager', doc);
				if (oldPager && newPager) {
					var shown = Math.min(Number(newPager.dataset.shown), Number(newPager.dataset.total));
					var shownEl = $('.js-pager-shown', oldPager);
					if (shownEl) { shownEl.textContent = shown; }
					var bar = $('.js-pager-bar', oldPager);
					if (bar) { bar.style.width = Math.round(shown / Number(newPager.dataset.total) * 100) + '%'; }
					var nextMore = $('.js-load-more', newPager);
					if (nextMore) {
						more.href = nextMore.href;
						more.textContent = nextMore.textContent;
						more.classList.remove('is-loading');
					} else {
						more.remove();
					}
				}
			})
			.catch(function () { window.location.href = more.href; });
	});
})();
