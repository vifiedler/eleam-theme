<?php
/**
 * Detalle de un taller (entradas de la categoría "talleres").
 * Replica actividades-detalle.html.
 *
 * Grupo SCF "ELEAM | Detalle de talleres (entradas)":
 * - titulo_seccion_detalle_taller (texto)
 * - titulo_galeria_detalle_taller (texto)
 * - galeria_detalle_taller (repetidor)
 *   - foto_detalle_taller             (imagen, array)
 *   - rotulo_foto_detalle_taller      (texto)
 *   - descripcion_foto_detalle_taller (área de texto)
 *
 * Hero: el de la página Actividades. Imagen destacada → bloque de detalle.
 * Contenido de la entrada → texto del bloque de detalle.
 *
 * @package eleam-theme
 */

$titulo_detalle = get_field( 'titulo_seccion_detalle_taller' ) ?: get_the_title();
$titulo_galeria = get_field( 'titulo_galeria_detalle_taller' ) ?: __( 'Galería del taller', 'eleam' );

// Galería: solo filas con foto, agrupadas de a 4 por mosaico.
$fotos = array_values(
	array_filter(
		get_field( 'galeria_detalle_taller' ) ?: array(),
		function ( $fila ) {
			return is_array( $fila['foto_detalle_taller'] );
		}
	)
);
$diapositivas = array_chunk( $fotos, 4 );
$total        = count( $diapositivas );
?>

<?php
// Hero: el mismo de la página Actividades (campos del grupo "Hero de páginas interiores").
$pagina_actividades = get_page_by_path( 'actividades' );
$id_actividades     = $pagina_actividades ? $pagina_actividades->ID : 0;
$hero_titulo        = $id_actividades ? ( get_field( 'titulo_pagina', $id_actividades ) ?: get_the_title( $id_actividades ) ) : '';
$hero_bajada        = $id_actividades ? get_field( 'bajada_texto', $id_actividades ) : '';
$hero_imagen        = $id_actividades ? get_field( 'imagen_pagina', $id_actividades ) : null;
?>
<?php if ( $id_actividades ) : ?>
<section class="hero-interior" aria-labelledby="titulo-pagina">
	<div class="container-fluid contenedor-amplio">
		<div class="row">
			<div class="col-md-6 hero-interior-texto">
				<h1 id="titulo-pagina"><?php echo esc_html( $hero_titulo ); ?></h1>
				<p><?php echo esc_html( $hero_bajada ); ?></p>
			</div>
			<?php if ( is_array( $hero_imagen ) ) : ?>
			<div class="col-md-6">
				<img src="<?php echo esc_url( $hero_imagen['url'] ); ?>" alt="<?php echo esc_attr( $hero_imagen['alt'] ); ?>" class="img-fluid hero-interior-imagen">
			</div>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="seccion-detalle-taller" aria-labelledby="titulo-detalle-taller">
	<div class="container">
		<header class="encabezado-seccion">
			<h2 id="titulo-detalle-taller"><?php echo esc_html( $titulo_detalle ); ?></h2>
		</header>

		<div class="d-flex flex-column flex-md-row align-items-start detalle-contenido">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'large', array( 'class' => 'detalle-imagen', 'loading' => 'lazy' ) ); ?>
			<?php endif; ?>
			<div class="detalle-texto">
				<?php the_content(); ?>
			</div>
		</div>
	</div>
</section>

<?php if ( $total ) : ?>
<?php get_template_part( 'template-parts/content', 'taller-detalle' ); ?>
<?php endif; ?>
