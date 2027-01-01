/* Carevna – ponašanje stranica (bez biblioteka). */
(function () {
	'use strict';

	var body = document.body;
	var lastFocus = null;

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function lock(on) { body.classList.toggle('is-locked', on); }

	/* ---------- Broj u korpi iz kolačića (radi i na keširanoj strani) ---------- */
	(function () {
		var m = document.cookie.match(/(?:^|; )carevna_cart=(\d+)/);
		var count = m ? Number(m[1]) : (document.cookie.indexOf('woocommerce_items_in_cart=') === -1 ? 0 : null);
		if (count === null) { return; }
		$$('.js-cart-count').forEach(function (el) {
			el.textContent = count;
			if (el.classList.contains('hdr-cart__badge')) { el.hidden = count === 0; }
		});
	})();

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

	/* ---------- Landing hero na telefonu: slajder, tačkica prati sliku ---------- */
	$$('.js-hero-track').forEach(function (track) {
		var dots = $$('.lp-hero__dots span', track.parentNode);
		if (!dots.length) { return; }
		var mark = function () {
			var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
			dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
		};
		track.addEventListener('scroll', mark, { passive: true });
		mark();
	});

	/* ---------- Podmeni (telefon: otvara se dugmetom pored kategorije) ---------- */
	$$('.js-sub-toggle').forEach(function (b) {
		b.addEventListener('click', function () {
			var li = b.parentNode;
			var open = !li.classList.contains('is-open');
			li.classList.toggle('is-open', open);
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	});

	/* ---------- Korpa: količina ---------- */
	var cartForm = $('.js-cart-form');
	if (cartForm) {
		var cartTimer = null;
		var submitCart = function () {
			clearTimeout(cartTimer);
			cartTimer = setTimeout(function () {
				cartForm.classList.add('is-updating');
				cartForm.submit();
			}, 450);
		};
		$$('.js-qty', cartForm).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var input = $('.js-qty-input', btn.parentNode);
				if (!input) { return; }
				var max = input.max ? Number(input.max) : Infinity;
				var next = Math.min(max, Math.max(0, (Number(input.value) || 0) + Number(btn.dataset.step)));
				input.value = next;
				submitCart();
			});
		});
		$$('.js-qty-input', cartForm).forEach(function (input) {
			input.addEventListener('change', submitCart);
		});
	}

	/* ---------- Naplata: poklon i sažetak ---------- */
	$$('.js-gift-toggle').forEach(function (box) {
		var panel = document.getElementById(box.getAttribute('aria-controls'));
		var sync = function (focus) {
			if (!panel) { return; }
			panel.hidden = !box.checked;
			box.setAttribute('aria-expanded', box.checked ? 'true' : 'false');
			if (box.checked && focus) {
				var area = $('textarea', panel);
				if (area) { area.focus(); }
			}
		};
		box.addEventListener('change', function () { sync(true); });
		sync(false);
	});

	$$('.js-summary-toggle').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var box = btn.closest('.js-co-summary');
			if (!box) { return; }
			var open = !box.classList.contains('is-open');
			box.classList.toggle('is-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			var label = $('.js-summary-label', btn);
			if (label) { label.textContent = open ? 'Sakrij porudžbinu' : 'Prikaži porudžbinu'; }
		});
	});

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
		document.dispatchEvent(new CustomEvent('carevna:wish', { detail: { id: id, on: i === -1 } }));
	});
	paintWish();

	/* ---------- Strana Omiljeno ---------- */
	var wishPage = $('.js-wish-page');
	if (wishPage) {
		var wishGrid = $('.js-wish-grid', wishPage);
		var wishCount = $('.js-wish-count', wishPage);
		var plural = function (n) {
			var d = n % 10, h = n % 100;
			if (d === 1 && h !== 11) { return n + ' komad'; }
			if (d >= 2 && d <= 4 && (h < 12 || h > 14)) { return n + ' komada'; }
			return n + ' komada';
		};
		var syncWishPage = function () {
			var n = $$('.product-card', wishGrid).length;
			wishCount.hidden = n === 0;
			wishCount.textContent = plural(n);
			$('.js-wish-empty', wishPage).hidden = n > 0;
			var note = $('.wish-page__note', wishPage);
			if (note) { note.hidden = n === 0; }
			var more = $('.js-wish-more', wishPage);
			if (more) { more.hidden = n > 0; }
		};
		var ids = getWish();
		if (!ids.length) {
			syncWishPage();
		} else {
			wishPage.classList.add('is-loading');
			fetch(wishPage.dataset.endpoint + '?ids=' + encodeURIComponent(ids.join(',')), { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (data) {
					wishGrid.innerHTML = data.html || '';
					// Proizvodi kojih više nema (obrisani, nevidljivi) ispadaju sa liste.
					if (Array.isArray(data.ids)) { setWish(ids.filter(function (x) { return data.ids.indexOf(String(x)) !== -1; })); }
					paintWish(wishGrid);
					syncWishPage();
				})
				.catch(syncWishPage)
				.then(function () { wishPage.classList.remove('is-loading'); });
		}
		document.addEventListener('carevna:wish', function (e) {
			if (e.detail.on) { return; }
			var btn = wishGrid.querySelector('.js-wish[data-product="' + e.detail.id + '"]');
			var card = btn ? btn.closest('li, .product-card') : null;
			if (card) { card.remove(); }
			syncWishPage();
		});
	}

	/* ---------- Strana proizvoda ---------- */
	var pdpForm = $('.js-pdp-form');
	var sticky = $('.js-sticky-cart');

	function setText(sel, text) { $$(sel).forEach(function (el) { el.textContent = text; }); }

	if (pdpForm) {
		var variations = {};
		var hints = {};
		try { variations = JSON.parse(pdpForm.dataset.variations || '{}'); } catch (e) { /* prazno */ }
		try { hints = JSON.parse(pdpForm.dataset.hints || '{}'); } catch (e) { /* prazno */ }
		var idInput = $('.js-variation-id', pdpForm);

		var onVariant = function (input) {
			var v = variations[input.value];
			if (idInput && v) { idInput.value = v.id; }
			if (v) { setText('.js-price', v.price); }
			var hint = $('.js-hint', pdpForm);
			if (hint && hints[input.value]) { hint.textContent = hints[input.value]; }
			setText('.js-variant-label', input.dataset.label || '');
			$$('.js-guide-card').forEach(function (c) { c.classList.toggle('is-selected', c.dataset.value === input.value); });
			// Promena varijante vraća dugme "Dodaj u korpu".
			$$('.js-added').forEach(function (a) { a.hidden = true; });
			$$('.js-add, .js-sticky-add').forEach(function (b) { b.hidden = false; });
		};
		$$('.js-variant', pdpForm).forEach(function (input) {
			input.addEventListener('change', function () { onVariant(input); });
		});

		var addToCart = function () {
			var data = window.carevnaData || {};
			if (!data.addToCartUrl || !window.fetch) { pdpForm.submit(); return; }
			var productId = (idInput && idInput.value && idInput.value !== '0') ? idInput.value : pdpForm.querySelector('[name="product_id"]').value;
			var buttons = $$('.js-add, .js-sticky-add');
			var error = $('.js-add-error', pdpForm);
			buttons.forEach(function (b) { b.disabled = true; b.classList.add('is-loading'); });
			if (error) { error.hidden = true; }
			var body = new URLSearchParams();
			body.append('product_id', productId);
			body.append('quantity', '1');
			fetch(data.addToCartUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					buttons.forEach(function (b) { b.disabled = false; b.classList.remove('is-loading'); });
					if (!res || res.error) {
						if (error) { error.textContent = 'Nije uspelo dodavanje u korpu. Probaj ponovo ili osveži stranu.'; error.hidden = false; }
						return;
					}
					if (res.fragments && res.fragments['span.js-cart-count']) {
						var tmp = document.createElement('div');
						tmp.innerHTML = res.fragments['span.js-cart-count'];
						var count = tmp.textContent.trim();
						setText('.js-cart-count', count);
						$$('.hdr-cart__badge').forEach(function (b) { b.hidden = count === '0'; });
					}
					buttons.forEach(function (b) { b.hidden = true; });
					$$('.js-added').forEach(function (a) { a.hidden = false; });
					var priceEl = $('.js-price');
					var parentInput = pdpForm.querySelector('[name="product_id"]');
					document.body.dispatchEvent(new CustomEvent('carevna:added', { detail: {
						id: parentInput ? parentInput.value : productId,
						variation: productId,
						name: pdpForm.dataset.name || '',
						value: priceEl ? Number(priceEl.textContent.replace(/[^\d]/g, '')) || 0 : 0,
						cart: (res.fragments && res.fragments.carevna_cart) || ''
					} }));
				})
				.catch(function () { pdpForm.submit(); });
		};
		pdpForm.addEventListener('submit', function (e) { e.preventDefault(); addToCart(); });
		$$('.js-sticky-add').forEach(function (b) { b.addEventListener('click', addToCart); });

		// Lepljiva traka: vidi se kad glavno dugme nije na ekranu (i pre skrolovanja do njega) ili ga pokriva traka za kolačiće.
		var actions = $('.pdp-actions');
		if (sticky && actions && 'IntersectionObserver' in window) {
			var cookieBar = document.getElementById('cookie-bar');
			var mainVisible = true;
			var paintSticky = function () {
				var show = !mainVisible || !!(cookieBar && !cookieBar.hidden);
				sticky.classList.toggle('is-visible', show);
				sticky.setAttribute('aria-hidden', show ? 'false' : 'true');
				$$('button, a', sticky).forEach(function (el) { el.tabIndex = show ? 0 : -1; });
			};
			new IntersectionObserver(function (entries) {
				mainVisible = entries[entries.length - 1].intersectionRatio >= 0.6;
				paintSticky();
			}, { threshold: [0, 0.6] }).observe(actions);
			if (cookieBar && 'MutationObserver' in window) {
				new MutationObserver(paintSticky).observe(cookieBar, { attributes: true, attributeFilter: ['hidden'] });
			}
		}
	}

	// Galerija na telefonu: brojač i tačkice.
	var track = $('.js-gallery');
	if (track) {
		var dots = $$('.pdp-gallery__dots span');
		var indexEl = $('.js-gallery-index');
		var ticking = false;
		track.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			requestAnimationFrame(function () {
				var i = Math.round(track.scrollLeft / track.clientWidth);
				if (indexEl) { indexEl.textContent = i + 1; }
				dots.forEach(function (d, n) { d.classList.toggle('is-active', n === i); });
				ticking = false;
			});
		}, { passive: true });
	}

	// Recenzije: otvori formu.
	$$('.js-review-toggle').forEach(function (b) {
		b.addEventListener('click', function () {
			var form = document.getElementById(b.getAttribute('aria-controls'));
			if (!form) { return; }
			form.hidden = !form.hidden;
			b.setAttribute('aria-expanded', form.hidden ? 'false' : 'true');
			if (!form.hidden) { var f = $('textarea, input', form); if (f) { f.focus(); } }
		});
	});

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
				var gridBefore = function (root, pagerEl) { var list = Array.prototype.slice.call(root.querySelectorAll('.product-grid')); var found = null; list.forEach(function (g) { if (pagerEl && (g.compareDocumentPosition(pagerEl) & 4)) { found = g; } }); return found || list[list.length - 1]; };
				var grid = gridBefore(document, more.closest('.pager'));
				var newGrid = gridBefore(doc, doc.querySelector('.pager'));
				if (grid && newGrid) { Array.prototype.slice.call(newGrid.children).forEach(function (li) { if (li.tagName === 'LI') { grid.appendChild(li); } }); }
				paintWish(grid);
				document.dispatchEvent(new CustomEvent('carevna:cards', { detail: { root: grid } }));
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
