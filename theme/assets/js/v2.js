/* Carevna v2: kartica proizvoda (dodaj u korpu, video na hover, prevlačenje na telefonu) i red kategorija. */
(function () {
	'use strict';
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
	var data = window.carevnaData || {};

	/* Dodaj u korpu sa kartice (samo prosti proizvodi; ostali vode na stranu proizvoda). */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.js-card-add');
		if (!btn) { return; }
		e.preventDefault();
		if (!data.addToCartUrl || !window.fetch) { window.location = btn.closest('.product-card').querySelector('a').href; return; }
		var card = btn.closest('.product-card');
		var buttons = $$('.js-card-add', card);
		buttons.forEach(function (b) { b.classList.add('is-loading'); });
		var body = new URLSearchParams();
		body.append('product_id', btn.dataset.product);
		body.append('quantity', '1');
		fetch(data.addToCartUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				buttons.forEach(function (b) { b.classList.remove('is-loading'); });
				if (!res || res.error) { window.location = card.querySelector('a').href; return; }
				if (res.fragments && res.fragments['span.js-cart-count']) {
					var tmp = document.createElement('div');
					tmp.innerHTML = res.fragments['span.js-cart-count'];
					var count = tmp.textContent.trim();
					$$('.js-cart-count').forEach(function (el) { el.textContent = count; });
					$$('.hdr-cart__badge').forEach(function (b) { b.hidden = count === '0'; });
				}
				buttons.forEach(function (b) {
					b.classList.add('is-done');
					if (b.classList.contains('product-card__add')) { b.dataset.label = b.dataset.label || b.textContent; b.textContent = 'Dodato u korpu'; }
				});
				setTimeout(function () {
					buttons.forEach(function (b) { b.classList.remove('is-done'); if (b.dataset.label) { b.textContent = b.dataset.label; } });
				}, 2200);
				document.body.dispatchEvent(new CustomEvent('carevna:added', { detail: {
					id: btn.dataset.product, variation: btn.dataset.product, name: btn.dataset.name || '', value: Number(btn.dataset.price) || 0
				} }));
			})
			.catch(function () { window.location = card.querySelector('a').href; });
	});

	/*
	 * Kartice: video na hover, trakice i video pri prevlačenju, mali preview druge fotke.
	 * Pokreće se za kartice na strani i ponovo za one koje doda "Učitaj još" (događaj carevna:cards).
	 */
	var touch = window.matchMedia && window.matchMedia('(max-width: 959px)').matches;
	var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var peeked = 0;
	var peekObserver = (touch && !calm && 'IntersectionObserver' in window) ? new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (!entry.isIntersecting) { return; }
			var slides = entry.target;
			peekObserver.unobserve(slides);
			if (slides.scrollLeft > 0) { return; }
			var delay = 350 + (peeked++ % 2) * 180;
			setTimeout(function () {
				slides.classList.add('is-peek');
				setTimeout(function () { slides.classList.remove('is-peek'); }, 700);
			}, delay);
		});
	}, { threshold: 0.85 }) : null;

	function initCards(root) {
		$$('.product-card__media', root).forEach(function (media) {
			if (media.dataset.cvInit) { return; }
			media.dataset.cvInit = '1';
			var slides = media.querySelector('.product-card__slides');
			var video = media.querySelector('video');
			if (video) {
				media.addEventListener('mouseenter', function () { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } });
				media.addEventListener('mouseleave', function () { video.pause(); });
			}
			if (!slides) { return; }
			var dots = $$('.product-card__dots i', media);
			var videoIndex = video ? $$('.product-card__slide', slides).indexOf(video.closest('.product-card__slide')) : -1;
			var ticking = false;
			slides.addEventListener('scroll', function () {
				if (ticking) { return; }
				ticking = true;
				window.requestAnimationFrame(function () {
					ticking = false;
					var index = Math.round(slides.scrollLeft / Math.max(1, slides.clientWidth));
					dots.forEach(function (d, i) { d.classList.toggle('is-on', i === index); });
					if (video) {
						if (index === videoIndex) { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } } else { video.pause(); }
					}
				});
			}, { passive: true });
			if (peekObserver && $$('.product-card__slide', slides).length > 1) { peekObserver.observe(slides); }
		});
	}
	initCards(document);
	document.addEventListener('carevna:cards', function (e) { initCards((e.detail && e.detail.root) || document); });
	// Kartice koje stignu kasnije (Omiljeno, Učitaj još, bilo šta što ubaci JS): pokreni ih čim se pojave.
	if ('MutationObserver' in window) {
		var cardTimer = 0;
		new MutationObserver(function (list) {
			for (var i = 0; i < list.length; i++) {
				if (list[i].addedNodes.length) {
					clearTimeout(cardTimer);
					cardTimer = setTimeout(function () { initCards(document); }, 50);
					return;
				}
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	/* Red kategorija: strelice pomeraju red, a gase se na krajevima. */
	$$('.js-row').forEach(function (row) {
		var section = row.closest('section');
		var prev = section && section.querySelector('.js-row-prev');
		var next = section && section.querySelector('.js-row-next');
		if (!prev || !next) { return; }
		var update = function () {
			prev.disabled = row.scrollLeft <= 2;
			next.disabled = row.scrollLeft + row.clientWidth >= row.scrollWidth - 2;
		};
		prev.addEventListener('click', function () { row.scrollBy({ left: -row.clientWidth * 0.8, behavior: 'smooth' }); });
		next.addEventListener('click', function () { row.scrollBy({ left: row.clientWidth * 0.8, behavior: 'smooth' }); });
		row.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		update();
	});
})();

/* Galerija proizvoda: sličice, strelice, brojač; video se pušta kad je na ekranu. */
(function () {
	var root = document.querySelector('.js-pdp-gallery');
	if (!root) { return; }
	var track = root.querySelector('.js-pdp-track');
	var slides = Array.prototype.slice.call(track.children);
	var thumbs = Array.prototype.slice.call(root.querySelectorAll('.js-pdp-thumb'));
	var prev = root.querySelector('.js-pdp-prev');
	var next = root.querySelector('.js-pdp-next');
	var indexEl = root.querySelector('.js-pdp-index');
	var current = -1;

	function go(i) {
		i = Math.max(0, Math.min(slides.length - 1, i));
		track.scrollTo({ left: i * track.clientWidth, behavior: 'smooth' });
	}
	function sync() {
		var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
		if (i === current) { return; }
		current = i;
		if (indexEl) { indexEl.textContent = i + 1; }
		if (prev) { prev.disabled = i <= 0; }
		if (next) { next.disabled = i >= slides.length - 1; }
		thumbs.forEach(function (t, n) {
			t.classList.toggle('is-active', n === i);
			t.setAttribute('aria-selected', n === i ? 'true' : 'false');
			if (n === i && t.parentNode.scrollWidth > t.parentNode.clientWidth) {
				t.parentNode.scrollTo({ left: t.offsetLeft - 16, behavior: 'smooth' });
			}
		});
		slides.forEach(function (s, n) {
			var v = s.querySelector('video');
			if (!v) { return; }
			if (n === i) { v.preload = 'auto'; var p = v.play(); if (p && p.catch) { p.catch(function () {}); } } else { v.pause(); }
		});
	}
	var ticking = false;
	track.addEventListener('scroll', function () {
		if (ticking) { return; }
		ticking = true;
		requestAnimationFrame(function () { ticking = false; sync(); });
	}, { passive: true });
	thumbs.forEach(function (t) { t.addEventListener('click', function () { go(Number(t.dataset.i)); }); });
	if (prev) { prev.addEventListener('click', function () { go(current - 1); }); }
	if (next) { next.addEventListener('click', function () { go(current + 1); }); }
	track.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowRight') { e.preventDefault(); go(current + 1); }
		if (e.key === 'ArrowLeft') { e.preventDefault(); go(current - 1); }
	});
	window.addEventListener('resize', function () { track.scrollLeft = Math.max(0, current) * track.clientWidth; });
	sync();
})();

/* Header: na desktopu se zalepi gore u smanjenom obliku (meni se vraća pri skrolu nagore); korpa poskoči kad se doda proizvod. */
(function () {
	'use strict';
	var header = document.querySelector('.site-header');
	if (!header) { return; }
	var root = document.documentElement;
	var cart = Array.prototype.slice.call(header.querySelectorAll('.hdr-cart'));

	/* Korpa: boja kad ima nešto u njoj + mali skok posle dodavanja. */
	var markCart = function () {
		var el = header.querySelector('.js-cart-count');
		var n = el ? Number(el.textContent.trim()) || 0 : 0;
		cart.forEach(function (c) { c.classList.toggle('has-items', n > 0); });
	};
	markCart();
	document.body.addEventListener('carevna:added', function () {
		markCart();
		cart.forEach(function (c) {
			c.classList.remove('is-bump');
			void c.offsetWidth;
			c.classList.add('is-bump');
		});
		setTimeout(function () { cart.forEach(function (c) { c.classList.remove('is-bump'); }); }, 700);
	});

	/* Lepljenje samo na desktopu (na telefonu je header već sticky iz CSS-a). */
	var mq = window.matchMedia('(min-width: 960px)');
	var spacer = document.createElement('div');
	spacer.className = 'site-header-spacer';
	spacer.setAttribute('aria-hidden', 'true');
	header.parentNode.insertBefore(spacer, header.nextSibling);

	var stuck = false;
	var lastY = window.pageYOffset;
	var ticking = false;

	var setHeight = function () {
		root.style.setProperty('--hdr-stuck-h', stuck ? header.offsetHeight + 'px' : '0px');
	};
	var unstick = function () {
		stuck = false;
		header.classList.remove('is-stuck', 'is-nav-open');
		spacer.style.display = 'none';
		setHeight();
	};
	var update = function () {
		ticking = false;
		if (!mq.matches) { if (stuck) { unstick(); } return; }
		var y = window.pageYOffset;
		/* Granica: dno headera u normalnom položaju (spacer ga zamenjuje dok je zalepljen). */
		var anchor = stuck ? spacer : header;
		var limit = anchor.getBoundingClientRect().bottom + y;
		if (!stuck && y > limit) {
			spacer.style.height = header.offsetHeight + 'px';
			spacer.style.display = 'block';
			stuck = true;
			header.classList.add('is-stuck');
		} else if (stuck && y <= limit - spacer.offsetHeight) {
			unstick();
			lastY = y;
			return;
		}
		if (stuck) {
			var delta = y - lastY;
			if (delta < -6) { header.classList.add('is-nav-open'); }
			else if (delta > 6 && !header.contains(document.activeElement)) { header.classList.remove('is-nav-open'); }
			setHeight();
		}
		lastY = y;
	};
	window.addEventListener('scroll', function () {
		if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
	}, { passive: true });
	window.addEventListener('resize', update);
	update();
})();
