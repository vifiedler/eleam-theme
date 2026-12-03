<?php

/**
 * Registro y carga de JavaScript del tema ELEAM.
 */
function js_function() {

    // No cargar scripts del tema en el administrador.
    if (is_admin()) {
        return;
    }

    $directorio_tema = get_template_directory();
    $url_tema        = get_template_directory_uri();

    /**
     * Bootstrap 5.3.8
     */
    $bootstrap_local = '/assets/includes/vendors/bootstrap/bootstrap.bundle.min.js';

    $bootstrap_url = file_exists($directorio_tema . $bootstrap_local)
        ? $url_tema . $bootstrap_local
        : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js';

    wp_register_script(
        'bootstrap-js',
        $bootstrap_url,
        array(),
        '5.3.8',
        true
    );

    /**
     * Librerías externas.
     */
    wp_register_script(
        'slick-js',
        'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
        array('jquery'),
        '1.8.1',
        true
    );

    wp_register_script(
        'gsap-js',
        $url_tema . '/assets/includes/vendors/gsap/gsap.min.js',
        array(),
        null,
        true
    );

    /**
     * Scripts propios del tema.
     */
    wp_register_script(
        'calendario-js',
        $url_tema . '/assets/librerias/js/calendario.js',
        array('jquery', 'slick-js'),
        null,
        true
    );

    wp_register_script(
        'capellania-js',
        $url_tema . '/assets/librerias/js/capellania.js',
        array('bootstrap-js'),
        null,
        true
    );

    wp_register_script(
        'donaciones-js',
        $url_tema . '/assets/librerias/js/donaciones.js',
        array(),
        null,
        true
    );

    wp_register_script(
        'galeria-js',
        $url_tema . '/assets/librerias/js/galeria.js',
        array('jquery', 'slick-js'),
        null,
        true
    );

    wp_register_script(
        'inicio-js',
        $url_tema . '/assets/librerias/js/inicio.js',
        array('jquery', 'slick-js'),
        null,
        true
    );

    /**
     * API REST de actividades.
     */
    $archivo_rest = $directorio_tema . '/assets/librerias/js/actividades-rest.js';

    wp_register_script(
        'actividades-rest-js',
        $url_tema . '/assets/librerias/js/actividades-rest.js',
        array(),
        file_exists($archivo_rest) ? filemtime($archivo_rest) : '1.0.0',
        true
    );

    /**
     * Interacciones de actividades.
     *
     * WordPress garantiza que Bootstrap y la API REST
     * se carguen antes de ejecutar este archivo.
     */
    $archivo_actividades = $directorio_tema . '/assets/librerias/js/actividades.js';

    wp_register_script(
        'actividades-js',
        $url_tema . '/assets/librerias/js/actividades.js',
        array('bootstrap-js', 'actividades-rest-js'),
        file_exists($archivo_actividades) ? filemtime($archivo_actividades) : '1.0.0',
        true
    );

    wp_register_script(
        'alianzas-js',
        $url_tema . '/assets/librerias/js/alianzas.js',
        array(),
        null,
        true
    );

    /**
     * Configuración de la API REST.
     */
    $categorias = array();

    foreach (array('actividades', 'talleres') as $slug) {

        $categoria = get_category_by_slug($slug);

        if ($categoria) {
            $categorias[] = (int) $categoria->term_id;
        }
    }

    wp_localize_script(
        'actividades-rest-js',
        'eleamActividadesConfig',
        array(
            'endpoint'        => rest_url('wp/v2/posts'),
            'endpointDetalle' => rest_url('eleam/v1/taller'),
            'categorias'      => $categorias,
            'porPagina'       => 9
        )
    );

    /**
     * Carga general de scripts.
     */
    wp_enqueue_script('bootstrap-js');

    wp_enqueue_script('calendario-js');
    wp_enqueue_script('capellania-js');
    wp_enqueue_script('donaciones-js');
    wp_enqueue_script('galeria-js');
    wp_enqueue_script('inicio-js');
    wp_enqueue_script('alianzas-js');

    /**
     * Scripts exclusivos de la página Actividades.
     */
    if (is_page(22) || is_page('actividades')) {

        wp_enqueue_script('actividades-rest-js');
        wp_enqueue_script('actividades-js');
    }
}

add_action('wp_enqueue_scripts', 'js_function', 999);
