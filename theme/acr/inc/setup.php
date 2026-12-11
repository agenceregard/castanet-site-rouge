<?php
/**
 * Réglages de base du thème, styles et scripts.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'acr' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );
	add_image_size( 'acr-portrait', 450, 600, true );
	add_image_size( 'acr-card', 800, 500, true );
	add_post_type_support( 'page', 'excerpt' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'acr-fonts', 'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Source+Sans+3:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'acr-maquette', ACR_URI . '/assets/css/maquette.css', array(), ACR_VERSION );
	wp_enqueue_style( 'acr-wp', ACR_URI . '/assets/css/wp.css', array( 'acr-maquette' ), ACR_VERSION );
	wp_enqueue_script( 'acr', ACR_URI . '/assets/js/site.js', array(), ACR_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	// Pas d'emoji ni de styles de blocs inutiles côté public.
	wp_dequeue_style( 'classic-theme-styles' );
} );

add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<meta name="theme-color" content="#DC2626">' . "\n";
	// Favicon du club, sauf si une icône de site est choisie dans Apparence › Personnaliser.
	if ( ! has_site_icon() ) {
		$f = ACR_URI . '/assets/favicon/';
		echo '<link rel="icon" href="' . esc_url( $f . 'favicon.ico' ) . '" sizes="48x48">' . "\n";
		echo '<link rel="icon" type="image/png" href="' . esc_url( $f . 'icon-32.png' ) . '" sizes="32x32">' . "\n";
		echo '<link rel="icon" type="image/png" href="' . esc_url( $f . 'icon-192.png' ) . '" sizes="192x192">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $f . 'apple-touch-icon.png' ) . '">' . "\n";
	}
}, 1 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/** Classe utile pour le CSS : personne connectée (encadrés « À compléter »). */
add_filter( 'body_class', function ( $c ) {
	if ( current_user_can( 'edit_posts' ) ) { $c[] = 'acr-editor'; }
	// Pages de texte et articles : colonne centrée, titre aligné sur la colonne (comme les pages de texte de Vannes).
	if ( is_singular( 'post' ) || ( is_page() && ! is_front_page() && ! get_page_template_slug() && trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) ) { $c[] = 'acr-narrow'; }
	if ( is_page_template( array( 'templates/rejoindre.php', 'templates/contacts.php', 'templates/newsletter.php' ) ) ) { $c[] = 'acr-narrow'; $c[] = 'acr-join'; }
	// La classe « page » est réservée au conteneur du contenu (styles de la maquette).
	return array_values( array_diff( $c, array( 'page' ) ) );
} );

/** Extrait plus court et sans « [...] ». */
add_filter( 'excerpt_length', function () { return 28; } );
add_filter( 'excerpt_more', function () { return '…'; } );

/** Le fichier SVG des icônes, inséré une fois au début de la page. */
add_action( 'wp_body_open', function () {
	include ACR_DIR . '/sprite.svg.php';
} );

/* Motion design d'ouverture : une seule lecture par session (voir parts/intro.php). */
function acr_intro_enabled() {
	return ! is_admin() && ! is_customize_preview() && apply_filters( 'acr_show_intro', true );
}
add_action( 'wp_head', function () {
	if ( acr_intro_enabled() ) {
		echo "<script>try{if(sessionStorage.getItem('acrIntro'))document.documentElement.classList.add('acr-intro-seen')}catch(e){}</script>\n";
	}
}, 1 );
add_action( 'wp_body_open', function () {
	if ( acr_intro_enabled() ) {
		get_template_part( 'parts/intro' );
	}
}, 1 );
