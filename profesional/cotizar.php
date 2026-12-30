<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional'); $pdo = db(); $titulo = 'Enviar cotización';
$id = get_int('id') ?? post_int('id');
if ($id) {
    actualizar_cotizaciones_vencidas($pdo, $id);
}
$st = $pdo->prepare('SELECT s.*, sv.titulo, p.id_perfil FROM solicitudes_cotizacion s JOIN servicios sv ON sv.id_servicio = s.id_servicio JOIN perfiles_profesionales p ON p.id_perfil = sv.id_perfil WHERE s.id_solicitud = ? AND p.id_usuario = ?');
$st->execute([$id ?? 0, $u['id_usuario']]); $s = $st->fetch();
if (!$s) { pagina_error(404, 'No encontrado', 'Solicitud no encontrada.'); }
if (!es_post()) {
    if (!in_array($s['estado'], ['abierta', 'cotizada'], true)) {
        flash('warning', 'Esta solicitud ya no admite cotizaciones.');
        redirigir('profesional/solicitudes.php');
    }
    $chkCot = $pdo->prepare('SELECT id_cotizacion FROM cotizaciones WHERE id_solicitud = ? AND id_perfil = ?');
    $chkCot->execute([$id, $s['id_perfil']]);
    if ($chkCot->fetchColumn()) {
        flash('info', 'Ya enviaste una cotización para esta solicitud.');
        redirigir('profesional/solicitudes.php');
    }
}
if (es_post()) {
    csrf_validar();
    try {
        crear_cotizacion($pdo, (int)$u['id_usuario'], (int)$id, post_texto('vigencia', 10), post_texto('notas', 1000), is_array($_POST['etapas'] ?? null) ? $_POST['etapas'] : [], (string)($_POST['uid'] ?? ''));
        flash('success', 'Cotización enviada al cliente.'); redirigir('profesional/solicitudes.php');
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:860px">
  <?= boton_regresar('profesional/solicitudes.php') ?>
  <h1 class="h3">Cotizar: <?= e($s['titulo']) ?></h1>
  <div class="card card-body mb-3"><strong>Necesidad del cliente</strong><p class="mb-0"><?= e($s['descripcion']) ?></p><?php if ($s['presupuesto_estimado'] !== null): ?><small>Presupuesto estimado: <?= e(dinero($s['presupuesto_estimado'])) ?></small><?php endif; ?></div>
  <form method="post" class="needs-validation" data-una-vez novalidate><?= csrf_campo() ?><?= uid_campo() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <h2 class="h5">Etapas de entrega</h2>
    <p class="small text-body-secondary">Divide el trabajo en etapas. El cliente pagará por adelantado el total (retenido) y liberará cada etapa al aprobarla.</p>
    <div id="etapas"><div class="etapa-fila">
      <div class="d-flex justify-content-between"><strong class="etapa-num">Etapa 1</strong><button type="button" class="btn btn-sm btn-outline-danger quitar-etapa">Quitar</button></div>
      <div class="row g-2 mt-1"><div class="col-md-6"><label class="form-label">Título</label><input class="form-control" data-campo="titulo" name="etapas[0][titulo]" required maxlength="100"></div>
        <div class="col-md-3"><label class="form-label">Monto (MXN)</label><input class="form-control" data-campo="monto" name="etapas[0][monto]" required inputmode="decimal" pattern="\d{1,7}(\.\d{1,2})?"></div>
        <div class="col-md-3"><label class="form-label">Días</label><input class="form-control" data-campo="dias" name="etapas[0][dias]" type="number" min="1" max="365" required></div>
        <div class="col-12"><label class="form-label">Entregable</label><input class="form-control" data-campo="descripcion" name="etapas[0][descripcion]" required maxlength="300"></div></div></div></div>
    <button type="button" class="btn btn-outline-primary btn-sm mb-3" id="agregar-etapa">+ Agregar etapa</button>
    <p class="fs-5">Total: <strong id="total-cot" class="precio">$0.00 MXN</strong> <small class="text-body-secondary">(el servidor recalcula el total)</small></p>
    <div class="row g-3 mb-3"><div class="col-md-4"><label class="form-label" for="vigencia">Vigencia hasta</label><input class="form-control" id="vigencia" name="vigencia" type="date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
      <div class="col-md-8"><label class="form-label" for="notas">Notas (opcional)</label><input class="form-control" id="notas" name="notas" maxlength="1000"></div></div>
    <button class="btn btn-accent btn-lg" type="submit">Enviar cotización</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
