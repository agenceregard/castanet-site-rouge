<?php
/**
 * Types de contenus : Joueurs & staff, Partenaires, et la taxonomie Équipes.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Postes dans l'ordre d'affichage de l'effectif (singulier => titre de groupe). */
function acr_postes() {
	return array(
		'Pilier'           => 'Piliers',
		'Talonneur'        => 'Talonneurs',
		'Deuxième ligne'   => 'Deuxième ligne',
		'Troisième ligne'  => 'Troisième ligne',
		'Demi de mêlée'    => 'Demis de mêlée',
		"Demi d'ouverture" => "Demis d'ouverture",
		'Centre'           => 'Centres',
		'Ailier'           => 'Ailiers',
		'Arrière'          => 'Arrières',
	);
}

function acr_niveaux_partenaires() {
	return array(
		'officiel'       => 'Partenaires officiels',
		'institutionnel' => 'Institutionnels',
		'majeur'         => 'Majors',
		'premium'        => 'Premium',
		'partenaire'     => 'Partenaires',
	);
}

add_action( 'init', function () {
	register_taxonomy( 'acr_equipe', array( 'acr_membre' ), array(
		'labels'            => array(
			'name'          => 'Équipes',
			'singular_name' => 'Équipe',
			'add_new_item'  => 'Ajouter une équipe',
			'search_items'  => 'Rechercher une équipe',
			'all_items'     => 'Toutes les équipes',
			'edit_item'     => "Modifier l'équipe",
		),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
	) );

	register_post_type( 'acr_membre', array(
		'labels'        => array(
			'name'               => 'Joueurs & staff',
			'singular_name'      => 'Joueur ou membre du staff',
			'add_new'            => 'Ajouter',
			'add_new_item'       => 'Ajouter un joueur ou un membre du staff',
			'edit_item'          => 'Modifier la fiche',
			'all_items'          => 'Joueurs & staff',
			'search_items'       => 'Rechercher',
			'not_found'          => 'Aucune fiche pour le moment.',
			'featured_image'     => 'Photo (format portrait)',
			'set_featured_image' => 'Choisir la photo',
		),
		'public'        => true,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'joueur' ),
		'menu_icon'     => 'dashicons-groups',
		'menu_position' => 6,
		'supports'      => array( 'title', 'thumbnail', 'editor', 'page-attributes' ),
		'show_in_rest'  => true,
	) );

	register_post_type( 'acr_partenaire', array(
		'labels'        => array(
			'name'               => 'Partenaires',
			'singular_name'      => 'Partenaire',
			'add_new'            => 'Ajouter',
			'add_new_item'       => 'Ajouter un partenaire',
			'edit_item'          => 'Modifier le partenaire',
			'all_items'          => 'Tous les partenaires',
			'not_found'          => 'Aucun partenaire.',
			'featured_image'     => 'Logo',
			'set_featured_image' => 'Choisir le logo',
		),
		'public'              => false,
		'show_ui'             => true,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-heart',
		'menu_position'       => 7,
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
} );

/** Type d'une fiche : joueur ou staff. */
function acr_membre_type( $id ) {
	return 'staff' === get_post_meta( $id, 'acr_type', true ) ? 'staff' : 'joueur';
}

/** Page « Effectif » ou « Staff » qui affiche une équipe donnée. */
function acr_page_for_team( $team_slug, $type = 'joueur' ) {
	$tpl = 'staff' === $type ? 'templates/staff.php' : 'templates/effectif.php';
	$q   = get_posts( array(
		'post_type'   => 'page',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_query'  => array(
			'relation' => 'AND',
			array( 'key' => '_wp_page_template', 'value' => $tpl ),
			array( 'key' => 'acr_equipe', 'value' => $team_slug ),
		),
	) );
	return $q ? $q[0] : 0;
}

/** Colonnes utiles dans la liste des partenaires. */
add_filter( 'manage_acr_partenaire_posts_columns', function ( $cols ) {
	$new = array( 'cb' => $cols['cb'], 'acr_logo' => 'Logo', 'title' => 'Nom', 'acr_niveau' => 'Niveau', 'acr_bandeau' => 'Bandeau', 'date' => $cols['date'] );
	return $new;
} );
add_action( 'manage_acr_partenaire_posts_custom_column', function ( $col, $id ) {
	if ( 'acr_logo' === $col ) { echo get_the_post_thumbnail( $id, array( 80, 50 ), array( 'style' => 'max-width:80px;height:auto' ) ); }
	if ( 'acr_niveau' === $col ) { $n = acr_niveaux_partenaires(); $v = get_post_meta( $id, 'acr_niveau', true ); echo esc_html( $n[ $v ] ?? '' ); }
	if ( 'acr_bandeau' === $col ) { echo get_post_meta( $id, 'acr_bandeau', true ) ? 'Oui' : 'Non'; }
}, 10, 2 );

add_filter( 'manage_acr_membre_posts_columns', function ( $cols ) {
	$cols = array_slice( $cols, 0, 2, true ) + array( 'acr_type' => 'Type', 'acr_role' => 'Poste / fonction' ) + array_slice( $cols, 2, null, true );
	return $cols;
} );
add_action( 'manage_acr_membre_posts_custom_column', function ( $col, $id ) {
	if ( 'acr_type' === $col ) { echo 'staff' === acr_membre_type( $id ) ? 'Staff' : 'Joueur'; }
	if ( 'acr_role' === $col ) { echo esc_html( get_post_meta( $id, 'acr_role', true ) ); }
}, 10, 2 );
