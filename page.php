<?php
/**
 * Plantilla genérica de páginas informativas.
 *
 * Utiliza los campos SCF de portada de páginas interiores
 * y el editor nativo de WordPress para el contenido.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

get_header();

/* Funciones auxiliares */

$t = function ($campo) {
    return function_exists('get_field')
        ? esc_html((string) get_field($campo))
        : '';
};

$src = function ($img) {
    return is_array($img)
        ? esc_url($img['url'] ?? '')
        : '';
};

$alt = function ($img) {
    return is_array($img)
        ? esc_attr($img['alt'] ?? '')
        : '';
};
?>

<main id="primary" class="site-main">

    <?php
    while (have_posts()):
        the_post();

        /* Campos SCF de la portada */

        $hero_titulo = function_exists('get_field')
            ? get_field('titulo_pagina')
            : '';

        $hero_imagen = function_exists('get_field')
            ? get_field('imagen_pagina')
            : '';

        $hero_titulo = $hero_titulo ?: get_the_title();
        $hero_bajada = $t('bajada_texto');
        $hero_src = $src($hero_imagen);
        ?>

        <div id="contenido">

            <!-- HERO DE PÁGINAS INTERIORES -->

            <section class="hero-interior" aria-labelledby="titulo-pagina">

                <div class="container-fluid contenedor-amplio">

                    <div class="row">

                        <div class="<?php echo $hero_src !== '' ? 'col-md-6' : 'col-12'; ?> hero-interior-texto">

                            <h1 id="titulo-pagina">
                                <?php echo esc_html($hero_titulo); ?>
                            </h1>

                            <?php if ($hero_bajada !== ''): ?>

                                <p>
                                    <?php echo $hero_bajada; ?>
                                </p>

                            <?php endif; ?>

                        </div>

                        <?php if ($hero_src !== ''): ?>

                            <div class="col-md-6">

                                <img src="<?php echo $hero_src; ?>" alt="<?php echo $alt($hero_imagen); ?>"
                                    class="img-fluid hero-interior-imagen">

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>
            <!-- Banner donación superior -->
            <?php get_template_part('assets/modulos/modulo-objetivo-banner/loop-banner-1'); ?>
            <!-- CONTENIDO INFORMATIVO -->

            <article id="post-<?php the_ID(); ?>" <?php post_class('pagina-informativa'); ?>>

                <div class="seccion">

                    <div class="contenedor-contenido">

                        <div class="contenido-informativo">

                            <?php the_content(); ?>

                            <?php
                            wp_link_pages(
                                array(
                                    'before' => '<div class="page-links">',
                                    'after' => '</div>',
                                )
                            );
                            ?>

                        </div>

                    </div>

                </div>

            </article>
            <!-- Banner donación inferior -->
            <?php get_template_part('assets/modulos/modulo-comun/loop-banner'); ?>
        </div><!-- #contenido -->

    <?php endwhile; ?>

</main><!-- #primary -->

<?php get_footer(); ?>