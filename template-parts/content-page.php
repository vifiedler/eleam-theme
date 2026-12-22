<?php
/**
 * Secciones de la página informativa genérica, en su orden de presentación.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

get_template_part('assets/modulos/modulo-comun/loop-hero-interior', null, array('variante' => 'informativa'));

// Banner de donación superior.
get_template_part('assets/modulos/modulo-objetivo-banner/loop-banner-1');
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('pagina-informativa'); ?>>
    <div class="seccion">
        <div class="contenedor-contenido">
            <div class="contenido-informativo">
                <?php
                the_content();

                wp_link_pages(
                    array(
                        'before' => '<div class="page-links">',
                        'after'  => '</div>',
                    )
                );
                ?>
            </div>
        </div>
    </div>
</article>
<?php
// Banner de donación inferior.
get_template_part('assets/modulos/modulo-comun/loop-banner');
?>
