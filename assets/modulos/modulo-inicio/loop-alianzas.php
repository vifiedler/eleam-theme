<?php
/** Alianzas de Inicio: carrusel horizontal de logotipos administrado con SCF. */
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
if (!$logos) {
    return;
}
?>
<section class="seccion alianzas-inicio" aria-labelledby="titulo-alianzas-inicio">
    <div class="container">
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
    </div>
</section>
