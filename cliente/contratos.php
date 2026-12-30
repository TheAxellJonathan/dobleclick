<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('cliente'); $pdo = db(); $titulo = 'Mis contratos';
sincronizar_documentos_faltantes($pdo);
$q = $pdo->prepare("SELECT v.*, d.id_documento, (SELECT COALESCE(SUM(monto),0) FROM pagos p WHERE p.id_contrato = v.id_contrato AND p.tipo='liberacion') AS liberado
                    FROM v_contratos v LEFT JOIN documentos d ON d.id_contrato = v.id_contrato AND d.tipo = 'orden_servicio'
                    WHERE v.id_cliente = ? ORDER BY v.fecha_inicio DESC");
$q->execute([$u['id_usuario']]); $cs = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <?= boton_regresar('cliente/panel.php') ?>
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Historial comercial</span>
      <h1 class="h3 mb-1">Mis contratos e historial</h1>
      <p class="mb-0">Consulta el avance por etapas, pagos realizados y órdenes de servicio en PDF.</p>
    </div>
    <a class="btn btn-accent" href="<?= e(url('documentos.php')) ?>">Ver todos mis documentos</a>
  </header>
  <div class="dc-table-card">
    <div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Contratos del cliente</caption>
      <thead><tr><th scope="col">#</th><th scope="col">Servicio</th><th scope="col">Profesional</th><th scope="col">Inicio</th><th scope="col">Total</th><th scope="col">Liberado</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead><tbody>
      <?php foreach ($cs as $c): ?><tr><td><?= (int)$c['id_contrato'] ?></td><td class="fw-semibold"><?= e($c['servicio']) ?></td><td><?= e($c['prof_nombre'] . ' ' . $c['prof_apellidos']) ?></td><td><?= e(fecha_corta($c['fecha_inicio'])) ?></td>
        <td><?= e(dinero($c['monto_total'])) ?></td><td><?= e(dinero($c['liberado'])) ?></td><td><?= badge_estado($c['estado']) ?></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-dc" href="<?= e(url('contrato.php?id=' . (int)$c['id_contrato'])) ?>">Detalle</a>
          <?php if ($c['id_documento']): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('documento_pdf.php?id=' . (int)$c['id_documento'])) ?>" target="_blank" rel="noopener">Ver orden</a>
            <a class="btn btn-sm btn-accent" href="<?= e(url('documento_pdf.php?id=' . (int)$c['id_documento'] . '&descargar=1')) ?>">Descargar</a>
          <?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (!$cs): ?><tr><td colspan="8" class="text-center py-4 text-body-secondary">Sin contratos todavía.</td></tr><?php endif; ?></tbody></table></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
