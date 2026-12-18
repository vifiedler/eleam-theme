<?php
/**
 * Registro y carga de estilos del tema ELEAM.
 * Los estilos compartidos se cargan en todo el sitio y los de cada módulo
 * solo en las páginas que lo utilizan.
 */
function css_functions() {
	$directorio_tema = get_template_directory();
	$url_tema        = get_template_directory_uri();
	$version_local   = static function ( $ruta ) use ( $directorio_tema ) {
		$archivo = $directorio_tema . $ruta;
		return file_exists( $archivo ) ? (string) filemtime( $archivo ) : '1.0.0';
	};

	wp_register_style(
		'bootstrap',
		'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css',
		array(),
		'5.3.8',
		'all'
	);
	wp_register_style(
		'bootstrap-icon',
		'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css',
		array(),
		'1.13.1',
		'all'
	);
	wp_register_style(
		'general',
		$url_tema . '/assets/librerias/css/general.css',
		array( 'bootstrap', 'eleam-theme-style' ),
		$version_local( '/assets/librerias/css/general.css' ),
		'all'
	);
	wp_register_style(
		'componentes-css',
		$url_tema . '/assets/librerias/css/componentes.css',
		array( 'general' ),
		$version_local( '/assets/librerias/css/componentes.css' ),
		'all'
	);
	wp_register_style(
		'eleam-footer-font',
		'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&display=swap',
		array(),
		null,
		'all'
	);
	wp_register_style(
		'footer-css',
		$url_tema . '/assets/templates/footers/footer.css',
		array( 'componentes-css', 'eleam-footer-font' ),
		$version_local( '/assets/templates/footers/footer.css' ),
		'all'
	);

	// Estilos compartidos por el marco, la navegación y el pie de página.
	wp_enqueue_style( 'bootstrap' );
	wp_enqueue_style( 'bootstrap-icon' );
	wp_enqueue_style( 'general' );
	wp_enqueue_style( 'componentes-css' );
	wp_enqueue_style( 'footer-css' );

	// Estilos exclusivos de la página de error 404.
	if ( is_404() ) {
		$ruta = '/assets/librerias/css/404.css';
		wp_enqueue_style(
			'eleam-error-404',
			$url_tema . $ruta,
			array( 'componentes-css' ),
			$version_local( $ruta ),
			'all'
		);
	}
	// La línea del tiempo de Capellanía forma parte de la plantilla y se mantiene disponible.
	wp_enqueue_style(
		'capellania-css',
		$url_tema . '/assets/librerias/css/capellania.css',
		array( 'componentes-css' ),
		$version_local( '/assets/librerias/css/capellania.css' ),
		'all'
	);
	wp_enqueue_style(
		'slick',
		'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
		array(),
		'1.8.1',
		'all'
	);

	$es_inicio = is_page_template( 'page-index.php' );
	$es_contacto = is_page_template( 'page-contacto.php' ) || is_page( 'contacto' );
	$es_actividades = is_page_template( 'page-actividades.php' ) || is_page( 22 ) || is_page( 'actividades' );
	$es_infraestructura = is_page_template( 'page-infraestructura.php' ) || is_page( 'infraestructura' );
	$es_contribuye = is_page_template( 'page-donaciones.php' ) || is_page( 30 ) || is_page( 'contribuye' ) || is_page( 'donaciones' );
	$es_taller = is_singular( 'post' ) && has_term( 'talleres', 'category', get_queried_object_id() );
    $es_nosotros = is_page_template( 'page-nosotros.php' ) || is_page( 'quienes-somos' );

	if ( $es_contacto ) {
		$ruta = '/assets/librerias/css/inicio.css';
		wp_enqueue_style(
			'eleam-inicio',
			$url_tema . $ruta,
			array( 'componentes-css' ),
			$version_local( $ruta ),
			'all'
		);
	}

	if ( $es_actividades || $es_taller || $es_nosotros ) {
		$ruta = '/assets/librerias/css/actividades.css';
		wp_enqueue_style(
			'actividades-css',
			$url_tema . $ruta,
			array( 'componentes-css' ),
			$version_local( $ruta ),
			'all'
		);
	}

	if ( $es_contribuye ) {
		$ruta = '/assets/librerias/css/donaciones.css';
		wp_enqueue_style(
			'donaciones-css',
			$url_tema . $ruta,
			array( 'componentes-css' ),
			$version_local( $ruta ),
			'all'
		);
	}

	if ( $es_inicio ) {
		$ruta = '/assets/librerias/css/alianzas.css';
		wp_enqueue_style(
			'alianzas-css',
			$url_tema . $ruta,
			array( 'componentes-css' ),
			$version_local( $ruta ),
			'all'
		);
	}

}
add_action( 'wp_enqueue_scripts', 'css_functions' );
