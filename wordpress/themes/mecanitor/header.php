<?php
$nav = array_filter( mec_opt_rows( 'nav' ), fn( $row ) => '' !== mec_pick( $row, 'label' ) );
$items = function ( string $class ) use ( $nav ) {
	foreach ( $nav as $row ) {
		printf( '<li><a class="%s" href="%s">%s</a></li>', esc_attr( $class ), esc_url( mec_nav_href( $row['href'] ) ), esc_html( mec_pick( $row, 'label' ) ) );
	}
};
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="SiteHeader-header">
	<a class="SiteHeader-skipLink" href="#conteudo"><?php echo esc_html( mec_t( 'skip' ) ); ?></a>
	<div aria-hidden="true" class="SiteHeader-bar"></div>
	<div class="SiteHeader-strip">
		<div class="SiteHeader-navRow">
			<nav aria-label="<?php echo esc_attr( mec_t( 'mainNav' ) ); ?>" class="SiteHeader-nav"><ul class="SiteHeader-navList"><?php $items( 'SiteHeader-navLink' ); ?></ul></nav>
			<div class="SiteHeader-switcher"><?php mec_locale_switcher(); ?></div>
		</div>
		<div class="MobileNav-root" data-mobile-nav>
			<button aria-controls="menu-principal" aria-expanded="false" aria-label="<?php echo esc_attr( mec_t( 'openMenu' ) ); ?>" data-close="<?php echo esc_attr( mec_t( 'closeMenu' ) ); ?>" class="MobileNav-toggle" type="button">
				<span aria-hidden="true" class="MobileNav-bar MobileNav-barTop"></span>
				<span aria-hidden="true" class="MobileNav-bar MobileNav-barMiddle"></span>
				<span aria-hidden="true" class="MobileNav-bar MobileNav-barBottom"></span>
			</button>
			<div class="MobileNav-panel" id="menu-principal">
				<nav aria-label="<?php echo esc_attr( mec_t( 'mainNav' ) ); ?>"><ul class="<?php echo esc_attr( mc( 'MobileNav', 'panelList' ) ); ?>"><?php $items( 'MobileNav-panelLink' ); ?></ul></nav>
				<div class="<?php echo esc_attr( mc( 'MobileNav', 'panelLocale' ) ); ?>"><?php mec_locale_switcher(); ?></div>
			</div>
		</div>
	</div>
	<a aria-label="<?php echo esc_attr( mec_t( 'home' ) ); ?>" class="SiteHeader-logo" href="<?php echo esc_url( mec_url() ); ?>">
		<img alt="Mecanitor" class="SiteHeader-logoImage" height="209" width="499" src="<?php echo mec_asset( 'logo-mecanitor.svg' ); ?>">
		<span aria-hidden="true" class="SiteHeader-logoHit"></span>
	</a>
</header>
<main id="conteudo">
