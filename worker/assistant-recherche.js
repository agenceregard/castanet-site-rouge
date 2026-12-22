/**
 * Recherche dans la base de l'assistant (donnees/assistant.json) : mêmes règles que
 * theme/acr/inc/assistant-kb.php (BM25, racines de mots français, synonymes).
 */
import BASE from '../donnees/assistant.json';
import INDEX from '../donnees/assistant-index.json'; // mots comptés d'avance, le titre compte double

const DOCS = BASE.docs;
const VIDES = new Set(BASE.stop);
const SUFFIXES = ['ements', 'ement', 'ations', 'ation', 'euses', 'euse', 'eurs', 'eur', 'ives', 'ive', 'ees', 'ee', 'es', 'er', 'ez', 'e', 's', 'x'];

export const norm = (s) => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();

function racine(m) {
	if (/^u?\d+$/.test(m)) return m;
	for (const s of SUFFIXES) if (m.length - s.length >= 4 && m.endsWith(s)) return m.slice(0, -s.length);
	return m;
}
function mots(s, synonymes = false) {
	const res = [];
	for (const m of norm(s).split(' ')) {
		if (!m || VIDES.has(m) || (m.length < 3 && !/^u?\d+$/.test(m))) continue;
		res.push(racine(m));
		if (synonymes && Object.hasOwn(BASE.syn, m)) res.push(...BASE.syn[m].split(' ').map(racine));
	}
	return res;
}

/** Les `max` passages les plus proches de la question. */
export function chercher(question, max = 8) {
	const poids = new Map();
	for (const m of mots(question)) poids.set(m, (poids.get(m) || 0) + 1);
	const cites = new Set(poids.keys());
	for (const m of mots(question, true)) if (!poids.has(m)) poids.set(m, 0.4);
	const res = [];
	DOCS.forEach((d, i) => {
		const tf = INDEX.tf[i];
		let note = 0;
		for (const [m, p] of poids) {
			if (!Object.hasOwn(tf, m)) continue;
			const f = tf[m], df = INDEX.df[m];
			note += p * Math.log(1 + (DOCS.length - df + 0.5) / (df + 0.5)) * (f * 2.2) / (f + 1.2 * (0.25 + (0.75 * INDEX.n[i]) / INDEX.moyenne));
		}
		if (!note) return;
		const titre = INDEX.titres[i];
		if (titre.length && titre.length <= 3 && titre.every((m) => cites.has(m))) note += 4; // le titre est le sujet demandé
		res.push({ ...d, note });
	});
	return res.sort((a, b) => b.note - a.note).slice(0, max);
}

/** Les phrases d'un passage qui répondent le mieux (réponse de secours, sans IA). */
export function phrases(doc, question, max = 3) {
	const q = new Set(mots(question, true));
	const nq = norm(question);
	return doc.x.split(/\n|(?<=[.!?])\s+(?=\p{Lu})/u).filter((l) => !l.startsWith('## ')).map((l) => l.replace(/^-\s*/, '').trim())
		.map((l, i) => {
			let note = new Set(mots(l).filter((m) => q.has(m))).size;
			if (/combien|tarif|prix|cout/.test(nq) && l.includes('€')) note += 1.5;
			if (/quand|date|heure|horaire/.test(nq) && /\d{1,2} ?h/.test(l)) note += 1.5;
			return { l, i, note };
		})
		.filter((p) => p.note && p.l.length >= 12).sort((a, b) => b.note - a.note || a.i - b.i).slice(0, max).sort((a, b) => a.i - b.i)
		.map((p) => (/[.!?…:]$/.test(p.l) ? p.l : p.l + '.'));
}

export const COORDONNEES = DOCS.find((d) => d.s === 'club');
/** Adresses que l'assistant a le droit de proposer. */
export const ADRESSES = new Set(DOCS.map((d) => d.u).filter(Boolean));
