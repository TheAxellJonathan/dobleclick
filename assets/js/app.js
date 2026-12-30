/* DobleClick.exe - validación del lado del cliente (la validación real siempre se repite en el servidor) */
(function () {
  'use strict';

  document.querySelectorAll('[data-carousel-toggle]').forEach(function (controlCarrusel) {
    var selectorCarrusel = controlCarrusel.getAttribute('data-carousel-toggle');
    var elementoCarrusel = selectorCarrusel ? document.querySelector(selectorCarrusel) : null;
    if (!elementoCarrusel || !window.bootstrap || !window.bootstrap.Carousel) return;

    var carrusel = window.bootstrap.Carousel.getOrCreateInstance(elementoCarrusel);
    var carruselPausado = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (carruselPausado) carrusel.pause();

    function actualizarControlCarrusel() {
      controlCarrusel.setAttribute('aria-pressed', carruselPausado ? 'true' : 'false');
      controlCarrusel.setAttribute('aria-label', carruselPausado ? 'Reanudar carrusel' : 'Pausar carrusel');
      controlCarrusel.classList.toggle('is-paused', carruselPausado);
      var span = controlCarrusel.querySelector('span');
      if (span) span.textContent = carruselPausado ? '▶' : 'Ⅱ';
    }

    controlCarrusel.addEventListener('click', function () {
      carruselPausado = !carruselPausado;
      if (carruselPausado) carrusel.pause();
      else carrusel.cycle();
      actualizarControlCarrusel();
    });

    actualizarControlCarrusel();
  });

  var animacionBusqueda = document.querySelector('[data-busqueda-animation]');
  var resultadosBusqueda = document.querySelector('[data-busqueda-results]');
  if (animacionBusqueda && resultadosBusqueda) {
    var estadoBusquedaContratar = document.querySelector('[data-busqueda-status]');
    var mensajeBusqueda = document.querySelector('[data-busqueda-message]');
    var reducirMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reducirMovimiento) {
      animacionBusqueda.hidden = true;
      resultadosBusqueda.hidden = false;
      if (estadoBusquedaContratar) estadoBusquedaContratar.textContent = 'Opciones encontradas para tu búsqueda.';
    } else {
      animacionBusqueda.hidden = false;
      animacionBusqueda.setAttribute('aria-hidden', 'false');
      resultadosBusqueda.hidden = true;
      if (estadoBusquedaContratar) estadoBusquedaContratar.textContent = 'Buscando las mejores opciones para ti.';

      var mensajesBusqueda = [
        'Revisando servicios y profesionales…',
        'Comparando calificaciones y propuestas…',
        'Casi listo. Encontramos opciones para ti…'
      ];
      var pasoBusqueda = 0;
      var temporizadorMensajes = window.setInterval(function () {
        pasoBusqueda++;
        if (pasoBusqueda < mensajesBusqueda.length && mensajeBusqueda) {
          mensajeBusqueda.textContent = mensajesBusqueda[pasoBusqueda];
        } else {
          window.clearInterval(temporizadorMensajes);
        }
      }, 700);

      window.setTimeout(function () {
        window.clearInterval(temporizadorMensajes);
        animacionBusqueda.hidden = true;
        animacionBusqueda.setAttribute('aria-hidden', 'true');
        resultadosBusqueda.hidden = false;
        resultadosBusqueda.classList.add('matching-results-visible');
        if (estadoBusquedaContratar) estadoBusquedaContratar.textContent = 'Opciones encontradas para tu búsqueda.';
      }, 2300);
    }
  }

  // Validación nativa de Bootstrap en formularios con .needs-validation
  document.querySelectorAll('form.needs-validation').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      var p1 = f.querySelector('[name="password"]');
      var p2 = f.querySelector('[name="password2"]');
      if (p1 && p2) {
        p2.setCustomValidity(p1.value !== p2.value ? 'Las contraseñas no coinciden' : '');
      }
      if (!f.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      f.classList.add('was-validated');
    });
  });

  // Evita doble clic en botones de envío (complementa al identificador único de solicitud del servidor)
  document.querySelectorAll('form[data-una-vez]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type="submit"]');
      if (b && f.checkValidity()) { setTimeout(function () { b.disabled = true; b.textContent = 'Procesando…'; }, 0); }
    });
  });

  // Sugerencias AJAX del buscador principal; el formulario sigue funcionando sin JavaScript.
  var campoBusqueda = document.getElementById('q');
  var sugerenciasBusqueda = document.getElementById('sugerencias-busqueda');
  if (campoBusqueda && sugerenciasBusqueda && campoBusqueda.form) {
    var formularioBusqueda = campoBusqueda.form;
    var estadoBusqueda = document.getElementById('estado-busqueda');
    var temporizadorBusqueda;
    var solicitudBusqueda = null;

    function ocultarSugerencias() {
      sugerenciasBusqueda.hidden = true;
      sugerenciasBusqueda.replaceChildren();
      campoBusqueda.setAttribute('aria-expanded', 'false');
    }

    function mostrarMensajeBusqueda(mensaje) {
      sugerenciasBusqueda.replaceChildren();
      var aviso = document.createElement('div');
      aviso.className = 'search-empty';
      aviso.textContent = mensaje;
      sugerenciasBusqueda.appendChild(aviso);
      sugerenciasBusqueda.hidden = false;
      campoBusqueda.setAttribute('aria-expanded', 'true');
    }

    function mostrarResultadosBusqueda(resultados) {
      sugerenciasBusqueda.replaceChildren();
      if (!resultados.length) {
        mostrarMensajeBusqueda('No encontramos servicios con esa búsqueda.');
        return;
      }

      resultados.forEach(function (resultado) {
        if (!resultado || typeof resultado.url !== 'string' || typeof resultado.titulo !== 'string') return;
        var destino = new URL(resultado.url, window.location.href);
        if (destino.origin !== window.location.origin) return;

        var enlace = document.createElement('a');
        enlace.className = 'search-result';
        enlace.href = destino.href;
        var titulo = document.createElement('span');
        titulo.className = 'search-result-title';
        titulo.textContent = resultado.titulo;
        var detalle = document.createElement('span');
        detalle.className = 'search-result-detail';
        detalle.textContent = [resultado.categoria, resultado.profesional, resultado.precio].filter(Boolean).join(' · ');
        enlace.appendChild(titulo);
        enlace.appendChild(detalle);
        var item = document.createElement('div');
        item.setAttribute('role', 'listitem');
        item.appendChild(enlace);
        sugerenciasBusqueda.appendChild(item);
      });

      if (!sugerenciasBusqueda.childElementCount) {
        mostrarMensajeBusqueda('No encontramos servicios con esa búsqueda.');
        return;
      }
      sugerenciasBusqueda.hidden = false;
      campoBusqueda.setAttribute('aria-expanded', 'true');
    }

    campoBusqueda.addEventListener('input', function () {
      var termino = campoBusqueda.value.trim();
      window.clearTimeout(temporizadorBusqueda);
      if (solicitudBusqueda) solicitudBusqueda.abort();
      if (termino.length < 2) {
        ocultarSugerencias();
        if (estadoBusqueda) estadoBusqueda.textContent = '';
        return;
      }

      temporizadorBusqueda = window.setTimeout(function () {
        solicitudBusqueda = new AbortController();
        mostrarMensajeBusqueda('Buscando servicios…');
        if (estadoBusqueda) estadoBusqueda.textContent = 'Buscando servicios.';
        var url = formularioBusqueda.getAttribute('data-autocomplete-url')
          + '?q=' + encodeURIComponent(termino);
        fetch(url, {
          headers: { Accept: 'application/json' },
          signal: solicitudBusqueda.signal
        }).then(function (respuesta) {
          if (!respuesta.ok) throw new Error('No se pudieron cargar las sugerencias.');
          return respuesta.json();
        }).then(function (resultados) {
          if (!Array.isArray(resultados)) throw new Error('La respuesta de búsqueda no es válida.');
          if (campoBusqueda.value.trim() !== termino) return;
          mostrarResultadosBusqueda(resultados);
          if (estadoBusqueda) estadoBusqueda.textContent = resultados.length
            ? resultados.length + ' sugerencias disponibles.'
            : 'No encontramos servicios con esa búsqueda.';
        }).catch(function (error) {
          if (error.name === 'AbortError') return;
          mostrarMensajeBusqueda('No pudimos cargar resultados. Intenta de nuevo o presiona Buscar.');
          if (estadoBusqueda) estadoBusqueda.textContent = 'No se pudieron cargar las sugerencias.';
        });
      }, 220);
    });

    campoBusqueda.addEventListener('keydown', function (evento) {
      if (evento.key === 'Escape') ocultarSugerencias();
    });

    document.addEventListener('pointerdown', function (evento) {
      if (!formularioBusqueda.contains(evento.target)) ocultarSugerencias();
    });
  }

  document.querySelectorAll('[data-share-platform]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      var marca = document.querySelector('.footer-brand');
      if (!marca) return;
      var enlaceSitio = encodeURIComponent(marca.href);
      var plataforma = boton.getAttribute('data-share-platform');
      var destino;
      if (plataforma === 'whatsapp') {
        destino = 'https://api.whatsapp.com/send?text=' + encodeURIComponent('Conoce DobleClick.exe: ' + marca.href);
      } else if (plataforma === 'facebook') {
        destino = 'https://www.facebook.com/sharer/sharer.php?u=' + enlaceSitio;
      } else if (plataforma === 'linkedin') {
        destino = 'https://www.linkedin.com/sharing/share-offsite/?url=' + enlaceSitio;
      }
      if (destino) window.open(destino, '_blank', 'noopener,noreferrer');
    });
  });

  // Etapas dinámicas del formulario de cotización
  var cont = document.getElementById('etapas');
  var btnAdd = document.getElementById('agregar-etapa');
  if (cont && btnAdd) {
    var max = 10;
    function renumerar() {
      var filas = cont.querySelectorAll('.etapa-fila');
      filas.forEach(function (fila, i) {
        fila.querySelector('.etapa-num').textContent = 'Etapa ' + (i + 1);
        fila.querySelectorAll('[data-campo]').forEach(function (inp) {
          inp.name = 'etapas[' + i + '][' + inp.getAttribute('data-campo') + ']';
        });
      });
      btnAdd.disabled = filas.length >= max;
      calcularTotal();
    }
    function calcularTotal() {
      var t = 0;
      cont.querySelectorAll('[data-campo="monto"]').forEach(function (i) { var v = parseFloat(i.value); if (!isNaN(v) && v > 0) t += v; });
      var out = document.getElementById('total-cot');
      if (out) out.textContent = '$' + t.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
    }
    btnAdd.addEventListener('click', function () {
      var base = cont.querySelector('.etapa-fila');
      var n = base.cloneNode(true);
      n.querySelectorAll('input, textarea').forEach(function (i) { i.value = ''; });
      cont.appendChild(n);
      renumerar();
    });
    cont.addEventListener('click', function (ev) {
      if (ev.target.classList.contains('quitar-etapa')) {
        if (cont.querySelectorAll('.etapa-fila').length > 1) { ev.target.closest('.etapa-fila').remove(); renumerar(); }
      }
    });
    cont.addEventListener('input', calcularTotal);
    renumerar();
  }

  // Formato de tarjeta ficticia
  var tarj = document.getElementById('tarjeta-numero');
  if (tarj) {
    tarj.addEventListener('input', function () {
      var v = tarj.value.replace(/\D/g, '').slice(0, 19);
      tarj.value = v.replace(/(.{4})/g, '$1 ').trim();
    });
  }

  // Solo dígitos en código de verificación de registro
  var otp = document.getElementById('codigo');
  if (otp) {
    otp.addEventListener('input', function () {
      otp.value = otp.value.replace(/\D/g, '').slice(0, 6);
    });
  }

  // Entrada suave al hacer scroll y contadores animados (respetando prefers-reduced-motion)
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var revealItems = document.querySelectorAll('[data-reveal]');
  var counterItems = document.querySelectorAll('[data-counter]');

  function animarContador(el) {
    if (el.dataset.counted === '1') return;
    el.dataset.counted = '1';
    var objetivo = parseInt(el.getAttribute('data-counter'), 10);
    if (isNaN(objetivo) || objetivo <= 0 || reduceMotion || !window.requestAnimationFrame) {
      el.textContent = (isNaN(objetivo) ? 0 : objetivo).toLocaleString('en-US');
      return;
    }
    var duracion = 850;
    var inicio = null;
    function paso(ts) {
      if (!inicio) inicio = ts;
      var t = Math.min(1, (ts - inicio) / duracion);
      var eased = 1 - Math.pow(1 - t, 3);
      el.textContent = Math.round(objetivo * eased).toLocaleString('en-US');
      if (t < 1) {
        window.requestAnimationFrame(paso);
      } else {
        el.textContent = objetivo.toLocaleString('en-US');
      }
    }
    window.requestAnimationFrame(paso);
  }

  if (!reduceMotion && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('dc-anim-ready');
    var obsReveal = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        entry.target.querySelectorAll('[data-counter]').forEach(animarContador);
        if (entry.target.hasAttribute('data-counter')) animarContador(entry.target);
        obsReveal.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

    revealItems.forEach(function (item) { obsReveal.observe(item); });
    counterItems.forEach(function (item) {
      if (!item.closest('[data-reveal]')) obsReveal.observe(item);
    });
  } else {
    revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    counterItems.forEach(animarContador);
  }
})();
