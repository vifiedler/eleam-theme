
(function ($) {
  'use strict';

  $(function () {
    const VELOCIDAD_AUTOPLAY = 15000;
    const VELOCIDAD_MANUAL = 1800;
    const HITOS_POR_FLECHA = 1;

    const formatoFecha = new Intl.DateTimeFormat('es-CL', {
      day: 'numeric',
      month: 'long',
      timeZone: 'UTC'
    });

    /**
     * Comprueba que una fecha ISO sea válida.
     */
    function fechaValida(valor) {
      if (
        typeof valor !== 'string' ||
        !/^\d{4}-\d{2}-\d{2}$/.test(valor)
      ) {
        return false;
      }

      const [anio, mes, dia] = valor.split('-').map(Number);

      const fecha = new Date(Date.UTC(anio, mes - 1, dia));

      return (
        fecha.getUTCFullYear() === anio &&
        fecha.getUTCMonth() === mes - 1 &&
        fecha.getUTCDate() === dia
      );
    }

    /**
     * Convierte YYYY-MM-DD a una fecha legible en español.
     */
    function formatearFecha(valor) {
      const [anio, mes, dia] = valor.split('-').map(Number);

      return formatoFecha.format(
        new Date(Date.UTC(anio, mes - 1, dia))
      );
    }

    /**
     * Normaliza y valida los acontecimientos recibidos.
     */
    function normalizarEventos(datos) {
      if (!datos || !Array.isArray(datos.eventos)) {
        return [];
      }

      return datos.eventos
        .map(function (evento) {
          if (!evento || typeof evento !== 'object') {
            return null;
          }

          const titulo = typeof evento.titulo === 'string'
            ? evento.titulo.trim()
            : '';

          const inicio = evento.fecha_inicio;
          const termino = evento.fecha_termino || inicio;

          if (
            !titulo ||
            !fechaValida(inicio) ||
            !fechaValida(termino) ||
            termino < inicio
          ) {
            return null;
          }

          return {
            titulo: titulo,
            fecha_inicio: inicio,
            fecha_termino: termino
          };
        })
        .filter(Boolean)
        .sort(function (a, b) {
          return a.fecha_inicio.localeCompare(b.fecha_inicio);
        });
    }

    /**
     * Construye una tarjeta con los mismos elementos y
     * clases que utiliza actualmente el tema.
     *
     * textContent evita insertar HTML externo sin sanitizar.
     */
    function crearTarjeta(evento) {
      const articulo = document.createElement('article');
      articulo.className = 'calendario-liturgico-hito';

      const tarjeta = document.createElement('div');
      tarjeta.className = 'calendario-liturgico-tarjeta';

      const titulo = document.createElement('h3');
      titulo.textContent = evento.titulo;

      tarjeta.appendChild(titulo);

      const fecha = document.createElement('time');
      fecha.dateTime = evento.fecha_inicio;

      let fechaTexto = formatearFecha(evento.fecha_inicio);

      if (evento.fecha_inicio !== evento.fecha_termino) {
        fechaTexto += ' al ' +
          formatearFecha(evento.fecha_termino);
      }

      fecha.textContent = fechaTexto;

      articulo.appendChild(tarjeta);
      articulo.appendChild(fecha);

      return articulo;
    }

    /**
     * Sustituye los hitos de respaldo por los de la API.
     */
    function renderizarEventos($pista, eventos) {
      const fragmento = document.createDocumentFragment();

      eventos.forEach(function (evento) {
        fragmento.appendChild(crearTarjeta(evento));
      });

      $pista.empty().append(fragmento);
    }

    /**
     * Inicializa Slick y conserva las animaciones originales.
     */
    function inicializarCarrusel($pista, $calendario) {
      if ($pista.hasClass('slick-initialized')) {
        return;
      }

      const cantidad = $pista.children(
        '.calendario-liturgico-hito'
      ).length;

      if (cantidad < 2) {
        return;
      }

      const $botonPlay = $calendario.find(
        '[data-calendario-accion="reproducir"]'
      );

      const $botonPausa = $calendario.find(
        '[data-calendario-accion="pausar"]'
      );

      let reproduciendo = false;
      let navegacionManual = false;
      let animacionActiva = null;
      let trackAnimado = null;
      let siguienteFrame = null;

      $botonPausa.remove();

      $pista.slick({
        accessibility: true,
        arrows: false,
        autoplay: false,
        cssEase: 'linear',
        infinite: true,
        pauseOnFocus: false,
        pauseOnHover: false,
        slidesToScroll: 1,
        slidesToShow: Math.min(4, cantidad - 1),
        speed: VELOCIDAD_AUTOPLAY,
        swipe: false,
        touchMove: false,
        waitForAnimate: false,
        responsive: [
          {
            breakpoint: 992,
            settings: {
              slidesToShow: Math.min(3, cantidad - 1)
            }
          },
          {
            breakpoint: 768,
            settings: {
              slidesToShow: Math.min(2, cantidad - 1)
            }
          },
          {
            breakpoint: 576,
            settings: {
              slidesToShow: 1
            }
          }
        ]
      });

      const slick = $pista.slick('getSlick');

      function obtenerTrack() {
        return slick.$slideTrack[0];
      }

      obtenerTrack().style.setProperty(
        'transition',
        'none',
        'important'
      );

      /**
       * Actualiza el botón de reproducir/pausar.
       */
      function actualizarBoton() {
        const accion = reproduciendo
          ? 'Pausar calendario'
          : 'Reproducir calendario';

        $botonPlay.attr({
          'aria-label': accion,
          'aria-pressed': String(reproduciendo),
          title: accion
        });

        $botonPlay.find('.bi')
          .removeClass('bi-play-fill bi-pause-fill')
          .addClass(
            reproduciendo ? 'bi-pause-fill' : 'bi-play-fill'
          );
      }

      /**
       * Cancela una navegación programada.
       */
      function cancelarSiguienteFrame() {
        if (siguienteFrame !== null) {
          cancelAnimationFrame(siguienteFrame);
          siguienteFrame = null;
        }
      }

      /**
       * Detiene la animación conservando su posición.
       */
      function congelarYCancelar() {
        if (!animacionActiva) {
          return;
        }

        const track = trackAnimado;
        const posicion = window.getComputedStyle(
          track
        ).transform;

        const animacionAnterior = animacionActiva;

        animacionActiva = null;
        trackAnimado = null;

        animacionAnterior.onfinish = null;
        animacionAnterior.cancel();

        track.style.setProperty(
          'transition',
          'none',
          'important'
        );

        if (posicion !== 'none') {
          track.style.transform = posicion;
        }

        slick.animating = false;
      }

      /**
       * Programa el siguiente hito en reproducción continua.
       */
      function programarSiguienteHito() {
        cancelarSiguienteFrame();

        if (!reproduciendo) {
          return;
        }

        siguienteFrame = requestAnimationFrame(function () {
          siguienteFrame = null;

          if (
            !reproduciendo ||
            animacionActiva ||
            slick.unslicked
          ) {
            return;
          }

          navegacionManual = false;
          $pista.slick('slickNext');
        });
      }

      /**
       * Animación personalizada de Slick.
       * Mantiene las velocidades originales.
       */
      slick.animateSlide = function (destino, callback) {
        if (animacionActiva) {
          congelarYCancelar();
        }

        const track = obtenerTrack();
        const desde = window.getComputedStyle(
          track
        ).transform;

        const posicion = slick.options.rtl &&
          !slick.options.vertical
          ? -destino
          : destino;

        const hasta = slick.options.vertical
          ? `translate3d(0px, ${Math.ceil(posicion)}px, 0px)`
          : `translate3d(${Math.ceil(posicion)}px, 0px, 0px)`;

        const duracion = navegacionManual
          ? VELOCIDAD_MANUAL
          : VELOCIDAD_AUTOPLAY;

        const easing = navegacionManual
          ? 'ease-in'
          : 'linear';

        track.style.setProperty(
          'transition',
          'none',
          'important'
        );

        const animacion = track.animate(
          [
            {
              transform: desde === 'none'
                ? 'translate3d(0px, 0px, 0px)'
                : desde
            },
            {
              transform: hasta
            }
          ],
          {
            duration: duracion,
            easing: easing,
            fill: 'forwards'
          }
        );

        animacionActiva = animacion;
        trackAnimado = track;

        animacion.onfinish = function () {
          if (animacionActiva !== animacion) {
            return;
          }

          track.style.transform = hasta;

          animacionActiva = null;
          trackAnimado = null;

          animacion.cancel();

          if (typeof callback === 'function') {
            callback.call(slick);
          }

          navegacionManual = false;
          programarSiguienteHito();
        };
      };

      /**
       * Recupera el estado tras reinicializar Slick.
       */
      $pista.on('reInit.calendario', function () {
        cancelarSiguienteFrame();

        if (animacionActiva) {
          animacionActiva.onfinish = null;
          animacionActiva.cancel();

          animacionActiva = null;
          trackAnimado = null;
        }

        slick.animating = false;
        programarSiguienteHito();
      });

      /**
       * Navegación manual: un acontecimiento por pulsación.
       */
      function moverUnHito(direccion) {
        cancelarSiguienteFrame();
        congelarYCancelar();

        navegacionManual = true;

        const indiceActual = $pista.slick(
          'slickCurrentSlide'
        );

        $pista.slick(
          'slickGoTo',
          indiceActual + direccion * HITOS_POR_FLECHA
        );

        if (!animacionActiva) {
          navegacionManual = false;
          programarSiguienteHito();
        }
      }

      $calendario
        .find('[data-calendario-accion="anterior"]')
        .on('click.calendario', function () {
          moverUnHito(-1);
        });

      $calendario
        .find('[data-calendario-accion="siguiente"]')
        .on('click.calendario', function () {
          moverUnHito(1);
        });

      /**
       * Reproducción y pausa del calendario.
       */
      $botonPlay.on('click.calendario', function () {
        reproduciendo = !reproduciendo;

        if (reproduciendo) {
          if (animacionActiva) {
            if (animacionActiva.playState === 'paused') {
              animacionActiva.play();
            }
          } else {
            programarSiguienteHito();
          }
        } else {
          cancelarSiguienteFrame();

          if (animacionActiva) {
            animacionActiva.pause();
          }
        }

        actualizarBoton();
      });

      actualizarBoton();
    }

    /**
     * Consulta asíncrona del calendario mediante WordPress REST.
     * No bloquea la carga inicial de la página.
     */
    async function cargarCalendario($calendario) {
      const $pista = $calendario.find(
        '.calendario-liturgico-pista'
      );

      const $controles = $calendario.find(
        '.calendario-liturgico-controles'
      );

      const $estado = $calendario.find(
        '[data-calendario-estado]'
      );

      const url = $calendario.attr('data-calendario-url');

      const cantidadRespaldo = $pista.children(
        '.calendario-liturgico-hito'
      ).length;

      let origen = 'respaldo';

      try {
        if (!url) {
          throw new Error('No se encontró la URL del calendario.');
        }

        const respuesta = await fetch(url, {
          method: 'GET',
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json'
          }
        });

        if (!respuesta.ok) {
          throw new Error(
            `Error HTTP ${respuesta.status}`
          );
        }

        const datos = await respuesta.json();
        const eventos = normalizarEventos(datos);

        if (eventos.length === 0) {
          throw new Error(
            'La API no entregó acontecimientos válidos.'
          );
        }

        renderizarEventos($pista, eventos);

        origen = datos.fuente || 'api';

        $estado.text(
          'Calendario litúrgico actualizado correctamente.'
        );

      } catch (error) {
        console.warn(
          'Calendario: no se pudo obtener la información automática.',
          error
        );

        if (cantidadRespaldo > 0) {
          $estado.text(
            'Mostrando el calendario de respaldo.'
          );
        } else {
          const $mensaje = $pista.find(
            '[data-calendario-mensaje]'
          );

          if ($mensaje.length) {
            $mensaje.text(
              'El calendario litúrgico no está disponible.'
            );
          } else {
            $pista.append(
              $('<p>', {
                class: 'text-center mb-0',
                text: 'El calendario litúrgico no está disponible.'
              })
            );
          }

          $estado.text(
            'No fue posible cargar el calendario litúrgico.'
          );
        }
      }

      const cantidad = $pista.children(
        '.calendario-liturgico-hito'
      ).length;

      if (
        cantidad > 1 &&
        typeof $.fn.slick === 'function'
      ) {
        inicializarCarrusel($pista, $calendario);
        $controles.prop('hidden', false);
      } else {
        $controles.prop('hidden', true);

        if (cantidad > 1) {
          console.error(
            'Calendario: Slick no está disponible.'
          );
        }
      }

      $pista.attr('aria-busy', 'false');

      console.info(
        `Calendario: ${cantidad} acontecimientos cargados (${origen}).`
      );
    }

    /**
     * Inicialización de todos los calendarios presentes.
     */
    $('.calendario-liturgico').each(function () {
      cargarCalendario($(this));
    });

  });
}(jQuery));
