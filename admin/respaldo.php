<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/respaldo.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Respaldo SQL';
if (es_post()) {
    csrf_validar();
    $sql = generar_respaldo_sql($pdo);
    $nombre = 'respaldo_' . date('Ymd_His') . '.sql';
    $dir = __DIR__ . '/../respaldos';
    if (is_dir($dir) && is_writable($dir)) file_put_contents($dir . '/' . $nombre, $sql);
    bitacora('RESPALDO', 'bd', null, null, ['archivo' => $nombre, 'bytes' => strlen($sql)]);
    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    echo $sql; exit;
}
$archivos = array_reverse(array_map('basename', glob(__DIR__ . '/../respaldos/*.sql') ?: []));
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:760px"><h1 class="h3 mb-3">Respaldo de la base de datos</h1>
  <div class="card card-body mb-3"><p>Genera un archivo <code>.sql</code> con la estructura y los datos actuales. Se descarga a tu equipo y se guarda una copia en la carpeta protegida <code>respaldos/</code> del servidor.</p>
    <form method="post"><?= csrf_campo() ?><button class="btn btn-accent" type="submit">Generar y descargar respaldo</button></form></div>
  <h2 class="h6">Copias guardadas en el servidor</h2>
  <ul><?php foreach ($archivos as $a): ?><li><?= e($a) ?></li><?php endforeach; ?><?php if (!$archivos): ?><li>Aún no hay copias.</li><?php endif; ?></ul>
  <p class="small text-body-secondary">Para restaurar: importa el archivo con phpMyAdmin o con <code>mysql -u usuario -p base &lt; respaldo.sql</code>. Conserva siempre una copia local.</p></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
