<?php
/**
 * Thème Avenir Castanéen Rugby.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'ACR_VERSION', '1.2.0' );
define( 'ACR_DIR', get_template_directory() );
define( 'ACR_URI', get_template_directory_uri() );

require ACR_DIR . '/inc/helpers.php';
require ACR_DIR . '/inc/setup.php';
require ACR_DIR . '/inc/content-types.php';
require ACR_DIR . '/inc/meta-boxes.php';
require ACR_DIR . '/inc/settings.php';
require ACR_DIR . '/inc/menus.php';
require ACR_DIR . '/inc/team.php';
require ACR_DIR . '/inc/ffr.php';
require ACR_DIR . '/inc/ffr-render.php';
require ACR_DIR . '/inc/seed.php';
require ACR_DIR . '/inc/assistant.php';
require ACR_DIR . '/inc/assistant-kb.php';
require ACR_DIR . '/inc/assistant-ia.php';
require ACR_DIR . '/inc/contact.php';
require ACR_DIR . '/inc/newsletter.php';
require ACR_DIR . '/inc/newsletters.php';
require ACR_DIR . '/inc/map.php';
