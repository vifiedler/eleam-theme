<?php
/**
 * Detalle de un taller.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

// La portada del taller se obtiene de la página Actividades.
$pagina_actividades = get_page_by_path('actividades');

if ($pagina_actividades) {
    get_template_part(
        'assets/modulos/modulo-comun/loop-hero-interior',
        null,
        array(
            'variante' => 'actividades',
            'post_id'  => (int) $pagina_actividades->ID,
        )
    );
}

// Contenido reutilizable del taller.
get_template_part('template-parts/content', 'taller-detalle');
?>
