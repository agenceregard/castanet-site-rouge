<?php
// Pré-calcule les réponses de l'assistant pour l'aperçu HTML (hors ligne) et exporte la base de connaissances.
$_SERVER['HTTP_HOST']='localhost:8088'; $_SERVER['REQUEST_URI']='/';
require __DIR__.'/wp/wp-load.php';
wp_set_current_user(0);
acr_kb_flush();
$teams=[''=>'','federale-2b'=>'2b','juniors-nationaux'=>'juniors nationaux','juniors-regionaux'=>'juniors regionaux','cadets-nationaux'=>'cadets nationaux','cadets-regionaux'=>'cadets regionaux'];
$keyed=[];
// Matchs, résultats, classements par équipe.
foreach(['match'=>'prochain match','resultat'=>'dernier resultat','classement'=>'classement'] as $t=>$ph) foreach($teams as $tk=>$tw) $keyed["ffr|$t|$tk"]=acr_answer_ffr($t,$tk?:acr_opt('ffr_main','federale-2'),(bool)$tk);
// Âge / année de naissance.
foreach(range(2005,2024) as $y) foreach(['enfant','fils','fille'] as $g) $keyed["age|$y|$g"]=acr_answer_age(acr_norm("mon $g ne en $y"));
// Contacts par sujet.
foreach(['','ecole de rugby','partenaires','benevole','inscription','communication'] as $c) $keyed["contact|$c"]=acr_answer_contact(acr_norm("contact $c"));
// Sujets (repli quand la base ne trouve rien).
foreach(['acces'=>'acces stade','boutique'=>'boutique','don'=>'faire un don','organigramme'=>'qui est le president','histoire'=>'histoire du club','partenaire'=>'devenir partenaire','benevole'=>'benevole','equipe'=>'equipe','inscription'=>'inscription','tarif'=>'tarif','horaire'=>'horaire entrainement','evenement'=>'prochains evenements','newsletter'=>'s inscrire a la newsletter','politesse'=>'bonjour','merci'=>'merci'] as $t=>$q) $keyed["topic|$t"]=acr_assistant_answer($q);
foreach(['officiel','institutionnel','majeur','premium'] as $n) $keyed["niveau|$n"]=acr_answer_partners(acr_norm("partenaires $n"));
// Organigramme, staffs, effectifs, catégories EDR.
foreach(['co president','vice president','president','tresorier','secretaire','communication','partenariat','sportif','arbitrage','benevole','buvette','evenement','administratif','materiel','ecole de rugby','academie','cel'] as $w){ $o=acr_answer_org(acr_norm("qui est responsable de $w")); if(!empty($o['_hits'])) $keyed["org|$w"]=$o; $o=acr_answer_org(acr_norm("qui est le $w")); if(!empty($o['_hits'])) $keyed["org|$w"]=$o; }
foreach(['federale 2'=>'f2','2b'=>'f2b','juniors nationaux'=>'jn','juniors regionaux'=>'jr','cadets nationaux'=>'cn','cadets regionaux'=>'cr'] as $tw=>$tk){ $keyed["staff|$tk"]=acr_assistant_answer("qui entraine la $tw"); $keyed["joueurs|$tk"]=acr_assistant_answer("qui sont les joueurs de la $tw"); }
foreach(['u6','u8','u10','u12','u14'] as $c){ $keyed["horaire|$c"]=acr_assistant_answer("horaires d entrainement des $c"); $keyed["tarif|$c"]=acr_assistant_answer("tarif $c"); $keyed["staff|$c"]=acr_assistant_answer("qui est l entraineur des $c"); }
$keyed["topic|inscription"]=acr_assistant_answer('comment se passe l inscription');
// Réponses exactes (questions de contrôle, suggestions, jeux de test).
$exact=[];
$qs=array_merge(array_values(acr_assistant_checks()),['Prochain match ?','Dernier résultat','Classement','Inscrire mon enfant',"Horaires d'entraînement",'Devenir partenaire','Contacter le club']);
foreach(['questions1.txt','questions2.txt'] as $f) if(file_exists(__DIR__.'/'.$f)) $qs=array_merge($qs,array_filter(array_map('trim',file(__DIR__.'/'.$f))));
foreach($qs as $q){ $exact[acr_norm($q)]=acr_assistant_answer($q); }
$kb=acr_kb();
$docs=array_map(fn($d)=>['s'=>$d['s'],'t'=>$d['t'],'u'=>$d['u'],'x'=>$d['x']],$kb['docs']);
$clean=function($a){ if(is_array($a)) foreach(['_score','_entity','_src','_hits'] as $k) unset($a[$k]); return $a; };
$keyed=array_map($clean,$keyed); $exact=array_map($clean,$exact);
$out=json_encode(['keyed'=>$keyed,'exact'=>$exact,'docs'=>$docs,'syn'=>acr_kb_syn(),'stop'=>array_keys(acr_kb_stop()),'opts'=>acr_assistant_opts()['token']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$out=preg_replace('#http://localhost:8088(/[^"]*)?#',"#$1",$out); $out=str_replace('"#"','"#/"',$out);
file_put_contents(__DIR__.'/botdb.json',$out); echo strlen($out)," octets, ",count($keyed)," réponses, ",count($exact)," exactes, ",count($docs)," passages\n";
