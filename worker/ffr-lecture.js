/**
 * Lecture de Mon Club House (FFR), portée de theme/acr/inc/ffr.php.
 *
 * Le travail est découpé en petites étapes (calendrier, puis un classement à la fois) parce que
 * l'offre gratuite de Cloudflare limite le temps de calcul de chaque passage. Un tour complet
 * commence chaque heure ; si la FFR ne répond pas, les dernières données valides restent affichées.
 */
export const FFR = 'https://monclubhouse.ffr.fr';
export const ASSETS_FFR = 'https://api-web.monclubhouse.ffr.fr/assets/';
const CLUB = 'avenir-castaneen';

/** Équipes suivies : nom de compétition attendu + famille (la FFR change le nom après un brassage, une montée…). */
export const EQUIPES = {
	'federale-2': { label: 'Séniors Fédérale 2', competition: 'Fédérale 2', famille: /^(F[ée]d[ée]rale [1-3]|Nationale( 2)?)$/iu },
	'federale-2b': { label: 'Séniors Fédérale 2B', competition: 'Fédérale B - Championnat de France', famille: /F[ée]d[ée]rale B|R[ée]serve|Espoirs/iu },
	'juniors-nationaux': { label: 'Juniors nationaux', competition: 'National U18', famille: /^(Elite |Excellence |)National.*U1[89]|Crabos|Gaudermen|Alamercery|Balandrade/iu },
	'juniors-regionaux': { label: 'Juniors U19 Ligue', competition: 'Régional 2 U19', famille: /(R[ée]gional|Territorial|Ligue|Occitanie|Teulière).*U19|U19.*(R[ée]gional|Ligue)/iu },
	'cadets-nationaux': { label: 'Cadets nationaux', competition: 'National U16', famille: /^(Elite |Excellence |)National.*U1[67]|Gaudermen|Alamercery/iu },
	'cadets-regionaux': { label: 'Cadets U16 Ligue', competition: 'Régional 3 U16', famille: /(R[ée]gional|Territorial|Ligue|Occitanie|Teulière).*U1[67]|U1[67].*(R[ée]gional|Ligue)/iu },
};
export const LIBELLES = Object.fromEntries(Object.entries(EQUIPES).map(([k, e]) => [k, e.label]));

const estAcr = (nom) => /CASTANEEN|CASTANET/i.test(nom || '');

/** Flux de données Next.js intégré à une page Mon Club House. */
function flux(html) {
	const DEBUT = 'self.__next_f.push([1,';
	const morceaux = [];
	let p = 0;
	while ((p = html.indexOf(DEBUT, p)) !== -1) {
		p += DEBUT.length;
		const fin = html.indexOf('])</script>', p);
		if (fin === -1) break;
		try { const s = JSON.parse(html.slice(p, fin)); if (typeof s === 'string') morceaux.push(s); } catch {}
		p = fin;
	}
	return morceaux.join('');
}

/** Tous les objets JSON qui contiennent la clé donnée. */
function* objets(f, cle) {
	let pos = -1;
	while ((pos = f.indexOf(cle, pos + 1)) !== -1) {
		let i = pos, prof = 0;
		for (; i >= 0; i--) {
			const c = f.charCodeAt(i);
			if (c === 125) prof++;
			else if (c === 123) { if (!prof) break; prof--; }
		}
		if (i < 0) continue;
		let j = i, chaine = false;
		for (prof = 0; j < f.length; j++) {
			const c = f.charCodeAt(j);
			if (chaine) { if (c === 92) j++; else if (c === 34) chaine = false; continue; }
			if (c === 34) chaine = true;
			else if (c === 123) prof++;
			else if (c === 125 && --prof === 0) break;
		}
		try { yield JSON.parse(f.slice(i, j + 1)); } catch {}
	}
}

function equipe(t) {
	const emb = (x) => x?.emblemeId?.image_without_background || '';
	const nobg = emb(t.structureId) || emb(t.regroupementId);
	const nom = String(t.nomEdito ?? t.nom ?? '').trim().replace(/\s+\(?\d{10,}rst\)?$/i, '').replace(/\s+/g, ' ');
	return { nom, logo: nobg ? ASSETS_FFR + nobg : String(t.structureId?.embleme ?? t.regroupementId?.embleme ?? ''), acr: estAcr(t.nom ?? nom) };
}

/** Page « Calendrier & résultats » → matchs de l'ACR groupés par compétition. */
export function lireCalendrier(html) {
	const res = new Map();
	for (const o of objets(flux(html), '"competitionEquipeLocaleId"')) {
		if (!o.dateEffective || !o.competitionEquipeLocaleId || !o.competitionEquipeVisiteuseId) continue;
		const l = equipe(o.competitionEquipeLocaleId), v = equipe(o.competitionEquipeVisiteuseId);
		if (!l.acr && !v.acr) continue;
		const sl = o.rencontreResultatLocaleId?.pointsDeMarque ?? o.rencontreResultatLocaleFdmd ?? null;
		const sv = o.rencontreResultatVisiteuseId?.pointsDeMarque ?? o.rencontreResultatVisiteuseFdmd ?? null;
		const fin = o.etatMixte === 'terminé' && sl !== null && sv !== null;
		res.set(String(o.id), {
			id: String(o.id), date: o.dateEffective.slice(0, 19), journee: o.competitionJourId?.nom ?? '',
			competition: o.competitionId?.nom ?? '', comp_id: o.competitionId?.identifiant ?? '', phase_id: o.competitionPhaseId?.identifiant ?? '',
			domicile: l.acr, locale: l, visiteuse: v,
			score_l: fin ? parseInt(sl, 10) : null, score_v: fin ? parseInt(sv, 10) : null, termine: fin,
			etat: o.rencontreEtatId?.nom ?? o.etatMixte ?? '', url: o.url_monclubhouse ? FFR + o.url_monclubhouse : '',
		});
	}
	const par = {};
	for (const m of res.values()) (par[m.competition] ??= []).push(m);
	return par;
}

/** Page « Classements » d'une poule. */
export function lireClassement(html) {
	const lignes = new Map();
	for (const o of objets(flux(html), '"classementId":{')) {
		const c = o.classementId, t = o.competitionEquipeId;
		if (!c || !t) continue;
		const e = equipe(t);
		lignes.set(String(t.id ?? e.nom), {
			position: parseInt(o.position ?? 0, 10), nom: e.nom, logo: e.logo, acr: e.acr,
			pts: c.pointTerrain ?? null, j: c.joues ?? null, g: c.gagnes ?? null, n: c.nuls ?? null, p: c.perdus ?? null,
			pm: c.pointsDeMarqueAcquis ?? null, pc: c.pointsDeMarqueConcedes ?? null, diff: c.goalAverage ?? null,
			bonus: c.bonusOffensif != null || c.bonusDefensif != null ? (+c.bonusOffensif || 0) + (+c.bonusDefensif || 0) : null,
		});
	}
	return [...lignes.values()].sort((a, b) => a.position - b.position);
}

function libellePhase(m) {
	const p = String(m.phase_id || '').replace(/-?\d+$/, '').toLowerCase();
	const j = String(m.journee || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
	if (/final|barrage|elimin|play/.test(p + ' ' + j)) return 'Phases finales';
	return p ? 'Phase de ' + p.replaceAll('-', ' ') : '';
}

async function page(chemin) {
	const r = await fetch(FFR + chemin, {
		headers: { 'User-Agent': 'Mozilla/5.0 (compatible; SiteAvenirCastaneen/1.0)', Accept: 'text/html', 'Accept-Language': 'fr-FR' },
		signal: AbortSignal.timeout(25000),
	});
	if (!r.ok) throw new Error(`réponse ${r.status} pour ${chemin}`);
	return r.text();
}

/** Étape 1 : calendrier. Renvoie le brouillon du tour et la liste des classements à lire. */
export function preparerTour(par, anciennes) {
	const prises = new Set(Object.values(EQUIPES).map((e) => e.competition));
	const equipes = {}, afaire = [];
	for (const [cle, t] of Object.entries(EQUIPES)) {
		const comps = Object.keys(par).filter((n) => n === t.competition || (!prises.has(n) && t.famille.test(n)));
		const old = anciennes.equipes?.[cle];
		if (!comps.length) { if (old) equipes[cle] = old; continue; } // équipe introuvable : dernières données gardées
		const matchs = comps.flatMap((n) => par[n]).sort((a, b) => (a.date < b.date ? -1 : a.date > b.date ? 1 : 0));
		const ref = matchs.find((m) => !m.termine) ?? matchs.at(-1);
		// Phase en cours, puis phases déjà jouées : une phase finale n'a pas de classement, on garde celui de la poule.
		const phases = new Map([[`${ref.comp_id}/${ref.phase_id}`, libellePhase(ref)]]);
		for (const m of [...matchs].reverse()) if (m.termine && m.phase_id && !phases.has(`${m.comp_id}/${m.phase_id}`)) phases.set(`${m.comp_id}/${m.phase_id}`, libellePhase(m));
		equipes[cle] = {
			label: t.label, competition: ref.competition || t.competition, phase: libellePhase(ref), matchs,
			classement: old?.classement ?? [], classement_url: old?.classement_url ?? '',
			classement_phase: old?.classement_phase ?? '', classement_final: old?.classement_final ?? false,
		};
		afaire.push({ cle, phases: [...phases].slice(0, 4), rang: 0 });
	}
	return { equipes, afaire };
}

/**
 * Fait UNE étape. `etat` = { donnees, tour } ; renvoie le nouvel état.
 * tour = { debut, equipes, afaire } pendant un tour, null entre deux tours.
 */
export async function etape(etat, lire = page, now = Date.now()) {
	const { donnees, tour } = etat;
	if (!tour) {
		const par = lireCalendrier(await lire(`/clubs/${CLUB}/calendrier-resultats`));
		if (!Object.keys(par).length) throw new Error('aucun match trouvé dans la page calendrier (la structure de Mon Club House a peut-être changé)');
		const t = preparerTour(par, donnees);
		// Les nouveaux scores sont publiés tout de suite, les classements suivent.
		return { donnees: { maj: Math.floor(now / 1000), source: 'monclubhouse', equipes: t.equipes }, tour: t.afaire.length ? { debut: now, afaire: t.afaire } : null };
	}
	const [e, ...reste] = tour.afaire;
	const [chemin, phase] = e.phases[e.rang];
	let cl = [];
	const rel = `/clubs/${CLUB}/competitions/${chemin}/classements`;
	let panne = false;
	try { cl = lireClassement(await lire(rel)); } catch { panne = true; } // page indisponible : ancien classement gardé
	const equipes = { ...donnees.equipes };
	let suite = reste;
	if (panne) {
		// On passe à l'équipe suivante ; nouvel essai au prochain tour.
	} else if (cl.length) {
		equipes[e.cle] = { ...equipes[e.cle], classement: cl, classement_url: FFR + rel, classement_phase: phase, classement_final: e.rang > 0 };
	} else if (e.rang + 1 < e.phases.length) {
		suite = [{ ...e, rang: e.rang + 1 }, ...reste];
	}
	return { donnees: { ...donnees, equipes }, tour: suite.length ? { ...tour, afaire: suite } : null };
}
