"""Exporte le WordPress local en UN fichier HTML autonome (toutes les pages, navigation par #/chemin/)."""
import re,sys,json,base64,mimetypes,urllib.request,urllib.parse,html
BASE='http://localhost:8088'
op=urllib.request.build_opener(urllib.request.ProxyHandler({}))
# Assistant visible dans l'aperçu (cookie testeur) + réponses pré-calculées
import subprocess,os
HERE=os.path.dirname(os.path.abspath(__file__)) if os.path.exists(os.path.join(os.path.dirname(os.path.abspath(__file__)),'botdb.php')) else '/tmp/claude-0/-home-user/6bd0834c-8632-5e0c-8165-6a5913a0bd7e/scratchpad'
subprocess.run(['php',os.path.join(HERE,'botdb.php')],check=True,cwd=HERE)
BOTDB=open(os.path.join(HERE,'botdb.json')).read()
op.addheaders=[('Cookie','acr_apercu='+json.loads(BOTDB)['opts'])]
cache={}
def get(u):
    if u in cache: return cache[u]
    try: r=op.open(u); d=(r.read(), r.headers.get('Content-Type',''), r.geturl())
    except Exception as e: print('skip',u,e,file=sys.stderr); d=(b'','','')
    cache[u]=d; return d
def norm(u):
    u=html.unescape(u)
    if u.startswith('/'): u=BASE+u
    if not u.startswith(BASE): return None
    p=urllib.parse.urlsplit(u)
    path=p.path or '/'
    if re.search(r'/(wp-admin|wp-json|wp-login|feed|wp-content|wp-includes|xmlrpc|wp-cron)|admin-post|\.(xml|php|png|jpe?g|svg|webp|pdf|css|js)$',path) and not path.endswith('index.php'): return None
    if not path.endswith('/'): path+='/'
    q=urllib.parse.parse_qs(p.query)
    q={k:v for k,v in q.items() if k in ('equipe','cat','sujet')}
    return path+('?'+urllib.parse.urlencode(q,doseq=True) if q else '')
pages={}; queue=['/']; imgs={}; seen=set(['/'])
def datauri(u):
    u=html.unescape(u).split('?')[0]
    if u.startswith('/'): u=BASE+u
    if u in imgs: return imgs[u][0]
    b,ct,_=get(u)
    if not b: return None
    t=ct.split(';')[0] or mimetypes.guess_type(u)[0] or 'image/png'
    key='i%d'%len(imgs); imgs[u]=(key,'data:'+t+';base64,'+base64.b64encode(b).decode()); return key
def inline_css(h):
    def css(m):
        href=html.unescape(m.group(1))
        if not href.startswith(BASE): return m.group(0)
        c=get(href)[0].decode('utf8','ignore'); d=href.split('?')[0].rsplit('/',1)[0]
        c=re.sub(r'url\((["\']?)(?!data:|https?:|#)([^)"\']+)\1\)', lambda n: 'url('+('data:'+(mimetypes.guess_type(n.group(2))[0] or 'image/png')+';base64,'+base64.b64encode(get(d+'/'+n.group(2))[0]).decode())+')', c)
        return '<style>'+c+'</style>'
    return re.sub(r"<link[^>]+rel=['\"]stylesheet['\"][^>]*href=['\"]([^'\"]+)['\"][^>]*>",css,h)
def links(fr):
    def rep(m):
        n=norm(m.group(2))
        if n is None: return m.group(0)
        frag=''
        if '#' in m.group(2): frag=''  # ancres internes ignorées
        if n not in seen and len(seen)<400: seen.add(n); queue.append(n)
        fr_=m.group(2).split('#',1)
        return m.group(1)+'="#'+n+('#'+fr_[1] if len(fr_)>1 and fr_[1] else '')+'"'
    fr=re.sub(r'href="(http://localhost:8088[^"]+\.pdf)"', lambda m: 'href="#" data-acr-file="'+(datauri(m.group(1)) or '')+'"', fr)
    fr=re.sub(r'(href)="(http://localhost:8088[^"]*)"',rep,fr)
    def img(m):
        k=datauri(m.group(2))
        return m.group(1)+'data-acr-src="'+k+'"' if k else m.group(0)
    fr=re.sub(r'(<img\b[^>]*?)src="(http://localhost:8088[^"]+)"',img,fr)
    fr=re.sub(r'\s(srcset|sizes)="[^"]*"','',fr)
    fr=re.sub(r'(&quot;logo&quot;:&quot;)(http:\\/\\/localhost:8088[^&]+)(&quot;)', lambda m: m.group(1)+'@acr:'+(datauri(m.group(2).replace('\\/','/')) or '')+m.group(3), fr)
    fr=re.sub(r'style="([^"]*?)url\(([\'"]?)(http://localhost:8088[^)\'"]+)\2\)', lambda m: 'data-acr-bg="'+(datauri(m.group(3)) or '')+'" style="'+m.group(1)+'', fr)
    return fr
shell=None
while queue:
    path=queue.pop(0)
    b,ct,final=get(BASE+path)
    if not b or 'text/html' not in ct: continue
    h=b.decode('utf8','ignore')
    m=re.search(r'<main id="main">(.*)</main>',h,re.S)
    if not m: continue
    bc=re.search(r'<body[^>]*class="([^"]*)"',h); title=re.search(r'<title>(.*?)</title>',h,re.S)
    if shell is None:
        shell=h; links(h.split('<main id="main">')[0]); links(h.split('</main>')[-1])
    pages[path]={'t':html.unescape(title.group(1)) if title else '', 'c':bc.group(1) if bc else '', 'h':links(m.group(1))}
print(len(pages),'pages',len(imgs),'images',file=sys.stderr)
head,rest=shell.split('<main id="main">',1); foot=rest.split('</main>',1)[1]
head=inline_css(head)
head=links(head); foot=links(foot)
for s in (head,foot):
    pass
def strip_js(x):
    return re.sub(r'<script\b[^>]*src="http://localhost:8088[^"]*"[^>]*></script>','',x)
# scripts du thème (site.js) inlinés
sitejs=get(BASE+'/wp-content/themes/acr/assets/js/site.js')[0].decode('utf8','ignore')
head=strip_js(head); foot=strip_js(foot)
head=re.sub(r'<link[^>]+(rel=.(?:alternate|EditURI|https://api.w.org/|shortlink|canonical|icon|apple-touch-icon)[^>]*)>','',head)
# favicon du thème, embarqué dans le fichier (le lien vers le WordPress local ne marcherait pas hors de cette machine)
import base64 as _b64
_fav=os.path.join(os.path.dirname(os.path.abspath(__file__)),'wp','wp-content','themes','acr','assets','favicon')
if os.path.isdir(_fav):
    _i=lambda f: 'data:image/png;base64,'+_b64.b64encode(open(os.path.join(_fav,f),'rb').read()).decode()
    head=head.replace('</head>','<link rel="icon" type="image/png" sizes="32x32" href="'+_i('icon-32.png')+'"><link rel="icon" type="image/png" sizes="192x192" href="'+_i('icon-192.png')+'"><link rel="apple-touch-icon" href="'+_i('apple-touch-icon.png')+'"></head>',1)
data={'pages':pages,'img':{v[0]:v[1] for v in imgs.values()}}
router='''<script>
(function(){var D=%s;var main=document.getElementById('main');
function img(r){r.querySelectorAll('[data-acr-file]').forEach(function(e){var d=D.img[e.getAttribute('data-acr-file')];if(!d)return;var i=d.indexOf(','),bin=atob(d.slice(i+1)),u=new Uint8Array(bin.length);for(var j=0;j<bin.length;j++)u[j]=bin.charCodeAt(j);e.href=URL.createObjectURL(new Blob([u],{type:d.slice(5,d.indexOf(';'))}));e.removeAttribute('data-acr-file')});r.querySelectorAll('[data-fiche]').forEach(function(e){var v=e.getAttribute('data-fiche');if(v.indexOf('@acr:')>-1)e.setAttribute('data-fiche',v.replace(/@acr:(i\\d+)/g,function(m,k){return D.img[k]||''}))});r.querySelectorAll('[data-acr-src]').forEach(function(e){e.src=D.img[e.getAttribute('data-acr-src')]||''});r.querySelectorAll('[data-acr-bg]').forEach(function(e){var k=D.img[e.getAttribute('data-acr-bg')];if(k)e.style.backgroundImage='url('+k+')'})}
function show(){var h=location.hash.replace(/^#/,'')||'/';var a=h.split('#');var p=a[0];if(!D.pages[p]){var q=p.split('?')[0];p=D.pages[q]?q:'/';}var P=D.pages[p];main.innerHTML=P.h;document.body.className=P.c;document.title=P.t;img(main);main.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(e){e.preventDefault();var m=document.createElement('p');m.className='form-msg ok';m.textContent='Prévisualisation : l\\u2019envoi est désactivé. Sur le site en ligne, ce message partira par e-mail au club.';f.parentNode.insertBefore(m,f);m.scrollIntoView({block:'center'})})});document.querySelectorAll('.nav li.open').forEach(function(l){l.classList.remove('open')});document.body.classList.remove('menu-open');window.scrollTo(0,0);main.querySelectorAll('.track-nav button').forEach(function(b){b.addEventListener('click',function(){var t=document.getElementById(b.parentNode.dataset.for);if(t)t.scrollBy({left:276*b.dataset.dir,behavior:'smooth'})})});if(a[1]){var el=document.getElementById(a[1]);if(el)setTimeout(function(){el.scrollIntoView()},0)}}
window.addEventListener('hashchange',show);img(document);show();})();
</script>'''%json.dumps(data,ensure_ascii=False)
banner='<button type="button" onclick="this.remove()" title="Masquer" style="position:fixed;left:8px;bottom:8px;z-index:40;background:#111;color:#fff;font:600 11px/1.2 system-ui;padding:6px 10px;border:0;border-radius:6px;opacity:.8;cursor:pointer">Aperçu · %d pages ✕</button>'%len(pages)
out=head+'<main id="main"></main>'+foot
botjs=get(BASE+'/wp-content/themes/acr/assets/js/assistant.js')[0].decode('utf8','ignore')
shim=open(os.path.join(HERE,'botshim.js')).read().replace('__BOTDB__',BOTDB)
out=out.replace('</body>',banner+router+'<script>'+sitejs+'</script><script>'+shim+'</script><script>'+botjs+'</script></body>')
open(sys.argv[1],'w').write(out)
print(len(out)//1024,'Ko',file=sys.stderr)
