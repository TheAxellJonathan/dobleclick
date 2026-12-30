<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$titulo = 'Inicio';

$arbol = arbol_categorias(categorias_todas($pdo, true));
$imagenesCategoria = [
    'ciberseguridad' => 'category-seguridad.jpg',
    'datos y análisis' => 'category-datos.jpg',
    'diseño' => 'hero-diseno.jpg',
    'programación' => 'hero-desarrollo.jpg',
    'soporte técnico' => 'category-soporte.jpg',
];
$destacados = $pdo->query("
    SELECT p.id_perfil, p.titular, p.verificado, u.nombre, u.apellidos, COALESCE(u.avatar_archivo, p.avatar_archivo) AS avatar_archivo, c.prom, c.n
    FROM perfiles_profesionales p
    JOIN usuarios u ON u.id_usuario = p.id_usuario AND u.estado = 'activo'
    LEFT JOIN (SELECT id_destinatario, AVG(puntuacion) AS prom, COUNT(*) AS n FROM calificaciones GROUP BY id_destinatario) c
           ON c.id_destinatario = u.id_usuario
    WHERE EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil AND s.activo = 1)
    ORDER BY (c.prom IS NULL) ASC, c.prom DESC, c.n DESC, p.destacado DESC, p.id_perfil ASC LIMIT 12")->fetchAll();
$recientes = $pdo->query("
    SELECT s.id_servicio, s.titulo, s.precio_base, s.dias_estimados, cat.nombre AS categoria,
           p.verificado, u.nombre, u.apellidos, COALESCE(u.avatar_archivo, p.avatar_archivo) AS avatar_archivo
    FROM servicios s
    JOIN categorias cat ON cat.id_categoria = s.id_categoria
    JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
    JOIN usuarios u ON u.id_usuario = p.id_usuario AND u.estado = 'activo'
    WHERE s.activo = 1 ORDER BY s.fecha_publicacion DESC LIMIT 6")->fetchAll();
$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM perfiles_profesionales) AS profesionales,
    (SELECT COUNT(*) FROM servicios WHERE activo = 1) AS servicios,
    (SELECT COUNT(*) FROM contratos WHERE estado = 'completado') AS proyectos")->fetch();
require __DIR__ . '/includes/header.php';
?>
<section class="hero hero-inicio">
  <div id="portadaCarrusel" class="carousel slide carousel-fade hero-carousel" data-bs-ride="carousel" data-bs-interval="6500" data-bs-pause="hover" aria-label="Ideas y talento DobleClick.exe">
    <div class="carousel-inner">
      <div class="carousel-item active">
        <img src="<?= e(url('assets/img/hero-desarrollo.jpg')) ?>" class="hero-carousel-image" alt="" fetchpriority="high">
      </div>
      <div class="carousel-item">
        <img src="<?= e(url('assets/img/hero-equipo.jpg')) ?>" class="hero-carousel-image" alt="" loading="lazy">
      </div>
      <div class="carousel-item">
        <img src="<?= e(url('assets/img/hero-diseno.jpg')) ?>" class="hero-carousel-image" alt="" loading="lazy">
      </div>
    </div>
  </div>
  <div class="hero-carousel-shade" aria-hidden="true"></div>
  <div class="container hero-content">
    <div class="row align-items-center g-4">
      <div class="col-lg-7 hero-copy">
        <p class="hero-eyebrow"><span aria-hidden="true"></span> Ideas grandes, talento a un clic</p>
        <h1 class="display-4 fw-bold">Haz <em>realidad</em> tu próximo proyecto.</h1>
        <p class="lead">Encuentra profesionales de programación, diseño y soporte. Cotiza con claridad, avanza por etapas y aprueba cada entrega.</p>
        <form class="row g-2 mt-3 hero-search" action="<?= e(url('catalogo.php')) ?>" method="get" role="search" data-autocomplete-url="<?= e(url('buscar.php')) ?>">
          <div class="col-sm-8 search-autocomplete"><label for="q" class="visually-hidden">Buscar servicio</label>
            <input id="q" name="q" type="search" maxlength="80" class="form-control form-control-lg" placeholder="Ej. sitio web, logotipo, soporte…" autocomplete="off" aria-autocomplete="list" aria-controls="sugerencias-busqueda" aria-expanded="false">
            <div class="search-suggestions" id="sugerencias-busqueda" role="list" aria-label="Sugerencias de servicios" hidden></div>
            <span class="visually-hidden" id="estado-busqueda" aria-live="polite"></span>
          </div>
          <div class="col-sm-4 d-grid"><button class="btn btn-accent btn-lg" type="submit">Buscar talento <span aria-hidden="true">→</span></button></div>
        </form>
        <a class="hero-browse-link" href="<?= e(url('quiero-contratar.php')) ?>">Quiero contratar <span aria-hidden="true">↗</span></a>
      </div>
      <div class="col-lg-5">
        <aside class="hero-proof-card" aria-label="Ventajas de contratar en DobleClick.exe">
          <img src="<?= e(url('assets/img/logodbc.png')) ?>?v=20261208" width="48" height="48" alt="" class="hero-proof-logo">
          <p class="hero-proof-kicker">Tu proyecto, en buenas manos</p>
          <h2 class="h4">Del primer mensaje a la entrega final.</h2>
          <ul class="hero-proof-list">
            <li><span aria-hidden="true">✓</span> Propuestas claras y comparables</li>
            <li><span aria-hidden="true">✓</span> Pagos organizados por etapas</li>
            <li><span aria-hidden="true">✓</span> Tú apruebas cada entrega</li>
          </ul>
        </aside>
      </div>
    </div>
    <div class="hero-carousel-arrows" aria-label="Controles del carrusel">
      <button class="carousel-circle-arrow carousel-circle-prev" type="button" data-bs-target="#portadaCarrusel" data-bs-slide="prev" aria-label="Imagen anterior">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
      </button>
      <button class="carousel-circle-arrow carousel-circle-next" type="button" data-bs-target="#portadaCarrusel" data-bs-slide="next" aria-label="Imagen siguiente">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
      </button>
    </div>
  </div>
</section>

<section class="container home-stats" aria-label="DobleClick.exe en números" data-reveal>
  <div class="home-stat"><strong data-counter="<?= (int)$stats['profesionales'] ?>"><?= number_format((int)$stats['profesionales']) ?></strong><span>profesionales</span></div>
  <div class="home-stat"><strong data-counter="<?= (int)$stats['servicios'] ?>"><?= number_format((int)$stats['servicios']) ?></strong><span>servicios disponibles</span></div>
  <div class="home-stat"><strong data-counter="<?= (int)$stats['proyectos'] ?>"><?= number_format((int)$stats['proyectos']) ?></strong><span>proyectos completados</span></div>
  <p class="home-stat-note"><span aria-hidden="true">✦</span> Tu siguiente gran idea empieza aquí</p>
</section>

<section class="how-section my-5" aria-labelledby="como">
  <div class="container">
    <div class="home-section-heading" data-reveal>
      <p class="section-eyebrow">Así de sencillo</p>
      <h2 id="como" class="home-section-title">De una idea a un proyecto <em>bien hecho.</em></h2>
      <p>Un proceso claro para que sepas qué sigue en cada momento.</p>
    </div>
    <div class="how-grid">
      <?php foreach ([['01','Explora','Describe lo que necesitas y descubre servicios de profesionales.','hero-desarrollo.jpg'],['02','Compara','Revisa perfiles, trabajos y calificaciones verificadas por clientes.','hero-equipo.jpg'],['03','Contrata','Alinea alcance, fechas y pagos por etapas con tu profesional.','category-datos.jpg'],['04','Aprueba','Revisa cada entrega y califica el resultado de tu proyecto.','category-soporte.jpg']] as $idx => $p): ?>
        <article class="how-card" data-reveal style="--reveal-delay: <?= (int)($idx * 75) ?>ms">
          <div class="how-card-visual">
            <img src="<?= e(url('assets/img/' . $p[3])) ?>" alt="" loading="lazy">
            <span class="how-card-number"><?= e($p[0]) ?></span>
          </div>
          <div class="how-card-content">
            <h3><?= e($p[1]) ?></h3>
            <p><?= e($p[2]) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="container my-5" aria-labelledby="categorias-titulo">
  <div class="section-heading" data-reveal>
    <div><p class="section-eyebrow">Elige tu punto de partida</p><h2 class="home-section-title mb-1" id="categorias-titulo">Encuentra tu <em>especialidad.</em></h2></div>
    <a class="section-link" href="<?= e(url('quiero-contratar.php')) ?>">Explorar todas las opciones <span aria-hidden="true">→</span></a>
  </div>
  <div class="row g-3 g-lg-4">
    <?php foreach ($arbol as $catIdx => $categoria): ?>
      <div class="col-sm-6 col-xl-4">
        <?php $nombreCategoria = mb_strtolower($categoria['nombre']); $imagenCategoria = $imagenesCategoria[$nombreCategoria] ?? 'hero-equipo.jpg'; ?>
        <article class="category-card category-card-image h-100" data-reveal style="--reveal-delay: <?= (int)(($catIdx % 3) * 70) ?>ms">
          <a class="category-visual" href="<?= e(url('catalogo.php?cat=' . (int)$categoria['id_categoria'])) ?>" aria-label="<?= e('Explorar servicios de ' . $categoria['nombre']) ?>">
            <img src="<?= e(url('assets/img/' . $imagenCategoria)) ?>" alt="" loading="lazy">
            <span class="category-visual-shade" aria-hidden="true"></span>
            <span class="category-visual-copy">
              <span class="category-count"><?= count($categoria['hijos']) ?> especialidades</span>
              <strong><?= e($categoria['nombre']) ?></strong>
              <span class="category-visual-arrow" aria-hidden="true">↗</span>
            </span>
          </a>
          <div class="category-content">
            <div class="category-links">
              <?php foreach (array_slice($categoria['hijos'], 0, 3) as $subcategoria): ?>
                <a class="category-chip" href="<?= e(url('catalogo.php?cat=' . (int)$subcategoria['id_categoria'])) ?>"><?= e($subcategoria['nombre']) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="container my-5" aria-labelledby="recientes-titulo">
  <div class="section-heading" data-reveal>
    <div><p class="section-eyebrow">Nuevas oportunidades</p><h2 class="home-section-title mb-1" id="recientes-titulo">Ideas listas para <em>despegar.</em></h2></div>
    <a class="section-link" href="<?= e(url('quiero-contratar.php')) ?>">Descubrir servicios <span aria-hidden="true">→</span></a>
  </div>
  <div class="row g-3 g-lg-4">
    <?php foreach ($recientes as $recIdx => $s): ?>
      <div class="col-md-6 col-xl-4">
        <article class="card card-servicio catalog-service-card home-service-card shadow-sm" data-reveal style="--reveal-delay: <?= (int)(($recIdx % 3) * 65) ?>ms">
          <div class="card-body d-flex flex-column">
            <div class="catalog-service-top">
              <span class="catalog-category-label"><?= e($s['categoria']) ?></span>
              <span class="catalog-service-arrow" aria-hidden="true">↗</span>
            </div>
            <h3 class="catalog-service-title"><a class="stretched-link text-decoration-none" href="<?= e(url('servicio.php?id=' . (int)$s['id_servicio'])) ?>"><?= e($s['titulo']) ?></a></h3>
            <p class="catalog-professional mb-3">
              <?= avatar_html($s, 'xs') ?>
              <span>por <?= e($s['nombre'] . ' ' . $s['apellidos']) ?></span>
              <?php if (!empty($s['verificado'])): ?><span class="catalog-verified" title="Perfil verificado" aria-label="Perfil verificado">✓</span><?php endif; ?>
            </p>
            <div class="catalog-service-footer">
              <span class="catalog-price"><small>Precio base</small>Desde <?= e(dinero($s['precio_base'])) ?></span>
              <span class="catalog-delivery"><?= (int)$s['dias_estimados'] ?> días</span>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php if ($destacados): ?>
<section class="featured-section my-5" aria-labelledby="profesionales-titulo">
  <div class="container">
    <div class="section-heading" data-reveal>
      <div><p class="section-eyebrow">Elegidos por su trabajo</p><h2 class="home-section-title mb-1" id="profesionales-titulo">Conoce a quienes hacen <em>la diferencia.</em></h2></div>
      <a class="section-link" href="<?= e(url('quiero-contratar.php')) ?>">Encuentra tu profesional <span aria-hidden="true">→</span></a>
    </div>
    <div id="profesionalesCarrusel" class="carousel slide carousel-fade featured-carousel" data-bs-ride="carousel" data-bs-interval="7000" data-bs-pause="hover" aria-label="Profesionales mejor calificados" data-reveal>
      <div class="carousel-inner">
        <?php foreach ($destacados as $i => $d): ?>
          <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
            <article class="featured-card">
              <div class="featured-card-avatar"><?= avatar_html($d, 'xl') ?></div>
              <div class="featured-card-copy">
                <p class="featured-kicker">
                  <?php if ($d['verificado']): ?>
                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Profesional verificado
                  <?php else: ?>
                    Profesional independiente
                  <?php endif; ?>
                </p>
                <h3><a href="<?= e(url('perfil.php?id=' . (int)$d['id_perfil'])) ?>"><?= e($d['nombre'] . ' ' . $d['apellidos']) ?></a></h3>
                <p class="featured-title"><?= e($d['titular']) ?></p>
                <div class="featured-rating">
                  <?= estrellas($d['prom']) ?>
                  <?php if ((int)$d['n'] > 0): ?><span><?= (int)$d['n'] ?> <?= (int)$d['n'] === 1 ? 'opinión' : 'opiniones' ?> de clientes</span><?php endif; ?>
                </div>
                <a class="btn btn-light featured-profile-link" href="<?= e(url('perfil.php?id=' . (int)$d['id_perfil'])) ?>">Ver perfil <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg></a>
              </div>
              <span class="featured-card-index" aria-hidden="true"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (count($destacados) > 1): ?>
        <button class="carousel-circle-arrow carousel-circle-prev featured-arrow-prev" type="button" data-bs-target="#profesionalesCarrusel" data-bs-slide="prev" aria-label="Profesional anterior">
          <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <button class="carousel-circle-arrow carousel-circle-next featured-arrow-next" type="button" data-bs-target="#profesionalesCarrusel" data-bs-slide="next" aria-label="Siguiente profesional">
          <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </button>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="container my-5" aria-labelledby="video" data-reveal>
  <div class="video-showcase">
    <div class="video-showcase-header">
      <h2 id="video" class="home-section-title text-center mb-0">Conoce DobleClick.exe en 9 segundos</h2>
    </div>
    <div class="media-wrap video-showcase-frame">
      <video controls preload="metadata" poster="<?= e(url('assets/media/poster.jpg')) ?>">
        <source src="<?= e(url('assets/media/presentacion.mp4')) ?>" type="video/mp4">
        Tu navegador no admite video HTML5.
      </video>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
