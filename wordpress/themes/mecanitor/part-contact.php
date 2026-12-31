<?php
$map    = (int) mec_opt( 'map_image' );
$mobile = (int) mec_opt( 'map_image_mobile' ) ?: $map;
$digits = preg_replace( '/\D/', '', mec_opt( 'wa_number' ) );
$status = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : '';
$codes  = array( 'missingfields' => 'missingFields', 'invalidemail' => 'invalidEmail', 'toomanyfiles' => 'tooManyFiles', 'filetoolarge' => 'fileTooLarge', 'filetype' => 'fileType', 'toofast' => 'tooFast', 'failed' => 'failed' );
$limits = mec_upload_limits();
$strings = array(
	'sending' => mec_t( 'sending' ), 'one' => mec_t( 'oneFile' ), 'many' => mec_t( 'manyFiles' ), 'failed' => mec_t( 'failed' ),
	'tooMany' => mec_contact_text( 'tooManyFiles' ), 'tooLarge' => mec_contact_text( 'fileTooLarge' ), 'type' => mec_t( 'fileType' ),
	'maxFiles' => MEC_MAX_FILES, 'maxFile' => $limits['file'], 'maxTotal' => $limits['total'], 'types' => MEC_FILE_TYPES,
);
?>
<section class="ContactSection-section">
	<div class="<?php echo esc_attr( mc( 'ContactSection', 'top' ) ); ?>">
		<?php if ( $mobile ) : /* A janela recorta; o mapa interior é ampliado pelo CSS. */ ?>
		<div class="ContactSection-mapViewport"><div class="ContactSection-map"><?php echo mec_img( $mobile, '(min-width: 640px) 100vw, 157vw', array( 'fill' => true, 'class' => 'ContactSection-mapImage' ) ); // phpcs:ignore ?></div></div>
		<?php endif; ?>
		<?php if ( $map ) : ?><div class="ContactSection-mapDesktop"><?php echo mec_img( $map, '(min-width: 1200px) 709px, 62vw', array( 'fill' => true, 'class' => 'ContactSection-mapImage' ) ); // phpcs:ignore ?></div><?php endif; ?>
		<div class="ContactSection-details">
			<?php
			foreach ( mec_opt_rows( 'locations' ) as $row ) {
				$lines = array_filter( array_map( 'trim', explode( "\n", (string) $row['address'] ) ) );
				$href  = $row['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( preg_replace( '/,\s*,/', ',', implode( ', ', $lines ) ) );
				$phone = trim( (string) $row['phone'] );
				$tel   = preg_replace( '/\D/', '', $phone );
				$dot   = sanitize_hex_color( $row['dot_color'] ?? '' );
				echo '<p>' . ( $dot ? '<span aria-hidden="true" class="ContactSection-dot" style="color:' . esc_attr( $dot ) . '">•</span>' : '' ) . '<strong class="ContactSection-locationName">' . esc_html( mec_pick( $row, 'name' ) ) . '</strong><br>';
				echo '<a class="ContactSection-addressLink" href="' . esc_url( $href ) . '" rel="noreferrer" target="_blank">' . implode( '<br>', array_map( 'esc_html', $lines ) ) . '</a>';
				if ( $tel ) {
					echo '&nbsp;&nbsp;' . esc_html( trim( $row['phone_label'] ) ) . ' <a class="ContactSection-phoneLink" href="tel:' . esc_attr( ( str_starts_with( $phone, '+' ) ? '+' : '+351' ) . $tel ) . '">' . esc_html( $phone ) . '</a>';
				}
				echo '</p>';
			}
			$email = mec_opt( 'email' );
			?>
			<p><strong class="ContactSection-emailLabel"><?php echo esc_html( mec_opt_i18n( 'email_label' ) ); ?></strong> • <a class="ContactSection-emailLink" href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></p>
			<?php if ( $digits ) : ?>
			<div class="ContactSection-whatsapp"><span class="ContactSection-whatsappPrefix"><?php echo esc_html( mec_opt_i18n( 'wa_prefix' ) ); ?></span>
				<a aria-label="<?php echo esc_attr( mec_t( 'whatsappAria' ) . ' — ' . mec_opt( 'wa_number' ) ); ?>" class="ContactSection-whatsappButton" href="<?php echo esc_url( 'https://wa.me/' . $digits ); ?>" rel="noreferrer" target="_blank"><?php echo esc_html( mec_opt( 'wa_label' ) ?: 'WhatsApp' ); ?></a></div>
			<?php endif; ?>
		</div>
	</div>
	<?php mec_seam( '', mec_opt_i18n( 'form_heading', 'Fale connosco' ), 'ink', '', 'SectionSeam-inFlow ContactSection-formHeading' ); ?>
	<div class="<?php echo esc_attr( mc( 'ContactSection', 'formArea' ) ); ?>" id="contact-form">
		<?php if ( 'success' === $status ) : ?>
		<p class="ContactForm-success" role="status"><?php echo esc_html( mec_t( 'success' ) ); ?></p>
		<?php else : ?>
		<form action="<?php echo esc_url( mec_url() . '?mec_contact=1' ); ?>" class="ContactForm-form" data-contact="<?php echo esc_attr( wp_json_encode( $strings ) ); ?>" enctype="multipart/form-data" method="post">
			<div><label class="ContactForm-label" for="contact-name"><?php echo esc_html( mec_opt_i18n( 'form_name', 'NOME' ) ); ?></label><input autocomplete="name" class="<?php echo esc_attr( mc( 'ContactForm', 'input' ) ); ?>" id="contact-name" maxlength="150" name="name" required type="text"></div>
			<div><label class="ContactForm-label" for="contact-email"><?php echo esc_html( mec_opt_i18n( 'form_email', 'E-MAIL' ) ); ?></label><input autocomplete="email" class="<?php echo esc_attr( mc( 'ContactForm', 'input' ) ); ?>" id="contact-email" name="email" required type="email"></div>
			<div><label class="ContactForm-label" for="contact-message"><?php echo esc_html( mec_opt_i18n( 'form_message', 'MENSAGEM' ) ); ?></label><textarea class="<?php echo esc_attr( mc( 'ContactForm', 'textarea' ) ); ?>" id="contact-message" maxlength="10000" name="message" required></textarea></div>
			<div class="mec-trap" aria-hidden="true"><label>Website <input autocomplete="off" name="website" tabindex="-1" type="text"></label></div>
			<input accept=".<?php echo esc_attr( implode( ',.', MEC_FILE_TYPES ) ); ?>" aria-label="<?php echo esc_attr( mec_opt_i18n( 'form_upload', 'CARREGAR FICHEIROS' ) ); ?>" class="ContactForm-fileInput" multiple name="attachments[]" type="file">
			<p class="ContactForm-error" role="alert"<?php echo isset( $codes[ $status ] ) ? '' : ' hidden'; ?>><?php echo isset( $codes[ $status ] ) ? esc_html( mec_contact_text( $codes[ $status ] ) ) : ''; ?></p>
			<div class="ContactForm-footer">
				<p class="ContactForm-fileHint" id="contact-hint"><?php echo esc_html( mec_contact_text( 'fileHint' ) ); ?></p>
				<div class="ContactForm-actions">
					<button aria-describedby="contact-hint" class="<?php echo esc_attr( mc( 'ContactForm', 'uploadButton' ) ); ?>" data-upload type="button"><?php echo esc_html( mec_opt_i18n( 'form_upload', 'CARREGAR FICHEIROS' ) ); ?></button>
					<button class="<?php echo esc_attr( mc( 'ContactForm', 'submitButton' ) ); ?>" type="submit"><?php echo esc_html( mec_opt_i18n( 'form_submit', 'ENVIAR' ) ); ?></button>
				</div>
				<?php if ( get_privacy_policy_url() ) : ?><p class="ContactForm-fileHint"><a class="mec-privacy" href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php echo esc_html( mec_t( 'privacy' ) ); ?></a></p><?php endif; ?>
			</div>
		</form>
		<p class="ContactForm-success" role="status" hidden></p>
		<?php endif; ?>
	</div>
</section>
