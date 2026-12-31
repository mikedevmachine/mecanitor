<?php
/** Título, descrição, canonical, hreflang e sitemap nos dois idiomas. */
defined( 'ABSPATH' ) || exit;

function mec_default_meta( string $key, string $lang ): string {
	$defaults = array(
		'title_pt' => 'Mecanitor — Inspirados pelo Design, fabricamos funcionalidade',
		'title_en' => 'Mecanitor — Inspired by design, we manufacture function',
		'desc_pt'  => 'Serralharia civil em ferro, inox, alumínio e aço corten, corte laser de chapa e tubo, quinagem e soldadura laser. Fundada em 1990, em Camarate.',
		'desc_en'  => 'Structural metalwork in iron, stainless steel, aluminium and corten steel, laser cutting of sheet and tube, bending and laser welding. Founded in 1990, near Lisbon.',
	);
	$own = mec_opt( "meta_{$key}_{$lang}" );
	return '' !== $own ? $own : $defaults[ "{$key}_{$lang}" ];
}

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( is_404() ) {
		return mec_t( 'notFound' ) . ' — Mecanitor';
	}
	if ( 'home' === get_query_var( 'mec_view' ) ) {
		return mec_default_meta( 'title', mec_lang() );
	}
	if ( 'portfolio' === get_query_var( 'mec_view' ) ) {
		return mec_t( 'portfolio' ) . ' — Mecanitor';
	}
	return is_singular() ? mec_full_title( get_queried_object_id() ) . ' — Mecanitor' : $title;
}, 20 );

add_filter( 'language_attributes', fn( $attrs ) => is_admin() ? $attrs : 'lang="' . esc_attr( MEC_LANGS[ mec_lang() ] ) . '"' );

add_action( 'wp', fn() => remove_action( 'wp_head', 'rel_canonical' ) );
add_action( 'wp_head', function () {
	if ( is_404() || ! ( get_query_var( 'mec_view' ) || is_singular() ) ) {
		return;
	}
	$lang = mec_lang();
	$desc = mec_default_meta( 'desc', $lang );
	$image = 0;
	if ( is_singular() ) {
		$id    = get_queried_object_id();
		$intro = trim( wp_strip_all_tags( mec_meta( $id, 'intro' ) ) );
		$desc  = '' !== $intro ? wp_html_excerpt( $intro, 300, '…' ) : '';
		$image = (int) get_post_thumbnail_id( $id );
	}
	if ( '' !== $desc ) {
		printf( "<meta name=\"description\" content=\"%s\">\n<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $desc ), esc_attr( $desc ) );
	}
	printf( "<meta property=\"og:title\" content=\"%s\">\n<meta property=\"og:type\" content=\"website\">\n<meta property=\"og:url\" content=\"%s\">\n", esc_attr( wp_get_document_title() ), esc_url( mec_current_url( $lang ) ) );
	$image = $image ?: (int) mec_opt( 'hero_image' );
	$src   = $image ? wp_get_attachment_image_url( $image, 'mec-l' ) : get_theme_file_uri( 'assets/img/hero.jpg' );
	if ( $src ) {
		printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $src ) );
	}
	printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( mec_current_url( $lang ) ) );
	foreach ( MEC_LANGS as $code => $tag ) {
		printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\">\n", esc_attr( $tag ), esc_url( mec_current_url( $code ) ) );
	}
	printf( "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\">\n", esc_url( mec_current_url( 'pt' ) ) );
}, 2 );

/* Sitemap: um só fornecedor com os dois idiomas, em /wp-sitemap.xml. */
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'mecanitor' === $name ? $provider : false, 10, 2 );
add_action( 'init', function () {
	if ( ! class_exists( 'WP_Sitemaps_Provider' ) ) {
		return;
	}
	wp_register_sitemap_provider( 'mecanitor', new class() extends WP_Sitemaps_Provider {
		public function __construct() {
			$this->name        = 'mecanitor';
			$this->object_type = 'mecanitor';
		}
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$paths = array( '', 'portfolio' );
			foreach ( MEC_PATHS as $type => $path ) {
				foreach ( mec_items( $type ) as $post ) {
					$paths[] = $path . '/' . $post->post_name;
				}
			}
			foreach ( get_pages() as $page ) {
				$paths[] = get_page_uri( $page );
			}
			$urls = array();
			foreach ( array_keys( MEC_LANGS ) as $lang ) {
				foreach ( $paths as $path ) {
					$urls[] = array( 'loc' => mec_url( $path, $lang ) );
				}
			}
			return $urls;
		}
		public function get_max_num_pages( $object_subtype = '' ) {
			return 1;
		}
	} );
}, 20 );
