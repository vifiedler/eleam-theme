<?php
/**
 * Talleres y modal de detalle de Actividades.
 *
 * @package eleam-theme
 */

defined( 'ABSPATH' ) || exit;

$talleres = new WP_Query(
    array(
        'post_type'      => 'post',
        'category_name'  => 'talleres',
        'posts_per_page' => 4,
        'orderby'        => array(
            'date' => 'DESC',
            'ID'   => 'DESC',
        ),
    )
);

if ( $talleres->have_posts() ) :

    $ids = wp_list_pluck( $talleres->posts, 'ID' );
    ?>

    <section
        class="seccion-talleres"
        aria-labelledby="titulo-talleres"
    >

        <div class="container">

            <header class="encabezado-seccion">

                <h2 id="titulo-talleres">
                    <?php echo esc_html( eleam_interior_texto( 'titulo_seccion_3actividades' ) ); ?>
                </h2>

            </header>

            <!-- 1) Radios -->

            <?php foreach ( $ids as $n => $id ) : ?>

                <input
                    type="radio"
                    name="taller"
                    id="taller-<?php echo (int) $id; ?>"
                    class="taller-radio visually-hidden"
                    <?php echo 0 === $n ? ' checked' : ''; ?>
                >

            <?php endforeach; ?>

            <!-- 2) Botones -->

            <div class="d-grid talleres-botones">

                <?php foreach ( $ids as $id ) : ?>

                    <label
                        for="taller-<?php echo (int) $id; ?>"
                        class="taller-boton"
                    >
                        <?php echo esc_html( get_the_title( $id ) ); ?>
                    </label>

                <?php endforeach; ?>

            </div>

            <!-- 3) Paneles -->

            <?php
            while ( $talleres->have_posts() ) :
                $talleres->the_post();
                ?>

                <div class="flex-column flex-md-row taller-panel panel-<?php the_ID(); ?>">

                    <?php if ( has_post_thumbnail() ) : ?>

                        <?php
                        the_post_thumbnail(
                            'large',
                            array(
                                'class'   => 'taller-imagen',
                                'loading' => 'lazy',
                            )
                        );
                        ?>

                    <?php endif; ?>

                    <div class="d-flex flex-column taller-contenido">

                        <h3 class="taller-titulo">
                            <?php the_title(); ?>
                        </h3>

                        <p>
                            <?php echo esc_html( get_the_excerpt() ); ?>
                        </p>

                        <button
                            type="button"
                            class="link-ver-mas taller-ver-mas"
                            data-post-id="<?php the_ID(); ?>"
                            aria-label="<?php echo esc_attr( 'Ver detalles de ' . get_the_title() ); ?>"
                        >

                            <?php esc_html_e( 'Ver más', 'eleam' ); ?>

                            <i
                                class="bi bi-arrow-right-short"
                                aria-hidden="true"
                            ></i>

                        </button>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    </section>

    <!-- MODAL DETALLE TALLER -->

    <div
        class="modal fade modal-detalle-taller"
        id="modal-detalle-taller"
        tabindex="-1"
        role="dialog"
        aria-labelledby="modal-detalle-taller-titulo"
        aria-hidden="true"
    >

        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h2
                        class="modal-title fs-5"
                        id="modal-detalle-taller-titulo"
                    >
                        Detalle del taller
                    </h2>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar"
                    ></button>

                </div>

                <div
                    class="modal-body"
                    id="modal-detalle-taller-contenido"
                >

                    <div class="text-center py-5">
                        Selecciona un taller para consultar su información.
                    </div>

                </div>

            </div>

        </div>

    </div>

    <?php
endif;

wp_reset_postdata();
?>
