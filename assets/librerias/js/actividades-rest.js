
/**
 * ELEAM San Francisco
 * API REST de actividades y talleres.
 */
(function () {
    'use strict';

    const config = window.eleamActividadesConfig || {};
    const endpoint = config.endpoint || '';
    const categorias = config.categorias || [];

    /**
     * Ejecuta una solicitud GET y valida la respuesta.
     */
    function solicitar(url, parametros = {}) {
        const consulta = new URLSearchParams();

        Object.entries(parametros).forEach(([clave, valor]) => {
            if (Array.isArray(valor)) {
                valor.forEach(item => consulta.append(clave + '[]', item));
            } else if (valor !== undefined && valor !== null) {
                consulta.append(clave, valor);
            }
        });

        const destino = consulta.toString()
            ? `${url}?${consulta.toString()}`
            : url;

        return fetch(destino, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        }).then(respuesta => {
            if (!respuesta.ok) {
                throw new Error(`Error HTTP ${respuesta.status}`);
            }

            const tipo = respuesta.headers.get('content-type') || '';

            if (!tipo.includes('application/json')) {
                throw new Error('La respuesta no es JSON.');
            }

            return respuesta.json();
        });
    }

    /**
     * Obtiene las publicaciones de Actividades y Talleres.
     */
    function obtenerActividades(pagina = 1) {
        if (!endpoint || !categorias.length) {
            return Promise.reject(
                new Error('La API de actividades no está configurada.')
            );
        }

        return solicitar(endpoint, {
            categories: categorias,
            per_page: config.porPagina || 9,
            page: pagina,
            orderby: 'date',
            order: 'desc',
            _embed: 1
        });
    }

    /**
     * Obtiene el detalle de una actividad.
     */
    function obtenerDetalle(id) {
        const identificador = Number(id);

        if (!Number.isInteger(identificador) || identificador <= 0) {
            return Promise.reject(
                new Error('El identificador de la actividad no es válido.')
            );
        }

        return solicitar(`${endpoint}/${identificador}`, {
            _embed: 1
        });
    }

    /**
     * Obtiene la imagen destacada de una publicación.
     */
    function obtenerImagen(publicacion) {
        const medios = publicacion?._embedded?.['wp:featuredmedia'];

        if (!medios?.length) {
            return null;
        }

        const imagen = medios[0];

        return {
            url: imagen.source_url || '',
            alt: imagen.alt_text || ''
        };
    }

    window.EleamActividadesAPI = {
        obtenerActividades,
        obtenerDetalle,
        obtenerImagen
    };

})();
/**
 * Obtiene el HTML completo del detalle de un taller.
 */
function obtenerDetalleHTML(id) {
    const identificador = Number(id);

    if (!Number.isInteger(identificador) || identificador <= 0) {
        return Promise.reject(
            new Error('El identificador del taller no es válido.')
        );
    }

    if (!config.endpointDetalle) {
        return Promise.reject(
            new Error('El endpoint de detalle no está configurado.')
        );
    }

    return solicitar(
        `${config.endpointDetalle}/${identificador}`
    );
}
window.EleamActividadesAPI = {
    obtenerActividades,
    obtenerDetalle,
    obtenerDetalleHTML,
    obtenerImagen
};
