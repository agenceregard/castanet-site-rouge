<?php
/**
 * Template Name: Photos et vidéos
 * Affiche uniquement le contenu de la page (galeries photos, vidéos, liens d'albums ajoutés par le club).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	?>
	<section class="content"><div class="wrap">
		<?php if ( trim( get_the_content() ) ) { echo '<div class="prose">'; the_content(); echo '</div>'; } ?>
	</div></section>
	<?php
endwhile;
get_footer();
