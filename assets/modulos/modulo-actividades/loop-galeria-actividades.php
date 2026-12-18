<?php
/**
 * Galería de actividades: mosaico y carrusel.
 *
 * @package eleam-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * Recuperar y validar galería de actividades.
 *
 * Se descartan las filas que no tengan una imagen válida.
 */

$galeria = function_exists( 'get_field' )
    ? get_field( 'galeria_actividades' )
    : array();

$galeria = is_array( $galeria ) ? $galeria : array();

$galeria = array_filter(
    $galeria,
    function ( $fila ) {

        return (
            is_array( $fila )
            && isset( $fila['imagen_actividades_galeria'] )
            && is_array( $fila['imagen_actividades_galeria'] )
            && ! empty( $fila['imagen_actividades_galeria']['url'] )
        );
    }
);

$galeria = array_values( $galeria );

$diapositivas = array_chunk( $galeria, 4 );

$total = count( $diapositivas );
?>

<?php if ( $total > 0 ) : ?>

    <section
        class="seccion-momentos"
        aria-labelledby="titulo-momentos"
    >

        <div class="container">

            <header class="encabezado-seccion">

                <h2 id="titulo-momentos">
                    <?php echo esc_html( eleam_interior_texto( 'titulo_seccion_2_actividades' ) ); ?>
                </h2>

            </header>

            <div
                id="carrusel-momentos"
                class="carrusel-galeria"
                role="region"
                aria-roledescription="carrusel"
                aria-label="<?php echo esc_attr( eleam_interior_texto( 'titulo_seccion_2_actividades' ) ); ?>"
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

                                <?php foreach ( $piezas as $j => $pieza ) : ?>

                                    <?php
                                    $imagen = $pieza['imagen_actividades_galeria'];

                                    $rotulo = ! empty( $pieza['nombre_actividad'] )
                                        ? $pieza['nombre_actividad']
                                        : '';

                                    $descripcion = ! empty( $pieza['descripcion_actividad_foto'] )
                                        ? $pieza['descripcion_actividad_foto']
                                        : '';
                                    ?>

                                    <figure
                                        class="galeria-mosaico-pieza<?php echo 0 === $j ? ' galeria-mosaico-pieza-descripcion' : ''; ?>"
                                        data-rotulo="<?php echo esc_attr( $rotulo ); ?>"
                                        tabindex="0"
                                    >

                                        <img
                                            class="img-fluid"
                                            src="<?php echo esc_url( $imagen['url'] ); ?>"
                                            alt="<?php echo esc_attr( $imagen['alt'] ?? '' ); ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >

                                        <figcaption class="galeria-mosaico-pie">
                                            <?php echo esc_html( $descripcion ); ?>
                                        </figcaption>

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
