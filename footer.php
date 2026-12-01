<?php
/**
 * Pie de página del ELEAM San Francisco.
 *
 * Cuatro columnas editables desde Apariencia > Widgets.
 * Los créditos de Adaby permanecen definidos por el tema.
 *
 * @package eleam-theme
 */
defined('ABSPATH') || exit;
?>

<footer id="colophon" class="pie-sitio">
    <div class="container-fluid contenedor-amplio">
        <div class="pie-sitio-rejilla">

            <div class="pie-sitio-marca">
                <?php if (is_active_sidebar('footer_1')) : ?>
                    <?php dynamic_sidebar('footer_1'); ?>
                <?php endif; ?>
            </div>

            <div class="pie-sitio-contacto">
                <?php if (is_active_sidebar('footer_2')) : ?>
                    <?php dynamic_sidebar('footer_2'); ?>
                <?php endif; ?>
            </div>

            <?php if (is_active_sidebar('footer_3')) : ?>
                <nav class="pie-sitio-navegacion mt-5" aria-label="<?php esc_attr_e('Navegación del pie de página', 'eleam-theme'); ?>">
                    <?php dynamic_sidebar('footer_3'); ?>
                </nav>
            <?php else : ?>
                <div class="pie-sitio-navegacion"></div>
            <?php endif; ?>

            <div class="pie-sitio-legal">
                <?php if (is_active_sidebar('footer_4')) : ?>
                    <?php dynamic_sidebar('footer_4'); ?>
                <?php endif; ?>
            </div>

        </div>

        <div class="pie-sitio-creditos">
            <p>
                &copy; <?php echo esc_html(wp_date('Y')); ?>
                <?php esc_html_e('Diseñado por Adaby · Todos los derechos reservados.', 'eleam-theme'); ?>
            </p>
        </div>
    </div>
</footer>

</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
