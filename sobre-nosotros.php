<?php
require __DIR__ . '/includes/init.php';
$titulo = 'Sobre nosotros';
require __DIR__ . '/includes/header.php';
?>
<div class="container info-page">
  <a class="btn btn-outline-secondary info-back" href="<?= e(url('index.php')) ?>" onclick="if (document.referrer.indexOf(location.protocol + '//' + location.host + '/') === 0) { history.back(); return false; }">← Volver</a>

  <section class="info-hero" aria-labelledby="sobre-nosotros-titulo">
    <div class="info-hero-copy">
      <p class="section-eyebrow">Sobre DobleClick.exe</p>
      <h1 id="sobre-nosotros-titulo" class="home-section-title">La tecnología conecta. <em>El talento lo hace posible.</em></h1>
      <p>Un espacio para convertir ideas digitales en proyectos concretos: conecta con profesionales independientes, revisa sus propuestas y avanza con claridad.</p>
      <a class="btn btn-accent" href="<?= e(url('catalogo.php')) ?>">Explorar servicios <span aria-hidden="true">→</span></a>
    </div>
    <div class="info-hero-media">
      <img src="<?= e(url('assets/img/hero-equipo.jpg')) ?>" alt="Personas colaborando alrededor de un proyecto digital" fetchpriority="high">
    </div>
  </section>

  <section class="about-panel info-about-panel" aria-labelledby="proposito-titulo">
    <div class="about-mark"><img src="<?= e(url('assets/img/logodbc.png')) ?>?v=20261208" width="72" height="72" alt=""></div>
    <div class="about-copy">
      <p class="section-eyebrow">Nuestro propósito</p>
      <h2 id="proposito-titulo" class="home-section-title">Que cada proyecto empiece con claridad y avance con confianza.</h2>
      <p>DobleClick.exe reúne a personas que necesitan resolver un reto digital con profesionales independientes que saben cómo hacerlo. La plataforma ayuda a comparar servicios, acordar etapas y revisar entregas desde un mismo lugar.</p>
    </div>
    <div class="about-values" aria-label="Principios de la plataforma">
      <div><span>01</span><strong>Trato directo</strong><small>Comunícate con quien realizará tu proyecto.</small></div>
      <div><span>02</span><strong>Avance visible</strong><small>Organiza entregas y aprobaciones por etapas.</small></div>
      <div><span>03</span><strong>Decisiones claras</strong><small>Compara opciones antes de elegir.</small></div>
    </div>
  </section>

  <section class="info-section" aria-labelledby="experiencia-titulo">
    <div class="info-section-heading">
      <p class="section-eyebrow">Una experiencia sencilla</p>
      <h2 id="experiencia-titulo" class="home-section-title">De la búsqueda a la entrega, paso a paso.</h2>
      <p>Herramientas para que clientes y profesionales tengan claro qué sigue en cada momento.</p>
    </div>
    <div class="info-card-grid">
      <article class="info-card">
        <span class="info-card-number">01</span>
        <h3>Encuentra opciones</h3>
        <p>Explora servicios de programación, diseño y soporte; revisa perfiles, precios de referencia y calificaciones.</p>
      </article>
      <article class="info-card">
        <span class="info-card-number">02</span>
        <h3>Acuerda el alcance</h3>
        <p>Solicita una cotización y revisa sus etapas, importes, tiempos y vigencia antes de aceptar.</p>
      </article>
      <article class="info-card">
        <span class="info-card-number">03</span>
        <h3>Revisa cada entrega</h3>
        <p>Coordina el trabajo mediante el contrato y aprueba o comenta cada etapa para continuar.</p>
      </article>
    </div>
  </section>

  <section class="info-banner">
    <div>
      <p class="section-eyebrow">Tu siguiente paso</p>
      <h2 class="home-section-title">¿Ya tienes una idea para empezar?</h2>
      <p class="mb-0">Cuéntanos qué necesitas y encuentra servicios que puedan ayudarte.</p>
    </div>
    <a class="btn btn-accent btn-lg" href="<?= e(url('quiero-contratar.php')) ?>">Buscar profesionales <span aria-hidden="true">→</span></a>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
