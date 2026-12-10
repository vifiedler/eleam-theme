/**
 * Formulario de aporte (página Contribuye).
 * - Botones de frecuencia y monto: solo uno activo por grupo (aria-pressed).
 * - Guarda la elección en los campos ocultos "frecuencia" y "monto".
 * - "Otro monto" muestra un campo numérico.
 * - "Mensual" muestra el aviso de cobro por correo sin cargos automáticos.
 * - Previene doble envío y abre automáticamente el modal de resultado al volver de Flow.
 */
(function () {
  document.querySelectorAll('.formulario-aporte').forEach(function (formulario) {
    var campoOtro = formulario.querySelector('#campo-otro-monto');
    var inputOtro = formulario.querySelector('#otro-monto');
    var avisoMensual = formulario.querySelector('#aviso-cobro-mensual');
    var inputFrecuencia = formulario.querySelector('input[type="hidden"][name="frecuencia"]');
    var botonEnviar = formulario.querySelector('button[type="submit"]');
    var htmlOriginalBoton = botonEnviar ? botonEnviar.innerHTML : '';

    formulario.querySelectorAll('[data-grupo]').forEach(function (grupo) {
      var nombre = grupo.getAttribute('data-grupo');
      var oculto = formulario.querySelector('input[type="hidden"][name="' + nombre + '"]');

      grupo.addEventListener('click', function (e) {
        var boton = e.target.closest('button[data-valor]');
        if (!boton) return;

        grupo.querySelectorAll('button[data-valor]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === boton ? 'true' : 'false');
        });

        var valor = boton.getAttribute('data-valor');
        if (oculto) oculto.value = valor;

        if (nombre === 'frecuencia' && avisoMensual) {
          avisoMensual.hidden = valor !== 'mensual';
        }

        if (nombre === 'monto' && campoOtro && inputOtro) {
          var esOtro = valor === 'otro';
          campoOtro.hidden = !esOtro;
          inputOtro.required = esOtro;
          if (esOtro) inputOtro.focus();
        }
      });
    });

    formulario.addEventListener('submit', function () {
      if (!botonEnviar || botonEnviar.disabled) return;
      botonEnviar.disabled = true;

      var esMensual = inputFrecuencia && inputFrecuencia.value === 'mensual';
      var textoEnviando = esMensual
        ? (botonEnviar.getAttribute('data-texto-enviando-mensual') || 'Activando aporte mensual…')
        : (botonEnviar.getAttribute('data-texto-enviando') || 'Procesando…');

      botonEnviar.textContent = textoEnviando;
    });

    // Si el usuario vuelve con el botón "Atrás" del navegador, restaurar el botón.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted && botonEnviar) {
        botonEnviar.disabled = false;
        botonEnviar.innerHTML = htmlOriginalBoton;
      }
    });
  });

  // Abrir automáticamente el modal de agradecimiento/error al regresar de Flow.
  function inicializarModalResultado() {
    var modalEl = document.getElementById('modal-resultado-donacion');
    if (!modalEl) return;

    if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
      var modal = new window.bootstrap.Modal(modalEl);
      modal.show();
    }

    // Limpiar el parámetro ?donacion_ref= de la barra de direcciones sin recargar.
    if (window.history && window.history.replaceState) {
      var url = new URL(window.location.href);
      if (url.searchParams.has('donacion_ref')) {
        url.searchParams.delete('donacion_ref');
        window.history.replaceState({}, document.title, url.pathname + url.search + url.hash);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarModalResultado);
  } else {
    inicializarModalResultado();
  }
})();