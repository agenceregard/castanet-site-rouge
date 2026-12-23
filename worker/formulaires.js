/** Formulaires du site : enregistrés dans la base D1 (tables messages et newsletter). */

const SUJETS = {
	jouer: 'Jouer au club (séniors, Académie, CEL)', inscription: 'Inscription et licence', edr: 'École de rugby',
	benevole: 'Devenir bénévole', partenaire: 'Devenir partenaire', autre: 'Autre demande',
};
const EMAIL = /^[^\s@<>"',;]+@[^\s@<>"',;]+\.[a-z]{2,}$/i;

async function empreinte(texte) {
	const h = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(texte));
	return [...new Uint8Array(h)].slice(0, 16).map((b) => b.toString(16).padStart(2, '0')).join('');
}
/** Ajoute `n` à un compteur qui s'efface au bout de `heures`, et renvoie son total. */
export async function ajouter(env, cle, n, heures) {
	const l = await env.DB.prepare(
		`INSERT INTO debit (cle, nb, expire) VALUES (?1, ?4, ?2 + ?3)
		 ON CONFLICT(cle) DO UPDATE SET nb = CASE WHEN expire < ?2 THEN ?4 ELSE nb + ?4 END, expire = CASE WHEN expire < ?2 THEN ?2 + ?3 ELSE expire END
		 RETURNING nb`).bind(cle, Date.now(), heures * 3600e3, n).first();
	return l.nb;
}
export const lireCompteur = async (env, cle) => (await env.DB.prepare('SELECT nb FROM debit WHERE cle = ?').bind(cle).first())?.nb ?? 0;

/** Dit si une adresse IP dépasse `max` envois par heure (l'adresse n'est gardée que sous forme d'empreinte). */
export const compter = async (env, request, quoi, max) =>
	(await ajouter(env, await empreinte(`${quoi}|${request.headers.get('cf-connecting-ip') || ''}`), 1, 1)) > max;

async function traiter(request, url, env, { quoi, param, ancre, secours }, enregistrer) {
	let retour = secours;
	const vers = (etat) => new Response(null, { status: 303, headers: { location: `${retour}?${param}=${etat}#${ancre}`, 'cache-control': 'no-store' } });
	if (request.headers.get('origin') !== url.origin) return vers('erreur'); // envoi depuis un autre site
	if (+(request.headers.get('content-length') || 0) > 50000) return vers('erreur');
	try {
		const f = await request.formData();
		const v = (k, max = 200) => String(f.get(k) ?? '').replace(k === 'message' ? /[^\S\n]+/g : /\s+/g, ' ').trim().slice(0, max);
		const r = v('retour');
		if (/^\/[a-z0-9/-]*$/.test(r) && !r.startsWith('//')) retour = r;
		if (v('site_web')) return vers('ok'); // robot : on fait comme si
		if (!EMAIL.test(v('email')) || !v('rgpd') || (await compter(env, request, quoi, 5))) return vers('erreur');
		return vers((await enregistrer(v)) ? 'ok' : 'erreur');
	} catch (e) {
		console.error(quoi, e.message);
		return vers('erreur');
	}
}

export const contact = (request, url, env) =>
	traiter(request, url, env, { quoi: 'contact', param: 'envoi', ancre: 'contact-form', secours: '/nous-rejoindre/' }, async (v) => {
		const sujet = v('sujet');
		if (!v('prenom') || !v('nom') || !v('message', 5000) || !Object.hasOwn(SUJETS, sujet)) return false;
		await env.DB.prepare('INSERT INTO messages (recu_le, sujet, prenom, nom, email, tel, message) VALUES (?, ?, ?, ?, ?, ?, ?)')
			.bind(new Date().toISOString(), SUJETS[sujet], v('prenom'), v('nom'), v('email'), v('tel', 40), v('message', 5000)).run();
		return true;
	});

export const newsletter = (request, url, env) =>
	traiter(request, url, env, { quoi: 'newsletter', param: 'inscrit', ancre: 'newsletter-form', secours: '/newsletter/' }, async (v) => {
		await env.DB.prepare('INSERT OR IGNORE INTO newsletter (email, prenom, inscrit_le) VALUES (?, ?, ?)')
			.bind(v('email').toLowerCase(), v('prenom'), new Date().toISOString()).run();
		return true;
	});

/** Chaque nuit : messages de plus d'un an et compteurs périmés effacés. */
export const purger = (env) => env.DB.batch([
	env.DB.prepare('DELETE FROM messages WHERE recu_le < ?').bind(new Date(Date.now() - 365 * 864e5).toISOString()),
	env.DB.prepare('DELETE FROM debit WHERE expire < ?').bind(Date.now()),
]);
