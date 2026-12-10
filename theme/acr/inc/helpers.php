<?php
/**
 * Fonctions utilitaires.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Réglage du thème (page « Réglages ACR »). */
function acr_opt( $key, $default = '' ) {
	$opts = get_option( 'acr_settings', array() );
	return ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) ? $opts[ $key ] : $default;
}

/** Icône du sprite SVG. */
function acr_icon( $name ) {
	return '<svg class="icon" aria-hidden="true"><use href="#i-' . esc_attr( $name ) . '"/></svg>';
}

function acr_img( $file ) {
	return esc_url( ACR_URI . '/assets/img/' . $file );
}

/** Dates en français, indépendantes de la langue du site. */
function acr_jour_court( $ts ) {
	$j = array( 'Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.' );
	return $j[ (int) wp_date( 'w', $ts ) ];
}
function acr_mois_court( $ts ) {
	$m = array( 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
	return $m[ (int) wp_date( 'n', $ts ) - 1 ];
}
function acr_mois_long( $ts ) {
	$m = array( 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre' );
	return $m[ (int) wp_date( 'n', $ts ) - 1 ];
}
/** Date en français, ex. « 17 juin 2026 », quelle que soit la langue du WordPress. */
function acr_date_fr( $ts ) {
	return wp_date( 'j', $ts ) . ' ' . mb_strtolower( acr_mois_long( $ts ) ) . ' ' . wp_date( 'Y', $ts );
}
function acr_heure( $ts ) {
	return wp_date( 'G', $ts ) . 'h' . wp_date( 'i', $ts );
}
/** « Dim. 8 nov. · 15h15 » */
function acr_date_match( $ts ) {
	return acr_jour_court( $ts ) . ' ' . wp_date( 'j', $ts ) . ' ' . acr_mois_court( $ts ) . ' · ' . acr_heure( $ts );
}

/** Encadré « À fournir » : visible uniquement par les personnes connectées qui peuvent modifier le site. */
function acr_todo( $txt ) {
	if ( ! current_user_can( 'edit_posts' ) ) { return ''; }
	return '<p class="todo"><b>À compléter</b> · ' . wp_kses_post( $txt ) . ' <small>(visible seulement quand vous êtes connecté)</small></p>';
}

/** Fil d'Ariane façon « Accueil > Le club > Histoire ». */
function acr_breadcrumb() {
	$items = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Accueil</a>' );
	if ( is_singular( 'post' ) ) {
		$blog = get_option( 'page_for_posts' );
		if ( $blog ) { $items[] = '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( get_the_title( $blog ) ) . '</a>'; }
		$items[] = '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_singular( 'acr_membre' ) ) {
		$eq = get_the_terms( get_the_ID(), 'acr_equipe' );
		if ( $eq && ! is_wp_error( $eq ) ) {
			$page = acr_page_for_team( $eq[0]->slug, acr_membre_type( get_the_ID() ) );
			$items[] = $page ? '<a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a>' : '<span>' . esc_html( $eq[0]->name ) . '</span>';
		}
		$items[] = '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $anc ) {
			$items[] = '<a href="' . esc_url( get_permalink( $anc ) ) . '">' . esc_html( get_the_title( $anc ) ) . '</a>';
		}
		$items[] = '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_home() ) {
		$items[] = '<span>Actualités</span>';
	} elseif ( is_category() ) {
		$items[] = '<span>Actualités</span>';
		$items[] = '<span>' . esc_html( single_cat_title( '', false ) ) . '</span>';
	} elseif ( is_search() ) {
		$items[] = '<span>Recherche</span>';
	} elseif ( is_404() ) {
		$items[] = '<span>Page introuvable</span>';
	}
	return '<nav class="crumb" aria-label="Fil d\'Ariane">' . implode( ' &gt; ', $items ) . '</nav>';
}

/**
 * En-tête de page intérieure : blanc (titre + fil d'Ariane) ou bandeau photo si la page a une image mise en avant.
 */
function acr_page_head( $title = null, $intro = '' ) {
	$title = null === $title ? get_the_title() : $title;
	$photo = ( is_page() && has_post_thumbnail() ) ? get_the_post_thumbnail_url( null, 'full' ) : '';
	if ( $photo ) {
		echo '<header class="ph-img"><img src="' . esc_url( $photo ) . '" alt="" aria-hidden="true"><div class="wrap"><h1>' . esc_html( $title ) . '</h1>';
		if ( $intro ) { echo '<p>' . esc_html( $intro ) . '</p>'; }
		echo '</div></header><div class="ph-crumb"><div class="wrap">' . acr_breadcrumb() . '</div></div>'; // phpcs:ignore
		return;
	}
	echo '<header class="ph-plain"><div class="wrap">' . acr_breadcrumb() . '<h1>' . esc_html( $title ) . '</h1></div></header>'; // phpcs:ignore
}

/** Catégorie principale d'un article (hors « Brèves »). */
function acr_main_cat( $post_id = null ) {
	$cats = get_the_category( $post_id );
	foreach ( $cats as $c ) {
		if ( 'breves' !== $c->slug && 'non-classe' !== $c->slug && 'uncategorized' !== $c->slug ) { return $c; }
	}
	return $cats ? $cats[0] : null;
}

/** Carte d'actualité avec image au-dessus (liste Actualités). */
function acr_news_card( $post_id ) {
	$cat = acr_main_cat( $post_id );
	$img = get_the_post_thumbnail( $post_id, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
	echo '<a class="ncard2" href="' . esc_url( get_permalink( $post_id ) ) . '" data-cat="' . esc_attr( $cat ? $cat->slug : '' ) . '">';
	echo '<span class="im">' . ( $img ? $img : '<img src="' . acr_img( 'hero-lautard.jpg' ) . '" alt="" loading="lazy">' ) . '</span>'; // phpcs:ignore
	echo '<small>' . esc_html( $cat ? $cat->name : '' ) . ' · ' . esc_html( acr_date_fr( get_post_timestamp( $post_id ) ) ) . '</small>';
	echo '<h3>' . esc_html( get_the_title( $post_id ) ) . '</h3></a>';
}

/** Page « Le club › Organigramme » (le bandeau logo n'apparaît que là). */
function acr_is_org_page() {
	return is_page() && 'le-club/organigramme' === get_page_uri( get_queried_object_id() );
}

/**
 * Bandeau de l'organigramme : logo officiel au centre, cinq bandes rouges
 * parallèles et symétriques de chaque côté, identiques à celles du bandeau
 * de Vannes (proportions, coupe en biais, escalier) mais en rouge Castanet.
 */
function acr_org_banner() {
	$bands = str_repeat( '<i></i>', 5 );
	echo '<div class="org-band"><span class="ob-side ob-l" aria-hidden="true">' . $bands . '</span>'; // phpcs:ignore
	echo '<span class="ob-logo"><img src="' . esc_url( ACR_URI . '/assets/img/logo-rouge.png' ) . '" width="360" height="360" alt="Avenir Castanéen Rugby"></span>';
	echo '<span class="ob-side ob-r" aria-hidden="true">' . $bands . '</span></div>'; // phpcs:ignore
}


/**
 * Logo de partenaire cliquable : ouvre la fiche (pop-up) au lieu du site.
 * Sans JavaScript, le lien mène au site du partenaire s'il y en a un.
 */
function acr_partner_tile( $p, $size = 'medium', $hidden = false ) {
	$title = get_the_title( $p );
	$url   = get_post_meta( $p->ID, 'acr_url', true );
	$niv   = acr_niveaux_partenaires()[ get_post_meta( $p->ID, 'acr_niveau', true ) ] ?? '';
	$img   = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, $size, array( 'alt' => $hidden ? '' : $title, 'loading' => 'lazy' ) ) : '<b>' . esc_html( $title ) . '</b>';
	$data  = array( 'nom' => $title, 'niveau' => $niv, 'logo' => has_post_thumbnail( $p ) ? get_the_post_thumbnail_url( $p, 'medium' ) : '', 'url' => $url );
	foreach ( array_keys( acr_fiche_fields() ) as $k ) { $data[ substr( $k, 4 ) ] = (string) get_post_meta( $p->ID, $k, true ); }
	$attr = ' class="pfiche" data-fiche="' . esc_attr( wp_json_encode( $data ) ) . '" title="' . esc_attr( $title ) . '"' . ( $hidden ? ' aria-hidden="true" tabindex="-1"' : ' aria-haspopup="dialog"' );
	return '<a href="' . esc_url( $url ?: '#fiche' ) . '"' . $attr . '>' . $img . '</a>';
}

/** Fenêtre de fiche partenaire, une seule par page (remplie en JavaScript). */
add_action( 'wp_footer', function () {
	echo '<dialog id="acr-fiche" class="fiche-dlg" aria-labelledby="acr-fiche-t"><div class="fiche-in"><button type="button" class="fiche-x" aria-label="Fermer">&times;</button><div class="fiche-logo"></div><p class="fiche-niv"></p><h2 id="acr-fiche-t"></h2><p class="fiche-act"></p><div class="fiche-txt"></div><ul class="fiche-infos"></ul><p class="fiche-av"></p><p class="fiche-go"><a class="btn" target="_blank" rel="noopener">Voir le site internet</a></p></div></dialog>';
} );
