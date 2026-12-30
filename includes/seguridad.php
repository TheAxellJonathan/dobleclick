<?php
/** Sesiones, roles, CSRF, escape de salida e identificadores únicos de solicitud. */

function e($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return rtrim(config('base_url', ''), '/') . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): void
{
    header('Location: ' . (preg_match('#^(https?://|/)#', $ruta) ? $ruta : url($ruta)));
    exit;
}

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('DCSESSID');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
    // Expiración por inactividad
    $limite = (int)config('sesion_minutos', 20) * 60;
    if (isset($_SESSION['ultima_actividad']) && (time() - $_SESSION['ultima_actividad']) > $limite) {
        $habia_usuario = isset($_SESSION['id_usuario']);
        $_SESSION = [];
        session_destroy();
        session_start();
        if ($habia_usuario) {
            $_SESSION['sesion_expirada'] = true;
        }
    }
    $_SESSION['ultima_actividad'] = time();
}

function iniciar_login(array $usuario): void
{
    session_regenerate_id(true);             // evita fijación de sesión
    $_SESSION['id_usuario'] = (int)$usuario['id_usuario'];
    $_SESSION['nombre']     = $usuario['nombre'];
    $_SESSION['rol']        = $usuario['rol'];
    $_SESSION['csrf']       = bin2hex(random_bytes(32));
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Usuario autenticado, verificado contra la BD en cada petición (la cookie nunca otorga privilegios). */
function usuario_actual(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['id_usuario'])) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT u.id_usuario, u.nombre, u.apellidos, u.correo, u.telefono, u.avatar_archivo, u.estado, r.nombre AS rol
                         FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE u.id_usuario = ?');
    $st->execute([$_SESSION['id_usuario']]);
    $u = $st->fetch();
    if (!$u || $u['estado'] !== 'activo') {
        cerrar_sesion();
        session_start();
        return $cache = null;
    }
    $_SESSION['rol'] = $u['rol'];
    return $cache = $u;
}

function requerir_login(): array
{
    $u = usuario_actual();
    if (!$u) {
        $_SESSION['volver_a'] = $_SERVER['REQUEST_URI'] ?? '';
        redirigir('login.php');
    }
    return $u;
}

function requerir_rol(string ...$roles): array
{
    $u = requerir_login();
    if (!in_array($u['rol'], $roles, true)) {
        pagina_error(403, 'Acceso denegado', 'No tienes permiso para realizar esta operación.');
    }
    return $u;
}

function ruta_panel(string $rol): string
{
    return ['cliente' => 'cliente/panel.php', 'profesional' => 'profesional/panel.php', 'administrador' => 'admin/panel.php'][$rol] ?? 'index.php';
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_validar(): void
{
    $tokenSesion = $_SESSION['csrf'] ?? null;
    $enviado = $_POST['csrf'] ?? null;
    if (!is_string($tokenSesion) || $tokenSesion === '' || !is_string($enviado) || $enviado === '' || !hash_equals($tokenSesion, $enviado)) {
        pagina_error(403, 'Solicitud no válida', 'El token de seguridad no coincide o la sesión venció. Regresa e inténtalo de nuevo.');
    }
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/* ---------- Identificador único de solicitud (evita registros y cobros duplicados) ---------- */
function nuevo_uid(): string
{
    $d = random_bytes(16);
    $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
    $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

function uid_campo(): string
{
    return '<input type="hidden" name="uid" value="' . e(nuevo_uid()) . '">';
}

/* ---------- Bloqueo persistente de intentos fallidos de login (en BD) ---------- */
function login_esta_bloqueado(PDO $pdo, string $correo, string $ip): ?int
{
    $st = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta) FROM intentos_login WHERE correo = ? AND ip = ? AND bloqueado_hasta > NOW()');
    $st->execute([$correo, $ip]);
    $seg = $st->fetchColumn();
    return $seg !== false && (int)$seg > 0 ? (int)$seg : null;
}

function login_registrar_fallo(PDO $pdo, string $correo, string $ip): void
{
    $st = $pdo->prepare('SELECT id_intento, intentos, ultimo_intento FROM intentos_login WHERE correo = ? AND ip = ?');
    $st->execute([$correo, $ip]);
    $row = $st->fetch();
    if (!$row) {
        $pdo->prepare('INSERT INTO intentos_login (correo, ip, intentos, bloqueado_hasta, ultimo_intento) VALUES (?,?,1,NULL,NOW())')
            ->execute([$correo, $ip]);
        return;
    }
    // Si pasaron más de 15 minutos desde el último intento, reiniciamos el contador
    $reciente = strtotime($row['ultimo_intento']) > (time() - 900);
    $nuevos = $reciente ? ((int)$row['intentos'] + 1) : 1;
    if ($nuevos >= 5) {
        $pdo->prepare('UPDATE intentos_login SET intentos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL 5 MINUTE), ultimo_intento = NOW() WHERE id_intento = ?')
            ->execute([$row['id_intento']]);
    } else {
        $pdo->prepare('UPDATE intentos_login SET intentos = ?, bloqueado_hasta = NULL, ultimo_intento = NOW() WHERE id_intento = ?')
            ->execute([$nuevos, $row['id_intento']]);
    }
}

function login_limpiar_intentos(PDO $pdo, string $correo, string $ip): void
{
    $pdo->prepare('DELETE FROM intentos_login WHERE correo = ? AND ip = ?')->execute([$correo, $ip]);
}
