<?php
/**
 * Navegación principal del ELEAM.
 * Un solo menú responsive; los <li>, <a> y <button> los genera ELEAM_Nav_Walker.
 */
$ubicaciones_menu = get_nav_menu_locations();
$menu_configuracion = array(
    'theme_location' => 'menu-nav',
    // El XML existente contiene el menú «menu-nav». Permite utilizarlo aun antes
    // de asignar explícitamente la ubicación en Apariencia > Menús.
    'menu'           => empty( $ubicaciones_menu['menu-nav'] ) ? 'menu-nav' : '',
    'container'      => false,
    'menu_id'        => 'eleam-menu-lista',
    'menu_class'     => 'navegacion-enlaces navbar-nav',
    'depth'          => 2,
    'fallback_cb'    => false,
    'walker'         => new ELEAM_Nav_Walker(),
    'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s</ul>',
    'echo'           => true,
);
// Usar el logotipo publicado en Apariencia > Personalizar > Identidad del sitio.
$logo_id = (int) get_theme_mod( 'custom_logo' );
$nombre_sitio = get_bloginfo( 'name' );
$texto_marca = $nombre_sitio ?: __( 'Inicio', 'eleam-theme' );
$logo_html = $logo_id ? wp_get_attachment_image(
    $logo_id,
    'medium',
    false,
    array(
        'class'    => 'img-fluid',
        'alt'      => $texto_marca,
        'decoding' => 'async',
        'loading'  => 'eager',
    )
) : '';
?>
<nav class="navbar navbar-expand-xl navegacion-principal container-fluid contenedor-amplio"
     aria-label="<?php esc_attr_e( 'Navegación principal', 'eleam-theme' ); ?>">
    <a class="navbar-brand marca-sitio"
       data-logo-id="<?php echo (int) $logo_id; ?>"
       href="<?php echo esc_url( home_url( '/' ) ); ?>"
       aria-label="<?php echo esc_attr( $nombre_sitio ? sprintf( __( '%s, inicio', 'eleam-theme' ), $nombre_sitio ) : $texto_marca ); ?>">
        <?php if ( $logo_html ) : ?>
            <?php echo $logo_html; // Imagen procedente de la biblioteca de medios. ?>
        <?php else : ?>
            <span class="marca-sitio-texto"><?php echo esc_html( $texto_marca ); ?></span>
        <?php endif; ?>
    </a>

    <button class="navbar-toggler boton-menu-movil" type="button"
            data-bs-toggle="collapse"
            data-bs-target="#eleam-menu-colapsable"
            aria-controls="eleam-menu-colapsable"
            aria-expanded="false"
            aria-label="<?php esc_attr_e( 'Abrir menú de navegación', 'eleam-theme' ); ?>">
        <span class="bi bi-list" aria-hidden="true"></span>
    </button>

    <div class="collapse navbar-collapse" id="eleam-menu-colapsable">
        <?php wp_nav_menu( $menu_configuracion ); ?>
    </div>
</nav>
