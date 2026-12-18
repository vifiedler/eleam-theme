
<?php
/**
 * Detalle reutilizable de un taller.
 *
 * Se utiliza en la vista individual y en la modal de Actividades.
 *
 * @package eleam-theme
 */

$post_id = get_the_ID();

$es_modal = ! empty( $args['modal'] );

/*
 * Recuperar títulos personalizados.
 */
$titulo_detalle = function_exists( 'get_field' )
    ? get_field( 'titulo_seccion_detalle_taller', $post_id )
    : '';

$titulo_detalle = $titulo_detalle ?: get_the_title( $post_id );

$titulo_galeria = function_exists( 'get_field' )
    ? get_field( 'titulo_galeria_detalle_taller', $post_id )
    : '';

$titulo_galeria = $titulo_galeria ?: __( 'Galería del taller', 'eleam' );

/*
 * Recuperar galería mediante SCF.
 */
$galeria = function_exists( 'get_field' )
    ? get_field( 'galeria_detalle_taller', $post_id )
    : array();

$galeria = is_array( $galeria ) ? $galeria : array();

/*
 * Normalizar fotografías del repetidor.
 *
 * SCF recupera los rótulos y descripciones.
 * Las imágenes se recuperan directamente desde postmeta,
 * porque get_field() está omitiendo el subcampo de imagen.
 */
$fotos = array();

foreach ( $galeria as $indice => $fila ) {

    if ( ! is_array( $fila ) ) {
        continue;
    }

    // Recuperar directamente el ID de la imagen.
    $clave_imagen = 'galeria_detalle_taller_' . $indice . '_foto_detalle_taller';

    $imagen_id = absint(
        get_post_meta( $post_id, $clave_imagen, true )
    );

    if ( ! $imagen_id || ! wp_attachment_is_image( $imagen_id ) ) {
        continue;
    }

    // Obtener URL y metadatos del adjunto.
    $url = wp_get_attachment_image_url( $imagen_id, 'large' );

    if ( empty( $url ) ) {
        continue;
    }

    $alt = get_post_meta(
        $imagen_id,
        '_wp_attachment_image_alt',
        true
    );

    $title = get_the_title( $imagen_id );

    $rotulo = ! empty( $fila['rotulo_foto_detalle_taller'] )
        ? $fila['rotulo_foto_detalle_taller']
        : $title;

    $fotos[] = array(
        'foto_detalle_taller' => array(
            'url'   => $url,
            'alt'   => $alt,
            'title' => $title,
        ),
        'rotulo_foto_detalle_taller' => $rotulo,
    );
}

/*
 * Preparar galerías.
 *
 * Modal: máximo cuatro fotografías.
 * Vista individual: todas las fotografías.
 */
$fotos_modal = array_slice( $fotos, 0, 4 );

$diapositivas = array_chunk( $fotos, 4 );

$total = count( $diapositivas );

?>

<section class="seccion-detalle-taller" aria-labelledby="titulo-detalle-taller">

    <div class="container">

        <header class="encabezado-seccion">
            <h2 id="titulo-detalle-taller">
                <?php echo esc_html( $titulo_detalle ); ?>
            </h2>
        </header>

        <div class="d-flex flex-column flex-md-row align-items-start detalle-contenido">

            <?php if ( has_post_thumbnail( $post_id ) ) : ?>

                <?php
                echo get_the_post_thumbnail(
                    $post_id,
                    'large',
                    array(
                        'class'    => 'detalle-imagen',
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                    )
                );
                ?>

            <?php endif; ?>

            <div class="detalle-texto">
                <?php the_content(); ?>
            </div>

        </div>

    </div>

</section>

<?php if ( $es_modal && ! empty( $fotos_modal ) ) : ?>

    <section
        class="seccion-detalle-galeria seccion-detalle-galeria-modal"
        aria-labelledby="titulo-detalle-galeria"
    >

        <h2 id="titulo-detalle-galeria" class="visually-hidden">
            <?php echo esc_html( $titulo_galeria ); ?>
        </h2>

        <div class="container">

            <div
                class="galeria-mosaico"
                aria-label="<?php echo esc_attr( $titulo_galeria ); ?>"
            >

                <?php foreach ( $fotos_modal as $pieza ) :

                    $foto = $pieza['foto_detalle_taller'];

                    $rotulo = ! empty( $pieza['rotulo_foto_detalle_taller'] )
                        ? $pieza['rotulo_foto_detalle_taller']
                        : ( $foto['title'] ?? '' );

                    $alt_foto = ! empty( $foto['alt'] )
                        ? $foto['alt']
                        : $rotulo;

                ?>

                    <figure
                        class="galeria-mosaico-pieza"
                        data-rotulo="<?php echo esc_attr( $rotulo ); ?>"
                    >

                        <img
                            class="img-fluid"
                            src="<?php echo esc_url( $foto['url'] ); ?>"
                            alt="<?php echo esc_attr( $alt_foto ); ?>"
                            loading="lazy"
                            decoding="async"
                        >

                    </figure>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

<?php elseif ( ! $es_modal && $total > 0 ) : ?>

    <section
        class="seccion-detalle-galeria"
        aria-labelledby="titulo-detalle-galeria"
    >

        <h2 id="titulo-detalle-galeria" class="visually-hidden">
            <?php echo esc_html( $titulo_galeria ); ?>
        </h2>

        <div class="container">

            <div
                class="carrusel-galeria"
                role="region"
                aria-roledescription="carrusel"
                aria-label="<?php echo esc_attr( $titulo_galeria ); ?>"
            >

                <div class="galeria-carrusel">

                    <?php foreach ( $diapositivas as $i => $piezas ) : ?>

                        <div
                            class="galeria-carrusel-diapositiva"
                            role="group"
                            aria-roledescription="diapositiva"
                            aria-label="<?php echo esc_attr( ( $i + 1 ) . ' de ' . $total ); ?>"
                        >

                            <div class="galeria-mosaico">

                                <?php foreach ( $piezas as $pieza ) :

                                    $foto = $pieza['foto_detalle_taller'];

                                    $rotulo = ! empty( $pieza['rotulo_foto_detalle_taller'] )
                                        ? $pieza['rotulo_foto_detalle_taller']
                                        : ( $foto['title'] ?? '' );

                                    $alt_foto = ! empty( $foto['alt'] )
                                        ? $foto['alt']
                                        : $rotulo;

                                ?>

                                    <figure
                                        class="galeria-mosaico-pieza"
                                        data-rotulo="<?php echo esc_attr( $rotulo ); ?>"
                                    >

                                        <img
                                            class="img-fluid"
                                            src="<?php echo esc_url( $foto['url'] ); ?>"
                                            alt="<?php echo esc_attr( $alt_foto ); ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >

                                    </figure>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="carrusel-controles">

                    <button
                        class="carrusel-flecha carrusel-flecha-anterior"
                        type="button"
                        aria-label="Mosaico anterior"
                    >
                        <span class="bi bi-arrow-left" aria-hidden="true"></span>
                    </button>

                    <div class="carrusel-posicion" aria-live="polite">

                        <div class="carrusel-puntos" aria-hidden="true">

                            <?php for ( $i = 0; $i < $total; $i++ ) : ?>

                                <span<?php echo 0 === $i ? ' class="esta-activo"' : ''; ?>></span>

                            <?php endfor; ?>

                        </div>

                        <span class="carrusel-contador">
                            <?php echo esc_html( '1 de ' . $total ); ?>
                        </span>

                    </div>

                    <button
                        class="carrusel-flecha carrusel-flecha-siguiente"
                        type="button"
                        aria-label="Mosaico siguiente"
                    >
                        <span class="bi bi-arrow-right" aria-hidden="true"></span>
                    </button>

                </div>

            </div>

        </div>

    </section>

<?php endif; ?>
