<?php
/**
 * Contenu de départ, installé en un clic depuis « Réglages ACR ».
 * Pages et menus de la maquette validée, partenaires avec logos, équipes, catégories,
 * exemples d'actualités et de brèves. Ne recrée jamais ce qui existe déjà.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_post_acr_seed', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Accès refusé.' ); }
	check_admin_referer( 'acr_seed' );
	$n   = acr_seed();
	$msg = sprintf( 'Contenu de départ installé : %d pages, %d partenaires, %d articles. Pensez à remplacer les articles d\'exemple avant la mise en ligne.', $n['pages'], $n['partners'], $n['posts'] );
	wp_safe_redirect( add_query_arg( 'acr_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=acr-reglages' ) ) );
	exit;
} );

/** Ajoute une image du thème à la médiathèque (une seule fois). */
function acr_seed_media( $abs, $title = '' ) {
	$name = basename( $abs );
	$have = get_posts( array( 'post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_acr_seed_file', 'meta_value' => $name ) );
	if ( $have ) { return $have[0]; }
	if ( ! file_exists( $abs ) ) { return 0; }
	$up = wp_upload_bits( $name, null, file_get_contents( $abs ) ); // phpcs:ignore
	if ( ! empty( $up['error'] ) ) { return 0; }
	$type = wp_check_filetype( $up['file'] );
	$id   = wp_insert_attachment( array( 'post_mime_type' => $type['type'], 'post_title' => $title ?: pathinfo( $name, PATHINFO_FILENAME ), 'post_status' => 'inherit' ), $up['file'] );
	if ( ! $id || is_wp_error( $id ) ) { return 0; }
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_acr_seed_file', $name );
	if ( $title ) { update_post_meta( $id, '_wp_attachment_image_alt', $title ); }
	return $id;
}

/** Crée une page si son adresse n'existe pas encore. Renvoie [id, créée ?]. */
function acr_seed_page( $path, $title, $content = '', $args = array() ) {
	$p = get_page_by_path( $path );
	if ( $p ) { return array( $p->ID, false ); }
	$parent = 0;
	if ( false !== strpos( $path, '/' ) ) {
		$pp     = get_page_by_path( dirname( $path ) );
		$parent = $pp ? $pp->ID : 0;
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => basename( $path ),
		'post_parent'  => $parent,
		'post_content' => $content,
		'post_excerpt' => $args['excerpt'] ?? '',
		'menu_order'   => $args['order'] ?? 0,
	) ) );
	if ( ! empty( $args['template'] ) ) { update_post_meta( $id, '_wp_page_template', $args['template'] ); }
	if ( ! empty( $args['team'] ) ) { update_post_meta( $id, 'acr_equipe', $args['team'] ); }
	if ( isset( $args['ffr'] ) && null !== $args['ffr'] ) { update_post_meta( $id, 'acr_ffr_team', $args['ffr'] ); }
	if ( ! empty( $args['thumb'] ) ) { set_post_thumbnail( $id, $args['thumb'] ); }
	return array( $id, true );
}

/**
 * Met à jour le texte d'une page créée par le contenu de départ, seulement si personne
 * ne l'a modifiée depuis (date de modification = date de création).
 */
function acr_seed_refresh( $id, $content, $excerpt = null ) {
	global $wpdb;
	$p = get_post( $id );
	if ( ! $p || $p->post_modified_gmt !== $p->post_date_gmt || $p->post_content === $content ) { return false; }
	$data = array( 'post_content' => $content );
	if ( null !== $excerpt ) { $data['post_excerpt'] = $excerpt; }
	$wpdb->update( $wpdb->posts, $data, array( 'ID' => $id ) );
	clean_post_cache( $id );
	return true;
}

function acr_wrap_html( $html ) {
	return $html ? "<!-- wp:html -->\n" . str_replace( array( '{{home}}', '{{don}}' ), array( home_url( '/' ), esc_url( acr_url( 'don_url' ) ) ), $html ) . "\n<!-- /wp:html -->" : '';
}

function acr_seed() {
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 600 ); } // phpcs:ignore
	$count = array( 'pages' => 0, 'partners' => 0, 'posts' => 0 );
	$home  = home_url( '/' );
	$data  = json_decode( file_get_contents( ACR_DIR . '/data/pages.json' ), true ); // phpcs:ignore
	$hero  = acr_seed_media( ACR_DIR . '/assets/img/hero-lautard.jpg', 'Le complexe sportif du Lautard' );

	// 1. Équipes.
	$teams = array( 'federale-2' => 'Fédérale 2', 'federale-2b' => 'Fédérale 2B', 'juniors-nationaux' => 'Juniors nationaux', 'juniors-regionaux' => 'Juniors régionaux', 'cadets-nationaux' => 'Cadets nationaux', 'cadets-regionaux' => 'Cadets régionaux', 'cel' => 'CEL' );
	foreach ( $teams as $slug => $name ) {
		if ( ! term_exists( $slug, 'acr_equipe' ) ) { wp_insert_term( $name, 'acr_equipe', array( 'slug' => $slug ) ); }
	}

	// 2. Pages de rubrique, puis pages de la maquette (les parents d'abord).
	$ids = array();
	$i   = 0;
	foreach ( $data['parents'] as $slug => $title ) {
		$pc = acr_wrap_html( $data['parents_content'][ $slug ] ?? '' );
		list( $ids[ $slug ], $new ) = acr_seed_page( $slug, $title, $pc, array( 'order' => ++$i ) );
		$count['pages'] += (int) $new;
		if ( ! $new && $pc ) { acr_seed_refresh( $ids[ $slug ], $pc ); }
	}
	$pages = $data['pages'];
	usort( $pages, function ( $a, $b ) { return substr_count( $a['path'], '/' ) <=> substr_count( $b['path'], '/' ); } );
	foreach ( $pages as $k => $p ) {
		$content = str_replace( array( '{{home}}', '{{don}}' ), array( $home, esc_url( acr_url( 'don_url' ) ) ), $p['content'] );
		if ( $content ) { $content = "<!-- wp:html -->\n" . $content . "\n<!-- /wp:html -->"; }
		list( $ids[ $p['key'] ], $new ) = acr_seed_page( $p['path'], $p['title'], $content, array(
			'template' => $p['template'],
			'team'     => $p['team'],
			'ffr'      => $p['ffr'],
			'excerpt'  => $p['intro'],
			'thumb'    => $p['photo'] ? $hero : 0,
			'order'    => $k,
		) );
		$count['pages'] += (int) $new;
		if ( ! $new && $content ) { acr_seed_refresh( $ids[ $p['key'] ], $content ); }
	}
	if ( ! empty( $ids['partenaires'] ) && ! get_post_field( 'post_content', $ids['partenaires'] ) ) {
		wp_update_post( array( 'ID' => $ids['partenaires'], 'post_content' => 'Merci à nos partenaires, sans qui le club ne serait pas là où il est. Licenciés : la carte « Club des partenaires » vous donne accès à leurs offres.' ) );
	}
	list( $ids['accueil'], $new ) = acr_seed_page( 'accueil', 'Accueil' );
	$count['pages'] += (int) $new;
	// Rubrique « Nous rejoindre » intégrée au site (page d'entrée + sous-pages).
	$hub_html = acr_rejoindre_content();
	list( $ids['rejoindre'], $new ) = acr_seed_page( 'nous-rejoindre', 'Nous rejoindre', $hub_html, array( 'order' => 90, 'template' => 'templates/rejoindre.php', 'thumb' => $hero, 'excerpt' => 'Joueurs, jeunes, bénévoles, partenaires : il y a une place pour vous au club.' ) );
	$count['pages'] += (int) $new;
	if ( ! $new && false !== strpos( (string) get_post_field( 'post_content', $ids['rejoindre'] ), 'catégories qui recrutent' ) ) {
		// Ancienne version de la page (v1.0 à v1.2) : on la remplace par la nouvelle rubrique.
		wp_update_post( array( 'ID' => $ids['rejoindre'], 'post_content' => $hub_html, 'post_excerpt' => 'Joueurs, jeunes, bénévoles, partenaires : il y a une place pour vous au club.' ) );
		update_post_meta( $ids['rejoindre'], '_wp_page_template', 'templates/rejoindre.php' );
		if ( $hero && ! has_post_thumbnail( $ids['rejoindre'] ) ) { set_post_thumbnail( $ids['rejoindre'], $hero ); }
	}
	list( $ids['inscriptions'], $new ) = acr_seed_page( 'nous-rejoindre/inscriptions', "S'inscrire au club", acr_inscriptions_content(), array( 'order' => 1 ) );
	$count['pages'] += (int) $new;
	if ( ! $new ) { acr_seed_refresh( $ids['inscriptions'], acr_inscriptions_content() ); }
	list( $ids['contacts'], $new ) = acr_seed_page( 'nous-rejoindre/horaires-et-contacts', 'Horaires et contacts', '', array( 'order' => 2, 'template' => 'templates/contacts.php' ) );
	$count['pages'] += (int) $new;
	foreach ( array( 'mentions-legales' => array( 'Mentions légales', 98 ), 'politique-de-confidentialite' => array( 'Politique de confidentialité', 99 ) ) as $path => $info ) {
		$lc = acr_wrap_html( $data['legal_content'][ $path ] ?? '' );
		list( $ids[ $path ], $new ) = acr_seed_page( $path, $info[0], $lc, array( 'order' => $info[1] ) );
		$count['pages'] += (int) $new;
		if ( ! $new ) { acr_seed_refresh( $ids[ $path ], $lc ); }
	}
	$ids['mentions']        = $ids['mentions-legales'];
	$ids['confidentialite'] = $ids['politique-de-confidentialite'];

	// Staff des équipes (repris du site actuel).
	foreach ( $data['staff'] ?? array() as $k => $m ) {
		foreach ( $m[2] as $team ) {
			$have = get_posts( array( 'post_type' => 'acr_membre', 'title' => $m[0], 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'acr_equipe', 'field' => 'slug', 'terms' => $team ) ) ) );
			if ( $have ) { continue; }
			$id = wp_insert_post( array( 'post_type' => 'acr_membre', 'post_status' => 'publish', 'post_title' => $m[0], 'menu_order' => $k ) );
			update_post_meta( $id, 'acr_type', 'staff' );
			update_post_meta( $id, 'acr_role', $m[1] );
			wp_set_object_terms( $id, $team, 'acr_equipe' );
		}
	}

	// Joueurs et staff des équipes séniors (data/effectifs.json).
	acr_effectifs_sync();

	// Accueil et page des actualités.
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['accueil'] );
	if ( ! empty( $ids['actualites'] ) ) { update_option( 'page_for_posts', $ids['actualites'] ); }
	update_option( 'wp_page_for_privacy_policy', $ids['confidentialite'] );
	update_option( 'posts_per_page', 12 );
	if ( ! get_option( 'permalink_structure' ) ) { update_option( 'permalink_structure', '/%postname%/' ); }

	// 3. Partenaires (répartition de la saison, data/partners.json).
	$count['partners'] += acr_partners_sync();

	// 4. Catégories, exemples d'actualités et brèves.
	$cats = array( 'seniors' => 'Séniors', 'academie' => 'Académie', 'ecole-de-rugby' => 'École de rugby', 'partenaires' => 'Partenaires', 'club' => 'Club', 'breves' => 'Brèves' );
	$cid  = array();
	foreach ( $cats as $slug => $name ) {
		$t = term_exists( $slug, 'category' );
		if ( ! $t ) { $t = wp_insert_term( $name, 'category', array( 'slug' => $slug ) ); }
		$cid[ $slug ] = is_array( $t ) ? (int) $t['term_id'] : (int) $t;
	}
	$map = array( 'Séniors' => 'seniors', 'Partenaires' => 'partenaires', 'EDR' => 'ecole-de-rugby', 'Formation' => 'academie', 'Club' => 'club' );
	if ( ! file_exists( ACR_DIR . '/data/news.json' ) && ! get_posts( array( 'numberposts' => 1, 'meta_key' => '_acr_demo', 'post_status' => 'any', 'fields' => 'ids' ) ) ) {
		$demo   = json_decode( file_get_contents( ACR_DIR . '/data/demo-news.json' ), true ); // phpcs:ignore
		$demo[] = array( 'img' => '', 'cat' => 'Club', 'title' => "Recrutement 26/27 : l'ACR construit son avenir", 'une' => true, 'excerpt' => 'Joueurs, staff, bénévoles : le club ouvre son recrutement pour la saison 2026/2027 au complexe sportif du Lautard. Rejoignez la famille castanéenne.' );
		$when   = strtotime( '-1 day' );
		foreach ( $demo as $k => $n ) {
			$id = wp_insert_post( wp_slash( array(
				'post_status'   => 'publish',
				'post_title'    => $n['title'],
				'post_excerpt'  => $n['excerpt'] ?? '',
				'post_content'  => "<!-- wp:paragraph -->\n<p>Article d'exemple installé avec le thème : remplacez ce texte par l'article préparé à partir des envois de la commission communication.</p>\n<!-- /wp:paragraph -->",
				'post_category' => array( $cid[ $map[ $n['cat'] ] ?? 'club' ] ),
				'post_date'     => wp_date( 'Y-m-d H:i:s', $when - ( count( $demo ) - $k ) * DAY_IN_SECONDS ),
			) ) );
			update_post_meta( $id, '_acr_demo', 1 );
			$img = $n['img'] ? acr_seed_media( ACR_DIR . '/assets/demo/' . $n['img'], $n['title'] ) : $hero;
			if ( $img ) { set_post_thumbnail( $id, $img ); }
			if ( ! empty( $n['une'] ) ) { stick_post( $id ); }
			$count['posts']++;
		}
		// Plus de brèves d'exemple : la rubrique a été retirée du site (10/12/2026).
	}

	// Actualités reprises du site actuel (une seule fois par article).
	$news = json_decode( (string) @file_get_contents( ACR_DIR . '/data/news.json' ), true ) ?: array(); // phpcs:ignore
	foreach ( $news as $n ) {
		if ( get_posts( array( 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_acr_news', 'meta_value' => $n['slug'] ) ) ) { continue; }
		$id = wp_insert_post( wp_slash( array(
			'post_status'   => 'publish',
			'post_title'    => $n['title'],
			'post_name'     => sanitize_title( $n['title'] ),
			'post_excerpt'  => $n['excerpt'],
			'post_content'  => str_replace( '{{home}}', home_url( '/' ), $n['content'] ),
			'post_category' => array( $cid[ $n['cat'] ] ?? $cid['club'] ),
			'post_date'     => $n['date'],
		) ) );
		if ( ! $id || is_wp_error( $id ) ) { continue; }
		update_post_meta( $id, '_acr_news', $n['slug'] );
		$img = acr_seed_media( ACR_DIR . '/assets/news/' . $n['img'], $n['title'] );
		if ( $img ) { set_post_thumbnail( $id, $img ); }
		if ( ! empty( $n['une'] ) ) { stick_post( $id ); }
		$count['posts']++;
	}
	// Les vraies actualités remplacent les exemples (seulement ceux que personne n'a modifiés).
	if ( $news ) {
		foreach ( get_posts( array( 'numberposts' => -1, 'post_status' => 'any', 'meta_key' => '_acr_demo', 'meta_value' => '1' ) ) as $demo_post ) {
			if ( $demo_post->post_modified_gmt === $demo_post->post_date_gmt ) { unstick_post( $demo_post->ID ); wp_trash_post( $demo_post->ID ); }
		}
	}

	// Article et page d'exemple de WordPress, s'ils n'ont pas été modifiés.
	foreach ( array( get_post( 1 ), get_post( 2 ) ) as $wp_demo ) {
		if ( $wp_demo && $wp_demo->post_modified === $wp_demo->post_date && in_array( $wp_demo->post_name, array( 'hello-world', 'bonjour-tout-le-monde', 'sample-page', 'page-d-exemple' ), true ) ) { wp_trash_post( $wp_demo->ID ); }
	}

	// 5. Menus.
	acr_seed_menus( $ids );

	flush_rewrite_rules();
	update_option( 'acr_seeded', time() );
	return $count;
}

function acr_seed_menus( $ids ) {
	$pid  = function ( $path ) { $p = get_page_by_path( $path ); return $p ? $p->ID : 0; };
	$make = function ( $name, $location, $items ) {
		if ( wp_get_nav_menu_object( $name ) ) { return; }
		$menu = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu ) ) { return; }
		$add = function ( $it, $parent = 0 ) use ( $menu, &$add ) {
			$args = array( 'menu-item-title' => $it['title'], 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent, 'menu-item-classes' => $it['class'] ?? '' );
			if ( ! empty( $it['page'] ) ) {
				$args += array( 'menu-item-object' => 'page', 'menu-item-object-id' => $it['page'], 'menu-item-type' => 'post_type' );
			} else {
				$args += array( 'menu-item-url' => $it['url'] ?? '#', 'menu-item-type' => 'custom' );
				if ( ! empty( $it['blank'] ) ) { $args['menu-item-target'] = '_blank'; }
			}
			$id = wp_update_nav_menu_item( $menu, 0, $args );
			foreach ( $it['kids'] ?? array() as $k ) { $add( $k, $id ); }
		};
		foreach ( $items as $it ) { $add( $it ); }
		$locs              = get_theme_mod( 'nav_menu_locations', array() );
		$locs[ $location ] = $menu;
		set_theme_mod( 'nav_menu_locations', $locs );
	};
	$kids = function ( $paths ) use ( $pid ) {
		$out = array();
		foreach ( $paths as $path => $title ) {
			if ( $pid( $path ) && 'publish' === get_post_status( $pid( $path ) ) ) { $out[] = array( 'title' => $title ?: get_the_title( $pid( $path ) ), 'page' => $pid( $path ) ); }
		}
		return $out;
	};

	// Arborescence demandée par le club (décembre 2026) : on remplace les anciens menus créés par le thème.
	if ( (int) get_option( 'acr_menu_version' ) < 2 ) {
		foreach ( array( 'Menu gauche', 'Menu droite' ) as $old ) { $m = wp_get_nav_menu_object( $old ); if ( $m ) { wp_delete_nav_menu( $m->term_id ); } }
		update_option( 'acr_menu_version', 2 );
	}
	$make( 'Menu gauche', 'gauche', array(
		array( 'title' => 'Actualité', 'url' => '#', 'kids' => $kids( array( 'actualites' => 'Toutes les actualités', 'newsletter' => 'Newsletter' ) ) ),
		array( 'title' => 'Le club', 'url' => '#', 'kids' => $kids( array( 'le-club/histoire' => 'Notre histoire', 'le-club/palmares' => 'Palmarès', 'le-club/organigramme' => 'Le bureau', 'le-club/infrastructures' => 'Infrastructures', 'le-club/devenir-benevole' => 'Bénévolat' ) ) ),
		array( 'title' => 'Seniors', 'url' => '#', 'kids' => $kids( array( 'nos-equipes/effectif-federale-2' => 'Groupe Fédérale 2', 'nos-equipes/staff-federale-2' => 'Staff Fédérale 2', 'nos-equipes/effectif-federale-2b' => 'Groupe Fédérale 2B', 'nos-equipes/staff-federale-2b' => 'Staff Fédérale 2B', 'nos-equipes/calendrier-resultats' => 'Calendrier / résultats', 'nos-equipes/classement' => 'Classement', 'nos-equipes/photos-videos' => 'Photos / vidéos' ) ) ),
		array( 'title' => 'Académie', 'url' => '#', 'kids' => $kids( array( 'academie/juniors-nationaux' => 'Juniors U18 nationaux', 'academie/staff-juniors-nationaux' => 'Staff juniors U18 nationaux', 'academie/juniors-regionaux' => 'Juniors U19 Ligue', 'academie/staff-juniors-regionaux' => 'Staff juniors U19 Ligue', 'academie/cadets-nationaux' => 'Cadets nationaux', 'academie/staff-cadets-nationaux' => 'Staff cadets nationaux', 'academie/cadets-regionaux' => 'Cadets U16 Ligue', 'academie/staff-cadets-regionaux' => 'Staff cadets U16 Ligue', 'academie/calendrier' => 'Calendrier / résultats', 'academie/classement' => 'Classement' ) ) ),
		array( 'title' => 'Formation', 'url' => '#', 'kids' => $kids( array( 'cel' => 'CEL' ) ) ),
	) );
	$rejoindre = acr_opt( 'rejoindre_url' );
	$make( 'Menu droite', 'droite', array(
		array( 'title' => 'EDR', 'url' => '#', 'kids' => $kids( array( 'ecole-de-rugby' => "Le rugby à l'EDR", 'ecole-de-rugby/organigramme' => 'Organigramme', 'ecole-de-rugby/planning' => 'Planning des séances' ) ) ),
		array( 'title' => 'Entreprises', 'url' => '#', 'kids' => $kids( array( 'partenaires' => 'Nos partenaires', 'partenaires/offres-partenaires' => 'Offres partenaires', 'partenaires/acr-business-club' => 'ACR Business Club' ) ) ), // Offres d'emploi retirées pour l'instant (acr_masquer_offres_emploi).
		array( 'title' => 'Boutique', 'url' => acr_url( 'boutique_url' ), 'blank' => true ),
		$rejoindre ? array( 'title' => 'Nous rejoindre', 'url' => $rejoindre, 'class' => 'pill' ) : array( 'title' => 'Nous rejoindre', 'page' => $pid( 'nous-rejoindre' ), 'class' => 'pill' ),
	) );
	$make( 'Barre du haut', 'haut', array(
		array( 'title' => 'Accès stade', 'page' => $pid( 'le-club/infrastructures' ), 'class' => 'pin' ),
		array( 'title' => 'Boutique', 'url' => acr_url( 'boutique_url' ), 'class' => 'bag', 'blank' => true ),
		array( 'title' => 'Faire un don', 'url' => acr_url( 'don_url' ), 'class' => 'heart', 'blank' => true ),
		array( 'title' => 'Contact', 'url' => '#contact', 'class' => 'mail' ),
	) );
	$make( 'Pied de page', 'legal', array(
		array( 'title' => 'Mentions légales', 'page' => $pid( 'mentions-legales' ) ),
		array( 'title' => 'Politique de confidentialité', 'page' => $pid( 'politique-de-confidentialite' ) ),
		array( 'title' => 'Comment venir ? Complexe du Lautard', 'page' => $pid( 'le-club/infrastructures' ) ),
	) );
}

/** Texte de la page d'entrée « Nous rejoindre ». */
function acr_rejoindre_content() {
	return "<!-- wp:html -->\n<p class=\"lead\">Joueur ou joueuse, parent d'un futur rugbyman, bénévole ou chef d'entreprise : rejoignez la famille castanéenne au complexe sportif du Lautard.</p><h2 class=\"s-title\">Pourquoi nous rejoindre ?</h2><ul class=\"ticks\"><li>Pour jouer au rugby à tout âge, de l'école de rugby aux séniors.</li><li>Pour participer à l'histoire et à la vie d'un club fondé en 1969.</li><li>Pour vivre une aventure humaine collective.</li><li>Pour partager la passion du rugby et la bonne humeur.</li></ul>\n<!-- /wp:html -->";
}

/** Texte de la page « S'inscrire au club ». */
function acr_inscriptions_content() {
	$home = home_url( '/' );
	return "<!-- wp:html -->\n<p class=\"lead\">Vous voulez jouer à l'Avenir Castanéen Rugby ? Voici comment faire, quelle que soit votre catégorie. Vous pouvez prendre contact avec nous à tout moment de la saison.</p>"
		. "<h2 class=\"s-title\">Les étapes</h2><ol class=\"steps\"><li><b>Prendre contact</b>Écrivez-nous depuis le formulaire du site ou par e-mail, en précisant l'âge et l'expérience du joueur ou de la joueuse.</li><li><b>Venir essayer</b>Le club vous propose une ou plusieurs séances d'essai au complexe sportif du Lautard, avec l'équipe de votre catégorie.</li><li><b>Compléter la licence</b>Le club vous envoie le lien pour remplir votre licence FFR en ligne et la liste des pièces à fournir.</li><li><b>Régler la cotisation</b>La licence est validée dès réception du dossier complet et de la cotisation.</li></ol>"
		. "<h2 class=\"s-title\">Nos catégories</h2><div class=\"tbl-wrap\"><table class=\"acr-table\"><thead><tr><th scope=\"col\">Catégorie</th><th scope=\"col\">Âge ou années de naissance</th><th scope=\"col\">Équipes</th></tr></thead><tbody>"
		. "<tr><th scope=\"row\"><a href=\"{$home}ecole-de-rugby/\">École de rugby</a></th><td>nés de 2013 à 2023</td><td>Baby rugby, U6, U8, U10, U12, U14 (entente avec Saint-Orens)</td></tr>"
		. "<tr><th scope=\"row\"><a href=\"{$home}academie/cadets-nationaux/\">Cadets</a></th><td>moins de 16 ans</td><td>Cadets nationaux et régionaux (Académie)</td></tr>"
		. "<tr><th scope=\"row\"><a href=\"{$home}academie/juniors-nationaux/\">Juniors</a></th><td>moins de 18 et 19 ans</td><td>Juniors nationaux (U18) et régionaux (U19) (Académie)</td></tr>"
		. "<tr><th scope=\"row\"><a href=\"{$home}cel/\">CEL</a></th><td>16 à 23 ans</td><td>Centre d'Entraînement Labellisé : 25 jeunes joueurs à fort potentiel</td></tr>"
		. "<tr><th scope=\"row\"><a href=\"{$home}nos-equipes/effectif-federale-2/\">Séniors</a></th><td>18 ans et plus</td><td>Fédérale 2 et Fédérale 2B</td></tr>"
		. "</tbody></table></div>"
		. "<h2 class=\"s-title\">Tarifs</h2><p>École de rugby, saison 2026/2027 : baby rugby 80 €, U6 150 €, U8 à U14 180 €, avec 30 € de réduction à partir du 2<sup>e</sup> enfant inscrit (hors baby rugby). Années de naissance et horaires détaillés sur la page <a class=\"lnk\" href=\"{$home}ecole-de-rugby/\">École de rugby</a>.</p>"
		. "<p class=\"todo\"><b>À fournir par le club</b> · cotisations cadets, juniors, CEL et séniors, dates des séances d'essai et documents d'inscription à télécharger.</p>"
		. "<div class=\"cta-box\"><span>Une question sur votre inscription ?</span><a class=\"btn\" href=\"{$home}nous-rejoindre/?sujet=inscription#contact-form\">Nous écrire</a></div>\n<!-- /wp:html -->";
}


/**
 * Aligne les partenaires sur data/partners.json (répartition de la saison affichée au Lautard).
 * Crée les nouveaux, renomme, change le niveau et l'ordre des existants, et met en brouillon
 * ceux qui ne sont plus partenaires (récupérables dans Partenaires › Brouillons).
 * Ne tourne qu'une fois par version de la liste : les changements faits ensuite à la main sont gardés.
 */
define( 'ACR_PARTNERS_VERSION', '2026-27h' );
function acr_partners_sync() {
	$list = json_decode( (string) file_get_contents( ACR_DIR . '/data/partners.json' ), true ) ?: array(); // phpcs:ignore
	$find = function ( $title ) {
		$q = get_posts( array( 'post_type' => 'acr_partenaire', 'title' => $title, 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids' ) );
		return $q ? (int) $q[0] : 0;
	};
	$keep = array();
	$new  = 0;
	foreach ( $list as $k => $p ) {
		$id = $find( $p['nom'] );
		if ( ! $id && ! empty( $p['ancien_nom'] ) ) { $id = $find( $p['ancien_nom'] ); }
		if ( $id ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => $p['nom'], 'menu_order' => $k, 'post_status' => 'publish' ) );
		} else {
			$id = wp_insert_post( array( 'post_type' => 'acr_partenaire', 'post_status' => 'publish', 'post_title' => $p['nom'], 'menu_order' => $k ) );
			update_post_meta( $id, 'acr_url', $p['url'] ?? '' );
			update_post_meta( $id, 'acr_bandeau', '1' );
			$new++;
		}
		update_post_meta( $id, 'acr_niveau', $p['niveau'] );
		if ( isset( $p['une'] ) ) { update_post_meta( $id, 'acr_une', $p['une'] ? '1' : '0' ); }
		if ( ! empty( $p['url'] ) && '' === (string) get_post_meta( $id, 'acr_url', true ) ) { update_post_meta( $id, 'acr_url', $p['url'] ); }
		foreach ( (array) ( $p['fiche'] ?? array() ) as $fk => $fv ) {
			if ( '' === (string) get_post_meta( $id, 'acr_' . $fk, true ) ) { update_post_meta( $id, 'acr_' . $fk, $fv ); }
		}
		// Logo : posé s'il manque, ou remplacé quand le logo actuel vient du thème et que le fichier a changé
		// (un logo choisi à la main dans l'administration n'est jamais remplacé).
		$thumb = (int) get_post_thumbnail_id( $id );
		$from  = $thumb ? (string) get_post_meta( $thumb, '_acr_seed_file', true ) : '';
		if ( $thumb && $from && ! empty( $p['logo'] ) && $from !== $p['logo'] ) {
			$logo = acr_seed_media( ACR_DIR . '/assets/partners/' . $p['logo'], $p['nom'] );
			if ( $logo ) { set_post_thumbnail( $id, $logo ); }
		}
		if ( ! has_post_thumbnail( $id ) && ! empty( $p['logo'] ) ) {
			$logo = acr_seed_media( ACR_DIR . '/assets/partners/' . $p['logo'], $p['nom'] );
			if ( $logo ) { set_post_thumbnail( $id, $logo ); }
		}
		$keep[] = $id;
	}
	foreach ( get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => -1, 'post_status' => 'publish', 'fields' => 'ids', 'post__not_in' => $keep ?: array( 0 ) ) ) as $old ) {
		wp_update_post( array( 'ID' => $old, 'post_status' => 'draft' ) );
	}
	update_option( 'acr_partners_version', ACR_PARTNERS_VERSION );
	return $new;
}
add_action( 'init', function () {
	if ( get_option( 'acr_partners_version' ) !== ACR_PARTNERS_VERSION && get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
		acr_partners_sync();
	}
}, 30 );

/**
 * Offres d'emploi retirées du site pour l'instant (demande du club, 10/12/2026).
 * La page passe en brouillon (récupérable dans Pages › Brouillons) et ses liens de menu sont supprimés.
 * Pour la remettre : publier la page et l'ajouter au menu Entreprises dans Apparence › Menus.
 */
function acr_masquer_offres_emploi() {
	$p = get_page_by_path( 'partenaires/offres-emploi' );
	if ( ! $p ) { return; }
	if ( 'publish' === $p->post_status ) { wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) ); }
	foreach ( wp_get_nav_menus() as $m ) {
		foreach ( (array) wp_get_nav_menu_items( $m->term_id, array( 'post_status' => 'any' ) ) as $it ) {
			if ( 'post_type' === $it->type && (int) $it->object_id === (int) $p->ID ) { wp_delete_post( $it->ID, true ); }
		}
	}
	update_option( 'acr_emploi_masque', 1 );
}
add_action( 'init', function () {
	if ( ! get_option( 'acr_emploi_masque' ) ) { acr_masquer_offres_emploi(); }
}, 31 );

/**
 * Effectifs et staffs fournis par le club (data/effectifs.json, compositions du 21/12/2026).
 * Pour chaque équipe listée : crée les fiches manquantes, met à jour poste/fonction et ordre,
 * et met en brouillon les fiches de cette équipe qui ne sont plus dans la liste, seulement si
 * personne ne les a complétées (ni photo, ni texte, ni champ rempli) : rien n'est supprimé.
 * Ne tourne qu'une fois par version du fichier : les changements faits ensuite à la main sont gardés.
 */
function acr_effectifs_sync() {
	$data = json_decode( (string) file_get_contents( ACR_DIR . '/data/effectifs.json' ), true ); // phpcs:ignore
	if ( empty( $data['equipes'] ) ) { return 0; }
	$new = 0;
	foreach ( $data['equipes'] as $team => $list ) {
		if ( ! term_exists( $team, 'acr_equipe' ) ) { continue; }
		$keep = array();
		foreach ( $list as $k => $m ) {
			$type = 'staff' === $m['type'] ? 'staff' : 'joueur';
			$have = get_posts( array( 'post_type' => 'acr_membre', 'title' => $m['nom'], 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'acr_equipe', 'field' => 'slug', 'terms' => $team ) ) ) );
			if ( $have ) {
				$id = (int) $have[0];
				wp_update_post( array( 'ID' => $id, 'menu_order' => $k, 'post_status' => 'publish' ) );
			} else {
				$id = wp_insert_post( array( 'post_type' => 'acr_membre', 'post_status' => 'publish', 'post_title' => $m['nom'], 'menu_order' => $k ) );
				if ( ! $id || is_wp_error( $id ) ) { continue; }
				wp_set_object_terms( $id, $team, 'acr_equipe' );
				$new++;
			}
			update_post_meta( $id, 'acr_type', $type );
			// Une fonction déjà précisée à la main n'est pas écrasée par « Encadrement ».
			if ( 'Encadrement' !== $m['role'] || '' === (string) get_post_meta( $id, 'acr_role', true ) ) { update_post_meta( $id, 'acr_role', $m['role'] ); }
			$keep[] = $id;
		}
		$old = get_posts( array( 'post_type' => 'acr_membre', 'numberposts' => -1, 'post_status' => 'publish', 'fields' => 'ids', 'post__not_in' => $keep ?: array( 0 ), 'tax_query' => array( array( 'taxonomy' => 'acr_equipe', 'field' => 'slug', 'terms' => $team ) ) ) );
		foreach ( $old as $oid ) {
			$filled = has_post_thumbnail( $oid ) || '' !== trim( (string) get_post_field( 'post_content', $oid ) );
			foreach ( array_keys( acr_membre_fields() ) as $f ) { $filled = $filled || '' !== (string) get_post_meta( $oid, $f, true ); }
			if ( ! $filled ) { wp_update_post( array( 'ID' => $oid, 'post_status' => 'draft' ) ); }
		}
	}
	update_option( 'acr_effectifs_version', $data['version'] ?? '' );
	return $new;
}
add_action( 'init', function () {
	if ( ! function_exists( 'acr_membre_fields' ) ) { return; }
	$v = (string) ( json_decode( (string) file_get_contents( ACR_DIR . '/data/effectifs.json' ), true )['version'] ?? '' ); // phpcs:ignore
	if ( $v && get_option( 'acr_effectifs_version' ) !== $v && get_posts( array( 'post_type' => 'acr_membre', 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids' ) ) ) {
		acr_effectifs_sync();
	}
}, 32 );
