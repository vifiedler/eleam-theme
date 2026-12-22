<?php
/**
 * Hero compartido de las páginas interiores.
 *
 * Argumentos de get_template_part():
 * - id_titulo: ID del h1 (también utilizado por aria-labelledby).
 * - post_id: ID de la página que contiene los campos SCF; por defecto, la actual.
 * - variante: estandar, informativa, actividades o contribuye.
 *
 * Las variantes conservan el marcado y las imágenes de las plantillas originales.
 * Los talleres reutilizan la variante actividades con el ID de su página de origen.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

$id_titulo = $args['id_titulo'] ?? 'titulo-pagina';
$post_id = !empty($args['post_id']) ? (int) $args['post_id'] : get_the_ID();
$variante = $args['variante'] ?? 'estandar';

// El hero estándar utiliza las imágenes adaptables generadas por WordPress.
$estandar = $variante === 'estandar';
$contribuye = $variante === 'contribuye';
$columna_fija = $variante === 'actividades' || $contribuye;

$campo_imagen = eleam_interior_campo('imagen_pagina', $post_id);

if ($estandar) {
    $titulo = eleam_interior_texto('titulo_pagina', $post_id, get_the_title($post_id));
    $bajada = eleam_interior_texto('bajada_texto', $post_id);
    $imagen = eleam_interior_imagen($campo_imagen, 'img-fluid hero-interior-imagen', $titulo, 'large', 'eager');
} else {
    // Las otras variantes conservan la URL original y el alt de SCF.
    $titulo_original = eleam_interior_campo('titulo_pagina', $post_id);
    $titulo = is_scalar($titulo_original) && $titulo_original ? (string) $titulo_original : get_the_title($post_id);
    $bajada_original = eleam_interior_campo('bajada_texto', $post_id);
    $bajada = is_scalar($bajada_original) ? (string) $bajada_original : '';
    $url = is_array($campo_imagen) ? esc_url($campo_imagen['url'] ?? '') : '';
    $alt = is_array($campo_imagen) ? esc_attr($campo_imagen['alt'] ?? '') : '';
    $imagen = '';

    if ($url !== '') {
        $clase_imagen = $contribuye ? 'hero-interior-imagen' : 'img-fluid hero-interior-imagen';
        $dimensiones = $contribuye ? ' width="720" height="340"' : '';
        $imagen = '<img src="' . $url . '" alt="' . $alt . '" class="' . esc_attr($clase_imagen) . '"' . $dimensiones . '>';
    }
}

$contenedor = $contribuye ? 'contenedor-amplio' : 'container-fluid contenedor-amplio';
$fila = $estandar ? 'row align-items-center' : 'row';
$columna = $columna_fija || $imagen !== '' ? 'col-md-6' : 'col-12';
?>
<section class="hero-interior" aria-labelledby="<?php echo esc_attr($id_titulo); ?>">
    <div class="<?php echo esc_attr($contenedor); ?>">
        <div class="<?php echo esc_attr($fila); ?>">
            <div class="<?php echo esc_attr($columna); ?> hero-interior-texto">
                <h1 id="<?php echo esc_attr($id_titulo); ?>"><?php echo esc_html($titulo); ?></h1>
                <?php if ($columna_fija || $bajada !== ''): ?>
                    <p><?php echo esc_html($bajada); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($imagen !== ''): ?>
                <div class="col-md-6"><?php echo $imagen; // HTML generado por WordPress o construido con atributos escapados. ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>
