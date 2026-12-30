<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
if (usuario_actual()) redirigir(ruta_panel(usuario_actual()['rol']));
$titulo = 'Iniciar sesión';
$correo = '';

if (es_post()) {
    csrf_validar();
    $correo = mb_strtolower(post_texto('correo', 120));
    $pass = (string)($_POST['password'] ?? '');
    $ip = ip_cliente();
    // Limitación persistente de intentos en base de datos (por correo e IP)
    $segRestantes = $correo !== '' ? login_esta_bloqueado($pdo, $correo, $ip) : null;
    if ($segRestantes !== null) {
        flash('danger', 'Demasiados intentos fallidos. Espera unos minutos antes de volver a intentarlo.');
    } else {
        $st = $pdo->prepare('SELECT u.id_usuario, u.nombre, u.password_hash, u.estado, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE u.correo = ?');
        $st->execute([$correo]);
        $u = $st->fetch();
        // Se verifica siempre un hash para que el tiempo de respuesta no revele si el correo existe
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsalt1uYV8mmyGpYjQ8cV7nQd0sM8d7x7a';
        $valido = password_verify($pass, $hash) && $u && $u['estado'] === 'activo';
        if ($valido) {
            login_limpiar_intentos($pdo, $correo, $ip);
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id_usuario']]);
            }
            $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?')->execute([$u['id_usuario']]);
            $volver = $_SESSION['volver_a'] ?? '';
            iniciar_login($u);
            bitacora('LOGIN', 'usuarios', (int)$u['id_usuario'], null, null, (int)$u['id_usuario']);
            $base = rtrim(config('base_url', ''), '/');
            if ($volver && $volver[0] === '/' && strpos($volver, '//') !== 0 && strpos($volver, '\\') === false && ($base === '' || strpos($volver, $base . '/') === 0)) {
                redirigir($volver);
            }
            redirigir(ruta_panel($u['rol']));
        }
        if ($correo !== '') {
            login_registrar_fallo($pdo, $correo, $ip);
        }
        bitacora('LOGIN_FALLIDO', 'usuarios', $u ? (int)$u['id_usuario'] : null, null, ['correo' => mb_substr($correo, 0, 120)], $u ? (int)$u['id_usuario'] : null);
        flash('danger', 'Correo o contraseña incorrectos.');   // mensaje genérico
    }
}
$paginaAutenticacion = true;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5 auth-container">
  <section class="auth-glass-surface auth-form-card auth-form-card-login" aria-labelledby="login-title">
    <h1 class="h3 mb-4" id="login-title">Iniciar sesión</h1>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_campo() ?>
      <div class="mb-3"><label class="form-label" for="correo">Correo electrónico</label><input class="form-control" id="correo" name="correo" type="email" required maxlength="120" value="<?= e($correo) ?>" autocomplete="username"></div>
      <div class="mb-3"><label class="form-label" for="password">Contraseña</label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
      <div class="d-grid"><button class="btn btn-accent" type="submit">Entrar</button></div>
    </form>
    <div class="auth-form-links">
      <a href="<?= e(url('recuperar.php')) ?>">¿Olvidaste tu contraseña?</a>
      <span>¿No tienes cuenta? <a href="<?= e(url('registro.php')) ?>">Regístrate</a></span>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
