<?php
/**
 * Page classique. Une page vide (ex. « Le club ») liste ses sous-pages.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	acr_page_head( null, has_excerpt() ? get_the_excerpt() : '' );
	?>
	<section class="content">
		<div class="wrap">
			<?php if ( acr_is_org_page() ) { acr_org_banner(); } ?>
			<?php if ( trim( get_the_content() ) ) : ?>
				<div class="prose"><?php the_content(); ?></div>
			<?php endif; ?>
			<?php
			$kids = get_pages( array( 'parent' => get_the_ID(), 'sort_column' => 'menu_order,post_title' ) );
			if ( $kids && ! trim( get_the_content() ) ) :
				?>
				<div class="cat-grid">
					<?php foreach ( $kids as $k ) : ?>
						<a href="<?php echo esc_url( get_permalink( $k ) ); ?>"><b><?php echo esc_html( $k->post_title ); ?></b><small>Voir la page</small></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
