<?php
$id      = get_queried_object_id();
$gallery = array_filter( array_map( 'intval', array_column( (array) ( get_post_meta( $id, '_mec_gallery', true ) ?: array() ), 'image' ) ) );
mec_prime_images( $gallery );
get_header();
$title = '<span class="DetailIntro-titleCategory">' . esc_html( mec_meta( $id, 'category' ) ) . ' </span><span class="DetailIntro-titleModel">' . esc_html( get_post_field( 'post_title', $id ) ) . '</span>';
?>
<article class="PageEquipment-page">
	<div aria-hidden="true" class="PageEquipment-backdrop"></div>
	<?php mec_detail_intro( $id, 'mec_equipment', $title, wp_kses_post( wpautop( mec_meta( $id, 'intro' ) ) ) ); ?>
	<?php if ( $gallery ) : ?>
	<div class="EquipmentGallery-wrapper"><div class="EquipmentGallery-list">
		<?php foreach ( $gallery as $image ) : ?>
		<figure class="EquipmentGallery-item"><?php echo mec_img( $image, '(min-width: 1262px) 1214px, 100vw', array( 'fill' => true ) ); // phpcs:ignore ?></figure>
		<?php endforeach; ?>
	</div></div>
	<?php endif; ?>
</article>
<?php
get_footer();
