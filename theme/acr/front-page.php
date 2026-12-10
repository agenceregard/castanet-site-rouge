<?php
/**
 * Accueil : article à la une, prochain match, actualités + brèves, matchs et classement, boutique, partenaires.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$breves_cat = get_category_by_slug( 'breves' );
$exclude    = $breves_cat ? array( $breves_cat->term_id ) : array();

// Article à la une : le dernier article épinglé, sinon le dernier article avec photo.
$sticky = get_option( 'sticky_posts' );
$une    = get_posts( array( 'numberposts' => 1, 'post__in' => $sticky ?: array( 0 ), 'ignore_sticky_posts' => true ) );
if ( ! $une ) { $une = get_posts( array( 'numberposts' => 1, 'category__not_in' => $exclude, 'meta_key' => '_thumbnail_id' ) ); }
$une = $une ? $une[0] : null;
?>
<section class="hero" aria-labelledby="une">
	<?php
	if ( $une && has_post_thumbnail( $une ) ) {
		echo get_the_post_thumbnail( $une, 'full', array( 'alt' => '', 'fetchpriority' => 'high', 'loading' => 'eager' ) );
	} else {
		echo '<img src="' . acr_img( 'hero-lautard.jpg' ) . '" alt="Le complexe sportif du Lautard un jour de match" width="1920" height="1080" fetchpriority="high">'; // phpcs:ignore
	}
	?>
	<div class="wrap">
		<span class="tag">À la une</span>
		<?php if ( $une ) : ?>
			<h1 id="une"><?php echo esc_html( get_the_title( $une ) ); ?></h1>
			<p><?php echo esc_html( get_the_excerpt( $une ) ); ?></p>
			<a href="<?php echo esc_url( get_permalink( $une ) ); ?>" class="btn btn-ghost">Lire la suite</a>
		<?php else : ?>
			<h1 id="une">Avenir Castanéen Rugby</h1>
			<p>Le club de rugby de Castanet-Tolosan depuis 1969.</p>
		<?php endif; ?>
	</div>
</section>

<?php acr_render_next_card(); ?>

<section class="news-sec" id="actualites">
	<div class="wrap news-layout">
		<div>
			<h2 class="s-title">Les actualités</h2>
			<div class="news-grid">
				<?php
				$news = get_posts( array( 'numberposts' => 5, 'category__not_in' => $exclude, 'post__not_in' => $une ? array( $une->ID ) : array(), 'ignore_sticky_posts' => true ) );
				foreach ( $news as $i => $p ) {
					$cat = acr_main_cat( $p->ID );
					$img = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, $i ? 'acr-card' : 'large', array( 'alt' => '', 'loading' => 'lazy' ) ) : '<img src="' . acr_img( 'hero-lautard.jpg' ) . '" alt="" loading="lazy">';
					echo '<a class="ncard' . ( $i ? '' : ' big' ) . '" href="' . esc_url( get_permalink( $p ) ) . '">' . $img; // phpcs:ignore
					if ( $cat ) { echo '<span class="cat">' . esc_html( $cat->name ) . '</span>'; }
					echo '<h3>' . esc_html( get_the_title( $p ) ) . '</h3></a>';
				}
				if ( ! $news ) { echo '<p>Les premières actualités arrivent bientôt.</p>'; }
				?>
			</div>
			<div class="center"><a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/' ) ); ?>" class="btn">Toutes les actualités</a></div>
		</div>
		<aside aria-labelledby="breves-t">
			<h2 class="s-title" id="breves-t">Les brèves</h2>
			<ul class="breves">
				<?php
				$breves = $breves_cat ? get_posts( array( 'numberposts' => 6, 'cat' => $breves_cat->term_id ) ) : array();
				foreach ( $breves as $b ) {
					$ts   = get_post_timestamp( $b );
					$link = get_post_meta( $b->ID, 'acr_lien', true ) ?: ( trim( $b->post_content ) ? get_permalink( $b ) : '' );
					echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' : '<div class="nolink">' );
					echo '<span class="d"><b>' . esc_html( wp_date( 'j', $ts ) ) . '</b><small>' . esc_html( acr_mois_court( $ts ) ) . '</small></span><span class="t">' . esc_html( get_the_title( $b ) ) . '</span>';
					echo ( $link ? '</a>' : '</div>' ) . '</li>';
				}
				if ( ! $breves ) { echo '<li><span class="t">Aucune brève pour le moment.</span></li>'; }
				?>
				<li><a href="<?php echo esc_url( acr_url( 'don_url' ) ); ?>" target="_blank" rel="noopener"><span class="d"><b>♥</b><small>don</small></span><span class="t">Soutenez le club : don défiscalisé via HelloAsso</span></a></li>
			</ul>
			<?php if ( $breves_cat ) : ?>
				<a href="<?php echo esc_url( get_category_link( $breves_cat ) ); ?>" class="breves-more">Toutes les brèves <?php echo acr_icon( 'arrow' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</aside>
	</div>
</section>

<?php
// Bandeau matchs : un panneau par équipe, on passe de l'une à l'autre par onglets, flèches ou glissement.
$band_keys = apply_filters( 'acr_home_teams', array( 'federale-2', 'federale-2b', 'cadets-nationaux', 'cadets-regionaux' ) );
$band      = array();
foreach ( $band_keys as $k ) { $t = acr_ffr_team( $k ); if ( $t ) { $band[ $k ] = $t; } }
$labels    = wp_list_pluck( acr_ffr_teams(), 'label' );
?>
<section class="band bg-texture" id="matchs">
	<div class="wrap">
		<?php if ( count( $band ) > 1 ) : ?>
		<div class="tm-switch">
			<button type="button" class="tm-arrow" data-step="-1" aria-label="Équipe précédente"><?php echo acr_icon( 'left' ); // phpcs:ignore ?></button>
			<div class="tm-tabs" role="tablist" aria-label="Choisir une équipe">
				<?php $i = 0; foreach ( $band as $k => $t ) : ?>
					<button type="button" role="tab" id="tmt-<?php echo esc_attr( $k ); ?>" aria-controls="tmp-<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo $i ? 'false' : 'true'; ?>"<?php echo $i ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $labels[ $k ] ?? $t['label'] ?? $k ); ?></button>
				<?php $i++; endforeach; ?>
			</div>
			<button type="button" class="tm-arrow" data-step="1" aria-label="Équipe suivante"><?php echo acr_icon( 'arrow' ); // phpcs:ignore ?></button>
		</div>
		<?php endif; ?>
		<div class="tm-panels">
		<?php $i = 0; foreach ( $band as $k => $team ) : ?>
			<div class="band-grid tm-panel" role="tabpanel" id="tmp-<?php echo esc_attr( $k ); ?>" aria-labelledby="tmt-<?php echo esc_attr( $k ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
				<div class="fixtures">
					<h2 class="s-title">Prochains matchs</h2>
					<?php acr_render_track( 'track-' . $k, 'Prochains matchs, faites défiler', acr_ffr_upcoming( $team ), 'Aucun match programmé pour le moment.' ); ?>
					<h2 class="s-title" style="margin-top:44px">Derniers résultats</h2>
					<?php acr_render_track( 'trackRes-' . $k, 'Derniers résultats, faites défiler', acr_ffr_played( $team ), 'Aucun résultat pour le moment.' ); ?>
					<div class="center"><a href="<?php echo esc_url( add_query_arg( 'equipe', $k, acr_calendar_url() ) ); ?>" class="btn">Calendrier complet</a></div>
				</div>
				<div class="classement">
					<h2 class="s-title">Classement</h2>
					<?php acr_render_table_excerpt( $team['classement'] ?? array() ); ?>
					<div class="center"><a href="<?php echo esc_url( add_query_arg( 'equipe', $k, acr_ranking_url() ) ); ?>" class="btn">Classement complet</a></div>
				</div>
			</div>
		<?php $i++; endforeach; ?>
		</div>
		<p class="upd-band"><?php echo esc_html( acr_ffr_updated_text() ); ?></p>
	</div>
</section>

<div class="shop-strip" id="boutique">
	<div class="wrap">
		<span><?php echo acr_icon( 'bag' ); // phpcs:ignore ?>Maillots et produits du club disponibles sur la boutique en ligne</span>
		<a href="<?php echo esc_url( acr_url( 'boutique_url' ) ); ?>" target="_blank" rel="noopener">Accéder à la boutique <?php echo acr_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
</div>

<?php
$logos = get_posts( array( 'post_type' => 'acr_partenaire', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC', 'meta_query' => array( 'relation' => 'AND', array( 'key' => 'acr_niveau', 'value' => array( 'institutionnel', 'majeur' ), 'compare' => 'IN' ), array( 'relation' => 'OR', array( 'key' => 'acr_bandeau', 'value' => '1' ), array( 'key' => 'acr_bandeau', 'compare' => 'NOT EXISTS' ) ) ) ) ); // Accueil : partenaires institutionnels et majeurs.
$logos = array_values( array_filter( $logos, 'has_post_thumbnail' ) );
if ( $logos ) :
	$partners_page = acr_template_url( 'templates/partenaires.php' );
	?>
<section class="pmarquee" aria-label="Nos partenaires">
	<div class="wrap pm-head">
		<span>Ils soutiennent l'ACR</span>
		<?php if ( $partners_page ) : ?><a href="<?php echo esc_url( $partners_page ); ?>">Tous nos partenaires <?php echo acr_icon( 'arrow' ); // phpcs:ignore ?></a><?php endif; ?>
	</div>
	<div class="pm-viewport"><div class="pm-track" style="--pm-dur:<?php echo esc_attr( count( $logos ) * 2.6 ); ?>s">
		<?php
		foreach ( array( 0, 1 ) as $copy ) {
			foreach ( $logos as $p ) {
				$url = get_post_meta( $p->ID, 'acr_url', true );
				$img = get_the_post_thumbnail( $p, 'medium', array( 'alt' => $copy ? '' : get_the_title( $p ), 'loading' => 'lazy' ) );
				$hid = $copy ? ' aria-hidden="true" tabindex="-1"' : '';
				echo $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" title="' . esc_attr( get_the_title( $p ) ) . '"' . $hid . '>' . $img . '</a>' : '<span title="' . esc_attr( get_the_title( $p ) ) . '"' . ( $copy ? ' aria-hidden="true"' : '' ) . '>' . $img . '</span>'; // phpcs:ignore
			}
		}
		?>
	</div></div>
</section>
<?php endif; ?>
<?php
get_footer();
