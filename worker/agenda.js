/** /api/agenda : fichier .ics d'un match, pour le bouton « Calendrier » de l'appli. */
const nettoie = (s, n) => String(s || '').replace(/[\r\n]+/g, ' ').replace(/([,;\\])/g, '\\$1').slice(0, n);
export function agenda(url) {
	const d = url.searchParams.get('d') || '';
	if (!/^\d{8}T\d{6}$/.test(d)) return new Response('Date invalide', { status: 400 });
	const t = nettoie(url.searchParams.get('t'), 120) || 'Match de l\'Avenir Castanéen Rugby';
	const l = nettoie(url.searchParams.get('l'), 150);
	const fin = new Date(Date.UTC(+d.slice(0, 4), +d.slice(4, 6) - 1, +d.slice(6, 8), +d.slice(9, 11) + 2, +d.slice(11, 13)));
	const f = fin.toISOString().replace(/[-:]/g, '').slice(0, 15);
	const maintenant = new Date().toISOString().replace(/[-:]/g, '').slice(0, 15) + 'Z';
	const ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Avenir Castaneen Rugby//Appli//FR', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
		`UID:${d}-${encodeURIComponent(t).slice(0, 40)}@avenir-castaneen`, `DTSTAMP:${maintenant}`,
		`DTSTART;TZID=Europe/Paris:${d}`, `DTEND;TZID=Europe/Paris:${f}`, `SUMMARY:${t}`, l ? `LOCATION:${l}` : '',
		'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', `DESCRIPTION:${t}`, 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'].filter(Boolean).join('\r\n');
	return new Response(ics, { headers: { 'content-type': 'text/calendar; charset=utf-8', 'content-disposition': 'inline; filename="match-acr.ics"', 'cache-control': 'no-store' } });
}
