<?php
/** Idiomas, textos de interface e leitura de conteúdos com recurso ao português. */
defined( 'ABSPATH' ) || exit;

const MEC_LANGS = array( 'pt' => 'pt-PT', 'en' => 'en' );

function mec_lang(): string {
	$lang = did_action( 'parse_request' ) ? (string) get_query_var( 'mec_lang' ) : '';
	return isset( MEC_LANGS[ $lang ] ) ? $lang : 'pt';
}

function mec_url( string $path = '', ?string $lang = null ): string {
	$path = trim( $path, '/' );
	return home_url( '/' . ( $lang ?? mec_lang() ) . '/' . ( '' === $path ? '' : $path . '/' ) );
}

/** Valor no idioma pedido; se estiver vazio, usa o português. */
function mec_pick( array $row, string $key, ?string $lang = null ): string {
	$lang  = $lang ?? mec_lang();
	$value = trim( (string) ( $row[ $key . '_' . $lang ] ?? '' ) );
	return '' !== $value ? (string) $row[ $key . '_' . $lang ] : (string) ( $row[ $key . '_pt' ] ?? '' );
}

function mec_meta( int $id, string $key, ?string $lang = null ): string {
	$lang  = $lang ?? mec_lang();
	$value = (string) get_post_meta( $id, "_mec_{$key}_{$lang}", true );
	return '' !== trim( $value ) || 'pt' === $lang ? $value : (string) get_post_meta( $id, "_mec_{$key}_pt", true );
}

function mec_options(): array {
	$options = get_option( 'mecanitor_content', array() );
	return is_array( $options ) ? $options : array();
}
function mec_opt( string $key ): string {
	$value = mec_options()[ $key ] ?? '';
	return is_scalar( $value ) ? (string) $value : '';
}
function mec_opt_i18n( string $key, string $fallback = '' ): string {
	$value = mec_pick( mec_options(), $key );
	return '' !== $value ? $value : $fallback;
}
function mec_opt_rows( string $key ): array {
	$rows = mec_options()[ $key ] ?? array();
	return is_array( $rows ) ? $rows : array();
}

/** @return string[] linha 1 e linha 2 do título de um serviço. */
function mec_service_title( int $id, ?string $lang = null ): array {
	$lang = $lang ?? mec_lang();
	$en   = (string) get_post_meta( $id, '_mec_title_en', true );
	if ( 'en' === $lang && '' !== $en ) {
		return array( $en, (string) get_post_meta( $id, '_mec_title2_en', true ) );
	}
	return array( get_post_field( 'post_title', $id, 'raw' ), (string) get_post_meta( $id, '_mec_title2_pt', true ) );
}

function mec_full_title( int $id, ?string $lang = null ): string {
	switch ( get_post_type( $id ) ) {
		case 'mec_service':
			return trim( implode( ' ', mec_service_title( $id, $lang ) ) );
		case 'mec_equipment':
			return trim( mec_meta( $id, 'category', $lang ) . ' ' . get_post_field( 'post_title', $id, 'raw' ) );
		case 'page':
			$en = (string) get_post_meta( $id, '_mec_title_en', true );
			return 'en' === ( $lang ?? mec_lang() ) && '' !== $en ? $en : get_post_field( 'post_title', $id, 'raw' );
	}
	return get_post_field( 'post_title', $id, 'raw' );
}

/** Os "por confirmar" servem para o trabalho interno; o público não os vê. */
function mec_public_value( string $value ): string {
	return trim( (string) preg_replace( '#\s*/?\s*(por confirmar|to be confirmed)\s*#iu', '', $value ) );
}

function mec_t( string $key, ?string $lang = null ): string {
	static $strings = array(
		'skip'           => array( 'Saltar para o conteúdo', 'Skip to content' ),
		'home'           => array( 'Mecanitor — página inicial', 'Mecanitor — home' ),
		'openMenu'       => array( 'Abrir menu', 'Open menu' ),
		'closeMenu'      => array( 'Fechar menu', 'Close menu' ),
		'mainNav'        => array( 'Navegação principal', 'Main navigation' ),
		'languageNav'    => array( 'Idioma', 'Language' ),
		'switchTo'       => array( 'Ver em Português', 'View in English' ),
		'socialLinks'    => array( 'Redes sociais', 'Social links' ),
		'whatsappAria'   => array( 'Contactar por WhatsApp', 'Contact us on WhatsApp' ),
		'sending'        => array( 'A enviar…', 'Sending…' ),
		'success'        => array( 'Mensagem enviada. Entraremos em contacto brevemente.', 'Message sent. We will get back to you shortly.' ),
		'oneFile'        => array( '1 ficheiro escolhido', '1 file selected' ),
		'manyFiles'      => array( '{n} ficheiros escolhidos', '{n} files selected' ),
		'fileHint'       => array( 'Até {n} ficheiros, {s} MB cada. PDF, DXF, DWG, STEP, IGES ou imagens.', 'Up to {n} files, {s} MB each. PDF, DXF, DWG, STEP, IGES or images.' ),
		'serviceNav'     => array( 'Navegação entre serviços', 'Service navigation' ),
		'prevService'    => array( 'Serviço anterior', 'Previous service' ),
		'nextService'    => array( 'Serviço seguinte', 'Next service' ),
		'equipmentNav'   => array( 'Navegação entre equipamentos', 'Equipment navigation' ),
		'prevEquipment'  => array( 'Equipamento anterior', 'Previous equipment' ),
		'nextEquipment'  => array( 'Equipamento seguinte', 'Next equipment' ),
		'galleryOpen'    => array( 'Ver em detalhe', 'View in detail' ),
		'close'          => array( 'Fechar', 'Close' ),
		'prevImage'      => array( 'Imagem anterior', 'Previous image' ),
		'nextImage'      => array( 'Imagem seguinte', 'Next image' ),
		'dialog'         => array( 'Detalhe do trabalho', 'Project detail' ),
		'client'         => array( 'Cliente', 'Client' ),
		'location'       => array( 'Localização', 'Location' ),
		'description'    => array( 'Descrição', 'Description' ),
		'portfolio'      => array( 'Portfólio', 'Portfolio' ),
		'portfolioEmpty' => array( 'Ainda não há trabalhos publicados.', 'No work has been published yet.' ),
		'sliderNav'      => array( 'Trabalhos de {s}', '{s} projects' ),
		'sliderPrev'     => array( 'Fotografias anteriores', 'Previous photos' ),
		'sliderNext'     => array( 'Fotografias seguintes', 'Next photos' ),
		'sliderGoTo'     => array( 'Ir para o grupo {n}', 'Go to group {n}' ),
		'privacy'        => array( 'Política de privacidade', 'Privacy policy' ),
		'notFound'       => array( 'Página não encontrada', 'Page not found' ),
		'notFoundText'   => array( 'O endereço que procura não existe ou mudou de lugar.', 'The address you are looking for does not exist or has moved.' ),
		'backHome'       => array( 'Voltar à página inicial', 'Back to the home page' ),
		'missingFields'  => array( 'Preencha o nome, o e-mail e a mensagem.', 'Please fill in your name, e-mail and message.' ),
		'invalidEmail'   => array( 'Indique um endereço de e-mail válido.', 'Please enter a valid e-mail address.' ),
		'tooManyFiles'   => array( 'Anexe no máximo {n} ficheiros.', 'Attach no more than {n} files.' ),
		'fileTooLarge'   => array( 'Cada ficheiro tem de ter menos de {s} MB, e os anexos menos de {t} MB no total.', 'Each file must be under {s} MB, and all attachments under {t} MB in total.' ),
		'fileType'       => array( 'Tipo de ficheiro não aceite. Envie PDF, DXF, DWG, STEP, IGES ou imagens.', 'File type not accepted. Please send PDF, DXF, DWG, STEP, IGES or images.' ),
		'tooFast'        => array( 'Enviou várias mensagens seguidas. Aguarde alguns minutos e tente de novo.', 'You have sent several messages in a row. Please wait a few minutes and try again.' ),
		'failed'         => array( 'Não foi possível enviar a mensagem. Tente novamente.', 'The message could not be sent. Please try again.' ),
	);
	return $strings[ $key ][ 'en' === ( $lang ?? mec_lang() ) ? 1 : 0 ] ?? $key;
}
