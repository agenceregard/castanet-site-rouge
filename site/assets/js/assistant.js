/* Assistant du club : bulle de questions / réponses. */
(function () {
	var C = window.ACR_ASSISTANT, root = document.querySelector('[data-acr-bot]');
	if (!C || !root) return;
	var btn = root.querySelector('.acr-bot-btn'), panel = root.querySelector('.acr-bot-panel'),
		log = root.querySelector('.acr-bot-log'), form = root.querySelector('.acr-bot-form'),
		input = form.querySelector('input'), chips = root.querySelector('.acr-bot-chips'), started = false, hist = [];

	function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt) e.textContent = txt; return e; }
	/* Mise en forme aérée : une phrase par paragraphe, les énumérations en liste à puces. */
	function list(items) { var u = el('ul'); items.forEach(function (t) { u.appendChild(el('li', '', t.replace(/[.;]\s*$/, ''))); }); return u; }
	function format(txt) {
		if (/\n\s*[-•] /.test(String(txt))) {                        // réponse de l'IA avec une liste à puces
			var b = el('div', 'acr-txt'), ul = null;
			String(txt).split(/\n+/).forEach(function (l) {
				l = l.trim(); if (!l) return;
				if (/^[-•] /.test(l)) { if (!ul) { ul = el('ul'); b.appendChild(ul); } ul.appendChild(el('li', '', l.replace(/^[-•]\s+/, ''))); }
				else { ul = null; b.appendChild(el('p', '', l)); }
			});
			return b;
		}
		var box = el('div', 'acr-txt');
		var parts = String(txt).replace(/\s+/g, ' ').trim().split(/(?<=[.!?…])\s+(?=[A-ZÀ-ÖØ-Þ«(])/);
		parts.forEach(function (ph) {
			var semi = ph.split(/\s;\s/);
			if (semi.length >= 2) {                                   // « A ; B ; C »
				var many = semi.filter(function (x) { return x.indexOf(' : ') > 0; }).length > 1;
				var c = many ? -1 : semi[0].indexOf(' : '), head = c > 0 && c < 60 && !/\d/.test(semi[0].slice(0, c)) ? semi[0].slice(0, c + 2) : '';
				if (head) { semi[0] = semi[0].slice(c + 3); box.appendChild(el('p', 'acr-lead', head.replace(/ :\s*$/, ' :'))); }
				box.appendChild(list(semi)); return;
			}
			var k = ph.indexOf(' : ');
			if (k > 0) {                                              // « … : A, B, C, D »
				var items = ph.slice(k + 3).split(/,\s(?![^()]*\))/);
				if (items.length >= 4 && items.every(function (x) { return x.length < 90; })) {
					box.appendChild(el('p', 'acr-lead', ph.slice(0, k) + ' :')); box.appendChild(list(items)); return;
				}
			}
			if (k > 0 && k < 50) {                                    // « Libellé : détail » → libellé en gras
				var q = el('p'); q.appendChild(el('strong', '', ph.slice(0, k))); q.appendChild(document.createElement('br'));
				q.appendChild(document.createTextNode(ph.slice(k + 3))); box.appendChild(q); return;
			}
			box.appendChild(el('p', '', ph));
		});
		return box;
	}
	function scroll() { log.scrollTop = log.scrollHeight; }
	function botMsg(a) {
		var m = el('div', 'acr-msg bot'); m.appendChild(format(a.texte || a.message || 'Désolé, je n\'ai pas compris.'));
		if (a.liens && a.liens.length) {
			var l = el('div', 'links');
			a.liens.forEach(function (x) { var k = el('a', '', x.label); k.href = x.url; if (x.blank) { k.target = '_blank'; k.rel = 'noopener'; } l.appendChild(k); });
			m.appendChild(l);
		}
		if (a.manque) m.appendChild(el('div', 'manque', 'Aperçu · à compléter sur le site : ' + a.manque));
		log.appendChild(m); scroll(); return m;
	}
	function open(o) {
		root.classList.toggle('open', o); panel.hidden = !o; btn.setAttribute('aria-expanded', o);
		if (o) {
			if (!started) {
				started = true;
				var w = botMsg({ texte: C.accueil });
				if (C.apercu) { var t = el('span', 'acr-bot-tag', 'Aperçu'); root.querySelector('#acr-bot-title').appendChild(t); }
				C.suggestions.forEach(function (s) { var b = el('button', '', s); b.type = 'button'; b.addEventListener('click', function () { ask(s); }); chips.appendChild(b); });
			}
			setTimeout(function () { input.focus(); }, 30);
		} else { btn.focus(); }
	}
	function ask(q) {
		q = (q || '').trim(); if (!q) return;
		log.appendChild(el('div', 'acr-msg me', q)); input.value = '';
		var w = el('div', 'acr-msg bot wait', '…'); log.appendChild(w); scroll();
		fetch(C.url, { method: 'POST', credentials: 'same-origin', headers: C.nonce ? { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce } : { 'Content-Type': 'application/json' }, body: JSON.stringify({ q: q, h: hist.slice(-6) }) })
			.then(function (r) { return r.json(); })
			.then(function (a) { w.remove(); botMsg(a); if (a && a.texte) { hist.push({ q: q, a: String(a.texte).slice(0, 1500) }); } })
			.catch(function () { w.remove(); botMsg({ texte: 'Je n\'arrive pas à répondre pour le moment. Vous pouvez écrire au club depuis la rubrique Contact en bas de page.' }); });
	}
	btn.addEventListener('click', function () { open(true); });
	root.querySelector('.acr-bot-close').addEventListener('click', function () { open(false); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) open(false); });
	form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
})();
