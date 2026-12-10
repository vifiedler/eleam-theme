(function ($) {
  'use strict';

  $(function () {
    var reduccionDeMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Carrusel principal del Hero
    var $carrusel = $('#carrusel-inicio');
    if ($carrusel.length && typeof $.fn.slick === 'function') {
      var $pista = $carrusel.find('.hero-inicio-pista');
      var $diapositivas = $pista.children('.hero-inicio-diapositiva');

      if ($diapositivas.length >= 2) {
        var $contador = $carrusel.find('.hero-inicio-contador');
        var $puntos = $carrusel.find('.hero-inicio-puntos span');

        $pista.on('init reInit afterChange', function (event, slick, currentSlide) {
          var indice = currentSlide || 0;
          $contador.text((indice + 1) + ' de ' + slick.slideCount);
          $puntos.removeClass('esta-activo').eq(indice).addClass('esta-activo');
          $pista.find('.slick-slide').attr('aria-hidden', 'true');
          $pista.find('.slick-active').removeAttr('aria-hidden');
        });

        $pista.slick({
          accessibility: true,
          adaptiveHeight: false,
          arrows: false,
          autoplay: !reduccionDeMovimiento,
          autoplaySpeed: 3500,
          centerMode: $diapositivas.length > 2,
          centerPadding: '8%',
          slidesToShow: 1,
          slidesToScroll: 1,
          fade: false,
          speed: 900,
          cssEase: 'ease-in-out',
          infinite: true,
          pauseOnHover: false,
          pauseOnFocus: true,
          responsive: [{ breakpoint: 576, settings: { centerMode: false, centerPadding: '0', slidesToShow: 1 } }]
        });

        $carrusel.find('.hero-inicio-flecha-anterior').on('click', function () { $pista.slick('slickPrev'); });
        $carrusel.find('.hero-inicio-flecha-siguiente').on('click', function () { $pista.slick('slickNext'); });
      }
    }

    // 2. Preselección de asunto en el formulario CF7 (#contacto)
    var mapaAsuntos = {
      'voluntariado-practica': 'Voluntariado / Práctica'
    };

    function normalizar(texto) {
      return String(texto)
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
    }

    function obtenerCampoAsunto() {
      var formulario = document.querySelector('#contacto .formulario-contacto .wpcf7-form');
      if (!formulario) return null;

      return formulario.querySelector(
        'select[name="asunto"], select[name="your-subject"], select[name="motivo"], input[name="asunto"], input[name="your-subject"], select'
      );
    }

    function aplicarAsunto(claveAsunto) {
      if (!claveAsunto) return false;

      var campo = obtenerCampoAsunto();
      if (!campo) return false;

      var valorObjetivo = mapaAsuntos[claveAsunto] || claveAsunto;
      var objetivoNorm = normalizar(valorObjetivo);

      if (campo.tagName === 'SELECT') {
        var opciones = Array.prototype.slice.call(campo.options);
        var opcion = opciones.find(function (opt) {
          return normalizar(opt.value) === objetivoNorm || normalizar(opt.text) === objetivoNorm;
        });

        // Respaldo si el texto en CF7 varía levemente (ej. "Voluntariado o práctica")
        if (!opcion && claveAsunto === 'voluntariado-practica') {
          opcion = opciones.find(function (opt) {
            var txt = normalizar(opt.text + ' ' + opt.value);
            return txt.indexOf('voluntariado') !== -1 || txt.indexOf('practica') !== -1;
          });
        }

        if (!opcion) return false;

        campo.value = opcion.value;
        campo.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
      }

      campo.value = valorObjetivo;
      campo.dispatchEvent(new Event('input', { bubbles: true }));
      return true;
    }

    function desplazarAContacto() {
      var destino = window.innerWidth < 992
        ? document.querySelector('#contacto .formulario-contacto') || document.getElementById('contacto')
        : document.getElementById('contacto');

      if (destino) {
        destino.scrollIntoView({
          behavior: reduccionDeMovimiento ? 'auto' : 'smooth',
          block: 'start'
        });
      }
    }

    // Carga directa con ?asunto=...
    var paramsIniciales = new URLSearchParams(window.location.search);
    var asuntoInicial = paramsIniciales.get('asunto');
    if (asuntoInicial) {
      aplicarAsunto(asuntoInicial);
    }

    // Clic en el botón de Alianzas (o cualquier enlace interno hacia #contacto) sin recargar
    document.addEventListener('click', function (e) {
      var enlace = e.target.closest('a[data-asunto-contacto], a[href*="asunto="]');
      if (!enlace || enlace.target === '_blank') return;

      var urlDestino;
      try {
        urlDestino = new URL(enlace.href, window.location.origin);
      } catch (err) {
        return;
      }

      var rutaActual = window.location.pathname.replace(/\/+$/, '');
      var rutaDestino = urlDestino.pathname.replace(/\/+$/, '');
      var mismaPagina = urlDestino.origin === window.location.origin && rutaDestino === rutaActual;

      if (!mismaPagina || !document.getElementById('contacto')) return;

      var asunto = urlDestino.searchParams.get('asunto') || enlace.getAttribute('data-asunto-contacto');
      if (!asunto) return;

      e.preventDefault();
      aplicarAsunto(asunto);
      desplazarAContacto();
      window.history.replaceState(null, '', '#contacto');
    });
  });
}(jQuery));