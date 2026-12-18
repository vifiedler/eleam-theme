<?php
/**
 * Pantalla de diagnóstico de conexión con la API de Flow.
 * Ubicación en WP-Admin: Herramientas → Conexión Flow (ELEAM).
 *
 * @package eleam-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra la subpágina en Herramientas (solo administradores).
 */
function eleam_registrar_pagina_diagnostico_flow() {
	add_management_page(
		__( 'Conexión Flow (ELEAM)', 'eleam-theme' ),
		__( 'Conexión Flow', 'eleam-theme' ),
		'manage_options',
		'eleam-flow-diagnostico',
		'eleam_renderizar_pagina_diagnostico_flow'
	);
}
add_action( 'admin_menu', 'eleam_registrar_pagina_diagnostico_flow' );

/**
 * Renderiza el estado de configuración y permite lanzar una prueba de lectura contra Flow.
 */
function eleam_renderizar_pagina_diagnostico_flow() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'eleam-theme' ) );
	}

	$cliente   = new Eleam_Flow_Client();
	$resultado = null;

	if (
		isset( $_POST['eleam_probar_flow_submit'] ) &&
		isset( $_POST['eleam_probar_flow_nonce'] ) &&
		wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eleam_probar_flow_nonce'] ) ), 'eleam_probar_flow' )
	) {
		$resultado = $cliente->probar_conexion();
	}

	$api_key_definida    = defined( 'ELEAM_FLOW_API_KEY' ) && '' !== trim( (string) ELEAM_FLOW_API_KEY );
	$secret_key_definida = defined( 'ELEAM_FLOW_SECRET_KEY' ) && '' !== trim( (string) ELEAM_FLOW_SECRET_KEY );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Conexión API de Flow — ELEAM San Francisco', 'eleam-theme' ); ?></h1>

		<table class="widefat striped" style="max-width: 720px; margin-top: 16px;">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Entorno activo', 'eleam-theme' ); ?></th>
					<td><code><?php echo esc_html( $cliente->obtener_entorno() ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'URL base de API', 'eleam-theme' ); ?></th>
					<td><code><?php echo esc_html( $cliente->obtener_url_base() ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><code>ELEAM_FLOW_API_KEY</code></th>
					<td><?php echo $api_key_definida ? esc_html__( 'Definida', 'eleam-theme' ) : '<strong>' . esc_html__( 'No definida', 'eleam-theme' ) . '</strong>'; ?></td>
				</tr>
				<tr>
					<th scope="row"><code>ELEAM_FLOW_SECRET_KEY</code></th>
					<td><?php echo $secret_key_definida ? esc_html__( 'Definida (oculta)', 'eleam-theme' ) : '<strong>' . esc_html__( 'No definida', 'eleam-theme' ) . '</strong>'; ?></td>
				</tr>
			</tbody>
		</table>

		<form method="post" style="margin-top: 20px;">
			<?php wp_nonce_field( 'eleam_probar_flow', 'eleam_probar_flow_nonce' ); ?>
			<?php submit_button( __( 'Probar conexión con Flow (GET /plans/list)', 'eleam-theme' ), 'primary', 'eleam_probar_flow_submit', false ); ?>
		</form>

		<?php if ( is_wp_error( $resultado ) ) : ?>
			<div class="notice notice-error" style="margin-top: 20px; max-width: 720px;">
				<p><strong><?php esc_html_e( 'Error de conexión:', 'eleam-theme' ); ?></strong> <?php echo esc_html( $resultado->get_error_message() ); ?></p>
				<?php $datos_error = $resultado->get_error_data(); ?>
				<?php if ( is_array( $datos_error ) && isset( $datos_error['raw_body'] ) ) : ?>
					<p>
						<?php
						echo esc_html(
							sprintf(
								'HTTP %d · URL final: %s (%d redirecciones) · Content-Type: %s · %d bytes · primeros bytes (hex): %s',
								isset( $datos_error['http_status'] ) ? (int) $datos_error['http_status'] : 0,
								! empty( $datos_error['final_url'] ) ? $datos_error['final_url'] : 'desconocida',
								isset( $datos_error['redirects'] ) ? (int) $datos_error['redirects'] : 0,
								! empty( $datos_error['content_type'] ) ? $datos_error['content_type'] : 'sin content-type',
								strlen( $datos_error['raw_body'] ),
								bin2hex( substr( $datos_error['raw_body'], 0, 3 ) )
							)
						);
						?>
					</p>
					<pre style="white-space: pre-wrap; max-height: 260px; overflow: auto; background: #fff; border: 1px solid #ddd; padding: 8px;"><?php echo esc_html( '' !== $datos_error['raw_body'] ? substr( $datos_error['raw_body'], 0, 1500 ) : '(cuerpo vacío)' ); ?></pre>
				<?php endif; ?>
			</div>
		<?php elseif ( is_array( $resultado ) ) : ?>
			<div class="notice notice-success" style="margin-top: 20px; max-width: 720px;">
				<p>
					<strong><?php esc_html_e( 'Conexión exitosa con Flow.', 'eleam-theme' ); ?></strong>
					<?php
					$total_planes = isset( $resultado['total'] ) ? (int) $resultado['total'] : 0;
					echo esc_html(
						sprintf(
							/* translators: %d: total de planes existentes en la cuenta Flow */
							__( 'La firma HMAC-SHA256 fue validada correctamente. Planes actualmente en la cuenta: %d.', 'eleam-theme' ),
							$total_planes
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>
	</div>
	<?php
}