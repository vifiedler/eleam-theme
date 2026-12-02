document.addEventListener('DOMContentLoaded', function () {
  var carrusel = document.querySelector('.alianzas-carrusel');
  if (!carrusel) return;

  var pista = carrusel.querySelector('.alianzas-pista');
  var anterior = carrusel.querySelector('.alianzas-flecha-anterior');
  var siguiente = carrusel.querySelector('.alianzas-flecha-siguiente');
  var movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)');

  function actualizar() {
    var desborda = pista.scrollWidth - pista.clientWidth > 1;
    anterior.hidden = !desborda;
    siguiente.hidden = !desborda;
    if (desborda) {
      pista.setAttribute('tabindex', '0');
    } else {
      pista.removeAttribute('tabindex');
    }
    anterior.disabled = pista.scrollLeft <= 1;
    siguiente.disabled = pista.scrollLeft + pista.clientWidth >= pista.scrollWidth - 1;
  }

  function desplazar(direccion) {
    var item = pista.querySelector('.alianzas-item');
    var separacion = parseFloat(getComputedStyle(pista).columnGap) || 0;
    pista.scrollBy({
      left: direccion * (item.offsetWidth + separacion),
      behavior: movimientoReducido.matches ? 'auto' : 'smooth'
    });
  }

  anterior.addEventListener('click', function () { desplazar(-1); });
  siguiente.addEventListener('click', function () { desplazar(1); });
  pista.addEventListener('scroll', actualizar, { passive: true });
  window.addEventListener('resize', actualizar);
  window.addEventListener('load', actualizar);
  actualizar();
});
