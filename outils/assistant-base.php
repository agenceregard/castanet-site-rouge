<?php
// Appelé par exporter-site.py : écrit donnees/assistant.json, tout ce que l'assistant du site sait
// (pages, actualités, partenaires, newsletters, ancien site). Usage : php assistant-base.php <WordPress> <fichier>
$_SERVER['HTTP_HOST']   = 'localhost:8088';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
acr_kb_flush();
$docs = $titres = array();
$kb   = acr_kb();
foreach ( $kb['docs'] as $i => $d ) {
	$u = str_replace( array( home_url( '/wp-content/uploads/' ), home_url( '/wp-content/themes/acr/assets/' ), home_url( '/' ) ), array( '/medias/', '/assets/', '/' ), $d['u'] );
	$docs[] = array( 's' => $d['s'], 't' => $d['t'], 'u' => $u, 'x' => str_replace( home_url( '/' ), '/', $d['x'] ) );
	$titres[] = array_values( array_unique( acr_kb_tokens( preg_replace( '/\s*\(suite\)$/', '', $d['t'] ) ) ) );
}
$idx = $kb['idx'];
// Index calculé d'avance : le Worker n'a que quelques millisecondes par question.
$index = array( 'df' => $idx['df'], 'tf' => array_values( $idx['tf'] ), 'n' => array_values( $idx['len'] ), 'moyenne' => $idx['avg'], 'titres' => $titres );
file_put_contents( dirname( $argv[2] ) . '/assistant-index.json', wp_json_encode( $index ) . "\n" );
file_put_contents( $argv[2], wp_json_encode( array( 'docs' => $docs, 'syn' => acr_kb_syn(), 'stop' => array_keys( acr_kb_stop() ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n" );
echo count( $docs ), " passages pour l'assistant\n";
