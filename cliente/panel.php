<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('cliente'); $pdo = db(); $titulo = 'Panel del cliente';
$q = $pdo->prepare("SELECT
  (SELECT COUNT(*) FROM solicitudes_cotizacion WHERE id_cliente = :a AND estado IN ('abierta','cotizada')) AS abiertas,
  (SELECT COUNT(*) FROM v_contratos WHERE id_cliente = :b AND estado IN ('activo','en_disputa')) AS activos,
  (SELECT COUNT(*) FROM v_contratos WHERE id_cliente = :c AND estado = 'completado') AS completados,
  (SELECT COALESCE(SUM(p.monto),0) FROM pagos p JOIN v_contratos v ON v.id_contrato = p.id_contrato WHERE v.id_cliente = :d AND p.tipo = 'liberacion') AS pagado");
$q->execute([':a' => $u['id_usuario'], ':b' => $u['id_usuario'], ':c' => $u['id_usuario'], ':d' => $u['id_usuario']]);
$k = $q->fetch();
$q = $pdo->prepare("SELECT v.*, (SELECT COUNT(*) FROM contrato_etapas e WHERE e.id_contrato = v.id_contrato AND e.estado = 'entregada') AS por_revisar
                    FROM v_contratos v WHERE v.id_cliente = ? ORDER BY v.fecha_inicio DESC LIMIT 5");
$q->execute([$u['id_usuario']]); $recientes = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Mi panel</span>
      <h1 class="h3">Hola, <?= e($u['nombre']) ?></h1>
      <p class="mb-0">Sigue tus solicitudes de cotización, aprueba entregas por etapas y descarga tus comprobantes.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-light" href="<?= e(url('cliente/solicitudes.php')) ?>">Mis solicitudes</a>
      <a class="btn btn-accent" href="<?= e(url('catalogo.php')) ?>">Buscar servicios</a>
    </div>
  </header>

  <div class="row g-3 mb-4">
    <?php foreach ([
      ['Solicitudes abiertas', $k['abiertas'], 'cliente/solicitudes.php', 'Ver solicitudes →'],
      ['Contratos activos', $k['activos'], 'cliente/contratos.php', 'Ver contratos →'],
      ['Proyectos completados', $k['completados'], 'cliente/contratos.php', 'Ver historial →'],
      ['Total liberado', dinero($k['pagado']), 'documentos.php', 'Ver comprobantes →'],
    ] as $x): ?>
      <div class="col-6 col-lg-3">
        <div class="card dc-kpi-card h-100">
          <div class="card-body d-flex flex-column justify-content-between">
            <div>
              <div class="dc-kpi-label"><?= e($x[0]) ?></div>
              <div class="dc-kpi-value"><?= e($x[1]) ?></div>
            </div>
            <a class="small text-decoration-none mt-2 fw-semibold" href="<?= e(url($x[2])) ?>"><?= e($x[3]) ?></a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h5 mb-0">Contratos recientes</h2>
    <a class="small text-decoration-none fw-semibold" href="<?= e(url('cliente/contratos.php')) ?>">Ver todos mis contratos →</a>
  </div>
  <div class="dc-table-card">
    <div class="table-responsive">
      <table class="table table-hover tabla-dc align-middle">
        <caption class="visually-hidden">Contratos recientes</caption>
        <thead><tr><th scope="col">Servicio</th><th scope="col">Profesional</th><th scope="col">Monto</th><th scope="col">Estado</th><th scope="col" class="text-end">Acción</th></tr></thead>
        <tbody>
        <?php foreach ($recientes as $c): ?>
          <tr>
            <td class="fw-semibold"><?= e($c['servicio']) ?></td>
            <td><?= e($c['prof_nombre'] . ' ' . $c['prof_apellidos']) ?></td>
            <td><?= e(dinero($c['monto_total'])) ?></td>
            <td><?= badge_estado($c['estado']) ?><?= $c['por_revisar'] ? ' <span class="badge text-bg-info">' . (int)$c['por_revisar'] . ' por revisar</span>' : '' ?></td>
            <td class="text-end"><a class="btn btn-sm btn-dc" href="<?= e(url('contrato.php?id=' . (int)$c['id_contrato'])) ?>">Ver</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recientes): ?><tr><td colspan="5" class="text-center py-4 text-body-secondary">Aún no tienes contratos. <a href="<?= e(url('catalogo.php')) ?>">Explora el catálogo</a> para comenzar.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
