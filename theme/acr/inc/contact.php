<?php
/**
 * Formulaire « Nous écrire » de la rubrique Nous rejoindre.
 * Le message part par e-mail vers le contact prévu pour le sujet choisi
 * (Réglages ACR › Contacts par sujet), sinon vers l'e-mail de contact du club.
 * Rien n'est enregistré sur le site.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function acr_contact_sujets() {
	return array(
		'jouer'      => array( 'Jouer au club (séniors, Académie, CEL)', 'contact_sportif' ),
		'inscription'=> array( 'Inscription et licence', 'contact_inscriptions' ),
		'edr'        => array( 'École de rugby', 'contact_edr' ),
		'benevole'   => array( 'Devenir bénévole', 'contact_benevolat' ),
		'partenaire' => array( 'Devenir partenaire', 'partenaires_email' ),
		'autre'      => array( 'Autre demande', '' ),
	);
}

function acr_contact_form() {
	$etat = isset( $_GET['envoi'] ) ? sanitize_key( $_GET['envoi'] ) : ''; // phpcs:ignore
	if ( 'ok' === $etat ) {
		echo '<p class="form-msg ok" role="status">Merci, votre message est bien parti. Le club vous répondra au plus vite.</p>';
	} elseif ( $etat ) {
		echo '<p class="form-msg err" role="alert">Le message n\'a pas pu partir. Vérifiez les champs obligatoires, ou écrivez directement à <a href="mailto:' . esc_attr( acr_url( 'contact_email' ) ) . '">' . esc_html( acr_url( 'contact_email' ) ) . '</a>.</p>';
	}
	$sel = isset( $_GET['sujet'] ) ? sanitize_key( $_GET['sujet'] ) : ''; // phpcs:ignore
	?>
	<form class="acr-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="acr_contact">
		<input type="hidden" name="retour" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'acr_contact', 'acr_nonce' ); ?>
		<div class="hp" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>
		<div class="f-row">
			<label><span class="lbl">Prénom <span class="req">*</span></span><input type="text" name="prenom" required autocomplete="given-name"></label>
			<label><span class="lbl">Nom <span class="req">*</span></span><input type="text" name="nom" required autocomplete="family-name"></label>
		</div>
		<div class="f-row">
			<label><span class="lbl">E-mail <span class="req">*</span></span><input type="email" name="email" required autocomplete="email"></label>
			<label><span class="lbl">Téléphone</span><input type="tel" name="tel" autocomplete="tel"></label>
		</div>
		<label><span class="lbl">Je souhaite <span class="req">*</span></span>
			<select name="sujet" required>
				<?php foreach ( acr_contact_sujets() as $k => $s ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $sel, $k ); ?>><?php echo esc_html( $s[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><span class="lbl">Message <span class="req">*</span></span><textarea name="message" rows="6" required placeholder="Âge et catégorie, poste, expérience, disponibilités…"></textarea></label>
		<label class="f-check"><input type="checkbox" name="rgpd" value="1" required> J'accepte que le club utilise ces informations pour me répondre. Elles ne sont ni enregistrées sur le site ni transmises à des tiers.</label>
		<p class="f-foot"><button class="btn" type="submit">Envoyer</button><small><span class="req">*</span> champs obligatoires</small></p>
	</form>
	<?php
}

function acr_contact_send() {
	$retour = isset( $_POST['retour'] ) ? esc_url_raw( wp_unslash( $_POST['retour'] ) ) : home_url( '/' );
	$back   = function ( $etat ) use ( $retour ) {
		wp_safe_redirect( add_query_arg( 'envoi', $etat, $retour ) . '#contact-form' );
		exit;
	};
	if ( ! isset( $_POST['acr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['acr_nonce'] ) ), 'acr_contact' ) ) { $back( 'erreur' ); }
	if ( ! empty( $_POST['site_web'] ) ) { $back( 'ok' ); } // Robot : on fait comme si.
	$f = array();
	foreach ( array( 'prenom', 'nom', 'email', 'tel', 'sujet' ) as $k ) { $f[ $k ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; }
	$f['message'] = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$sujets       = acr_contact_sujets();
	if ( ! $f['prenom'] || ! $f['nom'] || ! is_email( $f['email'] ) || ! $f['message'] || empty( $_POST['rgpd'] ) || ! isset( $sujets[ $f['sujet'] ] ) ) { $back( 'erreur' ); }
	$ip  = 'acr_cf_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$nb  = (int) get_transient( $ip );
	if ( $nb >= 5 ) { $back( 'erreur' ); }
	set_transient( $ip, $nb + 1, HOUR_IN_SECONDS );
	$key = $sujets[ $f['sujet'] ][1];
	$to  = $key ? acr_url( $key ) : '';
	if ( ! is_email( $to ) ) { $to = acr_url( 'contact_email' ); }
	$body = "Nouveau message depuis le site (rubrique Nous rejoindre)\n\n"
		. 'Sujet : ' . $sujets[ $f['sujet'] ][0] . "\n"
		. 'Nom : ' . $f['prenom'] . ' ' . $f['nom'] . "\n"
		. 'E-mail : ' . $f['email'] . "\n"
		. ( $f['tel'] ? 'Téléphone : ' . $f['tel'] . "\n" : '' )
		. "\n" . $f['message'] . "\n";
	$ok = wp_mail( $to, '[Site ACR] ' . $sujets[ $f['sujet'] ][0] . ' – ' . $f['prenom'] . ' ' . $f['nom'], $body, array( 'Reply-To: ' . $f['prenom'] . ' ' . $f['nom'] . ' <' . $f['email'] . '>' ) );
	$back( $ok ? 'ok' : 'erreur' );
}
add_action( 'admin_post_acr_contact', 'acr_contact_send' );
add_action( 'admin_post_nopriv_acr_contact', 'acr_contact_send' );
