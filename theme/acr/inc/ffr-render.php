<?php
/**
 * Affichage des données FFR : prochain match, carrousels, classement, calendrier.
 * Tout est rendu côté serveur (rapide, lisible par Google, fonctionne sans JavaScript).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'ACR_FFR_ASSETS' ) ) { define( 'ACR_FFR_ASSETS', 'https://api-web.monclubhouse.ffr.fr/assets/' ); }

/** Remplace un écusson FFR avec fond par sa version détourée (table data/ffr-logos.json). */
function acr_ffr_logo_nobg( $s ) {
	static $map = null;
	if ( null === $map ) {
		$map = json_decode( (string) @file_get_contents( ACR_DIR . '/data/ffr-logos.json' ), true ) ?: array();
	}
	$s = (string) $s;
	if ( 0 === strpos( $s, ACR_FFR_ASSETS ) ) {
		$id = substr( $s, strlen( ACR_FFR_ASSETS ) );
		// 1. Copie téléchargée automatiquement par la synchro FFR.
		$auto = get_option( 'acr_ffr_logos', array() );
		if ( ! empty( $auto[ $id ]['file'] ) ) {
			$up = wp_upload_dir();
			if ( file_exists( trailingslashit( $up['basedir'] ) . 'acr-ffr/' . $auto[ $id ]['file'] ) ) {
				return trailingslashit( $up['baseurl'] ) . 'acr-ffr/' . $auto[ $id ]['file'];
			}
		}
		// 2. Copie livrée avec le thème.
		if ( isset( $map[ $id ] ) ) { $id = $map[ $id ]; }
		
		if ( file_exists( ACR_DIR . '/assets/ffr/' . $id . '.webp' ) ) {
			return ACR_URI . '/assets/ffr/' . $id . '.webp';
		}
		return ACR_FFR_ASSETS . $id;
	}
	return $s;
}

/** Source d'un logo : adresse https ou image intégrée (copie de départ). */
function acr_logo_src( $s ) {
	$s = acr_ffr_logo_nobg( $s );
	return 0 === strpos( (string) $s, 'data:image/' ) ? esc_attr( $s ) : esc_url( $s );
}

/** Écusson d'une équipe (logo du club pour l'ACR). */
function acr_crest( $t, $cls = 'away', $dark = false ) {
	if ( ! empty( $t['acr'] ) ) {
		return '<span class="crest home"><img src="' . acr_img( 'logo-rouge.png' ) . '" alt="ACR"></span>';
	}
	if ( empty( $t['logo'] ) ) {
		return '<span class="crest ' . esc_attr( $cls ) . '">' . acr_icon( 'shield' ) . '</span>';
	}
	return '<span class="crest ' . esc_attr( $cls ) . ' has-logo"><img src="' . acr_logo_src( $t['logo'] ) . '" alt="' . esc_attr( $t['nom'] ) . '" loading="lazy"></span>';
}

/** Heure du match : la FFR donne l'heure de Paris, avec un « Z » trompeur en fin de date. */
function acr_ts( $m ) { return strtotime( substr( $m['date'], 0, 19 ) . ' Europe/Paris' ); }

/** Matchs à venir / joués d'une équipe. */
function acr_ffr_upcoming( $team ) {
	$now = time() - 2 * HOUR_IN_SECONDS;
	return array_values( array_filter( $team['matchs'] ?? array(), function ( $m ) use ( $now ) { return ! $m['termine'] && acr_ts( $m ) >= $now; } ) );
}
function acr_ffr_played( $team ) {
	// Les forfaits enregistrés à l'avance (date future) restent dans le calendrier mais pas dans « derniers résultats ».
	$now = time() + HOUR_IN_SECONDS;
	$pl  = array_values( array_filter( $team['matchs'] ?? array(), function ( $m ) use ( $now ) { return $m['termine'] && acr_ts( $m ) <= $now; } ) );
	usort( $pl, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } );
	return $pl;
}

/** Résultat vu de l'ACR. */
function acr_match_result( $m ) {
	$a = $m['domicile'] ? $m['score_l'] : $m['score_v'];
	$o = $m['domicile'] ? $m['score_v'] : $m['score_l'];
	return $a > $o ? 'Victoire' : ( $a < $o ? 'Défaite' : 'Nul' );
}

function acr_ffr_updated_text() {
	$d = acr_ffr_data();
	$t = (int) $d['maj'];
	return 'Données FFR mises à jour le ' . wp_date( 'j', $t ) . ' ' . mb_strtolower( acr_mois_long( $t ) ) . ' à ' . acr_heure( $t );
}

/** Carte « Prochain match » sous la une. */
function acr_render_next_card( $key = '' ) {
	$team = acr_ffr_team( $key );
	if ( ! $team ) { return; }
	$up = acr_ffr_upcoming( $team );
	$nx = $up[0] ?? null;
	if ( ! $nx ) { return; }
	$opp = $nx['domicile'] ? $nx['visiteuse'] : $nx['locale'];
	$ts  = acr_ts( $nx );
	?>
	<div class="next"><div class="wrap"><div class="next-card" data-kickoff="<?php echo esc_attr( gmdate( 'c', $ts ) ); ?>">
		<div class="vs"><?php echo acr_crest( array( 'acr' => true ), 'home' ); // phpcs:ignore ?><b>VS</b><?php echo acr_crest( $opp ); // phpcs:ignore ?></div>
		<div class="next-info">
			<small>Prochain match · <?php echo esc_html( $nx['competition'] . ( $nx['journee'] ? ' · ' . $nx['journee'] : '' ) ); ?></small>
			<strong><?php echo esc_html( acr_date_match( $ts ) ); ?></strong>
			<span><?php echo esc_html( ( $nx['domicile'] ? 'Contre ' : 'Chez ' ) . $opp['nom'] . ' · ' . ( $nx['domicile'] ? 'Domicile · Le Lautard' : 'Extérieur' ) ); ?></span>
		</div>
		<?php $left = max( 0, $ts - time() ); ?>
		<div class="count" aria-label="Compte à rebours avant le coup d'envoi">
			<span><b data-d><?php echo (int) floor( $left / DAY_IN_SECONDS ); ?></b><small>j</small></span><span><b data-h><?php echo (int) floor( $left % DAY_IN_SECONDS / HOUR_IN_SECONDS ); ?></b><small>h</small></span><span><b data-m><?php echo (int) floor( $left % HOUR_IN_SECONDS / MINUTE_IN_SECONDS ); ?></b><small>m</small></span>
		</div>
		<a href="<?php echo esc_url( $nx['url'] ?: acr_calendar_url() ); ?>"<?php echo $nx['url'] ? ' target="_blank" rel="noopener"' : ''; ?> class="btn">Infos match</a>
	</div></div></div>
	<?php
}

/** Une carte de match du carrousel. */
function acr_fixture_card( $m ) {
	$done = $m['termine'];
	$res  = $done ? acr_match_result( $m ) : '';
	$tag  = $m['url'] ? 'a' : 'article';
	$href = $m['url'] ? ' href="' . esc_url( $m['url'] ) . '" target="_blank" rel="noopener"' : '';
	$out  = '<' . $tag . ' class="fx' . ( $done ? ' res' : '' ) . '"' . $href . '>';
	$out .= '<small>' . esc_html( $m['journee'] ) . '</small>';
	$out .= '<strong>' . esc_html( $done ? $m['score_l'] . ' – ' . $m['score_v'] : acr_date_match( acr_ts( $m ) ) ) . '</strong>';
	$out .= '<div class="vs">' . acr_crest( $m['locale'] ) . '<b>VS</b>' . acr_crest( $m['visiteuse'] ) . '</div>';
	$out .= '<span class="teams">' . esc_html( $m['locale']['nom'] . ' – ' . $m['visiteuse']['nom'] ) . '</span>';
	if ( $done ) {
		$out .= '<span class="where' . ( 'Victoire' === $res ? ' dom' : '' ) . '">' . esc_html( $res ) . '</span>';
	} else {
		$out .= '<span class="where' . ( $m['domicile'] ? ' dom' : '' ) . '">' . ( $m['domicile'] ? 'Domicile' : 'Extérieur' ) . '</span>';
	}
	return $out . '</' . $tag . '>';
}

/** Carrousel de matchs. */
function acr_render_track( $id, $label, $matches, $empty ) {
	echo '<div class="track" id="' . esc_attr( $id ) . '" tabindex="0" aria-label="' . esc_attr( $label ) . '">';
	echo $matches ? implode( '', array_map( 'acr_fixture_card', $matches ) ) : '<p style="opacity:.8">' . esc_html( $empty ) . '</p>'; // phpcs:ignore
	echo '</div>';
	if ( count( $matches ) > 1 ) {
		echo '<div class="track-nav" data-for="' . esc_attr( $id ) . '"><button type="button" data-dir="-1" aria-label="Précédent">' . acr_icon( 'left' ) . '</button><button type="button" data-dir="1" aria-label="Suivant">' . acr_icon( 'arrow' ) . '</button></div>'; // phpcs:ignore
	}
}

/** Extrait de classement (6 lignes autour de l'ACR), sur fond sombre. */
function acr_render_table_excerpt( $cl ) {
	if ( ! $cl ) { echo '<p style="opacity:.8">Classement bientôt disponible.</p>'; return; }
	$i = 0;
	foreach ( $cl as $k => $r ) { if ( $r['acr'] ) { $i = $k; break; } }
	$s = max( 0, min( $i - 2, count( $cl ) - 6 ) );
	echo '<ol class="table">';
	foreach ( array_slice( $cl, $s, 6 ) as $r ) {
		$logo = $r['acr'] ? '<img src="' . acr_img( 'logo-blanc.png' ) . '" alt="">' : ( $r['logo'] ? '<img src="' . acr_logo_src( $r['logo'] ) . '" alt="" style="width:26px;height:26px;object-fit:contain" loading="lazy">' : '' );
		echo '<li class="row' . ( $r['acr'] ? ' me' : '' ) . '"><span class="pos">' . (int) $r['position'] . '</span><span class="tm"><i>' . $logo . '</i>' . esc_html( $r['nom'] ) . '</span><span class="pts">' . esc_html( $r['pts'] ) . ' pts</span></li>'; // phpcs:ignore
	}
	echo '</ol>';
}

/** Tableau de classement complet. */
function acr_render_rank( $cl ) {
	if ( ! $cl ) { echo '<p>Classement bientôt disponible.</p>'; return; }
	$full = null !== ( $cl[0]['j'] ?? null );
	echo '<div class="rank-wrap"><table class="rank' . ( $full ? ' full' : '' ) . '"><thead><tr><th>Rang</th><th>Équipe</th><th>Pts</th>';
	if ( $full ) { echo '<th title="Joués">J</th><th title="Gagnés">G</th><th title="Nuls">N</th><th title="Perdus">P</th><th class="opt" title="Points marqués">PM</th><th class="opt" title="Points encaissés">PE</th><th title="Différence">Diff.</th><th class="opt" title="Bonus">B</th>'; }
	echo '</tr></thead><tbody>';
	foreach ( $cl as $r ) {
		$logo = $r['acr'] ? '<img src="' . acr_img( 'logo-rouge.png' ) . '" alt="">' : ( $r['logo'] ? '<img src="' . acr_logo_src( $r['logo'] ) . '" alt="" loading="lazy">' : '' );
		echo '<tr' . ( $r['acr'] ? ' class="me"' : '' ) . '><td>' . (int) $r['position'] . '</td><td><span class="tm">' . $logo . esc_html( $r['nom'] ) . '</span></td><td><b>' . esc_html( $r['pts'] ) . '</b></td>'; // phpcs:ignore
		if ( $full ) {
			foreach ( array( 'j', 'g', 'n', 'p' ) as $c ) { echo '<td>' . esc_html( $r[ $c ] ) . '</td>'; }
			echo '<td class="opt">' . esc_html( $r['pm'] ?? '' ) . '</td><td class="opt">' . esc_html( $r['pc'] ?? '' ) . '</td>';
			$d = $r['diff'];
			echo '<td>' . esc_html( null === $d ? '' : ( $d > 0 ? '+' . $d : $d ) ) . '</td><td class="opt">' . esc_html( $r['bonus'] ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

/** Calendrier complet d'une équipe, groupé par mois. */
function acr_render_calendar( $matches ) {
	if ( ! $matches ) { echo '<p>Aucun match pour le moment.</p>'; return; }
	echo '<div class="cal">';
	$cur = '';
	foreach ( $matches as $m ) {
		$ts = acr_ts( $m );
		$mo = acr_mois_long( $ts ) . ' ' . wp_date( 'Y', $ts );
		if ( $mo !== $cur ) { echo '<div class="cal-month">' . esc_html( $mo ) . '</div>'; $cur = $mo; }
		$done = $m['termine'];
		echo '<div class="cal-row ' . ( $m['domicile'] ? 'acr-home' : 'acr-away' ) . '">';
		echo '<span class="d">' . esc_html( acr_jour_court( $ts ) . ' ' . wp_date( 'j', $ts ) . ' ' . acr_mois_court( $ts ) ) . '</span>';
		echo '<span class="h">' . esc_html( acr_heure( $ts ) ) . '</span><span class="j">' . esc_html( $m['journee'] ) . '</span>';
		echo '<span class="t1">' . esc_html( $m['locale']['nom'] ) . '</span>' . acr_crest( $m['locale'] ); // phpcs:ignore
		echo '<span class="sc' . ( $done ? '' : ' na' ) . '">' . esc_html( $done ? $m['score_l'] . '-' . $m['score_v'] : acr_heure( $ts ) ) . '</span>';
		echo acr_crest( $m['visiteuse'] ) . '<span class="t2">' . esc_html( $m['visiteuse']['nom'] ) . '</span>'; // phpcs:ignore
		echo $m['url'] ? '<a class="more" href="' . esc_url( $m['url'] ) . '" target="_blank" rel="noopener">' . ( $done ? 'Fiche du match' : 'Infos match' ) . '</a>' : '<span></span>';
		echo '</div>';
	}
	echo '</div>';
}

/** Onglets d'équipes pour les pages Calendrier / Classement. */
function acr_render_team_tabs( $current, $base_url ) {
	$d = acr_ffr_data();
	if ( count( $d['equipes'] ) < 2 ) { return; }
	// Onglets du même groupe que l'équipe affichée : séniors d'un côté, Académie de l'autre.
	$group = function ( $k ) { return in_array( $k, array( 'federale-2', 'federale-2b' ), true ) ? 'seniors' : 'academie'; };
	$tabs  = array_filter( $d['equipes'], function ( $k ) use ( $group, $current ) { return $group( $k ) === $group( $current ); }, ARRAY_FILTER_USE_KEY );
	if ( count( $tabs ) < 2 ) { return; }
	echo '<nav class="team-tabs" aria-label="Choisir une équipe">';
	foreach ( $tabs as $k => $t ) {
		echo '<a href="' . esc_url( add_query_arg( 'equipe', $k, $base_url ) ) . '"' . ( $k === $current ? ' aria-current="page" class="on"' : '' ) . '>' . esc_html( $t['label'] ) . '</a>';
	}
	echo '</nav>';
}

/** Équipe choisie : ?equipe=…, sinon réglage de la page, sinon l'équipe principale. */
function acr_current_ffr_key() {
	$d    = acr_ffr_data();
	$want = isset( $_GET['equipe'] ) ? sanitize_key( wp_unslash( $_GET['equipe'] ) ) : ''; // phpcs:ignore
	if ( $want && isset( $d['equipes'][ $want ] ) ) { return $want; }
	$page = is_page() ? get_post_meta( get_the_ID(), 'acr_ffr_team', true ) : '';
	if ( $page && isset( $d['equipes'][ $page ] ) ) { return $page; }
	$main = acr_opt( 'ffr_main', 'federale-2' );
	return isset( $d['equipes'][ $main ] ) ? $main : (string) array_key_first( $d['equipes'] );
}

/** Adresse de la page « Calendrier et résultats » / « Classement » du site. */
function acr_template_url( $tpl ) {
	$q = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => $tpl, 'orderby' => 'ID', 'order' => 'ASC' ) );
	return $q ? get_permalink( $q[0] ) : '';
}
function acr_calendar_url() { return acr_template_url( 'templates/calendrier.php' ) ?: 'https://monclubhouse.ffr.fr/clubs/' . acr_opt( 'ffr_club', 'avenir-castaneen' ) . '/calendrier-resultats'; }
function acr_ranking_url() { return acr_template_url( 'templates/classement.php' ) ?: ( acr_ffr_team()['classement_url'] ?? '' ); }
