<?php
/** Alianzas de Inicio: carrusel horizontal de logotipos y llamado a voluntariado/práctica administrado con SCF. */
defined('ABSPATH') || exit;

$filas = eleam_inicio_campo('alianzas_inicio', false, array());
$logos = array();
foreach (is_array($filas) ? $filas : array() as $fila) {
    $nombre = isset($fila['nombre_alianza_inicio']) ? trim((string) $fila['nombre_alianza_inicio']) : '';
    $imagen = eleam_inicio_imagen(isset($fila['logo_alianza_inicio']) ? $fila['logo_alianza_inicio'] : null, 'alianzas-logo', $nombre, 'medium');
    if ($imagen !== '') {
        $logos[] = $imagen;
    }
}

$titulo_trabajar    = trim((string) eleam_inicio_texto('titulo_trabajar', false, ''));
$contenido_trabajar = trim((string) eleam_inicio_texto('contenido_texto_trabajar', false, ''));
$enlace_raw         = eleam_inicio_campo('enlace_voluntariado', false, array());

$enlace_url    = (is_array($enlace_raw) && !empty($enlace_raw['url'])) ? trim((string) $enlace_raw['url']) : '';
$enlace_titulo = (is_array($enlace_raw) && !empty($enlace_raw['title'])) ? trim((string) $enlace_raw['title']) : 'Postular';
$enlace_target = (is_array($enlace_raw) && !empty($enlace_raw['target'])) ? (string) $enlace_raw['target'] : '_self';

$tiene_trabajar = ($titulo_trabajar !== '' || $contenido_trabajar !== '' || $enlace_url !== '');

if (!$logos && !$tiene_trabajar) {
    return;
}
?>
<section class="seccion alianzas-inicio"<?php echo $logos ? ' aria-labelledby="titulo-alianzas-inicio"' : ''; ?>>
    <div class="container">
        <?php if ($logos): ?>
            <header class="encabezado-seccion">
                <h2 id="titulo-alianzas-inicio"><?php echo esc_html(eleam_inicio_texto('titulo_alianzas_inicio', false, 'NUESTRAS ALIANZAS')); ?></h2>
            </header>
            <div class="alianzas-carrusel" role="region" aria-roledescription="carrusel" aria-label="Logotipos de nuestras alianzas">
                <button class="hero-inicio-flecha alianzas-flecha alianzas-flecha-anterior" type="button" aria-label="Alianzas anteriores" hidden><span class="bi bi-arrow-left" aria-hidden="true"></span></button>
                <ul class="alianzas-pista">
                    <?php foreach ($logos as $logo): ?>
                        <li class="alianzas-item"><?php echo $logo; // HTML seguro generado por eleam_inicio_imagen(). ?></li>
                    <?php endforeach; ?>
                </ul>
                <button class="hero-inicio-flecha alianzas-flecha alianzas-flecha-siguiente" type="button" aria-label="Alianzas siguientes" hidden><span class="bi bi-arrow-right" aria-hidden="true"></span></button>
            </div>
        <?php endif; ?>

        <?php if ($tiene_trabajar): ?>
            <div class="alianzas-trabajar">
                <?php if ($titulo_trabajar !== ''): ?>
                    <h3 class="alianzas-trabajar-titulo"><?php echo esc_html($titulo_trabajar); ?></h3>
                <?php endif; ?>

                <?php if ($contenido_trabajar !== ''): ?>
                    <p class="alianzas-trabajar-texto"><?php echo nl2br(esc_html($contenido_trabajar)); ?></p>
                <?php endif; ?>

                <?php if ($enlace_url !== ''): ?>
                    <a
                        href="<?php echo esc_url($enlace_url); ?>"
                        class="alianzas-trabajar-boton"
                        target="<?php echo esc_attr($enlace_target); ?>"
                        <?php echo $enlace_target === '_blank' ? 'rel="noopener noreferrer"' : ''; ?>
                    >
                        <?php echo esc_html($enlace_titulo); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>