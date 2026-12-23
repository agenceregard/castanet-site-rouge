/** /api/vcard : fiche contact .vcf d'un partenaire, pour le bouton « Ajouter aux contacts » de l'appli. */
const champ = (url, k, n) => String(url.searchParams.get(k) || '').replace(/[\r\n]+/g, ' ').trim().slice(0, n);
const echappe = (s) => s.replace(/([\\,;])/g, '\\$1');
export function vcard(url) {
	const org = champ(url, 'org', 100);
	if (!org) return new Response('Nom manquant', { status: 400 });
	const nom = champ(url, 'nom', 80), tel = champ(url, 'tel', 30).replace(/[^\d+ ]/g, ''), mail = champ(url, 'mail', 120);
	const rue = champ(url, 'rue', 120), ville = champ(url, 'ville', 80), web = champ(url, 'web', 120).replace(/^https?:\/\//, '');
	const act = champ(url, 'act', 120);
	const m = ville.match(/^(\d{5})\s+(.*)$/);
	const lignes = ['BEGIN:VCARD', 'VERSION:3.0'];
	if (nom) {
		const p = nom.split(' '), fam = p.length > 1 ? p.slice(1).join(' ') : p[0], pre = p.length > 1 ? p[0] : '';
		lignes.push(`N:${echappe(fam)};${echappe(pre)};;;`, `FN:${echappe(nom)}`, `ORG:${echappe(org)}`);
	} else lignes.push(`N:;;;;`, `FN:${echappe(org)}`, `ORG:${echappe(org)}`, 'X-ABShowAs:COMPANY');
	if (act) lignes.push(`TITLE:${echappe(act)}`);
	if (tel) lignes.push(`TEL;TYPE=WORK,VOICE:${tel}`);
	if (/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(mail)) lignes.push(`EMAIL;TYPE=WORK,INTERNET:${mail}`);
	if (rue || ville) lignes.push(`ADR;TYPE=WORK:;;${echappe(rue)};${echappe(m ? m[2] : ville)};;${m ? m[1] : ''};France`);
	if (/^[\w.-]+\.[a-z]{2,}(\/\S*)?$/i.test(web)) lignes.push(`URL:https://${web}`);
	lignes.push(`NOTE:${echappe('Partenaire de l\'Avenir Castanéen Rugby')}`, 'END:VCARD');
	const fichier = org.normalize('NFD').replace(/[^\w]+/g, '-').replace(/^-|-$/g, '').toLowerCase() || 'contact';
	return new Response(lignes.join('\r\n') + '\r\n', { headers: { 'content-type': 'text/vcard; charset=utf-8', 'content-disposition': `inline; filename="${fichier}.vcf"`, 'cache-control': 'no-store' } });
}
