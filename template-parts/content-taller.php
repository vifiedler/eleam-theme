
<?php
/**
 * Detalle de un taller.
 *
 * @package eleam-theme
 */

/*
 * Recuperar los campos del hero de la página Actividades.
 */
$pagina_actividades = get_page_by_path( 'actividades' );

$id_actividades = $pagina_actividades
	? (int) $pagina_actividades->ID
	: 0;

$hero_titulo = '';
$hero_bajada = '';
$hero_imagen = null;

if ( $id_actividades ) {

	$hero_titulo = get_field( 'titulo_pagina', $id_actividades )
		?: get_the_title( $id_actividades );

	$hero_bajada = get_field( 'bajada_texto', $id_actividades );
	$hero_imagen = get_field( 'imagen_pagina', $id_actividades );
}
?>

<?php if ( $id_actividades ) : ?>

	<section class="hero-interior" aria-labelledby="titulo-pagina">

		<div class="container-fluid contenedor-amplio">
			<div class="row">

				<div class="col-md-6 hero-interior-texto">
					<h1 id="titulo-pagina">
						<?php echo esc_html( $hero_titulo ); ?>
					</h1>

					<p>
						<?php echo esc_html( $hero_bajada ); ?>
					</p>
				</div>

				<?php if ( is_array( $hero_imagen ) && ! empty( $hero_imagen['url'] ) ) : ?>

					<div class="col-md-6">
						<img
							src="<?php echo esc_url( $hero_imagen['url'] ); ?>"
							alt="<?php echo esc_attr( $hero_imagen['alt'] ?? '' ); ?>"
							class="img-fluid hero-interior-imagen"
						>
					</div>

				<?php endif; ?>

			</div>
		</div>

	</section>

<?php endif; ?>

<?php
/*
 * Contenido reutilizable del taller.
 */
get_template_part( 'template-parts/content', 'taller-detalle' );
?>
