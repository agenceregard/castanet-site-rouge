"""Copie appli/ dans site/appli/ et écrit donnees.js : articles du site, bottin et données FFR de départ."""
import html, json, os, re, shutil

DEPOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ASSETS_FFR = 'https://api-web.monclubhouse.ffr.fr/assets/'
MOIS = 'janvier février mars avril mai juin juillet août septembre octobre novembre décembre'.split()

def articles(pages):
    res = []
    for url, h in pages.items():
        if 'single-post' not in re.search(r'<body[^>]*>', h).group(0): continue
        cat, date = re.search(r'class="art-meta"><a[^>]*>([^<]+)</a> · ([^<]+)</p>', h).groups()
        img = re.search(r'class="art-photo"[^>]*><img[^>]*?src="([^"]+)"', h)
        corps = re.search(r'<article class="prose article">(.*?)</article>', h, re.S).group(1)
        corps = re.sub(r'<figure class="art-photo">.*?</figure>|<img[^>]*>', '', corps, flags=re.S)
        titre = html.unescape(re.search(r'<title>(.*?)</title>', h).group(1)).rsplit(' – Avenir', 1)[0]
        j, m, a = html.unescape(date).split()
        res.append(((int(a), MOIS.index(m), int(re.sub(r'\D', '', j))), dict(t=titre, cat=html.unescape(cat), d=html.unescape(date), img=img.group(1) if img else '', b=re.sub(r'\n\s*\n+', '\n', corps).strip(), u=url)))
    # Même ordre que la page Actualités
    ordre = [u for p in sorted((p for p in pages if p.startswith('/actualites/')), key=lambda p: (len(p), p)) for u in re.findall(r'href="(/[^"]+)"', pages[p])]
    res.sort(key=lambda x: (tuple(-n for n in x[0]), ordre.index(x[1]['u']) if x[1]['u'] in ordre else 0))
    return [a for _, a in res]

def donnees_ffr():
    logos = json.load(open(f'{DEPOT}/donnees/logos-ffr.json'))
    d = json.load(open(f'{DEPOT}/donnees/ffr-depart.json'))
    def adresse(t):
        i = t['logo'].removeprefix(ASSETS_FFR)[:36]
        t['logo'] = f'/medias/acr-ffr/{logos[i]}' if i in logos else ''
    for e in d['equipes'].values():
        for m in e['matchs']: adresse(m['locale']); adresse(m['visiteuse'])
        for r in e['classement']: adresse(r)
    return d

def generer(pages, site):
    dest = f'{site}/appli'
    shutil.copytree(f'{DEPOT}/appli', dest, dirs_exist_ok=True, ignore=shutil.ignore_patterns('bottin.json'))
    posts = articles(pages)
    assert posts, 'aucun article'
    data = dict(posts=posts, bottin=dict(partners=json.load(open(f'{DEPOT}/appli/bottin.json'))), ffr=donnees_ffr())
    with open(f'{dest}/donnees.js', 'w') as f: f.write('var DATA=' + json.dumps(data, ensure_ascii=False, separators=(',', ':')) + ';\n')
    print(f'appli : {len(posts)} articles, {len(data["bottin"]["partners"])} partenaires')
