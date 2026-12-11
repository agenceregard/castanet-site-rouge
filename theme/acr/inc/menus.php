<?php
/**
 * Menus : gauche et droite du logo, barre du haut, liens légaux du pied de page.
 * Le menu mobile est construit à partir des menus gauche + droite.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	register_nav_menus( array(
		'gauche' => 'Menu principal — à gauche du logo',
		'droite' => 'Menu principal — à droite du logo',
		'haut'   => 'Barre du haut (accès stade, boutique, don, contact)',
		'legal'  => 'Pied de page — liens légaux',
	) );
} );

/** Arbre des éléments d'un emplacement de menu. */
function acr_menu_tree( $location ) {
	$locs = get_nav_menu_locations();
	if ( empty( $locs[ $location ] ) ) { return array(); }
	$items = wp_get_nav_menu_items( $locs[ $location ] );
	if ( ! $items ) { return array(); }
	_wp_menu_item_classes_by_context( $items );
	$tree = array();
	$by   = array();
	foreach ( $items as $it ) { $it->kids = array(); $by[ $it->ID ] = $it; }
	foreach ( $items as $it ) {
		if ( $it->menu_item_parent && isset( $by[ $it->menu_item_parent ] ) ) { $by[ $it->menu_item_parent ]->kids[] = $it; } else { $tree[] = $it; }
	}
	return $tree;
}

function acr_item_attrs( $it ) {
	$a = ' href="' . esc_url( $it->url ) . '"';
	if ( $it->target ) { $a .= ' target="_blank" rel="noopener"'; }
	if ( in_array( 'current-menu-item', (array) $it->classes, true ) ) { $a .= ' aria-current="page"'; }
	return $a;
}

/** Menu principal (ordinateur). */
function acr_nav_desktop( $location ) {
	foreach ( acr_menu_tree( $location ) as $it ) {
		$cls = array_filter( (array) $it->classes );
		if ( in_array( 'pill', $cls, true ) ) {
			echo '<li><a class="pill red"' . acr_item_attrs( $it ) . '>' . esc_html( $it->title ) . '</a></li>'; // phpcs:ignore
			continue;
		}
		if ( $it->kids ) {
			echo '<li><a href="#" aria-haspopup="true">' . esc_html( $it->title ) . ' ' . acr_icon( 'down' ) . '</a><ul class="drop">'; // phpcs:ignore
			foreach ( $it->kids as $k ) { echo '<li><a' . acr_item_attrs( $k ) . '>' . esc_html( $k->title ) . '</a></li>'; } // phpcs:ignore
			echo '</ul></li>';
		} else {
			echo '<li><a' . acr_item_attrs( $it ) . '>' . esc_html( $it->title ) . '</a></li>'; // phpcs:ignore
		}
	}
}

/** Menu mobile (même contenu, en accordéons). */
function acr_nav_mobile() {
	$pill = null;
	foreach ( array_merge( acr_menu_tree( 'gauche' ), acr_menu_tree( 'droite' ) ) as $it ) {
		if ( in_array( 'pill', (array) $it->classes, true ) ) { $pill = $it; continue; }
		if ( $it->kids ) {
			echo '<details><summary>' . esc_html( $it->title ) . ' ' . acr_icon( 'down' ) . '</summary>'; // phpcs:ignore
			foreach ( $it->kids as $k ) { echo '<a' . acr_item_attrs( $k ) . '>' . esc_html( $k->title ) . '</a>'; } // phpcs:ignore
			echo '</details>';
		} else {
			echo '<a' . acr_item_attrs( $it ) . '>' . esc_html( $it->title ) . '</a>'; // phpcs:ignore
		}
	}
	if ( $pill ) { echo '<a class="btn"' . acr_item_attrs( $pill ) . '>' . esc_html( $pill->title ) . '</a>'; } // phpcs:ignore
}

/** Barre du haut : icône choisie d'après la classe CSS de l'élément (pin, bag, heart, mail). */
function acr_nav_top() {
	$tree = acr_menu_tree( 'haut' );
	if ( ! $tree ) {
		echo '<a href="' . esc_url( home_url( '/le-club/infrastructures/' ) ) . '">' . acr_icon( 'pin' ) . 'Accès stade</a>'; // phpcs:ignore
		echo '<a href="' . esc_url( acr_url( 'boutique_url' ) ) . '" target="_blank" rel="noopener">' . acr_icon( 'bag' ) . 'Boutique</a>'; // phpcs:ignore
		echo '<a href="' . esc_url( acr_url( 'don_url' ) ) . '" target="_blank" rel="noopener">' . acr_icon( 'heart' ) . 'Faire un don</a>'; // phpcs:ignore
		echo '<a href="#contact">' . acr_icon( 'mail' ) . 'Contact</a>'; // phpcs:ignore
		return;
	}
	foreach ( $tree as $it ) {
		$icon = '';
		foreach ( array( 'pin', 'bag', 'heart', 'mail' ) as $i ) { if ( in_array( $i, (array) $it->classes, true ) ) { $icon = acr_icon( $i ); } }
		echo '<a' . acr_item_attrs( $it ) . '>' . $icon . esc_html( $it->title ) . '</a>'; // phpcs:ignore
	}
}

/** Liens légaux du pied de page. */
function acr_nav_legal() {
	$tree = acr_menu_tree( 'legal' );
	foreach ( $tree as $it ) { echo '<a' . acr_item_attrs( $it ) . '>' . esc_html( $it->title ) . '</a>'; } // phpcs:ignore
	echo '<a href="mailto:' . esc_attr( acr_url( 'contact_email' ) ) . '">Contact · ' . esc_html( acr_url( 'contact_tel' ) ) . '</a>';
}
