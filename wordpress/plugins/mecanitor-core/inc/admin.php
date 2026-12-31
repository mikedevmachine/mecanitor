<?php
/** Ecrãs de edição para o cliente. */
defined( 'ABSPATH' ) || exit;

function mec_render_fields( array $schema, array $values ): void {
	foreach ( $schema as $key => $field ) {
		echo '<div class="mec-field"><div class="mec-label">' . esc_html( $field['label'] ) . '</div>';
		if ( 'rows' === $field['type'] ) {
			printf(
				'<div class="mec-rows" data-schema="%s" data-multi="%s"><input type="hidden" name="mec[%s]" value="%s"></div>',
				esc_attr( wp_json_encode( $field['fields'] ) ), esc_attr( $field['multi'] ?? '' ), esc_attr( $key ), esc_attr( wp_json_encode( mec_rows_for_editor( $values[ $key ] ?? array() ) ) )
			);
		} else {
			$names = empty( $field['i18n'] ) ? array( '' => $key ) : array( 'PT' => $key . '_pt', 'EN' => $key . '_en' );
			echo '<div class="mec-pair">';
			foreach ( $names as $tag => $name ) {
				echo '<label class="mec-cell">' . ( $tag ? '<span class="mec-tag">' . esc_html( $tag ) . '</span>' : '' );
				mec_render_input( $field, $name, $values[ $name ] ?? '' );
				echo '</label>';
			}
			echo '</div>';
		}
		echo empty( $field['help'] ) ? '' : '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		echo '</div>';
	}
}

/** Junta a miniatura a cada linha com imagem, para o editor a mostrar. */
function mec_rows_for_editor( $rows ): array {
	$rows = is_array( $rows ) ? $rows : array();
	$ids  = array_filter( array_map( fn( $row ) => (int) ( $row['image'] ?? 0 ), $rows ) );
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
	return array_map( function ( $row ) {
		if ( ! empty( $row['image'] ) ) {
			$row['_thumb'] = (string) wp_get_attachment_image_url( (int) $row['image'], 'thumbnail' );
		}
		return $row;
	}, array_values( $rows ) );
}

function mec_render_input( array $field, string $name, $value ): void {
	$attr = 'name="mec[' . esc_attr( $name ) . ']"';
	switch ( $field['type'] ) {
		case 'textarea':
			echo "<textarea rows=\"4\" {$attr}>" . esc_textarea( (string) $value ) . '</textarea>';
			break;
		case 'html':
			wp_editor( (string) $value, 'mec_' . $name, array( 'textarea_name' => "mec[{$name}]", 'media_buttons' => false, 'teeny' => true, 'textarea_rows' => 8 ) );
			break;
		case 'image':
			$url = $value ? wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
			printf( '<span class="mec-image"><input type="hidden" %s value="%d"><img src="%s" alt=""%s><button type="button" class="button mec-pick">Escolher</button> <button type="button" class="button-link mec-clear">Remover</button></span>', $attr, (int) $value, esc_url( (string) $url ), $url ? '' : ' hidden' ); // phpcs:ignore
			break;
		default:
			echo '<input type="text" ' . $attr . ' value="' . esc_attr( (string) $value ) . '">'; // phpcs:ignore
	}
}

add_action( 'add_meta_boxes', function ( $type ) {
	if ( mec_schema( $type ) ) {
		add_meta_box( 'mec_fields', 'page' === $type ? 'Versão inglesa' : 'Conteúdo', function ( $post ) {
			$values = array();
			foreach ( mec_schema( $post->post_type ) as $key => $field ) {
				foreach ( empty( $field['i18n'] ) ? array( $key ) : array( $key . '_pt', $key . '_en' ) as $name ) {
					$values[ $name ] = get_post_meta( $post->ID, '_mec_' . $name, true );
				}
			}
			wp_nonce_field( 'mec_save_' . $post->ID, 'mec_nonce' );
			mec_render_fields( mec_schema( $post->post_type ), $values );
		}, $type, 'normal', 'high' );
	}
	if ( 'mec_message' === $type ) {
		remove_meta_box( 'submitdiv', $type, 'side' );
		add_meta_box( 'mec_message', 'Mensagem', 'mec_message_box', $type, 'normal', 'high' );
	}
} );

function mec_message_box( WP_Post $post ): void {
	$email = (string) get_post_meta( $post->ID, '_mec_email', true );
	echo '<p><strong>E-mail:</strong> <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a><br><strong>Recebida:</strong> ' . esc_html( get_the_date( 'd/m/Y H:i', $post ) ) . '</p>';
	echo '<div style="white-space:pre-wrap;font-size:14px;padding:12px;background:#f6f7f7">' . esc_html( $post->post_content ) . '</div>';
	$files = get_post_meta( $post->ID, '_mec_files', true );
	if ( $files ) {
		echo '<p><strong>Anexos</strong></p><ul>';
		foreach ( $files as $i => $file ) {
			$url = wp_nonce_url( admin_url( "admin-post.php?action=mec_file&id={$post->ID}&n={$i}" ), "mec_file_{$post->ID}_{$i}" );
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $file['name'] ) . '</a> (' . esc_html( size_format( $file['size'] ) ) . ')</li>';
		}
		echo '</ul>';
	}
	if ( ! get_post_meta( $post->ID, '_mec_mailed', true ) ) {
		echo '<p style="color:#b32d2e">O aviso por e-mail não foi enviado. Verifique o envio de e-mail do alojamento.</p>';
	}
	echo '<p><a class="button-link-delete" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">Mover para o lixo</a></p>';
}

add_action( 'save_post', function ( $id, $post ) {
	$schema = mec_schema( $post->post_type );
	if ( ! $schema || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['mec_nonce'], $_POST['mec'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['mec_nonce'] ), 'mec_save_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( mec_clean_fields( $schema, wp_unslash( (array) $_POST['mec'] ) ) as $key => $value ) {
		update_post_meta( $id, '_mec_' . $key, wp_slash( $value ) );
	}
}, 10, 2 );

/* --- página de textos do site ------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_menu_page( 'Textos do site', 'Textos do site', 'edit_pages', 'mecanitor', 'mec_options_page', 'dashicons-edit-page', 19 );
	remove_menu_page( 'edit.php' );
	remove_menu_page( 'edit-comments.php' );
} );

function mec_options_page(): void {
	echo '<div class="wrap mec-options"><h1>Textos do site</h1>';
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Alterações guardadas.</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mec_options">';
	wp_nonce_field( 'mec_options' );
	foreach ( mec_option_sections() as $title => $schema ) {
		echo '<details class="mec-section" open><summary>' . esc_html( $title ) . '</summary>';
		mec_render_fields( $schema, mec_options() );
		echo '</details>';
	}
	submit_button( 'Guardar alterações' );
	echo '</form></div>';
}

add_action( 'admin_post_mec_options', function () {
	check_admin_referer( 'mec_options' );
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
	}
	$clean = mec_clean_fields( array_merge( ...array_values( mec_option_sections() ) ), wp_unslash( (array) ( $_POST['mec'] ?? array() ) ) );
	update_option( 'mecanitor_content', array_merge( mec_options(), $clean ) );
	wp_safe_redirect( admin_url( 'admin.php?page=mecanitor&saved=1' ) );
	exit;
} );

/* --- texto alternativo em inglês nas imagens --------------------------------- */
add_filter( 'attachment_fields_to_edit', function ( $fields, $post ) {
	if ( wp_attachment_is_image( $post ) ) {
		$fields['mec_alt_en'] = array( 'label' => 'Texto alternativo (EN)', 'input' => 'text', 'value' => get_post_meta( $post->ID, '_mec_alt_en', true ) );
	}
	return $fields;
}, 10, 2 );
add_filter( 'attachment_fields_to_save', function ( $post, $data ) {
	if ( isset( $data['mec_alt_en'] ) ) {
		update_post_meta( $post['ID'], '_mec_alt_en', sanitize_text_field( $data['mec_alt_en'] ) );
	}
	return $post;
}, 10, 2 );

/* --- listas ------------------------------------------------------------------- */
add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( is_admin() && $query->is_main_query() && isset( MEC_PATHS[ $query->get( 'post_type' ) ] ) && ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', 'menu_order' );
		$query->set( 'order', 'ASC' );
	}
} );
add_filter( 'the_title', fn( $title, $id = 0 ) => is_admin() && 'mec_service' === get_post_type( $id ) ? trim( $title . ' ' . get_post_meta( $id, '_mec_title2_pt', true ) ) : $title, 10, 2 );
add_filter( 'manage_mec_message_posts_columns', fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Nome', 'mec_email' => 'E-mail', 'mec_files' => 'Anexos', 'date' => 'Data' ) );
add_action( 'manage_mec_message_posts_custom_column', function ( $column, $id ) {
	if ( 'mec_email' === $column ) {
		echo esc_html( (string) get_post_meta( $id, '_mec_email', true ) );
	} elseif ( 'mec_files' === $column ) {
		echo esc_html( (string) count( (array) ( get_post_meta( $id, '_mec_files', true ) ?: array() ) ) );
	}
}, 10, 2 );

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! $screen || ! ( 'toplevel_page_mecanitor' === $screen->id || ( 'post' === $screen->base && mec_schema( $screen->post_type ) ) || str_ends_with( $screen->id, 'mecanitor-import' ) ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'mec-admin', MEC_URL . 'assets/admin.css', array(), MEC_VERSION );
	wp_enqueue_script( 'mec-admin', MEC_URL . 'assets/admin.js', array( 'jquery-ui-sortable' ), MEC_VERSION, true );
} );
