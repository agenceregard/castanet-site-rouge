<?php
/**
 * Page « Réglages ACR » : liens, contacts, réseaux, FFR et contenu de départ.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function acr_settings_fields() {
	return array(
		'Liens du club'   => array(
			'boutique_url'      => array( 'Boutique en ligne (lien HelloAsso)', 'https://www.helloasso.com/associations/avenir-castaneen-rugby' ),
			'don_url'           => array( 'Faire un don (lien)', 'https://www.helloasso.com/associations/avenir-castaneen-rugby' ),
			'rejoindre_url'     => array( 'Bouton « Nous rejoindre » (lien)', '' ),
		),
		'Contacts'        => array(
			'contact_email'     => array( 'E-mail de contact', 'contact@avenir-castaneen.fr' ),
			'contact_tel'       => array( 'Téléphone', '05 62 71 25 15' ),
			'partenaires_email' => array( 'E-mail partenariats', 'partenaires@avenir-castaneen.fr' ),
			'communication_email' => array( 'E-mail communication', 'communication@avenir-castaneen.fr' ),
			'adresse'           => array( 'Adresse du stade', 'Complexe sportif du Lautard, 31320 Castanet-Tolosan' ),
		),
		'Contacts par sujet (utilisés par l\'assistant ; vide = e-mail de contact)' => array(
			'contact_inscriptions' => array( 'Inscriptions et licences', '' ),
			'contact_edr'          => array( 'École de rugby', 'ecole@avenir-castaneen.fr' ),
			'contact_sportif'      => array( 'Équipes, matchs et Académie', '' ),
			'contact_benevolat'    => array( 'Bénévolat et événements', '' ),
		),
		'Réseaux sociaux' => array(
			'instagram'         => array( 'Instagram', 'https://www.instagram.com/avenir_castaneen_rugby/' ),
			'facebook'          => array( 'Facebook', 'https://www.facebook.com/profile.php?id=100063654876365' ),
			'youtube'           => array( 'YouTube', 'https://www.youtube.com/@avenircastaneen1828' ),
		),
		'Résultats FFR'   => array(
			'ffr_club'          => array( 'Identifiant du club sur Mon Club House', 'avenir-castaneen' ),
			'ffr_main'          => array( "Équipe affichée sur l'accueil (clé)", 'federale-2' ),
			'ffr_alert_email'   => array( 'E-mail prévenu si la FFR ne répond plus', '' ),
		),
	);
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Réglages ACR', 'Réglages ACR', 'manage_options', 'acr-reglages', 'acr_settings_page', 'dashicons-shield', 3 );
} );

add_action( 'admin_init', function () {
	register_setting( 'acr_settings', 'acr_settings', array(
		'sanitize_callback' => function ( $in ) {
			$out = array();
			foreach ( acr_settings_fields() as $fields ) {
				foreach ( $fields as $k => $f ) {
					$v = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
					$out[ $k ] = ( false !== strpos( $k, 'url' ) || in_array( $k, array( 'instagram', 'facebook', 'youtube' ), true ) ) ? esc_url_raw( $v ) : sanitize_text_field( $v );
				}
			}
			return $out;
		},
	) );
} );

function acr_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$status = acr_ffr_status();
	echo '<div class="wrap"><h1>Réglages ACR</h1>';
	if ( isset( $_GET['acr_msg'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['acr_msg'] ) ) ) . '</p></div>'; // phpcs:ignore
	}

	// FFR.
	echo '<h2>Résultats FFR</h2><table class="widefat striped" style="max-width:900px"><tbody>';
	echo '<tr><td style="width:280px">Dernière mise à jour réussie</td><td>' . esc_html( $status['ok'] ? wp_date( 'j F Y à H:i', $status['ok'] ) : 'jamais (données de départ affichées)' ) . '</td></tr>';
	echo '<tr><td>Dernier essai</td><td>' . esc_html( $status['try'] ? wp_date( 'j F Y à H:i', $status['try'] ) : '—' ) . '</td></tr>';
	echo '<tr><td>Dernière erreur</td><td>' . esc_html( $status['error'] ?: 'aucune' ) . '</td></tr>';
	echo '<tr><td>Prochaine mise à jour automatique</td><td>' . esc_html( ( $n = wp_next_scheduled( 'acr_ffr_refresh' ) ) ? wp_date( 'j F Y à H:i', $n ) : 'non planifiée' ) . '</td></tr>';
	echo '<tr><td>Équipes trouvées</td><td>' . esc_html( implode( ', ', array_map( function ( $t ) { return $t['label'] . ' (' . count( $t['matchs'] ) . ' matchs, ' . count( $t['classement'] ) . ' clubs au classement)'; }, acr_ffr_data()['equipes'] ) ) ) . '</td></tr>';
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0 30px">';
	wp_nonce_field( 'acr_ffr_now' );
	echo '<input type="hidden" name="action" value="acr_ffr_now"><button class="button button-primary">Mettre à jour les résultats maintenant</button></form>';

	// Réglages.
	echo '<form method="post" action="options.php">';
	settings_fields( 'acr_settings' );
	foreach ( acr_settings_fields() as $section => $fields ) {
		echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $k => $f ) {
			echo '<tr><th><label for="acr_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td><input class="regular-text" id="acr_' . esc_attr( $k ) . '" name="acr_settings[' . esc_attr( $k ) . ']" value="' . esc_attr( acr_opt( $k, $f[1] ) ) . '"></td></tr>';
		}
		echo '</table>';
	}
	echo '<p class="description">Clés des équipes FFR : ' . esc_html( implode( ', ', array_keys( acr_ffr_teams() ) ) ) . '.</p>';
	submit_button( 'Enregistrer les réglages' );
	echo '</form>';

	// Contenu de départ.
	echo '<hr><h2>Contenu de départ</h2><p>Crée les pages et les menus de la maquette, les 66 partenaires avec leurs logos, l\'organigramme, les équipes et des exemples d\'actualités. À utiliser une seule fois, sur un site neuf. Les pages déjà présentes (même adresse) ne sont pas recréées.</p>';
	echo '<p>État : <strong>' . ( get_option( 'acr_seeded' ) ? 'déjà installé le ' . esc_html( wp_date( 'j F Y', (int) get_option( 'acr_seeded' ) ) ) : 'pas encore installé' ) . '</strong></p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'acr_seed' );
	echo '<input type="hidden" name="action" value="acr_seed"><button class="button">Installer le contenu de départ</button></form>';
	echo '</div>';
}

/** Raccourcis utiles en haut à droite du tableau de bord. */
function acr_url( $key ) {
	$defaults = array();
	foreach ( acr_settings_fields() as $fields ) { foreach ( $fields as $k => $f ) { $defaults[ $k ] = $f[1]; } }
	return acr_opt( $key, $defaults[ $key ] ?? '' );
}
