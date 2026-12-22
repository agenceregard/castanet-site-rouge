"""Génère site/ : toutes les pages du thème WordPress en fichiers statiques, plus l'appli (site/appli/).

1. outils/preparer-wordpress.sh        (dans un autre terminal, laisse WordPress tourner sur le port 8088)
2. python3 outils/exporter-site.py
"""
import html, json, os, re, shutil, subprocess, sys, urllib.error, urllib.parse, urllib.request
from concurrent.futures import ThreadPoolExecutor

DEPOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = os.path.join(DEPOT, 'site')
BASE = 'http://localhost:8088'
WP = os.path.join(sys.argv[1] if len(sys.argv) > 1 else '/tmp/acr-wordpress', 'www')
ouvreur = urllib.request.build_opener(urllib.request.ProxyHandler({}))

def lire(chemin):
    try:
        with ouvreur.open(BASE + chemin) as r: return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.read()

def ecrire(chemin, contenu):
    f = os.path.join(SITE, chemin.lstrip('/'))
    os.makedirs(os.path.dirname(f), exist_ok=True)
    with open(f, 'wb') as h: h.write(contenu if isinstance(contenu, bytes) else contenu.encode())

DOSSIERS = [('/wp-content/themes/acr/assets/', '/assets/'), ('/wp-content/uploads/', '/medias/')]
fichiers = {}   # adresse WordPress -> adresse du site
def fichier(url):
    """Adresse publique d'un fichier (image, CSS, PDF…), à copier dans site/."""
    p = urllib.parse.urlsplit(url).path
    pub = next((b + p[len(a):] for a, b in DOSSIERS if p.startswith(a)), None)
    if pub is None: raise SystemExit('fichier inattendu : ' + url)
    fichiers[p] = pub
    return pub

CONSENTEMENT = ("J'accepte que le club utilise ces informations pour me répondre. Elles ne sont ni enregistrées sur le site ni transmises à des tiers.",
                "J'accepte que le club enregistre ces informations pour me répondre. Elles ne sont pas transmises à des tiers.")

def reglages_assistant(j):
    d = json.loads(j)
    return json.dumps(dict(url='/api/assistant', accueil=d['accueil'], suggestions=d['suggestions']), ensure_ascii=False).replace('</', '<\\/')

def nettoyer(h):
    # En-tête : liens propres à WordPress et polices Google (hébergées sur le site)
    h = re.sub(r'<link[^>]+rel=.(?:alternate|EditURI|https://api\.w\.org/|shortlink|canonical|preconnect|dns-prefetch|wlwmanifest)[^>]*>\n?', '', h)
    h = re.sub(r'<meta name="generator"[^>]*>\n?', '', h)
    h, n = re.subn(r"<link rel='stylesheet' id='acr-fonts-css'[^>]*>", '<link rel="stylesheet" href="/assets/fonts/polices.css">', h)
    assert n == 1, 'polices'
    h = h.replace('<html lang="en-US">', '<html lang="fr-FR">').replace('aria-label="Posts"', 'aria-label="Pages d\'actualités"').replace('>Posts navigation<', '>Navigation des actualités<')
    # Feuille des blocs WordPress : aucun bloc stylé n'est utilisé dans les pages
    h = re.sub(r"<link rel='stylesheet' id='wp-block-library-css'[^>]*>\n?", '', h)
    assert 'class="wp-block-' not in h, 'bloc WordPress à styler'
    # Formulaires : envoyés au Worker
    h = re.sub(r'<input type="hidden" id="acr_nonce"[^>]*>(?:<input type="hidden" name="_wp_http_referer"[^>]*>)?', '', h)
    h = re.sub(r'action="[^"]*admin-post\.php"(>\s*)<input type="hidden" name="action" value="acr_(\w+)">', r'action="/api/\2"\1', h)
    h = h.replace(html.escape(CONSENTEMENT[0], quote=False), CONSENTEMENT[1]).replace(CONSENTEMENT[0], CONSENTEMENT[1])
    # Assistant : questions envoyées au Worker
    h, n = re.subn(r'var ACR_ASSISTANT = (\{.*?\});\n', lambda m: 'var ACR_ASSISTANT = ' + reglages_assistant(m.group(1)) + ';\n', h)
    assert n == 1, 'assistant'
    # Adresses
    h = re.sub(r'http:\\/\\/localhost:8088(\\/wp-content[^&"]+)', lambda m: fichier(m.group(1).replace('\\/', '/')).replace('/', '\\/'), h)
    h = re.sub(r'http://localhost:8088(/wp-(?:content|includes)/[^"\'\s)?&]+)(\?ver=[\w.]+)?', lambda m: fichier(m.group(1)) + (m.group(2) or ''), h)
    h = h.replace(BASE + '/', '/').replace('href="' + BASE + '"', 'href="/"')
    h = h.replace('</body>', '<script src="/assets/js/formulaires.js" defer></script>\n</body>')
    if 'localhost' in h or 'wp-admin' in h or 'wp-json' in h: raise SystemExit('reste de WordPress : ' + str(re.findall(r'.{60}(?:localhost|wp-admin|wp-json).{60}', h)[:3]))
    return h

def pages():
    vues, file, res = {'/'}, ['/'], {}
    while file:
        with ThreadPoolExecutor(4) as ex: lots = list(zip(file, ex.map(lire, file)))
        file = []
        for p, (code, corps) in lots:
            if code != 200: raise SystemExit(f'{code} : {p}')
            h = res[p] = nettoyer(corps.decode())
            for u in re.findall(r'href="(/[^"]*)"', h):
                u = urllib.parse.urlsplit(html.unescape(u)).path
                if re.search(r'\.\w+$', u) or u.startswith(('/api/', '/appli/')): continue
                if not u.endswith('/'): u += '/'
                if u not in vues: vues.add(u); file.append(u)
    return res

if __name__ == '__main__':
    shutil.rmtree(SITE, ignore_errors=True)
    tout = pages()
    for p, h in tout.items(): ecrire(urllib.parse.unquote(p) + 'index.html', h)
    code, corps = lire('/page-introuvable-404/')
    assert code == 404
    ecrire('404.html', nettoyer(corps.decode()))
    # Page de panne : la même animation, qui retente toute seule (servie par worker/index.js)
    anim = re.search(r'<!-- acr-load -->.*?</div>\n(?=<script>)', tout['/'], re.S).group(0)
    ecrire('panne.html', open(os.path.join(DEPOT, 'outils/panne.html')).read().replace('{{animation}}', anim))
    # Fichiers cités dans les pages, puis dans les feuilles de style
    for p, pub in list(fichiers.items()):
        code, corps = lire(p)
        if code != 200: raise SystemExit(f'{code} : {p}')
        ecrire(pub, corps)
        if p.endswith('.css'):
            for u in re.findall(rb'url\(["\']?(?!data:|https?:|#)([^)"\']+)', corps):
                q = urllib.parse.urljoin(p, u.decode())
                c, b = lire(q); assert c == 200, q
                ecrire(fichier(q), b)
    subprocess.run(['php', os.path.join(DEPOT, 'outils/assistant-base.php'), WP, os.path.join(DEPOT, 'donnees/assistant.json')], check=True)
    logos = os.path.join(SITE, 'medias/acr-ffr')
    shutil.copytree(os.path.join(DEPOT, 'donnees/logos-ffr'), logos, dirs_exist_ok=True)
    shutil.copytree(os.path.join(DEPOT, 'outils/statique'), SITE, dirs_exist_ok=True)
    sys.path.insert(0, os.path.join(DEPOT, 'outils'))
    import appli
    appli.generer(tout, SITE)
    n = sum(len(f) for _, _, f in os.walk(SITE))
    t = sum(os.path.getsize(os.path.join(d, f)) for d, _, fs in os.walk(SITE) for f in fs)
    print(f'{len(tout)} pages, {n} fichiers, {t / 1e6:.1f} Mo')
