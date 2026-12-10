<?php
// Pré-calcule les réponses de l'assistant pour l'aperçu HTML (hors ligne).
$_SERVER['HTTP_HOST']='localhost:8088'; $_SERVER['REQUEST_URI']='/';
require __DIR__.'/wp/wp-load.php';
wp_set_current_user(0);
$topic=['match'=>'prochain match','resultat'=>'dernier resultat','classement'=>'classement','tarif'=>'tarif','horaire'=>'horaire entrainement','inscription'=>'inscription','partenaire'=>'devenir partenaire','benevole'=>'benevole','boutique'=>'boutique','don'=>'faire un don','acces'=>'acces stade','histoire'=>'histoire du club','organigramme'=>'qui est le president','equipe'=>'equipe','contact'=>'contact','evenement'=>'prochains evenements'];
$teams=[''=>'','federale-2b'=>'2b','juniors-nationaux'=>'juniors nationaux','juniors-regionaux'=>'juniors regionaux','cadets-nationaux'=>'cadets nationaux','cadets-regionaux'=>'cadets regionaux'];
$cats=['','u6','u8','u10','u12','u14'];
$keyed=[];
foreach($topic as $t=>$ph){ foreach($teams as $tk=>$tw){ foreach($cats as $c){ foreach([0,1] as $k){
  if($tk && $c) continue; if($c && !$k) continue; if($tk && $k) continue;
  $q=trim($ph.' '.$tw.' '.$c.($k&&!$c?' enfant':''));
  $keyed["$t|$tk|$c|$k"]=acr_assistant_answer($q);
}}}}
$exact=[];
$qs=array_merge(array_values(acr_assistant_checks()),['Prochain match ?','Dernier résultat','Classement','Inscrire mon enfant',"Horaires d'entraînement",'Devenir partenaire','Contacter le club','Qui est le trésorier ?','Qui est le secrétaire ?','Où acheter un maillot ?','Comment devenir bénévole ?','Qui entraîne les séniors ?','Quand a été créé le club ?','Prochain match de la 2B ?','Résultat des cadets ?','Classement des juniors ?']);
foreach($qs as $q){ $exact[acr_norm($q)]=acr_assistant_answer($q); }
$out=json_encode(['keyed'=>$keyed,'exact'=>$exact,'opts'=>acr_assistant_opts()['token']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$out=preg_replace('#http://localhost:8088(/[^"]*)?#',"#$1",$out); $out=str_replace('"#"','"#/"',$out);
file_put_contents(__DIR__.'/botdb.json',$out); echo strlen($out)," octets, ",count($keyed)," réponses\n";
