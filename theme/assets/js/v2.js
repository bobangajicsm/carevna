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

	/* Video: na desktopu kreće na hover, na telefonu kad se prevuče na njega. */
	$$('.product-card__media.has-video').forEach(function (media) {
		var video = media.querySelector('video');
		if (!video) { return; }
		media.addEventListener('mouseenter', function () { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } });
		media.addEventListener('mouseleave', function () { video.pause(); });
	});

	/* Tačkice i video na telefonu: prati koja je fotka na ekranu. */
	$$('.product-card__slides').forEach(function (slides) {
		var dots = $$('.product-card__dots i', slides.parentNode);
		var video = slides.querySelector('video');
		var ticking = false;
		slides.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			window.requestAnimationFrame(function () {
				ticking = false;
				var index = Math.round(slides.scrollLeft / Math.max(1, slides.clientWidth));
				dots.forEach(function (d, i) { d.classList.toggle('is-on', i === index); });
				if (video) {
					if (index === 1) { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } } else { video.pause(); }
				}
			});
		}, { passive: true });
	});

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
