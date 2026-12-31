<?php
/** Importa os textos e fotografias a partir de wp-content/uploads/mecanitor-import, uma imagem por pedido. */
defined( 'ABSPATH' ) || exit;

function mec_import_dir(): string {
	return wp_upload_dir( null, false )['basedir'] . '/mecanitor-import';
}
function mec_import_data(): ?array {
	$file = mec_import_dir() . '/content.json';
	$data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	return is_array( $data ) ? $data : null;
}
function mec_import_done(): array {
	global $wpdb;
	return array_column( $wpdb->get_results( "SELECT meta_value AS f, post_id AS id FROM {$wpdb->postmeta} WHERE meta_key = '_mec_src'", ARRAY_A ), 'id', 'f' );
}

add_action( 'admin_menu', fn() => add_submenu_page( 'tools.php', 'Importar Mecanitor', 'Importar Mecanitor', 'manage_options', 'mecanitor-import', function () {
	$data = mec_import_data();
	echo '<div class="wrap"><h1>Importar conteúdos do site</h1>';
	if ( ! $data ) {
		echo '<p>Envie a pasta <code>mecanitor-import</code> por FTP para <code>wp-content/uploads/</code> e recarregue esta página.</p></div>';
		return;
	}
	$done    = mec_import_done();
	$pending = array_diff( array_keys( $data['media'] ), array_keys( $done ) );
	$missing = array_filter( $pending, fn( $f ) => ! is_file( mec_import_dir() . '/media/' . $f ) );
	printf( '<p>%d imagens no pacote, %d já importadas, %d por importar. %d serviços e %d equipamentos.</p>', count( $data['media'] ), count( $data['media'] ) - count( $pending ), count( $pending ), count( $data['services'] ), count( $data['equipment'] ) );
	if ( $missing ) {
		printf( '<div class="notice notice-error"><p>Faltam %d ficheiros em <code>mecanitor-import/media</code> (ex.: %s). Complete o envio por FTP e recarregue.</p></div>', count( $missing ), esc_html( (string) reset( $missing ) ) );
	}
	printf(
		'<p><label><input type="checkbox" id="mec-overwrite"> Substituir os textos e galerias que já existam no site</label></p><p><button class="button button-primary" id="mec-import" data-nonce="%s" data-files="%s"%s>Importar</button></p><progress id="mec-progress" max="1" value="0" style="width:100%%;max-width:600px" hidden></progress><p id="mec-status" role="status"></p></div>',
		esc_attr( wp_create_nonce( 'mec_import' ) ), esc_attr( wp_json_encode( array_values( $pending ) ) ), $missing ? ' disabled' : ''
	);
} ) );

function mec_import_guard(): array {
	check_ajax_referer( 'mec_import' );
	$data = current_user_can( 'manage_options' ) ? mec_import_data() : null;
	if ( ! $data ) {
		wp_send_json_error( 'Pacote não encontrado.' );
	}
	return $data;
}

add_action( 'wp_ajax_mec_import_media', function () {
	$data = mec_import_guard();
	$file = (string) wp_unslash( $_POST['file'] ?? '' );
	// Só aceita caminhos listados no pacote.
	if ( ! isset( $data['media'][ $file ] ) || str_contains( $file, '..' ) ) {
		wp_send_json_error( 'Ficheiro desconhecido.' );
	}
	$result = mec_import_media( $file, $data['media'][ $file ] );
	is_wp_error( $result ) ? wp_send_json_error( $file . ': ' . $result->get_error_message() ) : wp_send_json_success( $result );
} );

function mec_import_media( string $file, array $alt ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_mec_src', 'meta_value' => $file ) );
	if ( $found ) {
		return $found[0];
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$source = mec_import_dir() . '/media/' . $file;
	$name   = sanitize_file_name( str_replace( '/', '-', $file ) );
	$type   = wp_check_filetype( $name );
	if ( ! is_file( $source ) || ! str_starts_with( (string) $type['type'], 'image/' ) ) {
		return new WP_Error( 'mec', 'ficheiro em falta ou tipo inválido' );
	}
	$dir = wp_upload_dir();
	if ( $dir['error'] ) {
		return new WP_Error( 'mec', $dir['error'] );
	}
	$target = $dir['path'] . '/' . wp_unique_filename( $dir['path'], $name );
	if ( ! copy( $source, $target ) ) {
		return new WP_Error( 'mec', 'sem permissão de escrita em uploads' );
	}
	$id = wp_insert_attachment( wp_slash( array( 'post_title' => pathinfo( $name, PATHINFO_FILENAME ), 'post_mime_type' => $type['type'], 'post_status' => 'inherit' ) ), $target, 0, true );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $target );
		return $id;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target ) );
	update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt['alt_pt'] ) );
	update_post_meta( $id, '_mec_alt_en', wp_slash( $alt['alt_en'] ) );
	// Marcado só no fim: um pedido interrompido volta a ser tentado.
	update_post_meta( $id, '_mec_src', wp_slash( $file ) );
	wp_delete_file( $source );
	return $id;
}

add_action( 'wp_ajax_mec_import_content', function () {
	$data = mec_import_guard();
	wp_send_json_success( mec_import_content( $data, ! empty( $_POST['overwrite'] ) ) );
} );

function mec_import_content( array $data, bool $overwrite ): string {
	$ids = mec_import_done();
	$img = fn( $file ) => (int) ( $ids[ $file ] ?? 0 );
	$n   = array( 'novos' => 0, 'actualizados' => 0, 'mantidos' => 0 );
	$put = function ( string $type, array $item, string $title, int $order ) use ( $img, $overwrite, &$n ) {
		$old = get_posts( array( 'post_type' => $type, 'name' => $item['slug'], 'post_status' => 'any', 'numberposts' => 1 ) );
		if ( $old && ! $overwrite ) {
			$n['mantidos']++;
			return;
		}
		$id = wp_insert_post( wp_slash( array( 'ID' => $old ? $old[0]->ID : 0, 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $item['slug'], 'menu_order' => $order ) ) );
		$n[ $old ? 'actualizados' : 'novos' ]++;
		set_post_thumbnail( $id, $img( $item['image'] ) );
		$item['gallery'] = array_map( fn( $row ) => array( 'image' => $img( $row['image'] ) ) + $row, $item['gallery'] );
		foreach ( mec_clean_fields( mec_schema( $type ), $item ) as $key => $value ) {
			update_post_meta( $id, '_mec_' . $key, wp_slash( $value ) );
		}
	};
	foreach ( $data['services'] as $i => $item ) {
		$put( 'mec_service', $item, $item['title_pt'], ( $i + 1 ) * 10 );
	}
	foreach ( $data['equipment'] as $i => $item ) {
		$put( 'mec_equipment', $item, $item['model'], ( $i + 1 ) * 10 );
	}
	if ( $overwrite || ! mec_options() ) {
		$options              = $data['options'];
		$options['map_image'] = $img( $options['map_image'] );
		$options['map_image_mobile'] = $img( $options['map_image_mobile'] ?? '' );
		$options['about']     = array_map( fn( $row ) => array( 'image' => $img( $row['image'] ) ) + $row, $options['about'] );
		update_option( 'mecanitor_content', mec_clean_fields( array_merge( ...array_values( mec_option_sections() ) ), $options ) );
	}
	return sprintf( 'Concluído: %d novos, %d actualizados, %d mantidos.', ...array_values( $n ) );
}
