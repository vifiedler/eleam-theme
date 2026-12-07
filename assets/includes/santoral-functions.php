<?php
/**
 * Santoral de Inicio: calendario chileno con fuentes remotas de respaldo.
 * Las fuentes externas se consultan con caché y el JSON local queda como respaldo final.
 *
 * @package eleam-theme
 */

defined('ABSPATH') || exit;

/** Carga solamente los recursos del componente en la plantilla de Inicio. */
function eleam_santoral_encolar_recursos() {
    if (!is_page_template('page-index.php')) {
        return;
    }

    $base = get_template_directory();
    $url  = get_template_directory_uri();
    $css  = '/assets/librerias/css/santoral.css';
    $js   = '/assets/librerias/js/santoral.js';

    wp_enqueue_style(
        'eleam-santoral',
        $url . $css,
        array(),
        file_exists($base . $css) ? (string) filemtime($base . $css) : null
    );
    wp_enqueue_script(
        'eleam-santoral',
        $url . $js,
        array(),
        file_exists($base . $js) ? (string) filemtime($base . $js) : null,
        true
    );
}
add_action('wp_enqueue_scripts', 'eleam_santoral_encolar_recursos');

/**
 * Separa únicamente las comas que enumeran nombres. Conserva los títulos
 * compuestos del santoral, incluido «María, Madre de Dios», y no cambia el JSON.
 */
function eleam_santoral_separar_nombres($valor) {
    $valor = trim((string) $valor);
    if ($valor === '') {
        return array();
    }
    if (preg_match('/^María,\s*Madre de Dios$/iu', $valor)) {
        return array($valor);
    }
    $nombres = array();
    foreach (preg_split('/,(?![^()]*\))/u', $valor) as $parte) {
        $parte = trim($parte);
        if ($parte !== '') {
            $nombres[] = $parte;
        }
    }
    return $nombres;
}

/** Identifica alias contextuales sin cambiar la lista de santos que se muestra. */
function eleam_santoral_titulo_busqueda($nombre) {
    $equivalencias = array(
        'María, Madre de Dios'      => 'María (madre de Jesús)',
        'José'                      => 'José de Nazaret',
        'José Obrero'               => 'San José Obrero',
        'Carmen'                    => 'Virgen del Carmen',
        'N.Sra. de Lourdes'         => 'Nuestra Señora de Lourdes',
        'N.S. Fátima'               => 'Nuestra Señora de Fátima',
        'N. Sra. de Guadalupe'      => 'Nuestra Señora de Guadalupe',
        'N. Sra. del Carmen'        => 'Virgen del Carmen',
        'N. Sra. del Rosario'       => 'Nuestra Señora del Rosario',
        'N. Sra. de Dolores'        => 'Nuestra Señora de los Dolores',
        'N. Sra. de Loreto'         => 'Nuestra Señora de Loreto',
        'María Auxiliadora'         => 'María Auxiliadora',
        'Teresita del Niño Jesús'   => 'Teresa de Lisieux',
        'Teresa de los Andes'       => 'Teresa de Los Andes',
        'Alberto Hurtado'           => 'Alberto Hurtado',
        'Francisco de Asís'         => 'Francisco de Asís',
        'Inmaculada Concepción'     => 'Inmaculada Concepción',
        'Natividad del Señor (Noel, Noelia)' => 'Nacimiento de Jesús',
        'Todos los Fieles difuntos' => 'Conmemoración de los Fieles Difuntos',
        'Todos los Santos'          => 'Día de Todos los Santos',
        'Presentación del Señor'    => 'Presentación de Jesús en el Templo',
        'Asunción'                  => 'Asunción de María',
        'Visitación'                => 'Visitación de la Virgen María',
        'Anunciación'               => 'Anunciación',
        '(Transfiguración)'         => 'Transfiguración de Jesús',
        'Santiago'                  => 'Santiago el Mayor',
        'Juan Bautista'             => 'Juan el Bautista',
        'Pedro'                     => 'Simón Pedro',
    );
    return isset($equivalencias[$nombre]) ? $equivalencias[$nombre] : $nombre;
}

/** Normaliza sólo para puntuar títulos; el nombre mostrado nunca se reescribe. */
function eleam_santoral_normalizar($cadena) {
    $cadena = strtolower(remove_accents((string) $cadena));
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', $cadena)));
}

/** Convierte HTML de una fuente externa en líneas legibles para su extracción. */
function eleam_santoral_lineas_html($html) {
    $html = preg_replace('~<(?:br\b[^>]*|/p|/div|/h[1-6]|/li|/tr)[^>]*>~iu', "\n", (string) $html);
    $texto = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lineas = preg_split('/\R/u', $texto);
    $lineas = array_map(static function ($linea) {
        return trim(preg_replace('/[\t ]+/u', ' ', (string) $linea));
    }, is_array($lineas) ? $lineas : array());
    return array_values(array_filter($lineas, static function ($linea) {
        return $linea !== '';
    }));
}

/** Reconoce nombres y celebraciones del santoral, descartando títulos de navegación. */
function eleam_santoral_es_titulo_santo($texto) {
    $texto = trim((string) $texto);
    $cuerpo = preg_replace('/^(?:s\\.|san|santo|santa|beato|beata)\\s+/iu', '', $texto);
    // Una descripción puede empezar por “San”; tras quitar el prefijo debe parecer un título breve.
    if ($texto === '' || strlen($texto) > 110 || preg_match('/[.!?…]/u', $cuerpo)) {
        return false;
    }
    return (bool) preg_match(
        '/^(?:s\\.|san(?:to|ta)?\\b|beato\\b|beata\\b|santos\\b|santas\\b|virgen\\b|nuestra se[ñn]ora\\b|sant[ií]simo nombre\\b|todos los santos\\b|sagrada familia\\b)/iu',
        $texto
    );
}

/** Quita honoríficos de las búsquedas, pero conserva el nombre mostrado. */
function eleam_santoral_preparar_busqueda_fuente($nombre) {
    $nombre = preg_replace('/^(?:s\\.|san|santo|santa|beato|beata)\\s+/iu', '', trim((string) $nombre));
    $nombre = preg_replace('/,\\s*(?:papa|sacerdote|presb[ií]tero|franciscano|abad|abadesa|m[aá]rtir|religios[oa]|fundador[ae]?|virgen|obispo|di[aá]cono|ap[oó]stol|ermita[ñn]o)\\b.*$/iu', '', $nombre);
    return trim((string) $nombre);
}
/** Comprueba si una línea de una fuente corresponde a la fecha solicitada. */
function eleam_santoral_linea_corresponde_fecha($linea, DateTimeInterface $fecha) {
    if (!preg_match('/\b(\d{1,2})\s+de\s+([\p{L}]+)(?:\s+de\s+(\d{4}))?/iu', (string) $linea, $coincidencia)) {
        return false;
    }

    $meses = array(
        'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
        'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
        'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
    );
    $mes_texto = eleam_santoral_normalizar($coincidencia[2]);
    $mes = isset($meses[$mes_texto]) ? $meses[$mes_texto] : 0;

    return (int) $coincidencia[1] === (int) $fecha->format('j')
        && $mes === (int) $fecha->format('n')
        && (empty($coincidencia[3]) || (int) $coincidencia[3] === (int) $fecha->format('Y'));
}

/** Compara nombres aunque la fuente agregue títulos como obispo o mártir. */
function eleam_santoral_coinciden_nombres($nombre_a, $nombre_b) {
    $limpiar = static function ($nombre) {
        $nombre = preg_replace('/,\s*(?:papa|sacerdote|presb[ií]tero|franciscano|abad|abadesa|m[aá]rtir|religios[oa]|fundador[ae]?|virgen|obispo|di[aá]cono|ap[oó]stol|ermita[ñn]o)\b.*$/iu', '', (string) $nombre);
        $nombre = preg_replace('/^(?:s\.|san|santo|santa|beato|beata)\s+/iu', '', $nombre);
        return eleam_santoral_normalizar($nombre);
    };

    $a = $limpiar($nombre_a);
    $b = $limpiar($nombre_b);
    if ($a === '' || $b === '') {
        return false;
    }
    if ($a === $b || (strlen($a) >= 5 && strpos($b, $a) !== false) || (strlen($b) >= 5 && strpos($a, $b) !== false)) {
        return true;
    }

    $palabras_a = array_values(array_filter(explode(' ', $a), static function ($palabra) {
        return strlen($palabra) >= 4;
    }));
    if (!$palabras_a) {
        return false;
    }
    $coincidencias = 0;
    foreach ($palabras_a as $palabra) {
        if (strpos(' ' . $b . ' ', ' ' . $palabra . ' ') !== false) {
            $coincidencias++;
        }
    }
    return $coincidencias === count($palabras_a);
}

/** Descarga HTML pequeño con timeout; un fallo deja que avance la cadena de fuentes. */
function eleam_santoral_descargar_html($url) {
    $respuesta = wp_safe_remote_get($url, array(
        'timeout' => 4,
        'redirection' => 2,
        'user-agent' => 'ELEAM-Santoral/1.2 (' . home_url('/') . '; WordPress)',
        'headers' => array('Accept' => 'text/html'),
        'limit_response_size' => 350000,
    ));

    if (is_wp_error($respuesta) || 200 !== (int) wp_remote_retrieve_response_code($respuesta)) {
        return '';
    }
    return (string) wp_remote_retrieve_body($respuesta);
}

/** Llamada controlada al endpoint de Wikipedia en español. */
function eleam_santoral_consultar_api($parametros) {
    $url = add_query_arg(
        array_merge(
            array('action' => 'query', 'format' => 'json', 'formatversion' => '2'),
            $parametros
        ),
        'https://es.wikipedia.org/w/api.php'
    );
    $respuesta = wp_remote_get(
        $url,
        array(
            'timeout' => 4,
            'redirection' => 2,
            'user-agent' => 'ELEAM-Santoral/1.0 (' . home_url('/') . '; WordPress)',
            'headers' => array('Accept' => 'application/json'),
        )
    );
    if (is_wp_error($respuesta) || (int) wp_remote_retrieve_response_code($respuesta) !== 200) {
        return array();
    }
    $datos = json_decode(wp_remote_retrieve_body($respuesta), true);
    return is_array($datos) && !isset($datos['error']) ? $datos : array();
}

/** Valida un artículo y evita atribuir biografías de homónimos no religiosos. */
function eleam_santoral_evaluar_pagina($pagina, $nombre_busqueda, $requiere_contexto = true) {
    if (!is_array($pagina) || !empty($pagina['missing'])) {
        return false;
    }
    $titulo = isset($pagina['title']) ? (string) $pagina['title'] : '';
    $extracto = isset($pagina['extract']) ? trim((string) $pagina['extract']) : '';
    if ($titulo === '' || strlen($extracto) < 35) {
        return false;
    }
    $titulo_normalizado = eleam_santoral_normalizar($titulo);
    $busqueda_normalizada = eleam_santoral_normalizar($nombre_busqueda);
    $palabras = array_filter(explode(' ', $busqueda_normalizada), static function ($palabra) {
        return strlen($palabra) >= 4 && !in_array($palabra, array('santa', 'santo', 'senora', 'madre', 'nuestra', 'cristo'), true);
    });
    $coincidencias = 0;
    foreach ($palabras as $palabra) {
        if (strpos(' ' . $titulo_normalizado . ' ', ' ' . $palabra . ' ') !== false) {
            $coincidencias++;
        }
    }
    if ($busqueda_normalizada !== $titulo_normalizado && $coincidencias < 1) {
        return false;
    }

    $texto = eleam_santoral_normalizar($titulo . ' ' . $extracto);
    // Excluir artículos sobre nombres, incluso cuando mencionen casualmente un santo.
    if (preg_match('/\b(desambiguacion|nombre propio|nombre femenino|nombre masculino|puede referirse)\b/u', $texto)) {
        return false;
    }
    $contexto_religioso = preg_match(
        '/\b(?:santo|santa|santos|santas|catolic[a-z]*|cristian[a-z]*|iglesia|religios[a-z]*|virgen|maria|jesus|apostol|martir|beat[a-z]*|canonizad[a-z]*|obispo|monje|monja|sacerdote|jesuita|advocacion|liturgia|festividad|biblic[a-z]*|evangelio|jesucristo|conmemoracion|beata|franciscana|carmelita)\b/u',
        $texto
    );
    if ($requiere_contexto && !$contexto_religioso) {
        return false;
    }
    $imagen = '';
    if (!empty($pagina['thumbnail']['source'])) {
        $candidata = (string) $pagina['thumbnail']['source'];
        $host = wp_parse_url($candidata, PHP_URL_HOST);
        if (is_string($host) && (strtolower($host) === 'upload.wikimedia.org' || strtolower($host) === 'commons.wikimedia.org')) {
            $imagen = $candidata;
        }
    }
    $enlace = !empty($pagina['fullurl']) ? (string) $pagina['fullurl'] : '';
    $host_articulo = $enlace ? wp_parse_url($enlace, PHP_URL_HOST) : '';
    if ($host_articulo !== 'es.wikipedia.org') {
        $enlace = 'https://es.wikipedia.org/wiki/' . rawurlencode(str_replace(' ', '_', $titulo));
    }
    $archivo = !empty($pagina['pageimage']) ? (string) $pagina['pageimage'] : '';
    $credito = $archivo ? 'https://es.wikipedia.org/wiki/Archivo:' . rawurlencode(str_replace(' ', '_', $archivo)) : '';
    return array(
        'titulo_articulo' => $titulo,
        'descripcion' => wp_trim_words($extracto, 52, '…'),
        'imagen' => $imagen,
        'fuente' => $enlace,
        'credito_imagen' => $credito,
    );
}

/** Wikipedia: primero título explícito, después búsqueda contextual. */
function eleam_santoral_buscar_wikipedia($nombre) {
    $clave = 'eleam_santo_v4_' . md5($nombre);
    $cache = get_transient($clave);
    if ($cache !== false && is_array($cache)) {
        return $cache;
    }

    $titulo = eleam_santoral_titulo_busqueda($nombre);
    $comunes = array(
        'prop' => 'extracts|pageimages|info',
        'exintro' => '1', 'explaintext' => '1', 'exsentences' => 3,
        'piprop' => 'thumbnail|name', 'pithumbsize' => 800,
        'inprop' => 'url', 'redirects' => '1',
    );
    $resultado = array();
    $directo = eleam_santoral_consultar_api(array_merge($comunes, array('titles' => $titulo)));
    if (!empty($directo['query']['pages']) && is_array($directo['query']['pages'])) {
        foreach ($directo['query']['pages'] as $pagina) {
            $candidata = eleam_santoral_evaluar_pagina($pagina, $titulo);
            if ($candidata !== false) {
                $resultado = $candidata;
                break;
            }
        }
    }
    if (!$resultado) {
        // La búsqueda es contextual; no aceptamos homónimos sin contexto religioso.
        $busqueda = eleam_santoral_consultar_api(array_merge($comunes, array(
            'generator' => 'search',
            'gsrsearch' => '"' . $titulo . '" santo católico',
            'gsrnamespace' => 0,
            'gsrlimit' => 5,
        )));
        if (!empty($busqueda['query']['pages']) && is_array($busqueda['query']['pages'])) {
            $paginas = $busqueda['query']['pages'];
            usort($paginas, static function ($a, $b) {
                return (int) ($a['index'] ?? 999) <=> (int) ($b['index'] ?? 999);
            });
            foreach ($paginas as $pagina) {
                $candidata = eleam_santoral_evaluar_pagina($pagina, $titulo);
                if ($candidata !== false) {
                    $resultado = $candidata;
                    break;
                }
            }
        }
    }
    // Los negativos se reintentan al día siguiente; los artículos verificados, mensualmente.
    set_transient($clave, $resultado, $resultado ? 30 * DAY_IN_SECONDS : DAY_IN_SECONDS);
    return $resultado;
}

/**
 * Calendario propio de Chile. Archivo de datos del tema, no de WordPress.
 * Sólo incluye celebraciones de fecha fija. Las móviles requieren Ordo anual.
 */
function eleam_santoral_obtener_chile($mes, $dia) {
    $ruta = get_template_directory() . '/assets/data/santoral-chile.json';
    if (!is_readable($ruta)) {
        return array();
    }

    $datos = json_decode((string) file_get_contents($ruta), true);
    if (!is_array($datos)) {
        return array();
    }

    $clave = sprintf('%02d-%02d', (int) $mes, (int) $dia);
    $seleccion = isset($datos[$clave]) ? $datos[$clave] : array();
    return is_array($seleccion) ? array_values(array_filter($seleccion, static function ($item) {
        return is_array($item) && !empty($item['nombre']) && is_string($item['nombre']);
    })) : array();
}

/** Extrae el nombre y la reseña visible de cada santo en el calendario de Vatican News. */function eleam_santoral_extraer_vatican_html($html) {
    $lineas = eleam_santoral_lineas_html($html);
    $santos = array();
    $vistos = array();
    $en_santoral = false;
    foreach ($lineas as $indice => $linea) {
        if (preg_match('/^santos? del d[ií]a$/iu', $linea)) {
            $en_santoral = true;
            continue;
        }
        if (!$en_santoral) {
            continue;
        }
        if (preg_match('/^(actividad del papa|nuestra fe|informaciones útiles|nuestros canales)$/iu', $linea)) {
            break;
        }
        if (!eleam_santoral_es_titulo_santo($linea)) {
            continue;
        }
        $nombre = trim($linea);
        $busqueda = eleam_santoral_preparar_busqueda_fuente($nombre);
        $clave_nombre = eleam_santoral_normalizar($busqueda);
        if ($clave_nombre === '' || isset($vistos[$clave_nombre])) {
            continue;
        }
        $vistos[$clave_nombre] = true;
        $descripcion = '';
        for ($i = $indice + 1; $i < count($lineas) && !eleam_santoral_es_titulo_santo($lineas[$i]); $i++) {
            if (stripos($lineas[$i], 'leer todo') === 0) {
                continue;
            }
            if (strlen($lineas[$i]) > strlen($descripcion)) {
                $descripcion = $lineas[$i];
            }
        }
        $santos[] = array(
            'nombre' => $nombre,
            'busqueda' => $busqueda,
            'descripcion' => wp_trim_words($descripcion, 52, '…'),
            'fuente' => '',
            'fuente_tipo' => 'Vatican News',
        );
        if (count($santos) >= 8) {
            break;
        }
    }
    return $santos;
}
/** Vatican News aporta el nombre del santo y una reseña para el día consultado. */
function eleam_santoral_obtener_internacional($mes, $dia) {
    $clave = sprintf('eleam_vatican_v3_%02d_%02d', (int) $mes, (int) $dia);
    $guardado = get_transient($clave);
    if (is_array($guardado)) {
        return $guardado;
    }
    $url = sprintf('https://www.vaticannews.va/es/santos/%02d/%02d.html', (int) $mes, (int) $dia);
    $santos = eleam_santoral_extraer_vatican_html(eleam_santoral_descargar_html($url));
    foreach ($santos as &$santo) {
        $santo['fuente'] = $url;
        $santo['fuente_tipo'] = 'Vatican News';
    }
    unset($santo);
    set_transient($clave, $santos, $santos ? DAY_IN_SECONDS : HOUR_IN_SECONDS);
    return $santos;
}

/** Iglesia.cl sólo publica el santo actual; se valida la fecha antes de usarlo. */
function eleam_santoral_obtener_iglesia(DateTimeInterface $fecha) {
    $clave = 'eleam_iglesia_santo_v1_' . $fecha->format('Ymd');
    $guardado = get_transient($clave);
    if (is_array($guardado)) {
        return $guardado;
    }
    $url = 'https://www.iglesia.cl/santo_evangelio.php';
    $lineas = eleam_santoral_lineas_html(eleam_santoral_descargar_html($url));
    $santos = array();
    foreach ($lineas as $indice => $linea) {
        if (!eleam_santoral_linea_corresponde_fecha($linea, $fecha)) {
            continue;
        }
        for ($i = $indice + 1; $i < count($lineas); $i++) {
            $titulo = trim($lineas[$i]);
            if (!eleam_santoral_es_titulo_santo($titulo)) {
                continue;
            }
            $descripcion = '';
            for ($j = $i + 1; $j < count($lineas) && !eleam_santoral_es_titulo_santo($lineas[$j]); $j++) {
                if (strlen($lineas[$j]) > strlen($descripcion)) {
                    $descripcion = $lineas[$j];
                }
            }
            $santos[] = array(
                'nombre' => $titulo,
                'busqueda' => eleam_santoral_preparar_busqueda_fuente($titulo),
                'descripcion' => wp_trim_words($descripcion, 52, '…'),
                'fuente' => $url,
                'fuente_tipo' => 'Iglesia.cl',
            );
            break;
        }
        break;
    }
    set_transient($clave, $santos, $santos ? HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS);
    return $santos;
}

/** El calendario fechado de Eucaristía Diaria es un respaldo para cualquier día. */
function eleam_santoral_obtener_eucaristia(DateTimeInterface $fecha) {
    $clave = 'eleam_eucaristia_santo_v1_' . $fecha->format('Ymd');
    $guardado = get_transient($clave);
    if (is_array($guardado)) {
        return $guardado;
    }
    $url = 'https://www.eucaristiadiaria.cl/dia_cal.php?fecha=' . rawurlencode($fecha->format('Y-m-d'));
    $lineas = eleam_santoral_lineas_html(eleam_santoral_descargar_html($url));
    $santos = array();
    foreach ($lineas as $indice => $linea) {
        if (!eleam_santoral_linea_corresponde_fecha($linea, $fecha)) {
            continue;
        }
        $titulo_indice = -1;
        for ($i = $indice + 1; $i < count($lineas); $i++) {
            if (preg_match('/^(ritos iniciales|liturgia de la palabra|liturgia eucar[ií]stica|ant[ií]fona de entrada)$/iu', $lineas[$i])) {
                break;
            }
            if (eleam_santoral_es_titulo_santo($lineas[$i]) || preg_match('/^[A-ZÁÉÍÓÚÑÜ][A-ZÁÉÍÓÚÑÜ ,().-]{4,}$/u', $lineas[$i])) {
                $titulo_indice = $i;
                break;
            }
        }
        if ($titulo_indice < 0) {
            break;
        }
        $titulo = trim($lineas[$titulo_indice]);
        $descripcion = '';
        $en_martirologio = false;
        for ($i = $titulo_indice + 1; $i < count($lineas); $i++) {
            if (preg_match('/^del martirologio romano$/iu', $lineas[$i])) {
                $en_martirologio = true;
                continue;
            }
            if ($en_martirologio && preg_match('/^(ritos iniciales|liturgia de la palabra|liturgia eucar[ií]stica|ant[ií]fona de entrada)$/iu', $lineas[$i])) {
                break;
            }
            if ($en_martirologio && strlen($lineas[$i]) > strlen($descripcion)) {
                $descripcion = $lineas[$i];
            }
        }
        $santos[] = array(
            'nombre' => $titulo,
            'busqueda' => $titulo,
            'descripcion' => wp_trim_words($descripcion, 52, '…'),
            'fuente' => $url,
            'fuente_tipo' => 'Eucaristía Diaria',
        );
        break;
    }
    set_transient($clave, $santos, $santos ? DAY_IN_SECONDS : HOUR_IN_SECONDS);
    return $santos;
}
/** Respaldo original del tema, sólo cuando no hay datos de las otras fuentes. */
function eleam_santoral_obtener_local($mes, $dia, $nombre_mes) {
    $ruta = get_template_directory() . '/assets/data/santorales-catolicos.json';
    if (!is_readable($ruta)) {
        return array();
    }
    $calendario = json_decode((string) file_get_contents($ruta), true);
    $entradas = is_array($calendario) && !empty($calendario[$nombre_mes]) && is_array($calendario[$nombre_mes])
        ? $calendario[$nombre_mes] : array();
    $valor = isset($entradas[$dia - 1]) ? (string) $entradas[$dia - 1] : '';
    $resultado = array();
    foreach (eleam_santoral_separar_nombres($valor) as $nombre) {
        $resultado[] = array('nombre' => $nombre, 'busqueda' => $nombre);
    }
    return $resultado;
}

/**
 * Prioridad de selección: propio de Chile → Vaticano → JSON local.
 * La falta de biografía NO cambia de santo: sólo afecta el enriquecimiento.
 */
function eleam_santoral_obtener_dia($fecha = null) {
    $zona = new DateTimeZone('America/Santiago');
    if (!($fecha instanceof DateTimeInterface)) {
        $fecha = new DateTimeImmutable('now', $zona);
    }
    $fecha = new DateTimeImmutable($fecha->format('Y-m-d'), $zona);

    $meses = array(
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    );
    $mes = (int) $fecha->format('n');
    $dia = (int) $fecha->format('j');
    $es_hoy = $fecha->format('Y-m-d') === (new DateTimeImmutable('now', $zona))->format('Y-m-d');

    $fuentes = array('vatican' => null, 'iglesia' => null, 'eucaristia' => null);
    $cargar_fuente = static function ($tipo) use (&$fuentes, $mes, $dia, $fecha, $es_hoy) {
        if ($fuentes[$tipo] !== null) {
            return $fuentes[$tipo];
        }
        if ($tipo === 'vatican') {
            $fuentes[$tipo] = eleam_santoral_obtener_internacional($mes, $dia);
        } elseif ($tipo === 'iglesia') {
            $fuentes[$tipo] = $es_hoy ? eleam_santoral_obtener_iglesia($fecha) : array();
        } else {
            $fuentes[$tipo] = eleam_santoral_obtener_eucaristia($fecha);
        }
        return $fuentes[$tipo];
    };

    // Conserva el calendario chileno; si falta la fecha, prueba fuentes fechadas antes del JSON histórico.
    $seleccion = eleam_santoral_obtener_chile($mes, $dia);
    if ($seleccion) {
        foreach ($seleccion as &$item_chile) {
            $item_chile['fuente'] = 'https://www.iglesia.cl/docs/Ordo_Pastoral_2022_Final.pdf';
            $item_chile['fuente_tipo'] = 'Iglesia.cl';
        }
        unset($item_chile);
    }
    if (!$seleccion) {
        $seleccion = $cargar_fuente('vatican');
    }
    if (!$seleccion) {
        $seleccion = $cargar_fuente('iglesia');
    }
    if (!$seleccion) {
        $seleccion = $cargar_fuente('eucaristia');
    }
    if (!$seleccion) {
        $seleccion = eleam_santoral_obtener_local($mes, $dia, $meses[$mes]);
    }

    $santos = array();
    foreach ($seleccion as $item) {
        $nombre = trim((string) $item['nombre']);
        $busqueda = !empty($item['busqueda']) ? (string) $item['busqueda'] : $nombre;
        $detalle = eleam_santoral_buscar_wikipedia($busqueda);
        $santo = array_merge(array(
            'nombre' => $nombre,
            'descripcion' => '',
            'imagen' => '',
            'fuente' => '',
            'fuente_tipo' => '',
        ), $item, $detalle);
        $santo['nombre'] = $nombre;

        if (!empty($detalle['descripcion'])) {
            $santo['fuente'] = $detalle['fuente'];
            $santo['fuente_tipo'] = 'Wikipedia';
        } elseif (empty($item['descripcion'])) {
            // Sólo acepta una reseña de una fuente cuyo nombre coincide con el santo mostrado.
            foreach (array('vatican', 'iglesia', 'eucaristia') as $tipo) {
                $candidatos = $cargar_fuente($tipo);
                foreach ($candidatos as $candidato) {
                    $nombre_fuente = !empty($candidato['busqueda']) ? $candidato['busqueda'] : $candidato['nombre'];
                    if (
                        empty($candidato['descripcion']) ||
                        !eleam_santoral_coinciden_nombres($nombre, $nombre_fuente)
                    ) {
                        continue;
                    }
                    $santo['descripcion'] = $candidato['descripcion'];
                    $santo['fuente'] = $candidato['fuente'];
                    $santo['fuente_tipo'] = $candidato['fuente_tipo'];
                    break 2;
                }
            }
        }
        $santos[] = $santo;
    }

    return array(
        'fecha_iso' => $fecha->format('Y-m-d'),
        'fecha_legible' => $dia . ' de ' . $meses[$mes],
        'santos' => $santos,
    );
}
