<?php
/**
 * Template Name: Horaires et contacts
 * Coordonnées du club et tableau des contacts par catégorie (Réglages ACR).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head( null, has_excerpt() ? get_the_excerpt() : '' );
	$mail  = function ( $key ) {
		$m = $key ? acr_url( $key ) : '';
		return is_email( $m ) ? $m : acr_url( 'contact_email' );
	};
	// Responsables repris de l'organigramme du club et du site actuel.
	$rows  = array(
		array( 'Inscriptions et licences', '', 'contact_inscriptions' ),
		array( 'École de rugby (baby rugby à U14)', 'Richard RODRIGUEZ, vice-président en charge de l\'EDR', 'contact_edr' ),
		array( 'Séniors et CEL', 'Yannick RICARDO, manager général et responsable du CEL', 'contact_sportif' ),
		array( 'Académie (cadets et juniors)', 'Richard NIGRIS, coordinateur cadets et juniors', 'contact_sportif' ),
		array( 'Bénévolat et événements', 'Jean-Luc FÉRRE, responsable animation', 'contact_benevolat' ),
		array( 'Partenariats et mécénat', 'Didier DESFOUR, vice-président en charge du partenariat', 'partenaires_email' ),
		array( 'Communication', 'Jean-Marc CHÉRON, responsable communication', 'communication_email' ),
		array( 'Secrétariat du club', 'Marie ALTABAS, administration', 'contact_email' ),
	);
	$hub   = get_page_by_path( 'nous-rejoindre' );
	?>
	<section class="content join"><div class="wrap"><div class="join-col">
		<?php if ( trim( get_the_content() ) ) : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>
		<h2 class="s-title">Le club</h2>
		<div class="join-info">
			<p><b>Adresse</b><?php echo esc_html( acr_url( 'adresse' ) ); ?></p>
			<p><b>Téléphone</b><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', acr_url( 'contact_tel' ) ) ); ?>"><?php echo esc_html( acr_url( 'contact_tel' ) ); ?></a></p>
			<p><b>E-mail</b><a href="mailto:<?php echo esc_attr( acr_url( 'contact_email' ) ); ?>"><?php echo esc_html( acr_url( 'contact_email' ) ); ?></a></p>
		</div>
		<p class="todo"><b>À fournir par le club</b> · horaires d'accueil du secrétariat.</p>
		<p class="join-more">Horaires d'entraînement de l'école de rugby : <a class="lnk" href="<?php echo esc_url( home_url( '/ecole-de-rugby/planning/' ) ); ?>">voir le planning</a>.</p>
		<h2 class="s-title">Contacts par catégorie</h2>
		<div class="tbl-wrap"><table class="acr-table">
			<thead><tr><th scope="col">Catégorie</th><th scope="col">Contact</th><th scope="col">Adresse e-mail</th></tr></thead>
			<tbody>
				<?php foreach ( $rows as $r ) : $m = $mail( $r[2] ); ?>
					<tr><th scope="row"><?php echo esc_html( $r[0] ); ?></th><td><?php echo esc_html( $r[1] ?: '—' ); ?></td><td><a href="mailto:<?php echo esc_attr( $m ); ?>"><?php echo esc_html( $m ); ?></a></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table></div>
		<p class="todo"><b>À fournir par le club</b> · responsable des inscriptions et e-mail direct de chaque responsable (à saisir dans Réglages ACR › Contacts par sujet ; en attendant, l'e-mail du club s'affiche).</p>
		<?php if ( $hub ) : ?>
			<div class="cta-box"><span>Vous préférez nous écrire directement depuis le site ?</span><a class="btn" href="<?php echo esc_url( get_permalink( $hub ) . '#contact-form' ); ?>">Nous écrire</a></div>
		<?php endif; ?>
	</div></div></section>
	<?php
endwhile;
get_footer();
