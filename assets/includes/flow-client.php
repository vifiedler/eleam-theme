<?php
/**
 * Cliente HTTP nativo para la API REST de Flow (Sandbox y Producción).
 *
 * Consume los endpoints de Flow mediante la API HTTP de WordPress
 * (wp_remote_get / wp_remote_post) con firma HMAC-SHA256.
 *
 * @package eleam-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eleam_Flow_Client {

	/**
	 * Clave pública de comercio en Flow.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Clave secreta para firmar peticiones HMAC-SHA256.
	 *
	 * @var string
	 */
	private $secret_key;

	/**
	 * Entorno activo ('sandbox' o 'production').
	 *
	 * @var string
	 */
	private $env;

	/**
	 * Constructor. Lee las credenciales desde constantes definidas en wp-config.php.
	 */
	public function __construct() {
		$this->api_key    = defined( 'ELEAM_FLOW_API_KEY' ) ? trim( (string) ELEAM_FLOW_API_KEY ) : '';
		$this->secret_key = defined( 'ELEAM_FLOW_SECRET_KEY' ) ? trim( (string) ELEAM_FLOW_SECRET_KEY ) : '';
		$env_definido     = defined( 'ELEAM_FLOW_ENV' ) ? strtolower( trim( (string) ELEAM_FLOW_ENV ) ) : 'sandbox';
		$this->env        = 'production' === $env_definido ? 'production' : 'sandbox';
	}

	/**
	 * Indica si las credenciales mínimas están configuradas.
	 *
	 * @return bool
	 */
	public function esta_configurado() {
		return '' !== $this->api_key && '' !== $this->secret_key;
	}

	/**
	 * Devuelve el entorno activo ('sandbox' o 'production').
	 *
	 * @return string
	 */
	public function obtener_entorno() {
		return $this->env;
	}

	/**
	 * Devuelve la URL base de la API de Flow según el entorno activo.
	 *
	 * @return string
	 */
	public function obtener_url_base() {
		if ( 'production' === $this->env ) {
			return 'https://www.flow.cl/api';
		}

		return 'https://sandbox.flow.cl/api';
	}

	/**
	 * Genera la firma HMAC-SHA256 exigida por Flow:
	 * ordena los parámetros alfabéticamente por clave y concatena clave+valor sin separadores.
	 *
	 * @param array $params Parámetros de la petición (sin incluir 's').
	 * @return string Firma hexadecimal en minúsculas.
	 */
	public function firmar( array $params ) {
		unset( $params['s'] );
		ksort( $params, SORT_STRING );

		$cadena = '';
		foreach ( $params as $clave => $valor ) {
			$cadena .= $clave . $valor;
		}

		return hash_hmac( 'sha256', $cadena, $this->secret_key );
	}

	/**
	 * Ejecuta una petición firmada contra la API de Flow.
	 *
	 * @param string $endpoint Ruta relativa del servicio (ej. 'payment/create').
	 * @param array  $params   Parámetros propios del endpoint (sin apiKey ni s).
	 * @param string $metodo   'GET' o 'POST'.
	 * @return array|WP_Error  Respuesta decodificada de Flow o WP_Error en caso de fallo.
	 */
	public function peticion( $endpoint, array $params = array(), $metodo = 'GET' ) {
		if ( ! $this->esta_configurado() ) {
			return new WP_Error(
				'eleam_flow_sin_credenciales',
				__( 'Las constantes ELEAM_FLOW_API_KEY y ELEAM_FLOW_SECRET_KEY no están definidas en wp-config.php.', 'eleam-theme' )
			);
		}

		$parametros_limpios = array();
		foreach ( $params as $clave => $valor ) {
			if ( null === $valor ) {
				continue;
			}
			$parametros_limpios[ (string) $clave ] = is_array( $valor )
				? wp_json_encode( $valor )
				: (string) $valor;
		}

		$parametros_limpios['apiKey'] = $this->api_key;
		$parametros_limpios['s']      = $this->firmar( $parametros_limpios );

		$url    = $this->obtener_url_base() . '/' . ltrim( $endpoint, '/' );
		$metodo = strtoupper( $metodo );

		$args = array(
			'timeout'     => 20,
			'redirection' => 2,
			'headers'     => array(
				'Accept' => 'application/json',
			),
		);

		if ( 'POST' === $metodo ) {
			$args['body'] = $parametros_limpios;
			$respuesta    = wp_remote_post( $url, $args );
		} else {
			$url_con_query = $url . '?' . http_build_query( $parametros_limpios, '', '&', PHP_QUERY_RFC3986 );
			$respuesta     = wp_remote_get( $url_con_query, $args );
		}

		if ( is_wp_error( $respuesta ) ) {
			return new WP_Error(
				'eleam_flow_error_red',
				sprintf(
					/* translators: %s: mensaje de error HTTP de WordPress */
					__( 'No fue posible conectar con Flow: %s', 'eleam-theme' ),
					$respuesta->get_error_message()
				)
			);
		}

		$codigo_http = (int) wp_remote_retrieve_response_code( $respuesta );
		$cuerpo      = wp_remote_retrieve_body( $respuesta );
		$datos       = json_decode( $cuerpo, true );

		if ( ! is_array( $datos ) ) {
			return new WP_Error(
				'eleam_flow_respuesta_invalida',
				sprintf(
					/* translators: %d: código HTTP */
					__( 'Flow devolvió una respuesta inesperada (HTTP %d).', 'eleam-theme' ),
					$codigo_http
				),
				array(
					'http_status' => $codigo_http,
					'raw_body'    => $cuerpo,
				)
			);
		}

		if ( $codigo_http >= 400 ) {
			$codigo_flow  = isset( $datos['code'] ) ? $datos['code'] : $codigo_http;
			$mensaje_flow = isset( $datos['message'] ) ? $datos['message'] : __( 'Error desconocido en Flow.', 'eleam-theme' );

			return new WP_Error(
				'eleam_flow_api_error',
				sprintf( 'Flow (código %s): %s', $codigo_flow, $mensaje_flow ),
				array(
					'http_status' => $codigo_http,
					'flow_code'   => $codigo_flow,
					'response'    => $datos,
				)
			);
		}

		return $datos;
	}

	/**
	 * Prueba de conectividad de solo lectura contra Flow (consulta lista de planes).
	 *
	 * @return array|WP_Error
	 */
	public function probar_conexion() {
		return $this->peticion(
			'plans/list',
			array(
				'limit' => 1,
			),
			'GET'
		);
	}

	/*
	 * =========================================================================
	 * Pagos únicos.
	 * =========================================================================
	 */

	/**
	 * Genera una orden de pago único (POST /payment/create).
	 *
	 * @param array $datos Parámetros de la orden.
	 * @return array|WP_Error
	 */
	public function crear_pago( array $datos ) {
		return $this->peticion( 'payment/create', $datos, 'POST' );
	}

	/**
	 * Consulta el estado oficial de un pago por token (GET /payment/getStatus).
	 *
	 * @param string $token Token devuelto por Flow.
	 * @return array|WP_Error
	 */
	public function obtener_estado_pago( $token ) {
		return $this->peticion(
			'payment/getStatus',
			array(
				'token' => (string) $token,
			),
			'GET'
		);
	}

	/*
	 * =========================================================================
	 * Clientes, planes y suscripciones.
	 * =========================================================================
	 */

	/**
	 * Lista clientes en Flow con filtro opcional (GET /customer/list).
	 *
	 * @param array $params Parámetros de búsqueda (filter, status, start, limit).
	 * @return array|WP_Error
	 */
	public function listar_clientes( array $params = array() ) {
		return $this->peticion( 'customer/list', $params, 'GET' );
	}

	/**
	 * Crea un cliente en Flow para suscripciones (POST /customer/create).
	 *
	 * @param array $datos Parámetros del cliente (name, email, externalId).
	 * @return array|WP_Error
	 */
	public function crear_cliente( array $datos ) {
		return $this->peticion( 'customer/create', $datos, 'POST' );
	}

	/**
	 * Solicita el enlace de registro de tarjeta de un cliente (POST /customer/register).
	 *
	 * @param string $customer_id Identificador del cliente en Flow.
	 * @param string $url_return  URL de retorno tras enrolar la tarjeta.
	 * @return array|WP_Error
	 */
	public function registrar_tarjeta( $customer_id, $url_return ) {
		return $this->peticion(
			'customer/register',
			array(
				'customerId' => (string) $customer_id,
				'url_return' => (string) $url_return,
			),
			'POST'
		);
	}

	/**
	 * Consulta el resultado del registro de tarjeta (GET /customer/getRegisterStatus).
	 *
	 * @param string $token Token de registro devuelto por Flow.
	 * @return array|WP_Error
	 */
	public function obtener_estado_registro( $token ) {
		return $this->peticion(
			'customer/getRegisterStatus',
			array(
				'token' => (string) $token,
			),
			'GET'
		);
	}

	/**
	 * Consulta un plan existente (GET /plans/get).
	 *
	 * @param string $plan_id Identificador del plan en Flow.
	 * @return array|WP_Error
	 */
	public function obtener_plan( $plan_id ) {
		return $this->peticion(
			'plans/get',
			array(
				'planId' => (string) $plan_id,
			),
			'GET'
		);
	}

	/**
	 * Crea un plan de suscripción (POST /plans/create).
	 *
	 * @param array $datos Parámetros del plan.
	 * @return array|WP_Error
	 */
	public function crear_plan( array $datos ) {
		return $this->peticion( 'plans/create', $datos, 'POST' );
	}

	/**
	 * Suscribe un cliente a un plan (POST /subscription/create).
	 *
	 * @param array $datos Parámetros de la suscripción (planId, customerId, etc.).
	 * @return array|WP_Error
	 */
	public function crear_suscripcion( array $datos ) {
		return $this->peticion( 'subscription/create', $datos, 'POST' );
	}

	/**
	 * Consulta el detalle de una suscripción existente (GET /subscription/get).
	 *
	 * @param string $subscription_id Identificador de suscripción en Flow.
	 * @return array|WP_Error
	 */
	public function obtener_suscripcion( $subscription_id ) {
		return $this->peticion(
			'subscription/get',
			array(
				'subscriptionId' => (string) $subscription_id,
			),
			'GET'
		);
	}

	/**
	 * Cancela una suscripción en Flow (POST /subscription/cancel).
	 *
	 * @param string $subscription_id Identificador de suscripción en Flow.
	 * @param int    $at_period_end   0 = cancelar inmediatamente, 1 = al final del período.
	 * @return array|WP_Error
	 */
	public function cancelar_suscripcion( $subscription_id, $at_period_end = 0 ) {
		return $this->peticion(
			'subscription/cancel',
			array(
				'subscriptionId' => (string) $subscription_id,
				'at_period_end'  => (int) $at_period_end,
			),
			'POST'
		);
	}
}