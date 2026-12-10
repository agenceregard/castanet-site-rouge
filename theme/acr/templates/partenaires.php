<?php
/**
 * Template Name: Nos partenaires (logos par niveau)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head();
	?>
	<section class="partners" id="partenaires"><div class="wrap">
		<?php if ( trim( get_the_content() ) ) : ?><div class="p-intro"><?php the_content(); ?></div><?php endif; ?>
		<?php
		$cls = array( 'officiel' => 'pg-off', 'institutionnel' => 'pg-inst', 'majeur' => 'pg-maj', 'premium' => 'pg-prem', 'partenaire' => 'pg-part' );
		foreach ( acr_niveaux_partenaires() as $niv => $label ) {
			$list = get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'meta_key' => 'acr_niveau', 'meta_value' => $niv ) );
			if ( ! $list ) { continue; }
			echo '<h2 class="s-title p-group">' . esc_html( $label ) . '</h2><div class="plogos ' . esc_attr( $cls[ $niv ] ?? 'pg-part' ) . '">';
			foreach ( $list as $p ) {
				$url = get_post_meta( $p->ID, 'acr_url', true );
				$img = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'medium', array( 'alt' => get_the_title( $p ), 'loading' => 'lazy' ) ) : '<b>' . esc_html( get_the_title( $p ) ) . '</b>';
				echo $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" title="' . esc_attr( get_the_title( $p ) ) . '">' . $img . '</a>' : '<span title="' . esc_attr( get_the_title( $p ) ) . '">' . $img . '</span>'; // phpcs:ignore
			}
			echo '</div>';
		}
		$devenir = get_page_by_path( 'partenaires/devenir-partenaire' );
		?>
		<div class="p-cta"><span>Votre entreprise aux côtés de l'ACR ?</span><a href="<?php echo esc_url( $devenir ? get_permalink( $devenir ) : 'mailto:' . acr_url( 'partenaires_email' ) ); ?>" class="btn">Devenir partenaire</a></div>
	</div></section>
	<?php
endwhile;
get_footer();
