<?php
/**
 * Champs simples dans l'administration (sans extension) :
 * fiche joueur/staff, partenaire, et réglages d'affichage des pages équipes.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function acr_membre_fields() {
	return array(
		'acr_date_naissance' => 'Date de naissance',
		'acr_lieu_naissance' => 'Lieu de naissance',
		'acr_taille'         => 'Taille (ex. 1,82 m)',
		'acr_poids'          => 'Poids (ex. 95 kg)',
		'acr_arrivee'        => 'Au club depuis',
		'acr_club_precedent' => 'Club précédent',
	);
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'acr_membre_box', 'Fiche', 'acr_membre_box', 'acr_membre', 'normal', 'high' );
	add_meta_box( 'acr_partenaire_box', 'Informations du partenaire', 'acr_partenaire_box', 'acr_partenaire', 'normal', 'high' );
	add_meta_box( 'acr_page_box', 'Affichage de la page (thème ACR)', 'acr_page_box', 'page', 'side', 'default' );
} );

function acr_membre_box( $post ) {
	wp_nonce_field( 'acr_save', 'acr_nonce' );
	$type = acr_membre_type( $post->ID );
	$role = get_post_meta( $post->ID, 'acr_role', true );
	echo '<p><label><strong>Type</strong><br><select name="acr_type" id="acr_type"><option value="joueur"' . selected( $type, 'joueur', false ) . '>Joueur</option><option value="staff"' . selected( $type, 'staff', false ) . '>Staff / encadrement</option></select></label></p>';
	echo '<p><label><strong>Poste (joueur)</strong><br><select name="acr_poste"><option value="">—</option>';
	foreach ( array_keys( acr_postes() ) as $p ) {
		echo '<option' . selected( $role, $p, false ) . '>' . esc_html( $p ) . '</option>';
	}
	echo '</select></label></p>';
	echo '<p><label><strong>Fonction (staff)</strong><br><input type="text" class="widefat" name="acr_fonction" value="' . esc_attr( 'staff' === $type ? $role : '' ) . '" placeholder="ex. Entraîneur des avants"></label></p>';
	echo '<table class="form-table" role="presentation">';
	foreach ( acr_membre_fields() as $k => $label ) {
		echo '<tr><th><label for="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="regular-text" id="' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( get_post_meta( $post->ID, $k, true ) ) . '"></td></tr>';
	}
	echo '</table><p class="description">Cochez l\'équipe dans le bloc « Équipes ». La photo se choisit dans « Photo (format portrait) ». L\'ordre d\'affichage se règle dans « Attributs ».</p>';
}

function acr_partenaire_box( $post ) {
	wp_nonce_field( 'acr_save', 'acr_nonce' );
	$niv = get_post_meta( $post->ID, 'acr_niveau', true ) ?: 'partenaire';
	echo '<p><label><strong>Niveau</strong><br><select name="acr_niveau">';
	foreach ( acr_niveaux_partenaires() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $niv, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></label></p>';
	echo '<p><label><strong>Lien vers le site du partenaire</strong><br><input type="url" class="widefat" name="acr_url" value="' . esc_attr( get_post_meta( $post->ID, 'acr_url', true ) ) . '" placeholder="https://"></label></p>';
	$b = get_post_meta( $post->ID, 'acr_bandeau', true );
	echo '<p><label><input type="checkbox" name="acr_bandeau" value="1"' . checked( '' === $b || '1' === $b, true, false ) . '> Afficher dans le bandeau défilant de l\'accueil (partenaires officiels, institutionnels et majors uniquement)</label></p>';
	echo '<p><label><input type="checkbox" name="acr_une" value="1"' . checked( '1', get_post_meta( $post->ID, 'acr_une', true ), false ) . '> Mettre en avant : seul, centré, en tête de son niveau sur la page Partenaires</label></p>';
	echo '<hr><p><strong>Fiche affichée au clic sur le logo</strong></p>';
	foreach ( acr_fiche_fields() as $k => $f ) {
		$v = get_post_meta( $post->ID, $k, true );
		echo '<p><label>' . esc_html( $f[0] ) . '<br>' . ( 'textarea' === $f[1] ? '<textarea class="widefat" rows="5" name="' . esc_attr( $k ) . '">' . esc_textarea( $v ) . '</textarea>' : '<input type="text" class="widefat" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">' ) . '</label></p>';
	}
	echo '<p class="description">Le logo se choisit dans le bloc « Logo ». L\'ordre se règle dans « Attributs » (plus petit = plus haut). Les champs vides ne s\'affichent pas dans la fiche.</p>';
}

/** Champs de la fiche partenaire (pop-up). */
function acr_fiche_fields() {
	return array(
		'acr_activite'   => array( 'Activité (une ligne)', 'text' ),
		'acr_contact'    => array( 'Contact', 'text' ),
		'acr_texte'      => array( 'Présentation', 'textarea' ),
		'acr_adresse'    => array( 'Adresse', 'text' ),
		'acr_tel'        => array( 'Téléphone', 'text' ),
		'acr_email'      => array( 'E-mail', 'text' ),
		'acr_avantage'   => array( 'Avantage licenciés (carte Club des partenaires)', 'text' ),
	);
}

function acr_page_box( $post ) {
	wp_nonce_field( 'acr_save', 'acr_nonce' );
	$tpl  = get_page_template_slug( $post );
	$team = get_post_meta( $post->ID, 'acr_equipe', true );
	$ffr  = get_post_meta( $post->ID, 'acr_ffr_team', true );
	echo '<p class="description">Utile pour les modèles « Effectif », « Staff », « Calendrier et résultats » et « Classement ».</p>';
	echo '<p><label><strong>Équipe (joueurs & staff)</strong><br><select name="acr_equipe" class="widefat"><option value="">—</option>';
	foreach ( get_terms( array( 'taxonomy' => 'acr_equipe', 'hide_empty' => false ) ) as $t ) {
		echo '<option value="' . esc_attr( $t->slug ) . '"' . selected( $team, $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	echo '</select></label></p>';
	echo '<p><label><strong>Équipe FFR (résultats)</strong><br><select name="acr_ffr_team" class="widefat"><option value="">Toutes les équipes</option>';
	foreach ( acr_ffr_teams() as $k => $t ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $ffr, $k, false ) . '>' . esc_html( $t['label'] ) . '</option>';
	}
	echo '</select></label></p>';
	unset( $tpl );
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['acr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['acr_nonce'] ) ), 'acr_save' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$pt = get_post_type( $post_id );
	$g  = function ( $k ) { return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; };

	if ( 'acr_membre' === $pt ) {
		$type = 'staff' === $g( 'acr_type' ) ? 'staff' : 'joueur';
		update_post_meta( $post_id, 'acr_type', $type );
		update_post_meta( $post_id, 'acr_role', 'staff' === $type ? $g( 'acr_fonction' ) : $g( 'acr_poste' ) );
		foreach ( array_keys( acr_membre_fields() ) as $k ) { update_post_meta( $post_id, $k, $g( $k ) ); }
	}
	if ( 'acr_partenaire' === $pt ) {
		update_post_meta( $post_id, 'acr_niveau', array_key_exists( $g( 'acr_niveau' ), acr_niveaux_partenaires() ) ? $g( 'acr_niveau' ) : 'partenaire' );
		update_post_meta( $post_id, 'acr_url', isset( $_POST['acr_url'] ) ? esc_url_raw( wp_unslash( $_POST['acr_url'] ) ) : '' );
		update_post_meta( $post_id, 'acr_bandeau', isset( $_POST['acr_bandeau'] ) ? '1' : '0' );
		update_post_meta( $post_id, 'acr_une', isset( $_POST['acr_une'] ) ? '1' : '0' );
		foreach ( acr_fiche_fields() as $k => $f ) {
			update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? ( 'textarea' === $f[1] ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ) : '' );
		}
	}
	if ( 'page' === $pt ) {
		update_post_meta( $post_id, 'acr_equipe', $g( 'acr_equipe' ) );
		update_post_meta( $post_id, 'acr_ffr_team', $g( 'acr_ffr_team' ) );
	}
} );
