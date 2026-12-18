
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

/*
 * Funciones auxiliares para recuperar y mostrar campos SCF.
 */

$t = function ( $campo ) {

    if ( ! function_exists( 'get_field' ) ) {
        return '';
    }

    $valor = get_field( $campo );

    return is_scalar( $valor )
        ? esc_html( (string) $valor )
        : '';
};

$src = function ( $img ) {

    if ( ! is_array( $img ) || empty( $img['url'] ) ) {
        return '';
    }

    return esc_url( $img['url'] );
};

$alt = function ( $img ) {

    if ( ! is_array( $img ) || empty( $img['alt'] ) ) {
        return '';
    }

    return esc_attr( $img['alt'] );
};

?>

<main id="primary" class="site-main">

    <?php
    while ( have_posts() ) :
        the_post();

        /*
         * Recuperar contenido del hero.
         */

        $hero_titulo = function_exists( 'get_field' )
            ? get_field( 'titulo_pagina' )
            : '';

        $hero_titulo = $hero_titulo ?: get_the_title();

        $hero_imagen = function_exists( 'get_field' )
            ? get_field( 'imagen_pagina' )
            : array();

        ?>

        <div id="contenido">

            <!-- HERO -->

            <section class="hero-interior" aria-labelledby="titulo-pagina">

                <div class="container-fluid contenedor-amplio">

                    <div class="row">

                        <div class="col-md-6 hero-interior-texto">

                            <h1 id="titulo-pagina">
                                <?php echo esc_html( $hero_titulo ); ?>
                            </h1>

                            <p>
                                <?php echo $t( 'bajada_texto' ); ?>
                            </p>

                        </div>

                        <?php if ( ! empty( $src( $hero_imagen ) ) ) : ?>

                            <div class="col-md-6">

                                <img
                                    src="<?php echo $src( $hero_imagen ); ?>"
                                    alt="<?php echo $alt( $hero_imagen ); ?>"
                                    class="img-fluid hero-interior-imagen"
                                >

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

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
