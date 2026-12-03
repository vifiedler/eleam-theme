
/**
 * ELEAM San Francisco
 * Interacciones de la página Actividades.
 */
(function () {
    'use strict';

    /**
     * Selección de paneles de talleres.
     */
    document.querySelectorAll('.seccion-talleres').forEach(function (seccion) {

        var radios = seccion.querySelectorAll('.taller-radio');
        var botones = seccion.querySelectorAll('.taller-boton');
        var paneles = seccion.querySelectorAll('.taller-panel');

        function actualizar() {
            var seleccionado = seccion.querySelector('.taller-radio:checked');
            var id = seleccionado ? seleccionado.id : '';

            botones.forEach(function (boton) {
                boton.classList.toggle(
                    'is-activo',
                    boton.getAttribute('for') === id
                );
            });

            paneles.forEach(function (panel) {
                panel.classList.toggle(
                    'is-activo',
                    id !== '' && panel.classList.contains(
                        'panel-' + id.replace('taller-', '')
                    )
                );
            });
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', actualizar);
        });

        actualizar();
    });

    /**
     * Modal de detalle de talleres.
     */
    var botonesDetalle = document.querySelectorAll('.taller-ver-mas');

    var modalElemento = document.getElementById('modal-detalle-taller');

    var contenidoModal = document.getElementById(
        'modal-detalle-taller-contenido'
    );

    if (!modalElemento || !contenidoModal) {
        return;
    }

    if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        console.error('Bootstrap Modal no está disponible.');
        return;
    }

    if (!window.EleamActividadesAPI) {
        console.error('La API de actividades no está disponible.');
        return;
    }

    var modalDetalle = bootstrap.Modal.getOrCreateInstance(modalElemento);

    var solicitudActual = 0;

    /**
     * Estado de carga de la modal.
     */
    function mostrarCarga() {
        contenidoModal.innerHTML = `
            <div class="text-center py-5" role="status">
                <div class="spinner-border" aria-hidden="true"></div>
                <p class="mt-3">Cargando información del taller...</p>
            </div>
        `;
    }

    /**
     * Estado de error de la modal.
     */
    function mostrarError() {
        contenidoModal.innerHTML = `
            <div class="alert alert-danger" role="alert">
                No fue posible cargar el detalle del taller.
                Inténtalo nuevamente.
            </div>
        `;
    }

    /**
     * Solicitar y mostrar el detalle.
     */
    botonesDetalle.forEach(function (boton) {

        boton.addEventListener('click', function (evento) {
            evento.preventDefault();

            var id = boton.getAttribute('data-post-id');

            var identificadorSolicitud = ++solicitudActual;

            if (!id) {
                console.error('El botón no contiene data-post-id.');
                return;
            }

            mostrarCarga();
            modalDetalle.show();

            window.EleamActividadesAPI.obtenerDetalleHTML(id)
                .then(function (respuesta) {

                    if (identificadorSolicitud !== solicitudActual) {
                        return;
                    }

                    if (!respuesta || !respuesta.html) {
                        throw new Error(
                            'La respuesta no contiene el detalle del taller.'
                        );
                    }

                    contenidoModal.innerHTML = respuesta.html;

                    /*
                     * El contenido ya está insertado.
                     * Los componentes dinámicos se inicializarán
                     * en el siguiente paso.
                     */
                })
                .catch(function (error) {

                    if (identificadorSolicitud !== solicitudActual) {
                        return;
                    }

                    console.error('Error al cargar el taller:', error);

                    mostrarError();
                });
        });
    });

    /*
     * Invalidar solicitudes pendientes al cerrar la modal.
     */
    modalElemento.addEventListener('hidden.bs.modal', function () {
        solicitudActual = solicitudActual + 1;
    });

})();
