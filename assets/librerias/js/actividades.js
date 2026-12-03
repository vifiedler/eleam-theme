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
   * Apertura de la modal de detalle de talleres.
   */
  document.querySelectorAll('.taller-ver-mas').forEach(function (boton) {
    boton.addEventListener('click', function () {
      var modalElemento = document.getElementById('modal-detalle-taller');

      if (!modalElemento || typeof bootstrap === 'undefined') {
        console.error('No se encontró la modal o Bootstrap no está disponible.');
        return;
      }

      var modal = bootstrap.Modal.getOrCreateInstance(modalElemento);

      modal.show();
    });
  });
}());
