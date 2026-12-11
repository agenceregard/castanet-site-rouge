<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
acr_page_head( 'Page introuvable' );
?>
<section class="content"><div class="wrap prose">
	<p class="lead">Cette page n'existe pas ou a été déplacée.</p>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l'accueil</a></p>
</div></section>
<?php
get_footer();
