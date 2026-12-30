<?php
/** CRUD de habilidades. */
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Habilidades';
if (es_post()) {
    csrf_validar(); $accion = post_texto('accion', 20); $id = post_int('id'); $n = limpiar(post_texto('nombre', 50));
    try {
        if (in_array($accion, ['crear', 'editar'], true) && mb_strlen($n) < 2) throw new ErrorNegocio('El nombre es obligatorio.');
        if ($accion === 'crear') { $pdo->prepare('INSERT INTO habilidades (nombre) VALUES (?)')->execute([$n]); bitacora('CREAR', 'habilidades', (int)$pdo->lastInsertId(), null, ['nombre' => $n]); flash('success', 'Habilidad creada.'); }
        elseif ($accion === 'editar') { $pdo->prepare('UPDATE habilidades SET nombre = ? WHERE id_habilidad = ?')->execute([$n, $id]); bitacora('ACTUALIZAR', 'habilidades', $id, null, ['nombre' => $n]); flash('success', 'Habilidad actualizada.'); }
        elseif ($accion === 'eliminar') { $pdo->prepare('DELETE FROM habilidades WHERE id_habilidad = ?')->execute([$id]); bitacora('ELIMINAR', 'habilidades', $id); flash('success', 'Habilidad eliminada.'); }
    } catch (PDOException $e) { if ($e->getCode() === '23000') flash('danger', 'Esa habilidad ya existe.'); else throw $e; }
    catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('admin/habilidades.php');
}
$lista = $pdo->query('SELECT h.*, (SELECT COUNT(*) FROM perfil_habilidades ph WHERE ph.id_habilidad = h.id_habilidad) AS usos FROM habilidades h ORDER BY h.nombre')->fetchAll();
$edit = null; foreach ($lista as $h) if ($h['id_habilidad'] == get_int('editar')) $edit = $h;
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:820px"><h1 class="h3 mb-3">Habilidades</h1>
  <form method="post" class="row g-2 mb-4"><?= csrf_campo() ?><input type="hidden" name="accion" value="<?= $edit ? 'editar' : 'crear' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id_habilidad'] ?>"><?php endif; ?>
    <div class="col-sm-8"><label class="visually-hidden" for="nombre">Nombre</label><input class="form-control" id="nombre" name="nombre" required maxlength="50" placeholder="Nombre de la habilidad" value="<?= e($edit['nombre'] ?? '') ?>"></div>
    <div class="col-sm-4 d-grid"><button class="btn btn-accent" type="submit"><?= $edit ? 'Guardar' : 'Agregar' ?></button></div></form>
  <div class="table-responsive"><table class="table tabla-dc align-middle"><caption class="visually-hidden">Habilidades</caption><thead><tr><th scope="col">Habilidad</th><th scope="col">Perfiles que la usan</th><th scope="col">Acciones</th></tr></thead><tbody>
    <?php foreach ($lista as $h): ?><tr><td><?= e($h['nombre']) ?></td><td><?= (int)$h['usos'] ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?editar=<?= (int)$h['id_habilidad'] ?>">Editar</a>
      <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar habilidad?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$h['id_habilidad'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
