<?php
/** Tipos de conteúdo e endereços /pt/… e /en/… */
defined( 'ABSPATH' ) || exit;

const MEC_PATHS = array( 'mec_service' => 'services', 'mec_equipment' => 'equipment' );

function mec_register_types(): void {
	$common = array(
		'public'       => true,
		'show_in_rest' => false,
		'has_archive'  => false,
		'rewrite'      => false,
		'hierarchical' => false,
		'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
	);
	register_post_type( 'mec_service', $common + array(
		'menu_icon'     => 'dashicons-hammer',
		'menu_position' => 20,
		'labels'        => array( 'name' => 'Serviços', 'singular_name' => 'Serviço', 'add_new_item' => 'Novo serviço', 'edit_item' => 'Editar serviço', 'view_item' => 'Ver serviço', 'all_items' => 'Todos os serviços', 'search_items' => 'Procurar serviços', 'not_found' => 'Sem serviços', 'featured_image' => 'Imagem do cartão', 'set_featured_image' => 'Escolher imagem', 'remove_featured_image' => 'Remover imagem' ),
	) );
	register_post_type( 'mec_equipment', $common + array(
		'menu_icon'     => 'dashicons-admin-tools',
		'menu_position' => 21,
		'labels'        => array( 'name' => 'Equipamentos', 'singular_name' => 'Equipamento', 'add_new_item' => 'Novo equipamento', 'edit_item' => 'Editar equipamento', 'view_item' => 'Ver equipamento', 'all_items' => 'Todos os equipamentos', 'search_items' => 'Procurar equipamentos', 'not_found' => 'Sem equipamentos', 'featured_image' => 'Imagem do produto', 'set_featured_image' => 'Escolher imagem', 'remove_featured_image' => 'Remover imagem' ),
	) );
	register_post_type( 'mec_message', array(
		'public'        => false,
		'show_ui'       => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-email',
		'menu_position' => 22,
		'supports'      => array( 'title' ),
		'map_meta_cap'  => true,
		'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
		'labels'        => array( 'name' => 'Mensagens', 'singular_name' => 'Mensagem', 'edit_item' => 'Mensagem recebida', 'all_items' => 'Todas as mensagens', 'search_items' => 'Procurar mensagens', 'not_found' => 'Sem mensagens' ),
	) );
}
add_action( 'init', 'mec_register_types' );

function mec_register_routes(): void {
	add_rewrite_rule( '^(pt|en)/?$', 'index.php?mec_lang=$matches[1]&mec_view=home', 'top' );
	add_rewrite_rule( '^(pt|en)/portfolio/?$', 'index.php?mec_lang=$matches[1]&mec_view=portfolio', 'top' );
	foreach ( MEC_PATHS as $type => $path ) {
		add_rewrite_rule( "^(pt|en)/{$path}/([^/]+)/?$", "index.php?mec_lang=\$matches[1]&post_type={$type}&name=\$matches[2]", 'top' );
	}
	add_rewrite_rule( '^(pt|en)/(.+?)/?$', 'index.php?mec_lang=$matches[1]&pagename=$matches[2]', 'top' );
}
add_action( 'init', 'mec_register_routes' );

add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'mec_lang', 'mec_view' ) ) );

add_filter( 'post_type_link', function ( $link, $post ) {
	if ( isset( MEC_PATHS[ $post->post_type ] ) && $post->post_name && ! in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ) {
		return mec_url( MEC_PATHS[ $post->post_type ] . '/' . $post->post_name, is_admin() ? 'pt' : null );
	}
	return $link;
}, 10, 2 );
add_filter( 'page_link', function ( $link, $id ) {
	$post = get_post( $id );
	return $post && $post->post_name && 'publish' === $post->post_status ? mec_url( get_page_uri( $post ), is_admin() ? 'pt' : null ) : $link;
}, 10, 2 );

/** As vistas próprias não têm artigos por trás: evita consultas inúteis. */
add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->get( 'mec_view' ) ) {
		$query->set( 'posts_per_page', 1 );
		$query->set( 'no_found_rows', true );
	}
} );

add_filter( 'redirect_canonical', fn( $url ) => get_query_var( 'mec_lang' ) ? false : $url );

/** "/" segue o idioma do browser; caminhos antigos sem idioma ganham o prefixo. */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_preview() || is_customize_preview() || get_query_var( 'mec_lang' ) ) {
		return;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $base && str_starts_with( $path, $base ) ) {
		$path = trim( substr( $path, strlen( $base ) ), '/' );
	}
	$root = ( '' === $path || 'index.php' === $path ) && is_home();
	if ( $root || ( is_404() && preg_match( '#^(portfolio|services/[^/]+|equipment/[^/]+)$#', $path ) ) ) {
		header( 'Vary: Accept-Language' );
		nocache_headers();
		wp_safe_redirect( mec_url( $root ? '' : $path, mec_browser_lang() ), 302 );
		exit;
	}
}, 5 );

function mec_browser_lang(): string {
	$best = array( 'pt', -1.0 );
	foreach ( explode( ',', strtolower( (string) ( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '' ) ) ) as $part ) {
		$bits = explode( ';q=', trim( $part ) );
		$code = substr( $bits[0], 0, 2 );
		$q    = isset( $bits[1] ) ? (float) $bits[1] : 1.0;
		if ( isset( MEC_LANGS[ $code ] ) && $q > $best[1] ) {
			$best = array( $code, $q );
		}
	}
	return $best[0];
}

/** Todos os itens de um tipo, pela ordem definida no admin. */
function mec_items( string $type ): array {
	static $cache = array();
	return $cache[ $type ] ??= get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ) ) );
}

/** Endereço da página actual noutro idioma. */
function mec_current_url( string $lang ): string {
	if ( 'portfolio' === get_query_var( 'mec_view' ) ) {
		return mec_url( 'portfolio', $lang );
	}
	if ( is_singular( array_keys( MEC_PATHS ) ) ) {
		$post = get_queried_object();
		return mec_url( MEC_PATHS[ $post->post_type ] . '/' . $post->post_name, $lang );
	}
	return is_page() ? mec_url( get_page_uri( get_queried_object() ), $lang ) : mec_url( '', $lang );
}

/* O site não usa comentários nem XML-RPC, e não expõe a lista de utilizadores. */
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( str_starts_with( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
	}
	return $endpoints;
} );
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	}
}, 1 );
