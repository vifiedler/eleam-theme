<?php
/**
 * Registro y carga de JavaScript del tema ELEAM.
 * Bootstrap queda compartido por la navegación; cada interacción adicional
 * se carga solo en las páginas que la usan.
 */
function js_function() {
	if ( is_admin() ) {
		return;
	}

	$directorio_tema = get_template_directory();
	$url_tema        = get_template_directory_uri();
	$version_local   = static function ( $ruta ) use ( $directorio_tema ) {
		$archivo = $directorio_tema . $ruta;
		return file_exists( $archivo ) ? (string) filemtime( $archivo ) : '1.0.0';
	};

	$bootstrap_local = '/assets/includes/vendors/bootstrap/bootstrap.bundle.min.js';
	$bootstrap_path  = $directorio_tema . $bootstrap_local;
	$bootstrap_url   = file_exists( $bootstrap_path )
		? $url_tema . $bootstrap_local
		: 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js';

	wp_register_script( 'bootstrap-js', $bootstrap_url, array(), '5.3.8', true );
	wp_enqueue_script( 'bootstrap-js' );

	wp_register_script(
		'slick-js',
		'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
		array( 'jquery' ),
		'1.8.1',
		true
	);

	$rutas_scripts = array(
		'calendario-js' => array( '/assets/librerias/js/calendario.js', array( 'jquery', 'slick-js' ) ),
		'capellania-js' => array( '/assets/librerias/js/capellania.js', array( 'bootstrap-js' ) ),
		'donaciones-js' => array( '/assets/librerias/js/donaciones.js', array() ),
		'galeria-js'    => array( '/assets/librerias/js/galeria.js', array( 'jquery', 'slick-js' ) ),
		'inicio-js'     => array( '/assets/librerias/js/inicio.js', array( 'jquery', 'slick-js' ) ),
		'alianzas-js'   => array( '/assets/librerias/js/alianzas.js', array() ),
		'actividades-rest-js' => array( '/assets/librerias/js/actividades-rest.js', array() ),
		'actividades-js' => array( '/assets/librerias/js/actividades.js', array( 'bootstrap-js', 'actividades-rest-js' ) ),
	);

	foreach ( $rutas_scripts as $handle => $datos ) {
		$ruta = $datos[0];
		wp_register_script(
			$handle,
			$url_tema . $ruta,
			$datos[1],
			$version_local( $ruta ),
			true
		);
	}

	// Restaurar la disponibilidad del carrusel litúrgico en todas las plantillas.
	wp_enqueue_script( 'calendario-js' );

	$es_inicio = is_page_template( 'page-index.php' );
	$es_actividades = is_page_template( 'page-actividades.php' ) || is_page( 22 ) || is_page( 'actividades' );
	$es_infraestructura = is_page_template( 'page-infraestructura.php' ) || is_page( 'infraestructura' );
	$es_capellania = is_page_template( 'page-capellania.php' ) || is_page( 'capellania' );
	$es_contribuye = is_page_template( 'page-donaciones.php' ) || is_page( 30 ) || is_page( 'contribuye' ) || is_page( 'donaciones' );
	$es_taller = is_singular( 'post' ) && has_term( 'talleres', 'category', get_queried_object_id() );

	if ( $es_inicio ) {
		wp_enqueue_script( 'inicio-js' );
		wp_enqueue_script( 'alianzas-js' );
	}

	if ( $es_actividades ) {
		$categorias = array();
		foreach ( array( 'actividades', 'talleres' ) as $slug ) {
			$categoria = get_category_by_slug( $slug );
			if ( $categoria ) {
				$categorias[] = (int) $categoria->term_id;
			}
		}

		wp_localize_script(
			'actividades-rest-js',
			'eleamActividadesConfig',
			array(
				'endpoint'        => rest_url( 'wp/v2/posts' ),
				'endpointDetalle' => rest_url( 'eleam/v1/taller' ),
				'categorias'      => $categorias,
				'porPagina'       => 9,
			)
		);

		wp_enqueue_script( 'actividades-rest-js' );
		wp_enqueue_script( 'actividades-js' );
		wp_enqueue_script( 'galeria-js' );
	}

	if ( $es_infraestructura || $es_taller ) {
		wp_enqueue_script( 'galeria-js' );
	}

	if ( $es_inicio || $es_capellania ) {
		wp_enqueue_script( 'capellania-js' );
	}

	if ( $es_contribuye ) {
		wp_enqueue_script( 'donaciones-js' );
	}
}
add_action( 'wp_enqueue_scripts', 'js_function', 999 );
