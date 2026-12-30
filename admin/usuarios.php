<?php
/** CRUD completo de usuarios (solo administrador). */
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Usuarios';
$roles = $pdo->query('SELECT id_rol, nombre FROM roles ORDER BY id_rol')->fetchAll();
$rolIds = array_map(function ($r) {
    return (int)$r['id_rol'];
}, $roles);

if (es_post()) {
    csrf_validar(); $accion = post_texto('accion', 20); $id = post_int('id');
    try {
        if (in_array($accion, ['crear', 'editar'], true)) {
            $nom = limpiar(post_texto('nombre', 60)); $ape = limpiar(post_texto('apellidos', 80)); $mail = mb_strtolower(post_texto('correo', 120));
            $rol = post_int('rol'); $estado = post_texto('estado', 12); $pass = (string)($_POST['password'] ?? '');
            if (mb_strlen($nom) < 2 || mb_strlen($ape) < 2) throw new ErrorNegocio('Nombre y apellidos son obligatorios.');
            if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new ErrorNegocio('Correo inválido.');
            if (!in_array($rol, $rolIds, true)) throw new ErrorNegocio('Rol inválido.');
            if (!in_array($estado, ['activo', 'suspendido', 'baja'], true)) throw new ErrorNegocio('Estado inválido.');
            if ($accion === 'crear') {
                if ($e = validar_password($pass)) throw new ErrorNegocio($e);
                transaccion($pdo, function () use ($pdo, $nom, $ape, $mail, $rol, $estado, $pass, $adm) {
                    $pdo->prepare('INSERT INTO usuarios (id_rol, nombre, apellidos, correo, password_hash, estado) VALUES (?,?,?,?,?,?)')->execute([$rol, $nom, $ape, $mail, password_hash($pass, PASSWORD_DEFAULT), $estado]);
                    $nuevo = (int)$pdo->lastInsertId();
                    $r = $pdo->prepare('SELECT nombre FROM roles WHERE id_rol = ?'); $r->execute([$rol]);
                    if ($r->fetchColumn() === 'profesional') $pdo->prepare('INSERT INTO perfiles_profesionales (id_usuario, titular, biografia) VALUES (?,?,?)')->execute([$nuevo, 'Profesional independiente', 'Perfil pendiente de completar por el profesional.']);
                    bitacora('CREAR', 'usuarios', $nuevo, null, ['correo' => $mail, 'rol' => $rol], (int)$adm['id_usuario']);
                });
                flash('success', 'Usuario creado.');
            } else {
                if ($id === (int)$adm['id_usuario'] && ($estado !== 'activo' || $rol !== 3)) throw new ErrorNegocio('No puedes quitarte privilegios ni desactivar tu propia cuenta.');
                $antes = $pdo->prepare('SELECT nombre, apellidos, correo, id_rol, estado FROM usuarios WHERE id_usuario = ?'); $antes->execute([$id]); $a = $antes->fetch();
                if (!$a) throw new ErrorNegocio('Usuario no encontrado.');
                $pdo->prepare('UPDATE usuarios SET nombre=?, apellidos=?, correo=?, id_rol=?, estado=? WHERE id_usuario=?')->execute([$nom, $ape, $mail, $rol, $estado, $id]);
                if ($pass !== '') { if ($e = validar_password($pass)) throw new ErrorNegocio($e); $pdo->prepare('UPDATE usuarios SET password_hash=? WHERE id_usuario=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]); }
                bitacora('ACTUALIZAR', 'usuarios', $id, $a, ['nombre' => $nom, 'apellidos' => $ape, 'correo' => $mail, 'id_rol' => $rol, 'estado' => $estado, 'password_cambiada' => $pass !== '']);
                flash('success', 'Usuario actualizado.');
            }
        } elseif ($accion === 'eliminar') {
            if ($id === (int)$adm['id_usuario']) throw new ErrorNegocio('No puedes eliminar tu propia cuenta.');
            try {
                transaccion($pdo, function () use ($pdo, $id) { $pdo->prepare('DELETE FROM perfiles_profesionales WHERE id_usuario = ?')->execute([$id]); $pdo->prepare('DELETE FROM usuarios WHERE id_usuario = ?')->execute([$id]); });
                bitacora('ELIMINAR', 'usuarios', $id); flash('success', 'Usuario eliminado.');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;
                $pdo->prepare("UPDATE usuarios SET estado = 'baja' WHERE id_usuario = ?")->execute([$id]);
                bitacora('BAJA', 'usuarios', $id); flash('warning', 'El usuario tiene historial comercial, por eso se dio de baja en lugar de eliminarse.');
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') flash('danger', 'Ese correo ya está registrado.'); else throw $e;
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('admin/usuarios.php');
}
$edit = null;
if (isset($_GET['editar'])) {
    $idEdit = get_int('editar');
    $s = $pdo->prepare('SELECT * FROM usuarios WHERE id_usuario = ?');
    $s->execute([$idEdit ?? 0]);
    $edit = $s->fetch() ?: null;
    if (!$edit) pagina_error(404, 'No encontrado', 'Usuario no encontrado.');
}
$buscar = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $buscar) . '%';
$s = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE nombre LIKE ? OR apellidos LIKE ? OR correo LIKE ?'); $s->execute([$like, $like, $like]); $pg = pagina((int)$s->fetchColumn(), 15, (int)($_GET['p'] ?? 1));
$s = $pdo->prepare('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE u.nombre LIKE ? OR u.apellidos LIKE ? OR u.correo LIKE ? ORDER BY u.id_usuario LIMIT 15 OFFSET ' . (int)$pg['offset']);
$s->execute([$like, $like, $like]); $lista = $s->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><h1 class="h3 mb-3">Usuarios</h1>
  <div class="row g-4"><div class="col-lg-4">
    <form method="post" class="card card-body shadow-sm needs-validation" novalidate><?= csrf_campo() ?>
      <h2 class="h5"><?= $edit ? 'Editar usuario' : 'Nuevo usuario' ?></h2><input type="hidden" name="accion" value="<?= $edit ? 'editar' : 'crear' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id_usuario'] ?>"><?php endif; ?>
      <div class="mb-2"><label class="form-label" for="nombre">Nombre</label><input class="form-control" id="nombre" name="nombre" required maxlength="60" value="<?= e($edit['nombre'] ?? '') ?>"></div>
      <div class="mb-2"><label class="form-label" for="apellidos">Apellidos</label><input class="form-control" id="apellidos" name="apellidos" required maxlength="80" value="<?= e($edit['apellidos'] ?? '') ?>"></div>
      <div class="mb-2"><label class="form-label" for="correo">Correo</label><input class="form-control" id="correo" name="correo" type="email" required maxlength="120" value="<?= e($edit['correo'] ?? '') ?>"></div>
      <div class="row g-2 mb-2"><div class="col-6"><label class="form-label" for="rol">Rol</label><select class="form-select" id="rol" name="rol"><?php foreach ($roles as $r): ?><option value="<?= (int)$r['id_rol'] ?>" <?= $edit && (int)$edit['id_rol'] === (int)$r['id_rol'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label" for="estado">Estado</label><select class="form-select" id="estado" name="estado"><?php foreach (['activo', 'suspendido', 'baja'] as $s2): ?><option <?= ($edit['estado'] ?? 'activo') === $s2 ? 'selected' : '' ?>><?= $s2 ?></option><?php endforeach; ?></select></div></div>
      <div class="mb-3"><label class="form-label" for="password"><?= $edit ? 'Nueva contraseña (opcional)' : 'Contraseña' ?></label><input class="form-control" id="password" name="password" type="password" minlength="8" <?= $edit ? '' : 'required' ?> autocomplete="new-password"></div>
      <div><button class="btn btn-accent" type="submit"><?= $edit ? 'Guardar' : 'Crear' ?></button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="<?= e(url('admin/usuarios.php')) ?>">Cancelar</a><?php endif; ?></div>
    </form></div>
    <div class="col-lg-8"><form class="mb-3" method="get" role="search"><div class="input-group"><input class="form-control" type="search" name="q" value="<?= e($buscar) ?>" placeholder="Buscar por nombre o correo" aria-label="Buscar usuarios"><button class="btn btn-dc" type="submit">Buscar</button></div></form>
      <div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Usuarios registrados</caption>
        <thead><tr><th scope="col">#</th><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead><tbody>
        <?php foreach ($lista as $x): ?><tr><td><?= (int)$x['id_usuario'] ?></td><td><?= e($x['nombre'] . ' ' . $x['apellidos']) ?></td><td><?= e($x['correo']) ?></td><td><?= e($x['rol']) ?></td><td><?= badge_estado($x['estado']) ?></td>
          <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?editar=<?= (int)$x['id_usuario'] ?>">Editar</a>
          <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar o dar de baja a este usuario?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$x['id_usuario'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div>
      <?= paginador($pg, array_filter(['q' => $buscar])) ?></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
