<?php
/** Banner de contribución específico de la página Inicio, administrado con SCF. */
defined('ABSPATH') || exit;

$titulo   = eleam_inicio_texto('titulo_del_banner1');
$texto    = eleam_inicio_texto('descripcion_banner1');
$boton    = eleam_inicio_enlace('boton_enlace_banner1', '/contribuye/', 'Contribuye');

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

<!-- 1. Franja exterior color crema -->
<section class="eleam-aporte-franja" aria-labelledby="titulo-contribucion-inicio">
    
    <!-- 2. Caja blanca interior (usa .container de Bootstrap) -->
    <div class="container eleam-aporte-tarjeta">
        <div class="row align-items-center">
            
            <div class="col-md-7">
                <?php if ($titulo !== ''): ?>
                    <h2 id="titulo-contribucion-inicio" class="eleam-aporte__encabezado wp-block-heading">
                        <?php echo esc_html($titulo); ?>
                    </h2>
                <?php endif; ?>

                <?php if ($texto !== ''): ?>
                    <p class="eleam-aporte__bajada">
                        <?php echo esc_html($texto); ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($items)): ?>
                    <ul class="eleam-aporte__beneficios wp-block-list">
                        <?php foreach ($items as $item): ?>
                            <li class="eleam-aporte__beneficio-item"><?php echo esc_html($item); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="eleam-aporte__accion wp-block-buttons">
                    <div class="wp-block-button">
                        <?php eleam_inicio_boton($boton, 'eleam-aporte__cta wp-block-button__link wp-element-button'); ?>
                    </div>
                </div>
            </div>

            <!-- 3. Caja beige derecha con ilustración -->
            <div class="col-md-5">
                <figure class="eleam-aporte__ilustracion-caja wp-block-image">
                    <?php if (!empty($imagen)): ?>
                        <?php echo wp_get_attachment_image(is_array($imagen) ? $imagen['ID'] : $imagen, 'large', false, ['class' => 'eleam-aporte__ilustracion-img']); ?>
                    <?php endif; ?>
                    
                    <?php if ($epigrafe !== ''): ?>
                        <figcaption class="eleam-aporte__pie-foto wp-element-caption">
                            <?php echo esc_html($epigrafe); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>

        </div>
    </div>
</section>