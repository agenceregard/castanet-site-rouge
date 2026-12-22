<?php
/**
 * En-tête : barre du haut, menu gauche / logo / menu droite, menu mobile.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$acr_key = is_front_page() ? 'home' : ( is_page_template( 'templates/partenaires.php' ) ? 'partenaires' : ( is_page() ? get_post_field( 'post_name' ) : 'x' ) );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Aller au contenu</a>

<div class="topbar">
	<div class="wrap"><?php acr_nav_top(); ?></div>
</div>

<header class="header">
	<div class="wrap">
		<ul class="nav left"><?php acr_nav_desktop( 'gauche' ); ?></ul>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo-center" aria-label="Avenir Castanéen Rugby, accueil">
			<img src="<?php echo acr_img( 'logo-blanc.png' ); // phpcs:ignore ?>" alt="" width="118" height="118">
		</a>
		<ul class="nav right"><?php acr_nav_desktop( 'droite' ); ?></ul>
		<span class="brand-txt">Avenir Castanéen<small>Rugby · depuis 1969</small></span>
		<button class="burger" aria-controls="mnav" aria-expanded="false" aria-label="Ouvrir le menu"><?php echo acr_icon( 'menu' ); // phpcs:ignore ?></button>
	</div>
</header>

<nav class="mnav" id="mnav" aria-label="Menu mobile"><?php acr_nav_mobile(); ?></nav>

<main id="main">
<div class="page" data-page="<?php echo esc_attr( $acr_key ); ?>">
