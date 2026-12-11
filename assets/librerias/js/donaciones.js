/**
 * Formulario de aporte (página Contribuye).
 * - Botones de frecuencia y monto: solo uno activo por grupo (aria-pressed).
 * - Guarda la elección en los campos ocultos "frecuencia" y "monto".
 * - "Otro monto" muestra un campo numérico y sincroniza siempre al escribir/enviar.
 * - "Mensual" muestra el aviso de cobro por correo sin cargos automáticos.
 * - Previene doble envío y abre automáticamente el modal de resultado al volver de Flow.
 */
(function () {
  document.querySelectorAll('.formulario-aporte').forEach(function (formulario) {
    var campoOtro = formulario.querySelector('#campo-otro-monto');
    var inputOtro = formulario.querySelector('#otro-monto');
    var avisoMensual = formulario.querySelector('#aviso-cobro-mensual');
    var grupoFrecuencia = formulario.querySelector('[data-grupo="frecuencia"]');
    var grupoMonto = formulario.querySelector('[data-grupo="monto"]');
    var botonEnviar = formulario.querySelector('button[type="submit"]');
    var htmlOriginalBoton = botonEnviar ? botonEnviar.innerHTML : '';

    function asignarOculto(nombre, valor) {
      formulario
        .querySelectorAll('input[type="hidden"][name="' + nombre + '"]')
        .forEach(function (campo) {
          campo.value = valor;
        });
    }

    function obtenerOculto(nombre) {
      var campo = formulario.querySelector('input[type="hidden"][name="' + nombre + '"]');
      return campo ? campo.value : '';
    }

    function sincronizarMonto(valor) {
      asignarOculto('monto', valor);

      if (campoOtro && inputOtro) {
        var esOtro = valor === 'otro';
        campoOtro.hidden = !esOtro;
        inputOtro.required = esOtro;
        if (!esOtro) {
          inputOtro.value = '';
        }
      }
    }

    formulario.querySelectorAll('[data-grupo]').forEach(function (grupo) {
      var nombre = grupo.getAttribute('data-grupo');

      grupo.addEventListener('click', function (e) {
        var boton = e.target.closest('button[data-valor]');
        if (!boton) return;

        grupo.querySelectorAll('button[data-valor]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === boton ? 'true' : 'false');
        });

        var valor = boton.getAttribute('data-valor');

        if (nombre === 'frecuencia') {
          asignarOculto('frecuencia', valor);
          if (avisoMensual) {
            avisoMensual.hidden = valor !== 'mensual';
          }
        } else if (nombre === 'monto') {
          sincronizarMonto(valor);
          if (valor === 'otro' && inputOtro) {
            inputOtro.focus();
          }
        } else {
          asignarOculto(nombre, valor);
        }
      });
    });

    if (inputOtro) {
      inputOtro.addEventListener('input', function () {
        if (inputOtro.value.trim() !== '') {
          asignarOculto('monto', 'otro');
        }
      });
    }

    formulario.addEventListener('submit', function () {
      if (grupoFrecuencia) {
        var freqActiva = grupoFrecuencia.querySelector('button[data-valor][aria-pressed="true"]');
        if (freqActiva) {
          asignarOculto('frecuencia', freqActiva.getAttribute('data-valor'));
        }
      }

      if (grupoMonto) {
        var montoActivo = grupoMonto.querySelector('button[data-valor][aria-pressed="true"]');
        if (montoActivo) {
          asignarOculto('monto', montoActivo.getAttribute('data-valor'));
        }
      }

      if (campoOtro && !campoOtro.hidden && inputOtro && inputOtro.value.trim() !== '') {
        asignarOculto('monto', 'otro');
      }

      if (!botonEnviar || botonEnviar.disabled) return;
      botonEnviar.disabled = true;

      var esMensual = obtenerOculto('frecuencia') === 'mensual';
      var textoEnviando = esMensual
        ? (botonEnviar.getAttribute('data-texto-enviando-mensual') || 'Activando aporte mensual…')
        : (botonEnviar.getAttribute('data-texto-enviando') || 'Procesando…');

      botonEnviar.textContent = textoEnviando;
    });

    // Si el usuario vuelve con el botón "Atrás" del navegador, restaurar botón y estado visual.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted && botonEnviar) {
        botonEnviar.disabled = false;
        botonEnviar.innerHTML = htmlOriginalBoton;
      }

      if (grupoMonto) {
        var montoActivo = grupoMonto.querySelector('button[data-valor][aria-pressed="true"]');
        if (montoActivo) {
          sincronizarMonto(montoActivo.getAttribute('data-valor'));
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