<?php
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Servicios (moderación)';
if (es_post()) {
    csrf_validar(); $id = post_int('id');
    if ($id === null || $id < 1) pagina_error(400, 'Solicitud no válida', 'El servicio indicado no es válido.');
    $st = $pdo->prepare('UPDATE servicios SET activo = 1 - activo WHERE id_servicio = ?'); $st->execute([$id]);
    if (!$st->rowCount()) flash('warning', 'El servicio ya tenía ese estado o no existe.');
    else { bitacora('MODERAR', 'servicios', $id, null, ['alternar_activo' => true]); flash('success', 'Estado del servicio actualizado.'); }
    redirigir('admin/servicios.php');
}
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(limpiar($_GET['q']), 0, 100) : '';
$estado = isset($_GET['estado']) && is_string($_GET['estado']) && in_array($_GET['estado'], ['todos', 'activos', 'pausados'], true) ? $_GET['estado'] : 'todos';
$orden = isset($_GET['orden']) && is_string($_GET['orden']) ? $_GET['orden'] : 'recientes';
$ordenes = ['recientes' => 's.id_servicio DESC', 'titulo' => 's.titulo ASC', 'precio_asc' => 's.precio_base ASC', 'precio_desc' => 's.precio_base DESC'];
if (!isset($ordenes[$orden])) $orden = 'recientes';
$where = []; $params = [];
if ($busqueda !== '') {
    $where[] = '(s.titulo LIKE ? OR c.nombre LIKE ? OR CONCAT(u.nombre, CHAR(32), u.apellidos) LIKE ?)';
    $like = '%' . $busqueda . '%';
    array_push($params, $like, $like, $like);
}
if ($estado === 'activos') $where[] = 's.activo = 1';
elseif ($estado === 'pausados') $where[] = 's.activo = 0';
$sql = 'SELECT s.id_servicio, s.titulo, s.precio_base, s.activo, c.nombre AS categoria, u.nombre, u.apellidos
        FROM servicios s JOIN categorias c ON c.id_categoria = s.id_categoria
        JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil JOIN usuarios u ON u.id_usuario = p.id_usuario'
      . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $ordenes[$orden];
$st = $pdo->prepare($sql); $st->execute($params); $lista = $st->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><h1 class="h3 mb-3">Servicios publicados</h1>
<form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-12 col-md-5"><label class="form-label" for="f-q">Buscar</label><input class="form-control" id="f-q" name="q" value="<?= e($busqueda) ?>" maxlength="100" placeholder="Servicio, categoría o profesional"></div>
  <div class="col-6 col-md-3"><label class="form-label" for="f-estado">Estado</label><select class="form-select" id="f-estado" name="estado"><?php foreach (['todos' => 'Todos', 'activos' => 'Activos', 'pausados' => 'Pausados'] as $valor => $label): ?><option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label" for="f-orden">Ordenar</label><select class="form-select" id="f-orden" name="orden"><?php foreach (['recientes' => 'Más recientes', 'titulo' => 'Nombre', 'precio_asc' => 'Menor precio', 'precio_desc' => 'Mayor precio'] as $valor => $label): ?><option value="<?= e($valor) ?>" <?= $orden === $valor ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-dc" type="submit">Aplicar</button><a class="btn btn-outline-secondary" href="<?= e(url('admin/servicios.php')) ?>">Limpiar</a></div>
</form>
<div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Servicios</caption>
<thead><tr><th scope="col">#</th><th scope="col">Servicio</th><th scope="col">Profesional</th><th scope="col">Categoría</th><th scope="col">Precio</th><th scope="col">Estado</th><th scope="col"></th></tr></thead><tbody>
<?php foreach ($lista as $s): ?><tr><td><?= (int)$s['id_servicio'] ?></td><td><?= e($s['titulo']) ?></td><td><?= e($s['nombre'] . ' ' . $s['apellidos']) ?></td><td><?= e($s['categoria']) ?></td><td><?= e(dinero($s['precio_base'])) ?></td><td><?= $s['activo'] ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">Pausado</span>' ?></td>
<td><form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$s['id_servicio'] ?>"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= $s['activo'] ? 'Pausar' : 'Activar' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
