<?php
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$consulta = $_GET['q'] ?? '';
if (!is_string($consulta)) {
    http_response_code(400);
    echo json_encode(['error' => 'La búsqueda no es válida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$consulta = mb_substr(trim($consulta), 0, 80);
if (mb_strlen($consulta) < 2) {
    echo '[]';
    exit;
}

$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $consulta) . '%';
$st = db()->prepare("SELECT s.id_servicio, s.titulo, s.precio_base, cat.nombre AS categoria, u.nombre, u.apellidos
    FROM servicios s
    JOIN categorias cat ON cat.id_categoria = s.id_categoria
    JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
    JOIN usuarios u ON u.id_usuario = p.id_usuario
    WHERE s.activo = 1 AND cat.activo = 1 AND u.estado = 'activo'
      AND (s.titulo LIKE ? OR s.descripcion LIKE ? OR cat.nombre LIKE ? OR u.nombre LIKE ? OR u.apellidos LIKE ?)
    ORDER BY s.fecha_publicacion DESC
    LIMIT 6");
$st->execute([$like, $like, $like, $like, $like]);

$resultados = array_map(function (array $fila): array {
    return [
        'titulo' => $fila['titulo'],
        'categoria' => $fila['categoria'],
        'profesional' => trim($fila['nombre'] . ' ' . $fila['apellidos']),
        'precio' => dinero($fila['precio_base']),
        'url' => url('servicio.php?id=' . (int)$fila['id_servicio']),
    ];
}, $st->fetchAll());

echo json_encode($resultados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
