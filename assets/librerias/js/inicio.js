(function ($) {
  'use strict';
  $(function () {
    var $carrusel = $('#carrusel-inicio');
    if (!$carrusel.length || typeof $.fn.slick !== 'function') return;

    var $pista = $carrusel.find('.hero-inicio-pista');
    var $diapositivas = $pista.children('.hero-inicio-diapositiva');
    if ($diapositivas.length < 2) return;

    var $contador = $carrusel.find('.hero-inicio-contador');
    var $puntos = $carrusel.find('.hero-inicio-puntos span');
    var reduccionDeMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
  });
}(jQuery));
document.addEventListener('DOMContentLoaded', function () {
    const mapaAsuntos = {
        'voluntariado-practica': 'Voluntariado / Práctica'
    };

    const normalizar = (txt) =>
        String(txt)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim()
            .toLowerCase();

    function aplicarAsunto(asuntoParam) {
        if (!asuntoParam) return false;

        // Si tu formulario CF7 tiene más de un <select>, deja solo el selector con el name exacto de tu campo Asunto
        const campoAsunto = document.querySelector(
            '.wpcf7-form select[name="asunto"], .wpcf7-form select[name="your-subject"], .wpcf7-form select[name="motivo"], .wpcf7-form select'
        );

        if (!campoAsunto) return false;

        const valorObjetivo = mapaAsuntos[asuntoParam] || asuntoParam;
        const objetivoNorm = normalizar(valorObjetivo);

        if (campoAsunto.tagName === 'SELECT') {
            const opcion = Array.from(campoAsunto.options).find(
                (opt) =>
                    normalizar(opt.value) === objetivoNorm ||
                    normalizar(opt.text) === objetivoNorm
            );

            if (opcion) {
                campoAsunto.value = opcion.value;
                campoAsunto.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            }
        } else {
            campoAsunto.value = valorObjetivo;
            campoAsunto.dispatchEvent(new Event('input', { bubbles: true }));
            return true;
        }

        return false;
    }

    // 1. Carga directa o llegada desde otra página con ?asunto=...
    const paramsIniciales = new URLSearchParams(window.location.search);
    aplicarAsunto(paramsIniciales.get('asunto'));

    // 2. Clic dentro de la misma página (Inicio -> sección contacto en Inicio) sin recargar
    document.addEventListener('click', function (e) {
        const enlace = e.target.closest('a[href*="asunto="]');
        if (!enlace || enlace.target === '_blank') return;

        let destino;
        try {
            destino = new URL(enlace.href, window.location.origin);
        } catch (err) {
            return;
        }

        const rutaActual = window.location.pathname.replace(/\/+$/, '');
        const rutaDestino = destino.pathname.replace(/\/+$/, '');

        if (destino.origin === window.location.origin && rutaDestino === rutaActual) {
            const asunto = destino.searchParams.get('asunto');
            const ancla = destino.hash ? document.querySelector(destino.hash) : null;

            if (aplicarAsunto(asunto)) {
                e.preventDefault();
                if (ancla) {
                    ancla.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                window.history.replaceState(null, '', destino.pathname + destino.search + destino.hash);
            }
        }
    });
});