/* Site ACR : menu mobile, carrousels, compte à rebours. */
(function () {
	// Menu mobile
	var bg = document.querySelector('.burger'), mn = document.getElementById('mnav');
	if (bg && mn) {
		var set = function (o) {
			mn.classList.toggle('open', o); bg.setAttribute('aria-expanded', o);
			bg.setAttribute('aria-label', o ? 'Fermer le menu' : 'Ouvrir le menu');
			bg.querySelector('use').setAttribute('href', o ? '#i-close' : '#i-menu');
			document.body.style.overflow = o ? 'hidden' : '';
		};
		bg.addEventListener('click', function () { set(!mn.classList.contains('open')); });
		mn.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mn.classList.contains('open')) { set(false); bg.focus(); } });
	}
	// Sous-menus au clavier / tactile
	document.querySelectorAll('.nav a[aria-haspopup]').forEach(function (a) {
		a.addEventListener('click', function (e) { e.preventDefault(); var li = a.parentNode, o = !li.classList.contains('open');
			document.querySelectorAll('.nav li.open').forEach(function (x) { x.classList.remove('open'); });
			li.classList.toggle('open', o); a.setAttribute('aria-expanded', o); });
	});
	document.addEventListener('click', function (e) { if (!e.target.closest('.nav')) document.querySelectorAll('.nav li.open').forEach(function (x) { x.classList.remove('open'); }); });
	// Carrousels
	document.querySelectorAll('.track-nav button').forEach(function (b) {
		b.addEventListener('click', function () { var t = document.getElementById(b.parentNode.dataset.for); if (t) t.scrollBy({ left: 276 * b.dataset.dir, behavior: 'smooth' }); });
	});
	// Bandeau matchs de l'accueil : une équipe à la fois (onglets, flèches, clavier, glissement du doigt).
	// Écouteurs posés sur le document : ils marchent aussi quand le contenu de la page est remplacé.
	var tmShow = function (sw, n, focus) {
		var tabs = [].slice.call(sw.querySelectorAll('[role=tab]')); if (!tabs.length) return;
		var cur = (n + tabs.length) % tabs.length;
		tabs.forEach(function (t, i) {
			var on = i === cur, p = document.getElementById(t.getAttribute('aria-controls'));
			t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1; if (p) p.hidden = !on;
		});
		var row = tabs[cur].parentNode; row.scrollTo({ left: tabs[cur].offsetLeft - (row.clientWidth - tabs[cur].offsetWidth) / 2, behavior: 'smooth' });
		if (focus) tabs[cur].focus();
	};
	var tmCur = function (sw) { var t = [].slice.call(sw.querySelectorAll('[role=tab]')); for (var i = 0; i < t.length; i++) { if (t[i].getAttribute('aria-selected') === 'true') return i; } return 0; };
	var tmSwitch = function () { return document.querySelector('.tm-switch'); };
	document.addEventListener('click', function (e) {
		var sw = e.target.closest && e.target.closest('.tm-switch'); if (!sw) return;
		var tab = e.target.closest('[role=tab]'), arr = e.target.closest('.tm-arrow');
		if (tab) tmShow(sw, [].indexOf.call(sw.querySelectorAll('[role=tab]'), tab));
		else if (arr) tmShow(sw, tmCur(sw) + (+arr.dataset.step));
	});
	document.addEventListener('keydown', function (e) {
		var sw = e.target.closest && e.target.closest('.tm-switch'); if (!sw || !e.target.closest('[role=tab]')) return;
		if (e.key === 'ArrowRight') tmShow(sw, tmCur(sw) + 1, true);
		if (e.key === 'ArrowLeft') tmShow(sw, tmCur(sw) - 1, true);
	});
	var tx = null, ty = 0;
	document.addEventListener('touchstart', function (e) {
		tx = null; if (!e.target.closest || !e.target.closest('.tm-panels') || e.target.closest('.track')) return;
		tx = e.touches[0].clientX; ty = e.touches[0].clientY;
	}, { passive: true });
	document.addEventListener('touchend', function (e) {
		if (tx === null) return; var sw = tmSwitch(); var dx = e.changedTouches[0].clientX - tx, dy = e.changedTouches[0].clientY - ty; tx = null;
		if (sw && Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) tmShow(sw, tmCur(sw) + (dx < 0 ? 1 : -1));
	}, { passive: true });
	// Fiche partenaire : un clic sur un logo ouvre une petite fiche au lieu du site.
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('.pfiche'); var dlg = document.getElementById('acr-fiche');
		if (a && dlg && dlg.showModal) {
			e.preventDefault();
			var d = {}; try { d = JSON.parse(a.getAttribute('data-fiche')); } catch (x) {}
			var q = function (s) { return dlg.querySelector(s); }, txt = function (s, v) { var el = q(s); el.textContent = v || ''; el.hidden = !v; };
			q('.fiche-logo').innerHTML = ''; q('.fiche-logo').hidden = !d.logo;
			if (d.logo) { var im = new Image(); im.src = d.logo; im.alt = ''; q('.fiche-logo').appendChild(im); }
			txt('.fiche-niv', d.niveau); txt('h2', d.nom); txt('.fiche-act', d.activite);
			var t = q('.fiche-txt'); t.innerHTML = ''; (d.texte || '').split(/\n+/).forEach(function (l) { if (l.trim()) { var p = document.createElement('p'); p.textContent = l; t.appendChild(p); } }); t.hidden = !d.texte;
			var ul = q('.fiche-infos'); ul.innerHTML = '';
			[['contact', 'Contact'], ['adresse', 'Adresse'], ['tel', 'Téléphone'], ['email', 'E-mail']].forEach(function (f) {
				if (!d[f[0]]) return; var li = document.createElement('li'), b = document.createElement('b'); b.textContent = f[1];
				var v = (f[0] === 'adresse' || f[0] === 'contact') ? document.createElement('span') : document.createElement('a');
				v.textContent = d[f[0]]; if (f[0] === 'tel') v.href = 'tel:' + d.tel.replace(/[^0-9+]/g, ''); if (f[0] === 'email') v.href = 'mailto:' + d.email;
				li.appendChild(b); li.appendChild(v); ul.appendChild(li);
			}); ul.hidden = !ul.children.length;
			txt('.fiche-av', d.avantage ? 'Avantage licenciés : ' + d.avantage : '');
			var go = q('.fiche-go'); go.hidden = !d.url; if (d.url) go.querySelector('a').href = d.url;
			dlg.showModal(); return;
		}
		if (dlg && dlg.open && (e.target === dlg || (e.target.closest && e.target.closest('.fiche-x')))) dlg.close();
	});
	// Compte à rebours
	var nc = document.querySelector('.next-card[data-kickoff]');
	if (nc) {
		var ko = new Date(nc.dataset.kickoff);
		var tick = function () { var ms = Math.max(0, ko - new Date());
			nc.querySelector('[data-d]').textContent = Math.floor(ms / 864e5);
			nc.querySelector('[data-h]').textContent = Math.floor(ms % 864e5 / 36e5);
			nc.querySelector('[data-m]').textContent = Math.floor(ms % 36e5 / 6e4); };
		tick(); setInterval(tick, 30000);
	}
})();
