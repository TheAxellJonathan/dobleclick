<?php
require __DIR__ . '/includes/init.php';
$titulo = 'Contáctanos';
require __DIR__ . '/includes/header.php';
?>
<div class="container info-page">
  <a class="btn btn-outline-secondary info-back" href="<?= e(url('index.php')) ?>" onclick="if (document.referrer.indexOf(location.protocol + '//' + location.host + '/') === 0) { history.back(); return false; }">← Volver</a>

  <section class="info-hero" aria-labelledby="contacto-titulo">
    <div class="info-hero-copy">
      <p class="section-eyebrow">Hablemos de tu próximo proyecto</p>
      <h1 id="contacto-titulo" class="home-section-title">Una buena idea merece el <em>talento indicado.</em></h1>
      <p>Cuéntanos qué quieres resolver. Explora servicios, compara alternativas y solicita una cotización desde la plataforma.</p>
      <a class="btn btn-accent" href="<?= e(url('quiero-contratar.php')) ?>">Quiero contratar <span aria-hidden="true">→</span></a>
    </div>
    <div class="info-hero-media">
      <img src="<?= e(url('assets/img/hero-desarrollo.jpg')) ?>" alt="Espacio de trabajo para desarrollar un proyecto digital" fetchpriority="high">
    </div>
  </section>

  <section class="info-section" aria-labelledby="contacto-opciones">
    <div class="info-section-heading">
      <p class="section-eyebrow">¿Qué necesitas hacer?</p>
      <h2 id="contacto-opciones" class="home-section-title">Elige el camino que mejor te funciona.</h2>
      <p>La plataforma organiza la búsqueda y el seguimiento de cada proyecto en un mismo lugar.</p>
    </div>
    <div class="contact-option-grid">
      <article class="contact-option-card">
        <img src="<?= e(url('assets/img/hero-diseno.jpg')) ?>" alt="Diseño creativo para proyectos digitales" loading="lazy">
        <div>
          <p class="section-eyebrow">Busco un servicio</p>
          <h3>Encuentra a tu profesional</h3>
          <p>Explora programación, diseño y soporte. Al encontrar una opción adecuada, solicita una cotización para explicar lo que necesitas.</p>
          <a href="<?= e(url('catalogo.php')) ?>">Explorar el catálogo <span aria-hidden="true">→</span></a>
        </div>
      </article>
      <article class="contact-option-card">
        <img src="<?= e(url('assets/img/hero-equipo.jpg')) ?>" alt="Colaboración entre profesionales en un proyecto" loading="lazy">
        <div>
          <p class="section-eyebrow">Ofrezco mis servicios</p>
          <h3>Únete como profesional</h3>
          <p>Crea una cuenta profesional, completa tu perfil y publica los servicios que ofreces para que clientes puedan encontrarlos.</p>
          <a href="<?= e(url('registro.php')) ?>">Crear una cuenta <span aria-hidden="true">→</span></a>
        </div>
      </article>
      <article class="contact-option-card">
        <img src="<?= e(url('assets/img/category-soporte.jpg')) ?>" alt="Soporte para dar seguimiento a un proyecto" loading="lazy">
        <div>
          <p class="section-eyebrow">Ya tengo un proyecto</p>
          <h3>Continúa desde tu contrato</h3>
          <p>Para coordinar el trabajo, utiliza los mensajes dentro del contrato. Si surge un problema, puedes abrir una inconformidad desde un contrato activo.</p>
          <a href="<?= e(url('login.php')) ?>">Iniciar sesión <span aria-hidden="true">→</span></a>
        </div>
      </article>
    </div>
  </section>

  <section class="info-banner">
    <div>
      <p class="section-eyebrow">¿Tienes dudas sobre el proceso?</p>
      <h2 class="home-section-title">Revisa las preguntas frecuentes.</h2>
      <p class="mb-0">Encuentra información sobre cotizaciones, pagos simulados, contratos y cuentas.</p>
    </div>
    <a class="btn btn-accent btn-lg" href="<?= e(url('preguntas-frecuentes.php')) ?>">Ver preguntas frecuentes <span aria-hidden="true">→</span></a>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
