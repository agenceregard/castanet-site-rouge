/* Hauteur réelle de l'écran : en mode appli sur iPhone, 100 % s'arrête avant le bas de l'écran */
(function(){var seul=window.matchMedia('(display-mode: standalone)').matches||navigator.standalone;
 function h(){var v=Math.max(window.innerHeight,document.documentElement.clientHeight);
  document.documentElement.style.setProperty('--app-h',v+'px')}
 h();window.addEventListener('resize',h);if(window.visualViewport)visualViewport.addEventListener('resize',h);setTimeout(h,500);setTimeout(h,1200);window.addEventListener('orientationchange',function(){setTimeout(h,300)})})();
/* DATA vient de donnees.js (généré par outils/appli.py) : articles et bottin. */
var ACR='img/acr.webp';
/* Données FFR (format de docs/format-donnees-ffr.md) -> format court de l'appli */
function lireFfr(d){DATA.logos={};DATA.live={};Object.keys(d.equipes).forEach(function(k){var e=d.equipes[k];
 DATA.live[k]={m:e.matchs.map(function(m){[m.locale,m.visiteuse].forEach(function(t){if(t.logo)DATA.logos[t.nom]=t.logo});
   return[m.id,m.date.slice(0,16),m.journee.replace(/^Journée /,''),m.locale.nom,'',m.visiteuse.nom,'',m.termine?m.score_l:null,m.termine?m.score_v:null]}),
  c:e.classement.map(function(r){if(r.logo)DATA.logos[r.nom]=r.logo;return[r.position,r.nom,'',r.pts,r.j,r.g,r.n,r.p,r.pm,r.pc,r.diff,r.bonus]}),fige:e.classement_final}})}
lireFfr(DATA.ffr);
var TEAMS=[["federale-2","Fédérale 2"],["federale-2b","Réserve"],["juniors-nationaux","Juniors nat."],["juniors-regionaux","Juniors rég."],["cadets-nationaux","Cadets nat."],["cadets-regionaux","Cadets rég."]];
var $=function(s){return document.querySelector(s)};
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
/* Nettoyage du HTML venu de WordPress : balises et liens autorisés seulement */
var OKTAG={P:1,BR:1,STRONG:1,B:1,EM:1,I:1,U:1,UL:1,OL:1,LI:1,H2:1,H3:1,H4:1,A:1,BLOCKQUOTE:1};
function clean(html){var doc=new DOMParser().parseFromString('<div>'+html+'</div>','text/html'),root=doc.body.firstChild;
 (function walk(n){[].slice.call(n.childNodes).forEach(function(c){if(c.nodeType==3)return;if(c.nodeType!=1){c.remove();return}
  if(!OKTAG[c.tagName]){if(/^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|FORM|INPUT|BUTTON|SVG|MATH|TEMPLATE|LINK|META)$/.test(c.tagName)){c.remove();return}walk(c);c.replaceWith.apply(c,[].slice.call(c.childNodes));return}
  var href=c.tagName=='A'?c.getAttribute('href'):null;[].slice.call(c.attributes).forEach(function(at){c.removeAttribute(at.name)});
  if(c.tagName=='A'){if(href&&/^(https?:|mailto:|tel:|\/(?!\/))/i.test(href)){c.setAttribute('href',href);c.setAttribute('target','_blank');c.setAttribute('rel','noopener noreferrer')}else c.removeAttribute('href')}
  walk(c)})})(root);return root.innerHTML}
function okMail(m){return /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[a-z]{2,}$/.test(m||'')&&!/\.@|@.*\+/.test(m)}
/* Partage : menu du téléphone, sinon copie du lien */
document.addEventListener('click',function(e){var t=e.target.closest('[data-partage]');if(!t)return;
 var url=new URL(t.dataset.partage,location.href).href,titre=t.dataset.titre;
 if(navigator.share)navigator.share({title:titre,text:titre,url:url}).catch(function(){});
 else if(navigator.clipboard)navigator.clipboard.writeText(titre+' '+url).then(function(){toast('Lien copié','Collez-le dans votre message.')})});
function isUs(n){return /Avenir Castaneen|Castanet/i.test(n)}
function nice(n){if(/Avenir Castaneen/i.test(n))return"Avenir Castanéen";if(/Castanet/i.test(n))return"Castanet / St-Orens";return n.replace(/^Ras /,'').replace(/C ACastelsarrasinois/,'CA Castelsarrasinois').replace("Us Quillan Limoux Haute Vallee de L'aude","US Quillan Limoux").replace('Jeunesse Olympique Pradeenne Conflent Canigou','JO Prades Conflent')}
function logo(n,cls){if(isUs(n))return'<img src="'+ACR+'" alt="">';var l=DATA.logos[n];if(l)return'<img src="'+l+'" alt="">';var ini=nice(n).split(/[\s\/]+/).filter(function(w){return w.length>2}).slice(0,2).map(function(w){return w[0]}).join('').toUpperCase();return ini}
var J=['dim.','lun.','mar.','mer.','jeu.','ven.','sam.'],M=['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
function fdate(s){var d=new Date(s);return J[d.getDay()]+' '+d.getDate()+' '+M[d.getMonth()]+' · '+String(d.getHours()).padStart(2,'0')+'h'+String(d.getMinutes()).padStart(2,'0')}
/* Phases finales : détectées automatiquement (journée non numérique ou liste f des données FFR) */
function isFinal(m){return !/^\d+$/.test(String(m[2]))}
function rlabel(m){return isFinal(m)?String(m[2]):'J'+m[2]}
function allM(k){var d=DATA.live[k];return d.m.concat(d.f||[])}
function finalsOf(k){return allM(k).filter(isFinal).sort(function(a,b){return a[1]<b[1]?-1:1})}
function qualDone(k){var q=DATA.live[k].m.filter(function(m){return !isFinal(m)});return q.length>0&&q.every(function(m){return m[7]!=null||new Date(m[1]).getTime()<Date.now()-14*864e5})}
function nextOf(k){var now=Date.now(),ms=allM(k).slice().sort(function(a,b){return a[1]<b[1]?-1:1});for(var i=0;i<ms.length;i++)if(new Date(ms[i][1]).getTime()+2*3600e3>now&&ms[i][7]==null)return ms[i];return null}
/* Prochain match (accueil) */
var cdTimer;
function renderNext(){var m=nextOf('federale-2'),el=$('#nextHome');
 if(!m){var last=allM('federale-2').filter(function(x){return x[7]!=null}).sort(function(a,b){return a[1]<b[1]?-1:1}).pop();if(!last){el.style.display='none';return}
  el.innerHTML='<div class="k">Dernier match · Fédérale 2 · '+esc(rlabel(last))+'</div><div class="vs"><div class="t"><i>'+logo(last[3])+'</i>'+esc(nice(last[3]))+'</div><div class="c">'+last[7]+'–'+last[8]+'</div><div class="t"><i>'+logo(last[5])+'</i>'+esc(nice(last[5]))+'</div></div><div class="w">Fin de saison · Merci pour votre soutien et rendez-vous la saison prochaine !</div>';el.onclick=function(){go('matchs')};return}
 el.classList.toggle('pf',isFinal(m));
 el.innerHTML=(isFinal(m)?'<span class="pfb">Phase finale · '+esc(rlabel(m))+'</span><div class="k">Prochain match · Fédérale 2</div>':'<div class="k">Prochain match · Fédérale 2 · '+esc(rlabel(m))+'</div>')+'<div class="vs"><div class="t"><i>'+logo(m[3])+'</i>'+esc(nice(m[3]))+'</div><div class="c">VS</div><div class="t"><i>'+logo(m[5])+'</i>'+esc(nice(m[5]))+'</div></div><div class="cd" id="cd"></div><div class="w">'+fdate(m[1])+(isUs(m[3])?' · Stade du Lautard':' · À l\'extérieur')+'</div>'+'<div class="nacts"><button data-na="cal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg>Calendrier</button><button data-na="go"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>Itinéraire</button></div>';
 var dom=isUs(m[3]),adv=nice(dom?m[5]:m[3]),titre=nice(m[3])+' – '+nice(m[5])+' (Fédérale 2)',lieu=dom?'Complexe sportif du Lautard, 31320 Castanet-Tolosan':'';
 el.onclick=function(e){var b=e.target.closest('[data-na]');if(!b)return go('matchs');var a=b.dataset.na;
  if(a=='go')return dom?navTo('Stade du Lautard',lieu):navTo(adv,adv);
  agendaM(m,'federale-2')};
 var t=new Date(m[1]).getTime();clearInterval(cdTimer);
 function tick(){var s=Math.max(0,(t-Date.now())/1000),d=Math.floor(s/86400),h=Math.floor(s%86400/3600),mn=Math.floor(s%3600/60),sc=Math.floor(s%60);
  $('#cd').innerHTML=s<=0?'<div style="padding:8px 16px"><b>En cours</b><small>Coup d\'envoi donné</small></div>':[[d,'jours'],[h,'heures'],[mn,'min'],[sc,'sec']].map(function(x){return'<div><b>'+String(x[0]).padStart(2,'0')+'</b><small>'+x[1]+'</small></div>'}).join('')}
 tick();cdTimer=setInterval(tick,1000)}
/* Actus */
var CATS=['Tout'];DATA.posts.forEach(function(p){if(CATS.indexOf(p.cat)<0)CATS.push(p.cat)});var cat='Tout';
function renderCats(){$('#cats').innerHTML=CATS.map(function(c){return'<button class="chip'+(c==cat?' on':'')+'" data-c="'+esc(c)+'">'+esc(c)+'</button>'}).join('')}
function renderFeed(){var ps=DATA.posts.map(function(p,i){p.i=i;return p}).filter(function(p){return cat=='Tout'||p.cat==cat});
 if(!ps.length){$('#feed').innerHTML='<p class="empty">Aucune actualité pour le moment.</p>';return}
 var f=ps[0],h='<div class="sec" style="padding-top:14px"><h2 class="st">Actualités</h2></div><div class="feat" data-i="'+f.i+'"><img src="'+f.img+'" alt=""><div class="o"><span class="tag">'+esc(f.cat)+'</span><h3>'+esc(f.t)+'</h3><small>'+esc(f.d)+'</small></div></div><div class="list">';
 ps.slice(1).forEach(function(p){h+='<div class="card" data-i="'+p.i+'"><img src="'+p.img+'" alt="" loading="lazy"><div><span class="tag">'+esc(p.cat)+'</span><h4>'+esc(p.t)+'</h4><small>'+esc(p.d)+'</small></div></div>'});
 $('#feed').innerHTML=h+'</div>'}
$('#cats').onclick=function(e){var b=e.target.closest('.chip');if(!b)return;cat=b.dataset.c;renderCats();renderFeed()};
$('#feed').onclick=function(e){var c=e.target.closest('[data-i]');if(c)openArt(+c.dataset.i)};
var prev='actus';
function openArt(i){var p=DATA.posts[i];
 $('#v-article').innerHTML='<div class="art-hero"><button class="back" id="artBack" aria-label="Retour"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg></button><img src="'+p.img+'" alt=""></div><article class="art"><span class="tag">'+esc(p.cat)+'</span><h1>'+esc(p.t)+'</h1><div class="meta">'+esc(p.d)+'</div><div class="body">'+clean(p.b)+'</div><div class="share"><button class="btn" data-partage="'+esc(p.u)+'" data-titre="'+esc(p.t)+'">Partager</button><button class="btn ghost" id="artBack2">Toutes les actus</button></div></article>';
 show('article');$('#main').scrollTop=0;$('#artBack').onclick=$('#artBack2').onclick=function(){go('actus')}}
/* Matchs */
var teamM='federale-2',teamC='federale-2';
function chips(id,cur){$(id).innerHTML=TEAMS.map(function(t){return'<button class="chip'+(t[0]==cur?' on':'')+'" data-t="'+t[0]+'">'+t[1]+'</button>'}).join('')}
function agendaM(m,eq){var d=new Date(m[1]),z=function(n){return String(n).padStart(2,'0')},dom=isUs(m[3]);
 location.href='/api/agenda?d='+d.getFullYear()+z(d.getMonth()+1)+z(d.getDate())+'T'+z(d.getHours())+z(d.getMinutes())+'00&t='+encodeURIComponent(nice(m[3])+' – '+nice(m[5])+' ('+TEAMS.filter(function(t){return t[0]==(eq||teamM)})[0][1]+')')+'&l='+encodeURIComponent(dom?'Complexe sportif du Lautard, 31320 Castanet-Tolosan':'À l\'extérieur')}
var MCAL='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg>';
var MM=[];function mrow(m,showRes){var played=m[7]!=null,us=isUs(m[3])?0:1,r='';
 if(played){var a=us?m[8]:m[7],b=us?m[7]:m[8];r=a>b?'V':a<b?'D':'N'}
 var fut=!played&&new Date(m[1]).getTime()>Date.now(),k=MM.push(m)-1;
 return'<div class="mrow'+(isFinal(m)?' fin':'')+(m.nx?' nx':'')+'">'+(fut?'<button class="mcal" data-k="'+k+'" aria-label="Ajouter au calendrier">'+MCAL+'</button>':'')+(m.nx?'<span class="nxb">Prochain match</span>':'')+'<div class="d">'+esc(rlabel(m))+' · '+fdate(m[1])+'</div><div class="mline"><div class="t"><span class="lg">'+logo(m[3])+'</span>'+esc(nice(m[3]))+'</div><div class="sc'+(played?'':' tbd')+'">'+(played?m[7]+' – '+m[8]:(new Date(m[1])<new Date()?'En attente':'À venir'))+'</div><div class="t"><span class="lg">'+logo(m[5])+'</span>'+esc(nice(m[5]))+'</div></div>'+(played&&showRes?'<span class="res '+r+'">'+{V:'Victoire',N:'Match nul',D:'Défaite'}[r]+'</span>':'')+'</div>'}
var mmode='venir';
function renderMatchs(){chips('#teamsM',teamM);MM=[];var fs=finalsOf(teamM),ms=DATA.live[teamM].m.filter(function(m){return !isFinal(m)}).sort(function(a,b){return a[1]<b[1]?-1:1});
 ms.forEach(function(m){delete m.nx});
 var played=ms.filter(function(m){return m[7]!=null}).reverse(),todo=ms.filter(function(m){return m[7]==null&&new Date(m[1]).getTime()+2*3600e3>Date.now()});
 if(todo[0])todo[0].nx=1;
 var h='<div class="mseg">'+[['venir','À venir',todo.length],['res','Résultats',played.length],['cal','Calendrier',ms.length]].map(function(x){return'<button data-mm="'+x[0]+'" class="'+(mmode==x[0]?'on':'')+'">'+x[1]+'<small>'+x[2]+'</small></button>'}).join('')+'</div>';
 if(fs.length)h+='<div class="pfhead"><span class="pfb">Phases finales</span></div><div class="rows">'+fs.slice().reverse().map(function(m){return mrow(m,1)}).join('')+'</div><h3 class="sub">Phase de qualification</h3>';
 if(mmode=='venir')h+='<div class="rows">'+(todo.length?todo.map(function(m){return mrow(m)}).join(''):'<p class="empty">Plus de match à venir pour cette phase.</p>')+'</div>';
 else if(mmode=='res')h+='<div class="rows">'+(played.length?played.map(function(m){return mrow(m,1)}).join(''):'<p class="empty">Pas encore de résultat.</p>')+'</div>';
 else{var mois='';h+='<div class="rows">';ms.forEach(function(m){var d=new Date(m[1]),k=['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'][d.getMonth()]+' '+d.getFullYear();if(k!=mois){h+='<h4 class="mois">'+k+'</h4>';mois=k}h+=mrow(m,1)});h+='</div>'}
 h+='<p class="note">Calendrier et résultats officiels FFR, mis à jour automatiquement.</p>';
 $('#matchs').innerHTML=h}
$('#matchs').addEventListener('click',function(e){var c=e.target.closest('.mcal');if(c){e.stopPropagation();return agendaM(MM[+c.dataset.k])}var b=e.target.closest('[data-mm]');if(b){mmode=b.dataset.mm;renderMatchs()}});
$('#teamsM').onclick=function(e){var b=e.target.closest('.chip');if(b){teamM=b.dataset.t;renderMatchs()}};
/* Classement */
function renderClass(){chips('#teamsC',teamC);var c=DATA.live[teamC].c||[],fs=finalsOf(teamC),fin=DATA.live[teamC].fige||fs.length>0||qualDone(teamC);
 if(!c.length){$('#classement').innerHTML='<p class="empty">Classement bientôt disponible.</p>';return}
 var h=fin?'<div class="frozen"><b>Classement final</b>Phase de qualification · figé à la fin de la poule'+(fs.length?'<button class="btn" id="seeFin">Voir les phases finales</button>':'')+'</div>':'';
 h+='<div class="cls"><div class="hd"><span>#</span><span class="t">Équipe</span><span>J</span><span>G</span><span>N</span><span>P</span><span>Diff</span><span class="pt">Pts</span></div>';
 c.forEach(function(r){var l=logo(r[1]),d=+r[10];h+='<div class="rw'+(isUs(r[1])?' me':'')+'"><span class="rk">'+r[0]+'</span><span class="t">'+(l.indexOf('<img')==0?l:'<i>'+l+'</i>')+'<b>'+esc(nice(r[1]))+'</b></span><span>'+r[4]+'</span><span>'+r[5]+'</span><span>'+r[6]+'</span><span>'+r[7]+'</span><span class="df '+(d>0?'up':d<0?'dn':'')+'">'+(d>0?'+':'')+d+'</span><span class="pt">'+r[3]+'</span></div>'});
 $('#classement').innerHTML=h+'</div><p class="note">'+(fin?'Les phases finales se jouent par élimination directe : ce classement ne bouge plus.':'Classement officiel FFR, mis à jour automatiquement.')+'</p>';
 if($('#seeFin'))$('#seeFin').onclick=function(){teamM=teamC;renderMatchs();go('matchs')}}
$('#teamsC').onclick=function(e){var b=e.target.closest('.chip');if(b){teamC=b.dataset.t;renderClass()}};

/* Bottin des partenaires */
var B=DATA.bottin,PS=B.partners,pcat='Tous',pq='';
PS.forEach(function(p,i){p.i=i});
var PC=['Tous'];PS.forEach(function(p){if(PC.indexOf(p.cat)<0)PC.push(p.cat)});
function norm(s){return(s||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase()}
function town(p){return(p.city||'').replace(/^\d+\s*/,'')}
function plogo(p,big){if(p.logo)return'<div class="'+(big?'lg2':'plogo')+'"><img src="'+p.logo+'" alt="'+esc(p.n)+'"></div>';return'<div class="'+(big?'lg2':'plogo ini')+'">'+(big?'':esc(p.n.replace(/[^A-Za-z0-9]/g,'').slice(0,3).toUpperCase()))+'</div>'}
/* Recherche intelligente : besoins du quotidien -> métiers, fautes de frappe tolérées */
var STOP='je j ai a au aux avec besoin besoins un une des de du d l le la les pour cherche chercher recherche trouver qui quelqu quelque quelqu un mon ma mes sur en dans vers pres proche est il faut veux voudrais voudrait aimerais bon bonne bons meilleur conseil conseiller svp stp et ou ce cet cette chez quel quelle quoi comment faire refaire nouveau nouvelle me m moi nous on y son sa ses leur leurs pas plus tres urgent urgence vite rapide'.split(' ');
var NEEDS=[
 [['fuite','eau','robinet','wc','toilette','evier','canalisation','chauffe','ballon','sanitaire','douche','baignoire','plombier','plomberie'],'plomberie debouchage chauffage'],
 [['bouche','bouchee','debouchage','deboucher','egout','vidange'],'debouchage'],
 [['toit','toiture','tuile','gouttiere','charpente','couvreur','couverture'],'toiture charpente bois tuiles cuites'],
 [['chauffage','chaudiere','clim','climatisation','pompe','chaleur','froid','chaud','gaz','radiateur'],'chauffage climatisation gaz energie'],
 [['electricite','electricien','panneau','solaire','photovoltaique','energie'],'electricite photovoltaique energie'],
 [['peinture','peintre','facade','mur','tapisserie'],'peintres batiment'],
 [['construire','construction','travaux','renovation','renover','agrandissement','extension','maconnerie','macon','chantier','batiment'],'batiment btp travaux renovation'],
 [['route','goudron','enrobe','terrassement','voirie','tp'],'travaux publics routiers'],
 [['fenetre','porte','volet','pergola','store','veranda','menuiserie','vitre','vitrage'],'menuiseries pergolas volets vitrage'],
 [['cuisine','dressing','salle','bain','placard','agencement','meuble','deco','decoration','interieur','architecte'],'cuisines agencement interieur'],
 [['isolation','combles','thermique','dpe','diagnostic'],'thermiques isolation'],
 [['terrain','bornage','geometre','cadastre'],'geometres'],
 [['jardin','haie','tonte','pelouse','arbre','elagage','paysagiste','espaces','verts'],'espaces verts jardin motoculture'],
 [['tondeuse','motoculture','debroussailleuse','tronconneuse'],'motoculture'],
 [['voiture','auto','automobile','garage','garagiste','mecano','mecanique','mecanicien','revision','vidange','pneu','controle','ct','carrosserie','concession'],'automobile garage controle technique concession'],
 [['pare','brise','parebrise'],'vitrage automobile'],
 [['permis','conduite','conduire','code'],'ecole conduite'],
 [['banque','compte','pret','credit','emprunt','immobilier','financement','finance','argent'],'banque credits courtier finance'],
 [['assurance','assurer','assureur','mutuelle','sinistre'],'assurance'],
 [['comptable','comptabilite','bilan','expert','fiscalite'],'expertise comptable'],
 [['maison','acheter','vendre','vente','achat','louer','location','appartement','logement','immo','agence','syndic','estimation'],'immobilier'],
 [['manger','resto','restaurant','dejeuner','diner','repas','bar','tapas','pizza','burger','boire','cafe','apero'],'restauration restaurant'],
 [['courses','supermarche','magasin','epicerie','alimentation','superette'],'supermarche superette'],
 [['viande','boucher','boucherie','charcuterie'],'boucherie'],
 [['pain','boulangerie','patisserie','gateau'],'mareti boulangerie'],
 [['vin','vins','cave','alcool','cadeau'],'vins'],
 [['lunette','lunettes','vue','opticien','optique','lentille'],'opticien optique'],
 [['audition','oreille','appareil','auditif','sourd','entendre'],'audioprothesiste audition'],
 [['sante','soin','recuperation','cryo','cryotherapie','blessure'],'sante cryotherapie'],
 [['sport','muscu','musculation','salle','fitness','coach','entrainement','training'],'sport salle training equipement sportif'],
 [['maillot','equipement','chaussure','crampon','ballon','tenue'],'equipement sportif intersport'],
 [['dormir','hotel','nuit','chambre','hebergement'],'hotel'],
 [['fete','mariage','seminaire','reception','evenement','soiree','salle'],'reception evenementiel'],
 [['imprimer','impression','flyer','affiche','carte','visite','photocopie','imprimerie'],'imprimerie impression'],
 [['pub','publicite','communication','logo','site','internet','web','reseaux','sociaux','marketing','instagram','facebook'],'communication marketing digital'],
 [['photo','photographe','video','film','drone','podcast'],'photographe film drone'],
 [['panneau','enseigne','signaletique','marquage'],'signaletique'],
 [['emploi','travail','job','interim','recrutement','recruter','embauche','cdi','cdd','rh','salarie'],'interim ressources humaines recrutement'],
 [['avocat','juridique','droit','licenciement','prudhommes','contrat'],'avocats droit'],
 [['papier','papiers','administratif','secretariat','courrier','impots'],'gestion administrative secretariat'],
 [['menage','nettoyage','proprete','repassage','domicile','aide','garde','enfant'],'proprete domicile'],
 [['pressing','linge','vetement','teinturerie'],'pressing'],
 [['bus','car','autocar','voyage','transport','deplacement'],'autocars voyages transport'],
 [['camion','livraison','affretement','transporteur'],'affretement transport'],
 [['ordinateur','informatique','serveur','stockage','reseau','cloud','it'],'informatique infrastructures'],
 [['alarme','securite','camera','surveillance','cambriolage'],'alarme videosurveillance'],
 [['electromenager','frigo','lave','linge','literie','matelas','lit','tele','television'],'electromenager literie'],
 [['mobilier','collectivite','mairie','ecole'],'mobilier collectivites']
];
function stem(w){return w.length>4?w.replace(/(ement|ements|eur|eurs|euse|euses)$/,'').replace(/[sx]$/,''):w.replace(/s$/,'')}
function lev(a,b){if(Math.abs(a.length-b.length)>2)return 9;var d=[],i,j;for(i=0;i<=a.length;i++)d[i]=[i];for(j=0;j<=b.length;j++)d[0][j]=j;for(i=1;i<=a.length;i++)for(j=1;j<=b.length;j++)d[i][j]=Math.min(d[i-1][j]+1,d[i][j-1]+1,d[i-1][j-1]+(a[i-1]==b[j-1]?0:1));return d[a.length][b.length]}
function near(t,w,strict){if(w==t)return 3;if(t.length>=3&&w.indexOf(t)==0)return 2;if(w.length>=4&&t.indexOf(w)==0)return 2;var cp=0;while(cp<t.length&&cp<w.length&&t[cp]==w[cp])cp++;if(cp>=7)return 2;var st=stem(t),sw=stem(w);if(st.length>=4&&st==sw)return 2;if(!strict&&t.length>=4){var L=lev(t,w);if(L<=(t.length>=7?2:1))return 1}return 0}
PS.forEach(function(p){p.words=norm([p.n,p.cat,p.act,town(p),p.contact].join(' ')).replace(/[^a-z0-9 ]/g,' ').split(/\s+/).filter(function(w){return w.length>1})});
var TOWNS=[];PS.forEach(function(p){var t=norm(town(p));if(t&&TOWNS.indexOf(t)<0)TOWNS.push(t)});
function smart(q){var toks=norm(q).replace(/[^a-z0-9 ]/g,' ').split(/\s+/).filter(function(t){return t&&STOP.indexOf(t)<0});
 if(!toks.length)return null;
 var groups=[],themes=[],twn=null;
 toks.forEach(function(t){
  var tw=TOWNS.filter(function(x){return x.split(/[\s-]+/).some(function(w){return near(t,w)>=2})});
  if(tw.length&&t.length>=4){twn=t;return}
  var g=[t],hitN=NEEDS.filter(function(n){return n[0].some(function(k){return near(t,k)>=2})});
  if(!hitN.length&&t.length>=5)hitN=NEEDS.filter(function(n){return n[0].some(function(k){return lev(t,k)<=1})});
  hitN.forEach(function(n){g=g.concat(n[1].split(' '));if(themes.indexOf(n[1].split(' ')[0])<0)themes.push(n[1].split(' ')[0])});
  groups.push(g)});
 var res=PS.map(function(p){var s=0,hit=0;
  groups.forEach(function(g,gi){var best=0;g.forEach(function(k,ki){p.words.forEach(function(w){var v=ki==0?near(k,w)*1.5:near(k,w,1)*(ki==1?1.3:1);if(v>best)best=v})});if(best>0){hit++;s+=best*(1+0.15*(groups.length-gi))}});
  if(twn){var tb=norm(town(p)).split(/[\s-]+/).some(function(w){return near(twn,w)>=2});if(groups.length&&!hit)return null;if(tb)s+=2;else if(!groups.length)return null}
  else if(!hit)return null;
  return{p:p,s:s+hit*3}}).filter(Boolean).sort(function(a,b){return b.s-a.s});
 return{list:res.map(function(r){return r.p}),themes:themes,town:twn}}
var SUG=["Une fuite d'eau","Refaire ma toiture","Un resto à Castanet","Assurer ma voiture","Trouver un job","Des lunettes"];
function renderP(){
 var q=pq.trim(),r=q?smart(q):null,ls=r?r.list:PS.slice(),h='';
 $('#psub').textContent='Saison 2027 · '+PS.length+' entreprises partenaires';
 $('#pmaj').innerHTML='';
 if(!q&&pcat=='Tous'){
  /* Accueil : à la une + activités */
  h+='<h3 class="sub">À la une</h3><div class="majors">'+PS.filter(function(p){return p.maj&&p.logo}).map(function(p){return'<div data-p="'+p.i+'"><img src="'+p.logo+'" alt="'+esc(p.n)+'"></div>'}).join('')+'</div>';
  var cats=PC.slice(1).map(function(c){return[c,PS.filter(function(p){return p.cat==c})]}).sort(function(x,y){return y[1].length-x[1].length||x[0].localeCompare(y[0])});
  h+='<h3 class="sub">Par activité</h3><div class="ptiles">'+cats.map(function(x){var lg=x[1].filter(function(p){return p.logo}).slice(0,3);
   return'<button class="ptile" data-c="'+esc(x[0])+'"><span class="lgs">'+lg.map(function(p){return'<i><img src="'+p.logo+'" alt=""></i>'}).join('')+'</span><b>'+esc(x[0])+'</b><small>'+x[1].length+' partenaire'+(x[1].length>1?'s':'')+'</small></button>'}).join('')+'</div>';
  h+='<button class="pall" data-c="A–Z">Voir les '+PS.length+' partenaires de A à Z<span>›</span></button>';
  $('#pcount').innerHTML='';$('#plist').innerHTML=h;return}
 if(!q){ls=pcat=='A–Z'?ls.sort(function(x,y){return x.n.localeCompare(y.n,'fr')}):ls.filter(function(p){return p.cat==pcat});
  h='<div class="phead"><button class="pback" id="pback2">‹ Activités</button><b>'+esc(pcat=='A–Z'?'Tous les partenaires':pcat)+'</b><small>'+ls.length+'</small></div><div class="plist">'+ls.map(pcard).join('')+'</div>';
  $('#pcount').innerHTML='';$('#plist').innerHTML=h;$('#pback2').onclick=function(){pcat='Tous';renderP();$('#main').scrollTop=0};return}
 var hint='';if(r&&(r.themes.length||r.town))hint='<span class="hint">On cherche : '+esc(r.themes.join(', ')+(r.town?(r.themes.length?' · ':'')+'autour de '+town({city:PS.find(function(p){return norm(town(p)).indexOf(r.town.slice(0,4))>=0})?.city||r.town}):''))+'</span>';
 $('#pcount').innerHTML=hint+ls.length+' résultat'+(ls.length>1?'s':'');
 $('#plist').innerHTML=ls.length?'<div class="plist">'+ls.map(pcard).join('')+'</div>':'<p class="empty">Aucun partenaire ne correspond. Essayez avec d\'autres mots, par exemple « garage » ou « banque ».</p>'}
function pcard(p){return'<div class="pcard" data-p="'+p.i+'">'+plogo(p)+'<div><b>'+esc(p.n)+'</b><small>'+esc(p.act||p.cat)+(town(p)?' · '+esc(town(p)):'')+'</small>'+(p.maj?'<span class="mj">Partenaire majeur</span>':'')+'</div></div>'}
$('#pmaj').addEventListener('click',function(e){var b=e.target.closest('[data-s]');if(b){e.stopPropagation();pq=b.dataset.s;$('#pq').value=pq;renderP()}},true);
$('#plist').addEventListener('click',function(e){var b=e.target.closest('[data-c]');if(b){pcat=b.dataset.c;renderP();$('#main').scrollTop=0}});
$('#pq').oninput=function(){pq=this.value;renderP()};
$('#v-partenaires').addEventListener('click',function(e){var c=e.target.closest('[data-p]');if(c)openP(+c.dataset.p)});
function openP(i){var p=PS[i],tel=(p.tel||'').replace(/[^\d+]/g,''),okm=okMail(p.mail),adr=[p.addr,p.city].filter(Boolean).join(', ');
 var maps='https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(p.n+' '+adr);
 var ic={tel:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/></svg>',mail:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/></svg>',map:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>'};
 $('#v-fiche').innerHTML='<div class="fiche"><button class="bk" id="pback">‹ Tous les partenaires</button>'+plogo(p,1)+'<h1>'+esc(p.n)+'</h1><span class="tag">'+esc(p.cat)+'</span>'+(p.act?'<p class="act">'+esc(p.act)+'</p>':'')+(p.txt?'<div class="txt">'+p.txt.split('\n').map(function(l){var k=l.indexOf(' : ');return '<p>'+(k>0?'<b>'+esc(l.slice(0,k))+'</b> : '+esc(l.slice(k+3)):esc(l))+'</p>'}).join('')+'</div>':'')
  +((p.contact||adr||p.web)?'<div class="who">'+(p.contact?'<b>'+esc(p.contact)+'</b><br>':'')+(p.addr?esc(p.addr)+'<br>':'')+(p.city?esc(p.city)+'<br>':'')+(p.tel?esc(p.tel)+'<br>':'')+(p.mail?esc(p.mail)+'<br>':'')+(p.web?esc(p.web):'')+'</div>':'')
  +'<div class="acts"><a href="tel:'+tel+'" class="'+(tel?'':'off')+'">'+ic.tel+'Appeler</a><a href="'+(okm?'mailto:'+encodeURIComponent(p.mail).replace('%40','@'):'#')+'?subject='+encodeURIComponent('Contact via l\'appli de l\'Avenir Castanéen Rugby')+'" class="'+(okm?'':'off')+'">'+ic.mail+'E-mail</a><a href="#" id="pnav" class="'+(adr?'':'off')+'">'+ic.map+'Itinéraire</a></div>'
  +'<div class="tip"><b>Le réflexe partenaire</b>Dites que vous venez de la part de l\'Avenir Castanéen Rugby !</div>'
  +'<div class="pacts"><a href="'+vcardUrl(p)+'" class="pa"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-3.9 3.1-7 7-7s7 3.1 7 7M19 8v6M16 11h6"/></svg>Ajouter aux contacts</a><button class="pa" id="pshare1"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v13M7 8l5-5 5 5"/><path d="M5 13v6a2 2 0 002 2h10a2 2 0 002-2v-6"/></svg>Partager la fiche</button></div></div>';
 show('fiche');$('#pnav').onclick=function(e){e.preventDefault();navTo(p.n,adr)};$('#main').scrollTop=0;$('#pback').onclick=function(){go('partenaires')};$('#pshare1').onclick=function(){ouvrirPartage(p)};history.replaceState(null,'','#p-'+pslug(p))}
/* Fiche partenaire : contact (.vcf) et partage (image soignée + texte + lien) */
function pslug(p){return p.n.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^\w]+/g,'-').replace(/^-|-$/g,'').toLowerCase()}
function vcardUrl(p){var q=new URLSearchParams();[['org',p.n],['nom',p.contact],['tel',p.tel],['mail',okMail(p.mail)?p.mail:''],['rue',p.addr],['ville',p.city],['web',p.web],['act',p.act]].forEach(function(x){if(x[1])q.set(x[0],x[1])});return '/api/vcard?'+q}
function pTexte(p){return [p.n+(p.act?' – '+p.act:''),p.contact,p.tel?'Tél. '+p.tel:'',okMail(p.mail)?p.mail:'',[p.addr,p.city].filter(Boolean).join(', '),p.web||'','','Partenaire de l\'Avenir Castanéen Rugby 🏉','Dites que vous venez de la part du club !'].filter(function(l,i,a){return l||(i>0&&a[i-1])}).join('\n')}
function pLien(p){return location.origin+'/appli/#p-'+pslug(p)}
function chargeImg(src){return new Promise(function(ok){if(!src)return ok(null);var i=new Image();i.onload=function(){ok(i)};i.onerror=function(){ok(null)};i.src=src})}
function lignes(c,t,max){var m=t.split(' '),l=[],cur='';m.forEach(function(w){var e=cur?cur+' '+w:w;if(c.measureText(e).width>max&&cur){l.push(cur);cur=w}else cur=e});if(cur)l.push(cur);return l}
function rr(c,x,y,w,h,r){c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath()}
var PICO={tel:'M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z',mail:'M4 4h16a2 2 0 012 2v12a2 2 0 01-2 2H4a2 2 0 01-2-2V6a2 2 0 012-2zM22 6l-10 7L2 6',map:'M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0zM15 10a3 3 0 11-6 0 3 3 0 016 0z',web:'M12 2a10 10 0 100 20 10 10 0 000-20zM2 12h20M12 2a15 15 0 010 20M12 2a15 15 0 000 20',who:'M16 8a4 4 0 11-8 0 4 4 0 018 0zM4 21c0-4.4 3.6-8 8-8s8 3.6 8 8'};
function carteP(p){var W=1080,H=1350;
 return Promise.all([chargeImg(p.logo),chargeImg('img/acr-blanc.webp'),document.fonts?Promise.all([document.fonts.load('80px "Bebas Neue"'),document.fonts.load('700 30px "Source Sans 3"'),document.fonts.load('30px "Source Sans 3"')]).catch(function(){}):0]).then(function(r){
 var lg=r[0],acr=r[1],cv=document.createElement('canvas');cv.width=W;cv.height=H;var c=cv.getContext('2d');
 var g=c.createLinearGradient(0,0,W,H);g.addColorStop(0,'#B91C1C');g.addColorStop(.5,'#DC2626');g.addColorStop(1,'#7F1D1D');c.fillStyle=g;c.fillRect(0,0,W,H);
 c.save();c.globalAlpha=.07;c.fillStyle='#fff';for(var k=-2;k<9;k++){c.beginPath();c.moveTo(k*180,H);c.lineTo(k*180+90,H);c.lineTo(k*180+90+H*.6,0);c.lineTo(k*180+H*.6,0);c.fill()}c.restore();
 /* en-tête club */
 if(acr){var ah=92,aw=acr.width*ah/acr.height;c.drawImage(acr,70,58,aw,ah)}
 c.fillStyle='#fff';c.textAlign='left';c.font='58px "Bebas Neue"';c.fillText('AVENIR CASTANÉEN RUGBY',acr?70+92*acr.width/acr.height+26:70,112);
 c.font='600 25px "Source Sans 3"';c.globalAlpha=.85;c.fillText('P A R T E N A I R E   D U   C L U B',acr?70+92*acr.width/acr.height+28:70,146);c.globalAlpha=1;
 /* carte blanche */
 var X=60,Y=210,CW=W-120,CH=H-210-150;c.save();c.shadowColor='rgba(40,0,0,.35)';c.shadowBlur=50;c.shadowOffsetY=18;c.fillStyle='#fff';rr(c,X,Y,CW,CH,44);c.fill();c.restore();
 var y=Y+60,cx=W/2;
 if(lg){var mw=600,mh=230,s=Math.min(mw/lg.width,mh/lg.height),lw=lg.width*s,lh=lg.height*s;c.drawImage(lg,cx-lw/2,y+(mh-lh)/2,lw,lh);y+=mh+40}
 else{c.fillStyle='#FBE9E9';c.beginPath();c.arc(cx,y+90,90,0,7);c.fill();c.fillStyle='#DC2626';c.font='90px "Bebas Neue"';c.textAlign='center';c.fillText(p.n.replace(/[^A-Za-z0-9]/g,'').slice(0,3).toUpperCase(),cx,y+122);y+=220}
 c.textAlign='center';c.fillStyle='#1A1414';c.font='84px "Bebas Neue"';var nl=lignes(c,p.n.toUpperCase(),CW-100).slice(0,2);nl.forEach(function(l){c.fillText(l,cx,y+62);y+=80});
 if(p.act){c.fillStyle='#5A4E4E';c.font='34px "Source Sans 3"';lignes(c,p.act,CW-120).slice(0,2).forEach(function(l){c.fillText(l,cx,y+34);y+=44})}
 if(p.cat){c.font='700 24px "Source Sans 3"';var tw=c.measureText(p.cat.toUpperCase()).width+44;c.fillStyle='#FBE9E9';rr(c,cx-tw/2,y+14,tw,46,23);c.fill();c.fillStyle='#B91C1C';c.fillText(p.cat.toUpperCase(),cx,y+46);y+=76}
 y+=18;c.fillStyle='#EFE8E5';c.fillRect(X+70,y,CW-140,3);y+=46;
 var rows=[['who',p.contact],['tel',p.tel],['mail',okMail(p.mail)?p.mail:''],['map',[p.addr,p.city].filter(Boolean).join(', ')],['web',p.web]].filter(function(x){return x[1]});
 var free=Y+CH-50-y,rh=Math.min(92,Math.max(70,free/Math.max(rows.length,1)));
 rows.forEach(function(rw){c.fillStyle='#DC2626';c.beginPath();c.arc(X+110,y+28,30,0,7);c.fill();
  c.save();c.translate(X+110-15,y+28-15);c.scale(30/24,30/24);c.strokeStyle='#fff';c.lineWidth=2.2;c.lineCap='round';c.lineJoin='round';c.stroke(new Path2D(PICO[rw[0]]));c.restore();
  c.textAlign='left';c.fillStyle='#1A1414';c.font=(rw[0]=='tel'?'700 40px':rw[0]=='who'?'700 36px':'34px')+' "Source Sans 3"';
  var ls=lignes(c,rw[1],CW-210).slice(0,2);ls.forEach(function(l,i){c.fillText(l,X+165,y+(ls.length>1?14:40)+i*40)});y+=rh+(ls.length>1?20:0)});
 /* pied */
 c.textAlign='center';c.fillStyle='#fff';c.font='700 30px "Source Sans 3"';c.fillText('Dites que vous venez de la part de l\'Avenir Castanéen Rugby !',cx,H-82);
 c.globalAlpha=.75;c.font='24px "Source Sans 3"';c.fillText('Retrouvez tous nos partenaires dans l\'appli du club',cx,H-44);c.globalAlpha=1;
 return cv})}
var PSH=null;
function ouvrirPartage(p){PSH={p:p,f:null};$('#pshImg').removeAttribute('src');$('#pshare').classList.add('on');$('#pshI').disabled=true;
 carteP(p).then(function(cv){$('#pshImg').src=cv.toDataURL('image/png');cv.toBlob(function(b){if(PSH&&PSH.p===p){PSH.f=new File([b],'fiche-'+pslug(p)+'.png',{type:'image/png'});$('#pshI').disabled=false}},'image/png')})}
$('#pshX').onclick=function(){$('#pshare').classList.remove('on')};
$('#pshare').addEventListener('click',function(e){if(e.target.id=='pshare')this.classList.remove('on')});
$('#pshI').onclick=function(){if(!PSH||!PSH.f)return;var p=PSH.p,d={files:[PSH.f],title:p.n,text:pTexte(p)+'\n'+pLien(p)};
 if(navigator.canShare&&navigator.canShare({files:[PSH.f]}))navigator.share(d).catch(function(){});
 else{var a=document.createElement('a');a.href=$('#pshImg').src;a.download=PSH.f.name;document.body.appendChild(a);a.click();a.remove();toast('Fiche enregistrée','Envoyez-la depuis vos fichiers.')}};
$('#pshT').onclick=function(){if(!PSH)return;var p=PSH.p,t=pTexte(p);
 if(navigator.share)navigator.share({title:p.n,text:t,url:pLien(p)}).catch(function(){});
 else if(navigator.clipboard)navigator.clipboard.writeText(t+'\n'+pLien(p)).then(function(){toast('Fiche copiée','Collez-la dans votre message.')})};
/* Lien direct vers une fiche : /appli/#p-nom-du-partenaire */
(function(){var m=location.hash.match(/^#p-(.+)$/);if(!m)return;var p=PS.find(function(x){return pslug(x)==m[1]});if(p){go('partenaires');openP(p.i);var sp=$('#splash');if(sp)setTimeout(finSplash,600)}})();
function navTo(t,a){var q=encodeURIComponent(a);$('#navT').textContent=t;$('#navA').textContent=a;
 $('#nWaze').href='https://waze.com/ul?q='+q+'&navigate=yes';$('#nPlans').href='https://maps.apple.com/?daddr='+q;$('#nGmaps').href='https://www.google.com/maps/dir/?api=1&destination='+q;$('#navs').classList.add('on')}
$('#navX').onclick=function(){$('#navs').classList.remove('on')};$('#navs').onclick=function(e){if(e.target.id=='navs'||e.target.closest('.navl a'))$('#navs').classList.remove('on')};
$('#menuStade').onclick=function(){navTo('Stade du Lautard','Complexe sportif du Lautard, 31320 Castanet-Tolosan')};
/* Navigation */
function show(v){document.querySelectorAll('.view').forEach(function(x){x.classList.toggle('on',x.id=='v-'+v)})}
function go(v){show(v);if(/^#p-/.test(location.hash))history.replaceState(null,'',location.pathname);if(v=='partenaires')pq=pq;$('#main').scrollTop=0;document.querySelectorAll('#tabs button').forEach(function(b){b.classList.toggle('on',b.dataset.v==v)})}
$('#tabs').onclick=function(e){var b=e.target.closest('button');if(b)go(b.dataset.v)};
/* Message bref en haut de l'écran */
var pt;function toast(t,b,cb){$('#pushT').textContent=t;$('#pushB').textContent=b;var p=$('#push');p.classList.add('on');p.onclick=function(){p.classList.remove('on');cb&&cb()};clearTimeout(pt);pt=setTimeout(function(){p.classList.remove('on')},4500)}
function clock(){var d=new Date();$('#clock').textContent=d.getHours()+':'+String(d.getMinutes()).padStart(2,'0')}clock();setInterval(clock,30000);
document.documentElement.classList.add('spl');function finSplash(){$('#splash').classList.add('out');document.documentElement.classList.remove('spl')}
$('#splash').onclick=finSplash;
window.addEventListener('load',function(){setTimeout(finSplash,2600)});
function rendreFfr(){renderNext();renderMatchs();renderClass()}
rendreFfr();renderCats();renderFeed();renderP();
/* Données FFR du moment : à l'ouverture, puis au retour dans l'appli */
var luA=0;
function majFfr(){if(Date.now()-luA<5*60e3)return;luA=Date.now();
 fetch('/api/ffr').then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(d){lireFfr(d);rendreFfr()}).catch(function(){luA=0})}
majFfr();document.addEventListener('visibilitychange',function(){if(!document.hidden)majFfr()});
/* Notifications (démo) : service worker + abonnement Web Push */
(function(){var box=$('#notif'),txt=$('#notifTxt'),btn=$('#notifBtn');
 var ios=/iPhone|iPad|iPod/.test(navigator.userAgent),seul=window.matchMedia('(display-mode: standalone)').matches||navigator.standalone;
 function etat(t,ok){txt.textContent=t;box.classList.toggle('ok',!!ok)}
 if(!('serviceWorker' in navigator)||!('PushManager' in window)){etat(ios&&!seul?'Pour recevoir les notifications, ajoutez d\'abord l\'appli à l\'écran d\'accueil : Partager › Sur l\'écran d\'accueil, puis ouvrez-la depuis son icône.':'Ce navigateur ne reçoit pas les notifications.');btn.style.display='none';return}
 var reg=navigator.serviceWorker.register('/appli/sw.js',{scope:'/appli/'});
 function b64(s){s=s.replace(/-/g,'+').replace(/_/g,'/');s+='==='.slice((s.length+3)%4);var r=atob(s),a=new Uint8Array(r.length);for(var i=0;i<r.length;i++)a[i]=r.charCodeAt(i);return a}
 reg.then(function(r){return r.pushManager.getSubscription()}).then(function(s){if(s&&Notification.permission=='granted')etat('Notifications activées sur ce téléphone.',1)}).catch(function(){});
 btn.onclick=function(){btn.disabled=true;
  Notification.requestPermission().then(function(p){if(p!='granted')throw new Error('refus');return Promise.all([reg,fetch('/api/push/cle').then(function(r){return r.json()})])})
  .then(function(x){return x[0].pushManager.getSubscription().then(function(s){return s||x[0].pushManager.subscribe({userVisibleOnly:true,applicationServerKey:b64(x[1].cle)})})})
  .then(function(s){return fetch('/api/push/abonner',{method:'POST',headers:{'content-type':'application/json'},body:JSON.stringify({abonnement:s.toJSON()})})})
  .then(function(r){if(!r.ok)throw new Error('serveur');etat('Notifications activées sur ce téléphone.',1)})
  .catch(function(e){btn.disabled=false;etat(e.message=='refus'?'Notifications refusées. Autorisez-les dans les Réglages du téléphone, rubrique Notifications.':'Activation impossible pour le moment, réessayez.')})};
})();
/* Comportement d'appli : pas de zoom au pincement ni de menu au doigt long sur les images */
document.addEventListener('gesturestart',function(e){e.preventDefault()});
document.addEventListener('contextmenu',function(e){if(e.target.tagName=='IMG')e.preventDefault()});

/* Mesures d'affichage (aperçu de démo) : envoyées une fois au lancement de l'appli installée */
(function(){if(!/workers\.dev$/.test(location.hostname))return;var out=[],t0=Date.now(),pr=document.createElement('div');pr.style.cssText='position:fixed;left:0;width:1px;visibility:hidden;pointer-events:none;height:100vh;top:0';document.body.appendChild(pr);
 var sa=document.createElement('div');sa.style.cssText='position:fixed;visibility:hidden;padding-top:env(safe-area-inset-top);padding-bottom:env(safe-area-inset-bottom)';document.body.appendChild(sa);
 function m(){var n=document.getElementById('tabs').getBoundingClientRect(),ph=document.querySelector('.phone').getBoundingClientRect(),cs=getComputedStyle(sa);
  out.push({t:Date.now()-t0,ih:innerHeight,vv:window.visualViewport?Math.round(visualViewport.height):0,ch:document.documentElement.clientHeight,sh:screen.height,vh:pr.offsetHeight,
   sat:cs.paddingTop,sab:cs.paddingBottom,nav:[Math.round(n.top),Math.round(n.bottom)],phone:[Math.round(ph.top),Math.round(ph.bottom)],bh:document.body.offsetHeight})}
 [50,600,1500,3500].forEach(function(d){setTimeout(m,d)});
 setTimeout(function(){fetch('/api/push/diag',{method:'POST',headers:{'content-type':'application/json'},body:JSON.stringify({ua:navigator.userAgent,sa:!!navigator.standalone,dm:matchMedia('(display-mode: standalone)').matches?'standalone':matchMedia('(display-mode: fullscreen)').matches?'fullscreen':'browser',m:out})}).catch(function(){})},3800)})();
