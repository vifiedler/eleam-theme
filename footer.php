
<?php
/**
 * Pie de página del ELEAM San Francisco.
 *
 * Contenido administrable mediante widgets:
 * footer_1: Logo institucional.
 * footer_2: Ubicación y contacto.
 * footer_3: Navegación.
 * footer_4: Marco legal y calidad.
 *
 * Los créditos de Adaby permanecen en el tema.
 *
 * @package eleam-theme
 */
defined('ABSPATH') || exit;
?>

<footer id="colophon" class="pie-sitio">
    <div class="container-fluid contenedor-amplio">

        <div class="pie-sitio-rejilla">

            <?php if (is_active_sidebar('footer_1')) : ?>
                <div class="pie-sitio-marca">
                    <?php dynamic_sidebar('footer_1'); ?>
                </div>
            <?php endif; ?>

            <?php if (is_active_sidebar('footer_2')) : ?>
                <div class="pila-contenido">
                    <?php dynamic_sidebar('footer_2'); ?>
                </div>
            <?php endif; ?>

            <?php if (is_active_sidebar('footer_3')) : ?>
                <nav
                    class="pie-sitio-navegacion"
                    aria-label="<?php esc_attr_e('Navegación del pie de página', 'eleam-theme'); ?>"
                >
                    <?php dynamic_sidebar('footer_3'); ?>
                </nav>
            <?php endif; ?>

            <?php if (is_active_sidebar('footer_4')) : ?>
                <div class="pie-sitio-legal">
                    <?php dynamic_sidebar('footer_4'); ?>
                </div>
            <?php endif; ?>

        </div>

        <div class="pie-sitio-creditos">
            <p>
                &copy; <?php echo esc_html(wp_date('Y')); ?>
                <?php esc_html_e(
                    'Diseñado por Adaby · Todos los derechos reservados.',
                    'eleam-theme'
                ); ?>
            </p>
        </div>

    </div>
</footer>

</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
