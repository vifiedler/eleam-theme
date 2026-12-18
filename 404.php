<?php
/**
 * Página de error 404 del Hogar San Francisco.
 *
 * @package eleam-theme
 */
defined( 'ABSPATH' ) || exit;

get_header();

$pagina_contacto = get_page_by_path( 'contacto' );
$url_contacto = $pagina_contacto && 'publish' === $pagina_contacto->post_status
    ? get_permalink( $pagina_contacto )
    : false;
?>

<main id="primary" class="site-main">
    <section class="error-404 not-found eleam-error-404" aria-labelledby="eleam-error-titulo">
        <div class="contenedor-contenido eleam-error-404-contenido">
            <p class="eleam-error-404-codigo" aria-hidden="true">404<span></span></p>
            <h1 id="eleam-error-titulo"><?php esc_html_e( 'No encontramos la página que buscas', 'eleam-theme' ); ?></h1>
            <p class="eleam-error-404-descripcion">
                <?php esc_html_e( 'Es posible que la dirección haya cambiado o que la página ya no esté disponible. Te invitamos a volver al inicio para seguir conociendo el Hogar San Francisco.', 'eleam-theme' ); ?>
            </p>
            <div class="eleam-error-404-acciones">
                <a class="btn boton boton-primario" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <span class="bi bi-arrow-left" aria-hidden="true"></span>
                    <?php esc_html_e( 'Volver al inicio', 'eleam-theme' ); ?>
                </a>
                <?php if ( $url_contacto ) : ?>
                    <a class="btn boton boton-secundario" href="<?php echo esc_url( $url_contacto ); ?>">
                        <?php esc_html_e( 'Contáctanos', 'eleam-theme' ); ?>
                        <span class="bi bi-arrow-right" aria-hidden="true"></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php get_footer();
