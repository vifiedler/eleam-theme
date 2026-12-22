<?php
/**
 * Plantilla genérica de páginas informativas.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

get_header();
?>
<main id="primary" class="site-main">
    <?php while (have_posts()):
        the_post(); ?>
        <div id="contenido">
            <?php get_template_part('template-parts/content', 'page'); ?>
        </div>
    <?php endwhile; ?>
</main><!-- #primary -->
<?php get_footer(); ?>
