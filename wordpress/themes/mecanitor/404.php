<?php get_header(); ?>
<article class="PageService-page mec-page">
	<div aria-hidden="true" class="PageService-backdrop"></div>
	<div class="DetailIntro-intro"><div class="DetailIntro-inner">
		<div class="DetailIntro-titleBar"><h1 class="DetailIntro-title"><?php echo esc_html( mec_t( 'notFound' ) ); ?></h1></div>
	</div></div>
	<div class="mec-prose"><p><?php echo esc_html( mec_t( 'notFoundText' ) ); ?></p><p><a href="<?php echo esc_url( mec_url() ); ?>"><?php echo esc_html( mec_t( 'backHome' ) ); ?></a></p></div>
</article>
<?php get_footer(); ?>
