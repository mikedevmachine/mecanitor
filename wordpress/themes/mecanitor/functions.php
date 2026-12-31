<?php
defined( 'ABSPATH' ) || exit;

/** Sem o plugin de conteúdos o tema não tem o que mostrar: avisa em vez de rebentar. */
if ( ! function_exists( 'mec_lang' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>O tema Mecanitor precisa do plugin <strong>Mecanitor — Conteúdos</strong> activo.</p></div>';
	} );
	add_action( 'template_redirect', function () {
		wp_die( 'Site em configuração.', 'Mecanitor', array( 'response' => 503 ) );
	} );
	return;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'style', 'script' ) );
	add_image_size( 'mec-s', 480, 0 );
	add_image_size( 'mec-m', 820, 0 );
	add_image_size( 'mec-l', 1280, 0 );
} );

/* Só os tamanhos usados: poupa espaço e tempo de importação no alojamento. */
add_filter( 'intermediate_image_sizes_advanced', fn( $sizes ) => array_intersect_key( $sizes, array_flip( array( 'thumbnail', 'medium', 'mec-s', 'mec-m', 'mec-l' ) ) ) );

add_action( 'wp_enqueue_scripts', function () {
	$ver = fn( $file ) => (string) filemtime( get_theme_file_path( $file ) );
	wp_enqueue_style( 'mecanitor', get_theme_file_uri( 'assets/css/site.css' ), array(), $ver( 'assets/css/site.css' ) );
	wp_enqueue_style( 'mecanitor-extra', get_theme_file_uri( 'assets/css/extra.css' ), array( 'mecanitor' ), $ver( 'assets/css/extra.css' ) );
	wp_enqueue_script( 'mecanitor', get_theme_file_uri( 'assets/js/site.js' ), array(), $ver( 'assets/js/site.js' ), array( 'strategy' => 'defer' ) );
	if ( ! is_page() ) {
		wp_dequeue_style( 'wp-block-library' );
	}
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
}, 20 );
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
} );
/* A imagem de tamanho automático acrescentada pelo WordPress altera o `object-fit`. */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

add_filter( 'template_include', function ( $template ) {
	$view = get_query_var( 'mec_view' );
	return in_array( $view, array( 'home', 'portfolio' ), true ) ? get_theme_file_path( "view-{$view}.php" ) : $template;
} );

add_action( 'wp_head', function () {
	printf( "<link rel=\"preload\" href=\"%s\" as=\"font\" type=\"font/woff2\" crossorigin>\n", esc_url( get_theme_file_uri( 'assets/fonts/inter-latin-wght-normal.woff2' ) ) );
}, 1 );

/** Classes de um componente: mc( 'Hero', 'fade' ) → "Hero-fade", com as classes herdadas. */
function mc( string $component, string $names ): string {
	static $compose = null;
	$compose ??= require get_theme_file_path( 'inc-compose.php' );
	$out = array();
	foreach ( explode( ' ', $names ) as $name ) {
		$class = $component . '-' . $name;
		if ( isset( $compose[ $class ] ) ) {
			$out[] = $compose[ $class ];
		}
		$out[] = $class;
	}
	return implode( ' ', $out );
}

function mec_asset( string $file ): string {
	return esc_url( get_theme_file_uri( 'assets/img/' . $file ) );
}

function mec_alt( int $id ): string {
	$pt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	$en = (string) get_post_meta( $id, '_mec_alt_en', true );
	return 'en' === mec_lang() && '' !== $en ? $en : $pt;
}

/** Imagem da biblioteca. 'fill' ocupa o contentor, como no desenho original. */
function mec_img( int $id, string $sizes, array $args = array() ): string {
	$args += array( 'class' => '', 'fill' => false, 'eager' => false, 'alt' => null );
	$attr  = array(
		'class'    => $args['class'],
		'sizes'    => $sizes,
		'alt'      => $args['alt'] ?? mec_alt( $id ),
		'loading'  => $args['eager'] ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( $args['eager'] ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( $args['fill'] ) {
		$attr['class'] = trim( $attr['class'] . ' mec-fill' );
	}
	return $id ? wp_get_attachment_image( $id, 'mec-l', false, $attr ) : '';
}

/** Carrega de uma vez os dados das imagens, para não fazer uma consulta por fotografia. */
function mec_prime_images( array $ids ): void {
	$ids = array_filter( array_map( 'intval', $ids ) );
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
}

function mec_nav_href( string $href ): string {
	if ( str_starts_with( $href, '#' ) ) {
		return 'home' === get_query_var( 'mec_view' ) ? $href : mec_url() . $href;
	}
	return str_starts_with( $href, '/' ) && ! str_starts_with( $href, '//' ) ? mec_url( $href ) : $href;
}

/** Título de secção. Com $extra (ex.: "SectionSeam-inFlow") fica no fluxo em vez de pendurado na costura. */
function mec_seam( string $id, string $label, string $tone, string $aside = '', string $extra = '' ): void {
	?>
	<div class="<?php echo esc_attr( trim( mc( 'SectionSeam', "seam {$tone}" ) . ' ' . $extra ) ); ?>">
		<div class="SectionSeam-inner">
			<h2 class="SectionSeam-label"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></h2>
			<?php echo $aside ? '<div class="SectionSeam-aside">' . $aside . '</div>' : ''; // phpcs:ignore -- já escapado ?>
		</div>
		<div aria-hidden="true" class="SectionSeam-rule"></div>
	</div>
	<?php
}

function mec_locale_switcher(): void {
	echo '<nav aria-label="' . esc_attr( mec_t( 'languageNav' ) ) . '" class="LocaleSwitcher-root"><ul class="LocaleSwitcher-list">';
	foreach ( MEC_LANGS as $code => $tag ) {
		echo '<li class="LocaleSwitcher-item">';
		if ( mec_lang() === $code ) {
			echo '<span aria-current="true" class="LocaleSwitcher-current">' . esc_html( strtoupper( $code ) ) . '</span>';
		} else {
			printf( '<a aria-label="%s" class="LocaleSwitcher-link" href="%s" hreflang="%s" lang="%s">%s</a>', esc_attr( mec_t( 'switchTo', $code ) ), esc_url( mec_current_url( $code ) ), esc_attr( $tag ), esc_attr( $tag ), esc_html( strtoupper( $code ) ) );
		}
		echo '</li>';
	}
	echo '</ul></nav>';
}

/** Topo das páginas de serviço e equipamento, com as setas entre irmãos. */
function mec_detail_intro( int $id, string $type, string $title_html, string $intro_html ): void {
	$items = wp_list_pluck( mec_items( $type ), 'ID' );
	$count = count( $items );
	$index = (int) array_search( $id, $items, true );
	$label = 'mec_service' === $type ? 'Service' : 'Equipment';
	?>
	<div class="DetailIntro-intro"><div class="DetailIntro-inner">
		<div class="DetailIntro-titleBar"><h1 class="DetailIntro-title"><?php echo $title_html; // phpcs:ignore -- já escapado ?></h1></div>
		<img alt="" aria-hidden="true" class="DetailIntro-rule" src="<?php echo mec_asset( 'service-rule.svg' ); ?>">
		<?php echo '' !== trim( $intro_html ) ? '<div class="DetailIntro-lead">' . $intro_html . '</div>' : ''; // phpcs:ignore ?>
		<?php if ( $count > 1 ) : $prev = $items[ ( $index - 1 + $count ) % $count ]; $next = $items[ ( $index + 1 ) % $count ]; ?>
		<nav aria-label="<?php echo esc_attr( mec_t( strtolower( $label ) . 'Nav' ) ); ?>" class="DetailIntro-nav">
			<a aria-label="<?php echo esc_attr( mec_t( "prev{$label}" ) . ': ' . mec_full_title( $prev ) ); ?>" class="DetailIntro-arrow" href="<?php echo esc_url( get_permalink( $prev ) ); ?>"></a>
			<a aria-label="<?php echo esc_attr( mec_t( "next{$label}" ) . ': ' . mec_full_title( $next ) ); ?>" class="DetailIntro-arrow DetailIntro-next" href="<?php echo esc_url( get_permalink( $next ) ); ?>"></a>
		</nav>
		<?php endif; ?>
	</div></div>
	<?php
}
