document.addEventListener('DOMContentLoaded', function () {
  var carrusel = document.querySelector('.alianzas-carrusel');
  if (!carrusel) return;

  var pista = carrusel.querySelector('.alianzas-pista');
  var anterior = carrusel.querySelector('.alianzas-flecha-anterior');
  var siguiente = carrusel.querySelector('.alianzas-flecha-siguiente');
  var movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)');
  var intervalo = 3500;
  var temporizador = null;
  var pausado = false;

  function desborda() {
    return pista.scrollWidth - pista.clientWidth > 1;
  }

  function actualizar() {
    var activo = desborda();
    anterior.hidden = !activo;
    siguiente.hidden = !activo;
    if (activo) {
      pista.setAttribute('tabindex', '0');
      iniciar();
    } else {
      pista.removeAttribute('tabindex');
      detener();
    }
  }

  function desplazar(direccion) {
    var item = pista.querySelector('.alianzas-item');
    var separacion = parseFloat(getComputedStyle(pista).columnGap) || 0;
    var paso = item.offsetWidth + separacion;
    var maximo = pista.scrollWidth - pista.clientWidth;
    var destino = pista.scrollLeft + direccion * paso;

    if (direccion > 0 && pista.scrollLeft >= maximo - 1) {
      destino = 0;
    } else if (direccion < 0 && pista.scrollLeft <= 1) {
      destino = maximo;
    }

    pista.scrollTo({ left: destino, behavior: movimientoReducido.matches ? 'auto' : 'smooth' });
  }

  function detener() {
    clearInterval(temporizador);
    temporizador = null;
  }

  function iniciar() {
    detener();
    if (movimientoReducido.matches || pausado || !desborda()) return;
    temporizador = setInterval(function () { desplazar(1); }, intervalo);
  }

  function pausar() {
    pausado = true;
    detener();
  }

  function reanudar() {
    pausado = false;
    iniciar();
  }

  anterior.addEventListener('click', function () { desplazar(-1); iniciar(); });
  siguiente.addEventListener('click', function () { desplazar(1); iniciar(); });

  carrusel.addEventListener('mouseenter', pausar);
  carrusel.addEventListener('mouseleave', reanudar);
  carrusel.addEventListener('focusin', pausar);
  carrusel.addEventListener('focusout', reanudar);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { detener(); } else { iniciar(); }
  });

  window.addEventListener('resize', actualizar);
  window.addEventListener('load', actualizar);
  movimientoReducido.addEventListener('change', iniciar);
  actualizar();
});
