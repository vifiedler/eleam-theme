
<?php
/**
 * Template Name: Actividades
 *
 * Página Actividades (ID 22). Grupos SCF:
 * - "ELEAM | Hero de páginas interiores": titulo_pagina, bajada_texto, imagen_pagina.
 * - "ELEAM | Actividades": titulo_seccion_1, tarjetas_actividades,
 *   titulo_seccion_2_actividades, galeria_actividades, titulo_seccion_3actividades.
 * Los talleres son entradas de la categoría "talleres".
 *
 * @package eleam-theme
 */

get_header();

?>

<main id="primary" class="site-main">

    <?php
    while ( have_posts() ) :
        the_post();

        ?>

        <div id="contenido">

            <!-- HERO -->

            <?php get_template_part( 'assets/modulos/modulo-comun/loop-hero-interior', null, array( 'variante' => 'actividades' ) ); ?>

            <!-- DISTINTAS MANERAS DE PARTICIPAR -->
            <?php get_template_part( 'assets/modulos/modulo-actividades/loop-modulo-actividades' ); ?>

            <!-- BANNER CONTEXTUAL -->
            <?php get_template_part( 'assets/modulos/modulo-objetivo-banner/loop-banner-1' ); ?>

            <!-- TALLERES Y ACTIVIDADES -->
            <?php get_template_part( 'assets/modulos/modulo-actividades/loop-talleres' ); ?>

            <!-- MOMENTOS DE LA VIDA COTIDIANA -->
            <?php get_template_part( 'assets/modulos/modulo-actividades/loop-galeria-actividades' ); ?>

            <!-- BANNER GLOBAL -->
            <?php get_template_part( 'assets/modulos/modulo-comun/loop-banner' ); ?>

        </div><!-- #contenido -->

    <?php endwhile; ?>

</main><!-- #primary -->

<?php get_footer(); ?>
