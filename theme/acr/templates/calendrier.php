<?php
/**
 * Template Name: Calendrier et résultats (FFR)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	$key  = acr_current_ffr_key();
	$team = acr_ffr_team( $key );
	?>
	<section class="content"><div class="wrap">
		<?php if ( trim( get_the_content() ) ) { echo '<div class="prose">'; the_content(); echo '</div>'; } ?>
		<!--ffr:calendrier:<?php echo esc_attr( $key ); ?>--><?php acr_render_team_tabs( $key, get_permalink() ); ?>
		<?php if ( $team ) : ?>
			<h2 class="s-title"><?php echo esc_html( $team['label'] ); ?></h2>
			<?php acr_render_calendar( $team['matchs'] ); ?>
		<?php else : ?>
			<p>Le calendrier sera bientôt disponible.</p>
		<?php endif; ?>
		<p class="upd"><?php echo esc_html( acr_ffr_updated_text() ); ?> · Source : <a href="https://monclubhouse.ffr.fr/clubs/<?php echo esc_attr( acr_opt( 'ffr_club', 'avenir-castaneen' ) ); ?>/calendrier-resultats" target="_blank" rel="noopener">Mon Club House (FFR)</a></p>
	<!--/ffr--></div></section>
	<?php
endwhile;
get_footer();
