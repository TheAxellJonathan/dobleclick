<?php
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Contratos y pagos';
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(limpiar($_GET['q']), 0, 100) : '';
$estado = isset($_GET['estado']) && is_string($_GET['estado']) && in_array($_GET['estado'], ['todos', 'activo', 'completado', 'cancelado', 'en_disputa'], true) ? $_GET['estado'] : 'todos';
$orden = isset($_GET['orden']) && is_string($_GET['orden']) ? $_GET['orden'] : 'recientes';
$ordenes = ['recientes' => 'v.id_contrato DESC', 'monto_desc' => 'v.monto_total DESC', 'monto_asc' => 'v.monto_total ASC', 'estado' => 'v.estado ASC, v.id_contrato DESC'];
if (!isset($ordenes[$orden])) $orden = 'recientes';
$where = []; $params = [];
if ($busqueda !== '') {
    $where[] = '(CAST(v.id_contrato AS CHAR) LIKE ? OR v.servicio LIKE ? OR CONCAT(v.cliente_nombre, CHAR(32), v.cliente_apellidos) LIKE ? OR CONCAT(v.prof_nombre, CHAR(32), v.prof_apellidos) LIKE ?)';
    $like = '%' . $busqueda . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($estado !== 'todos') { $where[] = 'v.estado = ?'; $params[] = $estado; }
$sql = "SELECT v.*, COALESCE(SUM(CASE WHEN p.tipo='liberacion' THEN p.comision END),0) AS comision_total,
    COALESCE(SUM(CASE WHEN p.tipo='liberacion' THEN p.monto END),0) AS liberado
  FROM v_contratos v LEFT JOIN pagos p ON p.id_contrato = v.id_contrato AND p.estado = 'aprobado'
  " . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '') . 'GROUP BY v.id_contrato ORDER BY ' . $ordenes[$orden];
$st = $pdo->prepare($sql); $st->execute($params); $lista = $st->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><h1 class="h3 mb-3">Contratos y pagos</h1>
<form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-12 col-md-5"><label class="form-label" for="f-q">Buscar</label><input class="form-control" id="f-q" name="q" value="<?= e($busqueda) ?>" maxlength="100" placeholder="Folio, servicio, cliente o profesional"></div>
  <div class="col-6 col-md-3"><label class="form-label" for="f-estado">Estado</label><select class="form-select" id="f-estado" name="estado"><?php foreach (['todos' => 'Todos', 'activo' => 'Activo', 'completado' => 'Completado', 'cancelado' => 'Cancelado', 'en_disputa' => 'En disputa'] as $valor => $label): ?><option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><label class="form-label" for="f-orden">Ordenar</label><select class="form-select" id="f-orden" name="orden"><?php foreach (['recientes' => 'Más recientes', 'monto_desc' => 'Mayor monto', 'monto_asc' => 'Menor monto', 'estado' => 'Estado'] as $valor => $label): ?><option value="<?= e($valor) ?>" <?= $orden === $valor ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-dc" type="submit">Aplicar</button><a class="btn btn-outline-secondary" href="<?= e(url('admin/contratos.php')) ?>">Limpiar</a></div>
</form>
<div class="table-responsive"><table class="table table-hover tabla-dc align-middle"><caption class="visually-hidden">Todos los contratos</caption>
<thead><tr><th scope="col">#</th><th scope="col">Servicio</th><th scope="col">Cliente</th><th scope="col">Profesional</th><th scope="col">Total</th><th scope="col">Liberado</th><th scope="col">Comisión</th><th scope="col">Estado</th><th scope="col"></th></tr></thead><tbody>
<?php foreach ($lista as $c): ?><tr><td><?= (int)$c['id_contrato'] ?></td><td><?= e($c['servicio']) ?></td><td><?= e($c['cliente_nombre']) ?></td><td><?= e($c['prof_nombre']) ?></td><td><?= e(dinero($c['monto_total'])) ?></td><td><?= e(dinero($c['liberado'])) ?></td><td><?= e(dinero($c['comision_total'])) ?></td><td><?= badge_estado($c['estado']) ?></td><td><a class="btn btn-sm btn-dc" href="<?= e(url('contrato.php?id=' . (int)$c['id_contrato'])) ?>">Ver</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
