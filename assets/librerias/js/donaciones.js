/**
 * Formulario de aporte (página Contribuye).
 * - Botones de frecuencia y monto: solo uno activo por grupo (aria-pressed).
 * - Guarda la elección en los campos ocultos "frecuencia" y "monto".
 * - "Otro monto" habilita el campo numérico, admite puntos (ej. 67.000) y valida mínimo $1.000.
 * - "Mensual" muestra el aviso de cobro por correo sin cargos automáticos.
 * - Previene doble envío y abre automáticamente el modal de resultado al volver de Flow.
 */
(function () {
  function limpiarDigitos(texto) {
    return String(texto || '').replace(/\D+/g, '');
  }

  document.querySelectorAll('.formulario-aporte').forEach(function (formulario) {
    var campoOtro = formulario.querySelector('#campo-otro-monto');
    var inputOtro = formulario.querySelector('#otro-monto');
    var avisoMensual = formulario.querySelector('#aviso-cobro-mensual');
    var grupoFrecuencia = formulario.querySelector('[data-grupo="frecuencia"]');
    var grupoMonto = formulario.querySelector('[data-grupo="monto"]');
    var inputFrecuencia = formulario.querySelector('input[type="hidden"][name="frecuencia"]');
    var inputMonto = formulario.querySelector('input[type="hidden"][name="monto"]');
    var botonEnviar = formulario.querySelector('button[type="submit"]');
    var htmlOriginalBoton = botonEnviar ? botonEnviar.innerHTML : '';

    function validarOtroMonto() {
      if (!inputOtro || inputOtro.disabled) return;
      var digitos = limpiarDigitos(inputOtro.value);
      var numero = digitos ? parseInt(digitos, 10) : 0;

      if (digitos === '') {
        inputOtro.setCustomValidity('');
      } else if (numero < 1000) {
        inputOtro.setCustomValidity('El monto mínimo de donación es $1.000 CLP.');
      } else {
        inputOtro.setCustomValidity('');
      }
    }

    function aplicarEstadoMonto(valor, enfocar) {
      if (inputMonto) inputMonto.value = valor;

      if (campoOtro && inputOtro) {
        var esOtro = valor === 'otro';
        campoOtro.hidden = !esOtro;
        inputOtro.disabled = !esOtro;
        inputOtro.required = esOtro;

        if (esOtro) {
          validarOtroMonto();
          if (enfocar) inputOtro.focus();
        } else {
          inputOtro.value = '';
          inputOtro.setCustomValidity('');
        }
      }
    }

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

        if (nombre === 'frecuencia') {
          if (oculto) oculto.value = valor;
          if (avisoMensual) avisoMensual.hidden = valor !== 'mensual';
        } else if (nombre === 'monto') {
          aplicarEstadoMonto(valor, true);
        } else if (oculto) {
          oculto.value = valor;
        }
      });
    });

    if (inputOtro) {
      inputOtro.addEventListener('input', function () {
        if (inputMonto) inputMonto.value = 'otro';
        validarOtroMonto();
      });
    }

    formulario.addEventListener('submit', function () {
      if (grupoFrecuencia && inputFrecuencia) {
        var freqActiva = grupoFrecuencia.querySelector('button[data-valor][aria-pressed="true"]');
        if (freqActiva) inputFrecuencia.value = freqActiva.getAttribute('data-valor');
      }

      if (grupoMonto && inputMonto) {
        var montoActivo = grupoMonto.querySelector('button[data-valor][aria-pressed="true"]');
        if (montoActivo) inputMonto.value = montoActivo.getAttribute('data-valor');
      }

      if (inputOtro && !inputOtro.disabled) {
        var limpio = limpiarDigitos(inputOtro.value);
        inputOtro.value = limpio;
        if (inputMonto && limpio !== '') inputMonto.value = 'otro';
      }

      if (!botonEnviar || botonEnviar.disabled) return;
      botonEnviar.disabled = true;

      var esMensual = inputFrecuencia && inputFrecuencia.value === 'mensual';
      var textoEnviando = esMensual
        ? (botonEnviar.getAttribute('data-texto-enviando-mensual') || 'Activando aporte mensual…')
        : (botonEnviar.getAttribute('data-texto-enviando') || 'Procesando…');

      botonEnviar.textContent = textoEnviando;
    });

    // Restaurar estado correcto si el navegador vuelve con el botón "Atrás".
    window.addEventListener('pageshow', function (event) {
      if (event.persisted && botonEnviar) {
        botonEnviar.disabled = false;
        botonEnviar.innerHTML = htmlOriginalBoton;
      }

      if (grupoMonto) {
        var montoActivo = grupoMonto.querySelector('button[data-valor][aria-pressed="true"]');
        if (montoActivo) {
          aplicarEstadoMonto(montoActivo.getAttribute('data-valor'), false);
        }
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