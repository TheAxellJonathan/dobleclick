<?php
/** CRUD de categorías anidadas (recursividad). */
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Categorías';

function tabla_categorias(array $arbol, int $nivel = 0): string {
    $h = '';
    foreach ($arbol as $c) {
        $h .= '<tr><td>' . str_repeat('&nbsp;&nbsp;&nbsp;', $nivel) . ($nivel ? '↳ ' : '') . e($c['nombre']) . '</td><td>' . ($c['activo'] ? '<span class="badge text-bg-success">Activa</span>' : '<span class="badge text-bg-secondary">Inactiva</span>') . '</td>'
           . '<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?editar=' . (int)$c['id_categoria'] . '">Editar</a> '
           . '<form method="post" class="d-inline" onsubmit="return confirm(\'¿Eliminar esta categoría?\')">' . csrf_campo() . '<input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="' . (int)$c['id_categoria'] . '"><button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button></form></td></tr>';
        $h .= tabla_categorias($c['hijos'], $nivel + 1);   // recursión
    }
    return $h;
}
if (es_post()) {
    csrf_validar(); $accion = post_texto('accion', 20); $id = post_int('id');
    try {
        $todas = categorias_todas($pdo);
        if (in_array($accion, ['crear', 'editar'], true)) {
            $n = limpiar(post_texto('nombre', 80)); $d = limpiar(post_texto('descripcion', 200)); $padre = post_int('padre') ?: null; $act = empty($_POST['activo']) ? 0 : 1;
            if (mb_strlen($n) < 2) throw new ErrorNegocio('El nombre es obligatorio.');
            if ($padre !== null && !in_array($padre, array_map(function ($c) {
                return (int)$c['id_categoria'];
            }, $todas), true)) throw new ErrorNegocio('Categoría padre inválida.');
            if ($accion === 'editar' && $padre !== null && in_array($padre, ids_descendientes($todas, (int)$id), true)) throw new ErrorNegocio('Una categoría no puede ser hija de sí misma ni de sus descendientes.');
            if ($accion === 'crear') { $pdo->prepare('INSERT INTO categorias (id_padre, nombre, descripcion, activo) VALUES (?,?,?,?)')->execute([$padre, $n, $d ?: null, $act]); bitacora('CREAR', 'categorias', (int)$pdo->lastInsertId(), null, ['nombre' => $n, 'padre' => $padre]); flash('success', 'Categoría creada.'); }
            else { $pdo->prepare('UPDATE categorias SET id_padre=?, nombre=?, descripcion=?, activo=? WHERE id_categoria=?')->execute([$padre, $n, $d ?: null, $act, $id]); bitacora('ACTUALIZAR', 'categorias', $id, null, ['nombre' => $n, 'padre' => $padre]); flash('success', 'Categoría actualizada.'); }
        } elseif ($accion === 'eliminar') {
            $hijos = array_filter($todas, function ($c) use ($id) {
                return (int)$c['id_padre'] === (int)$id;
            });
            if ($hijos) throw new ErrorNegocio('No se puede eliminar: tiene subcategorías.');
            $s = $pdo->prepare('SELECT COUNT(*) FROM servicios WHERE id_categoria = ?'); $s->execute([$id]);
            if ((int)$s->fetchColumn() > 0) throw new ErrorNegocio('No se puede eliminar: tiene servicios. Desactívala en su lugar.');
            $pdo->prepare('DELETE FROM categorias WHERE id_categoria = ?')->execute([$id]); bitacora('ELIMINAR', 'categorias', $id); flash('success', 'Categoría eliminada.');
        }
    } catch (PDOException $e) { if ($e->getCode() === '23000') flash('danger', 'Ya existe una categoría con ese nombre en el mismo nivel.'); else throw $e; }
    catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('admin/categorias.php');
}
$todas = categorias_todas($pdo); $arbol = arbol_categorias($todas);
$edit = null;
if (isset($_GET['editar'])) {
    $idEdit = get_int('editar');
    $s = $pdo->prepare('SELECT * FROM categorias WHERE id_categoria = ?');
    $s->execute([$idEdit ?? 0]);
    $edit = $s->fetch() ?: null;
    if (!$edit) pagina_error(404, 'No encontrado', 'Categoría no encontrada.');
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><h1 class="h3 mb-3">Categorías anidadas</h1>
  <div class="row g-4"><div class="col-lg-4">
    <form method="post" class="card card-body shadow-sm"><?= csrf_campo() ?><h2 class="h5"><?= $edit ? 'Editar categoría' : 'Nueva categoría' ?></h2>
      <input type="hidden" name="accion" value="<?= $edit ? 'editar' : 'crear' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id_categoria'] ?>"><?php endif; ?>
      <div class="mb-2"><label class="form-label" for="nombre">Nombre</label><input class="form-control" id="nombre" name="nombre" required maxlength="80" value="<?= e($edit['nombre'] ?? '') ?>"></div>
      <div class="mb-2"><label class="form-label" for="descripcion">Descripción</label><input class="form-control" id="descripcion" name="descripcion" maxlength="200" value="<?= e($edit['descripcion'] ?? '') ?>"></div>
      <div class="mb-2"><label class="form-label" for="padre">Categoría padre</label><select class="form-select" id="padre" name="padre"><option value="">(ninguna: categoría raíz)</option><?= opciones_categorias($arbol, isset($edit['id_padre']) ? (int)$edit['id_padre'] : null, 0, $edit ? (int)$edit['id_categoria'] : null) ?></select></div>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" <?= ($edit['activo'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="activo">Activa</label></div>
      <div><button class="btn btn-accent" type="submit"><?= $edit ? 'Guardar' : 'Crear' ?></button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="<?= e(url('admin/categorias.php')) ?>">Cancelar</a><?php endif; ?></div></form></div>
    <div class="col-lg-8"><div class="table-responsive"><table class="table tabla-dc align-middle"><caption class="visually-hidden">Árbol de categorías</caption><thead><tr><th scope="col">Categoría</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead><tbody><?= tabla_categorias($arbol) ?></tbody></table></div></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
