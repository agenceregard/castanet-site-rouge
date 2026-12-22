<?php
/**
 * Assistant du club : petite bulle de questions/réponses.
 *
 * Il répond uniquement à partir de ce qui est publié sur le site (pages, actualités,
 * partenaires, réglages de contact) et des données FFR enregistrées par le thème.
 * Aucun service extérieur, aucune clé à fournir. Quand l'information n'existe pas encore,
 * il oriente vers le contact prévu pour le sujet.
 *
 * Trois modes (Réglages ACR > Assistant) :
 *  - « off »     : désactivé ;
 *  - « apercu »  : visible seulement pour les personnes connectées et les détenteurs du lien d'aperçu ;
 *  - « public »  : visible par tous les visiteurs.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Réglages ---------- */

function acr_assistant_opts() {
	$o = get_option( 'acr_assistant', array() );
	$o = wp_parse_args( is_array( $o ) ? $o : array(), array( 'mode' => 'apercu', 'token' => '', 'accueil' => 'Bonjour ! Je réponds aux questions sur le club : inscriptions, horaires, équipes, matchs, résultats, partenaires, contacts…' ) );
	if ( ! $o['token'] ) {
		$o['token'] = wp_generate_password( 16, false );
		update_option( 'acr_assistant', $o, false );
	}
	return $o;
}

/** Le visiteur actuel peut-il utiliser l'assistant ? */
function acr_assistant_allowed() {
	$o = acr_assistant_opts();
	if ( 'public' === $o['mode'] ) { return true; }
	if ( 'apercu' !== $o['mode'] ) { return false; }
	if ( current_user_can( 'edit_posts' ) ) { return true; }
	return isset( $_COOKIE['acr_apercu'] ) && hash_equals( $o['token'], (string) $_COOKIE['acr_apercu'] ); // phpcs:ignore
}

function acr_assistant_preview_url() {
	return add_query_arg( 'apercu-assistant', acr_assistant_opts()['token'], home_url( '/' ) );
}

/** Lien d'aperçu : dépose un cookie pour 30 jours (testeurs du club sans compte). */
add_action( 'init', function () {
	if ( empty( $_GET['apercu-assistant'] ) ) { return; } // phpcs:ignore
	$o = acr_assistant_opts();
	$t = sanitize_text_field( wp_unslash( $_GET['apercu-assistant'] ) ); // phpcs:ignore
	if ( 'off' !== $o['mode'] && hash_equals( $o['token'], $t ) ) {
		setcookie( 'acr_apercu', $t, array( 'expires' => time() + 30 * DAY_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$_COOKIE['acr_apercu'] = $t;
	}
} );

/* ---------- Bulle sur le site ---------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! acr_assistant_allowed() ) { return; }
	wp_enqueue_style( 'acr-assistant', ACR_URI . '/assets/css/assistant.css', array(), ACR_VERSION );
	wp_enqueue_script( 'acr-assistant', ACR_URI . '/assets/js/assistant.js', array(), ACR_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$o = acr_assistant_opts();
	wp_localize_script( 'acr-assistant', 'ACR_ASSISTANT', array(
		'url'         => esc_url_raw( rest_url( 'acr/v1/assistant' ) ),
		'nonce'       => wp_create_nonce( 'wp_rest' ),
		'accueil'     => $o['accueil'],
		'apercu'      => 'public' !== $o['mode'],
		'suggestions' => array( 'Prochain match ?', 'Dernier résultat', 'Classement', 'Inscrire mon enfant', 'Horaires d\'entraînement', 'Devenir partenaire', 'Contacter le club' ),
	) );
} );

add_action( 'wp_footer', function () {
	if ( ! acr_assistant_allowed() ) { return; }
	?>
	<div class="acr-bot" data-acr-bot>
		<button type="button" class="acr-bot-btn" aria-expanded="false" aria-controls="acr-bot-panel">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16a2 2 0 012 2v10a2 2 0 01-2 2H9l-5 4v-4a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
			<span class="acr-bot-label">Une question ?</span>
		</button>
		<section class="acr-bot-panel" id="acr-bot-panel" role="dialog" aria-modal="false" aria-labelledby="acr-bot-title" hidden>
			<header>
				<img src="<?php echo acr_img( 'logo-blanc.png' ); // phpcs:ignore ?>" alt="" width="36" height="36">
				<div><h2 id="acr-bot-title">Assistant du club</h2><small>Réponses rédigées par une IA à partir du site et de la FFR. Vérifiez les infos importantes.</small></div>
				<button type="button" class="acr-bot-close" aria-label="Fermer l'assistant">×</button>
			</header>
			<div class="acr-bot-log" aria-live="polite"></div>
			<div class="acr-bot-chips"></div>
			<form class="acr-bot-form">
				<label for="acr-bot-q" class="screen-reader-text">Votre question</label>
				<input id="acr-bot-q" name="q" type="text" maxlength="300" autocomplete="off" placeholder="Posez votre question…" required>
				<button type="submit" aria-label="Envoyer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20l18-8L3 4v6l12 2-12 2z"/></svg></button>
			</form>
		</section>
	</div>
	<?php
}, 20 );

/* ---------- Point d'accès ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'acr/v1', '/assistant', array(
		'methods'             => 'POST',
		'permission_callback' => 'acr_assistant_allowed',
		'args'                => array( 'q' => array( 'type' => 'string', 'required' => true ), 'h' => array( 'type' => 'array', 'required' => false ) ),
		'callback'            => function ( WP_REST_Request $r ) {
			$q = trim( wp_strip_all_tags( (string) $r->get_param( 'q' ) ) );
			$q = mb_substr( $q, 0, 300 );
			if ( '' === $q ) { return new WP_Error( 'vide', 'Question vide.', array( 'status' => 400 ) ); }
			// Limite simple : 40 questions / 10 minutes par visiteur.
			$k = 'acr_bot_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt() ); // phpcs:ignore
			$n = (int) get_transient( $k );
			if ( $n > 40 && ! current_user_can( 'edit_posts' ) ) { return new WP_Error( 'trop', 'Trop de questions, réessayez dans quelques minutes.', array( 'status' => 429 ) ); }
			set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
			$h = $r->get_param( 'h' );
			$a = acr_ia_answer( $q, is_array( $h ) ? $h : array() ) ?: acr_assistant_answer( $q );
			acr_assistant_log( $q, $a );
			if ( ! current_user_can( 'edit_posts' ) && 'public' === acr_assistant_opts()['mode'] ) { unset( $a['manque'] ); }
			return $a;
		},
	) );
} );

/** Journal anonyme des dernières questions (sans adresse IP), pour améliorer les réponses. */
function acr_assistant_log( $q, $a ) {
	$log = get_option( 'acr_assistant_log', array() );
	array_unshift( $log, array( 't' => time(), 'q' => $q, 'sujet' => $a['sujet'], 'ok' => $a['ok'], 'manque' => $a['manque'] ?? '' ) );
	update_option( 'acr_assistant_log', array_slice( $log, 0, 150 ), false );
}

/* ---------- Compréhension de la question ---------- */

function acr_norm( $s ) {
	$s = mb_strtolower( remove_accents( wp_strip_all_tags( (string) $s ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
}

function acr_assistant_topics() {
	return array(
		'evenement'   => array( 'evenement', 'soiree', 'fete', 'tournoi', 'actualite', 'nouvelle', 'agenda', 'loto', 'repas', 'breve', 'quoi de neuf' ),
		'classement'  => array( 'classement', 'classe', 'rang', 'position', 'place', 'poule', 'leader', 'premier du' ),
		'resultat'    => array( 'resultat', 'score', 'gagne', 'perdu', 'victoire', 'defaite', 'dernier match', 'match d hier', 'ce week end' ),
		'match'       => array( 'prochain', 'match', 'rencontre', 'calendrier', 'adversaire', 'joue', 'jouent', 'coup d envoi', 'domicile', 'deplacement' ),
		'tarif'       => array( 'tarif', 'prix', 'cout', 'combien', 'cotisation', 'payer', 'paiement', 'pass sport', 'licence coute' ),
		'horaire'     => array( 'horaire', 'heure', 'entrainement', 'entraine', 'planning', 'seance', 'quel jour', 'quels jours' ),
		'inscription' => array( 'inscri', 'licence', 'adhe', 'rejoindre', 'essai', 'essayer', 'debuter', 'commencer', 'recrut', 'jouer au rugby', 'mon fils', 'ma fille', 'mon enfant', 'enfant' ),
		'partenaire'  => array( 'partenaire', 'sponsor', 'mecen', 'partenariat', 'entreprise', 'offre' ),
		'benevole'    => array( 'benevole', 'volontaire', 'aider le club', 'donner du temps' ),
		'boutique'    => array( 'boutique', 'maillot', 'acheter', 'produit', 'helloasso', 'tenue' ),
		'don'         => array( 'don ', 'faire un don', 'soutenir', 'defiscal' ),
		'acces'       => array( 'acces', 'venir', 'stade', 'lautard', 'parking', 'ou se trouve', 'situe', 'itineraire', 'adresse du' ),
		'histoire'    => array( 'histoire', 'creation', 'fonde', 'cree', '1969', 'palmares', 'titre', 'valeurs' ),
		'organigramme'=> array( 'president', 'tresorier', 'secretaire', 'bureau', 'dirigeant', 'organigramme', 'conseil d administration', 'responsable' ),
		'equipe'      => array( 'equipe', 'effectif', 'joueur', 'staff', 'entraineur', 'coach', 'categorie', 'senior', 'junior', 'cadet', 'ecole de rugby', 'edr', 'cel', 'academie', 'u6', 'u8', 'u10', 'u12', 'u14' ),
		'contact'     => array( 'contact', 'mail', 'telephone', 'tel', 'joindre', 'appeler', 'ecrire', 'numero' ),
	);
}

function acr_assistant_topic( $nq ) {
	$best = '';
	$top  = 0;
	$h    = ' ' . $nq . ' ';
	foreach ( acr_assistant_topics() as $t => $words ) {
		$s = 0;
		foreach ( $words as $w ) { if ( false !== strpos( $h, ' ' . $w ) ) { $s += strlen( trim( $w ) ); } }
		if ( $s > $top ) { $top = $s; $best = $t; }
	}
	return $best;
}

/** Équipe FFR citée dans la question. */
function acr_assistant_team( $nq ) {
	$nat = false !== strpos( $nq, 'nation' );
	$reg = false !== strpos( $nq, 'region' );
	if ( preg_match( '/\b(2b|federale b|reserve|equipe b|b)\b/', $nq ) && false === strpos( $nq, 'u1' ) ) { return 'federale-2b'; }
	if ( preg_match( '/junior|u18|u19/', $nq ) ) { return $reg && ! $nat ? 'juniors-regionaux' : 'juniors-nationaux'; }
	if ( preg_match( '/cadet|u16/', $nq ) ) { return $reg && ! $nat ? 'cadets-regionaux' : 'cadets-nationaux'; }
	return '';
}

/** Catégorie d'école de rugby citée (u6…u14) ou âge. */
function acr_assistant_edr_cat( $nq ) {
	if ( preg_match( '/\bu ?(6|8|10|12|14)\b/', $nq, $m ) ) { return 'u' . $m[1]; }
	if ( preg_match( '/\b([3-9]|1[0-3]) ans\b/', $nq, $m ) ) {
		$a = (int) $m[1];
		return $a < 6 ? 'u6' : ( $a < 8 ? 'u8' : ( $a < 10 ? 'u10' : ( $a < 12 ? 'u12' : 'u14' ) ) );
	}
	return '';
}

/* ---------- Lecture des pages ---------- */

/** Contenu utile d'une page : texte publié, sans les encadrés « À compléter » ni les exemples à remplacer. */
function acr_page_knowledge( $path ) {
	$p = get_page_by_path( $path );
	if ( ! $p || 'publish' !== $p->post_status ) { return null; }
	$html  = $p->post_content;
	$todos = array();
	if ( preg_match_all( '#<p class="todo">(.*?)</p>#s', $html, $m ) ) {
		foreach ( $m[1] as $t ) { $todos[] = trim( preg_replace( '/^À fournir par le club\s*·\s*/u', '', wp_strip_all_tags( html_entity_decode( $t ) ) ) ); }
		$html = preg_replace( '#<p class="todo">.*?</p>#s', '', $html );
	}
	$html  = preg_replace( '#<h[1-6][^>]*>(.*?)</h[1-6]>#s', '', $html ); // les intertitres ne sont pas des réponses.
	// Une ligne de tableau = une phrase (« U10 · Mercredi · 17h30 – 19h00 · Lautard »).
	$html  = preg_replace( '#</t[dh]>\s*<t[dh](\s[^>]*)?>#', ' · ', $html );
	$html  = preg_replace( '#</(span|b)>\s*<\1(\s[^>]*)?>#', ' · ', $html ); // lignes du planning (.sched)
	$html  = preg_replace( '#</(b|strong)>(?=[^<\s])#', ' : ', $html ); // « Étape : explication »
	$html  = preg_replace( '#<(p|li|tr|div|dd|dt|a|td|th|b|span|strong|br)(\s[^>]*)?/?>#', "\n", $html );
	$lines = array_filter( array_map( 'trim', explode( "\n", html_entity_decode( wp_strip_all_tags( $html ) ) ) ) );
	$keep  = array();
	foreach ( $lines as $l ) {
		$l = preg_replace( '/\s+/', ' ', $l );
		if ( mb_strlen( $l ) < 25 || preg_match( '/Nom Prénom|Texte de présentation|—|Avantage proposé|Titre ou accession|Voir la catégorie|^Contacter le club|^Nous contacter/u', $l ) ) { continue; }
		// Une entrée par phrase, pour ne citer que les phrases utiles.
		foreach ( preg_split( '/(?<=[.!?])\s+(?=\p{Lu})/u', $l ) as $ph ) {
			if ( mb_strlen( $ph ) >= 25 ) { $keep[] = $ph; }
		}
	}
	return array( 'id' => $p->ID, 'title' => $p->post_title, 'url' => get_permalink( $p ), 'lines' => array_values( $keep ), 'todo' => implode( ' ; ', $todos ) );
}

/** Phrases d'une page les plus proches de la question. */
function acr_best_lines( $k, $nq, $max = 2 ) {
	$words = array_filter( explode( ' ', $nq ), function ( $w ) { return strlen( $w ) > 3 || preg_match( '/^u\d+$/', $w ); } );
	$sc    = array();
	foreach ( $k['lines'] as $i => $l ) {
		$nl = acr_norm( $l );
		$s  = 0;
		foreach ( $words as $w ) {
			if ( preg_match( '/^u\d+$/', $w ) ) { if ( preg_match( '/\b' . $w . '\b/', $nl ) ) { $s += 3; } continue; } // catégorie citée : priorité
			if ( false !== strpos( $nl, substr( $w, 0, 6 ) ) ) { $s++; }
		}
		if ( preg_match( '/horaire|heure|quand|quel jour/', $nq ) && preg_match( '/\d+ ?h/', $l ) ) { $s += 4; }
		if ( preg_match( '/tarif|prix|combien|cout|cotisation/', $nq ) && preg_match( '/€|euro/u', $l ) ) { $s += 4; }
		$sc[ $i ] = $s - $i * 0.01; // à égalité, le début de page gagne.
	}
	arsort( $sc );
	$out = array();
	foreach ( array_slice( array_keys( $sc ), 0, $max ) as $i ) { $out[ $i ] = $k['lines'][ $i ]; }
	ksort( $out );
	return array_values( $out );
}

/* ---------- Construction de la réponse ---------- */

function acr_t( $p ) {
	return html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
}

function acr_a( $label, $url, $blank = false ) {
	return array( 'label' => $label, 'url' => $url, 'blank' => $blank );
}

function acr_contact_for( $sujet ) {
	$map = array( 'inscription' => 'contact_inscriptions', 'tarif' => 'contact_inscriptions', 'horaire' => 'contact_edr', 'edr' => 'contact_edr', 'equipe' => 'contact_sportif', 'match' => 'contact_sportif', 'partenaire' => 'partenaires_email', 'benevole' => 'contact_benevolat', 'evenement' => 'contact_benevolat' );
	$mail = isset( $map[ $sujet ] ) ? acr_url( $map[ $sujet ] ) : '';
	return $mail ?: acr_url( 'contact_email' );
}

/** Réponse « je n'ai pas l'information » avec le bon contact. */
function acr_no_info( $sujet, $txt, $manque = '', $links = array() ) {
	$mail    = acr_contact_for( $sujet );
	$links[] = acr_a( 'Écrire à ' . $mail, 'mailto:' . $mail );
	return array( 'ok' => false, 'sujet' => $sujet, 'texte' => $txt . ' Le plus simple est de contacter le club : ' . $mail . ' ou ' . acr_url( 'contact_tel' ) . '.', 'liens' => $links, 'manque' => $manque );
}

/** Réponse tirée de pages du site. */
function acr_from_pages( $sujet, $paths, $nq, $missing_txt ) {
	$found = array();
	$todos = array();
	$links = array();
	foreach ( $paths as $path ) {
		$k = acr_page_knowledge( $path );
		if ( ! $k ) { continue; }
		if ( $k['todo'] ) { $todos[] = $k['title'] . ' : ' . $k['todo']; }
		if ( $k['lines'] ) {
			$found = array_merge( $found, acr_best_lines( $k, $nq, 2 ) );
			$links[] = acr_a( $k['title'], $k['url'] );
		}
		if ( count( $found ) >= 2 ) { break; }
	}
	if ( ! $found ) {
		$first = $paths ? acr_page_knowledge( $paths[0] ) : null;
		return acr_no_info( $sujet, $missing_txt, implode( ' | ', $todos ), $first ? array( acr_a( $first['title'], $first['url'] ) ) : array() );
	}
	$found = array_map( function ( $l ) { return preg_match( '/[.!?…:]$/u', $l ) ? $l : $l . '.'; }, array_slice( $found, 0, 2 ) );
	return array( 'ok' => true, 'sujet' => $sujet, 'texte' => implode( ' ', $found ), 'liens' => array_slice( $links, 0, 2 ), 'manque' => implode( ' | ', $todos ) );
}

function acr_team_label( $key ) {
	$t = acr_ffr_teams();
	return $t[ $key ]['label'] ?? $key;
}

/** Intention FFR nette (match, résultat, classement), sinon chaîne vide. */
function acr_assistant_ffr_intent( $nq ) {
	if ( preg_match( '/photo|video|billet|abonnement|buvette|repas|benevole|partenaire/', $nq ) ) { return ''; }
	if ( preg_match( '/\b(classement|classes?|rang|position|leader|en tete|combien de points|premier de la poule)\b/', $nq ) ) { return 'classement'; }
	if ( preg_match( '/\b(resultats?|scores?|gagne|perdu|victoire|defaite|dernier match|derniers matchs|match d hier)\b/', $nq ) ) { return 'resultat'; }
	if ( preg_match( '/prochains? match|prochaine rencontre|\bquand (joue|jouent|est le match|a lieu le match)|\bcalendrier\b|\badversaire|\bjouen?t? (quand|ou|contre|ce|dimanche|samedi|le|a domicile)|\bmatchs? (de|du|des|ce|cette|dimanche|samedi|a domicile)|a quelle heure (joue|commence|le match)|coup d envoi|on joue contre|joue t on|ce week end/', $nq ) ) { return 'match'; }
	return '';
}

/** Âge ou année de naissance → catégorie, horaires et cotisation. */
function acr_answer_age( $nq ) {
	if ( ! preg_match( '/enfant|fils|fille|ne en|nee en|nes en|categorie|ans\b|petit|gamin|garcon/', $nq ) ) { return null; }
	$year = 0;
	if ( preg_match( '/\b(20[012]\d)\b/', $nq, $m ) ) { $year = (int) $m[1]; }
	elseif ( preg_match( '/\b([2-9]|1[0-9]) ans\b/', $nq, $m ) ) { $year = 2026 - (int) $m[1]; } // saison 2026/2027
	if ( ! $year || $year < 2005 || $year > 2024 ) { return null; }
	$map = array( 2024 => array( '', 'trop jeune' ), 2023 => array( 'baby', 'Baby rugby' ), 2022 => array( 'baby', 'Baby rugby (né de juillet à décembre 2022) ou U6 (né de janvier à juin 2022)' ), 2021 => array( 'u6', 'U6' ), 2020 => array( 'u8', 'U8' ), 2019 => array( 'u8', 'U8' ), 2018 => array( 'u10', 'U10' ), 2017 => array( 'u10', 'U10' ), 2016 => array( 'u12', 'U12' ), 2015 => array( 'u12', 'U12' ), 2014 => array( 'u14', 'U14' ), 2013 => array( 'u14', 'U14' ) );
	$who = preg_match( '/\bfille\b/', $nq ) ? 'votre fille' : ( preg_match( '/\bfils\b/', $nq ) ? 'votre fils' : 'votre enfant' );
	if ( $year >= 2024 ) { return array( 'ok' => true, 'sujet' => 'edr', 'texte' => 'L\'école de rugby accueille les enfants à partir du baby rugby (nés en 2023 et de juillet à décembre 2022). ' . ucfirst( $who ) . ' pourra commencer la saison prochaine.', 'liens' => array( acr_a( 'École de rugby', home_url( '/ecole-de-rugby/' ) ) ) ); }
	if ( $year <= 2012 ) {
		$lab = $year >= 2011 ? 'cadets (U16)' : 'juniors (U18 / U19)';
		$pg  = get_page_by_path( 'academie' );
		return array( 'ok' => true, 'sujet' => 'equipe', 'texte' => 'Né en ' . $year . ', ' . $who . ' joue avec les ' . $lab . ' de l\'Académie (entente Castanet / Saint-Orens). Pour un essai ou une inscription : ' . acr_contact_for( 'inscription' ) . ' ou ' . acr_url( 'contact_tel' ) . '.', 'liens' => array_filter( array( $pg ? acr_a( 'L\'Académie', get_permalink( $pg ) ) : null, acr_a( 'S\'inscrire', home_url( '/nous-rejoindre/inscriptions/' ) ) ) ) );
	}
	list( $cat, $label ) = $map[ $year ];
	$txt = 'Né en ' . $year . ', ' . $who . ' joue en ' . $label . ' cette saison (2026/2027).';
	$k   = $cat && 'baby' !== $cat ? acr_page_knowledge( 'ecole-de-rugby/' . $cat ) : acr_page_knowledge( 'ecole-de-rugby/planning' );
	$hor = array();
	$eur = '';
	foreach ( $k ? $k['lines'] : array() as $l ) {
		if ( 'baby' === $cat && false === stripos( $l, 'baby' ) ) { continue; }
		if ( preg_match( '/\d+ ?h/', $l ) && count( $hor ) < 3 ) { $hor[] = rtrim( $l, '.' ); }
		if ( ! $eur && preg_match( '/€/u', $l ) ) { $eur = rtrim( $l, '.' ); }
	}
	if ( 'baby' === $cat ) { $eur = 'Cotisation : 80 € pour la saison'; }
	if ( $hor ) { $txt .= ' Entraînements : ' . implode( ' ; ', $hor ) . '.'; }
	if ( $eur ) { $txt .= ' ' . ( false === stripos( $eur, 'cotisation' ) ? 'Cotisation : ' . lcfirst( $eur ) : $eur ) . '.'; }
	$txt .= ' Les filles comme les garçons sont les bienvenus, et on peut venir essayer à tout moment de la saison.';
	$pg   = $cat && 'baby' !== $cat ? get_page_by_path( 'ecole-de-rugby/' . $cat ) : get_page_by_path( 'ecole-de-rugby' );
	return array( 'ok' => true, 'sujet' => 'edr', 'texte' => $txt, 'liens' => array_filter( array( $pg ? acr_a( acr_t( $pg ), get_permalink( $pg ) ) : null, acr_a( 'Inscriptions', home_url( '/nous-rejoindre/inscriptions/' ) ) ) ) );
}

function acr_assistant_answer( $q ) {
	$a = acr_assistant_route( $q );
	if ( empty( $a['ok'] ) ) {
		$kb = acr_kb_answer( $q );
		if ( $kb ) { $kb['manque'] = $a['manque'] ?? ''; return $kb; }
	}
	return $a;
}

function acr_assistant_route( $q ) {
	$nq    = acr_norm( $q );
	if ( preg_match( '/^(bonjour|bonsoir|salut|hello|coucou|merci( beaucoup)?|ok|super|top|au revoir)( a vous| a toi)?$/', $nq ) ) {
		return array( 'ok' => true, 'sujet' => 'politesse', 'texte' => 0 === strpos( $nq, 'merci' ) || in_array( $nq, array( 'ok', 'super', 'top' ), true ) ? 'Avec plaisir ! N\'hésitez pas si vous avez une autre question sur le club.' : ( 'au revoir' === $nq ? 'Au revoir et à bientôt au Lautard !' : 'Bonjour ! Posez-moi votre question sur le club : matchs, résultats, inscriptions, horaires, tarifs, partenaires, événements…' ), 'liens' => array() );
	}
	$kb    = acr_kb_answer( $q );
	$ffr   = acr_assistant_ffr_intent( $nq );
	$age   = acr_answer_age( $nq );
	if ( $age && ! ( $kb && $kb['_entity'] ) ) { return $age; }
	if ( $ffr && ! ( $kb && $kb['_entity'] && 'partenaire' !== ( $kb['_src'] ?? '' ) ) ) {
		return acr_answer_ffr( $ffr, acr_assistant_team( $nq ) ?: acr_opt( 'ffr_main', 'federale-2' ), (bool) acr_assistant_team( $nq ) );
	}
	if ( $kb && $kb['_entity'] ) { return $kb; } // la question cite un partenaire, une personne, un événement précis
	$sujet = acr_assistant_topic( $nq );
	if ( in_array( $sujet, array( 'match', 'resultat', 'classement' ), true ) ) { $sujet = ''; } // pas d'intention FFR nette
	if ( 'horaire' === $sujet && preg_match( '/\bqui\b/', $nq ) ) { $sujet = 'equipe'; }
	if ( preg_match( '/\bqui (s occupe|gere|est (le|la) responsable|dirige|preside)|\bresponsable (de|du|des)\b/', $nq ) ) {
		$org = acr_answer_org( $nq );
		if ( ! empty( $org['_hits'] ) ) { return $org; }
	}
	if ( preg_match( '/newsletter|en but\b/', $nq ) && ! preg_match( '/benevole du mois|portrait|qui est/', $nq ) ) {
		$pg = get_page_by_path( 'newsletter' );
		if ( $pg && preg_match( '/inscri|recevoir|abonner|s abonner/', $nq ) ) { return array( 'ok' => true, 'sujet' => 'newsletter', 'texte' => 'Pour recevoir la newsletter du club, inscrivez-vous avec votre prénom et votre e-mail sur la page Newsletter. Les anciens numéros de « L\'En-But » sont à lire juste en dessous.', 'liens' => array( acr_a( 'Page Newsletter', get_permalink( $pg ) ) ) ); }
	}
	if ( preg_match( '/\b(contact|contacter|joindre|e ?mail|mail|adresse mail|telephone|numero|appeler|ecrire)\b/', $nq ) && ! ( $kb && $kb['_entity'] ) ) { return acr_answer_contact( $nq ); }
	$cat0  = acr_assistant_edr_cat( $nq );
	$first = in_array( $sujet, array( 'acces', 'boutique', 'don', 'organigramme' ), true )
		|| ( 'contact' === $sujet && ! preg_match( '/communication|partenari|ecole|edr|benevol|presse/', $nq ) )
		|| ( 'equipe' === $sujet && acr_assistant_team( $nq ) . ( preg_match( '/staff|entraine|coach|joueurs?|effectif/', $nq ) ? 'x' : '' ) !== '' && ! preg_match( '/\bcel\b|academie|combien d equipes/', $nq ) )
		|| ( in_array( $sujet, array( 'horaire', 'tarif' ), true ) && $cat0 )
		|| ( 'partenaire' === $sujet && preg_match( '/devenir|sponsor|partenariat|formule|entreprise|majeur|officiel|institutionnel|premium|quels sont|liste|combien de partenaires/', $nq ) );
	if ( ! $first && $kb ) { return $kb; }
	if ( '' === $sujet ) { return $kb ?: acr_answer_search( $q ); }
	$team  = acr_assistant_team( $nq );
	// « À quelle heure joue la 2B ? » : c'est un match, pas un entraînement.
	if ( 'horaire' === $sujet && preg_match( '/\bjou(e|ent|ons)\b|\bmatch/', $nq ) ) { $sujet = 'match'; }
	// « Qui entraîne les séniors ? » : c'est le staff, pas les horaires.
	if ( 'horaire' === $sujet && preg_match( '/\bqui\b/', $nq ) ) { $sujet = 'equipe'; }
	$cat   = acr_assistant_edr_cat( $nq );
	$kids  = $cat || preg_match( '/enfant|fils|fille|ecole de rugby|edr|petit/', $nq );

	switch ( $sujet ) {
		case 'match':
		case 'resultat':
		case 'classement':
			return acr_answer_ffr( $sujet, $team ?: acr_opt( 'ffr_main', 'federale-2' ), (bool) $team );

		case 'inscription':
		case 'tarif':
		case 'horaire':
			if ( $kids ) {
				$paths = array(
					'horaire'     => $cat ? array( 'ecole-de-rugby/' . $cat, 'ecole-de-rugby/planning' ) : array( 'ecole-de-rugby/planning' ),
					'tarif'       => $cat ? array( 'ecole-de-rugby/' . $cat, 'nous-rejoindre/inscriptions' ) : array( 'nous-rejoindre/inscriptions', 'ecole-de-rugby' ),
					'inscription' => array( 'nous-rejoindre/inscriptions', $cat ? 'ecole-de-rugby/' . $cat : 'ecole-de-rugby' ),
				)[ $sujet ];
				$r     = acr_from_pages( 'edr', $paths, $nq, array( 'inscription' => 'Les modalités d\'inscription à l\'école de rugby ne sont pas encore publiées sur le site.', 'tarif' => 'Les tarifs de l\'école de rugby ne sont pas encore publiés sur le site.', 'horaire' => 'Les horaires d\'entraînement' . ( $cat ? ' des ' . strtoupper( $cat ) : '' ) . ' ne sont pas encore publiés sur le site.' )[ $sujet ] );
			} else {
				$paths = 'horaire' === $sujet ? array( 'ecole-de-rugby/planning' ) : array( 'nous-rejoindre/inscriptions', 'nous-rejoindre' );
				$r     = acr_from_pages( $sujet, $paths, $nq, array( 'inscription' => 'Les modalités d\'inscription ne sont pas encore publiées sur le site.', 'tarif' => 'Les tarifs des licences ne sont pas encore publiés sur le site.', 'horaire' => 'Les horaires d\'entraînement ne sont pas encore publiés sur le site.' )[ $sujet ] );
			}
			if ( 'inscription' === $sujet && $r['ok'] && ! preg_match( '/inscri|licence|dossier|essai|découverte|recrut/iu', $r['texte'] ) ) {
				$r = acr_no_info( $kids ? 'edr' : 'inscription', 'Les modalités d\'inscription ne sont pas encore publiées sur le site.', $r['manque'] ?: 'modalités d\'inscription', $r['liens'] );
			}
			if ( 'tarif' === $sujet && $r['ok'] && ! preg_match( '/€|euro|tarif|prix/u', $r['texte'] ) ) {
				$r = acr_no_info( $kids ? 'edr' : 'tarif', 'Les tarifs ne sont pas encore publiés sur le site.', $r['manque'] ?: 'tarifs des licences', $r['liens'] );
			}
			if ( 'horaire' === $sujet && $r['ok'] && ! preg_match( '/\d+ ?h|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche/u', $r['texte'] ) ) {
				$r = acr_no_info( $kids ? 'edr' : 'horaire', 'Les horaires d\'entraînement ne sont pas encore publiés sur le site.', $r['manque'] ?: 'horaires d\'entraînement', $r['liens'] );
			}
			return $r;

		case 'equipe':
			return acr_answer_teams( $nq, $team, $cat );

		case 'evenement':
			return acr_answer_events();

		case 'partenaire':
			return acr_answer_partners( $nq );

		case 'benevole':
			$r = acr_from_pages( 'benevole', array( 'le-club/devenir-benevole' ), 'investir ponctuellement accueil organisation animation grandir', 'La page bénévolat n\'est pas encore publiée.' );
			$r['liens'][] = acr_a( 'Proposer mon aide : ' . acr_contact_for( 'benevole' ), 'mailto:' . acr_contact_for( 'benevole' ) );
			return $r;

		case 'boutique':
			return array( 'ok' => true, 'sujet' => $sujet, 'texte' => 'Les maillots et produits du club sont en vente sur la boutique en ligne du club (HelloAsso).', 'liens' => array( acr_a( 'Accéder à la boutique', acr_url( 'boutique_url' ), true ) ) );

		case 'don':
			$r = acr_from_pages( 'don', array( 'partenaires/mecenat' ), 'soutien don mecene ' . $nq, '' );
			$r['texte'] = 'Vous pouvez soutenir le club par un don en ligne (HelloAsso). ' . ( $r['ok'] ? $r['texte'] : '' );
			array_unshift( $r['liens'], acr_a( 'Faire un don', acr_url( 'don_url' ), true ) );
			$r['ok'] = true;
			return $r;

		case 'acces':
			$k     = acr_page_knowledge( 'le-club/infrastructures' );
			$adr   = acr_url( 'adresse' );
			$links = array( acr_a( 'Itinéraire', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $adr ), true ) );
			if ( $k ) { $links[] = acr_a( $k['title'], $k['url'] ); }
			return array( 'ok' => true, 'sujet' => $sujet, 'texte' => 'Les matchs et entraînements ont lieu au ' . $adr . '.', 'liens' => $links, 'manque' => $k ? $k['todo'] : '' );

		case 'histoire':
			return acr_from_pages( $sujet, array( 'le-club/histoire', 'le-club/palmares' ), $nq, 'L\'histoire du club n\'est pas encore détaillée sur le site.' );

		case 'organigramme':
			return acr_answer_org( $nq );

		case 'contact':
			return acr_answer_contact( $nq );
	}
	return acr_kb_answer( $q ) ?: acr_answer_search( $q );
}

/* ---------- Réponses spécialisées ---------- */

function acr_answer_ffr( $sujet, $key, $explicit ) {
	$d    = acr_ffr_data();
	$team = $d['equipes'][ $key ] ?? null;
	$cal  = acr_calendar_url();
	if ( ! $team ) {
		$club = acr_opt( 'ffr_club', 'avenir-castaneen' );
		return acr_no_info( 'match', 'Je n\'ai pas encore les données FFR de l\'équipe ' . acr_team_label( $key ) . '.', 'données FFR absentes pour ' . acr_team_label( $key ) . ' (vérifier le nom de compétition dans le thème)', array( acr_a( 'Mon Club House', 'https://monclubhouse.ffr.fr/clubs/' . $club . '/calendrier-resultats', true ) ) );
	}
	$label = $team['label'];
	$maj   = ' (' . lcfirst( acr_ffr_updated_text() ) . ')';
	$hint  = $explicit ? '' : ' Vous pouvez aussi demander pour la Fédérale 2B, les juniors ou les cadets.';
	if ( 'match' === $sujet ) {
		$up = acr_ffr_upcoming( $team );
		if ( ! $up ) { return array( 'ok' => true, 'sujet' => $sujet, 'texte' => 'Aucun match à venir n\'est programmé pour l\'équipe ' . $label . ' pour le moment.' . $maj, 'liens' => array( acr_a( 'Calendrier complet', $cal ) ) ); }
		$m   = $up[0];
		$opp = $m['domicile'] ? $m['visiteuse']['nom'] : $m['locale']['nom'];
		$txt = 'Prochain match ' . $label . ' : ' . acr_date_match( acr_ts( $m ) ) . ', ' . ( $m['domicile'] ? 'contre ' . $opp . ' au Lautard' : 'chez ' . $opp ) . ' (' . $m['competition'] . ( $m['journee'] ? ', ' . $m['journee'] : '' ) . ').';
		if ( isset( $up[1] ) ) {
			$n    = $up[1];
			$txt .= ' Ensuite : ' . acr_date_match( acr_ts( $n ) ) . ', ' . ( $n['domicile'] ? 'contre ' . $n['visiteuse']['nom'] . ' à domicile' : 'chez ' . $n['locale']['nom'] ) . '.';
		}
		$links = array( acr_a( 'Calendrier complet', $cal ) );
		if ( $m['url'] ) { $links[] = acr_a( 'Fiche du match (FFR)', $m['url'], true ); }
		return array( 'ok' => true, 'sujet' => $sujet, 'texte' => $txt . $hint, 'liens' => $links );
	}
	if ( 'resultat' === $sujet ) {
		$pl = acr_ffr_played( $team );
		if ( ! $pl ) { return array( 'ok' => true, 'sujet' => $sujet, 'texte' => 'Pas encore de résultat cette saison pour l\'équipe ' . $label . '.', 'liens' => array( acr_a( 'Calendrier complet', $cal ) ) ); }
		$m   = $pl[0];
		$txt = 'Dernier résultat ' . $label . ' (' . $m['journee'] . ', ' . acr_jour_court( acr_ts( $m ) ) . ' ' . wp_date( 'j', acr_ts( $m ) ) . ' ' . acr_mois_court( acr_ts( $m ) ) . ') : ' . $m['locale']['nom'] . ' ' . $m['score_l'] . ' – ' . $m['score_v'] . ' ' . $m['visiteuse']['nom'] . ', ' . mb_strtolower( acr_match_result( $m ) ) . ' pour l\'ACR.';
		$links = array( acr_a( 'Tous les résultats', $cal ) );
		if ( $m['url'] ) { $links[] = acr_a( 'Fiche du match (FFR)', $m['url'], true ); }
		return array( 'ok' => true, 'sujet' => $sujet, 'texte' => $txt . $hint, 'liens' => $links );
	}
	$cl = $team['classement'];
	$me = null;
	foreach ( $cl as $r ) { if ( $r['acr'] ) { $me = $r; break; } }
	if ( ! $me ) { return acr_no_info( 'match', 'Le classement de l\'équipe ' . $label . ' n\'est pas disponible pour le moment.', 'classement FFR absent pour ' . $label, array( acr_a( 'Calendrier', $cal ) ) ); }
	$txt = $label . ' : ' . ( 1 === (int) $me['position'] ? '1re' : $me['position'] . 'e' ) . ' sur ' . max( count( $cl ), (int) end( $cl )['position'] ) . ' en ' . $team['competition'] . ' avec ' . $me['pts'] . ' points';
	if ( null !== $me['j'] ) { $txt .= ' (' . $me['j'] . ' matchs : ' . $me['g'] . ' victoire' . ( $me['g'] > 1 ? 's' : '' ) . ', ' . $me['n'] . ' nul' . ( $me['n'] > 1 ? 's' : '' ) . ', ' . $me['p'] . ' défaite' . ( $me['p'] > 1 ? 's' : '' ) . ')'; }
	if ( ! empty( $team['classement_final'] ) ) { $txt .= ', au classement final de la ' . lcfirst( $team['classement_phase'] ?: 'phase de poule' ) . ( 'Phases finales' === ( $team['phase'] ?? '' ) ? ' (l\'équipe est maintenant en phases finales)' : '' ); }
	$txt .= '.';
	if ( 1 !== (int) $me['position'] && $cl ) { $txt .= ' En tête : ' . $cl[0]['nom'] . ' (' . $cl[0]['pts'] . ' pts).'; }
	return array( 'ok' => true, 'sujet' => $sujet, 'texte' => $txt . $maj . $hint, 'liens' => array( acr_a( 'Classement complet', acr_ranking_url() ?: $cal ) ) );
}

function acr_answer_teams( $nq, $team, $cat ) {
	if ( $cat ) {
		if ( preg_match( '/\bqui\b|entraine|educat|responsable|coach|staff/', $nq ) ) { $nq = 'responsable educatrices educateurs'; }
		return acr_from_pages( 'edr', array( 'ecole-de-rugby/' . $cat, 'ecole-de-rugby' ), $nq . ' presentation entrainements', 'La présentation de la catégorie ' . strtoupper( $cat ) . ' n\'est pas encore publiée sur le site.' );
	}
	$slug = $team;
	if ( ! $slug && preg_match( '/federale|senior|une\b|premiere/', $nq ) ) { $slug = 'federale-2'; }
	if ( ! $slug && preg_match( '/\bcel\b/', $nq ) ) { $slug = 'cel'; }
	if ( $slug ) {
		$staff  = (bool) preg_match( '/staff|entraineur|\bentraine(nt)?\b|coach|encadr/', $nq );
		$page   = acr_page_for_team( $slug, $staff ? 'staff' : 'joueur' );
		$n      = count( acr_team_members( $slug, $staff ? 'staff' : 'joueur' ) );
		$term   = get_term_by( 'slug', $slug, 'acr_equipe' );
		$name   = $term ? $term->name : $slug;
		$links  = $page ? array( acr_a( acr_t( $page ), get_permalink( $page ) ) ) : array();
		if ( ! $n ) { return acr_no_info( 'equipe', ( $staff ? 'Le staff' : 'L\'effectif' ) . ' ' . $name . ' n\'est pas encore en ligne.', 'fiches ' . ( $staff ? 'staff' : 'joueurs' ) . ' ' . $name . ' à saisir (Joueurs & staff)', $links ); }
		$who = array_map( function ( $p ) use ( $staff ) {
			$role = $staff ? get_post_meta( $p->ID, 'acr_role', true ) : '';
			return $p->post_title . ( $role ? ' (' . $role . ')' : '' );
		}, array_slice( acr_team_members( $slug, $staff ? 'staff' : 'joueur' ), 0, 6 ) );
		return array( 'ok' => true, 'sujet' => 'equipe', 'texte' => ( $staff ? 'Le staff ' : 'L\'effectif ' ) . $name . ' compte ' . $n . ' fiche' . ( $n > 1 ? 's' : '' ) . ' : ' . implode( ', ', $who ) . ( $n > 6 ? '…' : '.' ), 'liens' => $links );
	}
	$links = array();
	foreach ( array( 'nos-equipes/effectif-federale-2', 'nos-equipes/effectif-federale-2b', 'academie', 'cel/effectifs', 'ecole-de-rugby' ) as $p ) {
		$pg = get_page_by_path( $p );
		if ( $pg ) { $links[] = acr_a( $pg->post_title, get_permalink( $pg ) ); }
	}
	return array( 'ok' => true, 'sujet' => 'equipe', 'texte' => 'L\'ACR engage deux équipes séniors (Fédérale 2 et Fédérale 2B), une Académie (juniors et cadets, nationaux et régionaux), un CEL et une école de rugby de U6 à U14.', 'liens' => $links );
}

function acr_answer_events() {
	$posts = get_posts( array( 'numberposts' => 4 ) );
	if ( ! $posts ) { return acr_no_info( 'evenement', 'Aucune actualité n\'est publiée pour le moment.' ); }
	$items = array();
	foreach ( $posts as $p ) { $items[] = acr_t( $p ) . ' (' . wp_date( 'j', get_post_timestamp( $p ) ) . ' ' . acr_mois_court( get_post_timestamp( $p ) ) . ')'; }
	$blog  = get_option( 'page_for_posts' );
	$links = array( acr_a( acr_t( $posts[0] ), get_permalink( $posts[0] ) ) );
	if ( $blog ) { $links[] = acr_a( 'Toutes les actualités', get_permalink( $blog ) ); }
	return array( 'ok' => true, 'sujet' => 'evenement', 'texte' => 'Dernières nouvelles du club : ' . implode( ' ; ', $items ) . '.', 'liens' => $links, 'manque' => get_posts( array( 'numberposts' => 1, 'meta_key' => '_acr_demo', 'fields' => 'ids' ) ) ? 'des articles d\'exemple sont encore en ligne' : '' );
}

function acr_answer_partners( $nq ) {
	$page = acr_template_url( 'templates/partenaires.php' );
	$all  = get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => -1, 'fields' => 'ids' ) );
	$mail = acr_contact_for( 'partenaire' );
	if ( preg_match( '/devenir|rejoindre|sponsor|entreprise|partenariat|formule|tarif|mecen/', $nq ) ) {
		$r = acr_from_pages( 'partenaire', array( 'partenaires/devenir-partenaire', 'partenaires/mecenat' ), $nq . ' entreprise associez', 'Les formules de partenariat ne sont pas encore publiées.' );
		$r['texte']  .= ' Pour en parler : ' . $mail . '.';
		$r['liens'][] = acr_a( 'Écrire à ' . $mail, 'mailto:' . $mail );
		return $r;
	}
	foreach ( acr_niveaux_partenaires() as $nk => $nl ) {
		$kw = array( 'officiel' => 'officiel', 'institutionnel' => 'institution', 'majeur' => 'major|majeur', 'premium' => 'premium' );
		if ( isset( $kw[ $nk ] ) && preg_match( '/' . $kw[ $nk ] . '/', $nq ) ) {
			$ps = get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => -1, 'meta_key' => 'acr_niveau', 'meta_value' => $nk, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
			if ( $ps ) { return array( 'ok' => true, 'sujet' => 'partenaire', 'texte' => $nl . ' (' . count( $ps ) . ') : ' . implode( ', ', wp_list_pluck( $ps, 'post_title' ) ) . '.', 'liens' => array( acr_a( 'Nos partenaires', $page ) ) ); }
		}
	}
	if ( preg_match( '/offre|avantage|reduction|carte/', $nq ) ) {
		return acr_from_pages( 'partenaire', array( 'partenaires/offres-partenaires' ), $nq, 'La liste des offres partenaires n\'est pas encore publiée.' );
	}
	$maj = get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => 6, 'meta_key' => 'acr_niveau', 'meta_value' => array( 'officiel', 'majeur' ), 'meta_compare' => 'IN', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	return array( 'ok' => true, 'sujet' => 'partenaire', 'texte' => count( $all ) . ' partenaires soutiennent l\'ACR' . ( $maj ? ', dont ' . implode( ', ', wp_list_pluck( $maj, 'post_title' ) ) . '.' : '.' ) . ' Contact partenariats : ' . $mail . '.', 'liens' => array_filter( array( $page ? acr_a( 'Nos partenaires', $page ) : null, acr_a( 'Devenir partenaire', ( get_page_by_path( 'partenaires/devenir-partenaire' ) ? get_permalink( get_page_by_path( 'partenaires/devenir-partenaire' ) ) : 'mailto:' . $mail ) ) ) ) );
}

/** Rôles du bureau lus dans la page Organigramme. */
function acr_answer_org( $nq ) {
	$p = get_page_by_path( 'le-club/organigramme' );
	if ( ! $p ) { return acr_answer_contact( $nq ); }
	preg_match_all( '#<small class="role">(.*?)</small><b>(.*?)</b>(?:<small>(.*?)</small>)?#s', $p->post_content, $m, PREG_SET_ORDER );
	$hits = array();
	foreach ( $m as $r ) {
		$role = html_entity_decode( $r[1] );
		$nr   = acr_norm( $role . ' ' . ( $r[3] ?? '' ) );
		foreach ( explode( ' ', $nq ) as $w ) {
			if ( strlen( $w ) > 4 && false !== strpos( $nr, substr( $w, 0, 6 ) ) ) { $hits[] = $role . ' : ' . html_entity_decode( $r[2] ) . ( ! empty( $r[3] ) ? ' (' . lcfirst( html_entity_decode( $r[3] ) ) . ')' : '' ); break; }
		}
	}
	$hits = array_unique( $hits );
	$found = (bool) $hits;
	$txt  = $hits ? implode( ' ; ', array_slice( $hits, 0, 4 ) ) . '.' : 'Le club est présidé par ' . ( isset( $m[0] ) ? html_entity_decode( $m[0][2] ) : 'son bureau' ) . '. Retrouvez tout le bureau et le conseil d\'administration dans l\'organigramme.';
	return array( 'ok' => true, 'sujet' => 'organigramme', 'texte' => $txt . ' Pour les joindre : ' . acr_url( 'contact_email' ) . '.', 'liens' => array( acr_a( 'Organigramme', get_permalink( $p ) ) ), '_hits' => $found );
}

function acr_answer_contact( $nq ) {
	$sujet = acr_assistant_topic( str_replace( array( 'contact', 'mail', 'telephone', 'joindre', 'ecrire', 'appeler' ), '', $nq ) );
	if ( preg_match( '/ecole de rugby|\bedr\b|baby|\bu(6|8|10|12|14)\b/', $nq ) ) { $sujet = 'edr'; }
	elseif ( preg_match( '/partenari|sponsor|mecen/', $nq ) ) { $sujet = 'partenaire'; }
	elseif ( preg_match( '/benevol/', $nq ) ) { $sujet = 'benevole'; }
	elseif ( preg_match( '/inscri|licence/', $nq ) ) { $sujet = 'inscription'; }
	$mail  = preg_match( '/communication|presse|journaliste|photo/', $nq ) ? acr_url( 'communication_email' ) : acr_contact_for( $sujet === 'contact' ? '' : $sujet );
	$txt   = 'Vous pouvez joindre le club par e-mail à ' . $mail . ' ou par téléphone au ' . acr_url( 'contact_tel' ) . '.';
	if ( $mail !== acr_url( 'contact_email' ) ) { $txt .= ' Contact général : ' . acr_url( 'contact_email' ) . '.'; }
	$txt .= ' Adresse : ' . acr_url( 'adresse' ) . '.';
	return array( 'ok' => true, 'sujet' => 'contact', 'texte' => $txt, 'liens' => array( acr_a( 'Écrire au club', 'mailto:' . $mail ) ) );
}

/** Dernier recours : recherche dans le site. */
function acr_answer_search( $q ) {
	$res = get_posts( array( 's' => $q, 'post_type' => array( 'page', 'post' ), 'numberposts' => 3 ) );
	if ( ! $res ) {
		$words = array_filter( explode( ' ', acr_norm( $q ) ), function ( $w ) { return strlen( $w ) > 4; } );
		foreach ( $words as $w ) {
			$res = get_posts( array( 's' => $w, 'post_type' => array( 'page', 'post' ), 'numberposts' => 3 ) );
			if ( $res ) { break; }
		}
	}
	if ( ! $res ) { return acr_no_info( '', 'Je n\'ai pas trouvé de réponse à cette question sur le site.', 'question sans réponse' ); }
	$links = array();
	foreach ( $res as $p ) { $links[] = acr_a( acr_t( $p ), get_permalink( $p ) ); }
	return array( 'ok' => true, 'sujet' => 'recherche', 'texte' => 'Je n\'ai pas de réponse directe, mais ces pages du site en parlent :', 'liens' => $links, 'manque' => 'question hors des sujets prévus' );
}

/* ---------- Administration : mode, lien d'aperçu, test, informations manquantes ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'acr-reglages', 'Assistant du site', 'Assistant', 'manage_options', 'acr-assistant', 'acr_assistant_admin' );
}, 20 );

add_action( 'admin_post_acr_assistant_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Accès refusé.' ); }
	check_admin_referer( 'acr_assistant_save' );
	$o = acr_assistant_opts();
	if ( isset( $_POST['mode'] ) && in_array( $_POST['mode'], array( 'off', 'apercu', 'public' ), true ) ) { $o['mode'] = sanitize_key( $_POST['mode'] ); }
	if ( isset( $_POST['accueil'] ) ) { $o['accueil'] = sanitize_text_field( wp_unslash( $_POST['accueil'] ) ); }
	if ( ! empty( $_POST['new_token'] ) ) { $o['token'] = wp_generate_password( 16, false ); }
	if ( ! empty( $_POST['clear_log'] ) ) { delete_option( 'acr_assistant_log' ); }
	update_option( 'acr_assistant', $o, false );
	wp_safe_redirect( admin_url( 'admin.php?page=acr-assistant&saved=1' ) );
	exit;
} );

/** Questions de contrôle, une par sujet prévu. */
function acr_assistant_checks() {
	return array(
		'Inscriptions'   => 'Comment inscrire mon fils de 9 ans ?',
		'Tarifs'         => 'Combien coûte la licence ?',
		'Horaires'       => 'Quels sont les horaires d\'entraînement des U12 ?',
		'Équipes'        => 'Qui sont les joueurs de la Fédérale 2 ?',
		'Matchs'         => 'Quand est le prochain match ?',
		'Résultats'      => 'Quel est le dernier résultat ?',
		'Classement'     => 'Quel est le classement de l\'équipe une ?',
		'Académie (FFR)' => 'Prochain match des juniors nationaux ?',
		'Événements'     => 'Quels sont les prochains événements ?',
		'Partenaires'    => 'Comment devenir partenaire du club ?',
		'Contacts'       => 'Comment contacter le club ?',
		'Bureau'         => 'Qui est le président ?',
		'Accès'          => 'Où se trouve le stade ?',
		'Newsletter'     => 'Qui est le bénévole du mois dans la newsletter ?',
		'Archives'       => 'C\'est quoi le tournoi de l\'Autan ?',
		'Partenaire précis' => 'Que fait Damien Jardin ?',
	);
}

function acr_assistant_admin() {
	$o    = acr_assistant_opts();
	$mode = $o['mode'];
	echo '<div class="wrap"><h1>Assistant du site</h1>';
	if ( isset( $_GET['saved'] ) ) { echo '<div class="notice notice-success is-dismissible"><p>Réglages enregistrés.</p></div>'; } // phpcs:ignore
	echo '<p style="max-width:860px">L\'assistant répond aux visiteurs à partir des pages du site, des actualités, des partenaires, des newsletters, des archives de l\'ancien site, des contacts (Réglages ACR) et des données FFR. Il se met à jour tout seul dès qu\'un contenu change. Quand une information manque, il oriente vers le contact prévu pour le sujet.</p>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'acr_assistant_save' );
	echo '<input type="hidden" name="action" value="acr_assistant_save"><table class="form-table"><tr><th>Activation</th><td>';
	foreach ( array( 'off' => 'Désactivé', 'apercu' => 'Aperçu (personnes connectées et lien d\'aperçu uniquement)', 'public' => 'En ligne pour tous les visiteurs' ) as $k => $l ) {
		echo '<label style="display:block;margin:4px 0"><input type="radio" name="mode" value="' . esc_attr( $k ) . '"' . checked( $mode, $k, false ) . '> ' . esc_html( $l ) . '</label>';
	}
	echo '</td></tr><tr><th>Lien d\'aperçu</th><td><input class="large-text" readonly value="' . esc_attr( acr_assistant_preview_url() ) . '" onclick="this.select()"><p class="description">À envoyer aux personnes du club qui testent sans compte. Le lien reste valable tant qu\'il n\'est pas renouvelé.</p><label><input type="checkbox" name="new_token" value="1"> Renouveler le lien (l\'ancien ne fonctionnera plus)</label></td></tr>';
	echo '<tr><th>Message d\'accueil</th><td><input class="large-text" name="accueil" value="' . esc_attr( $o['accueil'] ) . '"></td></tr></table>';
	submit_button( 'Enregistrer' );
	echo '</form>';

	acr_ia_admin_box();
	echo '<h2>Tester une question</h2><div id="acr-test" style="max-width:860px"><form onsubmit="return false" style="display:flex;gap:8px"><input class="large-text" id="acr-test-q" placeholder="Ex. : à quelle heure joue l\'équipe une dimanche ?"><button class="button button-primary" id="acr-test-go">Demander</button></form><div id="acr-test-out" style="margin-top:12px"></div></div>';
	?>
	<script>
	(function(){var go=document.getElementById('acr-test-go'),q=document.getElementById('acr-test-q'),out=document.getElementById('acr-test-out');
	go.addEventListener('click',function(){if(!q.value)return;out.textContent='…';
	fetch(<?php echo wp_json_encode( esc_url_raw( rest_url( 'acr/v1/assistant' ) ) ); ?>,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':<?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>},body:JSON.stringify({q:q.value})})
	.then(function(r){return r.json()}).then(function(a){var d=document.createElement('div');d.className='card';d.style.maxWidth='860px';
	var p=document.createElement('p');p.textContent=a.texte||a.message;d.appendChild(p);
	(a.liens||[]).forEach(function(l){var x=document.createElement('a');x.href=l.url;x.target='_blank';x.textContent=l.label;x.style.marginRight='12px';d.appendChild(x)});
	if(a.manque){var m=document.createElement('p');m.style.color='#b32d2e';m.textContent='À compléter : '+a.manque;d.appendChild(m)}
	out.innerHTML='';out.appendChild(d)})})})();
	</script>
	<?php
	echo '<h2>Ce que l\'assistant sait déjà</h2><p>Une question de contrôle par sujet, avec le moteur local (sans IA). En rouge : ce qu\'il faut ajouter sur le site pour qu\'il réponde.</p>';
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:130px">Sujet</th><th style="width:220px">Question</th><th>Réponse actuelle</th><th style="width:240px">À compléter</th></tr></thead><tbody>';
	foreach ( acr_assistant_checks() as $label => $q ) {
		$a = acr_assistant_answer( $q );
		echo '<tr><td><strong>' . esc_html( $label ) . '</strong><br>' . ( $a['ok'] ? '<span style="color:#008a20">Répond</span>' : '<span style="color:#b32d2e">Renvoie vers un contact</span>' ) . '</td><td>' . esc_html( $q ) . '</td><td>' . esc_html( $a['texte'] ) . '</td><td style="color:#b32d2e">' . esc_html( $a['manque'] ?? '' ) . '</td></tr>';
	}
	echo '</tbody></table>';

	$log = get_option( 'acr_assistant_log', array() );
	echo '<h2>Dernières questions posées</h2>';
	if ( ! $log ) { echo '<p>Aucune question pour le moment.</p>'; } else {
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:140px">Date</th><th>Question</th><th style="width:120px">Sujet</th><th style="width:110px">Réponse</th></tr></thead><tbody>';
		foreach ( array_slice( $log, 0, 50 ) as $l ) {
			echo '<tr><td>' . esc_html( wp_date( 'j/m H:i', $l['t'] ) ) . '</td><td>' . esc_html( $l['q'] ) . '</td><td>' . esc_html( $l['sujet'] ?: '—' ) . '</td><td>' . ( $l['ok'] ? ( 'ia' === $l['sujet'] ? 'Oui (IA)' : 'Oui' ) : '<span style="color:#b32d2e">Contact proposé</span>' ) . '</td></tr>';
		}
		echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'acr_assistant_save' );
		echo '<input type="hidden" name="action" value="acr_assistant_save"><input type="hidden" name="mode" value="' . esc_attr( $mode ) . '"><input type="hidden" name="accueil" value="' . esc_attr( $o['accueil'] ) . '"><input type="hidden" name="clear_log" value="1">';
		submit_button( 'Vider le journal', 'secondary' );
		echo '</form>';
	}
	echo '<p class="description">Le journal garde les 150 dernières questions, sans adresse IP ni donnée personnelle saisie par le visiteur au-delà de sa question.</p></div>';
}
