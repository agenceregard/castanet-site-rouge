/**
 * Worker du site de l'Avenir Castanéen Rugby.
 * Les pages sont des fichiers statiques (site/). Le Worker n'intervient que pour :
 *  - les données FFR (accueil, calendriers, classements, appli) ;
 *  - les formulaires « Nous écrire » et « Newsletter » ;
 *  - l'assistant IA (/api/assistant).
 */
import DEPART from '../donnees/ffr-depart.json';
import { ASSETS_FFR, LIBELLES, etape } from './ffr-lecture.js';
import { injecter, urlLogo } from './ffr-affichage.js';
import { assistant } from './assistant.js';
import { contact, newsletter, purger } from './formulaires.js';
import { routePush } from './push.js';
import { agenda } from './agenda.js';
import { vcard } from './vcard.js';

const HEURE = 3600e3;
const UUID = /^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/;

/* ---------- Données FFR ---------- */

let memoire = null; // { etat, lu } : évite de relire la base à chaque visite
async function lireEtat(env, frais = false) {
	if (!frais && memoire && Date.now() - memoire.lu < 60e3) return memoire.etat;
	let etat = { donnees: DEPART, tour: null };
	try {
		const l = await env.DB.prepare("SELECT valeur FROM cache WHERE cle = 'ffr'").first();
		if (l) etat = JSON.parse(l.valeur);
	} catch (e) { console.error('lecture base', e.message); }
	memoire = { etat, lu: Date.now() };
	return etat;
}

/** Avance d'une étape la lecture de Mon Club House (un seul passage à la fois). */
async function avancer(env) {
	const now = Date.now();
	const verrou = await env.DB.prepare(
		"INSERT INTO cache (cle, valeur, maj) VALUES ('verrou', '', ?1) ON CONFLICT(cle) DO UPDATE SET maj = ?1 WHERE maj < ?1 - 20000 RETURNING cle").bind(now).first();
	if (!verrou) return;
	const note = (cle, v) => env.DB.prepare('INSERT INTO cache (cle, valeur, maj) VALUES (?1, ?2, ?3) ON CONFLICT(cle) DO UPDATE SET valeur = ?2, maj = ?3').bind(cle, v, now);
	try {
		const etat = await etape(await lireEtat(env, true));
		await env.DB.batch([note('ffr', JSON.stringify(etat)), note('erreur', '')]);
		memoire = { etat, lu: now };
	} catch (e) {
		console.error('FFR', e.message);
		await note('erreur', e.message).run();
	}
}
const aRafraichir = (etat, age) => etat.tour || Date.now() - etat.donnees.maj * 1000 > age;

/** Les aperçus de branche n'ont pas de tâche planifiée : les visites y déclenchent la mise à jour. */
function rafraichirSiBesoin(etat, env, ctx) {
	if (env.APERCU ? aRafraichir(etat, HEURE) : Date.now() - etat.donnees.maj * 1000 > 3 * HEURE) ctx.waitUntil(avancer(env));
}

const json = (o, cache) => new Response(JSON.stringify(o), {
	headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': cache, 'access-control-allow-origin': '*' },
});

async function apiFfr(env, ctx) {
	const etat = await lireEtat(env);
	rafraichirSiBesoin(etat, env, ctx);
	const club = (t) => ({ ...t, logo: urlLogo(t.logo) });
	const equipes = Object.fromEntries(Object.entries(etat.donnees.equipes).map(([k, e]) => [k, {
		...e, matchs: e.matchs.map((m) => ({ ...m, locale: club(m.locale), visiteuse: club(m.visiteuse) })), classement: e.classement.map(club),
	}]));
	return json({ ...etat.donnees, equipes }, 'public, max-age=300');
}

async function apiEtat(env) {
	const etat = await lireEtat(env, true);
	const err = await env.DB.prepare("SELECT valeur, maj FROM cache WHERE cle = 'erreur'").first();
	return json({
		source: etat.donnees.source, maj: new Date(etat.donnees.maj * 1000).toISOString(), classements_en_attente: etat.tour?.afaire.map((e) => e.cle) ?? [],
		derniere_erreur: err?.valeur ? { message: err.valeur, le: new Date(err.maj).toISOString() } : null,
		equipes: Object.fromEntries(Object.entries(etat.donnees.equipes).map(([k, e]) => [k, { matchs: e.matchs.length, classement: e.classement.length }])),
	}, 'no-store');
}

const BOUCLIER = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#8a8a8a" stroke-width="1.6"><path d="M12 2.5l8 3v6c0 5-3.4 8.7-8 10-4.6-1.3-8-5-8-10v-6z"/></svg>';

/** Copie des logos adverses : la FFR n'affiche pas toujours ses images hors de son site. */
async function apiLogo(id, env) {
	const rendre = (corps, type) => new Response(corps, { headers: { 'content-type': type, 'cache-control': 'public, max-age=2592000', 'x-content-type-options': 'nosniff' } });
	if (UUID.test(id)) {
		const l = await env.DB.prepare('SELECT type, donnees FROM logos WHERE id = ?').bind(id).first();
		if (l) return rendre(new Uint8Array(l.donnees), l.type);
		// Seuls les logos des équipes affichées sont copiés.
		if (JSON.stringify((await lireEtat(env)).donnees).includes(ASSETS_FFR + id)) {
			try {
				const r = await fetch(ASSETS_FFR + id, { headers: { 'User-Agent': 'Mozilla/5.0 (compatible; SiteAvenirCastaneen/1.0)' }, signal: AbortSignal.timeout(15000) });
				const type = (r.headers.get('content-type') || '').split(';')[0].trim().toLowerCase();
				const b = r.ok && /^image\/(png|jpeg|webp|gif)$/.test(type) ? await r.arrayBuffer() : null;
				if (b && b.byteLength > 100 && b.byteLength < 900000) {
					await env.DB.prepare('INSERT OR REPLACE INTO logos (id, type, donnees, maj) VALUES (?, ?, ?, ?)').bind(id, type, b, Date.now()).run();
					return rendre(b, type);
				}
			} catch (e) { console.error('logo', id, e.message); }
		}
	}
	return new Response(BOUCLIER, { headers: { 'content-type': 'image/svg+xml', 'cache-control': 'public, max-age=3600' } });
}

/* ---------- Pages ---------- */

async function pageFfr(request, url, env, ctx) {
	const page = await env.ASSETS.fetch(new Request(new URL(url.pathname, url), { headers: { accept: 'text/html' } }));
	if (page.status !== 200) return page;
	const etat = await lireEtat(env);
	rafraichirSiBesoin(etat, env, ctx);
	const h = new Headers(page.headers);
	h.delete('etag'); h.delete('content-length');
	h.set('cache-control', 'public, max-age=60');
	return new Response(injecter(await page.text(), etat.donnees, url, LIBELLES), { headers: h });
}

export default {
	async fetch(request, env, ctx) {
		const url = new URL(request.url);
		const p = url.pathname;
		if (p.startsWith('/api/push/')) return routePush(p, request, env, ctx);
		if (request.method === 'POST') {
			if (p === '/api/contact') return contact(request, url, env);
			if (p === '/api/newsletter') return newsletter(request, url, env);
			if (p === '/api/assistant') return assistant(request, url, env, (await lireEtat(env)).donnees);
			return new Response('Méthode non autorisée', { status: 405 });
		}
		if (request.method !== 'GET' && request.method !== 'HEAD') return new Response('Méthode non autorisée', { status: 405 });
		if (p === '/api/ffr') return apiFfr(env, ctx);
		if (p === '/api/etat') return apiEtat(env);
		if (p === '/api/agenda') return agenda(url);
		if (p === '/api/vcard') return vcard(url);
		if (p.startsWith('/api/logo/')) return apiLogo(p.slice(10), env);
		if (p.startsWith('/api/')) return env.ASSETS.fetch(request);
		try {
			return await pageFfr(request, url, env, ctx);
		} catch (e) {
			// Données indisponibles : la page telle qu'exportée ; sinon l'animation de chargement, qui retente toute seule
			console.error('page', p, e.message);
			const page = await env.ASSETS.fetch(new Request(url, { headers: { accept: 'text/html' } })).catch(() => null);
			if (page?.ok) return page;
			const panne = await env.ASSETS.fetch(new URL('/panne/', url)).catch(() => null);
			return new Response(panne?.ok ? panne.body : 'Site momentanément indisponible.', { status: 503, headers: { 'content-type': panne?.ok ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8', 'cache-control': 'no-store', 'retry-after': '10' } });
		}
	},

	/** Toutes les 5 minutes : une étape de lecture FFR si un tour est en cours ou si les données ont une heure. */
	async scheduled(event, env, ctx) {
		if (aRafraichir(await lireEtat(env, true), HEURE - 150e3)) await avancer(env);
		if (new Date(event.scheduledTime).getUTCHours() === 3 && new Date(event.scheduledTime).getUTCMinutes() === 0) await purger(env);
	},
};
