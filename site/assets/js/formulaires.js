/* Formulaires : sujet présélectionné (?sujet=…) et message après l'envoi (?envoi=…, ?inscrit=…). */
(function () {
	var q = new URLSearchParams(location.search), sujet = q.get('sujet'), sel = document.querySelector('.acr-form select[name=sujet]');
	if (sel && sujet && [].some.call(sel.options, function (o) { return o.value === sujet; })) sel.value = sujet;
	var TXT = {
		envoi: ['Merci, votre message est bien parti. Le club vous répondra au plus vite.', 'Le message n\'a pas pu partir. Vérifiez les champs obligatoires, ou écrivez directement à contact@avenir-castaneen.fr.'],
		inscrit: ['Merci, votre inscription est enregistrée. Vous recevrez les prochaines nouvelles du club.', 'L\'inscription n\'a pas pu être enregistrée. Vérifiez votre adresse e-mail et cochez la case de consentement.']
	};
	[['envoi', '/api/contact'], ['inscrit', '/api/newsletter']].forEach(function (x) {
		var etat = q.get(x[0]), f = document.querySelector('.acr-form[action="' + x[1] + '"]');
		if (!etat || !f) return;
		var p = document.createElement('p'), ok = etat === 'ok';
		p.className = 'form-msg ' + (ok ? 'ok' : 'err'); p.setAttribute('role', ok ? 'status' : 'alert'); p.textContent = TXT[x[0]][ok ? 0 : 1];
		f.parentNode.insertBefore(p, f); p.scrollIntoView({ block: 'center' });
		history.replaceState(null, '', location.pathname);
	});
})();
