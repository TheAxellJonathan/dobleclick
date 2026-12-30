<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('administrador'); $pdo = db(); $titulo = 'Panel administrativo';
$k = $pdo->query("SELECT
  (SELECT COUNT(*) FROM usuarios) AS usuarios,
  (SELECT COUNT(*) FROM contratos WHERE estado IN ('activo','en_disputa')) AS activos,
  (SELECT COUNT(*) FROM inconformidades WHERE estado IN ('abierta','en_revision')) AS inc_abiertas,
  (SELECT COALESCE(SUM(comision),0) FROM pagos WHERE tipo = 'liberacion' AND estado = 'aprobado') AS ingresos,
  (SELECT COALESCE(SUM(CASE tipo WHEN 'retencion' THEN monto ELSE -monto END),0) FROM pagos WHERE estado = 'aprobado') AS retenido")->fetch();
$porRol = $pdo->query('SELECT r.nombre, COUNT(u.id_usuario) AS n FROM roles r LEFT JOIN usuarios u ON u.id_rol = r.id_rol GROUP BY r.id_rol, r.nombre ORDER BY r.id_rol')->fetchAll();
$porEstado = $pdo->query('SELECT estado, COUNT(*) AS n FROM contratos GROUP BY estado ORDER BY n DESC')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Administración del sistema</span>
      <h1 class="h3">Panel administrativo</h1>
      <p class="mb-0">Supervisa usuarios, contratos, comisiones, inconformidades y auditoría de DobleClick.exe.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-light" href="<?= e(url('admin/inconformidades.php')) ?>">Inconformidades</a>
      <a class="btn btn-accent" href="<?= e(url('admin/reportes.php')) ?>">Ver reportes</a>
    </div>
  </header>

  <div class="row g-3 mb-4">
    <?php foreach ([['Usuarios', $k['usuarios']], ['Contratos activos', $k['activos']], ['Inconformidades abiertas', $k['inc_abiertas']], ['Ingresos por comisión', dinero($k['ingresos'])], ['Dinero retenido', dinero($k['retenido'])]] as $x): ?>
      <div class="col-6 col-lg">
        <div class="card dc-kpi-card h-100">
          <div class="card-body">
            <div class="dc-kpi-label"><?= e($x[0]) ?></div>
            <div class="dc-kpi-value fs-4"><?= e($x[1]) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <div class="dc-table-card h-100">
        <div class="px-3 pt-3 pb-2"><h2 class="h5 mb-0">Usuarios por rol</h2></div>
        <table class="table table-sm tabla-dc align-middle">
          <caption class="visually-hidden">Usuarios por rol</caption>
          <thead><tr><th scope="col">Rol</th><th scope="col" class="text-end">Usuarios</th></tr></thead>
          <tbody><?php foreach ($porRol as $r): ?><tr><td><?= e(ucfirst($r['nombre'])) ?></td><td class="text-end fw-semibold"><?= (int)$r['n'] ?></td></tr><?php endforeach; ?></tbody>
        </table>
      </div>
    </div>
    <div class="col-md-6">
      <div class="dc-table-card h-100">
        <div class="px-3 pt-3 pb-2"><h2 class="h5 mb-0">Contratos por estado</h2></div>
        <table class="table table-sm tabla-dc align-middle">
          <caption class="visually-hidden">Contratos por estado</caption>
          <thead><tr><th scope="col">Estado</th><th scope="col" class="text-end">Contratos</th></tr></thead>
          <tbody><?php foreach ($porEstado as $r): ?><tr><td><?= badge_estado($r['estado']) ?></td><td class="text-end fw-semibold"><?= (int)$r['n'] ?></td></tr><?php endforeach; ?></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card dc-surface-card">
    <div class="card-body">
      <h2 class="h6 text-body-secondary text-uppercase mb-3">Accesos rápidos de gestión</h2>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ([
          'usuarios' => 'Usuarios',
          'categorias' => 'Categorías',
          'habilidades' => 'Habilidades',
          'servicios' => 'Servicios',
          'contratos' => 'Contratos y pagos',
          'inconformidades' => 'Inconformidades',
          'reportes' => 'Reportes',
          'bitacora' => 'Bitácora',
          'xml' => 'XML',
          'respaldo' => 'Respaldo SQL',
        ] as $f => $t): ?>
          <a class="btn btn-dc" href="<?= e(url("admin/$f.php")) ?>"><?= e($t) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
