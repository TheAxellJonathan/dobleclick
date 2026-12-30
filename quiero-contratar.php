<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$titulo = 'Quiero contratar';
$busqueda = $_GET['q'] ?? '';
$q = is_string($busqueda) ? mb_substr(trim($busqueda), 0, 80) : '';

$condiciones = ['s.activo = 1', 'cat.activo = 1', "u.estado = 'activo'"];
$parametros = [];
if ($q !== '') {
    $condiciones[] = '(s.titulo LIKE ? OR s.descripcion LIKE ? OR cat.nombre LIKE ? OR u.nombre LIKE ? OR u.apellidos LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $parametros = array_fill(0, 5, $like);
}

$sql = "SELECT s.id_servicio, s.titulo, s.precio_base, s.dias_estimados, cat.nombre AS categoria,
               p.id_perfil, p.verificado, u.nombre, u.apellidos, c.prom, c.n
        FROM servicios s
        JOIN categorias cat ON cat.id_categoria = s.id_categoria
        JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
        JOIN usuarios u ON u.id_usuario = p.id_usuario
        LEFT JOIN (SELECT id_destinatario, AVG(puntuacion) AS prom, COUNT(*) AS n
                   FROM calificaciones GROUP BY id_destinatario) c ON c.id_destinatario = u.id_usuario
        WHERE " . implode(' AND ', $condiciones) . "
        ORDER BY (c.prom IS NULL) ASC, c.prom DESC, c.n DESC, s.fecha_publicacion DESC
        LIMIT 12";
$consulta = $pdo->prepare($sql);
$consulta->execute($parametros);
$servicios = $consulta->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="hire-page">
  <section class="hire-hero" aria-labelledby="hire-title">
    <div class="container hire-hero-content">
      <p class="hire-eyebrow">Un buen proyecto empieza con una buena idea</p>
      <h1 id="hire-title">¿Qué quieres <em>contratar?</em></h1>
      <p>Cuéntanos qué necesitas. Te ayudamos a encontrar profesionales y servicios que encajen con tu proyecto.</p>
      <form class="hire-search" method="get" action="<?= e(url('quiero-contratar.php')) ?>" role="search">
        <label class="visually-hidden" for="busqueda-contratar">¿Qué servicio estás buscando?</label>
        <input id="busqueda-contratar" name="q" type="search" maxlength="80" value="<?= e($q) ?>" placeholder="Ej. una tienda en línea, identidad visual…" autocomplete="off">
        <button class="btn btn-accent" type="submit">Buscar opciones <span aria-hidden="true">→</span></button>
      </form>
      <p class="hire-hint">Prueba con: sitio web, logotipo, soporte técnico o redes.</p>
    </div>
  </section>

  <section class="container hire-results-section" aria-labelledby="hire-results-title">
    <div class="hire-results-heading">
      <div>
        <p class="section-eyebrow"><?= $q !== '' ? 'Selección para tu proyecto' : 'Inspírate para empezar' ?></p>
        <h2 id="hire-results-title" class="home-section-title">
          <?= $q !== '' ? 'Opciones para ' . e($q) : 'Servicios que podrían gustarte.' ?>
        </h2>
        <p class="text-body-secondary mb-0" data-busqueda-status aria-live="polite">
          <?= $q !== '' ? 'Preparamos una selección para ti.' : 'Explora opciones populares y encuentra tu punto de partida.' ?>
        </p>
      </div>
      <?php if ($q !== ''): ?><span class="hire-result-count"><?= count($servicios) ?> <?= count($servicios) === 1 ? 'opción' : 'opciones' ?></span><?php endif; ?>
    </div>

    <?php if ($q !== ''): ?>
      <div class="matching-animation" data-busqueda-animation hidden aria-hidden="true">
        <span class="matching-orbit" aria-hidden="true"><span></span></span>
        <p class="matching-title">Buscando las mejores opciones para ti</p>
        <p class="matching-copy" data-busqueda-message>Revisando servicios y profesionales…</p>
        <div class="matching-progress"><span></span></div>
      </div>
    <?php endif; ?>

    <?php if (!$servicios): ?>
      <div class="hire-empty-state" data-busqueda-results>
        <span aria-hidden="true">⌕</span>
        <h3>No encontramos coincidencias por ahora.</h3>
        <p>Prueba con otras palabras; por ejemplo: diseño, desarrollo web o mantenimiento.</p>
        <a class="btn btn-outline-secondary" href="<?= e(url('quiero-contratar.php')) ?>">Ver servicios recomendados</a>
      </div>
    <?php else: ?>
      <div class="row g-3 hire-results-grid" data-busqueda-results>
        <?php foreach ($servicios as $servicio): ?>
          <div class="col-md-6 col-xl-4">
            <article class="hire-service-card h-100">
              <div class="hire-service-top">
                <span class="hire-service-category"><?= e($servicio['categoria']) ?></span>
                <?php if ($servicio['verificado']): ?><span class="hire-verified" title="Profesional verificado" aria-label="Profesional verificado">✓</span><?php endif; ?>
              </div>
              <h3><a href="<?= e(url('servicio.php?id=' . (int)$servicio['id_servicio'])) ?>"><?= e($servicio['titulo']) ?></a></h3>
              <a class="hire-professional" href="<?= e(url('perfil.php?id=' . (int)$servicio['id_perfil'])) ?>">
                <?= e($servicio['nombre'] . ' ' . $servicio['apellidos']) ?>
              </a>
              <div class="hire-rating"><?= estrellas($servicio['prom']) ?><?php if ((int)$servicio['n'] > 0): ?><small><?= (int)$servicio['n'] ?> reseñas</small><?php endif; ?></div>
              <div class="hire-service-footer">
                <span><small>Desde</small><?= e(dinero($servicio['precio_base'])) ?></span>
                <span><?= (int)$servicio['dias_estimados'] ?> días aprox.</span>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="hire-bottom-cta">
      <span>¿Quieres comparar más alternativas?</span>
      <a href="<?= e(url('catalogo.php' . ($q !== '' ? '?q=' . rawurlencode($q) : ''))) ?>">Abrir catálogo completo <span aria-hidden="true">↗</span></a>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
