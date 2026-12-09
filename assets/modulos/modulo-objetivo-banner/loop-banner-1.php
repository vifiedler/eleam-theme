este es el loop del banner del objetivo
<?php
/** Banner de contribución específico de la página Inicio, administrado con SCF. */
defined('ABSPATH') || exit;

$titulo   = eleam_inicio_texto('titulo_del_banner1');
$texto    = eleam_inicio_texto('descripcion_banner1');
$boton    = eleam_inicio_enlace('boton_enlace_banner1', '/contribuye/', 'Contribuye');
$items    = function_exists('get_field') ? get_field('punto1') : [];  
$items    = function_exists('get_field') ? get_field('punto2') : [];  
$items    = function_exists('get_field') ? get_field('punto3') : [];  
$imagen   = function_exists('get_field') ? get_field('imagen_banner1') : null; 
$epigrafe = eleam_inicio_texto('epigrafe_banner') ?: 'ROPA DE CAMA Y DESCANSO';

if ($titulo === '' && $texto === '') {
    return;
}
?>
Y LO QUE ESTÄ ACA LO MUESTRA?
<section class="banner-contribucion wp-block-group" aria-labelledby="titulo-contribucion-inicio">
    <div class="contenedor-contenido wp-block-columns are-vertically-aligned-center">
        
        <div class="banner-contribucion__contenido wp-block-column is-vertically-aligned-center">
            <?php if ($titulo !== ''): ?>
                <h2 id="titulo-contribucion-inicio" class="wp-block-heading">
                    <?php echo esc_html($titulo); ?>
                </h2>
            <?php endif; ?>

            <?php if ($texto !== ''): ?>
                <p class="banner-contribucion__texto">
                    <?php echo esc_html($texto); ?>
                </p>
            <?php endif; ?>

            <ul class="banner-contribucion__lista wp-block-list">
                <?php if (!empty($items) && is_array($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <li><?php echo esc_html($item['texto_item']); ?></li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>Sábanas de algodón</li>
                    <li>Cubrecamas térmicos</li>
                    <li>Almohadas ergonómicas</li>
                <?php endif; ?>
            </ul>

            <div class="wp-block-buttons">
                <div class="wp-block-button">
                    <?php eleam_inicio_boton($boton, 'boton-primario wp-block-button__link wp-element-button'); ?>
                </div>
            </div>
        </div>

        <div class="banner-contribucion__media wp-block-column is-vertically-aligned-center">
            <figure class="banner-contribucion__tarjeta-imagen wp-block-image">
                <?php if (!empty($imagen)): ?>
                    <?php echo wp_get_attachment_image(is_array($imagen) ? $imagen['ID'] : $imagen, 'large', false, ['class' => 'banner-contribucion__img']); ?>
                <?php else: ?>
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/ilustracion-cama.svg'); ?>" alt="<?php echo esc_attr($epigrafe); ?>" class="banner-contribucion__img">
                <?php endif; ?>
                
                <?php if ($epigrafe !== ''): ?>
                    <figcaption class="banner-contribucion__epigrafe wp-element-caption">
                        <?php echo esc_html($epigrafe); ?>
                    </figcaption>
                <?php endif; ?>
            </figure>
        </div>

    </div>
</section>