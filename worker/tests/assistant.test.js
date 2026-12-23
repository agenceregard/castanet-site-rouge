import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { registerHooks } from 'node:module';

registerHooks({
	load(url, ctx, suite) {
		return url.endsWith('.json') ? { format: 'module', shortCircuit: true, source: `export default ${readFileSync(new URL(url), 'utf8')}` } : suite(url, ctx);
	},
});
const { assistant, categorie, equipesCitees, mettreEnForme } = await import('../assistant.js');
const { chercher } = await import('../assistant-recherche.js');
const depart = JSON.parse(readFileSync(new URL('../../donnees/ffr-depart.json', import.meta.url), 'utf8'));

const url = new URL('https://x/api/assistant');
const demande = (corps, origin = 'https://x') => new Request(url, { method: 'POST', headers: { origin, 'content-type': 'application/json' }, body: JSON.stringify(corps) });
/** `nb` : questions du visiteur ; `depense` : neurones déjà utilisés aujourd'hui. */
const env = (run, nb = 1, depense = 0) => ({ DB: { prepare: (sql) => ({ bind: () => ({ first: async () => ({ nb: sql.startsWith('SELECT') ? depense : nb }) }) }) }, AI: { run } });
const dit = (texte) => async () => ({ choices: [{ message: { content: texte }, finish_reason: 'stop' }] });

test('catégorie d\'âge de la saison 2026/2027', () => {
	const c = (q) => categorie(q, new Date('2026-12-22T10:00:00Z'))?.nom;
	assert.equal(c('Mon fils est né en 2017'), 'U10');
	assert.equal(c('ma fille est née le 3 mai 2014, quelle équipe ?'), 'U14');
	assert.equal(c('Mon enfant a 9 ans'), 'U10');
	assert.equal(c('inscrire mon garçon de 15 ans'), 'U16 (cadets)');
	assert.equal(c('Le club a fêté ses 10 ans ?'), undefined);
	assert.equal(c('Qui a gagné en 2017 ?'), undefined);
});

test('équipes citées', () => {
	assert.deepEqual(equipesCitees('prochain match ?'), ['federale-2']);
	assert.deepEqual(equipesCitees('résultat de la 2B'), ['federale-2b']);
	assert.deepEqual(equipesCitees('classement des juniors nationaux'), ['juniors-nationaux']);
	assert.deepEqual(equipesCitees('match des cadets'), ['cadets-nationaux', 'cadets-regionaux']);
});

test('la recherche trouve la bonne page', () => {
	const pages = (q) => chercher(q, 5).map((p) => p.u + ' ' + p.t).join('\n');
	assert.match(pages('Où se trouve le stade ?'), /infrastructures/);
	assert.match(pages('Horaires d\'entraînement des U12'), /planning|u12/);
	assert.match(pages('Comment devenir partenaire ?'), /devenir-partenaire/);
	assert.match(pages('Que fait Damien Jardin ?'), /Damien Jardin/);
});

test('réponse de l\'IA : boutons tirés des sources citées, coordonnées inventées refusées', () => {
	const donnees = 'contact@avenir-castaneen.fr 05 62 71 25 15';
	const planning = { label: 'Planning', url: '/ecole-de-rugby/planning/', blank: false };
	const r = mettreEnForme('**Bonjour** ! [Voir](https://exemple.com/x)\nSOURCES: 2, 1, 2, 9', donnees, ['', planning]);
	assert.deepEqual(r.liens, [planning]);
	assert.equal(r.texte, 'Bonjour ! Voir');
	assert.equal(mettreEnForme('Appelez le 06 11 22 33 44.', donnees, []), null);
	assert.equal(mettreEnForme('Écrivez à president@club.fr.', donnees, []), null);
	assert.ok(mettreEnForme('Appelez le 05.62.71.25.15 ou écrivez à contact@avenir-castaneen.fr.', donnees, []));
});

test('IA en panne ou limite du jour atteinte : réponse du site', async () => {
	for (const e of [env(async () => { throw new Error('panne'); }), env(dit('jamais lu'), 1, 9500)]) {
		const r = await (await assistant(demande({ q: 'Prochain match ?' }), url, e, depart)).json();
		assert.match(r.texte, /Prochain match : Dim\. 10 janv\. 2027 à 15h15/);
		assert.equal(r.ia, undefined);
	}
});

test('toutes les pages d\'abord, puis seulement les passages utiles', async () => {
	for (const [depense, taille] of [[0, [40000, 70000]], [7000, [1000, 30000]]]) {
		let envoi;
		const r = await (await assistant(demande({ q: 'Que fait Damien Jardin ?' }), url, env(async (_, m) => { envoi = m; return dit('Il jardine.\nSOURCES: 0')(); }, 1, depense), depart)).json();
		const n = envoi.messages[0].content.length;
		assert.ok(n > taille[0] && n < taille[1], `${n} caractères`);
		assert.match(envoi.messages[0].content, /Damien Jardin/);
		assert.equal(/Célian BEAUVAIS/.test(envoi.messages[0].content), depense === 0);
		assert.deepEqual([r.texte, r.liens], ['Il jardine.', []]);
	}
});

test('premier modèle en panne : le second répond', async () => {
	const r = await (await assistant(demande({ q: 'Que fait Damien Jardin ?' }), url, env(async (m, x) => { if (m.includes('gemma')) throw new Error('panne'); return dit('Il jardine.\nSOURCES: 0')(m, x); }), depart)).json();
	assert.equal(r.texte, 'Il jardine.');
});

test('demandes refusées : autre site, question vide, trop de questions', async () => {
	assert.equal((await assistant(demande({ q: 'x' }, 'https://autre'), url, env(dit('')), depart)).status, 403);
	assert.equal((await assistant(demande({ q: ' ' }), url, env(dit('')), depart)).status, 400);
	assert.equal((await assistant(demande({ q: 'match' }), url, env(dit(''), 41), depart)).status, 429);
});
