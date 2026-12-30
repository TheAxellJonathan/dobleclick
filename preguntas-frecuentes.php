<?php
require __DIR__ . '/includes/init.php';
$titulo = 'Preguntas frecuentes';
require __DIR__ . '/includes/header.php';
?>
<div class="container info-page">
  <a class="btn btn-outline-secondary info-back" href="<?= e(url('index.php')) ?>" onclick="if (document.referrer.indexOf(location.protocol + '//' + location.host + '/') === 0) { history.back(); return false; }">← Volver</a>

  <section class="info-hero" aria-labelledby="preguntas-titulo">
    <div class="info-hero-copy">
      <p class="section-eyebrow">Te ayudamos a empezar</p>
      <h1 id="preguntas-titulo" class="home-section-title">Respuestas para avanzar con <em>confianza.</em></h1>
      <p>Conoce cómo buscar un servicio, solicitar una cotización y dar seguimiento a un proyecto en DobleClick.exe.</p>
      <a class="btn btn-accent" href="<?= e(url('catalogo.php')) ?>">Ver catálogo <span aria-hidden="true">→</span></a>
    </div>
    <div class="info-hero-media">
      <img src="<?= e(url('assets/img/category-soporte.jpg')) ?>" alt="Equipo y herramientas para resolver dudas y necesidades técnicas" fetchpriority="high">
    </div>
  </section>

  <div class="faq-page-layout">
    <div class="faq-page-content">
      <section class="faq-category" aria-labelledby="faq-busqueda">
        <h2 id="faq-busqueda">Buscar y contratar</h2>
        <div class="faq-list">
          <details><summary>¿Cómo encuentro al profesional adecuado?</summary><p>Busca el servicio que necesitas en el catálogo, explora las categorías y compara el alcance, el precio de referencia, el perfil y las calificaciones disponibles.</p></details>
          <details><summary>¿Qué hago si todavía no sé qué servicio necesito?</summary><p>Describe tu idea en <a href="<?= e(url('quiero-contratar.php')) ?>">Quiero contratar</a> y revisa las opciones sugeridas. También puedes explorar el catálogo por especialidad.</p></details>
          <details><summary>¿Necesito una cuenta para solicitar una cotización?</summary><p>Sí. Regístrate como cliente para describir tu proyecto y enviar una solicitud desde la página del servicio que te interesa.</p></details>
        </div>
      </section>

      <section class="faq-category" aria-labelledby="faq-proyectos">
        <h2 id="faq-proyectos">Cotizaciones y proyectos</h2>
        <div class="faq-list">
          <details><summary>¿Qué información incluye una cotización?</summary><p>El profesional puede organizar el trabajo en etapas con sus importes, duración y fecha de vigencia. Revisa el alcance y las condiciones antes de aceptar.</p></details>
          <details><summary>¿Cómo funcionan los pagos por etapas?</summary><p>Al aceptar una cotización se registra el importe del proyecto en el sistema de demostración. Cada etapa se revisa por separado; el registro de pago se actualiza al aprobar la entrega o según una resolución administrativa.</p></details>
          <details><summary>¿Se realizan cargos o pagos reales?</summary><p>No. DobleClick.exe es una demostración: las retenciones, liberaciones y devoluciones son simuladas. No ingreses datos bancarios reales.</p></details>
          <details><summary>¿Cómo me comunico con la otra parte durante el proyecto?</summary><p>Usa la sección de mensajes del contrato para coordinar el trabajo. Solo las personas que forman parte de ese contrato pueden leer y enviar mensajes.</p></details>
          <details><summary>¿Qué hago si tengo un problema con un contrato?</summary><p>Desde un contrato activo puedes abrir una inconformidad para que la administración revise el caso. Consulta también las <a href="<?= e(url('politicas.php')) ?>">políticas de cancelación y reembolso</a>.</p></details>
        </div>
      </section>

      <section class="faq-category" aria-labelledby="faq-cuenta">
        <h2 id="faq-cuenta">Cuenta y calificaciones</h2>
        <div class="faq-list">
          <details><summary>¿Las calificaciones corresponden a proyectos reales?</summary><p>Las calificaciones de la plataforma están asociadas a contratos completados y muestran la experiencia registrada por sus participantes.</p></details>
          <details><summary>¿Cuándo puedo calificar a un profesional o cliente?</summary><p>Al completar un contrato puedes dejar una calificación a la otra parte desde el flujo del proyecto.</p></details>
          <details><summary>¿Olvidaste tu contraseña?</summary><p>Usa la opción de recuperación desde <a href="<?= e(url('login.php')) ?>">Iniciar sesión</a>. Esta instalación de demostración no envía correos; sigue las instrucciones que aparecen en pantalla.</p></details>
        </div>
      </section>
    </div>

    <aside class="faq-help-card">
      <img src="<?= e(url('assets/img/category-datos.jpg')) ?>" alt="" loading="lazy">
      <div>
        <p class="section-eyebrow">¿Listo para empezar?</p>
        <h2>Explora tus opciones</h2>
        <p>Encuentra servicios disponibles o revisa cómo funciona la plataforma.</p>
        <a class="btn btn-accent" href="<?= e(url('quiero-contratar.php')) ?>">Buscar un servicio <span aria-hidden="true">→</span></a>
        <a class="faq-secondary-link" href="<?= e(url('sobre-nosotros.php')) ?>">Conoce DobleClick.exe</a>
      </div>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
