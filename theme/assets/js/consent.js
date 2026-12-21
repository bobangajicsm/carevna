/* Carevna – saglasnost za kolačiće, Meta piksel i Google Analytics 4 (tek posle "Prihvatam"). */
(function () {
	'use strict';

	var cfg = window.carevnaTrack;
	if (!cfg || (!cfg.fb && !cfg.ga)) { return; }

	var KEY = 'carevna_consent';
	var bar = document.getElementById('cookie-bar');
	var loaded = false;

	function getConsent() {
		var m = document.cookie.match(/(?:^|; )carevna_consent=(all|necessary)/);
		return m ? m[1] : null;
	}
	function setConsent(value) {
		var secure = location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = KEY + '=' + value + '; path=/; max-age=' + (180 * 86400) + '; SameSite=Lax' + secure;
	}

	/* GA4 nazivi i stavke za iste događaje. */
	var gaNames = { ViewContent: 'view_item', AddToCart: 'add_to_cart', InitiateCheckout: 'begin_checkout', Purchase: 'purchase', Search: 'search' };
	function gaParams(name, data, orderId) {
		if (name === 'Search') { return { search_term: data.search_string }; }
		var params = { currency: data.currency || 'RSD', value: data.value || 0 };
		params.items = (data.content_ids || []).map(function (id) { return { item_id: String(id), item_name: data.content_name || undefined }; });
		if (orderId) { params.transaction_id = String(orderId); }
		return params;
	}

	/* Meta ne podržava RSD: vrednost ide u EUR po kursu iz Podešavanja → Opšte (isti kao Meta feed). */
	function metaData(data) {
		var rate = Number(cfg.eur) || 0;
		if (!data || data.currency !== 'RSD' || !rate) { return data; }
		var out = {};
		Object.keys(data).forEach(function (k) { out[k] = data[k]; });
		out.value = Math.round((Number(data.value) || 0) / rate * 100) / 100;
		out.currency = 'EUR';
		return out;
	}

	function track(name, data, orderId) {
		if (!loaded) { return; }
		// Kupovina se šalje jednom, i kad se strana "Hvala" osveži.
		if (orderId) {
			try {
				if (localStorage.getItem('carevna_px_' + orderId)) { return; }
				localStorage.setItem('carevna_px_' + orderId, '1');
			} catch (e) { /* privatni režim */ }
		}
		if (cfg.fb && window.fbq) {
			window.fbq('track', name, metaData(data), orderId ? { eventID: 'order-' + orderId } : undefined);
		}
		if (cfg.ga && window.gtag && gaNames[name]) {
			window.gtag('event', gaNames[name], gaParams(name, data, orderId));
		}
	}

	function loadScript(src) {
		var s = document.createElement('script');
		s.async = true;
		s.src = src;
		document.head.appendChild(s);
	}

	function load() {
		if (loaded) { return; }
		loaded = true;

		if (cfg.fb) {
			/* Zvanični Meta kod, bez inline skripte. */
			var n = window.fbq = function () {
				if (n.callMethod) { n.callMethod.apply(n, arguments); } else { n.queue.push(arguments); }
			};
			if (!window._fbq) { window._fbq = n; }
			n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
			loadScript('https://connect.facebook.net/en_US/fbevents.js');
			window.fbq('init', cfg.fb, cfg.user || {});
			window.fbq('track', 'PageView');
		}
		if (cfg.ga) {
			window.dataLayer = window.dataLayer || [];
			window.gtag = function () { window.dataLayer.push(arguments); };
			loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga));
			window.gtag('js', new Date());
			window.gtag('config', cfg.ga, { anonymize_ip: true });
		}

		(cfg.events || []).forEach(function (ev) { track(ev.name, ev.data || {}, ev.order); });
	}

	function hideBar() { if (bar) { bar.hidden = true; } }
	function showBar() { if (bar) { bar.hidden = false; } }

	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.js-consent') : null;
		if (btn) {
			var value = btn.dataset.consent === 'all' ? 'all' : 'necessary';
			var before = getConsent();
			setConsent(value);
			hideBar();
			if (value === 'all') {
				load();
			} else if (before === 'all') {
				// Povlačenje saglasnosti: već učitane skripte nestaju tek posle osvežavanja.
				location.reload();
			}
			return;
		}
		var open = e.target.closest ? e.target.closest('.js-consent-open') : null;
		if (open) { e.preventDefault(); showBar(); }
	});

	// Dodato u korpu (strana proizvoda).
	document.body.addEventListener('carevna:added', function (e) {
		var d = (e && e.detail) || {};
		track('AddToCart', { content_ids: [String(d.variation || d.id || '')], content_name: d.name || '', content_type: 'product', value: d.value || 0, currency: 'RSD' });
	});

	var consent = getConsent();
	if (consent === 'all') { load(); } else if (!consent) { showBar(); }

	// Link "Podešavanja kolačića" u footeru.
	document.querySelectorAll('.js-consent-open').forEach(function (a) { a.hidden = false; });
})();
