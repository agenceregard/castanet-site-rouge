/**
 * Affichage des données FFR (prochain match, bandeau de l'accueil, calendrier, classement).
 * Même HTML que theme/acr/inc/ffr-render.php : toute évolution de l'un doit être reportée dans l'autre
 * (contrôle : npm test).
 */
import LOGOS from '../donnees/logos-ffr.json';

const ASSETS_FFR = 'https://api-web.monclubhouse.ffr.fr/assets/';
const LOGO_ROUGE = '/assets/img/logo-rouge.png';
const LOGO_BLANC = '/assets/img/logo-blanc.png';
const URL_CALENDRIER = '/nos-equipes/calendrier-resultats/';
const URL_CLASSEMENT = '/nos-equipes/classement/';
const EQUIPES_ACCUEIL = ['federale-2', 'federale-2b', 'cadets-nationaux', 'cadets-regionaux'];
const SENIORS = ['federale-2', 'federale-2b'];
const HEURE = 3600e3;

const JOURS = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_LONGS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

const ECH = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ECH[c]);
/** Seules les adresses https sont acceptées dans les liens venus de la FFR. */
const lien = (u) => (/^(https:\/\/|\/(?!\/))/.test(u || '') ? esc(u) : '');
const icone = (n) => `<svg class="icon" aria-hidden="true"><use href="#i-${n}"/></svg>`;

/* ---------- Dates : la FFR donne l'heure de Paris ---------- */

/** Décalage de Paris (ms) pour une date donnée en temps universel. */
function decalageParis(utc) {
	const an = new Date(utc).getUTCFullYear();
	const dernierDimanche = (mois) => {
		const d = new Date(Date.UTC(an, mois + 1, 0, 1));
		return d.getTime() - d.getUTCDay() * 24 * HEURE;
	};
	return utc >= dernierDimanche(2) && utc < dernierDimanche(9) ? 2 * HEURE : HEURE;
}
/** « 2026-11-08T15:15:00.000Z » (heure de Paris) → { mur, ts }. `mur` se lit avec les méthodes getUTC*. */
function dateMatch(m) {
	const mur = new Date(m.date.slice(0, 19) + 'Z');
	const t = mur.getTime();
	return { mur, ts: t - decalageParis(t - HEURE) };
}
const enParis = (ts) => new Date(ts + decalageParis(ts));
const deux = (n) => String(n).padStart(2, '0');
const heure = (d) => `${d.getUTCHours()}h${deux(d.getUTCMinutes())}`;
const jourMois = (d) => `${JOURS[d.getUTCDay()]} ${d.getUTCDate()} ${MOIS[d.getUTCMonth()]}`;
const dateHeure = (d) => `${jourMois(d)} · ${heure(d)}`;

/* ---------- Logos ---------- */

/** Logo livré avec le site, sinon copie faite par le Worker (/api/logo/…). */
export function urlLogo(url) {
	if (!url) return '';
	if (!url.startsWith(ASSETS_FFR)) return lien(url);
	const id = url.slice(ASSETS_FFR.length, ASSETS_FFR.length + 36);
	return LOGOS[id] ? `/medias/acr-ffr/${LOGOS[id]}` : `/api/logo/${encodeURIComponent(id)}`;
}
function ecusson(t, cls = 'away') {
	if (t.acr) return `<span class="crest home"><img src="${LOGO_ROUGE}" alt="ACR"></span>`;
	if (!t.logo) return `<span class="crest ${cls}">${icone('shield')}</span>`;
	return `<span class="crest ${cls} has-logo"><img src="${urlLogo(t.logo)}" alt="${esc(t.nom)}" loading="lazy"></span>`;
}

/* ---------- Choix des matchs ---------- */

const aVenir = (e, now) => (e.matchs || []).filter((m) => !m.termine && dateMatch(m).ts >= now - 2 * HEURE);
const joues = (e, now) =>
	(e.matchs || []).filter((m) => m.termine && dateMatch(m).ts <= now + HEURE).sort((a, b) => (a.date < b.date ? 1 : a.date > b.date ? -1 : 0));

function resultat(m) {
	const [a, o] = m.domicile ? [m.score_l, m.score_v] : [m.score_v, m.score_l];
	return a > o ? 'Victoire' : a < o ? 'Défaite' : 'Nul';
}
function texteMaj(donnees) {
	const d = enParis(donnees.maj * 1000);
	return `Données FFR mises à jour le ${d.getUTCDate()} ${MOIS_LONGS[d.getUTCMonth()].toLowerCase()} à ${heure(d)}`;
}

/* ---------- Blocs ---------- */

export function prochainMatch(donnees, now) {
	const e = donnees.equipes['federale-2'];
	const m = e && aVenir(e, now)[0];
	if (!m) return '';
	const adv = m.domicile ? m.visiteuse : m.locale;
	const { mur, ts } = dateMatch(m);
	const s = Math.max(0, Math.floor((ts - now) / 1000));
	return `<div class="next"><div class="wrap"><div class="next-card" data-kickoff="${new Date(ts).toISOString().slice(0, 19)}+00:00">
		<div class="vs">${ecusson({ acr: true }, 'home')}<b>VS</b>${ecusson(adv)}</div>
		<div class="next-info">
			<small>Prochain match · ${esc(m.competition + (m.journee ? ' · ' + m.journee : ''))}</small>
			<strong>${esc(dateHeure(mur))}</strong>
			<span>${esc((m.domicile ? 'Contre ' : 'Chez ') + adv.nom + ' · ' + (m.domicile ? 'Domicile · Le Lautard' : 'Extérieur'))}</span>
		</div>
		<div class="count" aria-label="Compte à rebours avant le coup d'envoi">
			<span><b data-d>${Math.floor(s / 86400)}</b><small>j</small></span><span><b data-h>${Math.floor((s % 86400) / 3600)}</b><small>h</small></span><span><b data-m>${Math.floor((s % 3600) / 60)}</b><small>m</small></span>
		</div>
		<a href="${lien(m.url) || URL_CALENDRIER}"${m.url ? ' target="_blank" rel="noopener"' : ''} class="btn">Infos match</a>
	</div></div></div>`;
}

function carteMatch(m) {
	const fin = m.termine;
	const res = fin ? resultat(m) : '';
	const tag = m.url ? 'a' : 'article';
	return `<${tag} class="fx${fin ? ' res' : ''}"${m.url ? ` href="${lien(m.url)}" target="_blank" rel="noopener"` : ''}>` +
		`<small>${esc(m.journee)}</small>` +
		`<strong>${esc(fin ? `${m.score_l} – ${m.score_v}` : dateHeure(dateMatch(m).mur))}</strong>` +
		`<div class="vs">${ecusson(m.locale)}<b>VS</b>${ecusson(m.visiteuse)}</div>` +
		`<span class="teams">${esc(`${m.locale.nom} – ${m.visiteuse.nom}`)}</span>` +
		(fin ? `<span class="where${res === 'Victoire' ? ' dom' : ''}">${res}</span>` : `<span class="where${m.domicile ? ' dom' : ''}">${m.domicile ? 'Domicile' : 'Extérieur'}</span>`) +
		`</${tag}>`;
}
function carrousel(id, label, matchs, vide) {
	return `<div class="track" id="${id}" tabindex="0" aria-label="${esc(label)}">` +
		(matchs.length ? matchs.map(carteMatch).join('') : `<p style="opacity:.8">${esc(vide)}</p>`) + '</div>' +
		(matchs.length > 1 ? `<div class="track-nav" data-for="${id}"><button type="button" data-dir="-1" aria-label="Précédent">${icone('left')}</button><button type="button" data-dir="1" aria-label="Suivant">${icone('arrow')}</button></div>` : '');
}
function extraitClassement(cl) {
	if (!cl.length) return '<p style="opacity:.8">Classement bientôt disponible.</p>';
	const i = Math.max(0, cl.findIndex((r) => r.acr));
	const debut = Math.max(0, Math.min(i - 2, cl.length - 6));
	return '<ol class="table">' + cl.slice(debut, debut + 6).map((r) => {
		const logo = r.acr ? `<img src="${LOGO_BLANC}" alt="">` : r.logo ? `<img src="${urlLogo(r.logo)}" alt="" style="width:26px;height:26px;object-fit:contain" loading="lazy">` : '';
		return `<li class="row${r.acr ? ' me' : ''}"><span class="pos">${+r.position}</span><span class="tm"><i>${logo}</i>${esc(r.nom)}</span><span class="pts">${esc(r.pts)} pts</span></li>`;
	}).join('') + '</ol>';
}

export function bandeauAccueil(donnees, now, libelles) {
	const eq = EQUIPES_ACCUEIL.filter((k) => donnees.equipes[k]);
	const onglets = eq.length < 2 ? '' : `<div class="tm-switch">
			<button type="button" class="tm-arrow" data-step="-1" aria-label="Équipe précédente">${icone('left')}</button>
			<div class="tm-tabs" role="tablist" aria-label="Choisir une équipe">${eq.map((k, i) =>
				`<button type="button" role="tab" id="tmt-${k}" aria-controls="tmp-${k}" aria-selected="${i ? 'false' : 'true'}"${i ? ' tabindex="-1"' : ''}>${esc(libelles[k] || donnees.equipes[k].label)}</button>`).join('')}</div>
			<button type="button" class="tm-arrow" data-step="1" aria-label="Équipe suivante">${icone('arrow')}</button>
		</div>`;
	const panneaux = eq.map((k, i) => {
		const e = donnees.equipes[k];
		return `<div class="band-grid tm-panel" role="tabpanel" id="tmp-${k}" aria-labelledby="tmt-${k}"${i ? ' hidden' : ''}>
				<div class="fixtures">
					<h2 class="s-title">Prochains matchs</h2>
					${carrousel('track-' + k, 'Prochains matchs, faites défiler', aVenir(e, now), 'Aucun match programmé pour le moment.')}
					<h2 class="s-title" style="margin-top:44px">Derniers résultats</h2>
					${carrousel('trackRes-' + k, 'Derniers résultats, faites défiler', joues(e, now), 'Aucun résultat pour le moment.')}
					<div class="center"><a href="${URL_CALENDRIER}?equipe=${k}" class="btn">Calendrier complet</a></div>
				</div>
				<div class="classement">
					<h2 class="s-title">Classement</h2>
					${extraitClassement(e.classement || [])}
					<div class="center"><a href="${URL_CLASSEMENT}?equipe=${k}" class="btn">Classement complet</a></div>
				</div>
			</div>`;
	}).join('');
	return `<section class="band bg-texture" id="matchs">
	<div class="wrap">
		${onglets}
		<div class="tm-panels">${panneaux}</div>
		<p class="upd-band">${esc(texteMaj(donnees))}</p>
	</div>
</section>`;
}

function ongletsEquipes(donnees, cle, base) {
	const senior = SENIORS.includes(cle);
	const ks = Object.keys(donnees.equipes).filter((k) => SENIORS.includes(k) === senior);
	if (ks.length < 2) return '';
	return '<nav class="team-tabs" aria-label="Choisir une équipe">' + ks.map((k) =>
		`<a href="${esc(base)}?equipe=${k}"${k === cle ? ' aria-current="page" class="on"' : ''}>${esc(donnees.equipes[k].label)}</a>`).join('') + '</nav>';
}

export function pageCalendrier(donnees, cle, base) {
	const e = donnees.equipes[cle];
	let h = ongletsEquipes(donnees, cle, base);
	if (!e) h += '<p>Le calendrier sera bientôt disponible.</p>';
	else {
		h += `<h2 class="s-title">${esc(e.label)}</h2>`;
		if (!e.matchs.length) h += '<p>Aucun match pour le moment.</p>';
		else {
			let mois = '';
			h += '<div class="cal">';
			for (const m of e.matchs) {
				const { mur } = dateMatch(m);
				const mo = `${MOIS_LONGS[mur.getUTCMonth()]} ${mur.getUTCFullYear()}`;
				if (mo !== mois) { h += `<div class="cal-month">${mo}</div>`; mois = mo; }
				h += `<div class="cal-row ${m.domicile ? 'acr-home' : 'acr-away'}"><span class="d">${jourMois(mur)}</span>` +
					`<span class="h">${heure(mur)}</span><span class="j">${esc(m.journee)}</span>` +
					`<span class="t1">${esc(m.locale.nom)}</span>${ecusson(m.locale)}` +
					`<span class="sc${m.termine ? '' : ' na'}">${m.termine ? `${+m.score_l}-${+m.score_v}` : heure(mur)}</span>` +
					`${ecusson(m.visiteuse)}<span class="t2">${esc(m.visiteuse.nom)}</span>` +
					(m.url ? `<a class="more" href="${lien(m.url)}" target="_blank" rel="noopener">${m.termine ? 'Fiche du match' : 'Infos match'}</a>` : '<span></span>') + '</div>';
			}
			h += '</div>';
		}
	}
	return h + `<p class="upd">${esc(texteMaj(donnees))} · Source : <a href="https://monclubhouse.ffr.fr/clubs/avenir-castaneen/calendrier-resultats" target="_blank" rel="noopener">Mon Club House (FFR)</a></p>`;
}

function tableauClassement(cl) {
	if (!cl.length) return '<p>Classement bientôt disponible.</p>';
	const complet = cl[0].j != null;
	return `<div class="rank-wrap"><table class="rank${complet ? ' full' : ''}"><thead><tr><th>Rang</th><th>Équipe</th><th>Pts</th>` +
		(complet ? '<th title="Joués">J</th><th title="Gagnés">G</th><th title="Nuls">N</th><th title="Perdus">P</th><th class="opt" title="Points marqués">PM</th><th class="opt" title="Points encaissés">PE</th><th title="Différence">Diff.</th><th class="opt" title="Bonus">B</th>' : '') +
		'</tr></thead><tbody>' + cl.map((r) => {
			const logo = r.acr ? `<img src="${LOGO_ROUGE}" alt="">` : r.logo ? `<img src="${urlLogo(r.logo)}" alt="" loading="lazy">` : '';
			return `<tr${r.acr ? ' class="me"' : ''}><td>${+r.position}</td><td><span class="tm">${logo}${esc(r.nom)}</span></td><td><b>${esc(r.pts)}</b></td>` +
				(complet ? [r.j, r.g, r.n, r.p].map((v) => `<td>${esc(v)}</td>`).join('') +
					`<td class="opt">${esc(r.pm)}</td><td class="opt">${esc(r.pc)}</td><td>${r.diff == null ? '' : esc(r.diff > 0 ? '+' + r.diff : r.diff)}</td><td class="opt">${esc(r.bonus)}</td>` : '') + '</tr>';
		}).join('') + '</tbody></table></div>';
}

export function pageClassement(donnees, cle, base) {
	const e = donnees.equipes[cle];
	let h = ongletsEquipes(donnees, cle, base);
	if (!e) return h + '<p>Le classement sera bientôt disponible.</p>';
	h += `<h2 class="s-title">${esc(`${e.label} · ${e.competition}`)}</h2>`;
	if (e.classement_final) {
		const ph = e.classement_phase || 'phase de poule';
		h += `<p class="upd">${esc(`Classement final de la ${ph[0].toLowerCase()}${ph.slice(1)}` + (e.phase === 'Phases finales' ? ". L'équipe dispute maintenant les phases finales : les matchs sont dans le calendrier." : '.'))}</p>`;
	}
	return h + tableauClassement(e.classement || []) + `<p class="upd">${esc(texteMaj(donnees))}` +
		(e.classement_url ? ` · Source : <a href="${lien(e.classement_url)}" target="_blank" rel="noopener">Mon Club House (FFR)</a>` : '') + '</p>';
}

/** Remplace dans une page les zones <!--ffr:…-->…<!--/ffr--> par les données à jour. */
export function injecter(html, donnees, url, libelles, now = Date.now()) {
	return html.replace(/<!--ffr:([a-z]+)(?::([a-z0-9-]*))?-->[\s\S]*?<!--\/ffr-->/g, (tout, bloc, defaut) => {
		const voulu = url.searchParams.get('equipe');
		const cle = voulu && Object.hasOwn(donnees.equipes, voulu) ? voulu : defaut;
		if (bloc === 'prochain') return prochainMatch(donnees, now);
		if (bloc === 'bandeau') return bandeauAccueil(donnees, now, libelles);
		if (bloc === 'calendrier') return pageCalendrier(donnees, cle, url.pathname);
		if (bloc === 'classement') return pageClassement(donnees, cle, url.pathname);
		return tout;
	});
}

/* ---------- Assistant ---------- */

/** Bilan de la saison, calculé ici parce qu'une IA compte mal. */
function bilan(j) {
	if (!j.length) return [];
	const pts = (m) => (m.domicile ? [+m.score_l, +m.score_v] : [+m.score_v, +m.score_l]);
	const compte = (l) => ['Victoire', 'Nul', 'Défaite'].map((r, i) => { const n = l.filter((m) => resultat(m) === r).length; return `${n} ${['victoire', 'nul', 'défaite'][i]}${n > 1 ? 's' : ''}`; }).join(', ');
	const total = j.reduce((t, m) => { const [a, b] = pts(m); return [t[0] + a, t[1] + b]; }, [0, 0]);
	const serie = j.findIndex((m) => resultat(m) !== resultat(j[0]));
	const ecart = (m) => { const [a, b] = pts(m); return a - b; };
	const tri = [...j].sort((a, b) => ecart(b) - ecart(a));
	const dit = (m) => { const [a, b] = pts(m); return `${a} – ${b} ${m.domicile ? 'contre' : 'chez'} ${(m.domicile ? m.visiteuse : m.locale).nom} (${jourMois(dateMatch(m).mur)})`; };
	return [
		`Bilan de la saison, ${j.length} matchs joués : ${compte(j)}. À domicile : ${compte(j.filter((m) => m.domicile))}. À l'extérieur : ${compte(j.filter((m) => !m.domicile))}.`,
		`Points marqués par l'ACR : ${total[0]} (${(total[0] / j.length).toFixed(1).replace('.', ',')} par match), encaissés : ${total[1]}.`,
		`Série en cours : ${serie < 0 ? j.length : serie} ${resultat(j[0]).toLowerCase()}(s) de suite.`,
		...(ecart(tri[0]) > 0 ? [`Plus large victoire : ${dit(tri[0])}.`] : []),
		...(ecart(tri.at(-1)) < 0 ? [`Plus large défaite : ${dit(tri.at(-1))}.`] : []),
	];
}

/** Matchs, résultats et classements en texte. `bref` : dernier résultat, prochain match et rang seulement. */
export function texteFfr(donnees, cles, now, bref = false) {
	const jour = (m) => { const { mur } = dateMatch(m); return `${jourMois(mur)} ${mur.getUTCFullYear()}`; };
	const res = [];
	for (const k of cles) {
		const e = donnees.equipes[k];
		if (!e) continue;
		const j = joues(e, now), v = aVenir(e, now), acr = e.classement.find((r) => r.acr);
		const resul = (m) => `${jour(m)}${m.journee ? ` (${m.journee})` : ''} : ${m.locale.nom} ${m.score_l} – ${m.score_v} ${m.visiteuse.nom}, ${resultat(m).toLowerCase()} de l'ACR ${m.domicile ? 'à domicile' : 'à l\'extérieur'}`;
		const quand = (m) => `${jour(m)} à ${heure(dateMatch(m).mur)}${m.journee ? ` (${m.journee})` : ''}`;
		const futur = (m) => `${quand(m)} : ${m.locale.nom} – ${m.visiteuse.nom}, ${m.domicile ? 'à domicile (stade du Lautard)' : 'à l\'extérieur'}`;
		if (bref) {
			res.push([`Équipe ${e.label}.`, j[0] && `Dernier résultat : ${resul(j[0])}.`, v[0] ? `Prochain match : ${futur(v[0])}.` : 'Aucun match programmé pour le moment.', acr && `Classement : ${acr.position}e avec ${acr.pts} points.`].filter(Boolean).join(' '));
			continue;
		}
		res.push([
			`### Équipe ${e.label} · ${e.competition}`,
			...bilan(j),
			'Résultats, du plus récent au plus ancien :', ...j.map((m) => '- ' + resul(m)),
			...(v.length ? [
				'Prochains matchs à domicile (au stade du Lautard) :', ...v.filter((m) => m.domicile).map((m) => `- ${quand(m)} : l'ACR reçoit ${m.visiteuse.nom}`),
				'Prochains déplacements :', ...v.filter((m) => !m.domicile).map((m) => `- ${quand(m)} : l'ACR se déplace chez ${m.locale.nom}`),
			] : ['Aucun match programmé.']),
			'Classement :', ...e.classement.map((r) => `${r.position}. ${r.nom}${r.acr ? ' (ACR)' : ''} · ${r.pts} pts${r.j == null ? '' : ` · ${r.j} joués, ${r.g} gagnés, ${r.n} nuls, ${r.p} perdus${r.diff == null ? '' : `, différence ${r.diff}`}`}`),
		].join('\n'));
	}
	return res.length ? res.join('\n\n') + (bref ? '' : `\n\n${texteMaj(donnees)}.`) : 'Les données FFR de cette équipe ne sont pas encore disponibles.';
}
