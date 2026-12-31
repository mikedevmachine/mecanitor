<?php
$services  = mec_items( 'mec_service' );
$equipment = mec_items( 'mec_equipment' );
$about     = mec_opt_rows( 'about' );
$hero      = (int) mec_opt( 'hero_image' );
mec_prime_images( array_merge( array( $hero, mec_opt( 'map_image' ), mec_opt( 'map_image_mobile' ) ), array_map( 'get_post_thumbnail_id', array_merge( $services, $equipment ) ), array_column( $about, 'image' ) ) );
get_header();

$tagline = '<p class="Hero-tagline">';
foreach ( mec_opt_rows( 'tagline' ) as $row ) {
	$tagline .= '<span' . ( empty( $row['emphasis'] ) ? '' : ' class="Hero-emphasis"' ) . '>' . esc_html( mec_pick( $row, 'text' ) ) . '</span>';
}
$tagline .= '</p>';
?>
<section class="Hero-hero">
	<div class="Hero-photo">
		<?php
		// phpcs:ignore -- já escapado
		echo $hero ? mec_img( $hero, '100vw', array( 'fill' => true, 'eager' => true ) ) : '<img alt="" class="mec-fill" fetchpriority="high" src="' . mec_asset( 'hero.jpg' ) . '">';
		?>
	</div>
	<div aria-hidden="true" class="Hero-fade"></div>
	<img alt="" aria-hidden="true" class="Hero-wedge" height="431" width="527" src="<?php echo mec_asset( 'hero-wedge.svg' ); ?>">
	<?php mec_seam( 'services', mec_opt_i18n( 'label_services', 'SERVIÇOS' ), 'ash', $tagline ); ?>
</section>

<section class="ServicesSection-services">
	<div aria-hidden="true" class="ServicesSection-decor"><div class="ServicesSection-fade"></div><img alt="" class="ServicesSection-wedge" src="<?php echo mec_asset( 'wedge-white.svg' ); ?>"></div>
	<div class="ServicesSection-content"><div class="<?php echo esc_attr( mc( 'ServicesSection', 'grid' ) ); ?>">
		<?php foreach ( $services as $post_item ) : list( $line1, $line2 ) = mec_service_title( $post_item->ID ); $thumb = (int) get_post_thumbnail_id( $post_item ); ?>
		<a class="ServiceCard-card" href="<?php echo esc_url( get_permalink( $post_item ) ); ?>">
			<div class="ServiceCard-bar"><span class="ServiceCard-title"><?php echo esc_html( $line1 ) . ( '' !== $line2 ? '<br>' . esc_html( $line2 ) : '' ); ?></span></div>
			<div class="ServiceCard-media"><?php echo mec_img( $thumb, '(min-width: 1024px) 380px, (min-width: 768px) 50vw, 100vw', array( 'fill' => true ) ); // phpcs:ignore ?><div aria-hidden="true" class="ServiceCard-vignette"></div></div>
		</a>
		<?php endforeach; ?>
	</div></div>
	<?php mec_seam( 'about', mec_opt_i18n( 'label_about', 'QUEM SOMOS' ), 'ink' ); ?>
</section>

<section class="AboutSection-section">
	<div aria-hidden="true" class="AboutSection-wedgeLayer"><img alt="" class="AboutSection-wedge" src="<?php echo mec_asset( 'wedge-dark.svg' ); ?>"></div>
	<div class="AboutSection-content"><div class="AboutSection-blocks">
		<?php
		$ratios = array( '5/4' => 'ratio54', '1/1' => 'ratio11', '3/4' => 'ratio34' );
		foreach ( $about as $row ) :
			$left  = 'left' === $row['position'];
			$sizes = $left ? '(min-width: 1024px) 414px, calc(100vw - 48px)' : '(min-width: 1024px) 725px, calc(100vw - 48px)';
			$ratio = $ratios[ $row['aspect'] ] ?? '';
			$media = '<div class="AboutSection-media">' . ( $ratio
				? '<div class="' . mc( 'AboutSection', "frame {$ratio}" ) . '">' . mec_img( (int) $row['image'], $sizes, array( 'fill' => true, 'class' => 'AboutSection-cover' ) ) . '</div>'
				: mec_img( (int) $row['image'], $sizes, array( 'class' => 'AboutSection-autoImage' ) ) ) . '</div>';
			?>
		<article class="AboutSection-block">
			<?php echo $left ? $media : ''; // phpcs:ignore ?>
			<div class="<?php echo esc_attr( mc( 'AboutSection', 'text ' . ( $left ? 'textWide' : 'textNarrow' ) ) ); ?>">
				<h3 class="AboutSection-title"><?php echo esc_html( mec_pick( $row, 'title' ) ); ?></h3>
				<?php if ( ! empty( $row['rule'] ) ) : ?><img alt="" aria-hidden="true" class="AboutSection-rule" src="<?php echo mec_asset( 'heading-rule.svg' ); ?>"><?php endif; ?>
				<div class="AboutSection-body"><div class="payload-richtext"><?php echo wp_kses_post( wpautop( mec_pick( $row, 'body' ) ) ); ?></div></div>
			</div>
			<?php echo $left ? '' : $media; // phpcs:ignore ?>
		</article>
		<?php endforeach; ?>
	</div></div>
	<?php mec_seam( 'equipment', mec_opt_i18n( 'label_equipment', 'EQUIPAMENTOS' ), 'white' ); ?>
</section>

<section class="EquipmentSection-section">
	<div class="EquipmentSection-decor"><img alt="" aria-hidden="true" class="EquipmentSection-wedge" height="400" width="551" src="<?php echo mec_asset( 'wedge-yellow.svg' ); ?>"></div>
	<div class="EquipmentSection-content"><div class="EquipmentSection-container"><ul class="EquipmentSection-grid">
		<?php foreach ( $equipment as $post_item ) : ?>
		<li class="EquipmentSection-item"><a class="EquipmentCard-card" href="<?php echo esc_url( get_permalink( $post_item ) ); ?>">
			<div class="EquipmentCard-header"><span class="EquipmentCard-category"><?php echo esc_html( mec_meta( $post_item->ID, 'category' ) ); ?></span><span class="EquipmentCard-model"><?php echo esc_html( $post_item->post_title ); ?></span></div>
			<div class="EquipmentCard-body">
				<div class="EquipmentCard-media"><?php echo mec_img( (int) get_post_thumbnail_id( $post_item ), '(max-width: 767px) 100vw, 340px', array( 'class' => 'EquipmentCard-image' ) ); // phpcs:ignore ?></div>
				<div class="EquipmentCard-more"><span aria-hidden="true" class="EquipmentCard-rule"></span><span class="EquipmentCard-label"><?php echo esc_html( mec_opt_i18n( 'more', 'VER MAIS' ) ); ?></span></div>
			</div>
		</a></li>
		<?php endforeach; ?>
	</ul></div></div>
	<?php mec_seam( 'contact', mec_opt_i18n( 'label_contact', 'CONTACTOS' ), 'ink' ); ?>
</section>
<?php
get_template_part( 'part-contact' );
get_footer();
