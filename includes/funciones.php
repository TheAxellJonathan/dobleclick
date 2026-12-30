<?php
/** Funciones reutilizables: mensajes, validación, bitácora, categorías recursivas, formato. */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_mostrar(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['tipo']) . ' alert-dismissible fade show" role="alert">'
              . e($f['mensaje']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

function url_regreso_local(string $rutaFallback): string
{
    $fallback = url($rutaFallback);
    $referencia = $_SERVER['HTTP_REFERER'] ?? '';
    if (!is_string($referencia) || $referencia === '' || strlen($referencia) > 2048 || preg_match('/[\x00-\x20\x7f]/', $referencia)) {
        return $fallback;
    }

    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $origenActual = parse_url($esquema . '://' . (string)($_SERVER['HTTP_HOST'] ?? ''));
    $origenAnterior = parse_url($referencia);
    if (!$origenActual || !$origenAnterior
        || strtolower((string)($origenAnterior['scheme'] ?? '')) !== $esquema
        || strtolower((string)($origenAnterior['host'] ?? '')) !== strtolower((string)($origenActual['host'] ?? ''))
        || isset($origenAnterior['user']) || isset($origenAnterior['pass'])) {
        return $fallback;
    }

    $puertoPredeterminado = $esquema === 'https' ? 443 : 80;
    if ((int)($origenAnterior['port'] ?? $puertoPredeterminado) !== (int)($origenActual['port'] ?? $puertoPredeterminado)) {
        return $fallback;
    }

    $rutaBase = parse_url((string)config('base_url', ''), PHP_URL_PATH);
    $rutaBase = '/' . trim(is_string($rutaBase) ? $rutaBase : '', '/');
    $rutaAnterior = (string)($origenAnterior['path'] ?? '/');
    if ($rutaBase !== '/' && $rutaAnterior !== $rutaBase && strpos($rutaAnterior, $rutaBase . '/') !== 0) {
        return $fallback;
    }

    return $referencia;
}

function boton_regresar(string $rutaFallback, string $texto = 'Volver a la página anterior'): string
{
    return '<a class="contract-back-button" href="' . e(url_regreso_local($rutaFallback)) . '">'
        . '<span class="contract-back-icon" aria-hidden="true">←</span><span>' . e($texto) . '</span></a>';
}

function dinero($n): string
{
    return '$' . number_format((float)$n, 2, '.', ',') . ' MXN';
}

function fecha_hora(?string $f): string
{
    return $f ? date('d/m/Y H:i', strtotime($f)) : '—';
}

function fecha_corta(?string $f): string
{
    return $f ? date('d/m/Y', strtotime($f)) : '—';
}

function ip_cliente(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/* ---------- Validaciones del servidor ---------- */
function limpiar(?string $t): string
{
    return trim(preg_replace('/\s+/u', ' ', (string)$t));
}

function post_texto(string $campo, int $max = 255): string
{
    $v = $_POST[$campo] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function post_int(string $campo): ?int
{
    $v = $_POST[$campo] ?? null;
    return (is_string($v) || is_int($v)) && preg_match('/^-?\d+$/', (string)$v) ? (int)$v : null;
}

function get_int(string $campo): ?int
{
    $v = $_GET[$campo] ?? null;
    return is_string($v) && preg_match('/^\d+$/', $v) ? (int)$v : null;
}

function validar_password(string $p): ?string
{
    if (strlen($p) < 8) return 'La contraseña debe tener al menos 8 caracteres.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'La contraseña debe incluir letras y números.';
    return null;
}

function validar_monto($v, float $min = 0.01, float $max = 1000000): ?float
{
    if (!is_scalar($v) || !preg_match('/^\d{1,7}(\.\d{1,2})?$/', trim((string)$v))) return null;
    $n = (float)$v;
    return ($n >= $min && $n <= $max) ? round($n, 2) : null;
}

/* ---------- Bitácora de operaciones ---------- */
function bitacora(string $accion, string $tabla, ?int $idRegistro = null, $antes = null, $despues = null, ?int $idUsuario = null): void
{
    if ($idUsuario === null) {
        $idUsuario = $_SESSION['id_usuario'] ?? null;
    }
    $st = db()->prepare('INSERT INTO bitacora (id_usuario, accion, tabla_afectada, id_registro, datos_anteriores, datos_nuevos, ip)
                         VALUES (?,?,?,?,?,?,?)');
    $st->execute([
        $idUsuario, $accion, $tabla, $idRegistro,
        $antes === null ? null : json_encode($antes, JSON_UNESCAPED_UNICODE),
        $despues === null ? null : json_encode($despues, JSON_UNESCAPED_UNICODE),
        ip_cliente(),
    ]);
}

function log_error(Throwable $t): void
{
    $dir = __DIR__ . '/../logs';
    if (is_dir($dir) && is_writable($dir)) {
        error_log('[' . date('c') . '] ' . get_class($t) . ': ' . $t->getMessage() . ' en ' . $t->getFile() . ':' . $t->getLine() . "\n", 3, $dir . '/app.log');
    }
}

function pagina_error(int $codigo, string $titulo, string $mensaje, ?string $detalle = null): void
{
    http_response_code($codigo);
    $nombre = e($titulo);
    $texto = e($mensaje);
    $css = e(url('assets/css/estilo.css'));
    $inicio = e(url('index.php'));
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . $codigo . ' · ' . $nombre . ' | DobleClick.exe</title><link rel="stylesheet" href="' . $css . '?v=20261208-10"></head>'
       . '<body class="pagina-error"><main class="error-card"><img src="' . e(url('assets/img/logodbc.png')) . '?v=20261208" width="56" height="56" alt="DobleClick.exe">'
       . '<p class="error-codigo">' . $codigo . '</p><h1>' . $nombre . '</h1><p>' . $texto . '</p>';
    if ($detalle !== null) {
        echo '<pre>' . e($detalle) . '</pre>';
    }
    echo '<a class="btn-error" href="' . $inicio . '">Volver al inicio</a></main></body></html>';
    exit;
}

function notificar_usuario(PDO $pdo, int $idUsuario, string $titulo, string $mensaje, string $enlace): void
{
    $st = $pdo->prepare('INSERT INTO notificaciones (id_usuario, titulo, mensaje, enlace) VALUES (?,?,?,?)');
    $st->execute([$idUsuario, mb_substr($titulo, 0, 120), mb_substr($mensaje, 0, 300), mb_substr($enlace, 0, 255)]);
}

function notificaciones_no_leidas(PDO $pdo, int $idUsuario): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM notificaciones WHERE id_usuario = ? AND leida_en IS NULL');
    $st->execute([$idUsuario]);
    return (int)$st->fetchColumn();
}

function notificaciones_recientes(PDO $pdo, int $idUsuario, int $limite = 100): array
{
    $limite = max(1, min(100, $limite));
    $st = $pdo->prepare('SELECT id_notificacion, titulo, mensaje, enlace, leida_en, fecha
                         FROM notificaciones WHERE id_usuario = ? ORDER BY fecha DESC, id_notificacion DESC LIMIT ' . $limite);
    $st->execute([$idUsuario]);
    return $st->fetchAll();
}

function notificacion_destino(string $enlace): string
{
    $ruta = preg_match('#^(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+(?:\?[A-Za-z0-9_=&%-]*)?$#', $enlace)
        ? $enlace
        : 'notificaciones.php';
    return url($ruta);
}

function avatar_archivo_valido(?string $archivo): bool
{
    return is_string($archivo)
        && preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $archivo) === 1
        && is_file(__DIR__ . '/../uploads/avatars/' . $archivo);
}

function eliminar_avatar_archivo(?string $archivo): void
{
    if (is_string($archivo) && preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $archivo)) {
        $ruta = __DIR__ . '/../uploads/avatars/' . $archivo;
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}

/** Genera las iniciales de un usuario (ej. "Carla Méndez" -> "CM"). */
function iniciales_usuario(string $nombre, string $apellidos = ''): string
{
    $p1 = mb_substr(trim($nombre), 0, 1);
    $p2 = mb_substr(trim($apellidos), 0, 1);
    if ($p2 === '' && mb_strlen(trim($nombre)) > 1) {
        $p2 = mb_substr(trim($nombre), 1, 1);
    }
    $ini = mb_strtoupper($p1 . $p2);
    return $ini !== '' ? $ini : 'DC';
}

/** Renderiza la foto de perfil o un avatar circular con iniciales cuando no tiene foto. */
function avatar_html(array $usuario, string $tamano = 'md', string $extraClass = ''): string
{
    $tam = in_array($tamano, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $tamano : 'md';
    $nombre = (string)($usuario['nombre'] ?? '');
    $apellidos = (string)($usuario['apellidos'] ?? '');
    $completo = trim($nombre . ' ' . $apellidos);
    $archivo = $usuario['avatar_archivo'] ?? null;
    $clases = 'dc-avatar dc-avatar-' . $tam . ($extraClass !== '' ? ' ' . $extraClass : '');

    if (avatar_archivo_valido($archivo)) {
        return '<img class="' . e($clases) . '" src="' . e(url('uploads/avatars/' . $archivo)) . '" alt="' . e('Foto de ' . ($completo !== '' ? $completo : 'usuario')) . '">';
    }
    $paleta = ['#1F4E79', '#2E75B6', '#C97B0E', '#196F63', '#3D4C8A'];
    $indice = abs((int)crc32($completo !== '' ? $completo : 'DC')) % count($paleta);
    $ini = iniciales_usuario($nombre, $apellidos);
    return '<span class="' . e($clases) . ' dc-avatar-iniciales" style="--dc-av-bg:' . $paleta[$indice] . '" role="img" aria-label="' . e('Avatar de ' . ($completo !== '' ? $completo : 'usuario')) . '">' . e($ini) . '</span>';
}

function guardar_avatar(array $archivo): string
{
    if (!isset($archivo['error'], $archivo['tmp_name']) || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('No se pudo recibir la imagen. Intenta subirla de nuevo.');
    }
    if ((int)($archivo['size'] ?? 0) < 1 || (int)$archivo['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('La imagen debe pesar como máximo 2 MB.');
    }
    $info = @getimagesize($archivo['tmp_name']);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 4000 || $info[1] > 4000) {
        throw new RuntimeException('El archivo no es una imagen válida o sus dimensiones son demasiado grandes.');
    }
    $tipos = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG  => ['image/png', 'png'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];
    $tipo = $tipos[$info[2]] ?? null;
    if (!$tipo || $info['mime'] !== $tipo[0]) {
        throw new RuntimeException('Usa una imagen JPEG, PNG o WebP.');
    }
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = $fi ? finfo_file($fi, $archivo['tmp_name']) : false;
        if ($fi) finfo_close($fi);
        if ($mimeReal !== $tipo[0]) {
            throw new RuntimeException('El contenido real del archivo no coincide con JPEG, PNG o WebP.');
        }
    }

    // Recodificación obligatoria con GD para limpiar metadatos y evitar código incrustado
    switch ($info[2]) {
        case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($archivo['tmp_name']); break;
        case IMAGETYPE_PNG:  $src = @imagecreatefrompng($archivo['tmp_name']); break;
        case IMAGETYPE_WEBP: $src = @imagecreatefromwebp($archivo['tmp_name']); break;
        default: $src = false;
    }
    if (!$src) {
        throw new RuntimeException('No se pudo procesar la imagen enviada.');
    }

    $anchoOrig = (int)$info[0];
    $altoOrig  = (int)$info[1];
    $maxLado = 512;
    $escala = max($anchoOrig, $altoOrig) > $maxLado ? ($maxLado / max($anchoOrig, $altoOrig)) : 1.0;
    $ancho = max(1, (int)round($anchoOrig * $escala));
    $alto  = max(1, (int)round($altoOrig * $escala));

    $dst = imagecreatetruecolor($ancho, $alto);
    if (!$dst) {
        imagedestroy($src);
        throw new RuntimeException('No se pudo preparar la imagen.');
    }
    if ($info[2] === IMAGETYPE_PNG || $info[2] === IMAGETYPE_WEBP) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $ancho, $alto, $trans);
    } else {
        $blanco = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $ancho, $alto, $blanco);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $ancho, $alto, $anchoOrig, $altoOrig);
    imagedestroy($src);

    $dir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        imagedestroy($dst);
        throw new RuntimeException('No se pudo preparar el almacenamiento de imágenes.');
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $tipo[1];
    $destino = $dir . '/' . $nombre;

    $ok = false;
    if ($info[2] === IMAGETYPE_JPEG) $ok = @imagejpeg($dst, $destino, 88);
    elseif ($info[2] === IMAGETYPE_PNG) $ok = @imagepng($dst, $destino, 6);
    elseif ($info[2] === IMAGETYPE_WEBP) $ok = @imagewebp($dst, $destino, 88);
    imagedestroy($dst);

    if (!$ok || !is_file($destino)) {
        throw new RuntimeException('No se pudo guardar la imagen recodificada.');
    }
    return $nombre;
}

/* ---------- Categorías anidadas (RECURSIVIDAD) ---------- */
function categorias_todas(PDO $pdo, bool $soloActivas = false): array
{
    $sql = 'SELECT id_categoria, id_padre, nombre, descripcion, activo FROM categorias'
         . ($soloActivas ? ' WHERE activo = 1' : '') . ' ORDER BY nombre';
    return $pdo->query($sql)->fetchAll();
}

/** Construye el árbol completo de forma recursiva. */
function arbol_categorias(array $todas, ?int $padre = null): array
{
    $rama = [];
    foreach ($todas as $c) {
        if ((($c['id_padre'] === null) ? null : (int)$c['id_padre']) === $padre) {
            $c['hijos'] = arbol_categorias($todas, (int)$c['id_categoria']);
            $rama[] = $c;
        }
    }
    return $rama;
}

/** Devuelve el id indicado y los de todos sus descendientes (recursivo). */
function ids_descendientes(array $todas, int $id): array
{
    $ids = [$id];
    foreach ($todas as $c) {
        if ($c['id_padre'] !== null && (int)$c['id_padre'] === $id) {
            $ids = array_merge($ids, ids_descendientes($todas, (int)$c['id_categoria']));
        }
    }
    return $ids;
}

/** Pinta las opciones de un <select> con sangría por nivel (recursivo). */
function opciones_categorias(array $arbol, ?int $seleccion = null, int $nivel = 0, ?int $excluir = null): string
{
    $html = '';
    foreach ($arbol as $c) {
        if ($excluir !== null && (int)$c['id_categoria'] === $excluir) continue;
        $sel = ($seleccion !== null && (int)$c['id_categoria'] === $seleccion) ? ' selected' : '';
        $html .= '<option value="' . (int)$c['id_categoria'] . '"' . $sel . '>'
              . str_repeat('— ', $nivel) . e($c['nombre']) . '</option>';
        $html .= opciones_categorias($c['hijos'], $seleccion, $nivel + 1, $excluir);
    }
    return $html;
}

/** Pinta el árbol como lista anidada (recursivo). */
function lista_categorias(array $arbol, string $baseUrl = 'catalogo.php'): string
{
    if (!$arbol) return '';
    $html = '<ul class="arbol-categorias">';
    foreach ($arbol as $c) {
        $html .= '<li><a href="' . e(url($baseUrl . '?cat=' . (int)$c['id_categoria'])) . '">' . e($c['nombre']) . '</a>'
              . lista_categorias($c['hijos'], $baseUrl) . '</li>';
    }
    return $html . '</ul>';
}

function badge_estado(string $estado): string
{
    $mapa = [
        'activo' => 'success', 'completado' => 'primary', 'cancelado' => 'secondary', 'en_disputa' => 'danger',
        'pendiente' => 'secondary', 'entregada' => 'info', 'aprobada' => 'success', 'rechazada' => 'warning',
        'abierta' => 'primary', 'cotizada' => 'info', 'cerrada' => 'secondary', 'enviada' => 'info', 'aceptada' => 'success',
        'vencida' => 'secondary', 'en_revision' => 'warning', 'resuelta' => 'success', 'aprobado' => 'success',
        'rechazado' => 'danger', 'revertido' => 'warning', 'suspendido' => 'warning', 'baja' => 'dark',
    ];
    return '<span class="badge text-bg-' . ($mapa[$estado] ?? 'light') . '">' . e(str_replace('_', ' ', $estado)) . '</span>';
}

function estrellas($prom): string
{
    if ($prom === null || !is_numeric($prom)) return '<span class="text-body-secondary small">Aún sin reseñas</span>';
    $valor = max(0, min(5, (float)$prom));
    $etiqueta = number_format($valor, 1);
    $html = '<span class="estrellas" title="' . e($etiqueta) . ' de 5" aria-label="' . e($etiqueta) . ' de 5">';
    for ($i = 0; $i < 5; $i++) {
        $relleno = max(0, min(100, (int)round(($valor - $i) * 100)));
        $html .= '<span class="estrella" style="--estrella-relleno:' . $relleno . '%" aria-hidden="true">★</span>';
    }
    return $html . '</span> <small>' . e($etiqueta) . '</small>';
}

function pagina(int $total, int $porPagina, int $actual): array
{
    $paginas = max(1, (int)ceil($total / $porPagina));
    $actual = min(max(1, $actual), $paginas);
    return ['paginas' => $paginas, 'actual' => $actual, 'offset' => ($actual - 1) * $porPagina];
}

function paginador(array $p, array $params = []): string
{
    if ($p['paginas'] <= 1) return '';
    $html = '<nav aria-label="Paginación"><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $p['paginas']; $i++) {
        $q = http_build_query($params + ['p' => $i]);
        $html .= '<li class="page-item' . ($i === $p['actual'] ? ' active' : '') . '"><a class="page-link" href="?' . e($q) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}
