<?php
// Appelé par preparer-wordpress.sh : active le thème, puis installe le contenu du dépôt (theme/acr/data).
$_SERVER['HTTP_HOST']   = 'localhost:8088';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
if ( 'theme' === $argv[2] ) {
	update_option( 'blogname', 'Avenir Castanéen Rugby' );
	update_option( 'blogdescription', '' );
	update_option( 'timezone_string', 'Europe/Paris' );
	update_option( 'permalink_structure', '/%postname%/' );
	switch_theme( 'acr' );
	exit;
}
$n = acr_seed();
update_option( 'acr_assistant', array( 'mode' => 'public' ), false ); // bulle de l'assistant visible par tous
// Données FFR de départ et logos déjà copiés : le Worker les remplace par les données à jour.
$depot = dirname( __DIR__ ) . '/donnees';
$dir   = wp_upload_dir()['basedir'] . '/acr-ffr';
wp_mkdir_p( $dir );
$logos = array();
foreach ( json_decode( file_get_contents( "$depot/logos-ffr.json" ), true ) as $id => $f ) {
	copy( "$depot/logos-ffr/$f", "$dir/$f" );
	$logos[ $id ] = array( 'file' => $f, 'ts' => time() );
}
update_option( 'acr_ffr_logos', $logos, false );
update_option( 'acr_ffr_data', json_decode( file_get_contents( "$depot/ffr-depart.json" ), true ), false );
echo "{$n['pages']} pages, {$n['partners']} partenaires, {$n['posts']} articles, " . count( $logos ) . " logos adverses\n";
