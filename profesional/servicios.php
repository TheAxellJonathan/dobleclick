<?php
/** CRUD completo de servicios del profesional. */
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional'); $pdo = db(); $titulo = 'Mis servicios';
$st = $pdo->prepare('SELECT id_perfil FROM perfiles_profesionales WHERE id_usuario = ?'); $st->execute([$u['id_usuario']]); $idPerfil = (int)$st->fetchColumn();
$todas = categorias_todas($pdo, true); $arbol = arbol_categorias($todas);

if (es_post()) {
    csrf_validar();
    $accion = post_texto('accion', 20); $id = post_int('id');
    try {
        if (in_array($accion, ['crear', 'editar'], true)) {
            $t = limpiar(post_texto('titulo', 120)); $d = trim(post_texto('descripcion', 3000)); $cat = post_int('categoria');
            $precio = validar_monto($_POST['precio'] ?? null); $dias = post_int('dias');
            $chk = $pdo->prepare('SELECT 1 FROM categorias WHERE id_categoria = ? AND activo = 1'); $chk->execute([$cat ?? 0]);
            if (mb_strlen($t) < 5) throw new ErrorNegocio('El título debe tener al menos 5 caracteres.');
            if (mb_strlen($d) < 20) throw new ErrorNegocio('La descripción debe tener al menos 20 caracteres.');
            if (!$chk->fetch()) throw new ErrorNegocio('Selecciona una categoría válida.');
            if ($precio === null) throw new ErrorNegocio('El precio base debe ser un monto positivo.');
            if ($dias === null || $dias < 1 || $dias > 365) throw new ErrorNegocio('Los días estimados deben estar entre 1 y 365.');
            if ($accion === 'crear') {
                transaccion($pdo, function () use ($pdo, $idPerfil, $cat, $t, $d, $precio, $dias, $u) {
                    registrar_uid($pdo, (string)($_POST['uid'] ?? ''), (int)$u['id_usuario'], 'crear_servicio');
                    $pdo->prepare('INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados) VALUES (?,?,?,?,?,?)')->execute([$idPerfil, $cat, $t, $d, $precio, $dias]);
                    bitacora('CREAR', 'servicios', (int)$pdo->lastInsertId(), null, ['titulo' => $t, 'precio' => $precio], (int)$u['id_usuario']);
                });
                flash('success', 'Servicio publicado.');
            } else {
                $own = $pdo->prepare('SELECT id_servicio FROM servicios WHERE id_servicio = ? AND id_perfil = ?');
                $own->execute([$id ?? 0, $idPerfil]);
                if (!$own->fetchColumn()) throw new ErrorNegocio('Servicio no encontrado.');
                $n = $pdo->prepare('UPDATE servicios SET id_categoria=?, titulo=?, descripcion=?, precio_base=?, dias_estimados=? WHERE id_servicio=? AND id_perfil=?');
                $n->execute([$cat, $t, $d, $precio, $dias, $id, $idPerfil]);
                bitacora('ACTUALIZAR', 'servicios', $id, null, ['titulo' => $t, 'precio' => $precio], (int)$u['id_usuario']);
                flash('success', 'Servicio actualizado.');
            }
        } elseif ($accion === 'alternar') {
            $n = $pdo->prepare('UPDATE servicios SET activo = 1 - activo WHERE id_servicio = ? AND id_perfil = ?');
            $n->execute([$id ?? 0, $idPerfil]);
            if (!$n->rowCount()) throw new ErrorNegocio('Servicio no encontrado.');
            bitacora('ACTUALIZAR', 'servicios', $id, null, ['alternar_activo' => true], (int)$u['id_usuario']); flash('success', 'Estado del servicio actualizado.');
        } elseif ($accion === 'eliminar') {
            $own = $pdo->prepare('SELECT id_servicio FROM servicios WHERE id_servicio = ? AND id_perfil = ?');
            $own->execute([$id ?? 0, $idPerfil]);
            if (!$own->fetchColumn()) throw new ErrorNegocio('Servicio no encontrado.');
            $has = $pdo->prepare('SELECT COUNT(*) FROM solicitudes_cotizacion WHERE id_servicio = ?'); $has->execute([$id]);
            if ((int)$has->fetchColumn() > 0) {
                $pdo->prepare('UPDATE servicios SET activo = 0 WHERE id_servicio = ? AND id_perfil = ?')->execute([$id, $idPerfil]);
                flash('warning', 'El servicio tiene historial de solicitudes, por eso se desactivó en lugar de eliminarse.');
            } else {
                $pdo->prepare('DELETE FROM servicios WHERE id_servicio = ? AND id_perfil = ?')->execute([$id, $idPerfil]); flash('success', 'Servicio eliminado.');
            }
            bitacora('ELIMINAR', 'servicios', $id, null, null, (int)$u['id_usuario']);
        }
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('profesional/servicios.php');
}
$edit = null;
if (isset($_GET['editar'])) {
    $idEdit = get_int('editar');
    $st = $pdo->prepare('SELECT * FROM servicios WHERE id_servicio = ? AND id_perfil = ?');
    $st->execute([$idEdit ?? 0, $idPerfil]);
    $edit = $st->fetch() ?: null;
    if (!$edit) pagina_error(404, 'No encontrado', 'Servicio no encontrado.');
}
$st = $pdo->prepare('SELECT s.*, c.nombre AS categoria FROM servicios s JOIN categorias c ON c.id_categoria = s.id_categoria WHERE s.id_perfil = ? ORDER BY s.fecha_publicacion DESC');
$st->execute([$idPerfil]); $lista = $st->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <?= boton_regresar('profesional/panel.php') ?>
  <h1 class="h3 mb-3">Mis servicios</h1>
  <div class="row g-4">
    <div class="col-lg-5">
      <form method="post" class="card card-body shadow-sm needs-validation" data-una-vez novalidate><?= csrf_campo() ?><?= uid_campo() ?>
        <h2 class="h5"><?= $edit ? 'Editar servicio' : 'Publicar nuevo servicio' ?></h2>
        <input type="hidden" name="accion" value="<?= $edit ? 'editar' : 'crear' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id_servicio'] ?>"><?php endif; ?>
        <div class="mb-2"><label class="form-label" for="titulo">Título</label><input class="form-control" id="titulo" name="titulo" required minlength="5" maxlength="120" value="<?= e($edit['titulo'] ?? '') ?>"></div>
        <div class="mb-2"><label class="form-label" for="categoria">Categoría</label><select class="form-select" id="categoria" name="categoria" required><option value="">Selecciona…</option><?= opciones_categorias($arbol, $edit ? (int)$edit['id_categoria'] : null) ?></select></div>
        <div class="mb-2"><label class="form-label" for="descripcion">Descripción</label><textarea class="form-control" id="descripcion" name="descripcion" rows="4" required minlength="20" maxlength="3000"><?= e($edit['descripcion'] ?? '') ?></textarea></div>
        <div class="row g-2 mb-3"><div class="col-6"><label class="form-label" for="precio">Precio base (MXN)</label><input class="form-control" id="precio" name="precio" required inputmode="decimal" pattern="\d{1,7}(\.\d{1,2})?" value="<?= e($edit['precio_base'] ?? '') ?>"></div>
          <div class="col-6"><label class="form-label" for="dias">Días estimados</label><input class="form-control" id="dias" name="dias" type="number" min="1" max="365" required value="<?= e($edit['dias_estimados'] ?? '') ?>"></div></div>
        <div><button class="btn btn-accent" type="submit"><?= $edit ? 'Guardar cambios' : 'Publicar' ?></button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="<?= e(url('profesional/servicios.php')) ?>">Cancelar</a><?php endif; ?></div>
      </form>
    </div>
    <div class="col-lg-7"><div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Mis servicios publicados</caption>
      <thead><tr><th scope="col">Servicio</th><th scope="col">Precio</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead><tbody>
      <?php foreach ($lista as $s): ?><tr><td><strong><?= e($s['titulo']) ?></strong><br><small class="text-body-secondary"><?= e($s['categoria']) ?></small></td><td><?= e(dinero($s['precio_base'])) ?></td><td><?= $s['activo'] ? '<span class="badge text-bg-success">Publicado</span>' : '<span class="badge text-bg-secondary">Pausado</span>' ?></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?editar=<?= (int)$s['id_servicio'] ?>">Editar</a>
          <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$s['id_servicio'] ?>"><input type="hidden" name="accion" value="alternar"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= $s['activo'] ? 'Pausar' : 'Activar' ?></button></form>
          <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este servicio?')"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$s['id_servicio'] ?>"><input type="hidden" name="accion" value="eliminar"><button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button></form></td></tr><?php endforeach; ?>
      <?php if (!$lista): ?><tr><td colspan="4">Aún no publicas servicios.</td></tr><?php endif; ?></tbody></table></div></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
