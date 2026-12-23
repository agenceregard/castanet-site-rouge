/**
 * Notifications Web Push (démo de l'appli, aperçus de branche seulement).
 * Chiffrement RFC 8291 (aes128gcm) et signature VAPID RFC 8292, en WebCrypto pur.
 * Les clés VAPID et le jeton d'envoi sont rangés dans la base (table cache, clé 'push-cles'),
 * jamais dans le dépôt : { publique, privee (JWK), jeton }.
 */
const enc = new TextEncoder();
const b64u = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const deb64u = (s) => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((s.length + 3) % 4)), (c) => c.charCodeAt(0));
const concat = (...a) => { const r = new Uint8Array(a.reduce((n, x) => n + x.length, 0)); let o = 0; for (const x of a) { r.set(x, o); o += x.length; } return r; };

async function hkdf(sel, ikm, info, long) {
	const k = await crypto.subtle.importKey('raw', ikm, 'HKDF', false, ['deriveBits']);
	return new Uint8Array(await crypto.subtle.deriveBits({ name: 'HKDF', hash: 'SHA-256', salt: sel, info }, k, long * 8));
}

/** Chiffre le message pour un abonnement (p256dh, auth en base64url). */
export async function chiffrer(message, p256dh, auth) {
	const cleClient = deb64u(p256dh);
	const secret = deb64u(auth);
	const local = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, true, ['deriveBits']);
	const localPub = new Uint8Array(await crypto.subtle.exportKey('raw', local.publicKey));
	const pubClient = await crypto.subtle.importKey('raw', cleClient, { name: 'ECDH', namedCurve: 'P-256' }, false, []);
	const partage = new Uint8Array(await crypto.subtle.deriveBits({ name: 'ECDH', public: pubClient }, local.privateKey, 256));
	const ikm = await hkdf(secret, partage, concat(enc.encode('WebPush: info\0'), cleClient, localPub), 32);
	const sel = crypto.getRandomValues(new Uint8Array(16));
	const cek = await hkdf(sel, ikm, enc.encode('Content-Encoding: aes128gcm\0'), 16);
	const nonce = await hkdf(sel, ikm, enc.encode('Content-Encoding: nonce\0'), 12);
	const k = await crypto.subtle.importKey('raw', cek, 'AES-GCM', false, ['encrypt']);
	const clair = concat(enc.encode(message), new Uint8Array([2]));
	const chiffre = new Uint8Array(await crypto.subtle.encrypt({ name: 'AES-GCM', iv: nonce }, k, clair));
	const entete = new Uint8Array(21 + localPub.length);
	entete.set(sel, 0);
	new DataView(entete.buffer).setUint32(16, 4096);
	entete[20] = localPub.length;
	entete.set(localPub, 21);
	return concat(entete, chiffre);
}

async function vapid(endpoint, cles) {
	const aud = new URL(endpoint).origin;
	const tete = b64u(enc.encode(JSON.stringify({ typ: 'JWT', alg: 'ES256' })));
	const corps = b64u(enc.encode(JSON.stringify({ aud, exp: Math.floor(Date.now() / 1000) + 12 * 3600, sub: 'mailto:contact@agenceregard.pro' })));
	const k = await crypto.subtle.importKey('jwk', cles.privee, { name: 'ECDSA', namedCurve: 'P-256' }, false, ['sign']);
	const sig = await crypto.subtle.sign({ name: 'ECDSA', hash: 'SHA-256' }, k, enc.encode(`${tete}.${corps}`));
	return `vapid t=${tete}.${corps}.${b64u(sig)}, k=${cles.publique}`;
}

/** Envoie une notification ; renvoie le code HTTP du service de push. */
export async function envoyer(abo, message, cles) {
	const corps = await chiffrer(JSON.stringify(message), abo.keys.p256dh, abo.keys.auth);
	const r = await fetch(abo.endpoint, {
		method: 'POST',
		headers: { authorization: await vapid(abo.endpoint, cles), 'content-encoding': 'aes128gcm', 'content-type': 'application/octet-stream', ttl: '3600', urgency: 'high' },
		body: corps,
	});
	return r.status;
}

const json = (o, statut = 200) => new Response(JSON.stringify(o), { status: statut, headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' } });

async function cles(env) {
	const l = await env.DB.prepare("SELECT valeur FROM cache WHERE cle = 'push-cles'").first();
	return l ? JSON.parse(l.valeur) : null;
}

/** Routes /api/push/* : cle (GET), abonner (POST), envoyer (POST, avec jeton). */
export async function routePush(chemin, request, env, ctx) {
	if (!env.APERCU) return json({ erreur: 'indisponible' }, 404);
	const c = await cles(env);
	if (!c) return json({ erreur: 'non configuré' }, 503);
	if (chemin === '/api/push/cle') return json({ cle: c.publique });
	if (request.method !== 'POST') return json({ erreur: 'méthode' }, 405);
	const corps = await request.json().catch(() => null);
	if (chemin === '/api/push/diag') {
		/* Mesures d'affichage de l'appli installée (aperçu seulement, pour régler la bande du bas sur iPhone) */
		const v = JSON.stringify(corps || {}).slice(0, 3000);
		await env.DB.prepare('INSERT INTO cache (cle, valeur, maj) VALUES (?1, ?2, ?3) ON CONFLICT(cle) DO UPDATE SET valeur = ?2, maj = ?3')
			.bind('diag:' + Date.now(), v, Date.now()).run();
		return json({ ok: true });
	}
	if (chemin === '/api/push/abonner') {
		const abo = corps?.abonnement;
		if (!abo?.endpoint?.startsWith('https://') || !abo.keys?.p256dh || !abo.keys?.auth || JSON.stringify(abo).length > 2000) return json({ erreur: 'abonnement invalide' }, 400);
		const id = b64u(await crypto.subtle.digest('SHA-256', enc.encode(abo.endpoint))).slice(0, 22);
		await env.DB.prepare('INSERT INTO cache (cle, valeur, maj) VALUES (?1, ?2, ?3) ON CONFLICT(cle) DO UPDATE SET valeur = ?2, maj = ?3')
			.bind(`push:${id}`, JSON.stringify({ endpoint: abo.endpoint, keys: abo.keys }), Date.now()).run();
		ctx.waitUntil(envoyer(abo, { titre: 'Notifications activées', corps: 'Vous recevrez ici les actus et les scores de l\'Avenir Castanéen Rugby.', url: '/appli/' }, c).catch((e) => console.error('push', e.message)));
		return json({ ok: true });
	}
	if (chemin === '/api/push/envoyer') {
		if (!corps || corps.jeton !== c.jeton || !corps.titre) return json({ erreur: 'refusé' }, 403);
		const { results } = await env.DB.prepare("SELECT cle, valeur FROM cache WHERE cle LIKE 'push:%'").all();
		const msg = { titre: String(corps.titre).slice(0, 80), corps: String(corps.corps || '').slice(0, 200), url: String(corps.url || '/appli/') };
		const res = await Promise.all(results.map(async (l) => {
			const statut = await envoyer(JSON.parse(l.valeur), msg, c).catch(() => 0);
			if (statut === 404 || statut === 410) await env.DB.prepare('DELETE FROM cache WHERE cle = ?1').bind(l.cle).run();
			return statut;
		}));
		return json({ abonnes: results.length, statuts: res });
	}
	return json({ erreur: 'inconnu' }, 404);
}
