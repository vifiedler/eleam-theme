<?php
/**
 * eleam-theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package eleam-theme
 */

if ( ! defined( '_S_VERSION' ) ) {
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Configuración inicial del tema.
 */
function eleam_theme_setup() {

	load_theme_textdomain(
		'eleam-theme',
		get_template_directory() . '/languages'
	);

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'eleam-theme' ),
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	add_theme_support(
		'custom-background',
		apply_filters(
			'eleam_theme_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'eleam_theme_setup' );

/**
 * Ancho del contenido.
 */
function eleam_theme_content_width() {
	$GLOBALS['content_width'] = apply_filters(
		'eleam_theme_content_width',
		640
	);
}
add_action( 'after_setup_theme', 'eleam_theme_content_width', 0 );

/**
 * Registro de sidebar.
 */
function eleam_theme_widgets_init() {

	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'eleam-theme' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'eleam-theme' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'eleam_theme_widgets_init' );

/**
 * Scripts y estilos generales del tema.
 */
function eleam_theme_scripts() {

	$archivo_css = get_stylesheet_directory() . '/style.css';

	wp_enqueue_style(
		'eleam-theme-style',
		get_stylesheet_uri(),
		array(),
		file_exists( $archivo_css ) ? filemtime( $archivo_css ) : _S_VERSION
	);

	wp_style_add_data( 'eleam-theme-style', 'rtl', 'replace' );

	wp_enqueue_script(
		'eleam-theme-navigation',
		get_template_directory_uri() . '/js/navigation.js',
		array(),
		_S_VERSION,
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'eleam_theme_scripts' );

/**
 * Archivos propios del tema.
 */
require get_template_directory() . '/inc/custom-header.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/customizer.php';

if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}

require get_template_directory() . '/assets/assets.php';

/**
 * Áreas de widgets del footer.
 *
 * Se conserva la configuración original del proyecto.
 */
$columnas = array(
	'footer-1'        => 'Footer · Columna 1 (logo)',
	'footer-2'        => 'Footer · Columna 2 (ubicación y contacto)',
	'footer-3'        => 'Footer · Columna 3 (navegación)',
	'footer-4'        => 'Footer · Columna 4 (marco legal)',
	'footer-creditos' => 'Footer · Créditos',
);

/**
 * Carga de scripts para la página Actividades.
 *
 * La configuración REST se localiza aquí, dentro del ámbito
 * donde se construye el arreglo de categorías.
 */
function eleam_cargar_scripts_actividades() {

	if ( ! is_page( 22 ) && ! is_page( 'actividades' ) ) {
		return;
	}

	$directorio_tema = get_template_directory();
	$url_tema        = get_template_directory_uri();

	/*
	 * Bootstrap.
	 * Si ya está registrado por assets.php, se reutiliza.
	 */
	if ( ! wp_script_is( 'bootstrap-js', 'registered' ) ) {

		$bootstrap_local = '/assets/includes/vendors/bootstrap/bootstrap.bundle.min.js';
		$bootstrap_path  = $directorio_tema . $bootstrap_local;

		$bootstrap_url = file_exists( $bootstrap_path )
			? $url_tema . $bootstrap_local
			: 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js';

		wp_register_script(
			'bootstrap-js',
			$bootstrap_url,
			array(),
			'5.3.8',
			true
		);
	}

	/*
	 * API REST de actividades.
	 */
	$archivo_rest = $directorio_tema . '/assets/librerias/js/actividades-rest.js';

	if ( ! wp_script_is( 'actividades-rest-js', 'registered' ) ) {

		wp_register_script(
			'actividades-rest-js',
			$url_tema . '/assets/librerias/js/actividades-rest.js',
			array(),
			file_exists( $archivo_rest ) ? filemtime( $archivo_rest ) : _S_VERSION,
			true
		);
	}

	/*
	 * JavaScript de la interfaz de actividades.
	 */
	$archivo_actividades = $directorio_tema . '/assets/librerias/js/actividades.js';

	if ( ! wp_script_is( 'actividades-js', 'registered' ) ) {

		wp_register_script(
			'actividades-js',
			$url_tema . '/assets/librerias/js/actividades.js',
			array( 'bootstrap-js', 'actividades-rest-js' ),
			file_exists( $archivo_actividades ) ? filemtime( $archivo_actividades ) : _S_VERSION,
			true
		);
	}

	/*
	 * Recuperar IDs de las categorías.
	 */
	$categorias = array();

	foreach ( array( 'actividades', 'talleres' ) as $slug ) {

		$categoria = get_category_by_slug( $slug );

		if ( $categoria ) {
			$categorias[] = (int) $categoria->term_id;
		}
	}

	/*
	 * Configuración disponible en JavaScript.
	 */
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

	wp_enqueue_script( 'bootstrap-js' );
	wp_enqueue_script( 'actividades-rest-js' );
	wp_enqueue_script( 'actividades-js' );
}
add_action( 'wp_enqueue_scripts', 'eleam_cargar_scripts_actividades', 100 );

/**
 * Registra el endpoint REST del detalle de talleres.
 */
function eleam_registrar_endpoint_detalle_taller() {

	register_rest_route(
		'eleam/v1',
		'/taller/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'eleam_obtener_detalle_taller',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'validate_callback' => function ( $param ) {
						return is_numeric( $param ) && (int) $param > 0;
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'eleam_registrar_endpoint_detalle_taller' );

/**
 * Devuelve el HTML renderizado de un taller publicado.
 */
function eleam_obtener_detalle_taller( WP_REST_Request $request ) {

	$id   = absint( $request->get_param( 'id' ) );
	$post = get_post( $id );

	if (
		! $post ||
		'post' !== $post->post_type ||
		'publish' !== $post->post_status
	) {
		return new WP_Error(
			'taller_no_encontrado',
			'No se encontró el taller solicitado.',
			array( 'status' => 404 )
		);
	}

	if ( ! has_category( 'talleres', $id ) ) {
		return new WP_Error(
			'contenido_no_es_taller',
			'La publicación solicitada no pertenece a la categoría de talleres.',
			array( 'status' => 404 )
		);
	}

	$post_anterior = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;

	$GLOBALS['post'] = $post;
	setup_postdata( $post );

	ob_start();

	get_template_part(
		'template-parts/content',
		'taller-detalle',
		array( 'modal' => true )
	);

	$html = ob_get_clean();

	/*
	 * Restaurar el contexto anterior de WordPress.
	 */
	if ( $post_anterior instanceof WP_Post ) {
		$GLOBALS['post'] = $post_anterior;
		setup_postdata( $post_anterior );
	} else {
		unset( $GLOBALS['post'] );
	}

	return rest_ensure_response(
		array(
			'html' => $html,
		)
	);
}
