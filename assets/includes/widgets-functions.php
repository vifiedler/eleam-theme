<?php
/**
 * Zonas de widgets editables del pie de página.
 * Los IDs se conservan para no perder la asignación de widgets del cliente.
 *
 * @package eleam-theme
 */
defined('ABSPATH') || exit;

// El cliente utiliza la interfaz clásica de Apariencia > Widgets.
add_filter('use_widgets_block_editor', '__return_false');

function zona_widget() {
    $columnas = array(
        'footer_1' => array('Footer columna 1 · Logo', 'Imagen del ELEAM y enlace a la página de inicio.'),
        'footer_2' => array('Footer columna 2 · Contacto', 'Dirección, teléfono y correo mediante un widget Texto.'),
        'footer_3' => array('Footer columna 3 · Navegación', 'Menú de navegación editable desde Apariencia > Menús.'),
        'footer_4' => array('Footer columna 4 · Marco legal', 'Datos institucionales y enlace a Transparencia mediante un widget Texto.'),
    );

    foreach ($columnas as $id => $datos) {
        register_sidebar(array(
            'name'          => $datos[0],
            'id'            => $id,
            'description'   => $datos[1],
            'before_widget' => '<div id="%1$s" class="pie-sitio-widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h2 class="pie-sitio-titulo">',
            'after_title'   => '</h2>',
        ));
    }
}
add_action('widgets_init', 'zona_widget');
