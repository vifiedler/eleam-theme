<?php
/**
 * Plantilla genérica de páginas informativas.
 *
 * Utiliza el editor nativo de WordPress para gestionar
 * contenidos sin depender de campos personalizados SCF.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="primary" class="site-main">

    <?php while (have_posts()) :
        the_post(); ?>

        <article id="post-<?php the_ID(); ?>"
            <?php post_class('pagina-informativa'); ?>>

            <!-- HERO -->

            <header class="hero-interior"
                aria-labelledby="titulo-pagina">

                <div class="container-fluid contenedor-amplio">

                    <div class="row align-items-center">

                        <div class="col-12 hero-interior-texto">

                            <h1 id="titulo-pagina">
                                <?php the_title(); ?>
                            </h1>

                        </div>

                    </div>

                </div>

            </header>

            <!-- CONTENIDO INFORMATIVO -->

            <div class="seccion">

                <div class="contenedor-contenido">

                    <div class="contenido-informativo">

                        <?php the_content(); ?>

                        <?php
                        wp_link_pages(array(
                            'before' => '<div class="page-links">',
                            'after'  => '</div>',
                        ));
                        ?>

                    </div>

                </div>

            </div>

        </article>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>