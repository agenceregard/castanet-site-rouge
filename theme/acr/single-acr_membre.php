<?php
/**
 * Fiche d'un joueur ou d'un membre du staff.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	$role = get_post_meta( get_the_ID(), 'acr_role', true );
	$eq   = get_the_terms( get_the_ID(), 'acr_equipe' );
	$back = ( $eq && ! is_wp_error( $eq ) ) ? acr_page_for_team( $eq[0]->slug, acr_membre_type( get_the_ID() ) ) : 0;
	?>
	<section class="content"><div class="wrap">
		<div class="fiche">
			<?php echo has_post_thumbnail() ? get_the_post_thumbnail( null, 'acr-portrait', array( 'class' => 'pimg big', 'alt' => get_the_title() ) ) : '<span class="pimg big" aria-hidden="true"></span>'; // phpcs:ignore ?>
			<div>
				<?php if ( $role ) : ?><small class="role"><?php echo esc_html( $role ); ?></small><?php endif; ?>
				<dl>
					<?php
					$rows = array( 'acr_date_naissance' => 'Date de naissance', 'acr_lieu_naissance' => 'Lieu de naissance' );
					$rows = $rows + ( 'staff' === acr_membre_type( get_the_ID() ) ? array() : array( '_poste' => 'Poste', 'acr_taille' => 'Taille', 'acr_poids' => 'Poids' ) ) + array( 'acr_arrivee' => 'Au club depuis', 'acr_club_precedent' => 'Club précédent' );
					foreach ( $rows as $k => $label ) {
						$v = '_poste' === $k ? $role : get_post_meta( get_the_ID(), $k, true );
						if ( '' === (string) $v ) { continue; }
						echo '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
					}
					?>
				</dl>
				<?php if ( trim( get_the_content() ) ) : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>
				<?php if ( $back ) : ?><a class="btn" href="<?php echo esc_url( get_permalink( $back ) ); ?>">Retour à <?php echo esc_html( mb_strtolower( get_the_title( $back ) ) ); ?></a><?php endif; ?>
			</div>
		</div>
	</div></section>
	<?php
endwhile;
get_footer();
