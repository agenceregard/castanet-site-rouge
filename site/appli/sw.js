/* Service worker de l'appli : reçoit les notifications et ouvre l'appli au toucher. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('push', (e) => {
	let m = {};
	try { m = e.data ? e.data.json() : {}; } catch (_) { m = { titre: e.data && e.data.text() }; }
	e.waitUntil(self.registration.showNotification(m.titre || 'Avenir Castanéen Rugby', {
		body: m.corps || '', icon: '/appli/img/icone-192.png', badge: '/appli/img/icone-192.png',
		tag: m.tag || undefined, data: { url: m.url || '/appli/' },
	}));
});
self.addEventListener('notificationclick', (e) => {
	e.notification.close();
	const url = (e.notification.data && e.notification.data.url) || '/appli/';
	e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((cs) => {
		for (const c of cs) if (c.url.includes('/appli/')) { c.navigate(url).catch(() => {}); return c.focus(); }
		return self.clients.openWindow(url);
	}));
});
