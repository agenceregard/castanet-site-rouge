<?php
/**
 * Template Name: Classement (FFR)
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
		<!--ffr:classement:<?php echo esc_attr( $key ); ?>--><?php acr_render_team_tabs( $key, get_permalink() ); ?>
		<?php if ( $team ) : ?>
			<h2 class="s-title"><?php echo esc_html( $team['label'] . ' · ' . $team['competition'] ); ?></h2>
			<?php if ( ! empty( $team['classement_final'] ) ) : ?><p class="upd"><?php echo esc_html( 'Classement final de la ' . lcfirst( $team['classement_phase'] ?: 'phase de poule' ) . ( 'Phases finales' === ( $team['phase'] ?? '' ) ? '. L\'équipe dispute maintenant les phases finales : les matchs sont dans le calendrier.' : '.' ) ); ?></p><?php endif; ?>
			<?php acr_render_rank( $team['classement'] ); ?>
			<p class="upd"><?php echo esc_html( acr_ffr_updated_text() ); ?><?php if ( ! empty( $team['classement_url'] ) ) : ?> · Source : <a href="<?php echo esc_url( $team['classement_url'] ); ?>" target="_blank" rel="noopener">Mon Club House (FFR)</a><?php endif; ?></p>
		<?php else : ?>
			<p>Le classement sera bientôt disponible.</p>
		<?php endif; ?>
	<!--/ffr--></div></section>
	<?php
endwhile;
get_footer();
