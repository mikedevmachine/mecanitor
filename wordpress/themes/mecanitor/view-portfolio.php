<?php
const MEC_PHOTOS_PER_ROW = 12;
$rows = array();
foreach ( mec_items( 'mec_service' ) as $service ) {
	$photos = array_slice( array_filter( array_map( 'intval', array_column( (array) ( get_post_meta( $service->ID, '_mec_gallery', true ) ?: array() ), 'image' ) ) ), 0, MEC_PHOTOS_PER_ROW );
	if ( $photos ) {
		$rows[] = array( $service, $photos );
	}
}
mec_prime_images( array_merge( ...array_column( $rows, 1 ) ) );
get_header();
?>
<article class="PagePortfolio-page">
	<h1 class="PagePortfolio-title"><?php echo esc_html( mec_t( 'portfolio' ) ); ?></h1>
	<?php if ( ! $rows ) : ?>
	<p class="PagePortfolio-empty"><?php echo esc_html( mec_t( 'portfolioEmpty' ) ); ?></p>
	<?php else : ?>
	<div class="PagePortfolio-rows">
		<?php foreach ( $rows as list( $service, $photos ) ) : $title = mec_full_title( $service->ID ); $url = get_permalink( $service ); ?>
		<section class="PagePortfolio-row">
			<h2 class="PagePortfolio-label"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h2>
			<div class="PortfolioSlider-slider" data-slider data-goto="<?php echo esc_attr( mec_t( 'sliderGoTo' ) ); ?>">
				<ul class="PortfolioSlider-track">
					<?php foreach ( $photos as $id ) : ?>
					<li class="PortfolioSlider-slide"><a class="PortfolioSlider-link" href="<?php echo esc_url( $url ); ?>" tabindex="-1"><?php echo mec_img( $id, '(min-width: 1280px) 403px, (min-width: 768px) 50vw, 100vw', array( 'class' => 'PortfolioSlider-photo' ) ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
				</ul>
				<button aria-label="<?php echo esc_attr( mec_t( 'sliderPrev' ) ); ?>" class="PortfolioSlider-arrow PortfolioSlider-previous" hidden type="button"></button>
				<button aria-label="<?php echo esc_attr( mec_t( 'sliderNext' ) ); ?>" class="PortfolioSlider-arrow PortfolioSlider-next" hidden type="button"></button>
				<nav aria-label="<?php echo esc_attr( str_replace( '{s}', $title, mec_t( 'sliderNav' ) ) ); ?>" class="PortfolioSlider-dots" hidden></nav>
			</div>
		</section>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</article>
<?php
get_footer();
