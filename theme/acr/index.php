<?php
/**
 * Liste des actualités (page des articles, catégories, recherche).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
$title = is_category() ? single_cat_title( '', false ) : ( is_search() ? 'Recherche : ' . get_search_query() : 'Actualités' );
acr_page_head( $title );
$current = is_category() ? get_queried_object()->slug : '';
$base    = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' );
?>
<section class="content">
	<div class="wrap">
		<?php if ( ! is_search() ) : ?>
		<div class="filters" role="group" aria-label="Filtrer par catégorie"><span>Filtrer par :</span>
			<a class="<?php echo $current ? '' : 'on'; ?>" href="<?php echo esc_url( $base ); ?>">Toutes</a>
			<?php
			foreach ( get_categories( array( 'hide_empty' => true, 'exclude' => array( get_option( 'default_category' ) ) ) ) as $c ) {
				echo '<a class="' . ( $current === $c->slug ? 'on' : '' ) . '" href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a>';
			}
			?>
		</div>
		<?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="news-list">
				<?php while ( have_posts() ) : the_post(); acr_news_card( get_the_ID() ); endwhile; ?>
			</div>
			<div class="pager"><?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => '‹ Précédent', 'next_text' => 'Suivant ›' ) ); ?></div>
		<?php else : ?>
			<p>Aucun article pour le moment.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
