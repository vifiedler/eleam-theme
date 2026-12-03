<?php
/**
 * Detalle reutilizable de un taller.
 *
 * Se utiliza tanto en la vista individual como en la modal de Actividades.
 */

$titulo_detalle = get_field( 'titulo_seccion_detalle_taller' ) ?: get_the_title();
$titulo_galeria = get_field( 'titulo_galeria_detalle_taller' ) ?: __( 'Galería del taller', 'eleam' );

$fotos = array_values(
    array_filter(
        get_field( 'galeria_detalle_taller' ) ?: array(),
        function ( $fila ) {
            return is_array( $fila )
                && ! empty( $fila['foto_detalle_taller'] )
                && is_array( $fila['foto_detalle_taller'] );
        }
    )
);

$diapositivas = array_chunk( $fotos, 4 );
$total        = count( $diapositivas );
?>

<section class="seccion-detalle-taller" aria-labelledby="titulo-detalle-taller">
    <div class="container">
        <header class="encabezado-seccion">
            <h2 id="titulo-detalle-taller"><?php echo esc_html( $titulo_detalle ); ?></h2>
        </header>

        <div class="d-flex flex-column flex-md-row align-items-start detalle-contenido">
            <?php if ( has_post_thumbnail() ) : ?>
                <?php
                the_post_thumbnail(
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

<?php if ( $total ) : ?>
<section class="seccion-detalle-galeria" aria-labelledby="titulo-detalle-galeria">
    <h2 id="titulo-detalle-galeria" class="visually-hidden">
        <?php echo esc_html( $titulo_galeria ); ?>
    </h2>

    <div class="container">
        <div
            id="carrusel-detalle"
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
                                $foto       = $pieza['foto_detalle_taller'];
                                $rotulo     = $pieza['rotulo_foto_detalle_taller'] ?: ( $foto['title'] ?? '' );
                                $alt_foto   = ! empty( $foto['alt'] ) ? $foto['alt'] : $rotulo;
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
                    <span class="carrusel-contador"><?php echo esc_html( '1 de ' . $total ); ?></span>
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