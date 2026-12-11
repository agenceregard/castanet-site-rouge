/* Aperçu hors ligne : l'assistant cherche dans la même base de connaissances que le site (pages, actualités, partenaires, newsletters, ancien site, FFR). */
(function(){
var DB=__BOTDB__;
function norm(s){return (s||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();}
var STOP={};DB.stop.forEach(function(w){STOP[w]=1;});
var SUF=['ements','ement','ations','ation','euses','euse','eurs','eur','ives','ive','ees','ee','es','er','ez','e','s','x'];
function stem(w){if(/^u\d+$|^\d+$/.test(w))return w;for(var i=0;i<SUF.length;i++){var s=SUF[i];if(w.length-s.length>=4&&w.slice(-s.length)===s)return w.slice(0,-s.length);}return w;}
function toks(s,exp){var out=[];norm(s).split(' ').forEach(function(w){if(!w||STOP[w]||(w.length<3&&!/^u\d+$|^\d+$/.test(w)))return;out.push(stem(w));if(exp&&DB.syn[w])DB.syn[w].split(' ').forEach(function(x){out.push(stem(x));});});return out;}
function uniq(a){var o=[],h={};a.forEach(function(x){if(!h[x]){h[x]=1;o.push(x);}});return o;}
function qweights(s){var w={};toks(s).forEach(function(t){w[t]=(w[t]||0)+1;});toks(s,true).forEach(function(t){if(!(t in w))w[t]=0.4;});return w;}
var D=DB.docs,N=D.length,DF={},TF=[],LEN=[],AVG=0;
D.forEach(function(d,i){var t=toks(d.t+' '+d.t+' '+d.x),c={};t.forEach(function(w){c[w]=(c[w]||0)+1;});TF[i]=c;LEN[i]=t.length;AVG+=t.length;for(var w in c)DF[w]=(DF[w]||0)+1;});AVG=AVG/N||1;
function search(q,k){var qt=qweights(q),qq=uniq(toks(q)),strong=Object.keys(qt).filter(function(w){return qt[w]>=1;}),sc=[];
 D.forEach(function(d,i){var s=0,tf=TF[i];for(var w in qt){if(!tf[w])continue;var idf=Math.log(1+(N-DF[w]+0.5)/(DF[w]+0.5));s+=qt[w]*idf*(tf[w]*2.2)/(tf[w]+1.2*(0.25+0.75*LEN[i]/AVG));}
  if(s>0){var hs=(d.x+'\n## '+d.t).split('\n').filter(function(l){return l.indexOf('## ')===0;}).map(function(l){return l.slice(3);});
   for(var j=0;j<hs.length;j++){var ht={};toks(hs[j]).forEach(function(w){ht[w]=1;});var n=0;qq.forEach(function(w){if(ht[w])n++;});if(n>=2||(qq.length===1&&n)){s+=3*n;break;}}
   var tt=uniq(toks(d.t.replace(/\s*\(suite\)$/,'')));if(tt.length&&tt.length<=3&&tt.every(function(w){return strong.indexOf(w)>=0;}))s+=4;
   sc.push({i:i,s:s});}});
 sc.sort(function(a,b){return b.s-a.s;});return sc.slice(0,k).map(function(o){var d=D[o.i];return {s:d.s,t:d.t,u:d.u,x:d.x,score:o.s};});}
function best(doc,q,max){var qt={};toks(q,true).forEach(function(w){qt[w]=1;});var nq=norm(q);
 var lines=doc.x.split(/\n|(?<=[.!?])\s+(?=\p{Lu})/u),head=[],sc=[];
 lines.forEach(function(l,i){head[i]=l.trim().indexOf('## ')===0;l=l.replace(/^\s*(##|-)\s*/,'').trim();lines[i]=l;if(l.length<12)return;var s=0;
  uniq(toks(l)).forEach(function(w){if(qt[w])s++;});
  if(/combien|tarif|prix|cout/.test(nq)&&/€/.test(l))s+=1.5;
  if(/quand|date|heure|horaire/.test(nq)&&/\d{1,2} ?h|\b\d{1,2} (janv|fevr|mars|avr|mai|juin|juil|aout|sept|oct|nov|dec)|\b(19|20)\d\d\b/.test(norm(l)))s+=1.5;
  if(s)sc.push({i:i,s:s-i*0.001});});
 sc.sort(function(a,b){return b.s-a.s;});var keep=[];
 for(var n=0;n<sc.length&&keep.length<max;n++){var i=sc[n].i;keep.push(i);if(head[i]){for(var j=i+1;j<lines.length&&keep.length<max+1;j++){if(lines[j].length>=12){keep.push(j);if(!head[j])break;}}}}
 keep=uniq(keep).sort(function(a,b){return a-b;});return keep.map(function(i){return lines[i];});}
var GEN={};'club rugby ecol partenair federal equip match staff effectif saison newslett tournoi organigramm actualit castanet tolosan toulous labeg saint oren groupe agenc garag societ busines sport national franc travail conseil departemental region mairi vill'.split(' ').forEach(function(w){GEN[w]=1;});
function entity(doc,q,strict){if(doc.s==='page'||doc.s==='club')return false;var name=doc.t.replace(/^(Partenaire|Newsletter)\s*:?\s*|\s*\((suite|[^)]*)\)$/g,'');var nt=uniq(toks(name));if(!nt.length||nt.length>5)return false;
 var qt={};toks(q).forEach(function(w){qt[w]=1;});var hit=0,long=false,eff=0;nt.forEach(function(w){if(qt[w]){hit++;if(w.length>=5)long=true;}});
 nt.forEach(function(w){if(GEN[w]){if(qt[w])hit--;return;}eff++;});return long&&hit>=1&&hit>=(strict?Math.max(1,eff):Math.ceil(Math.max(1,eff)/2));}
function kb(q){var all=search(q,30),h=all.slice(0,4);if(!h.length||h[0].score<1.8)return null;var b=h[0],ent=false;
 for(var i=0;i<all.length;i++){if(all[i].score>=h[0].score*0.2&&entity(all[i],q,all[i].score<h[0].score*0.6)){b=all[i];ent=true;break;}}
 var ph=ent&&(/\b(qui est|qui sont|que fait|c est quoi|c est qui|qui c est|qu est ce|presente|parle moi|infos? sur|connais|en savoir plus|dis m en plus)\b/.test(norm(q))||toks(q).length<=2)?b.x.split('\n').map(function(l){return l.replace(/^\s*(##|-)\s*/,'').trim();}).filter(function(l){return l.length>=12;}).slice(0,4):best(b,q,3);
 if(!ph.length)return null;ph=ph.map(function(l){return /[.!?…:]$/.test(l)?l:l+'.';});
 var links=[];[b].concat(h).forEach(function(x){if(x.u&&x.score>=b.score*0.6&&links.length<2&&!links.some(function(l){return l.url===x.u;}))links.push({label:x.t.replace(/ \(suite\)$/,''),url:x.u,ext:x.u.charAt(0)!=='#'});});
 return {ok:true,sujet:'recherche',texte:ph.join(' '),liens:links,_e:ent,_s:b.s};}
function ffr(nq){if(/photo|video|billet|abonnement|buvette|repas|benevole|partenaire/.test(nq))return '';
 if(/\b(classement|classes?|rang|position|leader|en tete|combien de points|premier de la poule)\b/.test(nq))return 'classement';
 if(/\b(resultats?|scores?|gagne|perdu|victoire|defaite|dernier match|derniers matchs|match d hier)\b/.test(nq))return 'resultat';
 if(/prochains? match|prochaine rencontre|\bquand (joue|jouent|est le match|a lieu le match)|\bcalendrier\b|\badversaire|\bjouen?t? (quand|ou|contre|ce|dimanche|samedi|le|a domicile)|\bmatchs? (de|du|des|ce|cette|dimanche|samedi|a domicile)|a quelle heure (joue|commence|le match)|coup d envoi|on joue contre|joue t on|ce week end/.test(nq))return 'match';return '';}
function team(nq){var nat=nq.indexOf('nation')>=0,reg=nq.indexOf('region')>=0;
 if(/\b(2b|federale b|reserve|equipe b|b)\b/.test(nq)&&nq.indexOf('u1')<0)return 'federale-2b';
 if(/junior|u18|u19/.test(nq))return reg&&!nat?'juniors-regionaux':'juniors-nationaux';
 if(/cadet|u16/.test(nq))return reg&&!nat?'cadets-regionaux':'cadets-nationaux';return '';}
function age(nq){if(!/enfant|fils|fille|ne en|nee en|nes en|categorie|ans\b|petit|gamin|garcon/.test(nq))return null;var y=0,m;
 if((m=nq.match(/\b(20[012]\d)\b/)))y=+m[1];else if((m=nq.match(/\b([2-9]|1[0-9]) ans\b/)))y=2026-(+m[1]);
 if(!y||y<2005||y>2024)return null;var g=/\bfille\b/.test(nq)?'fille':/\bfils\b/.test(nq)?'fils':'enfant';return DB.keyed['age|'+y+'|'+g];}
var T={evenement:['evenement','soiree','fete','tournoi','actualite','agenda','loto','repas'],tarif:['tarif','prix','cout','combien','cotisation','licence coute'],horaire:['horaire','heure','entrainement','entraine','planning','seance'],inscription:['inscri','licence','adhe','rejoindre','essai','essayer','debuter','commencer','recrut','mon fils','ma fille','mon enfant','enfant'],partenaire:['partenaire','sponsor','mecen','partenariat','entreprise'],benevole:['benevole','volontaire','aider le club'],boutique:['boutique','maillot','acheter','helloasso','tenue'],don:['don ','faire un don','soutenir','defiscal'],acces:['acces','venir','stade','lautard','parking','ou se trouve','situe','itineraire'],histoire:['histoire','creation','fonde','cree','1969','palmares','valeurs'],organigramme:['president','tresorier','secretaire','bureau','dirigeant','organigramme'],equipe:['equipe','effectif','joueur','staff','entraineur','coach','senior','junior','cadet','ecole de rugby','edr','academie'],newsletter:['newsletter']};
function topic(nq){var b='',top=0,h=' '+nq+' ';for(var t in T){var s=0;T[t].forEach(function(w){if(h.indexOf(' '+w)>=0)s+=w.trim().length;});if(s>top){top=s;b=t;}}return b;}
function contactKey(nq){return /ecole|edr|enfant/.test(nq)?'ecole de rugby':/partenai|sponsor|mecen/.test(nq)?'partenaires':/benevol/.test(nq)?'benevole':/inscri|licence/.test(nq)?'inscription':/communication|presse|newsletter/.test(nq)?'communication':'';}
function clean(a){if(!a)return a;var o={ok:a.ok,sujet:a.sujet,texte:a.texte,liens:a.liens||[]};return o;}
function answer(q){var nq=norm(q);if(DB.exact[nq])return DB.exact[nq];
 if(/^(bonjour|bonsoir|salut|hello|coucou)/.test(nq)&&nq.split(' ').length<=3)return DB.keyed['topic|politesse'];
 if(/^(merci|ok|super|top)/.test(nq)&&nq.split(' ').length<=3)return DB.keyed['topic|merci'];
 var k=kb(q),e=k&&k._e,f=ffr(nq),a=age(nq);
 if(a&&!e)return a;
 if(f&&!(e&&k._s!=='partenaire')){var tm=team(nq);return DB.keyed['ffr|'+f+'|'+tm]||DB.keyed['ffr|'+f+'|'];}
 if(e)return clean(k);
 var lv=nq.match(/\b(officiel|institutionnel|majeur|premium)s?\b/);if(lv&&/partenaire/.test(nq))return DB.keyed['niveau|'+lv[1]];
 if(/\b(contact|contacter|joindre|e ?mail|mail|telephone|numero|appeler|ecrire)\b/.test(nq))return DB.keyed['contact|'+contactKey(nq)];
 var t=topic(nq),cm=nq.match(/\bu ?(6|8|10|12|14)\b/),c=cm?'u'+cm[1]:'';
 var tk={'federale-2b':'f2b','juniors-nationaux':'jn','juniors-regionaux':'jr','cadets-nationaux':'cn','cadets-regionaux':'cr'}[team(nq)]||(/federale|senior|equipe 1|equipe premiere/.test(nq)?'f2':'');
 if(/\bqui\b|responsable|s occupe/.test(nq)){var ow=['co president','vice president','president','tresorier','secretaire','communication','partenariat','arbitrage','buvette','administratif','materiel'];for(var oi=0;oi<ow.length;oi++)if(nq.indexOf(ow[oi])>=0&&DB.keyed['org|'+ow[oi]])return DB.keyed['org|'+ow[oi]];}
 if(c&&/\bqui\b|entraineur|educateur|coach|staff/.test(nq)&&DB.keyed['staff|'+c])return DB.keyed['staff|'+c];
 if(c&&/horaire|heure|entrain|seance|planning|quand/.test(nq))return DB.keyed['horaire|'+c];
 if(c&&/tarif|prix|cout|combien|cotisation/.test(nq))return DB.keyed['tarif|'+c];
 if(tk&&/entraine|coach|staff|manager/.test(nq))return DB.keyed['staff|'+tk];
 if(tk&&/joueur|effectif|groupe/.test(nq))return DB.keyed['joueurs|'+tk];
 if(t==='inscription'&&!/\b(19|20)\d\d\b|\bans\b/.test(nq)&&/comment|inscri/.test(nq))return DB.keyed['topic|inscription'];
 if(['acces','boutique','don','organigramme'].indexOf(t)>=0||(t==='partenaire'&&/devenir|sponsor|partenariat|formule/.test(nq))||(t==='newsletter'&&/inscri|recevoir|abonner/.test(nq)))return DB.keyed['topic|'+t];
 if(k)return clean(k);
 if(t&&DB.keyed['topic|'+t])return DB.keyed['topic|'+t];
 return {ok:false,texte:"Je n'ai pas trouvé de réponse à cette question. Essayez avec d'autres mots (matchs, inscriptions, horaires, tarifs, partenaires…) ou écrivez au club.",liens:[{label:'Nous écrire',url:'#/nous-rejoindre/'}]};}
window.__acrAnswer=answer;
var f0=window.fetch;window.fetch=function(u,o){var C=window.ACR_ASSISTANT;if(C&&u===C.url){var q='';try{q=JSON.parse(o.body).q}catch(e){}var a=answer(q);return new Promise(function(r){setTimeout(function(){r({json:function(){return Promise.resolve(a)}})},350)});}return f0.apply(this,arguments);};
})();
