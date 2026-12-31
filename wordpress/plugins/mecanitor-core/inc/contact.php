<?php
/** Formulário "Fale connosco": validação, anexos privados, e-mail e consulta no admin. */
defined( 'ABSPATH' ) || exit;

const MEC_MAX_FILES = 5;
const MEC_FILE_TYPES = array( 'pdf', 'dxf', 'dwg', 'step', 'stp', 'iges', 'igs', 'jpg', 'jpeg', 'png', 'webp' );

/** Limites reais em bytes: os nossos ou os do PHP do alojamento, o que for menor. */
function mec_upload_limits(): array {
	$mb   = MB_IN_BYTES;
	$post = wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
	$file = min( 8 * $mb, wp_convert_hr_to_bytes( (string) ini_get( 'upload_max_filesize' ) ) ?: 8 * $mb );
	$total = min( 20 * $mb, $post > 0 ? max( $mb, $post - $mb ) : 20 * $mb );
	return array( 'file' => min( $file, $total ), 'total' => $total );
}

function mec_contact_text( string $key, ?string $lang = null ): string {
	$limits = mec_upload_limits();
	return strtr( mec_t( $key, $lang ), array( '{n}' => MEC_MAX_FILES, '{s}' => (int) floor( $limits['file'] / MB_IN_BYTES ), '{t}' => (int) floor( $limits['total'] / MB_IN_BYTES ) ) );
}

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_GET['mec_contact'] ) ) {
		return;
	}
	nocache_headers();
	$code = mec_handle_contact();
	$ok   = 'success' === $code;
	if ( 'fetch' === ( $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' ) ) {
		wp_send_json( array( 'ok' => $ok, 'message' => mec_contact_text( $code ) ), 200 );
	}
	wp_safe_redirect( mec_url() . '?contact=' . $code . '#contact-form' );
	exit;
}, 1 );

function mec_handle_contact(): string {
	// Pedido maior do que post_max_size: o PHP entrega tudo vazio.
	if ( empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) {
		return 'fileTooLarge';
	}
	// Campo invisível: só os robots o preenchem. Responde como se tivesse corrido bem.
	if ( ! empty( $_POST['website'] ) ) {
		return 'success';
	}
	$field   = fn( string $key ): string => is_string( $_POST[ $key ] ?? null ) ? wp_unslash( $_POST[ $key ] ) : '';
	$name    = mb_substr( sanitize_text_field( $field( 'name' ) ), 0, 150 );
	$email   = trim( $field( 'email' ) );
	$message = mb_substr( sanitize_textarea_field( $field( 'message' ) ), 0, 10000 );
	if ( '' === $name || '' === $email || '' === $message ) {
		return 'missingFields';
	}
	if ( ! is_email( $email ) ) {
		return 'invalidEmail';
	}
	$files = mec_collect_files();
	if ( is_string( $files ) ) {
		return $files;
	}
	$bucket = 'mec_rate_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count  = (int) get_transient( $bucket );
	if ( $count >= 5 ) {
		return 'tooFast';
	}
	set_transient( $bucket, $count + 1, 10 * MINUTE_IN_SECONDS );

	$id = wp_insert_post( wp_slash( array( 'post_type' => 'mec_message', 'post_status' => 'private', 'post_title' => $name, 'post_content' => $message ) ), true );
	if ( is_wp_error( $id ) ) {
		return 'failed';
	}
	update_post_meta( $id, '_mec_email', sanitize_email( $email ) );
	update_post_meta( $id, '_mec_lang', mec_lang() );

	$saved = array();
	foreach ( $files as $file ) {
		$target = mec_private_dir() . '/' . wp_generate_password( 32, false ) . '.mec';
		if ( ! move_uploaded_file( $file['tmp'], $target ) ) {
			foreach ( $saved as $row ) {
				wp_delete_file( mec_private_dir() . '/' . $row['file'] );
			}
			wp_delete_post( $id, true );
			return 'failed';
		}
		$saved[] = array( 'name' => $file['name'], 'file' => basename( $target ), 'size' => $file['size'] );
	}
	update_post_meta( $id, '_mec_files', wp_slash( $saved ) );
	update_post_meta( $id, '_mec_mailed', mec_mail_message( $id, $name, $email, $message, $saved ) ? 1 : 0 );
	return 'success';
}

/** @return array|string lista de ficheiros ou código de erro */
function mec_collect_files() {
	$input = $_FILES['attachments'] ?? null;
	if ( ! $input || ! is_array( $input['name'] ) ) {
		return array();
	}
	$limits = mec_upload_limits();
	$files  = array();
	$total  = 0;
	foreach ( $input['name'] as $i => $name ) {
		if ( UPLOAD_ERR_NO_FILE === $input['error'][ $i ] ) {
			continue;
		}
		if ( in_array( $input['error'][ $i ], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || $input['size'][ $i ] > $limits['file'] ) {
			return 'fileTooLarge';
		}
		if ( UPLOAD_ERR_OK !== $input['error'][ $i ] || ! is_uploaded_file( $input['tmp_name'][ $i ] ) ) {
			return 'failed';
		}
		$name = sanitize_file_name( wp_unslash( $name ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, MEC_FILE_TYPES, true ) ) {
			return 'fileType';
		}
		$tmp = $input['tmp_name'][ $i ];
		if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) && ! @getimagesize( $tmp ) ) {
			return 'fileType';
		}
		if ( 'pdf' === $ext && ! str_contains( (string) file_get_contents( $tmp, false, null, 0, 1024 ), '%PDF' ) ) {
			return 'fileType';
		}
		$total  += (int) $input['size'][ $i ];
		$files[] = array( 'name' => $name, 'tmp' => $tmp, 'size' => (int) $input['size'][ $i ] );
	}
	if ( count( $files ) > MEC_MAX_FILES ) {
		return 'tooManyFiles';
	}
	return $total > $limits['total'] ? 'fileTooLarge' : $files;
}

/** Pasta sem acesso pela web (IIS e Apache), com nomes aleatórios e extensão que o IIS não serve. */
function mec_private_dir(): string {
	$dir = wp_upload_dir( null, false )['basedir'] . '/mecanitor-privado';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/web.config', '<?xml version="1.0" encoding="UTF-8"?><configuration><system.webServer><security><requestFiltering><fileExtensions allowUnlisted="false" /></requestFiltering></security></system.webServer></configuration>' );
		file_put_contents( $dir . '/.htaccess', "Require all denied\n" );
		file_put_contents( $dir . '/index.php', "<?php\n" );
	}
	return $dir;
}

function mec_mail_message( int $id, string $name, string $email, string $message, array $files ): bool {
	$to = mec_opt( 'notify_email' ) ?: mec_opt( 'email' );
	if ( ! is_email( $to ) ) {
		return false;
	}
	$attach = array();
	$size   = 0;
	foreach ( $files as $file ) {
		$size += $file['size'];
		$attach[ $file['name'] ] = mec_private_dir() . '/' . $file['file'];
	}
	$body = "Nome: {$name}\nE-mail: {$email}\n\n{$message}\n\n--\n";
	if ( $size > 15 * MB_IN_BYTES || count( $attach ) !== count( $files ) ) {
		$attach = array();
		$body  .= "Os anexos são grandes demais para o e-mail; estão no painel.\n";
	}
	$body .= 'Ver no painel: ' . admin_url( "post.php?post={$id}&action=edit" );
	return wp_mail( $to, 'Contacto do site: ' . $name, $body, array( 'Reply-To: ' . sanitize_email( $email ) ), $attach );
}

/* SMTP opcional, definido no wp-config.php para as credenciais não ficarem na base de dados. */
add_action( 'phpmailer_init', function ( $mailer ) {
	if ( ! defined( 'MEC_SMTP_HOST' ) ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host       = MEC_SMTP_HOST;
	$mailer->Port       = defined( 'MEC_SMTP_PORT' ) ? (int) MEC_SMTP_PORT : 587;
	$mailer->SMTPSecure = defined( 'MEC_SMTP_SECURE' ) ? MEC_SMTP_SECURE : 'tls';
	$mailer->SMTPAuth   = defined( 'MEC_SMTP_USER' );
	if ( $mailer->SMTPAuth ) {
		$mailer->Username = MEC_SMTP_USER;
		$mailer->Password = MEC_SMTP_PASS;
	}
} );
add_filter( 'wp_mail_from', fn( $from ) => defined( 'MEC_MAIL_FROM' ) ? MEC_MAIL_FROM : $from );
add_filter( 'wp_mail_from_name', fn( $name ) => 'WordPress' === $name ? 'Site Mecanitor' : $name );

add_action( 'admin_post_mec_file', function () {
	$id    = absint( $_GET['id'] ?? 0 );
	$index = absint( $_GET['n'] ?? 0 );
	check_admin_referer( "mec_file_{$id}_{$index}" );
	if ( 'mec_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
	}
	$file = ( (array) get_post_meta( $id, '_mec_files', true ) )[ $index ] ?? null;
	$path = $file ? mec_private_dir() . '/' . basename( $file['file'] ) : '';
	if ( ! $file || ! is_file( $path ) ) {
		wp_die( 'Ficheiro não encontrado.', '', array( 'response' => 404 ) );
	}
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $file['name'] ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	readfile( $path );
	exit;
} );

add_action( 'before_delete_post', function ( $id ) {
	if ( 'mec_message' === get_post_type( $id ) ) {
		foreach ( (array) ( get_post_meta( $id, '_mec_files', true ) ?: array() ) as $file ) {
			wp_delete_file( mec_private_dir() . '/' . basename( $file['file'] ) );
		}
	}
} );
