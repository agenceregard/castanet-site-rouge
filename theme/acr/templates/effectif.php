<?php
/**
 * Template Name: Effectif d'une équipe
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	echo '<section class="content"><div class="wrap">';
	acr_render_team_page( 'joueur' );
	echo '</div></section>';
endwhile;
get_footer();
