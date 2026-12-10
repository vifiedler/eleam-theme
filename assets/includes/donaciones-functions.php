<?php
/**
 * Lógica de donaciones con API de Flow (Etapa 2: Donación única).
 *
 * Incluye:
 * - Custom Post Type privado 'eleam_donacion' con columnas y detalle en wp-admin.
 * - Procesamiento seguro del formulario de /contribuye/.
 * - Endpoints REST 'eleam/v1/flow-webhook' y 'eleam/v1/flow-retorno'.
 * - Almacenamiento temporal (transient) del resultado para el modal en /contribuye/.
 *
 * @package eleam-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Monto mínimo permitido para donaciones (CLP).
 */
if ( ! defined( 'ELEAM_DONACION_MONTO_MINIMO' ) ) {
	define( 'ELEAM_DONACION_MONTO_MINIMO', 1000 );
}

/*
 * =============================================================================
 * 1. CUSTOM POST TYPE PRIVADO: HISTORIAL DE DONACIONES
 * =============================================================================
 */

/**
 * Registra el CPT privado 'eleam_donacion' visible solo en wp-admin.
 */
function eleam_registrar_cpt_donaciones() {
	register_post_type(
		'eleam_donacion',
		array(
			'labels'              => array(
				'name'               => __( 'Donaciones', 'eleam-theme' ),
				'singular_name'      => __( 'Donación', 'eleam-theme' ),
				'menu_name'          => __( 'Donaciones', 'eleam-theme' ),
				'all_items'          => __( 'Todas las donaciones', 'eleam-theme' ),
				'view_item'          => __( 'Ver donación', 'eleam-theme' ),
				'edit_item'          => __( 'Detalle de donación', 'eleam-theme' ),
				'search_items'       => __( 'Buscar donaciones', 'eleam-theme' ),
				'not_found'          => __( 'No se encontraron donaciones.', 'eleam-theme' ),
				'not_found_in_trash' => __( 'No hay donaciones en la papelera.', 'eleam-theme' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-heart',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array(
				'create_posts' => 'do_not_allow',
			),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'eleam_registrar_cpt_donaciones' );

/**
 * Columnas personalizadas en el listado de Donaciones en wp-admin.
 *
 * @param array $columnas Columnas actuales.
 * @return array
 */
function eleam_columnas_cpt_donaciones( $columnas ) {
	return array(
		'cb'               => $columnas['cb'],
		'title'            => __( 'Orden', 'eleam-theme' ),
		'eleam_donante'    => __( 'Donante', 'eleam-theme' ),
		'eleam_monto'      => __( 'Monto', 'eleam-theme' ),
		'eleam_frecuencia' => __( 'Frecuencia', 'eleam-theme' ),
		'eleam_estado'     => __( 'Estado', 'eleam-theme' ),
		'eleam_flow_order' => __( 'N° Flow', 'eleam-theme' ),
		'date'             => __( 'Fecha', 'eleam-theme' ),
	);
}
add_filter( 'manage_eleam_donacion_posts_columns', 'eleam_columnas_cpt_donaciones' );

/**
 * Contenido de las columnas personalizadas en wp-admin.
 *
 * @param string $columna Nombre de la columna.
 * @param int    $post_id ID de la donación.
 */
function eleam_renderizar_columnas_donaciones( $columna, $post_id ) {
	switch ( $columna ) {
		case 'eleam_donante':
			$nombre = get_post_meta( $post_id, '_eleam_donante_nombre', true );
			$correo = get_post_meta( $post_id, '_eleam_donante_correo', true );
			echo esc_html( $nombre );
			if ( $correo ) {
				echo '<br><small>' . esc_html( $correo ) . '</small>';
			}
			break;

		case 'eleam_monto':
			$monto = (int) get_post_meta( $post_id, '_eleam_monto', true );
			echo esc_html( '$' . number_format( $monto, 0, ',', '.' ) . ' CLP' );
			break;

		case 'eleam_frecuencia':
			$frecuencia = get_post_meta( $post_id, '_eleam_frecuencia', true );
			echo esc_html( 'mensual' === $frecuencia ? __( 'Mensual', 'eleam-theme' ) : __( 'Una vez', 'eleam-theme' ) );
			break;

		case 'eleam_estado':
			$estado = (string) get_post_meta( $post_id, '_eleam_estado', true );
			echo esc_html( eleam_etiqueta_estado_donacion( $estado ) );
			break;

		case 'eleam_flow_order':
			$flow_order = get_post_meta( $post_id, '_eleam_flow_order', true );
			echo $flow_order ? '<code>' . esc_html( $flow_order ) . '</code>' : '—';
			break;
	}
}
add_action( 'manage_eleam_donacion_posts_custom_column', 'eleam_renderizar_columnas_donaciones', 10, 2 );

/**
 * Registra el metabox de solo lectura con el detalle de la donación.
 */
function eleam_registrar_metabox_donacion() {
	add_meta_box(
		'eleam_detalle_donacion',
		__( 'Detalle de la donación (Flow)', 'eleam-theme' ),
		'eleam_renderizar_metabox_donacion',
		'eleam_donacion',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'eleam_registrar_metabox_donacion' );

/**
 * Renderiza los metadatos de la donación en wp-admin.
 *
 * @param WP_Post $post Registro actual.
 */
function eleam_renderizar_metabox_donacion( $post ) {
	$campos = array(
		__( 'Nombre completo', 'eleam-theme' ) => get_post_meta( $post->ID, '_eleam_donante_nombre', true ),
		__( 'Correo', 'eleam-theme' )          => get_post_meta( $post->ID, '_eleam_donante_correo', true ),
		__( 'Teléfono', 'eleam-theme' )        => get_post_meta( $post->ID, '_eleam_donante_telefono', true ) ?: '—',
		__( 'Monto (CLP)', 'eleam-theme' )     => '$' . number_format( (int) get_post_meta( $post->ID, '_eleam_monto', true ), 0, ',', '.' ),
		__( 'Frecuencia', 'eleam-theme' )      => 'mensual' === get_post_meta( $post->ID, '_eleam_frecuencia', true ) ? __( 'Mensual', 'eleam-theme' ) : __( 'Una vez', 'eleam-theme' ),
		__( 'Estado', 'eleam-theme' )          => eleam_etiqueta_estado_donacion( (string) get_post_meta( $post->ID, '_eleam_estado', true ) ),
		__( 'Orden interna', 'eleam-theme' )   => get_post_meta( $post->ID, '_eleam_commerce_order', true ) ?: '—',
		__( 'N° Orden Flow', 'eleam-theme' )   => get_post_meta( $post->ID, '_eleam_flow_order', true ) ?: '—',
		__( 'Medio de pago', 'eleam-theme' )   => get_post_meta( $post->ID, '_eleam_medio_pago', true ) ?: '—',
		__( 'Fecha de pago', 'eleam-theme' )   => get_post_meta( $post->ID, '_eleam_fecha_pago', true ) ?: '—',
		__( 'Entorno', 'eleam-theme' )         => get_post_meta( $post->ID, '_eleam_entorno', true ) ?: '—',
	);

	$error = get_post_meta( $post->ID, '_eleam_error_detalle', true );
	if ( $error ) {
		$campos[ __( 'Último error', 'eleam-theme' ) ] = $error;
	}

	echo '<table class="form-table"><tbody>';
	foreach ( $campos as $etiqueta => $valor ) {
		echo '<tr>';
		echo '<th scope="row">' . esc_html( $etiqueta ) . '</th>';
		echo '<td>' . esc_html( (string) $valor ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
}

/**
 * Devuelve una etiqueta legible para cada estado interno de donación.
 *
 * @param string $estado Clave de estado.
 * @return string
 */
function eleam_etiqueta_estado_donacion( $estado ) {
	$mapa = array(
		'pendiente'    => __( 'Pendiente de pago', 'eleam-theme' ),
		'pagada'       => __( 'Pagada', 'eleam-theme' ),
		'rechazada'    => __( 'Rechazada', 'eleam-theme' ),
		'anulada'      => __( 'Anulada', 'eleam-theme' ),
		'error_inicio' => __( 'Error al iniciar pago', 'eleam-theme' ),
	);

	return isset( $mapa[ $estado ] ) ? $mapa[ $estado ] : __( 'Desconocido', 'eleam-theme' );
}

/*
 * =============================================================================
 * 2. UTILIDADES DE RESULTADO PARA EL MODAL EN /CONTRIBUYE/
 * =============================================================================
 */

/**
 * Guarda temporalmente el resultado de una donación y devuelve la URL de retorno con referencia segura.
 *
 * @param string $url_base URL de la página Contribuye.
 * @param array  $payload  Datos seguros para mostrar en el modal.
 * @return string
 */
function eleam_construir_url_con_resultado( $url_base, array $payload ) {
	$ref = wp_generate_password( 20, false, false );
	set_transient( 'eleam_don_res_' . $ref, $payload, 5 * MINUTE_IN_SECONDS );

	return add_query_arg( 'donacion_ref', $ref, $url_base );
}

/**
 * Recupera el resultado de donación para el modal actual si existe ?donacion_ref=...
 *
 * @return array|null
 */
function eleam_obtener_resultado_donacion_actual() {
	if ( empty( $_GET['donacion_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}

	$ref_cruda = sanitize_text_field( wp_unslash( $_GET['donacion_ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ref       = preg_replace( '/[^a-zA-Z0-9]/', '', $ref_cruda );

	if ( '' === $ref ) {
		return null;
	}

	$datos = get_transient( 'eleam_don_res_' . $ref );

	return is_array( $datos ) ? $datos : null;
}

/**
 * Devuelve la URL pública de la página Contribuye como respaldo.
 *
 * @return string
 */
function eleam_obtener_url_contribuye() {
	$paginas = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'page-donaciones.php',
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $paginas ) ) {
		return get_permalink( $paginas[0] );
	}

	return home_url( '/contribuye/' );
}

/*
 * =============================================================================
 * 3. PROCESAMIENTO DEL FORMULARIO DE DONACIÓN
 * =============================================================================
 */

/**
 * Intercepta el envío POST del formulario .formulario-aporte en /contribuye/.
 */
function eleam_procesar_formulario_donacion() {
	if (
		'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ||
		empty( $_POST['eleam_accion'] ) ||
		'iniciar_donacion' !== $_POST['eleam_accion']
	) {
		return;
	}

	$url_origen = is_singular() ? get_permalink() : eleam_obtener_url_contribuye();

	// 1. Validar nonce de seguridad.
	$nonce = isset( $_POST['eleam_donacion_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['eleam_donacion_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'eleam_iniciar_donacion' ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Sesión expirada', 'eleam-theme' ),
					'mensaje' => __( 'Por seguridad, recarga la página e intenta enviar tu donación nuevamente.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	// 2. Sanitizar y validar entradas.
	$frecuencia_cruda = isset( $_POST['frecuencia'] ) ? sanitize_key( wp_unslash( $_POST['frecuencia'] ) ) : 'una-vez';
	$frecuencia       = in_array( $frecuencia_cruda, array( 'una-vez', 'mensual' ), true ) ? $frecuencia_cruda : 'una-vez';
	$monto_seleccion  = isset( $_POST['monto'] ) ? sanitize_text_field( wp_unslash( $_POST['monto'] ) ) : '';
	$otro_monto       = isset( $_POST['otro_monto'] ) ? absint( wp_unslash( $_POST['otro_monto'] ) ) : 0;
	$nombre           = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$correo           = isset( $_POST['correo'] ) ? sanitize_email( wp_unslash( $_POST['correo'] ) ) : '';
	$telefono         = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
	$privacidad       = ! empty( $_POST['privacidad'] );

	$monto = 'otro' === $monto_seleccion ? $otro_monto : absint( $monto_seleccion );

	// Aviso temporal mientras se implementa la Etapa 3 (suscripción mensual).
	if ( 'mensual' === $frecuencia ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Aporte mensual próximamente disponible', 'eleam-theme' ),
					'mensaje' => __( 'Estamos habilitando la suscripción mensual. Por ahora puedes realizar tu donación seleccionando "Una vez".', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	if ( ! $privacidad ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Falta aceptar la política de privacidad', 'eleam-theme' ),
					'mensaje' => __( 'Debes aceptar la política de privacidad antes de continuar al pago.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	if ( '' === $nombre || ! is_email( $correo ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Revisa tus datos personales', 'eleam-theme' ),
					'mensaje' => __( 'Por favor ingresa tu nombre completo y un correo electrónico válido.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	if ( $monto < ELEAM_DONACION_MONTO_MINIMO ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Monto no válido', 'eleam-theme' ),
					'mensaje' => sprintf(
						/* translators: %s: monto mínimo formateado en CLP */
						__( 'El monto mínimo de donación es de $%s CLP.', 'eleam-theme' ),
						number_format( ELEAM_DONACION_MONTO_MINIMO, 0, ',', '.' )
					),
				)
			),
			303
		);
		exit;
	}

	// 3. Verificar cliente Flow.
	if ( ! class_exists( 'Eleam_Flow_Client' ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Pasarela no disponible', 'eleam-theme' ),
					'mensaje' => __( 'En este momento no es posible iniciar el pago. Intenta nuevamente más tarde.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	$cliente = new Eleam_Flow_Client();

	// 4. Crear registro inicial de la donación en WordPress.
	$donacion_id = wp_insert_post(
		array(
			'post_type'   => 'eleam_donacion',
			'post_status' => 'publish',
			'post_title'  => sprintf( 'Donación de %s ($%s)', $nombre, number_format( $monto, 0, ',', '.' ) ),
		),
		true
	);

	if ( is_wp_error( $donacion_id ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Error al registrar tu aporte', 'eleam-theme' ),
					'mensaje' => __( 'No pudimos preparar tu donación en este momento. Intenta nuevamente.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	$commerce_order = 'ELEAM-' . $donacion_id . '-' . time();

	wp_update_post(
		array(
			'ID'         => $donacion_id,
			'post_title' => $commerce_order,
		)
	);

	update_post_meta( $donacion_id, '_eleam_donante_nombre', $nombre );
	update_post_meta( $donacion_id, '_eleam_donante_correo', $correo );
	update_post_meta( $donacion_id, '_eleam_donante_telefono', $telefono );
	update_post_meta( $donacion_id, '_eleam_monto', $monto );
	update_post_meta( $donacion_id, '_eleam_frecuencia', $frecuencia );
	update_post_meta( $donacion_id, '_eleam_estado', 'pendiente' );
	update_post_meta( $donacion_id, '_eleam_commerce_order', $commerce_order );
	update_post_meta( $donacion_id, '_eleam_url_origen', $url_origen );
	update_post_meta( $donacion_id, '_eleam_entorno', $cliente->obtener_entorno() );

	// 5. Crear la orden en Flow (POST /payment/create).
	$respuesta = $cliente->crear_pago(
		array(
			'commerceOrder'   => $commerce_order,
			'subject'         => __( 'Donación ELEAM San Francisco', 'eleam-theme' ),
			'currency'        => 'CLP',
			'amount'          => $monto,
			'email'           => $correo,
			'urlConfirmation' => rest_url( 'eleam/v1/flow-webhook' ),
			'urlReturn'       => rest_url( 'eleam/v1/flow-retorno' ),
		)
	);

	if ( is_wp_error( $respuesta ) || empty( $respuesta['url'] ) || empty( $respuesta['token'] ) ) {
		$detalle_error = is_wp_error( $respuesta ) ? $respuesta->get_error_message() : __( 'Respuesta incompleta de Flow.', 'eleam-theme' );
		update_post_meta( $donacion_id, '_eleam_estado', 'error_inicio' );
		update_post_meta( $donacion_id, '_eleam_error_detalle', $detalle_error );

		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'No fue posible conectar con Flow', 'eleam-theme' ),
					'mensaje' => __( 'Hubo un problema al comunicar con la pasarela de pago. Por favor intenta nuevamente en unos minutos.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	// Validar que la URL devuelta pertenezca exclusivamente a Flow antes de redirigir.
	$host_flow = wp_parse_url( $respuesta['url'], PHP_URL_HOST );
	if ( ! in_array( $host_flow, array( 'sandbox.flow.cl', 'www.flow.cl' ), true ) ) {
		update_post_meta( $donacion_id, '_eleam_estado', 'error_inicio' );
		update_post_meta( $donacion_id, '_eleam_error_detalle', 'Host inesperado devuelto por Flow.' );

		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Error de redirección', 'eleam-theme' ),
					'mensaje' => __( 'No se pudo validar la dirección de pago. Intenta nuevamente.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	update_post_meta( $donacion_id, '_eleam_flow_token', sanitize_text_field( (string) $respuesta['token'] ) );
	if ( ! empty( $respuesta['flowOrder'] ) ) {
		update_post_meta( $donacion_id, '_eleam_flow_order', sanitize_text_field( (string) $respuesta['flowOrder'] ) );
	}

	$url_pasarela = $respuesta['url'] . '?token=' . rawurlencode( (string) $respuesta['token'] );

	// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Host de Flow validado explícitamente arriba.
	wp_redirect( $url_pasarela, 303 );
	exit;
}
add_action( 'template_redirect', 'eleam_procesar_formulario_donacion' );

/*
 * =============================================================================
 * 4. ENDPOINTS REST: WEBHOOK Y RETORNO DE FLOW
 * =============================================================================
 */

/**
 * Registra las rutas REST de confirmación y retorno bajo el namespace 'eleam/v1'.
 */
function eleam_registrar_endpoints_flow() {
	register_rest_route(
		'eleam/v1',
		'/flow-webhook',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'eleam_flow_webhook_callback',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'eleam/v1',
		'/flow-retorno',
		array(
			'methods'             => array( WP_REST_Server::CREATABLE, WP_REST_Server::READABLE ),
			'callback'            => 'eleam_flow_retorno_callback',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'eleam_registrar_endpoints_flow' );

/**
 * Consulta el estado real en Flow por token y sincroniza el registro en WordPress.
 * Es idempotente: puede ser invocada tanto por el webhook como por la URL de retorno.
 *
 * @param string $token Token enviado por Flow.
 * @return array|WP_Error
 */
function eleam_sincronizar_estado_pago_flow( $token ) {
	$token = sanitize_text_field( (string) $token );
	if ( '' === $token ) {
		return new WP_Error( 'eleam_token_vacio', __( 'Token no recibido.', 'eleam-theme' ) );
	}

	$cliente = new Eleam_Flow_Client();
	$datos   = $cliente->obtener_estado_pago( $token );

	if ( is_wp_error( $datos ) ) {
		return $datos;
	}

	$commerce_order = isset( $datos['commerceOrder'] ) ? sanitize_text_field( (string) $datos['commerceOrder'] ) : '';
	$flow_order     = isset( $datos['flowOrder'] ) ? sanitize_text_field( (string) $datos['flowOrder'] ) : '';
	$status_codigo  = isset( $datos['status'] ) ? (int) $datos['status'] : 0;
	$monto_flow     = isset( $datos['amount'] ) ? absint( $datos['amount'] ) : 0;

	$mapa_estados = array(
		1 => 'pendiente',
		2 => 'pagada',
		3 => 'rechazada',
		4 => 'anulada',
	);
	$estado = isset( $mapa_estados[ $status_codigo ] ) ? $mapa_estados[ $status_codigo ] : 'pendiente';

	// Buscar el registro correspondiente en eleam_donacion.
	$donacion_id = 0;
	if ( '' !== $commerce_order ) {
		$encontradas = get_posts(
			array(
				'post_type'      => 'eleam_donacion',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_eleam_commerce_order',
				'meta_value'     => $commerce_order,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $encontradas ) ) {
			$donacion_id = (int) $encontradas[0];
		}
	}

	if ( ! $donacion_id ) {
		$encontradas = get_posts(
			array(
				'post_type'      => 'eleam_donacion',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_eleam_flow_token',
				'meta_value'     => $token,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $encontradas ) ) {
			$donacion_id = (int) $encontradas[0];
		}
	}

	$nombre     = '';
	$url_origen = eleam_obtener_url_contribuye();

	if ( $donacion_id ) {
		update_post_meta( $donacion_id, '_eleam_estado', $estado );
		if ( '' !== $flow_order ) {
			update_post_meta( $donacion_id, '_eleam_flow_order', $flow_order );
		}
		if ( ! empty( $datos['paymentData']['media'] ) ) {
			update_post_meta( $donacion_id, '_eleam_medio_pago', sanitize_text_field( (string) $datos['paymentData']['media'] ) );
		}
		if ( ! empty( $datos['paymentData']['date'] ) ) {
			update_post_meta( $donacion_id, '_eleam_fecha_pago', sanitize_text_field( (string) $datos['paymentData']['date'] ) );
		}

		$nombre           = (string) get_post_meta( $donacion_id, '_eleam_donante_nombre', true );
		$url_guardada     = (string) get_post_meta( $donacion_id, '_eleam_url_origen', true );
		if ( '' !== $url_guardada ) {
			$url_origen = $url_guardada;
		}
		if ( ! $monto_flow ) {
			$monto_flow = (int) get_post_meta( $donacion_id, '_eleam_monto', true );
		}
	}

	return array(
		'donacion_id'    => $donacion_id,
		'estado'         => $estado,
		'monto'          => $monto_flow,
		'flow_order'     => $flow_order,
		'commerce_order' => $commerce_order,
		'nombre'         => $nombre,
		'url_origen'     => $url_origen,
	);
}

/**
 * Callback del webhook server-to-server de Flow (POST /wp-json/eleam/v1/flow-webhook).
 *
 * @param WP_REST_Request $request Petición entrante de Flow.
 * @return WP_REST_Response
 */
function eleam_flow_webhook_callback( WP_REST_Request $request ) {
	$token = sanitize_text_field( (string) $request->get_param( 'token' ) );

	if ( '' === $token ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'token_requerido' ), 400 );
	}

	$resultado = eleam_sincronizar_estado_pago_flow( $token );

	if ( is_wp_error( $resultado ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 500 );
	}

	return new WP_REST_Response(
		array(
			'ok'     => true,
			'estado' => $resultado['estado'],
		),
		200
	);
}

/**
 * Callback de retorno del donante desde Flow (POST/GET /wp-json/eleam/v1/flow-retorno).
 * Verifica el pago en Flow y redirige con 303 hacia /contribuye/ para mostrar el modal.
 *
 * @param WP_REST_Request $request Petición de retorno.
 */
function eleam_flow_retorno_callback( WP_REST_Request $request ) {
	$token       = sanitize_text_field( (string) $request->get_param( 'token' ) );
	$url_destino = eleam_obtener_url_contribuye();

	if ( '' === $token ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_destino,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'No pudimos verificar tu pago', 'eleam-theme' ),
					'mensaje' => __( 'No se recibió información de la transacción desde Flow. Si el cobro se realizó, recibirás el comprobante en tu correo.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	$resultado = eleam_sincronizar_estado_pago_flow( $token );

	if ( is_wp_error( $resultado ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_destino,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Error al verificar tu aporte', 'eleam-theme' ),
					'mensaje' => __( 'No fue posible consultar el estado del pago en este instante. Revisa tu correo para el comprobante de Flow.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	$url_destino = $resultado['url_origen'];

	switch ( $resultado['estado'] ) {
		case 'pagada':
			$payload = array(
				'tipo'       => 'exito',
				'titulo'     => __( '¡Muchas gracias por tu aporte!', 'eleam-theme' ),
				'mensaje'    => __( 'Tu donación al ELEAM San Francisco fue procesada correctamente. Hemos enviado el comprobante a tu correo electrónico.', 'eleam-theme' ),
				'nombre'     => $resultado['nombre'],
				'monto'      => $resultado['monto'],
				'flow_order' => $resultado['flow_order'],
			);
			break;

		case 'pendiente':
			$payload = array(
				'tipo'       => 'pendiente',
				'titulo'     => __( 'Tu aporte está pendiente de confirmación', 'eleam-theme' ),
				'mensaje'    => __( 'Flow aún está validando el pago. Una vez confirmado, recibirás el comprobante en tu correo electrónico.', 'eleam-theme' ),
				'nombre'     => $resultado['nombre'],
				'monto'      => $resultado['monto'],
				'flow_order' => $resultado['flow_order'],
			);
			break;

		case 'anulada':
			$payload = array(
				'tipo'    => 'error',
				'titulo'  => __( 'Donación anulada', 'eleam-theme' ),
				'mensaje' => __( 'El proceso de pago fue cancelado y no se realizó ningún cobro. Puedes intentarlo nuevamente cuando quieras.', 'eleam-theme' ),
			);
			break;

		default:
			$payload = array(
				'tipo'    => 'error',
				'titulo'  => __( 'No se pudo completar el pago', 'eleam-theme' ),
				'mensaje' => __( 'La transacción fue rechazada por el medio de pago. Puedes intentarlo nuevamente con otro método o tarjeta.', 'eleam-theme' ),
			);
			break;
	}

	wp_safe_redirect( eleam_construir_url_con_resultado( $url_destino, $payload ), 303 );
	exit;
}