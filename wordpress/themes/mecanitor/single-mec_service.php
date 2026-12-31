<?php
$id      = get_queried_object_id();
$gallery = array_values( array_filter( (array) ( get_post_meta( $id, '_mec_gallery', true ) ?: array() ), fn( $row ) => ! empty( $row['image'] ) ) );
mec_prime_images( array_column( $gallery, 'image' ) );
$intro = mec_meta( $id, 'intro' );
get_header();
?>
<article class="PageService-page">
	<div aria-hidden="true" class="PageService-backdrop"></div>
	<?php mec_detail_intro( $id, 'mec_service', esc_html( mec_full_title( $id ) ), '' !== $intro ? '<p>' . nl2br( esc_html( $intro ) ) . '</p>' : '' ); ?>
	<?php if ( $gallery ) : ?>
	<div class="ServiceGallery-wrapper" data-gallery>
		<div class="GalleryLightbox-grid">
			<?php
			$items = array();
			foreach ( $gallery as $i => $row ) {
				$image = (int) $row['image'];
				$full  = wp_get_attachment_image_src( $image, 'full' );
				if ( ! $full ) {
					continue;
				}
				$alt     = mec_alt( $image );
				$items[] = array(
					'src' => $full[0], 'srcset' => (string) wp_get_attachment_image_srcset( $image, 'full' ), 'w' => $full[1], 'h' => $full[2], 'alt' => $alt,
					'client' => mec_public_value( mec_pick( $row, 'client' ) ), 'location' => mec_public_value( mec_pick( $row, 'location' ) ), 'description' => mec_public_value( mec_pick( $row, 'description' ) ),
				);
				printf( '<button aria-label="%s" class="GalleryLightbox-cell" type="button">%s</button>', esc_attr( mec_t( 'galleryOpen' ) . ': ' . $alt ), mec_img( $image, '(min-width: 1024px) 394px, (min-width: 640px) 50vw, 100vw', array( 'fill' => true, 'eager' => $i < 3 ) ) ); // phpcs:ignore
			}
			?>
		</div>
		<script type="application/json"><?php echo wp_json_encode( $items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); // phpcs:ignore ?></script>
		<dialog aria-label="<?php echo esc_attr( mec_t( 'dialog' ) ); ?>" class="GalleryLightbox-dialog">
			<div class="GalleryLightbox-stage">
				<img alt="" sizes="(min-width: 957px) 937px, 100vw">
				<button aria-label="<?php echo esc_attr( mec_t( 'close' ) ); ?>" class="GalleryLightbox-close" type="button"></button>
				<?php if ( count( $items ) > 1 ) : ?>
				<button aria-label="<?php echo esc_attr( mec_t( 'prevImage' ) ); ?>" class="GalleryLightbox-arrow GalleryLightbox-previous" type="button"></button>
				<button aria-label="<?php echo esc_attr( mec_t( 'nextImage' ) ); ?>" class="GalleryLightbox-arrow GalleryLightbox-next" type="button"></button>
				<?php endif; ?>
			</div>
			<dl class="GalleryLightbox-facts">
				<dt class="GalleryLightbox-label GalleryLightbox-first"><?php echo esc_html( mec_t( 'client' ) ); ?></dt><dd class="GalleryLightbox-value GalleryLightbox-first" data-fact="client"></dd>
				<dt class="GalleryLightbox-label"><?php echo esc_html( mec_t( 'location' ) ); ?></dt><dd class="GalleryLightbox-value" data-fact="location"></dd>
				<dt class="GalleryLightbox-label GalleryLightbox-descriptionLabel"><?php echo esc_html( mec_t( 'description' ) ); ?></dt><dd class="GalleryLightbox-value GalleryLightbox-description" data-fact="description"></dd>
			</dl>
		</dialog>
	</div>
	<?php endif; ?>
</article>
<?php
get_footer();
