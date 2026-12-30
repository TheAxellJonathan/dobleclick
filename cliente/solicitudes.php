<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('cliente'); $pdo = db(); $titulo = 'Mis solicitudes';
actualizar_cotizaciones_vencidas($pdo);
sincronizar_documentos_faltantes($pdo);
if (es_post()) {
    csrf_validar();
    try {
        cancelar_solicitud($pdo, (int)$u['id_usuario'], (int)post_int('id'), (string)($_POST['uid'] ?? ''));
        flash('success', 'Solicitud cancelada y cotizaciones pendientes cerradas.');
    } catch (ErrorNegocio $e) {
        flash('danger', $e->getMessage());
    }
    redirigir('cliente/solicitudes.php');
}
$q = $pdo->prepare("SELECT s.*, sv.titulo FROM solicitudes_cotizacion s JOIN servicios sv ON sv.id_servicio = s.id_servicio WHERE s.id_cliente = ? ORDER BY s.fecha_solicitud DESC");
$q->execute([$u['id_usuario']]); $sol = $q->fetchAll();
$cq = $pdo->prepare("SELECT q.id_cotizacion, q.estado, q.vigencia_hasta, q.notas, p.id_perfil, us.nombre, us.apellidos,
        (SELECT SUM(e.monto) FROM cotizacion_etapas e WHERE e.id_cotizacion = q.id_cotizacion) AS total,
        (SELECT SUM(e.dias) FROM cotizacion_etapas e WHERE e.id_cotizacion = q.id_cotizacion) AS dias,
        (SELECT COUNT(*) FROM cotizacion_etapas e WHERE e.id_cotizacion = q.id_cotizacion) AS n_etapas,
        (SELECT d.id_documento FROM documentos d WHERE d.tipo = 'presupuesto' AND d.id_cotizacion = q.id_cotizacion LIMIT 1) AS id_doc_presupuesto
    FROM cotizaciones q JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil JOIN usuarios us ON us.id_usuario = p.id_usuario
    WHERE q.id_solicitud = ? ORDER BY q.fecha_envio");
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <?= boton_regresar('cliente/panel.php') ?>
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Cotizaciones</span>
      <h1 class="h3 mb-1">Mis solicitudes de cotización</h1>
      <p class="mb-0">Compara presupuestos por etapas y contrata de forma segura cuando estés listo.</p>
    </div>
    <a class="btn btn-accent" href="<?= e(url('catalogo.php')) ?>">Explorar servicios</a>
  </header>
  <?php foreach ($sol as $s): $cq->execute([$s['id_solicitud']]); $cots = $cq->fetchAll(); ?>
    <article class="card dc-surface-card mb-3"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between gap-2">
        <div><h2 class="h5 mb-1"><?= e($s['titulo']) ?></h2><small class="text-body-secondary"><?= e(fecha_hora($s['fecha_solicitud'])) ?></small></div>
        <div><?= badge_estado($s['estado']) ?></div></div>
      <p class="mt-2 mb-2"><?= e($s['descripcion']) ?></p>
      <?php if ($cots): ?><div class="table-responsive"><table class="table table-sm align-middle"><caption class="visually-hidden">Cotizaciones recibidas</caption>
        <thead><tr><th scope="col">Profesional</th><th scope="col">Total</th><th scope="col">Etapas</th><th scope="col">Días</th><th scope="col">Vigencia</th><th scope="col">Estado</th><th scope="col"></th></tr></thead><tbody>
        <?php foreach ($cots as $c): ?><tr><td><a href="<?= e(url('perfil.php?id=' . (int)$c['id_perfil'])) ?>"><?= e($c['nombre'] . ' ' . $c['apellidos']) ?></a></td>
          <td><?= e(dinero($c['total'])) ?></td><td><?= (int)$c['n_etapas'] ?></td><td><?= (int)$c['dias'] ?></td><td><?= e(fecha_corta($c['vigencia_hasta'])) ?></td><td><?= badge_estado($c['estado']) ?></td>
          <td class="text-nowrap">
            <?php if ($c['id_doc_presupuesto']): ?><a class="btn btn-sm btn-outline-primary me-1" href="<?= e(url('documento_pdf.php?id=' . (int)$c['id_doc_presupuesto'])) ?>" target="_blank" rel="noopener">Presupuesto PDF</a><?php endif; ?>
            <?php if ($c['estado'] === 'enviada' && $c['vigencia_hasta'] >= date('Y-m-d') && in_array($s['estado'], ['abierta', 'cotizada'], true)): ?><a class="btn btn-sm btn-accent" href="<?= e(url('cliente/pagar.php?cot=' . (int)$c['id_cotizacion'])) ?>">Ver y contratar</a><?php endif; ?>
          </td></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php else: ?><p class="small text-body-secondary mb-2">Aún no hay cotizaciones.</p><?php endif; ?>
      <?php if (in_array($s['estado'], ['abierta', 'cotizada'], true)): ?>
        <form method="post" class="d-inline" data-una-vez onsubmit="return confirm('¿Cancelar esta solicitud?')"><?= csrf_campo() . uid_campo() ?><input type="hidden" name="id" value="<?= (int)$s['id_solicitud'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Cancelar solicitud</button></form>
      <?php endif; ?>
    </div></article>
  <?php endforeach; ?>
  <?php if (!$sol): ?><div class="alert alert-info">No tienes solicitudes. <a href="<?= e(url('catalogo.php')) ?>">Explora el catálogo</a> y pide tu primera cotización.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
