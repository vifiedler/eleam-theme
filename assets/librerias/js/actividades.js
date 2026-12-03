(function () {
  'use strict';

  document.querySelectorAll('.seccion-talleres').forEach(function (seccion) {
    var radios = seccion.querySelectorAll('.taller-radio');
    var botones = seccion.querySelectorAll('.taller-boton');
    var paneles = seccion.querySelectorAll('.taller-panel');

    function actualizar() {
      var seleccionado = seccion.querySelector('.taller-radio:checked');
      var id = seleccionado ? seleccionado.id : '';

      botones.forEach(function (boton) {
        boton.classList.toggle('is-activo', boton.getAttribute('for') === id);
      });

      paneles.forEach(function (panel) {
        panel.classList.toggle(
          'is-activo',
          id !== '' && panel.classList.contains('panel-' + id.replace('taller-', ''))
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
var contenidoModal = document.getElementById('modal-detalle-taller-contenido');

if (modalElemento && contenidoModal && typeof bootstrap !== 'undefined') {

  var modalDetalle = bootstrap.Modal.getOrCreateInstance(modalElemento);

  botonesDetalle.forEach(function (boton) {

    boton.addEventListener('click', function () {

      var id = boton.getAttribute('data-post-id');

      contenidoModal.innerHTML = `
        <div class="text-center py-5" role="status">
          <div class="spinner-border" aria-hidden="true"></div>
          <p class="mt-3">Cargando información del taller...</p>
        </div>
      `;

      modalDetalle.show();

      if (!window.EleamActividadesAPI) {
        contenidoModal.innerHTML = `
          <p class="text-danger">No se pudo conectar con la API de actividades.</p>
        `;
        return;
      }

      window.EleamActividadesAPI.obtenerDetalleHTML(id)
        .then(function (respuesta) {

          if (!respuesta.html) {
            throw new Error('La respuesta no contiene el detalle del taller.');
          }

          contenidoModal.innerHTML = respuesta.html;

        })
        .catch(function (error) {

          console.error('Error al cargar el taller:', error);

          contenidoModal.innerHTML = `
            <div class="alert alert-danger" role="alert">
              No fue posible cargar el detalle del taller. Inténtalo nuevamente.
            </div>
          `;

        });

    });

  });
}
}());
