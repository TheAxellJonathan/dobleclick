<?php
/** Detalle de contrato compartido por cliente, profesional y administrador (solo lectura para el admin). */
require __DIR__ . '/includes/init.php';
$u = requerir_login(); $pdo = db();
$id = get_int('id') ?? post_int('id');
$c = $id ? contrato_info($pdo, $id) : null;
$esAdmin = $u['rol'] === 'administrador';
if (!$c || (!es_parte($c, (int)$u['id_usuario']) && !$esAdmin)) {
    pagina_error(404, 'No encontrado', 'Contrato no encontrado.');
}
$soyCliente = (int)$c['id_cliente'] === (int)$u['id_usuario'];
$soyProf = (int)$c['id_usuario_prof'] === (int)$u['id_usuario'];

if (es_post()) {
    csrf_validar();
    $uid = (string)($_POST['uid'] ?? ''); $uid_u = (int)$u['id_usuario']; $accion = post_texto('accion', 30);
    try {
        if ($esAdmin && !$soyCliente && !$soyProf) throw new ErrorNegocio('El administrador gestiona los contratos desde el módulo de inconformidades.');
        switch ($accion) {
            case 'entregar':  entregar_etapa($pdo, $uid_u, (int)post_int('etapa'), post_texto('enlace', 255), (int)post_int('version'), $uid, (int)$id); flash('success', 'Etapa entregada. El cliente la revisará.'); break;
            case 'aprobar':   aprobar_etapa($pdo, $uid_u, (int)post_int('etapa'), (int)post_int('version'), $uid, (int)$id); flash('success', 'Etapa aprobada y pago liberado al profesional.'); break;
            case 'rechazar':  rechazar_etapa($pdo, $uid_u, (int)post_int('etapa'), (int)post_int('version'), post_texto('motivo', 500), $uid, (int)$id); flash('warning', 'Etapa rechazada. El profesional podrá corregirla y entregarla de nuevo.'); break;
            case 'cancelar':  $r = cancelar_contrato($pdo, $uid_u, (int)$id, post_texto('motivo', 300), $uid); flash('success', 'Contrato cancelado. Reembolso simulado: ' . dinero($r) . '. El historial se conserva.'); break;
            case 'inconformidad': abrir_inconformidad($pdo, $uid_u, (int)$id, post_int('etapa') ?: null, post_texto('motivo', 20), post_texto('descripcion', 2000), $uid); flash('info', 'Inconformidad registrada. Un administrador la revisará.'); break;
            case 'calificar': calificar($pdo, $uid_u, (int)$id, (int)post_int('puntos'), post_texto('comentario', 500), $uid); flash('success', '¡Gracias por tu calificación!'); break;
            case 'mensaje': enviar_mensaje_contrato($pdo, $uid_u, (int)$id, post_texto('mensaje', 2001), $uid); flash('success', 'Mensaje enviado.'); break;
            default: throw new ErrorNegocio('Acción no reconocida.');
        }
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('contrato.php?id=' . (int)$id);
}

$q = $pdo->prepare('SELECT * FROM contrato_etapas WHERE id_contrato = ? ORDER BY numero'); $q->execute([$id]); $etapas = $q->fetchAll();
$q = $pdo->prepare('SELECT * FROM pagos WHERE id_contrato = ? ORDER BY fecha_pago, id_pago'); $q->execute([$id]); $pagos = $q->fetchAll();
$q = $pdo->prepare('SELECT i.*, a.nombre FROM inconformidades i JOIN usuarios a ON a.id_usuario = i.id_reclamante WHERE i.id_contrato = ? ORDER BY i.fecha_apertura DESC'); $q->execute([$id]); $incs = $q->fetchAll();
$q = $pdo->prepare('SELECT k.*, a.nombre FROM calificaciones k JOIN usuarios a ON a.id_usuario = k.id_autor WHERE k.id_contrato = ?'); $q->execute([$id]); $cals = $q->fetchAll();
$q = $pdo->prepare('SELECT k.*, a.nombre FROM cancelaciones k JOIN usuarios a ON a.id_usuario = k.id_usuario WHERE k.id_contrato = ?'); $q->execute([$id]); $canc = $q->fetchAll();
$mensajes = ($soyCliente || $soyProf) ? mensajes_contrato($pdo, (int)$u['id_usuario'], (int)$id) : [];
sincronizar_documentos_faltantes($pdo);
$qDocs = $pdo->prepare('SELECT id_documento, folio, tipo, id_pago, id_cancelacion, id_inconformidad, creado_en FROM documentos WHERE id_contrato = ? OR (tipo = "presupuesto" AND id_cotizacion = ?) ORDER BY creado_en, id_documento');
$qDocs->execute([(int)$id, (int)$c['id_cotizacion']]);
$docsContrato = $qDocs->fetchAll();
$yaCalifique = (bool)array_filter($cals, function ($k) use ($u) {
    return (int)$k['id_autor'] === (int)$u['id_usuario'];
});
$saldo = saldo_retenido($pdo, (int)$id);
$hayRevision = (bool)array_filter($etapas, function ($e) {
    return in_array($e['estado'], ['entregada', 'en_disputa'], true);
});
$entregadas = array_filter($etapas, function ($e) {
    return $e['estado'] === 'entregada';
});
$titulo = 'Contrato #' . $id;
$rutaRegreso = $soyProf ? 'profesional/contratos.php' : ($soyCliente ? 'cliente/contratos.php' : 'admin/contratos.php');
$textoRegreso = $soyProf ? 'Volver a mis proyectos' : ($soyCliente ? 'Volver a mis contratos' : 'Volver a contratos');
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4 contract-page">
  <a class="contract-back-button" href="<?= e(url($rutaRegreso)) ?>">
    <span class="contract-back-icon" aria-hidden="true">←</span><span><?= e($textoRegreso) ?></span>
  </a>
  <header class="contract-hero">
    <div class="contract-hero-copy">
      <span class="contract-eyebrow">Resumen del proyecto · Contrato #<?= (int)$id ?></span>
      <h1><?= e($c['servicio']) ?></h1>
      <p>
        <span>Cliente: <?= e($c['cliente_nombre'] . ' ' . $c['cliente_apellidos']) ?></span>
        <span aria-hidden="true">·</span>
        <span>Profesional: <a href="<?= e(url('perfil.php?id=' . (int)$c['id_perfil'])) ?>"><?= e($c['prof_nombre'] . ' ' . $c['prof_apellidos']) ?></a></span>
      </p>
    </div>
    <div class="contract-hero-status">
      <?= badge_estado($c['estado']) ?>
      <span>Inicio: <?= e(fecha_hora($c['fecha_inicio'])) ?></span>
      <?php if ($c['fecha_fin']): ?><span>Fin: <?= e(fecha_hora($c['fecha_fin'])) ?></span><?php endif; ?>
    </div>
  </header>
  <div class="row g-3 mb-4 contract-summary-grid">
    <div class="col-6 col-xl-3"><div class="contract-summary-card"><span class="contract-summary-icon" aria-hidden="true">$</span><div><span>Total del contrato</span><strong><?= e(dinero($c['monto_total'])) ?></strong></div></div></div>
    <div class="col-6 col-xl-3"><div class="contract-summary-card"><span class="contract-summary-icon" aria-hidden="true">◉</span><div><span>Retenido por la plataforma</span><strong><?= e(dinero($saldo)) ?></strong></div></div></div>
    <div class="col-6 col-xl-3"><div class="contract-summary-card"><span class="contract-summary-icon" aria-hidden="true">%</span><div><span>Comisión</span><strong><?= e($c['comision_pct']) ?>%</strong></div></div></div>
    <div class="col-6 col-xl-3"><div class="contract-summary-card"><span class="contract-summary-icon" aria-hidden="true">✓</span><div><span>Etapas acordadas</span><strong><?= count($etapas) ?></strong></div></div></div>
  </div>

  <section class="contract-section" aria-labelledby="contract-stages-title">
  <div class="contract-section-heading"><div><span class="contract-eyebrow">Seguimiento</span><h2 id="contract-stages-title">Etapas del proyecto</h2></div><p>Revisa entregas, fechas y pagos de cada etapa.</p></div>
  <div class="table-responsive contract-table-wrap mb-4"><table class="table tabla-dc align-middle"><caption class="visually-hidden">Etapas del contrato</caption>
    <thead><tr><th scope="col">#</th><th scope="col">Etapa</th><th scope="col">Monto</th><th scope="col">Fecha límite</th><th scope="col">Estado</th><th scope="col">Entrega</th><th scope="col">Acciones</th></tr></thead><tbody>
    <?php foreach ($etapas as $e): $form = function ($acc, $extra = '') use ($e, $id) { return csrf_campo() . uid_campo() . '<input type="hidden" name="id" value="' . (int)$id . '"><input type="hidden" name="etapa" value="' . (int)$e['id_etapa'] . '"><input type="hidden" name="version" value="' . (int)$e['version'] . '"><input type="hidden" name="accion" value="' . $acc . '">' . $extra; }; ?>
      <tr><td><?= (int)$e['numero'] ?></td><td><?= e($e['titulo']) ?></td><td><?= e(dinero($e['monto'])) ?></td><td><?= e(fecha_corta($e['fecha_limite'])) ?></td><td><?= badge_estado($e['estado']) ?></td>
        <td class="small"><?php if ($e['enlace_entrega']): ?><?= preg_match('#^https?://#i', $e['enlace_entrega']) ? '<a href="' . e($e['enlace_entrega']) . '" target="_blank" rel="noopener noreferrer">' . e($e['enlace_entrega']) . '</a>' : e($e['enlace_entrega']) ?><br><span class="text-body-secondary"><?= e(fecha_hora($e['fecha_entrega'])) ?></span><?php else: ?>—<?php endif; ?></td>
        <td style="min-width:220px">
        <?php if ($soyProf && $c['estado'] === 'activo' && in_array($e['estado'], ['pendiente', 'rechazada'], true)): ?>
          <form method="post" data-una-vez class="d-flex gap-1"><?= $form('entregar') ?><input class="form-control form-control-sm" name="enlace" required maxlength="255" placeholder="Enlace o nota de entrega" aria-label="Enlace de entrega"><button class="btn btn-sm btn-accent" type="submit">Entregar</button></form>
        <?php elseif ($soyCliente && $c['estado'] === 'activo' && $e['estado'] === 'entregada'): ?>
          <form method="post" data-una-vez class="mb-1"><?= $form('aprobar') ?><button class="btn btn-sm btn-success w-100" type="submit">Aprobar y liberar pago</button></form>
          <form method="post" class="d-flex gap-1"><?= $form('rechazar') ?><input class="form-control form-control-sm" name="motivo" required minlength="10" maxlength="500" placeholder="Motivo del rechazo" aria-label="Motivo del rechazo"><button class="btn btn-sm btn-outline-warning" type="submit">Rechazar</button></form>
        <?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </section>

    <?php if ($soyCliente || $soyProf): ?>
    <section class="mb-4" aria-labelledby="mensajes-titulo">
      <h2 class="h5" id="mensajes-titulo">Mensajes del contrato</h2>
      <?php if ($mensajes): ?><div class="mb-3">
        <?php foreach ($mensajes as $m): ?>
          <article class="mensaje-contrato border rounded p-3 mb-2<?= (int)$m['id_usuario'] === (int)$u['id_usuario'] ? ' ms-auto bg-body-tertiary' : '' ?>">
            <div class="d-flex justify-content-between align-items-center gap-2">
              <div class="d-flex align-items-center gap-2"><?= avatar_html($m, 'xs') ?><strong><?= e($m['nombre'] . ' ' . $m['apellidos']) ?></strong></div>
              <time class="small text-body-secondary" datetime="<?= e(date('c', strtotime($m['fecha']))) ?>"><?= e(fecha_hora($m['fecha'])) ?></time>
            </div>
            <p class="mb-0 mt-2" style="white-space:pre-wrap"><?= e($m['mensaje']) ?></p>
          </article>
        <?php endforeach; ?>
      </div><?php else: ?><p class="text-body-secondary">Aún no hay mensajes. Usa este espacio para coordinar el trabajo.</p><?php endif; ?>
      <form method="post" class="card card-body" data-una-vez>
        <?= csrf_campo() . uid_campo() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="accion" value="mensaje">
        <label class="form-label" for="mensaje">Escribe un mensaje</label>
        <textarea class="form-control mb-2" id="mensaje" name="mensaje" rows="3" maxlength="2000" required></textarea>
        <div><button class="btn btn-sm btn-dc" type="submit">Enviar mensaje</button></div>
      </form>
    </section>
    <?php endif; ?>

  <?php if (($soyCliente || $soyProf) && $c['estado'] === 'activo'): ?>
  <div class="row g-3 mb-4">
    <div class="col-lg-6"><form method="post" class="card card-body" data-una-vez><?= csrf_campo() . uid_campo() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="accion" value="inconformidad">
      <h2 class="h6">Presentar inconformidad</h2>
      <div class="mb-2"><label class="form-label" for="i-motivo">Motivo</label><select class="form-select" id="i-motivo" name="motivo" required><?php foreach (['incumplimiento', 'calidad', 'retraso', 'cobro', 'otro'] as $m): ?><option value="<?= $m ?>"><?= e(ucfirst($m)) ?></option><?php endforeach; ?></select></div>
      <?php if ($entregadas): ?><div class="mb-2"><label class="form-label" for="i-etapa">Etapa en revisión (opcional)</label><select class="form-select" id="i-etapa" name="etapa"><option value="">Contrato en general</option><?php foreach ($entregadas as $e): ?><option value="<?= (int)$e['id_etapa'] ?>">Etapa <?= (int)$e['numero'] ?>: <?= e($e['titulo']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
      <div class="mb-2"><label class="form-label" for="i-desc">Descripción</label><textarea class="form-control" id="i-desc" name="descripcion" rows="3" minlength="20" maxlength="2000" required></textarea></div>
      <button class="btn btn-outline-danger" type="submit">Enviar inconformidad</button></form></div>
    <div class="col-lg-6"><form method="post" class="card card-body" data-una-vez onsubmit="return confirm('¿Cancelar el contrato? Se reembolsará lo retenido no liberado.')"><?= csrf_campo() . uid_campo() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="accion" value="cancelar">
      <h2 class="h6">Cancelar contrato</h2>
      <p class="small text-body-secondary">Se reembolsa el saldo retenido (<?= e(dinero($saldo)) ?>). Las etapas ya aprobadas no se reembolsan. Consulta la <a href="<?= e(url('politicas.php')) ?>">política de cancelación</a>.</p>
      <?php if ($hayRevision): ?><div class="alert alert-warning small">Hay una etapa en revisión: resuélvela antes de cancelar.</div><?php endif; ?>
      <div class="mb-2"><label class="form-label" for="c-motivo">Motivo</label><textarea class="form-control" id="c-motivo" name="motivo" rows="2" minlength="10" maxlength="300" required></textarea></div>
      <button class="btn btn-outline-secondary" type="submit" <?= $hayRevision ? 'disabled' : '' ?>>Cancelar contrato</button></form></div>
  </div>
  <?php endif; ?>

  <?php if ($c['estado'] === 'completado' && ($soyCliente || $soyProf) && !$yaCalifique): ?>
  <form method="post" class="card card-body mb-4" data-una-vez><?= csrf_campo() . uid_campo() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="accion" value="calificar">
    <h2 class="h6">Califica a <?= $soyCliente ? 'el profesional' : 'el cliente' ?></h2>
    <div class="row g-2"><div class="col-md-3"><label class="form-label" for="k-p">Puntuación</label><select class="form-select" id="k-p" name="puntos" required><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> <?= str_repeat('★', $i) ?></option><?php endfor; ?></select></div>
      <div class="col-md-7"><label class="form-label" for="k-c">Comentario (opcional)</label><input class="form-control" id="k-c" name="comentario" maxlength="500"></div>
      <div class="col-md-2 d-grid align-items-end"><button class="btn btn-accent" type="submit">Enviar</button></div></div></form>
  <?php endif; ?>

  <h2 class="h5">Pagos</h2>
  <div class="table-responsive mb-4"><table class="table table-sm tabla-dc"><caption class="visually-hidden">Movimientos de pago simulado</caption>
    <thead><tr><th scope="col">Folio</th><th scope="col">Tipo</th><th scope="col">Monto</th><th scope="col">Comisión</th><th scope="col">Método</th><th scope="col">Estado</th><th scope="col">Fecha</th></tr></thead><tbody>
    <?php foreach ($pagos as $p): ?>
      <tr>
        <td><?= e($p['referencia']) ?></td>
        <td><?= e($p['tipo']) ?></td>
        <td><?= e(dinero($p['monto'])) ?></td>
        <td><?= e(dinero($p['comision'])) ?></td>
        <td><?php if (($p['metodo_pago'] ?? '') === 'paypal_sandbox'): ?><span class="badge text-bg-primary">PayPal Sandbox</span><?php elseif ($p['tarjeta_ultimos4']): ?>•••• <?= e($p['tarjeta_ultimos4']) ?><?php else: ?>—<?php endif; ?></td>
        <td><?= badge_estado($p['estado']) ?></td>
        <td><?= e(fecha_hora($p['fecha_pago'])) ?></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>

  <?php if ($docsContrato): ?>
  <section class="mb-4">
    <h2 class="h5">Documentos PDF del contrato</h2>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($docsContrato as $doc): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('documento_pdf.php?id=' . (int)$doc['id_documento'])) ?>" target="_blank" rel="noopener">
          Ver <?= e(documento_etiqueta_tipo($doc['tipo'])) ?> (<?= e($doc['folio']) ?>)
        </a>
        <a class="btn btn-sm btn-accent" href="<?= e(url('documento_pdf.php?id=' . (int)$doc['id_documento'] . '&descargar=1')) ?>">Descargar</a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($incs): ?><h2 class="h5">Inconformidades</h2><?php foreach ($incs as $i): ?>
    <article class="border rounded p-3 mb-2"><div class="d-flex justify-content-between"><strong>#<?= (int)$i['id_inconformidad'] ?> · <?= e($i['motivo']) ?></strong><?= badge_estado($i['estado']) ?></div>
      <p class="mb-1"><?= e($i['descripcion']) ?></p><small class="text-body-secondary">Por <?= e($i['nombre']) ?> · <?= e(fecha_hora($i['fecha_apertura'])) ?></small>
      <?php if ($i['resolucion']): ?><div class="mt-2 alert alert-secondary mb-0"><strong>Resolución<?= $i['decision'] ? ' (' . e(str_replace('_', ' ', $i['decision'])) . ')' : '' ?>:</strong> <?= e($i['resolucion']) ?></div><?php endif; ?></article>
  <?php endforeach; endif; ?>
  <?php if ($canc): ?><h2 class="h5 mt-3">Historial de cancelación</h2><?php foreach ($canc as $k): ?><p class="mb-1">Cancelado por <?= e($k['nombre']) ?> el <?= e(fecha_hora($k['fecha_cancelacion'])) ?>. Motivo: <?= e($k['motivo']) ?>. Reembolso: <?= e(dinero($k['monto_reembolsado'])) ?>.</p><?php endforeach; endif; ?>
  <?php if ($cals): ?><h2 class="h5 mt-3">Calificaciones</h2><?php foreach ($cals as $k): ?><p class="mb-1"><?= estrellas($k['puntuacion']) ?> — <?= e($k['nombre']) ?>: <?= e($k['comentario'] ?? '') ?></p><?php endforeach; endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
