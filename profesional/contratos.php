<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional'); $pdo = db(); $titulo = 'Mis proyectos';
sincronizar_documentos_faltantes($pdo);
$q = $pdo->prepare("SELECT v.*, d.id_documento, (SELECT COALESCE(SUM(p.monto - p.comision),0) FROM pagos p WHERE p.id_contrato = v.id_contrato AND p.tipo='liberacion') AS cobrado
                    FROM v_contratos v LEFT JOIN documentos d ON d.id_contrato = v.id_contrato AND d.tipo = 'orden_servicio'
                    WHERE v.id_usuario_prof = ? ORDER BY v.fecha_inicio DESC");
$q->execute([$u['id_usuario']]); $cs = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <?= boton_regresar('profesional/panel.php') ?>
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Gestión de entregas</span>
      <h1 class="h3 mb-1">Mis proyectos</h1>
      <p class="mb-0">Revisa los contratos asignados, sube entregas por etapa y descarga comprobantes.</p>
    </div>
    <a class="btn btn-accent" href="<?= e(url('documentos.php')) ?>">Ver todos mis documentos</a>
  </header>
  <div class="dc-table-card">
    <div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Proyectos del profesional</caption>
      <thead><tr><th scope="col">#</th><th scope="col">Servicio</th><th scope="col">Cliente</th><th scope="col">Total</th><th scope="col">Cobrado (neto)</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead><tbody>
      <?php foreach ($cs as $c): ?><tr><td><?= (int)$c['id_contrato'] ?></td><td class="fw-semibold"><?= e($c['servicio']) ?></td><td><?= e($c['cliente_nombre'] . ' ' . $c['cliente_apellidos']) ?></td><td><?= e(dinero($c['monto_total'])) ?></td><td><?= e(dinero($c['cobrado'])) ?></td><td><?= badge_estado($c['estado']) ?></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-dc" href="<?= e(url('contrato.php?id=' . (int)$c['id_contrato'])) ?>">Abrir</a>
          <?php if ($c['id_documento']): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('documento_pdf.php?id=' . (int)$c['id_documento'])) ?>" target="_blank" rel="noopener">Ver orden</a>
            <a class="btn btn-sm btn-accent" href="<?= e(url('documento_pdf.php?id=' . (int)$c['id_documento'] . '&descargar=1')) ?>">Descargar</a>
          <?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (!$cs): ?><tr><td colspan="7" class="text-center py-4 text-body-secondary">Sin proyectos todavía.</td></tr><?php endif; ?></tbody></table></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
