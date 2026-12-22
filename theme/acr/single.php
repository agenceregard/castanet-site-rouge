<?php
/**
 * Un article.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	$cat = acr_main_cat();
	?>
	<header class="ph-plain"><div class="wrap">
		<?php echo acr_breadcrumb(); // phpcs:ignore ?>
		<p class="art-meta"><?php echo $cat ? '<a href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a> · ' : ''; ?><?php echo esc_html( acr_date_fr( get_post_timestamp() ) ); ?></p>
		<h1><?php the_title(); ?></h1>
	</div></header>
	<section class="content">
		<div class="wrap">
			<article class="prose article">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="art-photo"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></figure>
				<?php endif; ?>
				<?php the_content(); ?>
			</article>
			<?php
			$more = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'category__in' => $cat ? array( $cat->term_id ) : array() ) );
			if ( $more ) :
				?>
				<h2 class="s-title">À lire aussi</h2>
				<div class="news-list"><?php foreach ( $more as $p ) { acr_news_card( $p->ID ); } ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
