<?php
/**
 * Résultats FFR : lecture automatique des pages publiques de Mon Club House.
 *
 * Toutes les heures (WP-Cron, ou une tâche cron Hostinger qui appelle wp-cron.php),
 * le thème lit la page « Calendrier & résultats » du club et la page « Classements »
 * de chaque compétition, puis enregistre une copie propre des données.
 * Si la FFR ne répond pas, le site continue d'afficher la dernière copie valide avec sa date.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const ACR_FFR_BASE = 'https://monclubhouse.ffr.fr';

/** Équipes suivies : clé => libellé affiché + nom exact de la compétition sur Mon Club House. */
function acr_ffr_teams() {
	return apply_filters( 'acr_ffr_teams', array(
		'federale-2'        => array( 'label' => 'Séniors Fédérale 2', 'competition' => 'Fédérale 2', 'famille' => '/^(F[ée]d[ée]rale [1-3]|Nationale( 2)?)$/iu' ),
		'federale-2b'       => array( 'label' => 'Séniors Fédérale 2B', 'competition' => 'Fédérale B - Championnat de France', 'famille' => '/F[ée]d[ée]rale B|R[ée]serve|Espoirs/iu' ),
		'juniors-nationaux' => array( 'label' => 'Juniors nationaux', 'competition' => 'National U18', 'famille' => '/^(Elite |Excellence |)National.*U1[89]|Crabos|Gaudermen|Alamercery|Balandrade/iu' ),
		'juniors-regionaux' => array( 'label' => 'Juniors U19 Ligue', 'competition' => 'Régional 2 U19', 'famille' => '/(R[ée]gional|Territorial|Ligue|Occitanie|Teulière).*U19|U19.*(R[ée]gional|Ligue)/iu' ),
		'cadets-nationaux'  => array( 'label' => 'Cadets nationaux', 'competition' => 'National U16', 'famille' => '/^(Elite |Excellence |)National.*U1[67]|Gaudermen|Alamercery/iu' ),
		'cadets-regionaux'  => array( 'label' => 'Cadets U16 Ligue', 'competition' => 'Régional 3 U16', 'famille' => '/(R[ée]gional|Territorial|Ligue|Occitanie|Teulière).*U1[67]|U1[67].*(R[ée]gional|Ligue)/iu' ),
	) );
}

/** Reconnaît les équipes du club (y compris l'entente de l'Académie). */
function acr_ffr_is_acr( $name ) {
	return (bool) preg_match( apply_filters( 'acr_ffr_acr_regex', '/CASTANEEN|CASTANET/i' ), (string) $name );
}

/* ---------- Lecture des données enregistrées ---------- */

function acr_ffr_data() {
	$d = get_option( 'acr_ffr_data' );
	if ( ! is_array( $d ) || empty( $d['equipes'] ) ) { $d = acr_ffr_snapshot(); }
	return $d;
}

function acr_ffr_team( $key = '' ) {
	$d   = acr_ffr_data();
	$key = $key ?: acr_opt( 'ffr_main', 'federale-2' );
	return $d['equipes'][ $key ] ?? null;
}

function acr_ffr_status() {
	return array(
		'ok'    => (int) get_option( 'acr_ffr_last_ok' ),
		'try'   => (int) get_option( 'acr_ffr_last_try' ),
		'error' => (string) get_option( 'acr_ffr_last_error' ),
	);
}

/** Données de départ (copie du 28 octobre 2026 livrée avec la maquette), au même format. */
function acr_ffr_snapshot() {
	$raw = json_decode( (string) file_get_contents( ACR_DIR . '/data/ffr-snapshot.json' ), true );
	$conv = function ( $m ) {
		return array(
			'id'          => (string) ( $m['url'] ?? md5( $m['date'] ) ),
			'date'        => $m['date'],
			'journee'     => $m['journee'] ?? '',
			'competition' => $m['competition'] ?? 'Fédérale 2',
			'domicile'    => ! empty( $m['domicile'] ),
			'locale'      => array( 'nom' => $m['locale']['nom'], 'logo' => $m['locale']['logo'] ?? '', 'acr' => ! empty( $m['locale']['acr'] ) ),
			'visiteuse'   => array( 'nom' => $m['visiteuse']['nom'], 'logo' => $m['visiteuse']['logo'] ?? '', 'acr' => ! empty( $m['visiteuse']['acr'] ) ),
			'score_l'     => $m['scoreLocale'],
			'score_v'     => $m['scoreVisiteuse'],
			'termine'     => null !== $m['scoreLocale'],
			'url'         => $m['url'] ?? '',
		);
	};
	$matchs = array_map( $conv, array_merge( $raw['resultats'] ?? array(), $raw['prochains'] ?? array() ) );
	usort( $matchs, function ( $a, $b ) { return strcmp( $a['date'], $b['date'] ); } );
	$cl = array_map( function ( $r ) {
		return array( 'position' => $r['position'], 'nom' => $r['nom'], 'logo' => $r['logo'] ?? '', 'acr' => ! empty( $r['acr'] ), 'pts' => $r['points'], 'j' => null, 'g' => null, 'n' => null, 'p' => null, 'diff' => null, 'bonus' => null );
	}, $raw['classement'] ?? array() );
	return array(
		'maj'     => strtotime( $raw['misAJour'] ?? 'now' ),
		'source'  => 'copie',
		'equipes' => array(
			'federale-2' => array( 'label' => 'Séniors Fédérale 2', 'competition' => 'Fédérale 2', 'matchs' => $matchs, 'classement' => $cl, 'classement_url' => $raw['source'] ?? '' ),
		),
	);
}

/* ---------- Lecture de Mon Club House ---------- */

/** Récupère le flux de données Next.js intégré à une page Mon Club House. */
function acr_ffr_flight( $html ) {
	// Quantificateurs possessifs : la page FFR dépasse 600 Ko, sans eux PCRE s'arrête (« JIT stack limit exhausted »).
	if ( ! preg_match_all( '/self\.__next_f\.push\(\[1,("(?:[^"\\\\]++|\\\\.)*+")\]\)/s', $html, $m ) ) { return ''; }
	$out = '';
	foreach ( $m[1] as $chunk ) {
		$s = json_decode( $chunk );
		if ( is_string( $s ) ) { $out .= $s; }
	}
	return $out;
}

/** Tous les objets JSON qui contiennent la clé $key (ex. "competitionEquipeLocaleId"). */
function acr_ffr_objects( $flight, $key ) {
	$objs = array();
	$pos  = -1;
	$len  = strlen( $flight );
	while ( false !== ( $pos = strpos( $flight, $key, $pos + 1 ) ) ) {
		// Remonte jusqu'à l'accolade ouvrante de l'objet qui contient la clé.
		$depth = 0;
		for ( $i = $pos; $i >= 0; $i-- ) {
			$c = $flight[ $i ];
			if ( '}' === $c ) { $depth++; } elseif ( '{' === $c ) { if ( 0 === $depth ) { break; } $depth--; }
		}
		if ( $i < 0 ) { continue; }
		// Avance jusqu'à l'accolade fermante correspondante, en ignorant le contenu des chaînes.
		$depth = 0; $in = false; $esc = false;
		for ( $j = $i; $j < $len; $j++ ) {
			$c = $flight[ $j ];
			if ( $in ) {
				if ( $esc ) { $esc = false; } elseif ( '\\' === $c ) { $esc = true; } elseif ( '"' === $c ) { $in = false; }
				continue;
			}
			if ( '"' === $c ) { $in = true; } elseif ( '{' === $c ) { $depth++; } elseif ( '}' === $c ) { $depth--; if ( 0 === $depth ) { break; } }
		}
		$o = json_decode( substr( $flight, $i, $j - $i + 1 ), true );
		if ( is_array( $o ) ) { $objs[] = $o; }
	}
	return $objs;
}

function acr_ffr_team_from( $t ) {
	$nom  = $t['nomEdito'] ?? $t['nom'] ?? '';
	// Logo officiel détouré (celui qu'affiche le site FFR), sinon l'écusson d'origine.
	$nobg = $t['structureId']['emblemeId']['image_without_background'] ?? ( $t['regroupementId']['emblemeId']['image_without_background'] ?? '' );
	$logo = $nobg ? ACR_FFR_ASSETS . $nobg : ( $t['structureId']['embleme'] ?? ( $t['regroupementId']['embleme'] ?? '' ) );
	// Nettoyage : numéros d'engagement en fin de nom, espaces multiples.
	$nom = preg_replace( array( '/\s+\(?\d{10,}rst\)?$/i', '/\s+/' ), array( '', ' ' ), trim( (string) $nom ) );
	return array( 'nom' => $nom, 'logo' => (string) $logo, 'acr' => acr_ffr_is_acr( $t['nom'] ?? $nom ) );
}

/** Transforme le contenu de la page calendrier en matchs normalisés, groupés par compétition. */
function acr_ffr_parse_calendar( $html ) {
	$flight = acr_ffr_flight( $html );
	$res    = array();
	foreach ( acr_ffr_objects( $flight, '"competitionEquipeLocaleId"' ) as $o ) {
		if ( empty( $o['dateEffective'] ) || empty( $o['competitionEquipeLocaleId'] ) || empty( $o['competitionEquipeVisiteuseId'] ) ) { continue; }
		$l   = acr_ffr_team_from( $o['competitionEquipeLocaleId'] );
		$v   = acr_ffr_team_from( $o['competitionEquipeVisiteuseId'] );
		if ( ! $l['acr'] && ! $v['acr'] ) { continue; }
		$sl  = $o['rencontreResultatLocaleId']['pointsDeMarque'] ?? $o['rencontreResultatLocaleFdmd'] ?? null;
		$sv  = $o['rencontreResultatVisiteuseId']['pointsDeMarque'] ?? $o['rencontreResultatVisiteuseFdmd'] ?? null;
		$fin = ( 'terminé' === ( $o['etatMixte'] ?? '' ) ) && null !== $sl && null !== $sv;
		$res[ (string) $o['id'] ] = array(
			'id'          => (string) $o['id'],
			'date'        => $o['dateEffective'],
			'journee'     => $o['competitionJourId']['nom'] ?? '',
			'competition' => $o['competitionId']['nom'] ?? '',
			'comp_id'     => $o['competitionId']['identifiant'] ?? '',
			'phase_id'    => $o['competitionPhaseId']['identifiant'] ?? '',
			'domicile'    => $l['acr'],
			'locale'      => $l,
			'visiteuse'   => $v,
			'score_l'     => $fin ? (int) $sl : null,
			'score_v'     => $fin ? (int) $sv : null,
			'termine'     => $fin,
			'etat'        => $o['rencontreEtatId']['nom'] ?? ( $o['etatMixte'] ?? '' ),
			'url'         => ! empty( $o['url_monclubhouse'] ) ? ACR_FFR_BASE . $o['url_monclubhouse'] : '',
		);
	}
	$by = array();
	foreach ( $res as $m ) { $by[ $m['competition'] ][] = $m; }
	foreach ( $by as &$list ) { usort( $list, function ( $a, $b ) { return strcmp( $a['date'], $b['date'] ); } ); }
	return $by;
}

/** Classement complet d'une poule. */
function acr_ffr_parse_ranking( $html ) {
	$rows = array();
	foreach ( acr_ffr_objects( acr_ffr_flight( $html ), '"classementId":{' ) as $o ) {
		if ( empty( $o['classementId'] ) || empty( $o['competitionEquipeId'] ) ) { continue; }
		$c  = $o['classementId'];
		$t  = acr_ffr_team_from( $o['competitionEquipeId'] );
		$id = (string) ( $o['competitionEquipeId']['id'] ?? $t['nom'] );
		$rows[ $id ] = array(
			'position' => (int) ( $o['position'] ?? 0 ),
			'nom'      => $t['nom'],
			'logo'     => $t['logo'],
			'acr'      => $t['acr'],
			'pts'      => $c['pointTerrain'] ?? null,
			'j'        => $c['joues'] ?? null,
			'g'        => $c['gagnes'] ?? null,
			'n'        => $c['nuls'] ?? null,
			'p'        => $c['perdus'] ?? null,
			'pm'       => $c['pointsDeMarqueAcquis'] ?? null,
			'pc'       => $c['pointsDeMarqueConcedes'] ?? null,
			'diff'     => $c['goalAverage'] ?? null,
			'bonus'    => ( isset( $c['bonusOffensif'] ) || isset( $c['bonusDefensif'] ) ) ? (int) ( $c['bonusOffensif'] ?? 0 ) + (int) ( $c['bonusDefensif'] ?? 0 ) : null,
		);
	}
	$rows = array_values( $rows );
	usort( $rows, function ( $a, $b ) { return $a['position'] <=> $b['position']; } );
	return $rows;
}

function acr_ffr_get( $url ) {
	$r = wp_remote_get( $url, array(
		'timeout'    => 25,
		'user-agent' => 'Mozilla/5.0 (compatible; SiteAvenirCastaneen/1.0; +' . home_url( '/' ) . ')',
		'headers'    => array( 'Accept' => 'text/html', 'Accept-Language' => 'fr-FR' ),
	) );
	if ( is_wp_error( $r ) ) { throw new Exception( 'connexion impossible : ' . $r->get_error_message() ); }
	$code = wp_remote_retrieve_response_code( $r );
	if ( 200 !== (int) $code ) { throw new Exception( 'réponse ' . $code . ' pour ' . $url ); }
	return wp_remote_retrieve_body( $r );
}

/**
 * Met à jour les données. Renvoie true si tout s'est bien passé.
 * $fetch permet de fournir les pages autrement (tests).
 */
function acr_ffr_refresh( $fetch = null ) {
	$fetch = $fetch ?: 'acr_ffr_get';
	$club  = acr_opt( 'ffr_club', 'avenir-castaneen' );
	update_option( 'acr_ffr_last_try', time(), false );
	try {
		$by = acr_ffr_parse_calendar( call_user_func( $fetch, ACR_FFR_BASE . '/clubs/' . rawurlencode( $club ) . '/calendrier-resultats' ) );
		if ( ! $by ) { throw new Exception( 'aucun match trouvé dans la page calendrier (la structure de Mon Club House a peut-être changé)' ); }
		$old     = get_option( 'acr_ffr_data' );
		$equipes = array();
		$claimed = array_flip( wp_list_pluck( acr_ffr_teams(), 'competition' ) );
		$perdues = array();
		foreach ( acr_ffr_teams() as $key => $t ) {
			// Compétitions de l'équipe : le nom prévu, plus toute compétition de la même catégorie
			// où joue l'ACR (après un brassage, une montée ou une descente, la FFR change le nom).
			$comps = array();
			foreach ( $by as $name => $list ) {
				if ( $name === $t['competition'] || ( ! isset( $claimed[ $name ] ) && ! empty( $t['famille'] ) && preg_match( $t['famille'], $name ) ) ) { $comps[] = $name; }
			}
			if ( ! $comps ) {
				// Équipe introuvable : on garde ses dernières données et on prévient.
				if ( ! empty( $old['equipes'][ $key ] ) ) {
					$equipes[ $key ] = $old['equipes'][ $key ];
					// On ne prévient que si l'équipe avait encore des matchs à jouer (pas en fin de saison).
					if ( in_array( false, wp_list_pluck( $old['equipes'][ $key ]['matchs'] ?? array(), 'termine' ), true ) ) { $perdues[] = $t['label']; }
				}
				continue;
			}
			$matchs = array();
			foreach ( $comps as $name ) { $matchs = array_merge( $matchs, $by[ $name ] ); }
			usort( $matchs, function ( $a, $b ) { return strcmp( $a['date'], $b['date'] ); } );
			// Phase en cours : celle du prochain match, sinon du dernier joué.
			$ref = null;
			foreach ( $matchs as $m ) { if ( ! $m['termine'] ) { $ref = $m; break; } }
			$ref = $ref ?: end( $matchs );
			// Classement : celui de la phase en cours. Une phase finale (élimination directe) n'en a pas :
			// on garde alors le classement final de la dernière phase de poule.
			$phases = array( $ref['comp_id'] . '/' . $ref['phase_id'] => $ref );
			foreach ( array_reverse( $matchs ) as $m ) {
				if ( $m['termine'] && $m['phase_id'] ) { $phases += array( $m['comp_id'] . '/' . $m['phase_id'] => $m ); }
			}
			$cl     = array();
			$curl   = '';
			$cl_ref = $ref;
			foreach ( array_slice( $phases, 0, 4, true ) as $path => $m ) {
				$u = ACR_FFR_BASE . '/clubs/' . rawurlencode( $club ) . '/competitions/' . $path . '/classements';
				try { $cl = acr_ffr_parse_ranking( call_user_func( $fetch, $u ) ); } catch ( Exception $e ) { $cl = array(); }
				if ( $cl ) { $curl = $u; $cl_ref = $m; break; }
			}
			if ( ! $cl ) { // FFR indisponible : on garde l'ancien classement.
				$cl     = $old['equipes'][ $key ]['classement'] ?? array();
				$curl   = $old['equipes'][ $key ]['classement_url'] ?? '';
				$cl_ref = null;
			}
			$fige = $cl_ref && ( $cl_ref['phase_id'] !== $ref['phase_id'] || $cl_ref['comp_id'] !== $ref['comp_id'] );
			$equipes[ $key ] = array(
				'label'             => $t['label'],
				'competition'       => $ref['competition'] ?: $t['competition'],
				'phase'             => acr_ffr_phase_label( $ref ),
				'matchs'            => $matchs,
				'classement'        => $cl,
				'classement_url'    => $curl,
				'classement_phase'  => $cl_ref ? acr_ffr_phase_label( $cl_ref ) : ( $old['equipes'][ $key ]['classement_phase'] ?? '' ),
				'classement_final'  => $fige ? true : ( null === $cl_ref ? ( $old['equipes'][ $key ]['classement_final'] ?? false ) : false ),
			);
		}
		acr_ffr_alert_perdues( $perdues );
		if ( ! $equipes ) { throw new Exception( 'aucune des équipes suivies n\'a été trouvée (vérifier les noms de compétitions)' ); }
		update_option( 'acr_ffr_data', array( 'maj' => time(), 'source' => 'monclubhouse', 'equipes' => $equipes ), false );
		update_option( 'acr_ffr_last_ok', time(), false );
		update_option( 'acr_ffr_last_error', '', false );
		acr_ffr_sync_logos( $equipes, $fetch );
		return true;
	} catch ( Exception $e ) {
		update_option( 'acr_ffr_last_error', wp_date( 'j/m H:i' ) . ' — ' . $e->getMessage(), false );
		acr_ffr_alert();
		return false;
	}
}

/**
 * Logos des clubs : copiés automatiquement sur le site (dossier uploads/acr-ffr).
 * Le serveur FFR n'affiche pas toujours ses images hors de monclubhouse : on ne dépend donc pas de lui.
 * Pour chaque nouveau club, on cherche sur la page du match la version détourée (sans fond),
 * sinon on garde l'écusson d'origine. Chaque logo est retéléchargé chaque jour, et un logo changé à la FFR (nouvel identifiant) est récupéré dès la synchro suivante.
 */
function acr_ffr_logo_id( $url ) {
	$url = (string) $url;
	return 0 === strpos( $url, ACR_FFR_ASSETS ) ? preg_replace( '/[^0-9a-f-]/i', '', substr( $url, strlen( ACR_FFR_ASSETS ), 36 ) ) : '';
}

function acr_ffr_download_logo( $asset_id, $name ) {
	$r = wp_remote_get( ACR_FFR_ASSETS . $asset_id, array( 'timeout' => 20, 'user-agent' => 'Mozilla/5.0 (compatible; SiteAvenirCastaneen/1.0)' ) );
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { return ''; }
	$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
	$ext  = array( 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg', 'image/gif' => 'gif' );
	$type = strtolower( trim( explode( ';', $type )[0] ) );
	$body = wp_remote_retrieve_body( $r );
	if ( ! isset( $ext[ $type ] ) || strlen( $body ) < 100 ) { return ''; }
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'acr-ffr';
	if ( ! wp_mkdir_p( $dir ) ) { return ''; }
	$file = $name . '.' . $ext[ $type ];
	if ( false === file_put_contents( $dir . '/' . $file, $body ) ) { return ''; }
	return $file;
}

function acr_ffr_sync_logos( $equipes, $fetch = 'acr_ffr_get', $max = 20 ) {
	$map  = get_option( 'acr_ffr_logos', array() );
	$todo = array(); // id d'origine => url d'un match où l'équipe apparaît
	foreach ( $equipes as $e ) {
		foreach ( $e['matchs'] as $m ) {
			foreach ( array( 'locale', 'visiteuse' ) as $side ) {
				$id = acr_ffr_logo_id( $m[ $side ]['logo'] ?? '' );
				if ( $id && empty( $todo[ $id ] ) ) { $todo[ $id ] = $m['url']; }
			}
		}
		foreach ( $e['classement'] as $r ) {
			$id = acr_ffr_logo_id( $r['logo'] ?? '' );
			if ( $id && ! isset( $todo[ $id ] ) ) { $todo[ $id ] = ''; }
		}
	}
	$done = 0;
	foreach ( $todo as $id => $match_url ) {
		if ( isset( $map[ $id ] ) && $map[ $id ]["ts"] > time() - DAY_IN_SECONDS ) { continue; }
		if ( $done++ >= $max ) { break; } // le reste au passage suivant
		$nobg = '';
		if ( $match_url ) {
			try {
				$f = str_replace( '\\"', '"', acr_ffr_flight( call_user_func( $fetch, $match_url ) ) );
				if ( preg_match( '#assets/' . preg_quote( $id, '#' ) . '".{0,300}?image_without_background":"([0-9a-f-]{36})"#s', $f, $mm ) ) { $nobg = $mm[1]; }
			} catch ( Exception $ex ) {} // page du match indisponible : on prend l'écusson d'origine
		}
		$file = ( $nobg ? acr_ffr_download_logo( $nobg, $id ) : '' ) ?: acr_ffr_download_logo( $id, $id );
		if ( $file ) {
			$map[ $id ] = array( 'file' => $file, 'ts' => time() );
		} elseif ( ! isset( $map[ $id ] ) ) {
			$map[ $id ] = array( 'file' => '', 'ts' => time() - DAY_IN_SECONDS + 3 * HOUR_IN_SECONDS ); // nouvel essai dans 3 h
		} else {
			$map[ $id ]['ts'] = time() - DAY_IN_SECONDS + 3 * HOUR_IN_SECONDS;
		}
	}
	update_option( 'acr_ffr_logos', $map, false );
}

/** Prévient par e-mail (une fois par jour au plus) si aucune mise à jour n'a réussi depuis 12 heures. */
function acr_ffr_alert() {
	$to = acr_opt( 'ffr_alert_email' );
	$ok = (int) get_option( 'acr_ffr_last_ok' );
	if ( ! $to || ( $ok && time() - $ok < 12 * HOUR_IN_SECONDS ) || get_transient( 'acr_ffr_alerted' ) ) { return; }
	set_transient( 'acr_ffr_alerted', 1, DAY_IN_SECONDS );
	wp_mail( $to, '[Site ACR] Les résultats FFR ne se mettent plus à jour',
		"Bonjour,\n\nLe site n'arrive plus à lire les résultats sur Mon Club House.\nDernière mise à jour réussie : " . ( $ok ? wp_date( 'j F Y à H:i', $ok ) : 'jamais' ) .
		"\nErreur : " . get_option( 'acr_ffr_last_error' ) . "\n\nLe site affiche les dernières données valides. Détails : " . admin_url( 'admin.php?page=acr-reglages' ) . "\n" );
}

/** Nom lisible d'une phase FFR (« qualification-50114 » → « Phase de qualification », « phase-finale-… » → « Phases finales »). */
function acr_ffr_phase_label( $m ) {
	$p = strtolower( preg_replace( '/-?\d+$/', '', (string) ( $m['phase_id'] ?? '' ) ) );
	if ( preg_match( '/final|barrage|elimin|play/', $p . ' ' . acr_norm( $m['journee'] ?? '' ) ) ) { return 'Phases finales'; }
	if ( '' === $p ) { return ''; }
	return 'Phase de ' . str_replace( '-', ' ', $p );
}

/** Prévient par e-mail (une fois par semaine et par équipe) si une équipe suivie n'est plus trouvée sur Mon Club House. */
function acr_ffr_alert_perdues( $labels ) {
	$to = acr_opt( 'ffr_alert_email' ) ?: get_option( 'admin_email' );
	$todo = array();
	foreach ( $labels as $l ) {
		if ( get_transient( 'acr_ffr_perdue_' . md5( $l ) ) ) { continue; }
		set_transient( 'acr_ffr_perdue_' . md5( $l ), 1, WEEK_IN_SECONDS );
		$todo[] = $l;
	}
	if ( ! $todo || ! $to ) { return; }
	wp_mail( $to, '[Site ACR] Équipe introuvable sur Mon Club House',
		"Bonjour,\n\nLe site ne trouve plus de matchs pour : " . implode( ', ', $todo ) . ".\n" .
		"C'est normal en fin de saison ou si l'équipe a été retirée. Le site garde ses dernières données affichées.\n" .
		"Si l'équipe joue toujours, la FFR a peut-être changé le nom de sa compétition : il suffit de répondre à ce message pour qu'on ajuste.\n\n" . home_url( '/' ) . "\n" );
}

/* ---------- Planification ---------- */

add_action( 'acr_ffr_refresh', 'acr_ffr_refresh' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'acr_ffr_refresh' ) ) { wp_schedule_event( time() + 60, 'hourly', 'acr_ffr_refresh' ); }
} );
add_action( 'switch_theme', function () { wp_clear_scheduled_hook( 'acr_ffr_refresh' ); } );

add_action( 'admin_post_acr_ffr_now', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Accès refusé.' ); }
	check_admin_referer( 'acr_ffr_now' );
	$ok  = acr_ffr_refresh();
	$msg = $ok ? 'Résultats FFR mis à jour.' : 'La mise à jour a échoué : ' . get_option( 'acr_ffr_last_error' ) . '. Les données précédentes restent affichées.';
	wp_safe_redirect( add_query_arg( 'acr_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=acr-reglages' ) ) );
	exit;
} );

/** Données au format JSON pour d'autres usages (ex. assistant IA) : /wp-json/acr/v1/ffr */
add_action( 'rest_api_init', function () {
	register_rest_route( 'acr/v1', '/ffr', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () { return acr_ffr_data(); },
	) );
} );
