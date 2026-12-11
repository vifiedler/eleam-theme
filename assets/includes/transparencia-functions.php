<?php
/** Funciones específicas para los loops de Transparencia. */
defined('ABSPATH') || exit;

/** Campos SCF. No declarar falsos reemplazos globales para get_field(). */
function eleam_transparencia_campo($nombre, $post_id = false, $defecto = '') {
    if (!function_exists('get_field')) {
        return $defecto;
    }
    $valor = $post_id ? get_field($nombre, $post_id) : get_field($nombre);
    return ($valor === null || $valor === false || $valor === '') ? $defecto : $valor;
}

function eleam_transparencia_texto($nombre, $post_id = false, $defecto = '') {
    $valor = eleam_transparencia_campo($nombre, $post_id, $defecto);
    return is_scalar($valor) ? trim((string) $valor) : $defecto;
}

function eleam_transparencia_filas($nombre, $post_id = false) {
    $filas = eleam_transparencia_campo($nombre, $post_id, array());
    return is_array($filas) ? array_values(array_filter($filas, 'is_array')) : array();
}

/** Imágenes de SCF: ID de adjunto, array o URL, usando el helper ya cargado en el tema. */
function eleam_transparencia_imagen($imagen, $clases = 'tarjeta-imagen', $alt = '', $tamano = 'medium_large', $carga = 'lazy') {
    if (!function_exists('eleam_inicio_imagen')) {
        return '';
    }
    return eleam_inicio_imagen($imagen, $clases, $alt, $tamano, $carga);
}

/** URL de un PDF administrado en SCF. Soporta el formato archivo: ID, URL o array. */
function eleam_transparencia_archivo_url($archivo) {
    if (is_array($archivo)) {
        $archivo = !empty($archivo['url']) ? $archivo['url'] : (isset($archivo['ID']) ? $archivo['ID'] : (isset($archivo['id']) ? $archivo['id'] : ''));
    }
    if (is_numeric($archivo) && (int) $archivo > 0) {
        $archivo = wp_get_attachment_url((int) $archivo);
    }
    if (!is_string($archivo) || trim($archivo) === '') {
        return '';
    }
    return esc_url_raw($archivo);
}

/** Fecha SCF, que puede retornar Ymd, Y-m-d o d/m/Y. */
function eleam_transparencia_fecha($valor) {
    if (!is_scalar($valor) || trim((string) $valor) === '') {
        return '';
    }
    $valor = trim((string) $valor);
    foreach (array('Ymd', 'Y-m-d', 'd/m/Y') as $formato) {
        $fecha = DateTimeImmutable::createFromFormat('!' . $formato, $valor);
        if ($fecha instanceof DateTimeImmutable && $fecha->format($formato) === $valor) {
            return $fecha->format('d/m/Y');
        }
    }
    return $valor;
}

/** Monto CLP sin decimales y sin inventar ceros para valores no disponibles. */
function eleam_transparencia_monto($valor) {
    if (!is_scalar($valor) || $valor === '') {
        return '';
    }
    $numero = str_replace(array('.', ' ', '$'), '', (string) $valor);
    return preg_match('/^-?\\d+$/', $numero) ? '$' . number_format((int) $numero, 0, ',', '.') : '';
}

/** Renderiza una tarjeta del directorio de Fundación, con fotografía opcional. */
function eleam_transparencia_tarjeta_directorio($fila, $destacada = false) {
    $nombre = isset($fila['nombre_directorio_fundacion']) ? trim((string) $fila['nombre_directorio_fundacion']) : '';
    $cargo = isset($fila['cargo_directorio_fundacion']) ? trim((string) $fila['cargo_directorio_fundacion']) : '';
    $detalle = isset($fila['detalle_directorio_fundacion']) ? trim((string) $fila['detalle_directorio_fundacion']) : '';
    if ($nombre === '') {
        return;
    }
    $imagen = eleam_transparencia_imagen(isset($fila['foto_directorio_fundacion']) ? $fila['foto_directorio_fundacion'] : null, 'img-fluid card-img-top tarjeta-imagen', 'Retrato de ' . $nombre);
    ?>
    <article class="card tarjeta tarjeta-directorio<?php echo $destacada ? ' tarjeta-directorio-destacada' : ''; ?>">
        <?php if ($imagen !== ''): ?>
            <?php echo $imagen; // HTML generado por wp_get_attachment_image()/helper interno. ?>
        <?php else: ?>
            <div class="transparencia-retrato-vacio" aria-hidden="true"><span class="bi bi-person"></span></div>
        <?php endif; ?>
        <div class="card-body">
            <h3><?php echo esc_html($nombre); ?></h3>
            <?php if ($cargo !== ''): ?><p><?php echo esc_html($cargo); ?></p><?php endif; ?>
            <?php if ($detalle !== ''): ?><small class="texto-secundario"><?php echo esc_html($detalle); ?></small><?php endif; ?>
        </div>
    </article>
    <?php
}

/** Obtener registros públicos para la tabla y su CSV. */
function eleam_transparencia_transferencias($post_id = false) {
    return eleam_transparencia_filas('tabla_transferencias', $post_id);
}

/** Sanitización de celdas CSV para impedir ejecución de fórmulas en hojas de cálculo. */
function eleam_transparencia_csv_seguro($valor) {
    $texto = is_scalar($valor) ? trim((string) $valor) : '';
    if (preg_match('/^[\\s]*[=+@\\-]/u', $texto)) {
        $texto = "'" . $texto;
    }
    return $texto;
}

/** Descarga CSV real desde SCF; no crea ni administra archivos en el servidor. */
function eleam_transparencia_descargar_csv() {
    $id = isset($_GET['pagina']) ? absint(wp_unslash($_GET['pagina'])) : 0;
    $pagina = $id ? get_post($id) : null;
    if (!($pagina instanceof WP_Post) || $pagina->post_type !== 'page' || $pagina->post_status !== 'publish' || get_page_template_slug($id) !== 'page-transparencia.php') {
        wp_die(esc_html__('Registro no disponible.', 'eleam-theme'), '', array('response' => 404));
    }
    $filas = eleam_transparencia_transferencias($id);
    if (!$filas) {
        wp_die(esc_html__('No hay transferencias registradas para descargar.', 'eleam-theme'), '', array('response' => 404));
    }
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="transferencias-eleam.csv"');
    $salida = fopen('php://output', 'w');
    if (!$salida) {
        wp_die(esc_html__('No fue posible generar el CSV.', 'eleam-theme'));
    }
    fwrite($salida, "\xEF\xBB\xBF");
    fputcsv($salida, array('Código Proyecto', 'Programa', 'N.º Transferencia', 'Fecha', 'Monto CLP', 'Período', 'Estado'), ';', '"', '');
    foreach ($filas as $fila) {
        fputcsv($salida, array(
            eleam_transparencia_csv_seguro(isset($fila['codigo_proyecto_transferencia']) ? $fila['codigo_proyecto_transferencia'] : ''),
            eleam_transparencia_csv_seguro(isset($fila['programa_transferencia']) ? $fila['programa_transferencia'] : ''),
            eleam_transparencia_csv_seguro(isset($fila['numero_transferencia']) ? $fila['numero_transferencia'] : ''),
            eleam_transparencia_csv_seguro(eleam_transparencia_fecha(isset($fila['fecha_transferencia']) ? $fila['fecha_transferencia'] : '')),
            eleam_transparencia_csv_seguro(isset($fila['monto_transferencia']) ? $fila['monto_transferencia'] : ''),
            eleam_transparencia_csv_seguro(isset($fila['periodo_transferencia']) ? $fila['periodo_transferencia'] : ''),
            eleam_transparencia_csv_seguro(isset($fila['estado_transferencia']) ? $fila['estado_transferencia'] : ''),
        ), ';', '"', '');
    }
    fclose($salida);
    exit;
}
add_action('admin_post_eleam_transparencia_csv', 'eleam_transparencia_descargar_csv');
add_action('admin_post_nopriv_eleam_transparencia_csv', 'eleam_transparencia_descargar_csv');

/** Estilos locales para estados vacíos y tarjetas de Transparencia. */
function eleam_transparencia_encolar_css() {
    if (!is_page_template('page-transparencia.php')) {
        return;
    }
    $ruta = '/assets/librerias/css/transparencia.css';
    wp_enqueue_style('eleam-transparencia', get_template_directory_uri() . $ruta, array('componentes-css'), file_exists(get_template_directory() . $ruta) ? (string) filemtime(get_template_directory() . $ruta) : null);
}
add_action('wp_enqueue_scripts', 'eleam_transparencia_encolar_css', 30);

/**
 * Sección "En qué se usan los recursos".
 * Uso en page-transparencia.php: eleam_transparencia_gastos();
 * Se puede editar con SCF: repetidor "tabla_gastos" (categoria_gasto, monto_gasto, detalle_gasto)
 * y texto "periodo_gastos". Si el repetidor está vacío se muestran las cifras de abajo.
 */
function eleam_transparencia_gastos($post_id = false) {
    $filas = eleam_transparencia_filas('tabla_gastos', $post_id);
    $periodo = eleam_transparencia_texto('periodo_gastos', $post_id);
    if (!$filas) {
        $periodo = 'diciembre 2025 y enero, marzo, abril, mayo y junio 2026';
        $filas = array(
            array('categoria_gasto' => 'Alimentación', 'monto_gasto' => 6526928, 'detalle_gasto' => 'Pan, leche, avena, mermeladas, arroz, fideos, jugos y postres.'),
            array('categoria_gasto' => 'Aseo y limpieza', 'monto_gasto' => 4116965, 'detalle_gasto' => 'Cloro, lavaloza, detergente, papel higiénico, traperos y bolsas de basura.'),
            array('categoria_gasto' => 'Pañales y cuidado personal', 'monto_gasto' => 404678, 'detalle_gasto' => 'Pañales y otros artículos de higiene para los residentes.'),
            array('categoria_gasto' => 'Insumos médicos', 'monto_gasto' => 367591, 'detalle_gasto' => 'Gasas, suero fisiológico, apósitos y lancetas.'),
            array('categoria_gasto' => 'Menaje de cocina', 'monto_gasto' => 224990, 'detalle_gasto' => 'Una licuadora para la cocina del hogar.'),
        );
    }

    $gastos = array();
    foreach ($filas as $fila) {
        $nombre = isset($fila['categoria_gasto']) ? trim((string) $fila['categoria_gasto']) : '';
        $monto = isset($fila['monto_gasto']) ? (int) str_replace(array('.', ' ', '$'), '', (string) $fila['monto_gasto']) : 0;
        if ($nombre !== '' && $monto > 0) {
            $gastos[] = array($nombre, $monto, isset($fila['detalle_gasto']) ? trim((string) $fila['detalle_gasto']) : '');
        }
    }
    $total = array_sum(array_column($gastos, 1));
    if (!$total) {
        return;
    }

    $colores = array(
        'var(--eleam-azul)',
        'var(--eleam-verde)',
        'color-mix(in srgb, var(--eleam-azul) 55%, white)',
        'color-mix(in srgb, var(--eleam-verde) 50%, white)',
        'color-mix(in srgb, var(--eleam-azul) 25%, white)',
    );
    $iconos = array('bi-basket', 'bi-droplet', 'bi-heart', 'bi-bandaid', 'bi-cup-hot');
    $tramos = array();
    $inicio = 0;
    foreach ($gastos as $i => $gasto) {
        $fin = $inicio + $gasto[1] * 100 / $total;
        $tramos[] = sprintf('%s %.2F%% %.2F%%', $colores[$i % 5], $inicio, $fin);
        $inicio = $fin;
    }
    ?>
    <section id="gastos" class="transparencia-gastos py-5">
        <div class="container">
            <h2>¿En qué se usan los recursos?</h2>
            <?php if ($periodo !== ''): ?>
                <p>Compras con factura incluidas en las rendiciones de <?php echo esc_html($periodo); ?>.</p>
            <?php endif; ?>

            <div class="transparencia-gastos-resumen">
                <div class="transparencia-dona" style="background: conic-gradient(<?php echo esc_attr(implode(', ', $tramos)); ?>);" aria-hidden="true">
                    <div><strong><?php echo esc_html(eleam_transparencia_monto($total)); ?></strong><span>en compras rendidas</span></div>
                </div>
                <ul class="transparencia-gastos-leyenda">
                    <?php foreach ($gastos as $i => $gasto): ?>
                        <li>
                            <i style="background: <?php echo esc_attr($colores[$i % 5]); ?>;"></i>
                            <span><?php echo esc_html($gasto[0]); ?></span>
                            <strong><?php echo esc_html(number_format($gasto[1] * 100 / $total, 1, ',', '.')); ?>%</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="transparencia-gastos-tarjetas">
                <?php foreach ($gastos as $i => $gasto): ?>
                    <article class="card tarjeta">
                        <div class="card-body">
                            <span class="bi <?php echo esc_attr($iconos[$i % 5]); ?>" aria-hidden="true"></span>
                            <strong><?php echo esc_html(eleam_transparencia_monto($gasto[1])); ?></strong>
                            <h3><?php echo esc_html($gasto[0]); ?></h3>
                            <?php if ($gasto[2] !== ''): ?><p><?php echo esc_html($gasto[2]); ?></p><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="transparencia-gastos-nota">Incluye solo compras con factura. No considera remuneraciones, honorarios, servicios básicos ni otros gastos, por lo que no representa el costo total de funcionamiento del hogar.</p>
        </div>
    </section>
    <?php
}
