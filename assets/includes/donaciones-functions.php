<?php
/**
 * Lógica de donaciones con API de Flow (Donación única + Suscripción mensual por correo).
 *
 * Incluye:
 * - Custom Post Type privado 'eleam_donacion' con columnas, filtros, detalle, cancelación y exportación CSV.
 * - Protección anti-bots (honeypot + límite de envíos por IP).
 * - Notificación interna por correo (wp_mail) sin duplicados.
 * - Procesamiento seguro del formulario de /contribuye/ (una vez y mensual por correo).
 * - Creación/reutilización automática de planes mensuales en Flow (incluyendo "Otro monto").
 * - Endpoints REST:
 *   - eleam/v1/flow-webhook (confirmación pago único)
 *   - eleam/v1/flow-retorno (retorno pago único hacia modal)
 *   - eleam/v1/flow-suscripcion-webhook (notificación de cuotas mensuales pagadas)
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

/**
 * Límite anti-bots por defecto: máximo 5 envíos cada 10 minutos por IP.
 * Pueden sobreescribirse desde wp-config.php.
 */
if ( ! defined( 'ELEAM_DONACION_RATE_MAX' ) ) {
	define( 'ELEAM_DONACION_RATE_MAX', 5 );
}
if ( ! defined( 'ELEAM_DONACION_RATE_VENTANA' ) ) {
	define( 'ELEAM_DONACION_RATE_VENTANA', 10 * MINUTE_IN_SECONDS );
}

/*
 * =============================================================================
 * 1. CUSTOM POST TYPE PRIVADO: HISTORIAL, FILTROS Y EXPORTACIÓN CSV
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
		'title'            => __( 'Referencia', 'eleam-theme' ),
		'eleam_donante'    => __( 'Donante', 'eleam-theme' ),
		'eleam_monto'      => __( 'Monto', 'eleam-theme' ),
		'eleam_frecuencia' => __( 'Tipo', 'eleam-theme' ),
		'eleam_estado'     => __( 'Estado', 'eleam-theme' ),
		'eleam_flow_order' => __( 'ID Flow', 'eleam-theme' ),
		'date'             => __( 'Fecha', 'eleam-theme' ),
	);
}
add_filter( 'manage_eleam_donacion_posts_columns', 'eleam_columnas_cpt_donaciones' );

/**
 * Contenido de las columnas personalizadas en wp-admin.
 *
 * @param string $columna Nombre de la columna.
 * @param int    $post_id ID del registro.
 */
function eleam_renderizar_columnas_donaciones( $columna, $post_id ) {
	switch ( $columna ) {
		case 'eleam_donante':
			$nombre = get_post_meta( $post_id, '_eleam_donante_nombre', true );
			$correo = get_post_meta( $post_id, '_eleam_donante_correo', true );
			echo esc_html( $nombre ?: $correo );
			if ( $nombre && $correo ) {
				echo '<br><small>' . esc_html( $correo ) . '</small>';
			}
			break;

		case 'eleam_monto':
			$monto = (int) get_post_meta( $post_id, '_eleam_monto', true );
			echo esc_html( '$' . number_format( $monto, 0, ',', '.' ) . ' CLP' );
			break;

		case 'eleam_frecuencia':
			$frecuencia = (string) get_post_meta( $post_id, '_eleam_frecuencia', true );
			echo esc_html( eleam_etiqueta_frecuencia_donacion( $frecuencia ) );
			break;

		case 'eleam_estado':
			$estado = (string) get_post_meta( $post_id, '_eleam_estado', true );
			echo esc_html( eleam_etiqueta_estado_donacion( $estado ) );
			break;

		case 'eleam_flow_order':
			$flow_order = get_post_meta( $post_id, '_eleam_flow_order', true );
			$sub_id     = get_post_meta( $post_id, '_eleam_subscription_id', true );
			if ( $sub_id ) {
				echo '<code>' . esc_html( $sub_id ) . '</code>';
			} elseif ( $flow_order ) {
				echo '<code>' . esc_html( $flow_order ) . '</code>';
			} else {
				echo '—';
			}
			break;
	}
}
add_action( 'manage_eleam_donacion_posts_custom_column', 'eleam_renderizar_columnas_donaciones', 10, 2 );

/**
 * Mapa de tipos/frecuencias válidos.
 *
 * @return array
 */
function eleam_obtener_mapa_frecuencias_donacion() {
	return array(
		'una-vez'       => __( 'Una vez', 'eleam-theme' ),
		'mensual'       => __( 'Suscripción mensual (correo)', 'eleam-theme' ),
		'mensual_cuota' => __( 'Cuota mensual pagada', 'eleam-theme' ),
	);
}

/**
 * Mapa de estados válidos.
 *
 * @return array
 */
function eleam_obtener_mapa_estados_donacion() {
	return array(
		'pagada'                => __( 'Pagada', 'eleam-theme' ),
		'suscripcion_activa'    => __( 'Suscripción activa (por correo)', 'eleam-theme' ),
		'suscripcion_cancelada' => __( 'Suscripción cancelada', 'eleam-theme' ),
		'pendiente'             => __( 'Pendiente de pago', 'eleam-theme' ),
		'rechazada'             => __( 'Rechazada', 'eleam-theme' ),
		'anulada'               => __( 'Anulada', 'eleam-theme' ),
		'error_inicio'          => __( 'Error al iniciar', 'eleam-theme' ),
	);
}

/**
 * Agrega desplegables de filtro por Tipo y Estado en el listado de Donaciones.
 *
 * @param string $post_type Tipo de contenido actual.
 */
function eleam_filtros_listado_donaciones( $post_type ) {
	if ( 'eleam_donacion' !== $post_type ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filtros de lectura estándar de wp-admin.
	$frecuencia_actual = isset( $_GET['eleam_frecuencia'] ) ? sanitize_key( wp_unslash( $_GET['eleam_frecuencia'] ) ) : '';
	$estado_actual     = isset( $_GET['eleam_estado'] ) ? sanitize_key( wp_unslash( $_GET['eleam_estado'] ) ) : '';
	// phpcs:enable

	echo '<label class="screen-reader-text" for="filtro-eleam-frecuencia">' . esc_html__( 'Filtrar por tipo', 'eleam-theme' ) . '</label>';
	echo '<select name="eleam_frecuencia" id="filtro-eleam-frecuencia">';
	echo '<option value="">' . esc_html__( 'Todos los tipos', 'eleam-theme' ) . '</option>';
	foreach ( eleam_obtener_mapa_frecuencias_donacion() as $clave => $etiqueta ) {
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $clave ),
			selected( $frecuencia_actual, $clave, false ),
			esc_html( $etiqueta )
		);
	}
	echo '</select>';

	echo '<label class="screen-reader-text" for="filtro-eleam-estado">' . esc_html__( 'Filtrar por estado', 'eleam-theme' ) . '</label>';
	echo '<select name="eleam_estado" id="filtro-eleam-estado">';
	echo '<option value="">' . esc_html__( 'Todos los estados', 'eleam-theme' ) . '</option>';
	foreach ( eleam_obtener_mapa_estados_donacion() as $clave => $etiqueta ) {
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $clave ),
			selected( $estado_actual, $clave, false ),
			esc_html( $etiqueta )
		);
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'eleam_filtros_listado_donaciones' );

/**
 * Aplica los filtros de Tipo y Estado a la consulta principal del listado en wp-admin.
 *
 * @param WP_Query $query Consulta actual.
 */
function eleam_aplicar_filtros_listado_donaciones( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'eleam_donacion' !== $query->get( 'post_type' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filtros de lectura estándar de wp-admin.
	$frecuencia = isset( $_GET['eleam_frecuencia'] ) ? sanitize_key( wp_unslash( $_GET['eleam_frecuencia'] ) ) : '';
	$estado     = isset( $_GET['eleam_estado'] ) ? sanitize_key( wp_unslash( $_GET['eleam_estado'] ) ) : '';
	// phpcs:enable

	$meta_query = (array) $query->get( 'meta_query' );

	if ( '' !== $frecuencia && array_key_exists( $frecuencia, eleam_obtener_mapa_frecuencias_donacion() ) ) {
		$meta_query[] = array(
			'key'   => '_eleam_frecuencia',
			'value' => $frecuencia,
		);
	}

	if ( '' !== $estado && array_key_exists( $estado, eleam_obtener_mapa_estados_donacion() ) ) {
		$meta_query[] = array(
			'key'   => '_eleam_estado',
			'value' => $estado,
		);
	}

	if ( ! empty( $meta_query ) ) {
		$query->set( 'meta_query', $meta_query );
	}
}
add_action( 'pre_get_posts', 'eleam_aplicar_filtros_listado_donaciones' );

/**
 * Agrega el botón "Exportar a CSV" encima de la tabla de Donaciones (respeta filtros activos).
 *
 * @param string $which Posición ('top' o 'bottom').
 */
function eleam_boton_exportar_csv_donaciones( $which ) {
	if ( 'top' !== $which || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$pantalla = get_current_screen();
	if ( ! $pantalla || 'eleam_donacion' !== $pantalla->post_type ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Propaga filtros visibles hacia el enlace con nonce.
	$args = array(
		'action' => 'eleam_exportar_donaciones_csv',
	);
	if ( ! empty( $_GET['eleam_frecuencia'] ) ) {
		$args['eleam_frecuencia'] = sanitize_key( wp_unslash( $_GET['eleam_frecuencia'] ) );
	}
	if ( ! empty( $_GET['eleam_estado'] ) ) {
		$args['eleam_estado'] = sanitize_key( wp_unslash( $_GET['eleam_estado'] ) );
	}
	if ( ! empty( $_GET['m'] ) ) {
		$args['m'] = absint( wp_unslash( $_GET['m'] ) );
	}
	if ( ! empty( $_GET['s'] ) ) {
		$args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
	}
	// phpcs:enable

	$url_exportar = wp_nonce_url(
		add_query_arg( $args, admin_url( 'admin-post.php' ) ),
		'eleam_exportar_donaciones_csv'
	);

	echo '<div class="alignleft actions">';
	echo '<a href="' . esc_url( $url_exportar ) . '" class="button button-secondary">';
	echo esc_html__( 'Exportar a CSV', 'eleam-theme' );
	echo '</a>';
	echo '</div>';
}
add_action( 'manage_posts_extra_tablenav', 'eleam_boton_exportar_csv_donaciones' );

/**
 * Sanitiza una celda CSV para evitar inyección de fórmulas en Excel/Calc.
 *
 * @param mixed $valor Contenido de la celda.
 * @return string
 */
function eleam_sanitizar_celda_csv( $valor ) {
	$texto = trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $valor ) );
	if ( '' !== $texto && preg_match( '/^[\=\+\-\@]/', $texto ) ) {
		$texto = "'" . $texto;
	}
	return $texto;
}

/**
 * Genera y descarga el archivo CSV con las donaciones (respetando filtros activos).
 */
function eleam_exportar_donaciones_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permisos para exportar donaciones.', 'eleam-theme' ) );
	}

	check_admin_referer( 'eleam_exportar_donaciones_csv' );

	$frecuencia = isset( $_GET['eleam_frecuencia'] ) ? sanitize_key( wp_unslash( $_GET['eleam_frecuencia'] ) ) : '';
	$estado     = isset( $_GET['eleam_estado'] ) ? sanitize_key( wp_unslash( $_GET['eleam_estado'] ) ) : '';
	$mes        = isset( $_GET['m'] ) ? absint( wp_unslash( $_GET['m'] ) ) : 0;
	$busqueda   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

	$query_args = array(
		'post_type'      => 'eleam_donacion',
		'post_status'    => array( 'publish', 'private', 'draft' ),
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
	);

	$meta_query = array();
	if ( '' !== $frecuencia && array_key_exists( $frecuencia, eleam_obtener_mapa_frecuencias_donacion() ) ) {
		$meta_query[] = array(
			'key'   => '_eleam_frecuencia',
			'value' => $frecuencia,
		);
	}
	if ( '' !== $estado && array_key_exists( $estado, eleam_obtener_mapa_estados_donacion() ) ) {
		$meta_query[] = array(
			'key'   => '_eleam_estado',
			'value' => $estado,
		);
	}
	if ( ! empty( $meta_query ) ) {
		$query_args['meta_query'] = $meta_query;
	}
	if ( $mes > 0 ) {
		$query_args['m'] = $mes;
	}
	if ( '' !== $busqueda ) {
		$query_args['s'] = $busqueda;
	}

	$ids = get_posts( $query_args );

	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	$nombre_archivo = 'donaciones-eleam-' . wp_date( 'Y-m-d-Hi' ) . '.csv';

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $nombre_archivo . '"' );

	$salida = fopen( 'php://output', 'w' );
	if ( false === $salida ) {
		exit;
	}

	// BOM UTF-8 para que Excel abra tildes y caracteres en español correctamente.
	fwrite( $salida, "\xEF\xBB\xBF" );

	// Separador punto y coma (estándar en Excel configurado en español / Chile).
	$delimitador = ';';

	fputcsv(
		$salida,
		array(
			'Fecha registro',
			'Referencia interna',
			'Tipo',
			'Estado',
			'Monto (CLP)',
			'Nombre donante',
			'Correo donante',
			'Teléfono',
			'N° Orden Flow',
			'ID Suscripción Flow',
			'ID Plan Flow',
			'Medio de pago',
			'Fecha de pago',
			'Entorno',
		),
		$delimitador,
		'"',
		''
	);

	foreach ( $ids as $post_id ) {
		$fila = array(
			get_the_date( 'Y-m-d H:i:s', $post_id ),
			get_post_meta( $post_id, '_eleam_commerce_order', true ) ?: get_the_title( $post_id ),
			eleam_etiqueta_frecuencia_donacion( (string) get_post_meta( $post_id, '_eleam_frecuencia', true ) ),
			eleam_etiqueta_estado_donacion( (string) get_post_meta( $post_id, '_eleam_estado', true ) ),
			(int) get_post_meta( $post_id, '_eleam_monto', true ),
			get_post_meta( $post_id, '_eleam_donante_nombre', true ),
			get_post_meta( $post_id, '_eleam_donante_correo', true ),
			get_post_meta( $post_id, '_eleam_donante_telefono', true ),
			get_post_meta( $post_id, '_eleam_flow_order', true ),
			get_post_meta( $post_id, '_eleam_subscription_id', true ),
			get_post_meta( $post_id, '_eleam_plan_id', true ),
			get_post_meta( $post_id, '_eleam_medio_pago', true ),
			get_post_meta( $post_id, '_eleam_fecha_pago', true ),
			get_post_meta( $post_id, '_eleam_entorno', true ),
		);

		fputcsv( $salida, array_map( 'eleam_sanitizar_celda_csv', $fila ), $delimitador, '"', '' );
	}

	fclose( $salida );
	exit;
}
add_action( 'admin_post_eleam_exportar_donaciones_csv', 'eleam_exportar_donaciones_csv' );

/**
 * Registra el metabox de solo lectura con el detalle y acciones en wp-admin.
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
 * Renderiza los metadatos de la donación o suscripción en wp-admin.
 *
 * @param WP_Post $post Registro actual.
 */
function eleam_renderizar_metabox_donacion( $post ) {
	$frecuencia    = (string) get_post_meta( $post->ID, '_eleam_frecuencia', true );
	$estado        = (string) get_post_meta( $post->ID, '_eleam_estado', true );
	$sub_id        = (string) get_post_meta( $post->ID, '_eleam_subscription_id', true );
	$aviso_enviado = (string) get_post_meta( $post->ID, '_eleam_aviso_enviado', true );
	$aviso_error   = (string) get_post_meta( $post->ID, '_eleam_aviso_error', true );

	$campos = array(
		__( 'Nombre completo', 'eleam-theme' )    => get_post_meta( $post->ID, '_eleam_donante_nombre', true ) ?: '—',
		__( 'Correo', 'eleam-theme' )             => get_post_meta( $post->ID, '_eleam_donante_correo', true ) ?: '—',
		__( 'Teléfono', 'eleam-theme' )           => get_post_meta( $post->ID, '_eleam_donante_telefono', true ) ?: '—',
		__( 'Monto (CLP)', 'eleam-theme' )        => '$' . number_format( (int) get_post_meta( $post->ID, '_eleam_monto', true ), 0, ',', '.' ),
		__( 'Tipo de aporte', 'eleam-theme' )     => eleam_etiqueta_frecuencia_donacion( $frecuencia ),
		__( 'Estado', 'eleam-theme' )             => eleam_etiqueta_estado_donacion( $estado ),
		__( 'Referencia interna', 'eleam-theme' ) => get_post_meta( $post->ID, '_eleam_commerce_order', true ) ?: '—',
	);

	if ( 'mensual' === $frecuencia ) {
		$campos[ __( 'ID Suscripción Flow', 'eleam-theme' ) ]    = $sub_id ?: '—';
		$campos[ __( 'ID Plan Flow', 'eleam-theme' ) ]           = get_post_meta( $post->ID, '_eleam_plan_id', true ) ?: '—';
		$campos[ __( 'ID Cliente Flow', 'eleam-theme' ) ]        = get_post_meta( $post->ID, '_eleam_customer_id', true ) ?: '—';
		$campos[ __( 'Próximo cobro', 'eleam-theme' ) ]          = get_post_meta( $post->ID, '_eleam_proximo_cobro', true ) ?: '—';
		$campos[ __( 'Último pago confirmado', 'eleam-theme' ) ] = get_post_meta( $post->ID, '_eleam_fecha_pago', true ) ?: '—';
	} else {
		$campos[ __( 'N° Orden Flow', 'eleam-theme' ) ] = get_post_meta( $post->ID, '_eleam_flow_order', true ) ?: '—';
		$campos[ __( 'Medio de pago', 'eleam-theme' ) ] = get_post_meta( $post->ID, '_eleam_medio_pago', true ) ?: '—';
		$campos[ __( 'Fecha de pago', 'eleam-theme' ) ] = get_post_meta( $post->ID, '_eleam_fecha_pago', true ) ?: '—';
	}

	if ( '' !== $aviso_enviado ) {
		$texto_aviso = sprintf( __( 'Enviado (%s)', 'eleam-theme' ), $aviso_enviado );
	} elseif ( '' !== $aviso_error ) {
		$texto_aviso = sprintf( __( 'Error al enviar (%s) — revisa configuración SMTP de WordPress', 'eleam-theme' ), $aviso_error );
	} else {
		$texto_aviso = __( 'No enviado', 'eleam-theme' );
	}

	$campos[ __( 'Aviso interno por correo', 'eleam-theme' ) ] = $texto_aviso;
	$campos[ __( 'Entorno', 'eleam-theme' ) ]                  = get_post_meta( $post->ID, '_eleam_entorno', true ) ?: '—';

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

	// Botón de cancelación directa en Flow para suscripciones activas.
	if ( 'mensual' === $frecuencia && 'suscripcion_activa' === $estado && '' !== $sub_id && current_user_can( 'manage_options' ) ) {
		$url_cancelar = wp_nonce_url(
			admin_url( 'admin-post.php?action=eleam_cancelar_suscripcion&donacion_id=' . $post->ID ),
			'eleam_cancelar_suscripcion_' . $post->ID
		);
		echo '<hr>';
		echo '<p>';
		echo '<a href="' . esc_url( $url_cancelar ) . '" class="button button-secondary" onclick="return confirm(\'' . esc_js( __( '¿Cancelar esta suscripción en Flow? El donante dejará de recibir los correos mensuales de cobro.', 'eleam-theme' ) ) . '\');">';
		echo esc_html__( 'Cancelar suscripción en Flow', 'eleam-theme' );
		echo '</a>';
		echo '</p>';
	}
}

/**
 * Procesa la cancelación de una suscripción desde wp-admin.
 */
function eleam_admin_cancelar_suscripcion() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'eleam-theme' ) );
	}

	$donacion_id = isset( $_GET['donacion_id'] ) ? absint( $_GET['donacion_id'] ) : 0;
	if ( ! $donacion_id || 'eleam_donacion' !== get_post_type( $donacion_id ) ) {
		wp_die( esc_html__( 'Registro de donación no válido.', 'eleam-theme' ) );
	}

	check_admin_referer( 'eleam_cancelar_suscripcion_' . $donacion_id );

	$sub_id   = (string) get_post_meta( $donacion_id, '_eleam_subscription_id', true );
	$url_edit = get_edit_post_link( $donacion_id, 'raw' );

	if ( '' === $sub_id || ! class_exists( 'Eleam_Flow_Client' ) ) {
		wp_safe_redirect( add_query_arg( 'eleam_sub_msg', 'error', $url_edit ) );
		exit;
	}

	$cliente   = new Eleam_Flow_Client();
	$respuesta = $cliente->cancelar_suscripcion( $sub_id, 0 );

	if ( is_wp_error( $respuesta ) ) {
		update_post_meta( $donacion_id, '_eleam_error_detalle', $respuesta->get_error_message() );
		wp_safe_redirect( add_query_arg( 'eleam_sub_msg', 'error', $url_edit ) );
		exit;
	}

	update_post_meta( $donacion_id, '_eleam_estado', 'suscripcion_cancelada' );
	delete_post_meta( $donacion_id, '_eleam_error_detalle' );

	wp_safe_redirect( add_query_arg( 'eleam_sub_msg', 'cancelada', $url_edit ) );
	exit;
}
add_action( 'admin_post_eleam_cancelar_suscripcion', 'eleam_admin_cancelar_suscripcion' );

/**
 * Muestra aviso de resultado tras cancelar una suscripción en wp-admin.
 */
function eleam_admin_notices_suscripcion() {
	if ( empty( $_GET['eleam_sub_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$msg = sanitize_key( wp_unslash( $_GET['eleam_sub_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'cancelada' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Suscripción cancelada correctamente en Flow.', 'eleam-theme' ) . '</p></div>';
	} elseif ( 'error' === $msg ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'No se pudo cancelar la suscripción en Flow. Revisa el campo "Último error".', 'eleam-theme' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'eleam_admin_notices_suscripcion' );

/**
 * Devuelve una etiqueta legible para cada tipo/frecuencia de registro.
 *
 * @param string $frecuencia Clave interna.
 * @return string
 */
function eleam_etiqueta_frecuencia_donacion( $frecuencia ) {
	$mapa = eleam_obtener_mapa_frecuencias_donacion();

	return isset( $mapa[ $frecuencia ] ) ? $mapa[ $frecuencia ] : __( 'Una vez', 'eleam-theme' );
}

/**
 * Devuelve una etiqueta legible para cada estado interno de donación.
 *
 * @param string $estado Clave de estado.
 * @return string
 */
function eleam_etiqueta_estado_donacion( $estado ) {
	$mapa = eleam_obtener_mapa_estados_donacion();

	return isset( $mapa[ $estado ] ) ? $mapa[ $estado ] : __( 'Desconocido', 'eleam-theme' );
}

/*
 * =============================================================================
 * 2. SEGURIDAD ANTI-BOTS Y NOTIFICACIÓN INTERNA POR CORREO
 * =============================================================================
 */

/**
 * Obtiene la IP del visitante para aplicar límite de envíos.
 *
 * @return string
 */
function eleam_obtener_ip_cliente() {
	$ip = '';

	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		$candidata = trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) );
		if ( filter_var( $candidata, FILTER_VALIDATE_IP ) ) {
			$ip = $candidata;
		}
	}

	if ( '' === $ip && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$candidata = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
		if ( filter_var( $candidata, FILTER_VALIDATE_IP ) ) {
			$ip = $candidata;
		}
	}

	return '' !== $ip ? $ip : 'desconocida';
}

/**
 * Verifica y registra un intento de envío del formulario contra el límite por IP.
 *
 * @return bool True si puede continuar; false si excedió el límite.
 */
function eleam_verificar_limite_envios_donacion() {
	$max_intentos = max( 1, (int) ELEAM_DONACION_RATE_MAX );
	$ventana      = max( 60, (int) ELEAM_DONACION_RATE_VENTANA );
	$clave        = 'eleam_don_rl_' . md5( eleam_obtener_ip_cliente() );
	$ahora        = time();
	$registro     = get_transient( $clave );

	if ( ! is_array( $registro ) || empty( $registro['expira'] ) || (int) $registro['expira'] <= $ahora ) {
		$registro = array(
			'intentos' => 0,
			'expira'   => $ahora + $ventana,
		);
	}

	if ( (int) $registro['intentos'] >= $max_intentos ) {
		return false;
	}

	$registro['intentos'] = (int) $registro['intentos'] + 1;
	$restante             = max( 1, (int) $registro['expira'] - $ahora );
	set_transient( $clave, $registro, $restante );

	return true;
}

/**
 * Devuelve la lista de correos internos que recibirán avisos de donaciones.
 * Usa la constante ELEAM_DONACION_EMAIL_AVISO (puede tener varios separados por coma)
 * o, en su defecto, el correo de administración configurado en WordPress.
 *
 * @return array
 */
function eleam_obtener_destinatarios_aviso_donacion() {
	$correos = array();

	if ( defined( 'ELEAM_DONACION_EMAIL_AVISO' ) && '' !== trim( (string) ELEAM_DONACION_EMAIL_AVISO ) ) {
		foreach ( explode( ',', (string) ELEAM_DONACION_EMAIL_AVISO ) as $item ) {
			$limpio = sanitize_email( trim( $item ) );
			if ( is_email( $limpio ) ) {
				$correos[] = $limpio;
			}
		}
	}

	if ( empty( $correos ) ) {
		$admin_email = sanitize_email( (string) get_option( 'admin_email' ) );
		if ( is_email( $admin_email ) ) {
			$correos[] = $admin_email;
		}
	}

	return apply_filters( 'eleam_donacion_emails_aviso', array_values( array_unique( $correos ) ) );
}

/**
 * Envía un aviso interno por correo al equipo del ELEAM de forma idempotente (nunca duplica).
 *
 * @param int    $donacion_id ID del registro eleam_donacion.
 * @param string $evento      'donacion_pagada', 'suscripcion_activa' o 'cuota_pagada'.
 * @return bool
 */
function eleam_enviar_aviso_interno_donacion( $donacion_id, $evento = 'donacion_pagada' ) {
	$donacion_id = absint( $donacion_id );
	if ( ! $donacion_id || 'eleam_donacion' !== get_post_type( $donacion_id ) ) {
		return false;
	}

	if ( get_post_meta( $donacion_id, '_eleam_aviso_enviado', true ) ) {
		return false;
	}

	// Bloqueo breve contra colisión simultánea entre webhook y retorno del navegador.
	$lock_key = 'eleam_lock_aviso_' . $donacion_id;
	if ( get_transient( $lock_key ) ) {
		return false;
	}
	set_transient( $lock_key, 1, 30 );

	if ( get_post_meta( $donacion_id, '_eleam_aviso_enviado', true ) ) {
		delete_transient( $lock_key );
		return false;
	}

	$destinatarios = eleam_obtener_destinatarios_aviso_donacion();
	if ( empty( $destinatarios ) ) {
		delete_transient( $lock_key );
		return false;
	}

	$nombre         = (string) get_post_meta( $donacion_id, '_eleam_donante_nombre', true );
	$correo         = (string) get_post_meta( $donacion_id, '_eleam_donante_correo', true );
	$telefono       = (string) get_post_meta( $donacion_id, '_eleam_donante_telefono', true );
	$monto          = (int) get_post_meta( $donacion_id, '_eleam_monto', true );
	$frecuencia     = (string) get_post_meta( $donacion_id, '_eleam_frecuencia', true );
	$commerce_order = (string) get_post_meta( $donacion_id, '_eleam_commerce_order', true );
	$flow_order     = (string) get_post_meta( $donacion_id, '_eleam_flow_order', true );
	$sub_id         = (string) get_post_meta( $donacion_id, '_eleam_subscription_id', true );
	$medio_pago     = (string) get_post_meta( $donacion_id, '_eleam_medio_pago', true );
	$fecha_pago     = (string) get_post_meta( $donacion_id, '_eleam_fecha_pago', true );
	$entorno        = (string) get_post_meta( $donacion_id, '_eleam_entorno', true );

	$monto_formateado = '$' . number_format( $monto, 0, ',', '.' ) . ' CLP';
	$prefijo_entorno  = 'production' === $entorno ? '' : '[PRUEBA SANDBOX] ';
	$nombre_sitio     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	switch ( $evento ) {
		case 'suscripcion_activa':
			$asunto = sprintf( '%s[%s] Nueva suscripción mensual (%s/mes)', $prefijo_entorno, $nombre_sitio, $monto_formateado );
			$intro  = __( 'Se activó una nueva suscripción de aporte mensual por correo (sin cargos automáticos):', 'eleam-theme' );
			break;

		case 'cuota_pagada':
			$asunto = sprintf( '%s[%s] Cuota mensual pagada (%s)', $prefijo_entorno, $nombre_sitio, $monto_formateado );
			$intro  = __( 'Se confirmó el pago de una cuota mensual a través de Flow:', 'eleam-theme' );
			break;

		default:
			$asunto = sprintf( '%s[%s] Nueva donación recibida (%s)', $prefijo_entorno, $nombre_sitio, $monto_formateado );
			$intro  = __( 'Se confirmó una nueva donación única a través de Flow:', 'eleam-theme' );
			break;
	}

	$lineas = array(
		$intro,
		'',
		sprintf( 'Tipo: %s', eleam_etiqueta_frecuencia_donacion( $frecuencia ) ),
		sprintf( 'Monto: %s', $monto_formateado ),
		sprintf( 'Donante: %s', '' !== $nombre ? $nombre : '—' ),
		sprintf( 'Correo: %s', '' !== $correo ? $correo : '—' ),
	);

	if ( '' !== $telefono ) {
		$lineas[] = sprintf( 'Teléfono: %s', $telefono );
	}
	if ( '' !== $commerce_order ) {
		$lineas[] = sprintf( 'Referencia interna: %s', $commerce_order );
	}
	if ( '' !== $flow_order ) {
		$lineas[] = sprintf( 'N° Orden Flow: %s', $flow_order );
	}
	if ( '' !== $sub_id ) {
		$lineas[] = sprintf( 'ID Suscripción Flow: %s', $sub_id );
	}
	if ( '' !== $medio_pago ) {
		$lineas[] = sprintf( 'Medio de pago: %s', $medio_pago );
	}
	if ( '' !== $fecha_pago ) {
		$lineas[] = sprintf( 'Fecha de pago: %s', $fecha_pago );
	}

	$lineas[] = sprintf( 'Entorno: %s', '' !== $entorno ? $entorno : '—' );
	$lineas[] = '';
	$lineas[] = 'Ver detalle en WordPress:';
	$lineas[] = admin_url( 'post.php?post=' . $donacion_id . '&action=edit' );

	$enviado = wp_mail( $destinatarios, $asunto, implode( "\n", $lineas ) );

	if ( $enviado ) {
		update_post_meta( $donacion_id, '_eleam_aviso_enviado', current_time( 'mysql' ) );
		delete_post_meta( $donacion_id, '_eleam_aviso_error' );
	} else {
		update_post_meta( $donacion_id, '_eleam_aviso_error', current_time( 'mysql' ) );
	}

	delete_transient( $lock_key );

	return (bool) $enviado;
}

/*
 * =============================================================================
 * 3. UTILIDADES DE RESULTADO PARA EL MODAL EN /CONTRIBUYE/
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

/**
 * Valida que una URL externa pertenezca exclusivamente a Flow.
 *
 * @param string $url URL a verificar.
 * @return bool
 */
function eleam_es_url_flow_valida( $url ) {
	$host = wp_parse_url( (string) $url, PHP_URL_HOST );

	return in_array( $host, array( 'sandbox.flow.cl', 'www.flow.cl' ), true );
}

/*
 * =============================================================================
 * 4. UTILIDADES DE SUSCRIPCIONES EN FLOW (PLANES Y CLIENTES)
 * =============================================================================
 */

/**
 * Obtiene o crea en Flow un plan mensual activo para el monto exacto indicado.
 *
 * @param Eleam_Flow_Client $cliente Instancia del cliente Flow.
 * @param int               $monto   Monto en CLP.
 * @return string|WP_Error  ID del plan listo para usar o WP_Error.
 */
function eleam_obtener_o_crear_plan_mensual_flow( Eleam_Flow_Client $cliente, $monto ) {
	$monto   = absint( $monto );
	$plan_id = 'eleam-mensual-' . $monto;

	$plan_existente = $cliente->obtener_plan( $plan_id );
	if ( ! is_wp_error( $plan_existente ) ) {
		$estado_plan = isset( $plan_existente['status'] ) ? (int) $plan_existente['status'] : 0;
		$monto_plan  = isset( $plan_existente['amount'] ) ? (int) $plan_existente['amount'] : 0;

		if ( 1 === $estado_plan && $monto_plan === $monto ) {
			return $plan_id;
		}

		$plan_id = 'eleam-mensual-' . $monto . '-' . time();
	}

	$creado = $cliente->crear_plan(
		array(
			'planId'         => $plan_id,
			'name'           => sprintf(
				'Aporte mensual $%s - ELEAM San Francisco',
				number_format( $monto, 0, ',', '.' )
			),
			'currency'       => 'CLP',
			'amount'         => $monto,
			'interval'       => 3, // 3 = Mensual en Flow.
			'interval_count' => 1,
			'days_until_due' => 5,
			'urlCallback'    => rest_url( 'eleam/v1/flow-suscripcion-webhook' ),
		)
	);

	if ( is_wp_error( $creado ) ) {
		return $creado;
	}

	return ! empty( $creado['planId'] ) ? sanitize_text_field( (string) $creado['planId'] ) : $plan_id;
}

/**
 * Busca un cliente activo en Flow por correo electrónico o crea uno nuevo.
 *
 * @param Eleam_Flow_Client $cliente     Instancia del cliente Flow.
 * @param string            $nombre      Nombre completo del donante.
 * @param string            $correo      Correo electrónico del donante.
 * @param int               $donacion_id ID del registro interno en WordPress.
 * @return string|WP_Error  customerId de Flow o WP_Error.
 */
function eleam_obtener_o_crear_cliente_flow( Eleam_Flow_Client $cliente, $nombre, $correo, $donacion_id ) {
	$correo_normalizado = strtolower( trim( $correo ) );

	$listado = $cliente->listar_clientes(
		array(
			'filter' => $correo_normalizado,
			'status' => 1,
			'limit'  => 20,
		)
	);

	if ( ! is_wp_error( $listado ) && ! empty( $listado['data'] ) && is_array( $listado['data'] ) ) {
		foreach ( $listado['data'] as $item ) {
			$email_item = isset( $item['email'] ) ? strtolower( trim( (string) $item['email'] ) ) : '';
			if ( $email_item === $correo_normalizado && ! empty( $item['customerId'] ) ) {
				return sanitize_text_field( (string) $item['customerId'] );
			}
		}
	}

	$creado = $cliente->crear_cliente(
		array(
			'name'       => $nombre,
			'email'      => $correo_normalizado,
			'externalId' => 'eleam-don-' . absint( $donacion_id ),
		)
	);

	if ( is_wp_error( $creado ) ) {
		return $creado;
	}

	if ( empty( $creado['customerId'] ) ) {
		return new WP_Error( 'eleam_flow_sin_customer_id', __( 'Flow no devolvió el identificador del cliente.', 'eleam-theme' ) );
	}

	return sanitize_text_field( (string) $creado['customerId'] );
}

/*
 * =============================================================================
 * 5. PROCESAMIENTO DEL FORMULARIO DE DONACIÓN (ÚNICA Y MENSUAL)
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

	// 2. Protección anti-bots: campo honeypot invisible para humanos.
	$honeypot = isset( $_POST['eleam_sitio_web'] ) ? trim( (string) wp_unslash( $_POST['eleam_sitio_web'] ) ) : '';
	if ( '' !== $honeypot ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'No pudimos procesar tu solicitud', 'eleam-theme' ),
					'mensaje' => __( 'Por favor recarga la página e intenta enviar tu aporte nuevamente.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	// 3. Protección anti-bots: límite de envíos por IP.
	if ( ! eleam_verificar_limite_envios_donacion() ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Demasiados intentos seguidos', 'eleam-theme' ),
					'mensaje' => __( 'Por seguridad, espera unos minutos antes de volver a enviar el formulario.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	// 4. Sanitizar y validar entradas.
	$frecuencia_cruda = isset( $_POST['frecuencia'] ) ? sanitize_key( wp_unslash( $_POST['frecuencia'] ) ) : 'una-vez';
	$frecuencia       = in_array( $frecuencia_cruda, array( 'una-vez', 'mensual' ), true ) ? $frecuencia_cruda : 'una-vez';
	$monto_seleccion  = isset( $_POST['monto'] ) ? sanitize_text_field( wp_unslash( $_POST['monto'] ) ) : '';
	$otro_monto       = isset( $_POST['otro_monto'] ) ? absint( wp_unslash( $_POST['otro_monto'] ) ) : 0;
	$nombre           = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$correo           = isset( $_POST['correo'] ) ? sanitize_email( wp_unslash( $_POST['correo'] ) ) : '';
	$telefono         = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
	$privacidad       = ! empty( $_POST['privacidad'] );

	$monto = 'otro' === $monto_seleccion ? $otro_monto : absint( $monto_seleccion );

	if ( ! $privacidad ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Falta aceptar la política de privacidad', 'eleam-theme' ),
					'mensaje' => __( 'Debes aceptar la política de privacidad antes de continuar.', 'eleam-theme' ),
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

	// 5. Verificar cliente Flow.
	if ( ! class_exists( 'Eleam_Flow_Client' ) ) {
		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'    => 'error',
					'titulo'  => __( 'Pasarela no disponible', 'eleam-theme' ),
					'mensaje' => __( 'En este momento no es posible procesar tu aporte. Intenta nuevamente más tarde.', 'eleam-theme' ),
				)
			),
			303
		);
		exit;
	}

	$cliente = new Eleam_Flow_Client();

	// 6. Crear registro inicial en WordPress.
	$donacion_id = wp_insert_post(
		array(
			'post_type'   => 'eleam_donacion',
			'post_status' => 'publish',
			'post_title'  => sprintf( 'Aporte de %s ($%s)', $nombre, number_format( $monto, 0, ',', '.' ) ),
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

	$prefijo_orden  = 'mensual' === $frecuencia ? 'ELEAM-SUB-' : 'ELEAM-';
	$commerce_order = $prefijo_orden . $donacion_id . '-' . time();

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

	// 7A. Flujo de SUSCRIPCIÓN MENSUAL POR CORREO (sin enrolamiento de tarjeta).
	if ( 'mensual' === $frecuencia ) {
		$plan_id = eleam_obtener_o_crear_plan_mensual_flow( $cliente, $monto );
		if ( is_wp_error( $plan_id ) ) {
			update_post_meta( $donacion_id, '_eleam_estado', 'error_inicio' );
			update_post_meta( $donacion_id, '_eleam_error_detalle', $plan_id->get_error_message() );

			wp_safe_redirect(
				eleam_construir_url_con_resultado(
					$url_origen,
					array(
						'tipo'    => 'error',
						'titulo'  => __( 'No pudimos activar tu aporte mensual', 'eleam-theme' ),
						'mensaje' => __( 'Ocurrió un problema al preparar el plan en Flow. Por favor intenta nuevamente en unos minutos.', 'eleam-theme' ),
					)
				),
				303
			);
			exit;
		}

		update_post_meta( $donacion_id, '_eleam_plan_id', $plan_id );

		$customer_id = eleam_obtener_o_crear_cliente_flow( $cliente, $nombre, $correo, $donacion_id );
		if ( is_wp_error( $customer_id ) ) {
			update_post_meta( $donacion_id, '_eleam_estado', 'error_inicio' );
			update_post_meta( $donacion_id, '_eleam_error_detalle', $customer_id->get_error_message() );

			wp_safe_redirect(
				eleam_construir_url_con_resultado(
					$url_origen,
					array(
						'tipo'    => 'error',
						'titulo'  => __( 'No pudimos registrar tus datos en Flow', 'eleam-theme' ),
						'mensaje' => __( 'Hubo un problema al crear tu perfil de donante. Por favor intenta nuevamente.', 'eleam-theme' ),
					)
				),
				303
			);
			exit;
		}

		update_post_meta( $donacion_id, '_eleam_customer_id', $customer_id );

		$suscripcion = $cliente->crear_suscripcion(
			array(
				'planId'     => $plan_id,
				'customerId' => $customer_id,
			)
		);

		if ( is_wp_error( $suscripcion ) || empty( $suscripcion['subscriptionId'] ) ) {
			$detalle_error = is_wp_error( $suscripcion ) ? $suscripcion->get_error_message() : __( 'Flow no devolvió el ID de suscripción.', 'eleam-theme' );
			update_post_meta( $donacion_id, '_eleam_estado', 'error_inicio' );
			update_post_meta( $donacion_id, '_eleam_error_detalle', $detalle_error );

			wp_safe_redirect(
				eleam_construir_url_con_resultado(
					$url_origen,
					array(
						'tipo'    => 'error',
						'titulo'  => __( 'No fue posible crear tu suscripción', 'eleam-theme' ),
						'mensaje' => __( 'Flow no pudo activar la suscripción mensual en este instante. Intenta nuevamente más tarde.', 'eleam-theme' ),
					)
				),
				303
			);
			exit;
		}

		$subscription_id = sanitize_text_field( (string) $suscripcion['subscriptionId'] );
		update_post_meta( $donacion_id, '_eleam_subscription_id', $subscription_id );
		update_post_meta( $donacion_id, '_eleam_estado', 'suscripcion_activa' );

		if ( ! empty( $suscripcion['next_invoice_date'] ) ) {
			update_post_meta( $donacion_id, '_eleam_proximo_cobro', sanitize_text_field( (string) $suscripcion['next_invoice_date'] ) );
		}

		eleam_enviar_aviso_interno_donacion( $donacion_id, 'suscripcion_activa' );

		$payment_link = '';
		if (
			! empty( $suscripcion['invoices'][0]['paymentLink'] ) &&
			eleam_es_url_flow_valida( $suscripcion['invoices'][0]['paymentLink'] )
		) {
			$payment_link = esc_url_raw( (string) $suscripcion['invoices'][0]['paymentLink'] );
		}

		wp_safe_redirect(
			eleam_construir_url_con_resultado(
				$url_origen,
				array(
					'tipo'            => 'exito',
					'modalidad'       => 'mensual',
					'titulo'          => __( '¡Tu aporte mensual quedó activado!', 'eleam-theme' ),
					'mensaje'         => sprintf(
						/* translators: %s: correo electrónico del donante */
						__( 'No se realiza ningún cargo automático. Hemos enviado el enlace de pago de tu primer aporte a %s y recibirás un correo de Flow cada mes para pagar cuando tú decidas.', 'eleam-theme' ),
						$correo
					),
					'nombre'          => $nombre,
					'monto'           => $monto,
					'subscription_id' => $subscription_id,
					'payment_link'    => $payment_link,
				)
			),
			303
		);
		exit;
	}

	// 7B. Flujo de DONACIÓN ÚNICA (POST /payment/create).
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

	if ( ! eleam_es_url_flow_valida( $respuesta['url'] ) ) {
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
 * 6. ENDPOINTS REST: WEBHOOKS Y RETORNO DE FLOW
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

	register_rest_route(
		'eleam/v1',
		'/flow-suscripcion-webhook',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'eleam_flow_suscripcion_webhook_callback',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'eleam_registrar_endpoints_flow' );

/**
 * Consulta el estado real en Flow por token y sincroniza el registro de pago único en WordPress.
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

		$nombre       = (string) get_post_meta( $donacion_id, '_eleam_donante_nombre', true );
		$url_guardada = (string) get_post_meta( $donacion_id, '_eleam_url_origen', true );
		if ( '' !== $url_guardada ) {
			$url_origen = $url_guardada;
		}
		if ( ! $monto_flow ) {
			$monto_flow = (int) get_post_meta( $donacion_id, '_eleam_monto', true );
		}

		if ( 'pagada' === $estado ) {
			eleam_enviar_aviso_interno_donacion( $donacion_id, 'donacion_pagada' );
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
 * Callback del webhook server-to-server de Flow para pagos únicos.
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
 * Callback del webhook de planes de suscripción (urlCallback).
 * Registra en wp-admin cada cuota mensual que el donante paga desde el correo de Flow.
 *
 * @param WP_REST_Request $request Petición entrante de Flow.
 * @return WP_REST_Response
 */
function eleam_flow_suscripcion_webhook_callback( WP_REST_Request $request ) {
	$token = sanitize_text_field( (string) $request->get_param( 'token' ) );

	if ( '' === $token ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'token_requerido' ), 400 );
	}

	$cliente = new Eleam_Flow_Client();
	$datos   = $cliente->obtener_estado_pago( $token );

	if ( is_wp_error( $datos ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 500 );
	}

	$status_codigo = isset( $datos['status'] ) ? (int) $datos['status'] : 0;
	if ( 2 !== $status_codigo ) {
		return new WP_REST_Response( array( 'ok' => true, 'estado' => 'no_pagada' ), 200 );
	}

	$flow_order     = isset( $datos['flowOrder'] ) ? sanitize_text_field( (string) $datos['flowOrder'] ) : '';
	$commerce_order = isset( $datos['commerceOrder'] ) ? sanitize_text_field( (string) $datos['commerceOrder'] ) : '';
	$monto          = isset( $datos['amount'] ) ? absint( $datos['amount'] ) : 0;
	$correo_pagador = isset( $datos['payer'] ) ? sanitize_email( (string) $datos['payer'] ) : '';
	$medio_pago     = ! empty( $datos['paymentData']['media'] ) ? sanitize_text_field( (string) $datos['paymentData']['media'] ) : '';
	$fecha_pago     = ! empty( $datos['paymentData']['date'] ) ? sanitize_text_field( (string) $datos['paymentData']['date'] ) : current_time( 'mysql' );

	// Evitar duplicar si Flow reenvía el mismo webhook para la misma cuota.
	if ( '' !== $flow_order ) {
		$ya_registrada = get_posts(
			array(
				'post_type'      => 'eleam_donacion',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_eleam_flow_order',
				'meta_value'     => $flow_order,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $ya_registrada ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'duplicado' => true ), 200 );
		}
	}

	// Vincular nombre y actualizar fecha de último pago en la suscripción madre.
	$nombre_donante = '';
	if ( '' !== $correo_pagador ) {
		$suscripciones = get_posts(
			array(
				'post_type'      => 'eleam_donacion',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'   => '_eleam_frecuencia',
						'value' => 'mensual',
					),
					array(
						'key'   => '_eleam_donante_correo',
						'value' => $correo_pagador,
					),
				),
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $suscripciones ) ) {
			$sub_post_id    = (int) $suscripciones[0];
			$nombre_donante = (string) get_post_meta( $sub_post_id, '_eleam_donante_nombre', true );
			update_post_meta( $sub_post_id, '_eleam_fecha_pago', $fecha_pago );
		}
	}

	$titulo_cuota = '' !== $flow_order ? 'ELEAM-CUOTA-' . $flow_order : 'ELEAM-CUOTA-' . time();
	$cuota_id     = wp_insert_post(
		array(
			'post_type'   => 'eleam_donacion',
			'post_status' => 'publish',
			'post_title'  => $titulo_cuota,
		),
		true
	);

	if ( ! is_wp_error( $cuota_id ) ) {
		update_post_meta( $cuota_id, '_eleam_donante_nombre', $nombre_donante );
		update_post_meta( $cuota_id, '_eleam_donante_correo', $correo_pagador );
		update_post_meta( $cuota_id, '_eleam_monto', $monto );
		update_post_meta( $cuota_id, '_eleam_frecuencia', 'mensual_cuota' );
		update_post_meta( $cuota_id, '_eleam_estado', 'pagada' );
		update_post_meta( $cuota_id, '_eleam_commerce_order', $commerce_order );
		update_post_meta( $cuota_id, '_eleam_flow_order', $flow_order );
		update_post_meta( $cuota_id, '_eleam_medio_pago', $medio_pago );
		update_post_meta( $cuota_id, '_eleam_fecha_pago', $fecha_pago );
		update_post_meta( $cuota_id, '_eleam_entorno', $cliente->obtener_entorno() );

		eleam_enviar_aviso_interno_donacion( $cuota_id, 'cuota_pagada' );
	}

	return new WP_REST_Response( array( 'ok' => true, 'estado' => 'pagada' ), 200 );
}

/**
 * Callback de retorno del donante desde Flow tras un pago único.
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
				'modalidad'  => 'una-vez',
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
				'modalidad'  => 'una-vez',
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