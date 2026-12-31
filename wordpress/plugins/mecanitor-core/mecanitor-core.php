<?php
/**
 * Plugin Name: Mecanitor — Conteúdos
 * Description: Serviços, equipamentos, textos PT/EN, formulário de contacto e importador do site Mecanitor.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Text Domain: mecanitor
 */
defined( 'ABSPATH' ) || exit;

define( 'MEC_VERSION', '1.0.0' );
define( 'MEC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEC_URL', plugin_dir_url( __FILE__ ) );

require MEC_DIR . 'inc/i18n.php';
require MEC_DIR . 'inc/types.php';
require MEC_DIR . 'inc/seo.php';
require MEC_DIR . 'inc/contact.php';
if ( is_admin() ) {
	require MEC_DIR . 'inc/fields.php';
	require MEC_DIR . 'inc/admin.php';
	require MEC_DIR . 'inc/import.php';
}

register_activation_hook( __FILE__, function () {
	mec_register_types();
	mec_register_routes();
	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
