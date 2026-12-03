
/**
 * ELEAM San Francisco
 * API REST de actividades y talleres.
 */
(function () {
    'use strict';

    var config = window.eleamActividadesConfig || {};

    var endpoint = config.endpoint || '';
    var endpointDetalle = config.endpointDetalle || '';
    var categorias = config.categorias || [];

    /**
     * Ejecuta una solicitud GET y valida la respuesta.
     */
    function solicitar(url, parametros) {
        var consulta = new URLSearchParams();

        parametros = parametros || {};

        Object.keys(parametros).forEach(function (clave) {
            var valor = parametros[clave];

            if (Array.isArray(valor)) {
                valor.forEach(function (item) {
                    consulta.append(clave + '[]', item);
                });
            } else if (valor !== undefined && valor !== null) {
                consulta.append(clave, valor);
            }
        });

        var destino = consulta.toString()
            ? url + '?' + consulta.toString()
            : url;

        return fetch(destino, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        }).then(function (respuesta) {

            if (!respuesta.ok) {
                throw new Error('Error HTTP ' + respuesta.status);
            }

            var tipo = respuesta.headers.get('content-type') || '';

            if (!tipo.includes('application/json')) {
                throw new Error('La respuesta recibida no es JSON.');
            }

            return respuesta.json();
        });
    }

    /**
     * Obtiene publicaciones de las categorías Actividades y Talleres.
     */
    function obtenerActividades(pagina) {
        pagina = pagina || 1;

        if (!endpoint || !categorias.length) {
            return Promise.reject(
                new Error('La API de actividades no está configurada.')
            );
        }

        return solicitar(endpoint, {
            categories: categorias,
            per_page: parseInt(config.porPagina, 10) || 9,
            page: pagina,
            orderby: 'date',
            order: 'desc',
            _embed: 1
        });
    }

    /**
     * Obtiene una publicación por su ID.
     */
    function obtenerDetalle(id) {
        var identificador = Number(id);

        if (!endpoint || !Number.isInteger(identificador) || identificador <= 0) {
            return Promise.reject(
                new Error('El identificador de la actividad no es válido.')
            );
        }

        return solicitar(endpoint + '/' + identificador, {
            _embed: 1
        });
    }

    /**
     * Obtiene el HTML completo de un taller.
     */
    function obtenerDetalleHTML(id) {
        var identificador = Number(id);

        if (!Number.isInteger(identificador) || identificador <= 0) {
            return Promise.reject(
                new Error('El identificador del taller no es válido.')
            );
        }

        if (!endpointDetalle) {
            return Promise.reject(
                new Error('El endpoint de detalle no está configurado.')
            );
        }

        return solicitar(
            endpointDetalle + '/' + identificador
        );
    }

    /**
     * Obtiene la imagen destacada de una publicación.
     */
    function obtenerImagen(publicacion) {
        var medios = publicacion &&
            publicacion._embedded &&
            publicacion._embedded['wp:featuredmedia'];

        if (!medios || !medios.length) {
            return null;
        }

        return {
            url: medios[0].source_url || '',
            alt: medios[0].alt_text || ''
        };
    }

    /*
     * API pública para el resto del tema.
     */
    window.EleamActividadesAPI = {
        obtenerActividades: obtenerActividades,
        obtenerDetalle: obtenerDetalle,
        obtenerDetalleHTML: obtenerDetalleHTML,
        obtenerImagen: obtenerImagen
    };

})();
