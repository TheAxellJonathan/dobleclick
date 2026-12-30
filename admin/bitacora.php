<?php
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Bitácora';
$accion = mb_substr(trim((string)($_GET['accion'] ?? '')), 0, 50); $tabla = mb_substr(trim((string)($_GET['tabla'] ?? '')), 0, 50); $usr = get_int('usuario');
$w = ['1=1']; $p = [];
if ($accion !== '') { $w[] = 'b.accion = ?'; $p[] = $accion; } if ($tabla !== '') { $w[] = 'b.tabla_afectada = ?'; $p[] = $tabla; } if ($usr) { $w[] = 'b.id_usuario = ?'; $p[] = $usr; }
$st = $pdo->prepare('SELECT COUNT(*) FROM bitacora b WHERE ' . implode(' AND ', $w)); $st->execute($p); $pg = pagina((int)$st->fetchColumn(), 25, (int)($_GET['p'] ?? 1));
$st = $pdo->prepare('SELECT b.*, u.nombre, u.correo FROM bitacora b LEFT JOIN usuarios u ON u.id_usuario = b.id_usuario WHERE ' . implode(' AND ', $w) . ' ORDER BY b.id_bitacora DESC LIMIT 25 OFFSET ' . (int)$pg['offset']);
$st->execute($p); $lista = $st->fetchAll();
$acciones = $pdo->query('SELECT DISTINCT accion FROM bitacora ORDER BY accion')->fetchAll(PDO::FETCH_COLUMN);
$tablas = $pdo->query('SELECT DISTINCT tabla_afectada FROM bitacora ORDER BY tabla_afectada')->fetchAll(PDO::FETCH_COLUMN);
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><h1 class="h3 mb-3">Bitácora de operaciones</h1>
  <form class="row g-2 mb-3" method="get"><div class="col-sm-4"><label class="visually-hidden" for="accion">Acción</label><select class="form-select" id="accion" name="accion"><option value="">Todas las acciones</option><?php foreach ($acciones as $a): ?><option <?= $a === $accion ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
    <div class="col-sm-4"><label class="visually-hidden" for="tabla">Tabla</label><select class="form-select" id="tabla" name="tabla"><option value="">Todas las tablas</option><?php foreach ($tablas as $a): ?><option <?= $a === $tabla ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
    <div class="col-sm-2"><label class="visually-hidden" for="usuario">ID usuario</label><input class="form-control" id="usuario" name="usuario" inputmode="numeric" placeholder="ID usuario" value="<?= e($usr ?? '') ?>"></div>
    <div class="col-sm-2 d-grid"><button class="btn btn-dc" type="submit">Filtrar</button></div></form>
  <div class="table-responsive"><table class="table table-sm table-hover tabla-dc align-middle"><caption class="visually-hidden">Registro de auditoría</caption>
    <thead><tr><th scope="col">Fecha</th><th scope="col">Usuario</th><th scope="col">Acción</th><th scope="col">Tabla</th><th scope="col">Registro</th><th scope="col">Cambios</th><th scope="col">IP</th></tr></thead><tbody>
    <?php foreach ($lista as $b): ?><tr><td class="text-nowrap"><?= e(fecha_hora($b['fecha'])) ?></td><td><?= e($b['nombre'] ?? 'anónimo') ?></td><td><span class="badge text-bg-secondary"><?= e($b['accion']) ?></span></td><td><?= e($b['tabla_afectada']) ?></td><td><?= e($b['id_registro'] ?? '') ?></td>
      <td class="small"><?php if ($b['datos_anteriores']): ?><div><em>Antes:</em> <code><?= e($b['datos_anteriores']) ?></code></div><?php endif; ?><?php if ($b['datos_nuevos']): ?><div><em>Después:</em> <code><?= e($b['datos_nuevos']) ?></code></div><?php endif; ?></td><td><?= e($b['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?= paginador($pg, array_filter(['accion' => $accion, 'tabla' => $tabla, 'usuario' => $usr])) ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
