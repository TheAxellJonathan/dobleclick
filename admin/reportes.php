<?php
/** Reportes: cinco consultas JOIN, dos subconsultas y uso de SUM, COUNT, AVG, GROUP BY y HAVING. */
require __DIR__ . '/../includes/init.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Reportes';
$reportes = [
 ['1. Ingresos por categoría (JOIN, SUM, COUNT, GROUP BY)', "SELECT cat.nombre AS categoria, COUNT(DISTINCT c.id_contrato) AS contratos, COALESCE(SUM(p.monto),0) AS liberado, COALESCE(SUM(p.comision),0) AS comision
   FROM categorias cat JOIN servicios sv ON sv.id_categoria = cat.id_categoria JOIN solicitudes_cotizacion s ON s.id_servicio = sv.id_servicio
   JOIN cotizaciones q ON q.id_solicitud = s.id_solicitud JOIN contratos c ON c.id_cotizacion = q.id_cotizacion
   LEFT JOIN pagos p ON p.id_contrato = c.id_contrato AND p.tipo = 'liberacion' GROUP BY cat.id_categoria, cat.nombre ORDER BY liberado DESC"],
 ['2. Profesionales mejor calificados (JOIN, AVG, COUNT, GROUP BY, HAVING)', "SELECT u.nombre, u.apellidos, p.titular, ROUND(AVG(k.puntuacion),2) AS promedio, COUNT(k.id_calificacion) AS calificaciones
   FROM calificaciones k JOIN usuarios u ON u.id_usuario = k.id_destinatario JOIN perfiles_profesionales p ON p.id_usuario = u.id_usuario
   GROUP BY u.id_usuario, u.nombre, u.apellidos, p.titular HAVING COUNT(k.id_calificacion) >= 1 AND AVG(k.puntuacion) >= 4 ORDER BY promedio DESC"],
 ['3. Contratos con su cliente, profesional y total (JOIN múltiple, SUM)', "SELECT v.id_contrato, v.servicio, CONCAT(v.cliente_nombre,' ',v.cliente_apellidos) AS cliente, CONCAT(v.prof_nombre,' ',v.prof_apellidos) AS profesional, v.estado, v.monto_total
   FROM v_contratos v ORDER BY v.monto_total DESC"],
 ['4. Gasto por cliente (JOIN, SUM, GROUP BY, HAVING)', "SELECT u.nombre, u.apellidos, COUNT(DISTINCT v.id_contrato) AS contratos, SUM(p.monto) AS retenido_total
   FROM usuarios u JOIN v_contratos v ON v.id_cliente = u.id_usuario JOIN pagos p ON p.id_contrato = v.id_contrato AND p.tipo = 'retencion'
   GROUP BY u.id_usuario, u.nombre, u.apellidos HAVING SUM(p.monto) > 0 ORDER BY retenido_total DESC"],
 ['5. Inconformidades con su contrato y administrador (JOIN, LEFT JOIN)', "SELECT i.id_inconformidad, i.motivo, i.estado, v.servicio, r.nombre AS reclamante, COALESCE(a.nombre,'—') AS administrador
   FROM inconformidades i JOIN v_contratos v ON v.id_contrato = i.id_contrato JOIN usuarios r ON r.id_usuario = i.id_reclamante LEFT JOIN usuarios a ON a.id_usuario = i.id_admin ORDER BY i.fecha_apertura DESC"],
 ['6. Servicios con precio mayor al promedio general (SUBCONSULTA escalar)', "SELECT s.titulo, s.precio_base, ROUND((SELECT AVG(precio_base) FROM servicios),2) AS promedio_general
   FROM servicios s WHERE s.precio_base > (SELECT AVG(precio_base) FROM servicios) ORDER BY s.precio_base DESC"],
 ['7. Servicios que nunca han recibido solicitudes (SUBCONSULTA con NOT EXISTS)', "SELECT s.id_servicio, s.titulo, s.precio_base FROM servicios s
   WHERE NOT EXISTS (SELECT 1 FROM solicitudes_cotizacion sc WHERE sc.id_servicio = s.id_servicio) ORDER BY s.titulo"],
];
if (isset($_GET['exportar'])) {
    if ($_GET['exportar'] !== 'csv') pagina_error(400, 'Solicitud no válida', 'El formato de exportación solicitado no está disponible.');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reportes_dobleclick_' . date('Ymd') . '.csv"');
    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF");
    foreach ($reportes as [$nombre, $sql]) {
        fputcsv($salida, [$nombre], ',', '"', '\\');
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            fputcsv($salida, ['Sin datos'], ',', '"', '\\');
            fputcsv($salida, [], ',', '"', '\\');
            continue;
        }
        fputcsv($salida, array_keys($rows[0]), ',', '"', '\\');
        foreach ($rows as $row) {
            $valores = [];
            foreach ($row as $valor) {
                $valor = (string)$valor;
                if (preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $valor)) $valor = "'" . $valor;
                $valores[] = $valor;
            }
            fputcsv($salida, $valores, ',', '"', '\\');
        }
        fputcsv($salida, [], ',', '"', '\\');
    }
    fclose($salida);
    exit;
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h1 class="h3 mb-0">Reportes</h1><a class="btn btn-sm btn-dc" href="<?= e(url('admin/reportes.php?exportar=csv')) ?>">Exportar CSV</a></div>
<?php foreach ($reportes as [$nombre, $sql]): $rows = $pdo->query($sql)->fetchAll(); ?>
  <section class="mb-4"><h2 class="h6"><?= e($nombre) ?></h2>
    <div class="table-responsive"><table class="table table-sm tabla-dc align-middle"><caption class="visually-hidden"><?= e($nombre) ?></caption>
      <?php if ($rows): ?><thead><tr><?php foreach (array_keys($rows[0]) as $h): ?><th scope="col"><?= e(str_replace('_', ' ', $h)) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $k => $v): ?><td><?= in_array($k, ['liberado', 'comision', 'monto_total', 'precio_base', 'promedio_general', 'retenido_total'], true) ? e(dinero($v)) : e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
      <?php else: ?><tbody><tr><td>Sin datos.</td></tr></tbody><?php endif; ?></table></div>
    <details class="small"><summary>Ver consulta SQL</summary><pre class="bg-body-tertiary p-2 rounded"><?= e(trim(preg_replace('/\s+/', ' ', $sql))) ?></pre></details></section>
<?php endforeach; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
