<?php
/**
 * Pied de page : écusson, réseaux sociaux, liens légaux, crédit.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$acr_socials = array(
	'instagram' => array( 'Instagram', 'M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 3.9 3.9 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zm0 4.7a5.1 5.1 0 100 10.2 5.1 5.1 0 000-10.2zm0 8.4a3.3 3.3 0 110-6.6 3.3 3.3 0 010 6.6zm5.3-9.8a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4z' ),
	'facebook'  => array( 'Facebook', 'M14 8V6c0-.9.6-1.1 1-1.1h2.6V1h-3.6C10 1 9.2 3.9 9.2 5.8V8H6.8v4h2.4v11h4.8V12h3.3l.4-4H14z' ),
	'youtube'   => array( 'YouTube', 'M23.5 6.2a3 3 0 00-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 00.5 6.2 31 31 0 000 12a31 31 0 00.5 5.8 3 3 0 002.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 002.1-2.1A31 31 0 0024 12a31 31 0 00-.5-5.8zM9.6 15.6V8.4l6.2 3.6-6.2 3.6z' ),
);
?>
</div>
</main>

<footer id="contact">
	<div class="f-hero">
		<img class="crest-big" src="<?php echo acr_img( 'logo-blanc.png' ); // phpcs:ignore ?>" alt="Avenir Castanéen Rugby" width="190" height="190" loading="lazy">
		<div class="socials">
			<?php foreach ( $acr_socials as $k => $s ) : if ( ! acr_url( $k ) ) { continue; } ?>
				<a href="<?php echo esc_url( acr_url( $k ) ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s[0] ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr( $s[1] ); ?>"/></svg></a>
			<?php endforeach; ?>
			<a href="mailto:<?php echo esc_attr( acr_url( 'contact_email' ) ); ?>" aria-label="E-mail"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18a1 1 0 011 1v12a1 1 0 01-1 1H3a1 1 0 01-1-1V6a1 1 0 011-1zm9 7.2L3.8 7v.1L12 12.4l8.2-5.3V7L12 12.2z"/></svg></a>
		</div>
	</div>
	<div class="f-legal">
		<div class="wrap">
			<nav aria-label="Liens légaux"><?php acr_nav_legal(); ?></nav>
			<span class="credit">Réalisé avec passion par <a href="https://agenceregard.pro" target="_blank" rel="noopener"><b>regard</b></a></span>
		</div>
	</div>
	<div class="f-name">Avenir Castanéen Rugby</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
