<?php
/**
 * Calendario litúrgico de Chile para la línea de tiempo de Capellanía.
 * Fuente: Conferencia Episcopal de Chile (Iglesia.cl).
 * El tema normaliza HTML en PHP, guarda caché en WordPress y usa JSON local como respaldo.
 * No modifica ni escribe en los archivos del núcleo de WordPress.
 *
 * @package eleam-theme
 */
defined('ABSPATH') || exit;

/** Año civil en Chile, independiente de la zona horaria configurada en el servidor. */
function eleam_calendario_liturgico_anio_actual() {
    return (int) (new DateTimeImmutable('now', new DateTimeZone('America/Santiago')))->format('Y');
}

/** Solo fechas ISO auténticas; admite además el valor Ymd que devuelve SCF. */
function eleam_calendario_liturgico_fecha_iso($fecha) {
    $fecha = trim((string) $fecha);
    if (preg_match('/^\d{8}$/', $fecha)) {
        $fecha = substr($fecha, 0, 4) . '-' . substr($fecha, 4, 2) . '-' . substr($fecha, 6, 2);
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '';
    }
    return $fecha;
}

/** Convierte un nombre de mes castellano en su número. */
function eleam_calendario_liturgico_mes($texto) {
    static $meses = array(
        'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
        'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
        'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10,
        'noviembre' => 11, 'diciembre' => 12,
    );
    $mes = strtolower(trim((string) $texto));
    return isset($meses[$mes]) ? $meses[$mes] : 0;
}

/** Interpreta fechas simples y rangos como "30 de marzo al 3 de abril" o "22 al 27 de marzo". */
function eleam_calendario_liturgico_intervalo($texto, $anio) {
    $texto = preg_replace('/\([^)]*\)/u', '', (string) $texto);
    $texto = trim(preg_replace('/\s+/u', ' ', $texto));
    $mes = '(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|setiembre|octubre|noviembre|diciembre)';
    $dia_inicio = 0;
    $dia_fin = 0;
    $mes_inicio = 0;
    $mes_fin = 0;

    if (preg_match('/^(\d{1,2})\s+(?:de\s+)?' . $mes . '\s+al\s+(\d{1,2})\s+(?:de\s+)?' . $mes . '$/iu', $texto, $m)) {
        $dia_inicio = (int) $m[1];
        $mes_inicio = eleam_calendario_liturgico_mes($m[2]);
        $dia_fin = (int) $m[3];
        $mes_fin = eleam_calendario_liturgico_mes($m[4]);
    } elseif (preg_match('/^(\d{1,2})\s+al\s+(\d{1,2})\s+(?:de\s+)?' . $mes . '$/iu', $texto, $m)) {
        $dia_inicio = (int) $m[1];
        $dia_fin = (int) $m[2];
        $mes_inicio = eleam_calendario_liturgico_mes($m[3]);
        $mes_fin = $mes_inicio;
    } elseif (preg_match('/^(\d{1,2})\s+(?:de\s+)?' . $mes . '$/iu', $texto, $m)) {
        $dia_inicio = (int) $m[1];
        $mes_inicio = eleam_calendario_liturgico_mes($m[2]);
        $dia_fin = $dia_inicio;
        $mes_fin = $mes_inicio;
    } else {
        return array();
    }

    if (!checkdate($mes_inicio, $dia_inicio, $anio) || !checkdate($mes_fin, $dia_fin, $anio)) {
        return array();
    }
    $inicio = sprintf('%04d-%02d-%02d', $anio, $mes_inicio, $dia_inicio);
    $termino = sprintf('%04d-%02d-%02d', $anio, $mes_fin, $dia_fin);
    if ($termino < $inicio) {
        return array();
    }
    return array('fecha_inicio' => $inicio, 'fecha_termino' => $termino);
}

/**
 * Extrae los 13 hitos del bloque "Calendario {año}" (sin incluir feriados civiles).
 * Los títulos son la lista ya usada por el repeater SCF actual.
 * Si la web cambia y faltan hitos, se rechaza el resultado incompleto.
 */
function eleam_calendario_liturgico_extraer($html, $anio) {
    $html = (string) $html;
    // Algunas páginas antiguas llegan como ISO-8859-1/Windows-1252.
    if (!preg_match('//u', $html)) {
        if (!function_exists('iconv')) {
            return array();
        }
        $convertido = @iconv('Windows-1252', 'UTF-8//IGNORE', $html);
        if ($convertido === false) {
            return array();
        }
        $html = $convertido;
    }
    $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/isu', ' ', $html);
    $html = preg_replace('/<[^>]*>/u', ' ', $html);
    $texto = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $texto = trim(preg_replace('/\s+/u', ' ', $texto));
   
$mes_inicio = '(?:enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|setiembre|octubre|noviembre|diciembre)';

$patron_bloque = '/Calendario\s+'
    . preg_quote((string) $anio, '/')
    . '\b\s*(?=\d{1,2}\s+(?:de\s+)?' . $mes_inicio . '\b)'
    . '(.*?)Feriados\s+Legales/iu';

    if (!preg_match($patron_bloque, $texto, $bloque)) {
        return array();
    }

    $nombres = array(
        'Miércoles de Ceniza', 'Domingo de Ramos', 'Semana Santa',
        'Pascua de Resurrección', 'Ascensión del Señor', 'Pentecostés',
        'Nuestra Señora del Carmen', 'Asunción de la Virgen', 'Todos los Santos',
        'Primer Domingo de Adviento', 'Inmaculada Concepción de la Virgen',
        'Natividad del Señor', 'Sagrada Familia',
    );
    $mes = '(?:enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|setiembre|octubre|noviembre|diciembre)';
    $patron_fecha = '(?:\d{1,2}\s+(?:de\s+)?' . $mes . '\s+al\s+)?'
        . '\d{1,2}(?:\s+al\s+\d{1,2})?\s+(?:de\s+)?' . $mes
        . '(?:\s*\([^)]{2,30}\))?';
    $eventos = array();

    foreach ($nombres as $nombre) {
        $patron = '/(' . $patron_fecha . ')\s+' . preg_quote($nombre, '/') . '\b/iu';
        if (!preg_match($patron, $bloque[1], $m)) {
            continue;
        }
        $intervalo = eleam_calendario_liturgico_intervalo($m[1], $anio);
        if (!$intervalo) {
            continue;
        }
        $eventos[] = array_merge(array('titulo' => $nombre), $intervalo);
    }

    if (count($eventos) !== count($nombres)) {
        return array();
    }
    usort($eventos, static function ($a, $b) {
        return strcmp($a['fecha_inicio'], $b['fecha_inicio']);
    });
    return $eventos;
}

/** Respaldo read-only situado exclusivamente dentro del tema. */
function eleam_calendario_liturgico_respaldo_json($anio) {
    $archivo = get_template_directory() . '/assets/data/calendario-liturgico-chile.json';
    if (!is_readable($archivo)) {
        return array();
    }
    $contenido = json_decode((string) file_get_contents($archivo), true);
    $eventos = isset($contenido['anios'][(string) $anio]) ? $contenido['anios'][(string) $anio] : array();
    if (!is_array($eventos)) {
        return array();
    }
    $normalizados = array();
    foreach ($eventos as $evento) {
        $titulo = isset($evento['titulo']) ? trim((string) $evento['titulo']) : '';
        $inicio = eleam_calendario_liturgico_fecha_iso(isset($evento['fecha_inicio']) ? $evento['fecha_inicio'] : '');
        $termino = eleam_calendario_liturgico_fecha_iso(isset($evento['fecha_termino']) ? $evento['fecha_termino'] : $inicio);
        if (!$titulo || !$inicio || !$termino || substr($inicio, 0, 4) !== (string) $anio || $termino < $inicio) {
            continue;
        }
        $normalizados[] = array('titulo' => $titulo, 'fecha_inicio' => $inicio, 'fecha_termino' => $termino);
    }
    return $normalizados;
}

/** Devuelve eventos y procedencia. La caché no requiere escribir archivos del tema. */
function eleam_calendario_liturgico_obtener($anio = null) {
    $anio = $anio === null ? eleam_calendario_liturgico_anio_actual() : (int) $anio;
    $resultado = array('anio' => $anio, 'fuente' => 'sin_datos', 'eventos' => array());
    if ($anio < 2020 || $anio > 2100) {
        return $resultado;
    }

    $clave = 'eleam_calendario_cech_' . $anio;
    $cache = get_transient($clave);
    if (is_array($cache) && !empty($cache['eventos'])) {
        return $cache;
    }

    $url = 'https://www.iglesia.cl/tiempos_liturgicos.php';
    $respuesta = wp_remote_get($url, array('timeout' => 10, 'redirection' => 3));
    if (!is_wp_error($respuesta) && 200 === (int) wp_remote_retrieve_response_code($respuesta)) {
        $html = wp_remote_retrieve_body($respuesta);
        if (is_string($html) && strlen($html) < 1200000) {
            $eventos = eleam_calendario_liturgico_extraer($html, $anio);
            if ($eventos) {
                $resultado['fuente'] = 'iglesia.cl';
                $resultado['eventos'] = $eventos;
                set_transient($clave, $resultado, DAY_IN_SECONDS);
                update_option($clave . '_ultimo_valido', $resultado, false);
                return $resultado;
            }
        }
    }

    $ultimo = get_option($clave . '_ultimo_valido');
    if (is_array($ultimo) && !empty($ultimo['eventos'])) {
        $ultimo['fuente'] = 'cache_iglesia.cl';
        set_transient($clave, $ultimo, HOUR_IN_SECONDS);
        return $ultimo;
    }

    $eventos = eleam_calendario_liturgico_respaldo_json($anio);
    if ($eventos) {
        $resultado['fuente'] = 'json_local';
        $resultado['eventos'] = $eventos;
        set_transient($clave, $resultado, HOUR_IN_SECONDS);
    }
    return $resultado;
}

/** Endpoint opcional para inspeccionar el JSON (el carrusel sigue renderizándose en PHP). */
add_action('rest_api_init', static function () {
    register_rest_route('eleam/v1', '/calendario-liturgico', array(
        'methods' => 'GET',
        'callback' => static function ($request) {
            $anio = $request->get_param('anio');
            return rest_ensure_response(eleam_calendario_liturgico_obtener($anio === null ? null : (int) $anio));
        },
        'permission_callback' => '__return_true',
    ));
});

/**
 * Diagnóstico temporal del calendario litúrgico.
 * Solo accesible desde wp-admin para administradores.
 * Eliminar después de realizar la prueba.
 */
add_action('admin_init', function () {

    if (
        !isset($_GET['eleam_diagnostico_calendario']) ||
        !current_user_can('manage_options')
    ) {
        return;
    }

    $anio = 2027;
    $url = 'https://www.iglesia.cl/tiempos_liturgicos.php';

    $respuesta = wp_remote_get($url, array(
        'timeout'     => 15,
        'redirection' => 3,
    ));

    if (is_wp_error($respuesta)) {
        wp_send_json(array(
            'estado'  => 'ERROR_HTTP',
            'codigo'  => $respuesta->get_error_code(),
            'mensaje' => $respuesta->get_error_message(),
        ));
    }

    $estado_http = wp_remote_retrieve_response_code($respuesta);
    $html = wp_remote_retrieve_body($respuesta);

    $eventos = eleam_calendario_liturgico_extraer(
        $html,
        $anio
    );

    $clave = 'eleam_calendario_cech_' . $anio;
    $cache = get_transient($clave);

$texto_diagnostico = wp_strip_all_tags($html);

$texto_diagnostico = html_entity_decode(
    $texto_diagnostico,
    ENT_QUOTES | ENT_HTML5,
    'UTF-8'
);

$texto_diagnostico = preg_replace(
    '/\s+/u',
    ' ',
    $texto_diagnostico
);

$bloque_encontrado = preg_match(
    '/Calendario\s+2027\b(.*?)Feriados\s+Legales/iu',
    $texto_diagnostico,
    $coincidencias
) === 1;

$fragmento_calendario = $bloque_encontrado
    ? substr($coincidencias[1], 0, 2200)
    : 'No se encontró el bloque de 2027';
delete_transient('eleam_calendario_cech_2027');
    wp_send_json(array(
        'estado_http' => $estado_http,

'bloque_2027_encontrado' => $bloque_encontrado,
'fragmento_calendario' => $fragmento_calendario,

        'tipo_contenido' => wp_remote_retrieve_header(
            $respuesta,
            'content-type'
        ),

        'bytes_recibidos' => strlen($html),

        'hitos_extraidos' => count($eventos),

        'eventos' => $eventos,

        'fuente_en_cache' => is_array($cache)
            ? ($cache['fuente'] ?? 'desconocida')
            : 'sin_cache',
    ));
});
