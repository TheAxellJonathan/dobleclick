<?php
require __DIR__ . '/includes/init.php';
$u = requerir_login();
$pdo = db();
$titulo = 'Notificaciones';

if (es_post()) {
    csrf_validar();
    $accion = post_texto('accion', 30);
    if ($accion === 'abrir') {
        $idNotificacion = post_int('id_notificacion');
        if ($idNotificacion === null || $idNotificacion < 1) {
            pagina_error(400, 'Solicitud no válida', 'La notificación seleccionada no es válida.');
        }
        $st = $pdo->prepare('SELECT enlace FROM notificaciones WHERE id_notificacion = ? AND id_usuario = ?');
        $st->execute([$idNotificacion, (int)$u['id_usuario']]);
        $aviso = $st->fetch();
        if (!$aviso) {
            pagina_error(404, 'Notificación no encontrada', 'La notificación ya no está disponible.');
        }
        transaccion($pdo, function () use ($pdo, $u, $idNotificacion) {
            $st = $pdo->prepare('UPDATE notificaciones SET leida_en = NOW() WHERE id_notificacion = ? AND id_usuario = ? AND leida_en IS NULL');
            $st->execute([$idNotificacion, (int)$u['id_usuario']]);
            if ($st->rowCount()) {
                bitacora('MARCAR_LEIDA', 'notificaciones', $idNotificacion, null, null, (int)$u['id_usuario']);
            }
        });
        redirigir(notificacion_destino((string)$aviso['enlace']));
    }
    if ($accion !== 'marcar_leidas') {
        pagina_error(400, 'Solicitud no válida', 'La acción solicitada no es válida.');
    }
    transaccion($pdo, function () use ($pdo, $u) {
        $st = $pdo->prepare('UPDATE notificaciones SET leida_en = NOW() WHERE id_usuario = ? AND leida_en IS NULL');
        $st->execute([(int)$u['id_usuario']]);
        if ($st->rowCount()) {
            bitacora('MARCAR_LEIDAS', 'notificaciones', null, null, ['cantidad' => $st->rowCount()], (int)$u['id_usuario']);
        }
    });
    flash('success', 'Notificaciones marcadas como leídas.');
    redirigir('notificaciones.php');
}

$avisos = notificaciones_recientes($pdo, (int)$u['id_usuario']);
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Notificaciones</h1>
    <?php if (notificaciones_no_leidas($pdo, (int)$u['id_usuario'])): ?>
      <form method="post" class="m-0"><?= csrf_campo() ?><input type="hidden" name="accion" value="marcar_leidas"><button class="btn btn-sm btn-outline-primary" type="submit">Marcar todas como leídas</button></form>
    <?php endif; ?>
  </div>
  <?php if (!$avisos): ?><div class="alert alert-light border">Todavía no tienes notificaciones.</div>
  <?php else: ?><div class="list-group">
    <?php foreach ($avisos as $aviso): ?>
      <article class="list-group-item<?= $aviso['leida_en'] === null ? ' list-group-item-primary' : '' ?>">
        <div class="d-flex flex-wrap justify-content-between gap-2">
          <h2 class="h6 mb-1"><?= e($aviso['titulo']) ?><?= $aviso['leida_en'] === null ? ' <span class="badge text-bg-primary">Nueva</span>' : '' ?></h2>
          <time class="small text-body-secondary" datetime="<?= e(date('c', strtotime($aviso['fecha']))) ?>"><?= e(fecha_hora($aviso['fecha'])) ?></time>
        </div>
        <p class="mb-1"><?= e($aviso['mensaje']) ?></p>
        <form method="post" class="m-0">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="abrir">
          <input type="hidden" name="id_notificacion" value="<?= (int)$aviso['id_notificacion'] ?>">
          <button type="submit" class="notification-open-link">Ver detalle</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
