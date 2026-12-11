<?php
/**
 * Inscription à la newsletter du club.
 * Les adresses sont gardées sur le site (Réglages ACR › Newsletter, export CSV pour l'outil d'envoi).
 * Chaque lundi matin, le responsable de la newsletter reçoit un e-mail avec les nouvelles adresses
 * de la semaine (rien n'est envoyé s'il n'y a pas de nouvel inscrit).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function acr_newsletter_form() {
	$etat = isset( $_GET['inscrit'] ) ? sanitize_key( $_GET['inscrit'] ) : ''; // phpcs:ignore
	if ( 'ok' === $etat ) {
		echo '<p class="form-msg ok" role="status">Merci, votre inscription est enregistrée. Vous recevrez les prochaines nouvelles du club.</p>';
	} elseif ( $etat ) {
		echo '<p class="form-msg err" role="alert">L\'inscription n\'a pas pu être enregistrée. Vérifiez votre adresse e-mail et cochez la case de consentement.</p>';
	}
	?>
	<form class="acr-form" id="newsletter-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="acr_newsletter">
		<input type="hidden" name="retour" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'acr_newsletter', 'acr_nonce' ); ?>
		<div class="hp" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>
		<div class="f-row">
			<label><span class="lbl">Prénom</span><input type="text" name="prenom" autocomplete="given-name"></label>
			<label><span class="lbl">E-mail <span class="req">*</span></span><input type="email" name="email" required autocomplete="email"></label>
		</div>
		<label class="f-check"><input type="checkbox" name="rgpd" value="1" required> J'accepte de recevoir la newsletter de l'Avenir Castanéen Rugby. Je peux me désinscrire à tout moment depuis chaque envoi ou en écrivant au club.</label>
		<p class="f-foot"><button class="btn" type="submit">Je m'inscris</button><small><span class="req">*</span> champ obligatoire</small></p>
	</form>
	<?php
}

function acr_newsletter_save() {
	$retour = isset( $_POST['retour'] ) ? esc_url_raw( wp_unslash( $_POST['retour'] ) ) : home_url( '/' );
	$back   = function ( $etat ) use ( $retour ) { wp_safe_redirect( add_query_arg( 'inscrit', $etat, $retour ) . '#newsletter-form' ); exit; };
	if ( ! isset( $_POST['acr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['acr_nonce'] ) ), 'acr_newsletter' ) ) { $back( 'erreur' ); }
	if ( ! empty( $_POST['site_web'] ) ) { $back( 'ok' ); }
	$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$prenom = isset( $_POST['prenom'] ) ? sanitize_text_field( wp_unslash( $_POST['prenom'] ) ) : '';
	if ( ! is_email( $email ) || empty( $_POST['rgpd'] ) ) { $back( 'erreur' ); }
	$ip = 'acr_nl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$nb = (int) get_transient( $ip );
	if ( $nb >= 5 ) { $back( 'erreur' ); }
	set_transient( $ip, $nb + 1, HOUR_IN_SECONDS );
	$list = get_option( 'acr_newsletter', array() );
	$key  = strtolower( $email );
	if ( ! isset( $list[ $key ] ) ) {
		$list[ $key ] = array( 'email' => $email, 'prenom' => $prenom, 'date' => time() );
		update_option( 'acr_newsletter', $list, false );
	}
	$back( 'ok' );
}
add_action( 'admin_post_acr_newsletter', 'acr_newsletter_save' );

/* ---------- Récapitulatif hebdomadaire ---------- */

/** Adresse qui reçoit le récapitulatif : celle des réglages Newsletter, sinon l'e-mail communication. */
function acr_newsletter_dest() {
	$to = get_option( 'acr_newsletter_dest', '' );
	return is_email( $to ) ? $to : acr_url( 'communication_email' );
}

/** Prochain lundi 9 h, heure du site. */
function acr_newsletter_next_monday() {
	$tz = wp_timezone();
	$d  = new DateTime( 'now', $tz );
	$d->modify( 'monday this week 09:00' );
	if ( $d->getTimestamp() <= time() ) { $d->modify( '+1 week' ); }
	return $d->getTimestamp();
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'acr_newsletter_weekly' ) ) {
		wp_schedule_event( acr_newsletter_next_monday(), 'weekly', 'acr_newsletter_weekly' );
	}
} );

/**
 * Envoie les inscrits pas encore transmis, puis les marque comme transmis.
 * Renvoie le nombre d'adresses envoyées, 0 s'il n'y en a pas, false si l'envoi échoue.
 */
function acr_newsletter_send_digest() {
	$to = acr_newsletter_dest();
	if ( ! is_email( $to ) ) { return false; }
	$list = get_option( 'acr_newsletter', array() );
	$new  = array_filter( $list, function ( $r ) { return empty( $r['envoye'] ); } );
	if ( ! $new ) { return 0; }
	$n     = count( $new );
	$lines = array();
	foreach ( $new as $r ) { $lines[] = $r['email'] . ( $r['prenom'] ? ' (' . $r['prenom'] . ')' : '' ) . ' – inscrit le ' . wp_date( 'd/m/Y', $r['date'] ); }
	$body  = "Bonjour,\n\n" . ( 1 === $n ? '1 nouvelle personne s\'est inscrite' : $n . ' nouvelles personnes se sont inscrites' ) . " à la newsletter de l'Avenir Castanéen Rugby depuis le dernier envoi.\n\n";
	$body .= "Adresses à ajouter à votre liste d'envoi :\n\n" . implode( "\n", $lines ) . "\n\n";
	$body .= "Les mêmes adresses sont en pièce jointe (fichier CSV, à importer dans Brevo, Mailchimp…).\n";
	$body .= 'Liste complète des ' . count( $list ) . " inscrits : Réglages ACR › Newsletter.\n\n– Le site de l'ACR";
	$csv = trailingslashit( get_temp_dir() ) . 'nouveaux-inscrits-newsletter-' . wp_date( 'Y-m-d' ) . '.csv';
	$fh  = fopen( $csv, 'w' ); // phpcs:ignore
	fwrite( $fh, "\xEF\xBB\xBF" ); // phpcs:ignore
	fputcsv( $fh, array( 'E-mail', 'Prénom', 'Inscription' ), ';' );
	foreach ( $new as $r ) { fputcsv( $fh, array( $r['email'], $r['prenom'], wp_date( 'd/m/Y', $r['date'] ) ), ';' ); }
	fclose( $fh ); // phpcs:ignore
	$sujet = '[Site ACR] Newsletter : ' . $n . ' nouvel' . ( $n > 1 ? 'les' : 'le' ) . ' adresse' . ( $n > 1 ? 's' : '' ) . ' à ajouter';
	$ok    = wp_mail( $to, $sujet, $body, array(), array( $csv ) );
	@unlink( $csv ); // phpcs:ignore
	if ( ! $ok ) { return false; }
	foreach ( array_keys( $new ) as $k ) { $list[ $k ]['envoye'] = time(); }
	update_option( 'acr_newsletter', $list, false );
	update_option( 'acr_newsletter_last', array( 'date' => time(), 'nb' => $n, 'to' => $to ), false );
	return $n;
}
add_action( 'acr_newsletter_weekly', 'acr_newsletter_send_digest' );

add_action( 'admin_post_acr_newsletter_reglages', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'acr_newsletter_reglages' ) ) { wp_die( 'Accès refusé.' ); }
	$dest = sanitize_email( wp_unslash( $_POST['dest'] ?? '' ) ); // phpcs:ignore
	update_option( 'acr_newsletter_dest', is_email( $dest ) ? $dest : '' );
	$msg = 'ok';
	if ( ! empty( $_POST['envoyer'] ) ) {
		$r   = acr_newsletter_send_digest();
		$msg = false === $r ? 'echec' : ( $r ? 'envoye-' . $r : 'rien' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=acr-newsletter&msg=' . $msg ) );
	exit;
} );
add_action( 'admin_post_nopriv_acr_newsletter', 'acr_newsletter_save' );

add_action( 'admin_menu', function () {
	add_submenu_page( 'acr-reglages', 'Newsletter', 'Newsletter', 'manage_options', 'acr-newsletter', 'acr_newsletter_admin' );
}, 20 );

add_action( 'admin_post_acr_newsletter_csv', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'acr_newsletter_csv' ) ) { wp_die( 'Accès refusé.' ); }
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=newsletter-acr-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'E-mail', 'Prénom', 'Inscription' ), ';' );
	foreach ( get_option( 'acr_newsletter', array() ) as $r ) { fputcsv( $out, array( $r['email'], $r['prenom'], wp_date( 'd/m/Y', $r['date'] ) ), ';' ); }
	exit;
} );

add_action( 'admin_post_acr_newsletter_del', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'acr_newsletter_del' ) ) { wp_die( 'Accès refusé.' ); }
	$list = get_option( 'acr_newsletter', array() );
	unset( $list[ strtolower( sanitize_email( wp_unslash( $_GET['email'] ?? '' ) ) ) ] ); // phpcs:ignore
	update_option( 'acr_newsletter', $list, false );
	wp_safe_redirect( admin_url( 'admin.php?page=acr-newsletter' ) );
	exit;
} );

function acr_newsletter_admin() {
	$list = get_option( 'acr_newsletter', array() );
	echo '<div class="wrap"><h1>Newsletter</h1><p>' . count( $list ) . ' inscrit' . ( count( $list ) > 1 ? 's' : '' ) . '. Exportez la liste pour l\'importer dans votre outil d\'envoi (Brevo, Mailchimp…).</p>';
	echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=acr_newsletter_csv' ), 'acr_newsletter_csv' ) ) . '">Exporter en CSV</a></p>';
	$msg = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : ''; // phpcs:ignore
	if ( 'ok' === $msg ) { echo '<div class="notice notice-success"><p>Réglage enregistré.</p></div>'; }
	if ( 'rien' === $msg ) { echo '<div class="notice notice-info"><p>Aucune nouvelle inscription à envoyer.</p></div>'; }
	if ( 'echec' === $msg ) { echo '<div class="notice notice-error"><p>L\'e-mail n\'a pas pu partir. Vérifiez l\'adresse et l\'envoi d\'e-mails de l\'hébergement.</p></div>'; }
	if ( 0 === strpos( $msg, 'envoye-' ) ) { echo '<div class="notice notice-success"><p>Récapitulatif envoyé (' . (int) substr( $msg, 7 ) . ' adresse(s)).</p></div>'; }
	$pending = count( array_filter( $list, function ( $r ) { return empty( $r['envoye'] ); } ) );
	$last    = get_option( 'acr_newsletter_last' );
	$next    = wp_next_scheduled( 'acr_newsletter_weekly' );
	echo '<h2>Récapitulatif hebdomadaire</h2><p>Chaque lundi vers 9 h, les nouvelles adresses de la semaine sont envoyées par e-mail (liste + fichier CSV). Pas d\'e-mail les semaines sans inscription.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="acr_newsletter_reglages">';
	wp_nonce_field( 'acr_newsletter_reglages' );
	echo '<table class="form-table"><tr><th><label for="acr-nl-dest">Envoyer à</label></th><td><input type="email" id="acr-nl-dest" name="dest" class="regular-text" value="' . esc_attr( get_option( 'acr_newsletter_dest', '' ) ) . '" placeholder="' . esc_attr( acr_url( 'communication_email' ) ) . '"><p class="description">Laisser vide pour utiliser l\'e-mail communication des réglages.</p></td></tr>';
	echo '<tr><th>État</th><td>' . $pending . ' adresse(s) en attente du prochain envoi' . ( $next ? ', prévu le ' . esc_html( wp_date( 'd/m/Y à H\hi', $next ) ) : '' ) . '.' . ( $last ? '<br>Dernier envoi : ' . esc_html( wp_date( 'd/m/Y', $last['date'] ) ) . ', ' . (int) $last['nb'] . ' adresse(s) à ' . esc_html( $last['to'] ) . '.' : '' ) . '</td></tr></table>';
	echo '<p><button class="button button-primary">Enregistrer</button> <button class="button" name="envoyer" value="1">Enregistrer et envoyer maintenant</button></p></form><h2>Inscrits</h2>';
	echo '<table class="widefat striped"><thead><tr><th>E-mail</th><th>Prénom</th><th>Inscription</th><th></th></tr></thead><tbody>';
	foreach ( array_reverse( $list ) as $r ) {
		$del = wp_nonce_url( admin_url( 'admin-post.php?action=acr_newsletter_del&email=' . rawurlencode( $r['email'] ) ), 'acr_newsletter_del' );
		echo '<tr><td>' . esc_html( $r['email'] ) . '</td><td>' . esc_html( $r['prenom'] ) . '</td><td>' . esc_html( wp_date( 'd/m/Y', $r['date'] ) ) . '</td><td><a href="' . esc_url( $del ) . '">Désinscrire</a></td></tr>';
	}
	if ( ! $list ) { echo '<tr><td colspan="4">Aucun inscrit pour l\'instant.</td></tr>'; }
	echo '</tbody></table></div>';
}
