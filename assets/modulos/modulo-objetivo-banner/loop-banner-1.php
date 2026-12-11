<?php
/** Banner de contribución específico de la página Inicio, administrado con SCF. */
defined('ABSPATH') || exit;

$titulo   = eleam_inicio_texto('titulo_del_banner1');
$texto    = eleam_inicio_texto('descripcion_banner1');
$boton    = eleam_inicio_enlace('boton_enlace_banner1', '/contribuye/', 'Contribuye');

// Obtenemos los 3 campos individuales de SCF y filtramos los que estén vacíos
$items = array_filter([
    eleam_inicio_texto('punto1'),
    eleam_inicio_texto('punto2'),
    eleam_inicio_texto('punto3'),
]);

$imagen   = function_exists('get_field') ? get_field('imagen_banner1') : null; 
$epigrafe = eleam_inicio_texto('epigrafe_banner') ?: 'ROPA DE CAMA Y DESCANSO';

if ($titulo === '' && $texto === '') {
    return;
}
?>

<section class="seccion container banner-contribucion" aria-labelledby="titulo-contribucion-inicio">
    <div class="row align-items-center">
        
        <div class="col-md-7">
            <?php if ($titulo !== ''): ?>
                <h2 id="titulo-contribucion-inicio" class="banner-contribucion__titulo wp-block-heading">
                    <?php echo esc_html($titulo); ?>
                </h2>
            <?php endif; ?>

            <?php if ($texto !== ''): ?>
                <p class="banner-contribucion__texto">
                    <?php echo esc_html($texto); ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($items)): ?>
                <ul class="banner-contribucion__lista wp-block-list">
                    <?php foreach ($items as $item): ?>
                        <li class="banner-contribucion__item"><?php echo esc_html($item); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="wp-block-buttons">
                <div class="wp-block-button">
                    <?php eleam_inicio_boton($boton, 'banner-contribucion__boton wp-block-button__link wp-element-button'); ?>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <figure class="banner-contribucion__tarjeta-imagen wp-block-image">
                <?php if (!empty($imagen)): ?>
                    <?php echo wp_get_attachment_image(is_array($imagen) ? $imagen['ID'] : $imagen, 'large', false, ['class' => 'banner-contribucion__img']); ?>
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