<?php
/** Definição dos campos editáveis. 'i18n' cria um par PT/EN. */
defined( 'ABSPATH' ) || exit;

function mec_schema( string $where ): array {
	$t = fn( $label, $extra = array() ) => array( 'type' => 'text', 'label' => $label ) + $extra;
	$i = array( 'i18n' => true );
	switch ( $where ) {
		case 'mec_service':
			return array(
				'title2'   => $t( 'Título (linha 2)', $i ),
				'title_en' => $t( 'Título em inglês (linha 1)' ),
				'intro'    => array( 'type' => 'textarea', 'label' => 'Introdução', 'i18n' => true ),
				'gallery'  => array( 'type' => 'rows', 'label' => 'Galeria de trabalhos', 'multi' => 'image', 'fields' => array(
					'image'       => array( 'type' => 'image', 'label' => 'Imagem' ),
					'client'      => $t( 'Cliente', $i ),
					'location'    => $t( 'Localização', $i ),
					'description' => array( 'type' => 'textarea', 'label' => 'Descrição', 'i18n' => true ),
				) ),
			);
		case 'mec_equipment':
			return array(
				'category' => $t( 'Categoria', $i ),
				'intro'    => array( 'type' => 'html', 'label' => 'Introdução', 'i18n' => true ),
				'gallery'  => array( 'type' => 'rows', 'label' => 'Fotografias', 'multi' => 'image', 'fields' => array( 'image' => array( 'type' => 'image', 'label' => 'Imagem' ) ) ),
			);
		case 'page':
			return array( 'title_en' => $t( 'Título em inglês' ), 'content_en' => array( 'type' => 'html', 'label' => 'Conteúdo em inglês' ) );
	}
	return array();
}

function mec_option_sections(): array {
	$t = fn( $label, $extra = array() ) => array( 'type' => 'text', 'label' => $label ) + $extra;
	$i = array( 'i18n' => true );
	return array(
		'Página inicial' => array(
			'hero_image'      => array( 'type' => 'image', 'label' => 'Fotografia de topo', 'help' => 'Se ficar vazia, usa a fotografia incluída no tema.' ),
			'tagline'         => array( 'type' => 'rows', 'label' => 'Assinatura (segmentos)', 'fields' => array( 'text' => $t( 'Texto', $i + array( 'raw' => true ) ), 'emphasis' => array( 'type' => 'checkbox', 'label' => 'Destaque' ) ) ),
			'label_services'  => $t( 'Título: Serviços', $i ),
			'label_about'     => $t( 'Título: Quem somos', $i ),
			'label_equipment' => $t( 'Título: Equipamentos', $i ),
			'label_contact'   => $t( 'Título: Contactos', $i ),
			'more'            => $t( 'Ligação dos equipamentos', $i ),
			'about'           => array( 'type' => 'rows', 'label' => 'Blocos "Quem somos"', 'fields' => array(
				'title'    => $t( 'Título', $i ),
				'body'     => array( 'type' => 'textarea', 'label' => 'Texto (linha em branco = novo parágrafo)', 'i18n' => true, 'html' => true ),
				'image'    => array( 'type' => 'image', 'label' => 'Imagem' ),
				'position' => array( 'type' => 'select', 'label' => 'Posição da imagem', 'options' => array( 'right' => 'Direita', 'left' => 'Esquerda' ) ),
				'aspect'   => array( 'type' => 'select', 'label' => 'Formato', 'options' => array( 'auto' => 'Original', '5/4' => 'Panorâmica (5:4)', '1/1' => 'Quadrada (1:1)', '3/4' => 'Retrato (3:4)' ) ),
				'rule'     => array( 'type' => 'checkbox', 'label' => 'Risco dourado sob o título' ),
			) ),
		),
		'Contactos' => array(
			'map_image'    => array( 'type' => 'image', 'label' => 'Mapa' ),
			'map_image_mobile' => array( 'type' => 'image', 'label' => 'Mapa (telemóvel e tablet)', 'help' => 'Versão em retrato. Se ficar vazia, usa o mapa de cima.' ),
			'locations'    => array( 'type' => 'rows', 'label' => 'Moradas', 'fields' => array(
				'name'        => $t( 'Designação', $i ),
				'dot_color'   => $t( 'Cor do ponto no telemóvel (ex.: #2d9e1a)' ),
				'address'     => array( 'type' => 'textarea', 'label' => 'Morada (uma linha por linha)' ),
				'phone_label' => $t( 'Prefixo do telefone' ),
				'phone'       => $t( 'Telefone' ),
				'map_url'     => $t( 'Link do mapa (opcional)' ),
			) ),
			'email_label'  => $t( 'Etiqueta do e-mail', $i ),
			'email'        => $t( 'E-mail geral' ),
			'wa_prefix'    => $t( 'Texto antes do WhatsApp', $i ),
			'wa_label'     => $t( 'Botão do WhatsApp' ),
			'wa_number'    => $t( 'Número de WhatsApp' ),
		),
		'Formulário' => array(
			'notify_email' => $t( 'Enviar mensagens para', array( 'help' => 'Se ficar vazio, usa o e-mail geral. As mensagens ficam sempre guardadas em "Mensagens".' ) ),
			'form_heading' => $t( 'Título', $i ),
			'form_name'    => $t( 'Etiqueta: nome', $i ),
			'form_email'   => $t( 'Etiqueta: e-mail', $i ),
			'form_message' => $t( 'Etiqueta: mensagem', $i ),
			'form_upload'  => $t( 'Botão: ficheiros', $i ),
			'form_submit'  => $t( 'Botão: enviar', $i ),
		),
		'Menu, rodapé e Google' => array(
			'nav'        => array( 'type' => 'rows', 'label' => 'Menu', 'fields' => array( 'label' => $t( 'Texto', $i ), 'href' => $t( 'Destino (#services, /portfolio ou https://…)' ) ) ),
			'copyright'  => $t( 'Copyright', $i ),
			'social'     => array( 'type' => 'rows', 'label' => 'Redes sociais', 'fields' => array(
				'platform' => array( 'type' => 'select', 'label' => 'Rede', 'options' => array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'email' => 'E-mail' ) ),
				'url'      => $t( 'Endereço' ),
			) ),
			'meta_title' => $t( 'Título no Google (página inicial)', $i ),
			'meta_desc'  => array( 'type' => 'textarea', 'label' => 'Descrição no Google (página inicial)', 'i18n' => true ),
		),
	);
}

/** Limpa um valor simples segundo o tipo do campo. */
function mec_clean( array $field, $value ) {
	switch ( $field['type'] ) {
		case 'image':
			return absint( $value );
		case 'checkbox':
			return empty( $value ) ? 0 : 1;
		case 'select':
			return isset( $field['options'][ $value ] ) ? $value : array_key_first( $field['options'] );
		case 'html':
			return wp_kses_post( (string) $value );
		case 'textarea':
			return empty( $field['html'] ) ? sanitize_textarea_field( (string) $value ) : wp_kses_post( (string) $value );
	}
	// 'raw' mantém os espaços nas pontas (segmentos da assinatura).
	return empty( $field['raw'] ) ? sanitize_text_field( (string) $value ) : str_replace( array( "\r", "\n" ), '', strip_tags( (string) $value ) );
}

/** Limpa um conjunto de campos já sem barras (wp_unslash). */
function mec_clean_fields( array $schema, array $input ): array {
	$out = array();
	foreach ( $schema as $key => $field ) {
		if ( 'rows' === $field['type'] ) {
			$rows = $input[ $key ] ?? array();
			$rows = is_string( $rows ) ? json_decode( $rows, true ) : $rows;
			if ( ! is_array( $rows ) ) {
				continue; // JSON inválido: não apaga o que está gravado.
			}
			$out[ $key ] = array_values( array_map( fn( $row ) => mec_clean_fields( $field['fields'], (array) $row ), $rows ) );
			continue;
		}
		foreach ( empty( $field['i18n'] ) ? array( $key ) : array( $key . '_pt', $key . '_en' ) as $name ) {
			$out[ $name ] = mec_clean( $field, $input[ $name ] ?? '' );
		}
	}
	return $out;
}
