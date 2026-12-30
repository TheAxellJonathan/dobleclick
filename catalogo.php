<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$titulo = 'Catálogo de servicios';

$todas = categorias_todas($pdo, true);
$arbol = arbol_categorias($todas);

// Filtros (todos pasan por consultas preparadas)
$q     = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$cat   = get_int('cat');
$min   = isset($_GET['min']) && $_GET['min'] !== '' ? validar_monto($_GET['min'], 0, 1000000) : null;
$max   = isset($_GET['max']) && $_GET['max'] !== '' ? validar_monto($_GET['max'], 0, 1000000) : null;
$cal   = get_int('cal');
$orden = in_array($_GET['orden'] ?? '', ['reciente', 'precio_asc', 'precio_desc', 'calificacion'], true) ? $_GET['orden'] : 'reciente';

$where = ['s.activo = 1', "u.estado = 'activo'", 'cat.activo = 1'];
$par = [];
if ($q !== '') {
    $where[] = '(s.titulo LIKE ? OR s.descripcion LIKE ? OR u.nombre LIKE ? OR u.apellidos LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    array_push($par, $like, $like, $like, $like);
}
if ($cat) {
    $ids = ids_descendientes($todas, $cat);                       // recursividad: incluye subcategorías
    $where[] = 's.id_categoria IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
    $par = array_merge($par, $ids);
}
if ($min !== null) { $where[] = 's.precio_base >= ?'; $par[] = $min; }
if ($max !== null) { $where[] = 's.precio_base <= ?'; $par[] = $max; }
if ($cal && $cal >= 1 && $cal <= 5) { $where[] = 'c.prom >= ?'; $par[] = $cal; }

$orderBy = ['reciente' => 's.fecha_publicacion DESC', 'precio_asc' => 's.precio_base ASC', 'precio_desc' => 's.precio_base DESC',
            'calificacion' => 'c.prom DESC, c.n DESC'][$orden];

$from = "FROM servicios s
    JOIN categorias cat ON cat.id_categoria = s.id_categoria
    JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
    JOIN usuarios u ON u.id_usuario = p.id_usuario
    LEFT JOIN (SELECT id_destinatario, AVG(puntuacion) AS prom, COUNT(*) AS n FROM calificaciones GROUP BY id_destinatario) c
           ON c.id_destinatario = u.id_usuario
    WHERE " . implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) $from"); $st->execute($par);
$total = (int)$st->fetchColumn();
$pg = pagina($total, 9, (int)($_GET['p'] ?? 1));

$st = $pdo->prepare("SELECT s.id_servicio, s.titulo, s.precio_base, s.dias_estimados, cat.nombre AS categoria,
        p.id_perfil, p.verificado, u.nombre, u.apellidos, c.prom, c.n $from ORDER BY $orderBy LIMIT 9 OFFSET " . (int)$pg['offset']);
$st->execute($par);
$servicios = $st->fetchAll();
$params = array_filter(['q' => $q, 'cat' => $cat, 'min' => $min, 'max' => $max, 'cal' => $cal, 'orden' => $orden !== 'reciente' ? $orden : null], function ($v) {
    return $v !== null && $v !== '';
});
$filtrosActivos = count(array_filter([
    $q !== '',
    (bool)$cat,
    $min !== null,
    $max !== null,
    $cal !== null && $cal >= 1 && $cal <= 5,
    $orden !== 'reciente',
]));
$filtrosAplicados = count(array_filter([
    (bool)$cat,
    $min !== null,
    $max !== null,
    $cal !== null && $cal >= 1 && $cal <= 5,
    $orden !== 'reciente',
]));
$categoriaActiva = '';
if ($cat) {
    foreach ($todas as $categoriaFiltro) {
        if ((int)$categoriaFiltro['id_categoria'] === $cat) {
            $categoriaActiva = $categoriaFiltro['nombre'];
            break;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="container py-4 catalog-page">
  <header class="catalog-page-heading">
    <div>
      <span class="catalog-eyebrow catalog-eyebrow-light">Talento para tus ideas</span>
      <h1 id="catalogo-titulo">Encuentra el servicio ideal</h1>
      <p>Busca profesionales y compara propuestas para tu próximo proyecto.</p>
    </div>
    <span class="catalog-heading-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5M8 10.8h5.6M10.8 8v5.6"></path></svg>
    </span>
  </header>

  <section class="catalog-search-area" aria-label="Buscar y filtrar servicios">
    <form method="get" action="<?= e(url('catalogo.php')) ?>" class="catalog-search-toolbar" role="search">
      <label class="visually-hidden" for="q">Buscar servicios</label>
      <span class="catalog-search-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg></span>
      <input id="q" name="q" type="search" maxlength="80" value="<?= e($q) ?>" placeholder="¿Qué servicio estás buscando?">
      <button class="catalog-search-submit" type="submit" aria-label="Buscar servicios"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg><span>Buscar</span></button>
      <details class="catalog-filter-menu">
        <summary class="catalog-filter-toggle" aria-label="Abrir filtros">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h9m4 0h3M4 17h3m4 0h9"></path><circle cx="15" cy="7" r="2"></circle><circle cx="9" cy="17" r="2"></circle></svg>
          <span>Filtros</span>
          <?php if ($filtrosAplicados): ?><span class="catalog-filter-count" aria-label="<?= $filtrosAplicados ?> filtros activos"><?= $filtrosAplicados ?></span><?php endif; ?>
        </summary>
        <div class="catalog-filter-panel">
          <div class="catalog-filter-panel-heading">
            <div><strong>Filtrar servicios</strong><span>Ajusta los resultados a tu proyecto.</span></div>
            <span class="catalog-filter-panel-icon" aria-hidden="true">⌄</span>
          </div>
          <div class="catalog-filter-fields">
            <div class="catalog-filter-field catalog-filter-field-wide">
              <label class="form-label" for="cat">Categoría</label>
              <select class="form-select" id="cat" name="cat"><option value="">Todas las categorías</option><?= opciones_categorias($arbol, $cat) ?></select>
            </div>
            <fieldset class="catalog-filter-field catalog-filter-field-wide">
              <legend class="form-label">Rango de precio</legend>
              <div class="catalog-price-fields">
                <div><label class="visually-hidden" for="min">Precio mínimo</label><div class="input-group"><span class="input-group-text">$</span><input class="form-control" id="min" name="min" inputmode="decimal" value="<?= e($min ?? '') ?>" placeholder="Mínimo"></div></div>
                <div><label class="visually-hidden" for="max">Precio máximo</label><div class="input-group"><span class="input-group-text">$</span><input class="form-control" id="max" name="max" inputmode="decimal" value="<?= e($max ?? '') ?>" placeholder="Máximo"></div></div>
              </div>
            </fieldset>
            <div class="catalog-filter-field">
              <label class="form-label" for="cal">Calificación</label>
              <select class="form-select" id="cal" name="cal"><option value="">Cualquiera</option>
                <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $cal === $i ? 'selected' : '' ?>><?= $i ?> <?= $i === 1 ? 'estrella' : 'estrellas' ?> o más</option><?php endfor; ?></select>
            </div>
            <div class="catalog-filter-field">
              <label class="form-label" for="orden">Ordenar por</label>
              <select class="form-select" id="orden" name="orden">
                <?php foreach (['reciente' => 'Más recientes', 'precio_asc' => 'Precio: menor a mayor', 'precio_desc' => 'Precio: mayor a menor', 'calificacion' => 'Mejor calificados'] as $k => $v): ?>
                  <option value="<?= e($k) ?>" <?= $orden === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            </div>
          </div>
          <div class="catalog-filter-actions">
            <button class="btn btn-accent" type="submit">Aplicar filtros</button>
            <a href="<?= e(url('catalogo.php')) ?>">Limpiar</a>
          </div>
        </div>
      </details>
    </form>
    <?php if ($filtrosActivos): ?>
      <div class="catalog-active-filters" aria-label="Criterios aplicados">
        <?php if ($q !== ''): ?><span><strong>Búsqueda:</strong> <?= e($q) ?></span><?php endif; ?>
        <?php if ($categoriaActiva !== ''): ?><span><strong>Categoría:</strong> <?= e($categoriaActiva) ?></span><?php endif; ?>
        <?php if ($min !== null): ?><span><strong>Desde:</strong> <?= e(dinero($min)) ?></span><?php endif; ?>
        <?php if ($max !== null): ?><span><strong>Hasta:</strong> <?= e(dinero($max)) ?></span><?php endif; ?>
        <?php if ($cal !== null && $cal >= 1 && $cal <= 5): ?><span><strong>Calificación:</strong> <?= (int)$cal ?>★ o más</span><?php endif; ?>
        <?php if ($orden !== 'reciente'): ?><span><strong>Orden:</strong> <?= e(['precio_asc' => 'menor precio', 'precio_desc' => 'mayor precio', 'calificacion' => 'mejor calificados'][$orden]) ?></span><?php endif; ?>
        <a href="<?= e(url('catalogo.php')) ?>">Limpiar todo <span aria-hidden="true">×</span></a>
      </div>
    <?php endif; ?>
  </section>

  <section class="catalog-results" aria-live="polite">
    <div class="catalog-results-heading">
      <div>
        <span class="catalog-eyebrow catalog-eyebrow-light">Explora y compara</span>
        <h2>Servicios disponibles</h2>
        <p><?= $total ?> resultado<?= $total === 1 ? '' : 's' ?><?= $q !== '' ? ' para “' . e($q) . '”' : '' ?></p>
      </div>
      <?php if ($filtrosActivos): ?><a class="catalog-clear-link" href="<?= e(url('catalogo.php')) ?>">Quitar criterios <span aria-hidden="true">×</span></a><?php endif; ?>
    </div>

    <?php if (!$servicios): ?>
      <div class="catalog-empty-state">
        <span class="catalog-empty-icon" aria-hidden="true">⌕</span>
        <h3>No encontramos servicios</h3>
        <p>Prueba con otras palabras o ajusta los filtros para ver más opciones.</p>
        <a class="btn btn-dc" href="<?= e(url('catalogo.php')) ?>">Ver todos los servicios</a>
      </div>
    <?php else: ?>
      <div class="row g-4 catalog-result-grid">
        <?php foreach ($servicios as $s): ?>
          <?php
            $categoriaVisual = mb_strtolower($s['categoria']);
            if (mb_strpos($categoriaVisual, 'seguridad') !== false) {
                $visual = 'security';
            } elseif (mb_strpos($categoriaVisual, 'dato') !== false || mb_strpos($categoriaVisual, 'tablero') !== false) {
                $visual = 'analytics';
            } elseif (mb_strpos($categoriaVisual, 'diseñ') !== false || mb_strpos($categoriaVisual, 'logotipo') !== false || mb_strpos($categoriaVisual, 'identidad') !== false) {
                $visual = 'design';
            } elseif (mb_strpos($categoriaVisual, 'program') !== false || mb_strpos($categoriaVisual, 'web') !== false || mb_strpos($categoriaVisual, 'aplicaci') !== false || mb_strpos($categoriaVisual, 'automatiz') !== false) {
                $visual = 'code';
            } elseif (mb_strpos($categoriaVisual, 'capacitación') !== false || mb_strpos($categoriaVisual, 'buenas prácticas') !== false) {
                $visual = 'learning';
            } elseif (mb_strpos($categoriaVisual, 'soporte') !== false || mb_strpos($categoriaVisual, 'instalaci') !== false || mb_strpos($categoriaVisual, 'redes') !== false || mb_strpos($categoriaVisual, 'reparaci') !== false || mb_strpos($categoriaVisual, 'mantenimiento') !== false) {
                $visual = 'support';
            } else {
                $visual = 'general';
            }
          ?>
          <div class="col-md-6 col-xl-4">
            <article class="catalog-result-card">
              <div class="catalog-card-art catalog-art-<?= e($visual) ?>" aria-hidden="true">
                <span class="catalog-art-number"><?= e(str_pad((string)$s['id_servicio'], 2, '0', STR_PAD_LEFT)) ?></span>
                <span class="catalog-art-orbit catalog-art-orbit-one"></span>
                <span class="catalog-art-orbit catalog-art-orbit-two"></span>
                <span class="catalog-art-icon">
                  <?php if ($visual === 'security'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M24 5 39 11v11c0 10-6 17-15 21C15 39 9 32 9 22V11Z"></path><path d="m17 24 5 5 10-11"></path></svg>
                  <?php elseif ($visual === 'analytics'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 39V9m0 30h33"></path><path d="m14 30 8-9 7 5 11-13"></path><circle cx="14" cy="30" r="2"></circle><circle cx="22" cy="21" r="2"></circle><circle cx="29" cy="26" r="2"></circle><circle cx="40" cy="13" r="2"></circle></svg>
                  <?php elseif ($visual === 'design'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M24 7a17 17 0 1 0 0 34h3a4 4 0 0 0 2-7 3 3 0 0 1 2-5h3a7 7 0 0 0 7-7A15 15 0 0 0 24 7Z"></path><circle cx="16" cy="22" r="2"></circle><circle cx="23" cy="15" r="2"></circle><circle cx="32" cy="18" r="2"></circle></svg>
                  <?php elseif ($visual === 'code'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m16 14-10 10 10 10m16-20 10 10-10 10M28 9l-8 30"></path></svg>
                  <?php elseif ($visual === 'support'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M25 8a14 14 0 0 0-17 17l8-8 7 7-8 8a14 14 0 0 0 17-17l-7 7-7-7Z"></path><path d="m30 30 10 10"></path></svg>
                  <?php elseif ($visual === 'learning'): ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M24 14c-5-5-12-5-18-3v26c6-2 13-2 18 3m0-26c5-5 12-5 18-3v26c-6-2-13-2-18 3Zm0 0v26"></path><path d="M12 19h5m-5 7h5m14-7h5m-5 7h5"></path></svg>
                  <?php else: ?>
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m24 5 4.5 13.5L42 23l-13.5 4.5L24 41l-4.5-13.5L6 23l13.5-4.5Z"></path><path d="m38 5 1.7 5.3L45 12l-5.3 1.7L38 19l-1.7-5.3L31 12l5.3-1.7Z"></path></svg>
                  <?php endif; ?>
                </span>
                <span class="catalog-art-caption">Servicio profesional</span>
              </div>
              <div class="catalog-result-card-body">
                <div class="catalog-card-meta">
                  <span class="catalog-category-label"><?= e($s['categoria']) ?></span>
                  <?php if ($s['verificado']): ?><span class="catalog-verified" title="Perfil verificado" aria-label="Perfil verificado">✓ Verificado</span><?php endif; ?>
                </div>
                <h3 class="catalog-result-title"><a href="<?= e(url('servicio.php?id=' . (int)$s['id_servicio'])) ?>"><?= e($s['titulo']) ?></a></h3>
                <div class="catalog-result-professional">
                  <span class="catalog-professional-avatar" aria-hidden="true"><?= e(mb_substr($s['nombre'], 0, 1)) ?></span>
                  <span><?= e($s['nombre'] . ' ' . $s['apellidos']) ?></span>
                </div>
                <div class="catalog-result-rating">
                  <?= estrellas($s['prom']) ?>
                  <?php if ((int)$s['n'] > 0): ?><span><?= (int)$s['n'] ?> <?= (int)$s['n'] === 1 ? 'opinión' : 'opiniones' ?></span><?php endif; ?>
                </div>
                <div class="catalog-result-footer">
                  <span class="catalog-result-price"><small>Precio base desde</small><?= e(dinero($s['precio_base'])) ?></span>
                  <span class="catalog-result-delivery"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><?= (int)$s['dias_estimados'] ?> <?= (int)$s['dias_estimados'] === 1 ? 'día' : 'días' ?></span>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="mt-4"><?= paginador($pg, $params) ?></div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
