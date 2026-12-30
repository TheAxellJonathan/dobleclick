<?php
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Inconformidades';
sincronizar_documentos_faltantes($pdo);
if (es_post()) {
    csrf_validar();
    try {
        resolver_inconformidad($pdo, (int)$adm['id_usuario'], (int)post_int('id'), post_texto('decision', 25), post_texto('resolucion', 2000));
        flash('success', 'Inconformidad resuelta y registrada en la bitácora.');
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('admin/inconformidades.php');
}
$filtro = ($_GET['estado'] ?? 'pendientes');
$where = $filtro === 'todas' ? '1=1' : ($filtro === 'resueltas' ? "i.estado IN ('resuelta','rechazada')" : "i.estado IN ('abierta','en_revision')");
$lista = $pdo->query("SELECT i.*, r.nombre AS reclamante, v.servicio, v.cliente_nombre, v.prof_nombre, v.monto_total, e.titulo AS etapa_titulo, e.numero AS etapa_num,
   (SELECT d.id_documento FROM documentos d WHERE d.tipo = 'inconformidad' AND d.id_inconformidad = i.id_inconformidad LIMIT 1) AS id_doc_inc
   FROM inconformidades i JOIN usuarios r ON r.id_usuario = i.id_reclamante JOIN v_contratos v ON v.id_contrato = i.id_contrato LEFT JOIN contrato_etapas e ON e.id_etapa = i.id_etapa
   WHERE $where ORDER BY i.fecha_apertura DESC")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h1 class="h3 mb-0">Inconformidades</h1>
  <div class="btn-group" role="group" aria-label="Filtro"><?php foreach (['pendientes' => 'Pendientes', 'resueltas' => 'Resueltas', 'todas' => 'Todas'] as $k => $t): ?><a class="btn btn-sm <?= $filtro === $k ? 'btn-dc' : 'btn-outline-secondary' ?>" href="?estado=<?= $k ?>"><?= $t ?></a><?php endforeach; ?></div></div>
  <?php foreach ($lista as $i): ?><article class="card shadow-sm mb-3"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between gap-2"><h2 class="h6">#<?= (int)$i['id_inconformidad'] ?> · <?= e($i['motivo']) ?> · Contrato <a href="<?= e(url('contrato.php?id=' . (int)$i['id_contrato'])) ?>">#<?= (int)$i['id_contrato'] ?></a> (<?= e($i['servicio']) ?>)</h2><div><?= badge_estado($i['estado']) ?><?php if ($i['id_doc_inc']): ?> <a class="btn btn-sm btn-outline-primary ms-1" href="<?= e(url('documento_pdf.php?id=' . (int)$i['id_doc_inc'])) ?>" target="_blank" rel="noopener">Constancia PDF</a><?php endif; ?></div></div>
    <p class="small text-body-secondary mb-1">Reclama: <?= e($i['reclamante']) ?> · Cliente: <?= e($i['cliente_nombre']) ?> · Profesional: <?= e($i['prof_nombre']) ?> · Total: <?= e(dinero($i['monto_total'])) ?><?= $i['etapa_titulo'] ? ' · Etapa ' . (int)$i['etapa_num'] . ': ' . e($i['etapa_titulo']) : '' ?> · <?= e(fecha_hora($i['fecha_apertura'])) ?></p>
    <p><?= e($i['descripcion']) ?></p>
    <?php if (in_array($i['estado'], ['abierta', 'en_revision'], true)): ?>
      <form method="post" class="row g-2" onsubmit="return confirm('¿Confirmar la resolución? Puede mover dinero simulado.')"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$i['id_inconformidad'] ?>">
        <div class="col-md-4"><label class="form-label" for="d<?= (int)$i['id_inconformidad'] ?>">Decisión</label><select class="form-select" name="decision" id="d<?= (int)$i['id_inconformidad'] ?>" required>
          <option value="a_favor_cliente">A favor del cliente (cancela y reembolsa lo retenido)</option><option value="a_favor_profesional">A favor del profesional (aprueba la etapa y libera pago)</option>
          <option value="acuerdo_parcial">Acuerdo parcial (el proyecto continúa; la etapa se corrige)</option><option value="rechazar">Rechazar inconformidad (sin fundamento)</option></select></div>
        <div class="col-md-6"><label class="form-label" for="r<?= (int)$i['id_inconformidad'] ?>">Resolución (20 a 2000 caracteres)</label><textarea class="form-control" name="resolucion" id="r<?= (int)$i['id_inconformidad'] ?>" rows="2" required minlength="20" maxlength="2000"></textarea></div>
        <div class="col-md-2 d-grid align-items-end"><button class="btn btn-accent" type="submit">Resolver</button></div></form>
    <?php else: ?><div class="alert alert-secondary mb-0"><strong>Resolución<?= $i['decision'] ? ' (' . e(str_replace('_', ' ', $i['decision'])) . ')' : '' ?>:</strong> <?= e($i['resolucion']) ?> <small>— <?= e(fecha_hora($i['fecha_resolucion'])) ?></small></div><?php endif; ?>
  </div></article><?php endforeach; ?>
  <?php if (!$lista): ?><div class="alert alert-info">No hay inconformidades en esta vista.</div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
