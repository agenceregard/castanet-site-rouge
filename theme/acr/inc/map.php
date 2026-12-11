<?php
/**
 * Carte d'accès au stade : remplace le bloc « map-ph » des pages par une carte Google Maps
 * (sans clé d'API) et des liens d'itinéraire. L'adresse vient de Réglages ACR › Adresse du stade.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function acr_map_html() {
	$adr   = acr_url( 'adresse' );
	$q     = rawurlencode( $adr );
	$embed = 'https://maps.google.com/maps?q=' . $q . '&z=15&hl=fr&output=embed';
	$gmaps = 'https://www.google.com/maps/dir/?api=1&destination=' . $q;
	$waze  = 'https://waze.com/ul?q=' . $q . '&navigate=yes';
	$apple = 'https://maps.apple.com/?daddr=' . $q;
	ob_start();
	?>
	<div class="acr-map">
		<div class="acr-map-frame">
			<iframe src="<?php echo esc_url( $embed ); ?>" title="Carte d'accès : <?php echo esc_attr( $adr ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
		</div>
		<p class="acr-map-adr"><?php echo acr_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( $adr ); ?></p>
		<p class="acr-map-go">
			<a class="btn" href="<?php echo esc_url( $gmaps ); ?>" target="_blank" rel="noopener">Itinéraire</a>
			<a href="<?php echo esc_url( $waze ); ?>" target="_blank" rel="noopener">Waze</a>
			<a href="<?php echo esc_url( $apple ); ?>" target="_blank" rel="noopener">Plans (iPhone)</a>
		</p>
	</div>
	<?php
	return ob_get_clean();
}

add_filter( 'the_content', function ( $c ) {
	if ( false === strpos( $c, 'map-ph' ) ) { return $c; }
	return preg_replace( '#<div class="map-ph"[^>]*>.*?</div>#s', acr_map_html(), $c );
}, 20 );

add_shortcode( 'acr_carte', 'acr_map_html' );
