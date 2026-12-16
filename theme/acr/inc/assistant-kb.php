<?php
/**
 * Base de connaissances de l'assistant.
 *
 * Rassemble tout ce que le site sait : pages, actualités, partenaires (fiches), joueurs et staffs,
 * newsletters, coordonnées, données FFR (matchs, résultats, classements) et les informations utiles
 * reprises de l'ancien site. Reconstruite automatiquement dès qu'un contenu change.
 *
 * Deux usages :
 *  - acr_kb_text()   : tout le savoir en texte, envoyé à l'IA quand elle est activée ;
 *  - acr_kb_search() : recherche par pertinence (BM25) pour le moteur local.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Construction ---------- */

/** Texte brut d'un contenu HTML, en gardant les lignes de tableau et les listes lisibles. */
function acr_kb_plain( $html ) {
	$html = str_replace( array( '{{home}}', '{{don}}' ), array( home_url( '/' ), acr_url( 'don_url' ) ), (string) $html );
	$html = preg_replace( '#<(script|style)[^>]*>.*?</\1>#s', '', $html );
	$html = preg_replace( '#<p class="todo">.*?</p>#s', '', $html ); // consignes internes « À fournir par le club »
	$html = preg_replace( '#<a class="btn[^"]*"[^>]*>.*?</a>#s', '', $html ); // boutons
	$html = preg_replace( '#</t[dh]>\s*<t[dh](\s[^>]*)?>#', ' · ', $html );
	$html = preg_replace( '#</(span|b)>\s*<\1(\s[^>]*)?>#', ' · ', $html );
	$html = preg_replace( '#</b>\s*<span[^>]*>#', ' : ', $html ); // « 2009-2010 : Champion de France »
	$html = preg_replace( '#<small class="role">(.*?)</small>\s*<b>(.*?)</b>#s', "\n$1 : $2", $html );
	$html = preg_replace( '#<h[1-6][^>]*>(.*?)</h[1-6]>#s', "\n## $1\n", $html );
	$html = preg_replace( '#<li[^>]*>#', "\n- ", $html );
	$html = preg_replace( '#<(p|tr|div|br|dd|dt|table|ul|ol)(\s[^>]*)?/?>#', "\n", $html );
	$t    = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$t    = preg_replace( "/[ \t\x{00a0}]+/u", ' ', $t );
	$t    = preg_replace( '/^.*Une question sur .*\?\s*$/mu', '', $t );
	$t    = preg_replace( "/\n\s*\n+/", "\n", $t );
	return trim( $t );
}

/** Découpe un long texte en passages d'environ 900 caractères, sur les fins de ligne. */
function acr_kb_chunks( $text, $max = 900 ) {
	$out = array();
	$cur = '';
	foreach ( explode( "\n", $text ) as $l ) {
		if ( '' !== $cur && ( mb_strlen( $cur ) + mb_strlen( $l ) > $max || ( 0 === strpos( $l, '## ' ) && mb_strlen( $cur ) > 350 ) ) ) { $out[] = trim( $cur ); $cur = ''; }
		$cur .= $l . "\n";
	}
	if ( '' !== trim( $cur ) ) { $out[] = trim( $cur ); }
	return $out;
}

function acr_kb_add( &$docs, $src, $title, $url, $text ) {
	$text = trim( (string) $text );
	if ( '' === $text ) { return; }
	foreach ( acr_kb_chunks( $text ) as $i => $c ) {
		$docs[] = array( 's' => $src, 't' => $title . ( $i ? ' (suite)' : '' ), 'u' => $url, 'x' => $c );
	}
}

/** Toutes les sources, en passages. */
function acr_kb_build() {
	$docs = array();

	// Coordonnées et liens du club.
	$club = 'Nom : Avenir Castanéen Rugby (ACR), club de rugby de Castanet-Tolosan (Haute-Garonne), fondé le 7 juillet 1969.'
		. "\nAdresse du stade : " . acr_url( 'adresse' )
		. "\nE-mail : " . acr_url( 'contact_email' ) . ' · Téléphone : ' . acr_url( 'contact_tel' )
		. "\nPartenariats : " . acr_url( 'partenaires_email' ) . ' · Communication : ' . acr_url( 'communication_email' )
		. "\nBoutique en ligne : " . acr_url( 'boutique_url' ) . "\nFaire un don : " . acr_url( 'don_url' )
		. "\nInstagram : " . acr_url( 'instagram' ) . "\nFacebook : " . acr_url( 'facebook' ) . "\nYouTube : " . acr_url( 'youtube' );
	foreach ( array( 'contact_inscriptions' => 'Inscriptions et licences', 'contact_edr' => 'École de rugby', 'contact_sportif' => 'Équipes, matchs et Académie', 'contact_benevolat' => 'Bénévolat et événements' ) as $k => $l ) {
		if ( acr_opt( $k ) ) { $club .= "\nContact " . mb_strtolower( $l ) . ' : ' . acr_opt( $k ); }
	}
	acr_kb_add( $docs, 'club', 'Coordonnées du club', home_url( '/' ), $club );

	// Pages publiées (avec leurs contenus calculés : effectifs, staffs).
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$tpl  = get_page_template_slug( $p );
		$text = acr_kb_plain( $p->post_content );
		if ( in_array( $tpl, array( 'templates/effectif.php', 'templates/staff.php' ), true ) ) {
			$team = get_post_meta( $p->ID, 'acr_equipe', true );
			$type = 'templates/staff.php' === $tpl ? 'staff' : 'joueur';
			if ( $team ) {
				$rows = array();
				foreach ( acr_team_members( $team, $type ) as $m ) {
					$role   = get_post_meta( $m->ID, 'acr_role', true );
					$rows[] = '- ' . $m->post_title . ( $role ? ' : ' . $role : '' );
				}
				if ( ! $rows && '' === trim( $text ) ) { continue; } // liste vide : rien à apprendre
				$text .= $rows ? "\n" . ( 'staff' === $type ? 'Staff' : 'Joueurs' ) . " :\n" . implode( "\n", $rows ) : '';
			}
		}
		if ( 'templates/newsletter.php' === $tpl ) { $text .= "\nOn s'inscrit à la newsletter avec le formulaire de cette page (prénom et e-mail). Les anciens numéros de la newsletter « L'En-But » sont à lire sur la même page."; }
		acr_kb_add( $docs, 'page', html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), get_permalink( $p ), $text );
	}

	// Actualités.
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 80 ) ) as $p ) {
		$cats = wp_list_pluck( get_the_category( $p->ID ), 'name' );
		acr_kb_add( $docs, 'actualite', html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), get_permalink( $p ), 'Actualité publiée le ' . acr_date_fr( get_post_timestamp( $p ) ) . ( $cats ? ' (' . implode( ', ', $cats ) . ')' : '' ) . "\n" . acr_kb_plain( $p->post_content ) );
	}

	// Partenaires et leurs fiches.
	$niv   = acr_niveaux_partenaires();
	$by    = array();
	$plist = acr_template_url( 'templates/partenaires.php' ) ?: home_url( '/partenaires/' );
	foreach ( get_posts( array( 'post_type' => 'acr_partenaire', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $p ) {
		$n         = get_post_meta( $p->ID, 'acr_niveau', true ) ?: 'partenaire';
		$by[ $n ][] = $p->post_title;
		$f         = array();
		foreach ( acr_fiche_fields() as $k => $def ) {
			$v = trim( (string) get_post_meta( $p->ID, $k, true ) );
			if ( '' !== $v ) { $f[] = trim( preg_replace( '/\s*\(.*?\)/', '', $def[0] ) ) . ' : ' . $v; }
		}
		$url = get_post_meta( $p->ID, 'acr_url', true );
		acr_kb_add( $docs, 'partenaire', 'Partenaire : ' . $p->post_title, $url ?: $plist, 'Partenaire du club : ' . $p->post_title . ' (' . ( $niv[ $n ] ?? $n ) . ')' . ( $f ? "\n" . implode( "\n", $f ) : '' ) . ( $url ? "\nSite : " . $url : '' ) );
	}
	if ( $by ) {
		$t = '';
		foreach ( $niv as $k => $l ) { if ( ! empty( $by[ $k ] ) ) { $t .= $l . ' (' . count( $by[ $k ] ) . ') : ' . implode( ', ', $by[ $k ] ) . "\n"; } }
		acr_kb_add( $docs, 'partenaire', 'Liste des partenaires du club', $plist, $t );
	}

	// Newsletters.
	foreach ( get_posts( array( 'post_type' => 'acr_newsletter', 'post_status' => 'publish', 'numberposts' => 24 ) ) as $p ) {
		$pdf  = (int) get_post_meta( $p->ID, 'acr_nl_pdf', true );
		$mois = get_post_meta( $p->ID, 'acr_nl_mois', true );
		$txt  = (string) get_post_meta( $p->ID, 'acr_nl_texte', true );
		acr_kb_add( $docs, 'newsletter', 'Newsletter ' . $p->post_title . ( $mois ? ' (' . $mois . ')' : '' ), $pdf ? wp_get_attachment_url( $pdf ) : '', $txt ?: 'Numéro publié, à lire en PDF sur la page Newsletter.' );
	}

	// Ancien site : informations non reprises ailleurs.
	$old = json_decode( (string) @file_get_contents( ACR_DIR . '/data/ancien-site.json' ), true ); // phpcs:ignore
	foreach ( (array) $old as $o ) { acr_kb_add( $docs, 'archives', $o['t'], $o['u'] ?: '', $o['x'] ); }

	return $docs;
}

/** Données FFR en texte (changent chaque heure : à part du reste). */
function acr_kb_ffr_text() {
	$d   = acr_ffr_data();
	$out = acr_ffr_updated_text() . ".\n";
	foreach ( acr_ffr_teams() as $key => $def ) {
		$t = $d['equipes'][ $key ] ?? null;
		if ( ! $t ) { continue; }
		$out .= "\n### " . $t['label'] . ' · ' . ( $t['competition'] ?? $def['competition'] ) . "\n";
		$pl = acr_ffr_played( $t );
		$up = acr_ffr_upcoming( $t );
		if ( $pl ) {
			$out .= "Résultats (du plus récent au plus ancien) :\n";
			foreach ( $pl as $m ) { $out .= '- ' . wp_date( 'D j M Y', acr_ts( $m ) ) . ( $m['journee'] ? ' (' . $m['journee'] . ')' : '' ) . ' : ' . $m['locale']['nom'] . ' ' . $m['score_l'] . ' – ' . $m['score_v'] . ' ' . $m['visiteuse']['nom'] . ' → ' . acr_match_result( $m ) . ' ACR, ' . ( $m['domicile'] ? 'à domicile' : 'à l\'extérieur' ) . "\n"; }
		}
		if ( $up ) {
			$out .= "Matchs à venir :\n";
			foreach ( $up as $m ) { $out .= '- ' . acr_date_match( acr_ts( $m ) ) . ( $m['journee'] ? ' (' . $m['journee'] . ')' : '' ) . ' : ' . $m['locale']['nom'] . ' – ' . $m['visiteuse']['nom'] . ', ' . ( $m['domicile'] ? 'à domicile (Lautard)' : 'à l\'extérieur' ) . "\n"; }
		}
		if ( ! empty( $t['classement'] ) ) {
			$out .= "Classement :\n";
			foreach ( $t['classement'] as $r ) { $out .= $r['position'] . '. ' . $r['nom'] . ' · ' . $r['pts'] . ' pts' . ( null !== $r['j'] ? ' · ' . $r['j'] . ' J, ' . $r['g'] . ' G, ' . $r['n'] . ' N, ' . $r['p'] . ' P' . ( null !== $r['diff'] ? ', diff ' . $r['diff'] : '' ) : '' ) . "\n"; }
		}
	}
	return $out;
}

/** Base complète (mise en cache jusqu'au prochain changement de contenu). */
function acr_kb() {
	$kb = get_transient( 'acr_kb' );
	if ( is_array( $kb ) && ( $kb['v'] ?? 0 ) === 3 ) { return $kb; }
	$docs = acr_kb_build();
	$kb   = array( 'v' => 3, 'docs' => $docs, 'idx' => acr_kb_index( $docs ), 'date' => time() );
	set_transient( 'acr_kb', $kb, DAY_IN_SECONDS );
	return $kb;
}
function acr_kb_flush() { delete_transient( 'acr_kb' ); }
add_action( 'save_post', 'acr_kb_flush' );
add_action( 'deleted_post', 'acr_kb_flush' );
add_action( 'updated_option', function ( $o ) { if ( 0 === strpos( $o, 'acr_settings' ) || 'acr_options' === $o ) { acr_kb_flush(); } } );

/** Tout le savoir en texte (hors FFR), pour l'IA. */
function acr_kb_text() {
	$out = '';
	foreach ( acr_kb()['docs'] as $i => $d ) {
		$out .= "\n[" . ( $i + 1 ) . '] ' . $d['t'] . ' (' . $d['s'] . ( $d['u'] ? ' · ' . $d['u'] : '' ) . ")\n" . $d['x'] . "\n";
	}
	return $out;
}

/* ---------- Recherche locale (BM25) ---------- */

function acr_kb_stop() {
	static $s = null;
	if ( null === $s ) {
		$s = array_flip( explode( ' ', 'le la les l un une des du de d et ou a au aux en dans sur pour par avec sans ce cet cette ces se sa son ses leur leurs mon ma mes ton ta tes notre nos votre vos il elle ils elles on nous vous je tu me te y que qui quoi quel quelle quels quelles est sont etre ete fait faire peut peux puis pas ne plus tres bien aussi comme si mais donc car c s qu n j m t est ce ca cela svp merci bonjour salut acr club castaneen avenir rugby' ) );
	}
	return $s;
}

/** Racine grossière d'un mot français (pluriels, féminins, conjugaisons courantes). */
function acr_kb_stem( $w ) {
	if ( preg_match( '/^u\d+$|^\d+$/', $w ) ) { return $w; }
	foreach ( array( 'ements', 'ement', 'ations', 'ation', 'euses', 'euse', 'eurs', 'eur', 'ives', 'ive', 'ees', 'ee', 'es', 'er', 'ez', 'e', 's', 'x' ) as $suf ) {
		if ( strlen( $w ) - strlen( $suf ) >= 4 && substr( $w, -strlen( $suf ) ) === $suf ) { return substr( $w, 0, -strlen( $suf ) ); }
	}
	return $w;
}

/** Synonymes : les mots des visiteurs vers les mots du site. */
function acr_kb_syn() {
	return array(
		'prix' => 'tarif cotisation', 'cout' => 'tarif cotisation', 'combien' => 'tarif cotisation', 'payer' => 'cotisation tarif',
		'entrainement' => 'planning horaire seance', 'horaire' => 'planning entrainement', 'heure' => 'horaire planning',
		'inscrire' => 'inscription licence', 'licence' => 'inscription', 'enfant' => 'ecole jeune', 'fils' => 'enfant ecole', 'fille' => 'enfant ecole filles',
		'stade' => 'lautard complexe', 'terrain' => 'lautard stade', 'adresse' => 'lautard complexe', 'parking' => 'lautard',
		'coach' => 'entraineur staff', 'entraineur' => 'staff', 'president' => 'bureau organigramme', 'tresorier' => 'bureau', 'secretaire' => 'bureau',
		'sponsor' => 'partenaire', 'mecene' => 'mecenat partenaire', 'maillot' => 'boutique', 'acheter' => 'boutique',
		'benevolat' => 'benevole', 'aider' => 'benevole', 'newsletter' => 'en but', 'journal' => 'newsletter',
		'senior' => 'federale', 'equipe1' => 'federale', 'reserve' => 'federale 2b', 'junior' => 'u18 u19 academie', 'cadet' => 'u16 academie',
		'babyrugby' => 'baby', 'debutant' => 'decouverte essai', 'essayer' => 'essai decouverte', 'filles' => 'feminine fille',
		'fonde' => 'cree creation 1969 juillet', 'fondation' => 'cree creation', 'creation' => 'cree', 'naissance' => 'cree', 'age' => 'nes ans',
		'abonnement' => 'abonnement supporter', 'supporter' => 'abonnement', 'billet' => 'abonnement entree', 'entree' => 'abonnement',
		'palmares' => 'champion titre finale', 'titre' => 'champion palmares', 'champion' => 'palmares titre',
		'valeur' => 'valeurs respect solidarite', 'certificat' => 'licence medical piece', 'medical' => 'certificat licence',
		'photo' => 'photos galerie', 'video' => 'youtube videos', 'emploi' => 'offres emploi', 'job' => 'emploi',
		'lycee' => 'lycee scolaire etudes', 'ecole' => 'ecole', 'buvette' => 'buvette', 'communication' => 'communication',
		'licencie' => 'adherent licencies', 'adherent' => 'licencie', 'educateur' => 'educatrice encadrement', 'arbitre' => 'arbitrage',
		'fete' => 'evenement soiree', 'soiree' => 'evenement', 'loto' => 'evenement', 'tournoi' => 'autan evenement',
	);
}

/** Mots de la question avec leur poids (synonymes à 0,4). */
function acr_kb_qweights( $s ) {
	$w = array();
	foreach ( acr_kb_tokens( $s ) as $t ) { $w[ $t ] = ( $w[ $t ] ?? 0 ) + 1; }
	foreach ( acr_kb_tokens( $s, true ) as $t ) { if ( ! isset( $w[ $t ] ) ) { $w[ $t ] = 0.4; } }
	return $w;
}

function acr_kb_tokens( $s, $expand = false ) {
	$stop = acr_kb_stop();
	$syn  = $expand ? acr_kb_syn() : array();
	$out  = array();
	foreach ( explode( ' ', acr_norm( $s ) ) as $w ) {
		if ( '' === $w || isset( $stop[ $w ] ) || ( strlen( $w ) < 3 && ! preg_match( '/^u\d+$|^\d+$/', $w ) ) ) { continue; }
		$out[] = acr_kb_stem( $w );
		if ( isset( $syn[ $w ] ) ) { foreach ( explode( ' ', $syn[ $w ] ) as $x ) { $out[] = acr_kb_stem( $x ); } }
	}
	return $out;
}

function acr_kb_index( $docs ) {
	$df = array();
	$tf = array();
	$len = array();
	foreach ( $docs as $i => $d ) {
		$toks      = acr_kb_tokens( $d['t'] . ' ' . $d['t'] . ' ' . $d['x'] ); // le titre compte double
		$len[ $i ] = count( $toks );
		$c         = array_count_values( $toks );
		$tf[ $i ]  = $c;
		foreach ( $c as $w => $n ) { $df[ $w ] = ( $df[ $w ] ?? 0 ) + 1; }
	}
	return array( 'df' => $df, 'tf' => $tf, 'len' => $len, 'avg' => $len ? array_sum( $len ) / count( $len ) : 1 );
}

/** Passages les plus pertinents pour une question. */
function acr_kb_search( $q, $k = 5 ) {
	$kb  = acr_kb();
	$idx = $kb['idx'];
	$N   = count( $kb['docs'] );
	$qt  = acr_kb_qweights( $q );
	$sc  = array();
	foreach ( $idx['tf'] as $i => $tf ) {
		$s = 0;
		foreach ( $qt as $w => $qn ) {
			if ( empty( $tf[ $w ] ) ) { continue; }
			$idf = log( 1 + ( $N - $idx['df'][ $w ] + 0.5 ) / ( $idx['df'][ $w ] + 0.5 ) );
			$s  += $qn * $idf * ( $tf[ $w ] * 2.2 ) / ( $tf[ $w ] + 1.2 * ( 0.25 + 0.75 * $idx['len'][ $i ] / $idx['avg'] ) );
		}
		if ( $s > 0 && preg_match_all( '/^## (.+)$/m', $kb['docs'][ $i ]['x'] . "\n## " . $kb['docs'][ $i ]['t'], $hm ) ) {
			$qq = array_unique( acr_kb_tokens( $q ) );
			foreach ( $hm[1] as $h ) {
				$ht = array_flip( acr_kb_tokens( $h ) );
				$n  = 0;
				foreach ( $qq as $w ) { if ( isset( $ht[ $w ] ) ) { $n++; } }
				if ( $n >= 2 || ( 1 === count( $qq ) && $n ) ) { $s += 3 * $n; break; }
			}
		}
		if ( $s > 0 ) {
			$tt = array_unique( acr_kb_tokens( preg_replace( '/\s*\(suite\)$/', '', $kb['docs'][ $i ]['t'] ) ) );
			if ( $tt && count( $tt ) <= 3 && ! array_diff( $tt, array_keys( array_filter( $qt, function ( $v ) { return $v >= 1; } ) ) ) ) { $s += 4; } // le titre du passage est exactement le sujet demandé
			$sc[ $i ] = $s;
		}
	}
	arsort( $sc );
	$out = array();
	foreach ( array_slice( $sc, 0, $k, true ) as $i => $s ) { $out[] = $kb['docs'][ $i ] + array( 'score' => $s ); }
	return $out;
}

/** Les phrases d'un passage qui répondent le mieux. */
function acr_kb_best_sentences( $doc, $q, $max = 3 ) {
	$qt    = array_flip( acr_kb_tokens( $q, true ) );
	$lines = preg_split( "/\n|(?<=[.!?])\s+(?=\p{Lu})/u", $doc['x'] );
	$head  = array();
	$sc    = array();
	foreach ( $lines as $i => $l ) {
		$head[ $i ] = 0 === strpos( trim( $l ), '## ' );
		$l          = trim( preg_replace( '/^(##|-)\s*/', '', $l ) );
		$lines[ $i ] = $l;
		if ( mb_strlen( $l ) < 12 ) { continue; }
		$s = 0;
		foreach ( array_unique( acr_kb_tokens( $l ) ) as $w ) { if ( isset( $qt[ $w ] ) ) { $s++; } }
		if ( preg_match( '/combien|tarif|prix|cout/', acr_norm( $q ) ) && preg_match( '/€/u', $l ) ) { $s += 1.5; }
		if ( preg_match( '/quand|date|heure|horaire/', acr_norm( $q ) ) && preg_match( '/\d{1,2} ?h|\b\d{1,2} (janv|fevr|mars|avr|mai|juin|juil|aout|sept|oct|nov|dec)|\b(19|20)\d\d\b/u', acr_norm( $l ) ) ) { $s += 1.5; }
		if ( $s ) { $sc[ $i ] = $s - $i * 0.001; }
	}
	arsort( $sc );
	$keep = array();
	foreach ( array_keys( $sc ) as $i ) {
		if ( count( $keep ) >= $max ) { break; }
		if ( $head[ $i ] ) { // un intertitre seul ne répond pas : on prend aussi le paragraphe qui suit.
			$keep[] = $i;
			for ( $j = $i + 1; $j < count( $lines ) && count( $keep ) < $max + 1; $j++ ) { if ( mb_strlen( $lines[ $j ] ) >= 12 ) { $keep[] = $j; if ( ! $head[ $j ] ) { break; } } }
			continue;
		}
		$keep[] = $i;
	}
	$keep = array_values( array_unique( $keep ) );
	sort( $keep );
	return array_map( function ( $i ) use ( $lines ) { return $lines[ $i ]; }, $keep );
}

/** Réponse du moteur local tirée de la base (quand aucun sujet précis n'est reconnu). */
function acr_kb_answer( $q ) {
	$all  = acr_kb_search( $q, 30 );
	$hits = array_slice( $all, 0, 4 );
	if ( ! $hits || $hits[0]['score'] < 1.8 ) { return null; }
	$best   = $hits[0];
	$entity = false;
	foreach ( $all as $h ) { // un nom propre cité (partenaire, personne, événement) l'emporte, même un peu plus bas dans la liste.
		$near = $h['score'] >= $hits[0]['score'] * 0.6;
		if ( $h['score'] >= $hits[0]['score'] * 0.2 && acr_kb_entity_hit( $h, $q, ! $near ) ) { $best = $h; $entity = true; break; }
	}
	// « Qui est… / que fait… / c'est quoi… » sur un sujet précis : on présente le passage depuis le début.
	if ( $entity && ( preg_match( '/\b(qui est|qui sont|que fait|c est quoi|c est qui|qui c est|qu est ce|presente|parle moi|infos? sur|connais|en savoir plus|dis m en plus)\b/', acr_norm( $q ) ) || count( acr_kb_tokens( $q ) ) <= 2 ) ) {
		$ph = array_slice( array_values( array_filter( array_map( function ( $l ) { return trim( preg_replace( '/^(##|-)\s*/', '', $l ) ); }, explode( "\n", $best['x'] ) ), function ( $l ) { return mb_strlen( $l ) >= 12; } ) ), 0, 4 );
	} else {
		$ph = acr_kb_best_sentences( $best, $q, 3 );
	}
	if ( ! $ph ) { return null; }
	$ph    = array_map( function ( $l ) { return preg_match( '/[.!?…:]$/u', $l ) ? $l : $l . '.'; }, $ph );
	$links = array();
	foreach ( array_merge( array( $best ), $hits ) as $h ) {
		if ( $h['u'] && $h['score'] >= $best['score'] * 0.6 && count( $links ) < 2 && ! in_array( $h['u'], wp_list_pluck( $links, 'url' ), true ) ) {
			$links[] = acr_a( preg_replace( '/ \(suite\)$/', '', $h['t'] ), $h['u'], 0 !== strpos( $h['u'], home_url() ) );
		}
	}
	return array( 'ok' => true, 'sujet' => 'recherche', 'texte' => implode( ' ', $ph ), 'liens' => $links, '_score' => $best['score'], '_entity' => $entity, '_src' => $best['s'] );
}

/** La question cite-t-elle le sujet précis du passage (nom d'un partenaire, d'une personne, d'un événement) ? */
function acr_kb_entity_hit( $doc, $q, $strict = false ) {
	if ( in_array( $doc['s'], array( 'page', 'club' ), true ) ) { return false; } // titres de pages trop génériques
	$name = preg_replace( '/^(Partenaire|Newsletter)\s*:?\s*|\s*\((suite|[^)]*)\)$/u', '', $doc['t'] );
	$nt   = array_unique( acr_kb_tokens( $name ) );
	if ( ! $nt || count( $nt ) > 5 ) { return false; }
	$qt   = array_flip( acr_kb_tokens( $q ) );
	$hit  = 0;
	$long = false;
	foreach ( $nt as $w ) { if ( isset( $qt[ $w ] ) ) { $hit++; if ( strlen( $w ) >= 5 ) { $long = true; } } }
	$generic = array_flip( array( 'club', 'rugby', 'ecol', 'partenair', 'federal', 'equip', 'match', 'staff', 'effectif', 'saison', 'newslett', 'tournoi', 'organigramm', 'actualit', 'castanet', 'tolosan', 'toulous', 'labeg', 'saint', 'oren', 'groupe', 'agenc', 'garag', 'societ', 'busines', 'sport', 'national', 'franc', 'travail', 'conseil', 'departemental', 'region', 'mairi', 'vill' ) );
	$eff     = 0;
	foreach ( $nt as $w ) {
		if ( isset( $generic[ $w ] ) ) { if ( isset( $qt[ $w ] ) ) { $hit--; } continue; }
		$eff++;
	}
	return $long && $hit >= 1 && $hit >= ( $strict ? max( 1, $eff ) : ceil( max( 1, $eff ) / 2 ) );
}
