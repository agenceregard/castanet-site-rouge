<?php
/**
 * Archive des newsletters « L'En-But ».
 * Chaque numéro = une fiche dans le menu « Newsletters » : titre, date de parution, fichier PDF.
 * La couverture vient de l'image mise en avant, sinon de l'aperçu que WordPress crée pour le PDF.
 * La page Newsletter affiche l'inscription en haut, puis les numéros du plus récent au plus ancien.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'acr_newsletter', array(
		'labels'        => array(
			'name'               => 'Newsletters',
			'singular_name'      => 'Newsletter',
			'add_new'            => 'Ajouter un numéro',
			'add_new_item'       => 'Ajouter une newsletter',
			'edit_item'          => 'Modifier la newsletter',
			'all_items'          => 'Tous les numéros',
			'not_found'          => 'Aucune newsletter pour le moment.',
			'featured_image'     => 'Couverture (facultatif)',
			'set_featured_image' => 'Choisir la couverture',
		),
		'public'              => false,
		'show_ui'             => true,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-email-alt',
		'menu_position'       => 8,
		'supports'            => array( 'title', 'thumbnail' ),
	) );
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'acr_nl_box', 'Fichier de la newsletter', 'acr_nl_box', 'acr_newsletter', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function () {
	$s = get_current_screen();
	if ( $s && 'acr_newsletter' === $s->post_type ) { wp_enqueue_media(); }
} );

function acr_nl_box( $post ) {
	wp_nonce_field( 'acr_nl_save', 'acr_nl_nonce' );
	$id  = (int) get_post_meta( $post->ID, 'acr_nl_pdf', true );
	$url = $id ? wp_get_attachment_url( $id ) : '';
	echo '<p><input type="hidden" name="acr_nl_pdf" id="acr_nl_pdf" value="' . esc_attr( $id ?: '' ) . '">';
	echo '<button type="button" class="button button-primary" id="acr_nl_pick">Choisir le PDF</button> ';
	echo '<span id="acr_nl_name">' . ( $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( $url ) ) . '</a>' : 'Aucun fichier choisi' ) . '</span></p>';
	echo '<p><label><strong>Sous-titre affiché</strong> (ex. « Octobre 2026 ») <br><input type="text" class="widefat" name="acr_nl_mois" value="' . esc_attr( get_post_meta( $post->ID, 'acr_nl_mois', true ) ) . '" placeholder="Laisser vide pour le mois de la date de publication"></label></p>';
	echo '<p><label><strong>Texte de la newsletter</strong> (lu par l\'assistant du site)<br><textarea class="widefat" rows="6" name="acr_nl_texte">' . esc_textarea( get_post_meta( $post->ID, 'acr_nl_texte', true ) ) . '</textarea></label><br><span class="description">Rempli automatiquement à partir du PDF quand l\'IA de l\'assistant est activée. Sinon, coller ici le texte de la newsletter.</span></p>';
	echo '<p class="description">Titre conseillé : « L\'En-But #2 ». La date de publication (bloc « Publier ») fixe l\'ordre : le plus récent s\'affiche en premier. La couverture est créée automatiquement à partir de la première page du PDF ; une image mise en avant la remplace si besoin.</p>';
	?>
	<script>
	jQuery(function ($) {
		var f; $('#acr_nl_pick').on('click', function (e) {
			e.preventDefault();
			if (!f) { f = wp.media({ title: 'Choisir le PDF de la newsletter', button: { text: 'Utiliser ce fichier' }, library: { type: 'application/pdf' }, multiple: false });
				f.on('select', function () { var a = f.state().get('selection').first().toJSON(); $('#acr_nl_pdf').val(a.id); $('#acr_nl_name').text(a.filename); }); }
			f.open();
		});
	});
	</script>
	<?php
}

add_action( 'save_post_acr_newsletter', function ( $post_id ) {
	if ( ! isset( $_POST['acr_nl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['acr_nl_nonce'] ) ), 'acr_nl_save' ) ) { return; }
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
	update_post_meta( $post_id, 'acr_nl_pdf', isset( $_POST['acr_nl_pdf'] ) ? absint( $_POST['acr_nl_pdf'] ) : 0 );
	if ( isset( $_POST['acr_nl_texte'] ) ) { update_post_meta( $post_id, 'acr_nl_texte', sanitize_textarea_field( wp_unslash( $_POST['acr_nl_texte'] ) ) ); }
	update_post_meta( $post_id, 'acr_nl_mois', isset( $_POST['acr_nl_mois'] ) ? sanitize_text_field( wp_unslash( $_POST['acr_nl_mois'] ) ) : '' );
} );

/** Liste des numéros publiés, du plus récent au plus ancien. */
function acr_newsletters_list() {
	$q = get_posts( array( 'post_type' => 'acr_newsletter', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( ! $q ) { return; }
	echo '<h2 class="s-title">Les dernières newsletters</h2><div class="nl-grid">';
	foreach ( $q as $n ) {
		$pdf   = (int) get_post_meta( $n->ID, 'acr_nl_pdf', true );
		$url   = $pdf ? wp_get_attachment_url( $pdf ) : '';
		$cover = has_post_thumbnail( $n ) ? get_the_post_thumbnail_url( $n, 'large' ) : ( $pdf ? wp_get_attachment_image_url( $pdf, 'large' ) : '' );
		$mois  = get_post_meta( $n->ID, 'acr_nl_mois', true ) ?: ucfirst( wp_date( 'F Y', strtotime( $n->post_date_gmt . ' UTC' ) ) );
		$tag   = $url ? 'a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' : 'div';
		echo '<' . $tag . ' class="nl-card">'; // phpcs:ignore
		echo '<span class="nl-cover">' . ( $cover ? '<img src="' . esc_url( $cover ) . '" alt="Couverture de ' . esc_attr( get_the_title( $n ) ) . '" loading="lazy">' : '' ) . '</span>';
		echo '<b>' . esc_html( get_the_title( $n ) ) . '</b><small>' . esc_html( $mois ) . '</small>';
		if ( $url ) { echo '<span class="nl-read">Lire la newsletter</span>'; }
		echo '</' . ( $url ? 'a' : 'div' ) . '>';
	}
	echo '</div>';
}

/** Numéro 1 (octobre 2026) installé une fois depuis les fichiers du thème. */
function acr_newsletters_seed() {
	$have = get_posts( array( 'post_type' => 'acr_newsletter', 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_acr_seed', 'meta_value' => 'en-but-01' ) );
	if ( $have && (int) get_option( 'acr_newsletters_seed' ) < 3 ) { // texte du n° 1 nettoyé (11/12/2026)
		update_post_meta( $have[0], 'acr_nl_texte', (string) @file_get_contents( ACR_DIR . '/assets/newsletters/en-but-01-octobre-2026.txt' ) ); // phpcs:ignore
	}
	if ( ! $have ) {
		$id = wp_insert_post( array( 'post_type' => 'acr_newsletter', 'post_status' => 'publish', 'post_title' => "L'En-But #1", 'post_date' => '2026-10-23 12:00:00' ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_acr_seed', 'en-but-01' );
			update_post_meta( $id, 'acr_nl_mois', 'Octobre 2026' );
			$pdf = acr_seed_media( ACR_DIR . '/assets/newsletters/en-but-01-octobre-2026.pdf', "L'En-But #1 – Octobre 2026" );
			if ( $pdf ) { update_post_meta( $id, 'acr_nl_pdf', $pdf ); }
			update_post_meta( $id, 'acr_nl_texte', (string) @file_get_contents( ACR_DIR . '/assets/newsletters/en-but-01-octobre-2026.txt' ) ); // phpcs:ignore
			$img = acr_seed_media( ACR_DIR . '/assets/newsletters/en-but-01-octobre-2026.jpg', "Couverture L'En-But #1" );
			if ( $img ) { set_post_thumbnail( $id, $img ); }
		}
	}
	update_option( 'acr_newsletters_seed', 3 );
}
add_action( 'init', function () {
	if ( (int) get_option( 'acr_newsletters_seed' ) < 3 && get_page_by_path( 'newsletter' ) ) { acr_newsletters_seed(); }
}, 32 );
