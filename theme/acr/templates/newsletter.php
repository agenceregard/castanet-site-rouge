<?php
/**
 * Template Name: Newsletter (inscription)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	?>
	<section class="content"><div class="wrap">
		<div class="prose"><?php the_content(); ?></div>
		<div class="join-col"><h2 class="s-title">Je m'inscris</h2><?php acr_newsletter_form(); ?></div>
		<div class="nl-archive"><?php acr_newsletters_list(); ?></div>
	</div></section>
	<?php
endwhile;
get_footer();
