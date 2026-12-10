<?php
/**
 * Template Name: Nous rejoindre (rubrique)
 * Page d'entrée de la rubrique : pourquoi nous rejoindre, quatre façons de rejoindre
 * le club, coordonnées et formulaire de contact intégré au site.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head( null, has_excerpt() ? get_the_excerpt() : '' );
	$home  = home_url( '/' );
	$link  = function ( $path, $fallback ) use ( $home ) {
		$p = get_page_by_path( $path );
		return $p ? get_permalink( $p ) : $home . $fallback;
	};
	$cards = array(
		array( 'Jouer au rugby', 'Séniors, Académie, CEL : rejoindre une équipe et s\'inscrire au club.', $link( 'nous-rejoindre/inscriptions', 'nous-rejoindre/inscriptions/' ), 'S\'inscrire' ),
		array( 'École de rugby', 'De 5 à 14 ans, pour découvrir le rugby et grandir avec ses valeurs.', $link( 'ecole-de-rugby', 'ecole-de-rugby/' ), 'Découvrir' ),
		array( 'Devenir bénévole', 'Accueil, buvette, logistique, encadrement : donner un peu de son temps.', $link( 'le-club/devenir-benevole', 'le-club/devenir-benevole/' ), 'En savoir plus' ),
		array( 'Devenir partenaire', 'Associer votre entreprise au club et rejoindre plus de 60 partenaires.', $link( 'partenaires/devenir-partenaire', 'partenaires/devenir-partenaire/' ), 'Nos formules' ),
	);
	?>
	<section class="content join"><div class="wrap"><div class="join-col">
		<?php if ( trim( get_the_content() ) ) : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>

		<h2 class="s-title">Comment nous rejoindre ?</h2>
		<div class="join-grid">
			<?php foreach ( $cards as $i => $c ) : ?>
				<a class="join-card" href="<?php echo esc_url( $c[2] ); ?>">
					<span class="jc-num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<b><?php echo esc_html( $c[0] ); ?></b>
					<small><?php echo esc_html( $c[1] ); ?></small>
					<span class="jc-go"><?php echo esc_html( $c[3] ); ?> <span aria-hidden="true">→</span></span>
				</a>
			<?php endforeach; ?>
		</div>

		<h2 class="s-title" id="coordonnees">Horaires et contacts</h2>
		<div class="join-info">
			<p><b>Adresse</b><?php echo esc_html( acr_url( 'adresse' ) ); ?></p>
			<p><b>Téléphone</b><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', acr_url( 'contact_tel' ) ) ); ?>"><?php echo esc_html( acr_url( 'contact_tel' ) ); ?></a></p>
			<p><b>E-mail</b><a href="mailto:<?php echo esc_attr( acr_url( 'contact_email' ) ); ?>"><?php echo esc_html( acr_url( 'contact_email' ) ); ?></a></p>
		</div>
		<p class="join-more"><a class="lnk" href="<?php echo esc_url( $link( 'nous-rejoindre/horaires-et-contacts', 'nous-rejoindre/horaires-et-contacts/' ) ); ?>">Tous les contacts par catégorie</a></p>

		<h2 class="s-title" id="contact-form">Nous écrire</h2>
		<?php acr_contact_form(); ?>
	</div></div></section>
	<?php
endwhile;
get_footer();
