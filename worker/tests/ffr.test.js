import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { registerHooks } from 'node:module';

// wrangler importe les .json sans attribut ; Node le demande
registerHooks({
	load(url, ctx, suite) {
		return url.endsWith('.json') ? { format: 'module', shortCircuit: true, source: `export default ${readFileSync(new URL(url), 'utf8')}` } : suite(url, ctx);
	},
});
const { injecter } = await import('../ffr-affichage.js');
const { LIBELLES, etape, lireCalendrier, lireClassement } = await import('../ffr-lecture.js');

const lire = (p) => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');
const depart = JSON.parse(lire('donnees/ffr-depart.json'));
const net = (h) => h.replace(/<!--\/?ffr[^>]*-->/g, '').replace(/>\s+/g, '>').replace(/\s+</g, '<').replace(/\s+/g, ' ');

/* ---------- Affichage : le Worker doit écrire exactement ce que le thème écrit ---------- */

for (const p of ['nos-equipes/calendrier-resultats', 'nos-equipes/classement', 'academie/calendrier', 'academie/classement'])
	test(`même rendu que le thème : ${p}`, () => {
		const h = lire(`site/${p}/index.html`);
		assert.match(h, /<!--ffr:/);
		assert.equal(net(injecter(h, depart, new URL(`https://x/${p}/`), LIBELLES)), net(h));
	});

test('même rendu que le thème : accueil (hors compte à rebours)', () => {
	const h = lire('site/index.html');
	const r = injecter(h, depart, new URL('https://x/'), LIBELLES, Date.parse('2026-12-22T10:00:00Z'));
	const sans = (s) => net(s).replace(/<b[^>]*>\d+<\/b>/g, '<b></b>');
	assert.equal(sans(r), sans(h));
});

test('?equipe= choisit l\'équipe affichée, une valeur inconnue est ignorée', () => {
	const h = lire('site/academie/classement/index.html');
	const voir = (q) => injecter(h, depart, new URL('https://x/academie/classement/' + q), LIBELLES);
	assert.notEqual(voir('?equipe=cadets-nationaux'), voir(''));
	assert.equal(voir('?equipe=<script>'), voir(''));
});

/* ---------- Lecture : pages au format de Mon Club House ---------- */

const pageFfr = (objets) => `<html><script>self.__next_f.push([1,${JSON.stringify('5:' + JSON.stringify({ liste: objets }))}])</script></html>`;
const club = (nom) => ({ nom, structureId: { embleme: '', emblemeId: { image_without_background: '6843b264-26a0-4fdd-9c13-2b6fcd85915a' } } });
const match = (id, date, comp, phase, journee, a, b, sl, sv) => ({
	id, dateEffective: date, etatMixte: sl == null ? 'à venir' : 'terminé', competitionJourId: { nom: journee },
	competitionId: { nom: comp, identifiant: 'fed' }, competitionPhaseId: { identifiant: phase },
	competitionEquipeLocaleId: club(a), competitionEquipeVisiteuseId: club(b),
	rencontreResultatLocaleId: sl == null ? null : { pointsDeMarque: sl }, rencontreResultatVisiteuseId: sv == null ? null : { pointsDeMarque: sv }, url_monclubhouse: '/m/' + id,
});
const rang = (id, position, nom, pts) => ({ position, competitionEquipeId: { id, ...club(nom) }, classementId: { pointTerrain: pts, joues: 10, gagnes: 7, nuls: 0, perdus: 3, pointsDeMarqueAcquis: 200, pointsDeMarqueConcedes: 150, goalAverage: 50, bonusOffensif: 2, bonusDefensif: 1 } });

test('lecture du calendrier', () => {
	const c = lireCalendrier(pageFfr([
		match(1, '2026-11-08T15:15:00.000Z', 'Fédérale 2', 'qualification-1', 'Journée 7', 'Avenir Castaneen', 'Club "B" {x}', 20, 0),
		match(2, '2027-01-10T15:15:00.000Z', 'Fédérale 2', 'qualification-1', 'Journée 12', 'Autre', 'Avenir Castaneen'),
		match(3, '2027-01-10T15:15:00.000Z', 'Fédérale 2', 'qualification-1', 'Journée 12', 'Autre', 'Encore un autre'),
	]));
	assert.equal(c['Fédérale 2'].length, 2);
	const [a, b] = c['Fédérale 2'];
	assert.deepEqual([a.date, a.score_l, a.score_v, a.termine, a.domicile, a.visiteuse.nom], ['2026-11-08T15:15:00', 20, 0, true, true, 'Club "B" {x}']);
	assert.deepEqual([b.score_l, b.termine, b.domicile], [null, false, false]);
});

test('lecture du classement', () => {
	const c = lireClassement(pageFfr([rang('b', 2, 'Avenir Castaneen', 30), rang('a', 1, 'Premier', 40)]));
	assert.deepEqual(c.map((r) => [r.position, r.nom, r.pts, r.bonus, r.acr]), [[1, 'Premier', 40, 3, false], [2, 'Avenir Castaneen', 30, 3, true]]);
});

const cal = pageFfr([match(1, '2026-11-08T15:15:00.000Z', 'Fédérale 2', 'qualification-1', 'Journée 7', 'Avenir Castaneen', 'B', 20, 10), match(9, '2027-05-08T15:00:00.000Z', 'Fédérale 2', 'phase-finale-2', '1/8 de finale', 'Avenir Castaneen', 'C')]);

test('un tour complet : scores, puis classement ; les autres équipes gardent leurs données', async () => {
	const e1 = await etape({ donnees: depart, tour: null }, async () => cal);
	assert.equal(e1.donnees.equipes['federale-2'].matchs.length, 2);
	assert.deepEqual(e1.donnees.equipes['cadets-nationaux'], depart.equipes['cadets-nationaux']);
	assert.equal(e1.tour.afaire.length, 1);
	const e2 = await etape(e1, async () => pageFfr([])); // une phase finale n'a pas de classement
	assert.equal(e2.tour.afaire[0].rang, 1);
	const e3 = await etape(e2, async () => pageFfr([rang('a', 1, 'Avenir Castaneen', 40)]));
	assert.equal(e3.tour, null);
	const f = e3.donnees.equipes['federale-2'];
	assert.deepEqual([f.classement.length, f.classement_final], [1, true]);
});

test('FFR en panne ou page changée : les dernières données restent', async () => {
	await assert.rejects(etape({ donnees: depart, tour: null }, async () => '<html></html>'), /aucun match/);
	const e1 = await etape({ donnees: depart, tour: null }, async () => cal);
	const e2 = await etape(e1, async () => { throw new Error('réponse 503'); });
	assert.deepEqual(e2.donnees.equipes['federale-2'].classement, depart.equipes['federale-2'].classement);
	assert.equal(e2.tour, null);
});
