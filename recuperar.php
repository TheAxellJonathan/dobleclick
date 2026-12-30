<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$titulo = 'Recuperar contraseña';
$correo = '';
$tokenDemo = null;
$smtpActivo = smtp_disponible();

if (es_post()) {
    csrf_validar();
    unset($_SESSION['token_demo_recuperacion']);
    if (!$smtpActivo && config('entorno') !== 'desarrollo') {
        flash('info', 'La recuperación por correo no está habilitada en esta instalación.');
        redirigir('recuperar.php');
    }
    $correo = mb_strtolower(post_texto('correo', 120));
    $enviadoReal = false;
    if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $st = $pdo->prepare("SELECT id_usuario, nombre FROM usuarios WHERE correo = ? AND estado = 'activo'");
        $st->execute([$correo]);
        $usr = $st->fetch();
        if ($usr) {
            $idUsuario = (int)$usr['id_usuario'];
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            try {
                transaccion($pdo, function () use ($pdo, $idUsuario, $tokenHash) {
                    $pdo->prepare('UPDATE tokens_recuperacion SET usado_en = NOW() WHERE id_usuario = ? AND usado_en IS NULL')->execute([$idUsuario]);
                    $pdo->prepare('INSERT INTO tokens_recuperacion (id_usuario, token_hash, vence_en) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                        ->execute([$idUsuario, $tokenHash]);
                    $id = (int)$pdo->lastInsertId();
                    bitacora('SOLICITAR_RECUPERACION', 'tokens_recuperacion', $id, null, ['vigencia_minutos' => 30], $idUsuario);
                    return $id;
                });
                $enviadoReal = enviar_codigo_recuperacion_correo($correo, (string)$usr['nombre'], $token);
                if (!$enviadoReal) {
                    $_SESSION['token_demo_recuperacion'] = $token;
                }
            } catch (ErrorNegocio $e) {
                flash('danger', $e->getMessage());
                redirigir('recuperar.php');
            }
        }
    }
    flash('info', $smtpActivo
        ? 'Si la cuenta existe, enviamos un código de recuperación a tu correo (válido durante 30 minutos).'
        : 'Si la cuenta existe, se generó un código de recuperación válido durante 30 minutos.');
    redirigir('recuperar.php');
}

$tokenDemo = $_SESSION['token_demo_recuperacion'] ?? null;
unset($_SESSION['token_demo_recuperacion']);
$paginaAutenticacion = true;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5 auth-container">
  <section class="auth-glass-surface auth-form-card auth-form-card-recovery" aria-labelledby="recuperar-title">
    <h1 class="h3 mb-2" id="recuperar-title">Recuperar contraseña</h1>
    <p class="auth-form-note mb-4"><?= $smtpActivo ? 'Te enviaremos un código de recuperación a tu correo electrónico.' : (config('entorno') === 'desarrollo' ? 'En modo desarrollo sin SMTP configurado, el código aparecerá aquí una sola vez.' : 'La recuperación por correo no está habilitada en esta instalación.') ?></p>
    <form method="post" class="needs-validation" novalidate><?= csrf_campo() ?>
      <div class="mb-3"><label class="form-label" for="correo">Correo electrónico</label><input class="form-control" id="correo" name="correo" type="email" required maxlength="120" autocomplete="email" value="<?= e($correo) ?>"></div>
      <button class="btn btn-accent w-100" type="submit">Generar código</button>
    </form>
    <?php if ($tokenDemo): ?><div class="alert alert-warning mt-3"><strong>Código de demostración (30 minutos):</strong><code class="d-block text-break mt-2"><?= e($tokenDemo) ?></code><a class="btn btn-sm btn-dc mt-2" href="<?= e(url('restablecer.php')) ?>">Continuar al cambio de contraseña</a></div><?php endif; ?>
    <p class="small mb-0 auth-return-link"><a href="<?= e(url('login.php')) ?>">← Volver al inicio de sesión</a></p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
