<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional'); $pdo = db(); $titulo = 'Solicitudes recibidas';
actualizar_cotizaciones_vencidas($pdo);
sincronizar_documentos_faltantes($pdo);
$st = $pdo->prepare('SELECT id_perfil FROM perfiles_profesionales WHERE id_usuario = ?'); $st->execute([$u['id_usuario']]); $idPerfil = (int)$st->fetchColumn();
$q = $pdo->prepare("SELECT s.*, sv.titulo, c.nombre, c.apellidos, q.id_cotizacion, q.estado AS estado_cot,
        (SELECT d.id_documento FROM documentos d WHERE d.tipo = 'presupuesto' AND d.id_cotizacion = q.id_cotizacion LIMIT 1) AS id_doc_presupuesto
    FROM solicitudes_cotizacion s JOIN servicios sv ON sv.id_servicio = s.id_servicio JOIN usuarios c ON c.id_usuario = s.id_cliente
    LEFT JOIN cotizaciones q ON q.id_solicitud = s.id_solicitud AND q.id_perfil = :p
    WHERE sv.id_perfil = :p2 ORDER BY s.fecha_solicitud DESC");
$q->execute([':p' => $idPerfil, ':p2' => $idPerfil]); $sol = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><?= boton_regresar('profesional/panel.php') ?><h1 class="h3 mb-3">Solicitudes de cotización</h1>
  <?php foreach ($sol as $s): ?><article class="card shadow-sm mb-3"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between"><div><h2 class="h6 mb-0"><?= e($s['titulo']) ?></h2><small class="text-body-secondary">Cliente: <?= e($s['nombre'] . ' ' . $s['apellidos']) ?> · <?= e(fecha_hora($s['fecha_solicitud'])) ?></small></div><div><?= badge_estado($s['estado']) ?></div></div>
    <p class="mt-2 mb-1"><?= e($s['descripcion']) ?></p>
    <?php if ($s['presupuesto_estimado'] !== null): ?><p class="small mb-2">Presupuesto del cliente: <strong><?= e(dinero($s['presupuesto_estimado'])) ?></strong></p><?php endif; ?>
    <?php if ($s['id_cotizacion']): ?><span class="badge text-bg-info">Cotización <?= e($s['estado_cot']) ?></span>
      <?php if ($s['id_doc_presupuesto']): ?> <a class="btn btn-sm btn-outline-primary ms-1" href="<?= e(url('documento_pdf.php?id=' . (int)$s['id_doc_presupuesto'])) ?>" target="_blank" rel="noopener">Presupuesto PDF</a><?php endif; ?>
    <?php elseif (in_array($s['estado'], ['abierta', 'cotizada'], true)): ?><a class="btn btn-sm btn-accent" href="<?= e(url('profesional/cotizar.php?id=' . (int)$s['id_solicitud'])) ?>">Enviar cotización</a><?php endif; ?>
  </div></article><?php endforeach; ?>
  <?php if (!$sol): ?><div class="alert alert-info">Todavía no recibes solicitudes.</div><?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
