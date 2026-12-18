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
			'redirection' => 0, // La API de Flow no redirige: seguir un 3xx podría reenviar apiKey y firma a otro destino.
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

		if ( $codigo_http >= 300 && $codigo_http < 400 ) {
			$destino = (string) wp_remote_retrieve_header( $respuesta, 'location' );
			$destino = '' !== $destino ? (string) strtok( $destino, '?' ) : __( 'destino desconocido', 'eleam-theme' );

			return new WP_Error(
				'eleam_flow_redireccion',
				sprintf(
					/* translators: 1: código HTTP, 2: URL de destino (sin query) */
					__( 'Flow respondió con una redirección (HTTP %1$d) hacia %2$s en lugar de procesar la solicitud.', 'eleam-theme' ),
					$codigo_http,
					$destino
				),
				array(
					'http_status' => $codigo_http,
					'location'    => $destino,
				)
			);
		}

		if ( ! is_array( $datos ) ) {
			$tipo_contenido = (string) wp_remote_retrieve_header( $respuesta, 'content-type' );

			// URL final tras redirecciones (sin query, para no exponer apiKey ni firma).
			$url_final  = '';
			$redirecciones = 0;
			$objeto_http = isset( $respuesta['http_response'] ) ? $respuesta['http_response'] : null;
			if ( is_object( $objeto_http ) && method_exists( $objeto_http, 'get_response_object' ) ) {
				$objeto_respuesta = $objeto_http->get_response_object();
				if ( is_object( $objeto_respuesta ) ) {
					$url_final     = ! empty( $objeto_respuesta->url ) ? (string) strtok( $objeto_respuesta->url, '?' ) : '';
					$redirecciones = isset( $objeto_respuesta->redirects ) ? (int) $objeto_respuesta->redirects : 0;
				}
			}

			// Diagnóstico: deja en el log de PHP qué devolvió realmente Flow (sin credenciales).
			error_log(
				sprintf(
					'[ELEAM Flow] Respuesta no JSON en %s %s | HTTP %d | URL final: %s (%d redirecciones) | %s | %d bytes | primeros bytes (hex): %s | texto: %s',
					$metodo,
					$endpoint,
					$codigo_http,
					'' !== $url_final ? $url_final : 'desconocida',
					$redirecciones,
					'' !== $tipo_contenido ? $tipo_contenido : 'sin content-type',
					strlen( $cuerpo ),
					bin2hex( substr( $cuerpo, 0, 3 ) ),
					substr( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $cuerpo ) ) ), 0, 400 )
				)
			);

			return new WP_Error(
				'eleam_flow_respuesta_invalida',
				sprintf(
					/* translators: %d: código HTTP */
					__( 'Flow devolvió una respuesta inesperada (HTTP %d).', 'eleam-theme' ),
					$codigo_http
				),
				array(
					'http_status'  => $codigo_http,
					'content_type' => $tipo_contenido,
					'final_url'    => $url_final,
					'redirects'    => $redirecciones,
					'raw_body'     => $cuerpo,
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

	/**
	 * Diagnóstico: sigue a mano las redirecciones de una petición GET firmada y devuelve cada salto
	 * (código, Content-Type y Location), sin exponer apiKey ni firma.
	 *
	 * @param string $endpoint Ruta relativa del servicio (ej. 'plans/list').
	 * @param array  $params   Parámetros propios del endpoint.
	 * @param int    $maximo   Máximo de redirecciones a seguir.
	 * @return array|WP_Error  Lista de saltos o WP_Error si faltan credenciales.
	 */
	public function rastrear_redirecciones( $endpoint, array $params = array(), $maximo = 5 ) {
		if ( ! $this->esta_configurado() ) {
			return new WP_Error( 'eleam_flow_sin_credenciales', __( 'Faltan las credenciales de Flow en wp-config.php.', 'eleam-theme' ) );
		}

		$parametros = array();
		foreach ( $params as $clave => $valor ) {
			$parametros[ (string) $clave ] = (string) $valor;
		}
		$parametros['apiKey'] = $this->api_key;
		$parametros['s']      = $this->firmar( $parametros );

		$url    = $this->obtener_url_base() . '/' . ltrim( $endpoint, '/' ) . '?' . http_build_query( $parametros, '', '&', PHP_QUERY_RFC3986 );
		$saltos = array();

		for ( $i = 0; $i <= (int) $maximo; $i++ ) {
			$respuesta = wp_remote_get(
				$url,
				array(
					'timeout'     => 20,
					'redirection' => 0,
					'headers'     => array( 'Accept' => 'application/json' ),
				)
			);

			$url_visible = (string) strtok( $url, '?' );

			if ( is_wp_error( $respuesta ) ) {
				$saltos[] = array(
					'url'          => $url_visible,
					'codigo'       => 0,
					'content_type' => '',
					'location'     => '',
					'error'        => $respuesta->get_error_message(),
				);
				break;
			}

			$codigo   = (int) wp_remote_retrieve_response_code( $respuesta );
			$location = (string) wp_remote_retrieve_header( $respuesta, 'location' );

			$saltos[] = array(
				'url'          => $url_visible,
				'codigo'       => $codigo,
				'content_type' => (string) wp_remote_retrieve_header( $respuesta, 'content-type' ),
				'location'     => '' !== $location ? (string) strtok( $location, '?' ) : '',
				'error'        => '',
			);

			if ( $codigo >= 300 && $codigo < 400 && '' !== $location ) {
				if ( 0 !== strpos( $location, 'http' ) ) {
					$location = wp_parse_url( $url, PHP_URL_SCHEME ) . '://' . wp_parse_url( $url, PHP_URL_HOST ) . '/' . ltrim( $location, '/' );
				}
				$url = $location;
				continue;
			}

			break;
		}

		return $saltos;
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