<?php
/**
 * Template Name: Transparencia
 */
defined('ABSPATH') || exit;
get_header();
?>
<main id="primary" class="site-main">
    <?php while (have_posts()):
        the_post(); ?>
        <div id="contenido">
            <?php get_template_part('assets/modulos/modulo-transparencia/loop-hero'); ?>
            <?php get_template_part('assets/modulos/modulo-objetivo-banner/loop-banner-1'); ?>
            <?php get_template_part('assets/modulos/modulo-transparencia/loop-documentacion'); ?>
            <?php if (function_exists('eleam_transparencia_gastos')) { eleam_transparencia_gastos(); } else { echo '<h2>FALTA FUNCION</h2>'; } ?>
            <?php get_template_part('assets/modulos/modulo-transparencia/loop-aportes'); ?>
            <?php get_template_part('assets/modulos/modulo-transparencia/loop-directorio'); ?>
            <?php get_template_part('assets/modulos/modulo-transparencia/loop-profesionales'); ?>
            <?php get_template_part('assets/modulos/modulo-comun/loop-banner'); ?>
        </div>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>