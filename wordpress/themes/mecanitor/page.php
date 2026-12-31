<?php
get_header();
$id      = get_queried_object_id();
$english = 'en' === mec_lang() ? (string) get_post_meta( $id, '_mec_content_en', true ) : '';
?>
<article class="PageService-page mec-page">
	<div aria-hidden="true" class="PageService-backdrop"></div>
	<div class="DetailIntro-intro"><div class="DetailIntro-inner">
		<div class="DetailIntro-titleBar"><h1 class="DetailIntro-title"><?php echo esc_html( mec_full_title( $id ) ); ?></h1></div>
	</div></div>
	<div class="mec-prose">
		<?php
		if ( post_password_required() ) {
			echo get_the_password_form(); // phpcs:ignore
		} elseif ( '' !== trim( $english ) ) {
			echo wp_kses_post( wpautop( $english ) );
		} else {
			while ( have_posts() ) {
				the_post();
				the_content();
			}
		}
		?>
	</div>
</article>
<?php
get_footer();
