<?php
/**
 * Affichage des joueurs et du staff.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Fiches d'une équipe, par type (joueur / staff). */
function acr_team_members( $team_slug, $type ) {
	if ( ! $team_slug ) { return array(); }
	return get_posts( array(
		'post_type'   => 'acr_membre',
		'numberposts' => -1,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'tax_query'   => array( array( 'taxonomy' => 'acr_equipe', 'field' => 'slug', 'terms' => $team_slug ) ),
		'meta_query'  => 'staff' === $type
			? array( array( 'key' => 'acr_type', 'value' => 'staff' ) )
			: array( 'relation' => 'OR', array( 'key' => 'acr_type', 'value' => 'joueur' ), array( 'key' => 'acr_type', 'compare' => 'NOT EXISTS' ) ),
	) );
}

/** Carte portrait. */
function acr_member_card( $p ) {
	$img = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'acr-portrait', array( 'class' => 'pimg', 'alt' => '', 'loading' => 'lazy' ) ) : '<span class="pimg" aria-hidden="true"></span>';
	echo '<a class="pcard" href="' . esc_url( get_permalink( $p ) ) . '">' . $img . '<span class="pinfo"><small>' . esc_html( get_post_meta( $p->ID, 'acr_role', true ) ) . '</small><b>' . esc_html( get_the_title( $p ) ) . '</b><i>Voir la fiche</i></span></a>'; // phpcs:ignore
}

/** Contenu d'une page Effectif ou Staff. */
function acr_render_team_page( $type ) {
	$team    = get_post_meta( get_the_ID(), 'acr_equipe', true );
	$members = acr_team_members( $team, $type );
	if ( trim( get_the_content() ) ) { echo '<div class="prose">'; the_content(); echo '</div>'; }
	if ( ! $team ) {
		echo acr_todo( 'choisissez l\'équipe à afficher dans le bloc « Affichage de la page (thème ACR) » à droite de l\'éditeur.' ); // phpcs:ignore
		return;
	}
	if ( ! $members ) {
		echo acr_todo( 'ajoutez les fiches dans <a href="' . esc_url( admin_url( 'post-new.php?post_type=acr_membre' ) ) . '">Joueurs &amp; staff</a> : nom, ' . ( 'staff' === $type ? 'fonction' : 'poste' ) . ', photo au format portrait, et cochez l\'équipe.' ); // phpcs:ignore
		echo '<p>' . ( 'staff' === $type ? 'Le staff' : 'L\'effectif' ) . ' sera bientôt en ligne.</p>';
		return;
	}
	if ( 'staff' === $type ) {
		echo '<div class="pgrid">';
		foreach ( $members as $p ) { acr_member_card( $p ); }
		echo '</div>';
		return;
	}
	$groups = array();
	foreach ( $members as $p ) { $groups[ get_post_meta( $p->ID, 'acr_role', true ) ][] = $p; }
	$order = acr_postes();
	foreach ( $order as $poste => $label ) {
		if ( empty( $groups[ $poste ] ) ) { continue; }
		echo '<h2 class="s-title">' . esc_html( $label ) . '</h2><div class="pgrid">';
		foreach ( $groups[ $poste ] as $p ) { acr_member_card( $p ); }
		echo '</div>';
		unset( $groups[ $poste ] );
	}
	if ( $groups ) {
		echo '<h2 class="s-title">Autres joueurs</h2><div class="pgrid">';
		foreach ( $groups as $list ) { foreach ( $list as $p ) { acr_member_card( $p ); } }
		echo '</div>';
	}
}
