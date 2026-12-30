<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$titulo = 'Cambiar contraseña';
$token = '';

if (es_post()) {
    csrf_validar();
    if (!smtp_disponible() && config('entorno') !== 'desarrollo') {
        pagina_error(403, 'Recuperación no disponible', 'La recuperación de contraseña por correo no está habilitada.');
    }
    $token = post_texto('token', 65);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmar = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';
    $error = validar_password($password);
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $error = 'El código no es válido o ya venció.';
    } elseif ($error !== null) {
        // Se informa la regla de contraseña sin aceptar el código todavía.
    } elseif (!hash_equals($password, $confirmar)) {
        $error = 'Las contraseñas no coinciden.';
    }

    if ($error !== null) {
        flash('danger', $error);
    } else {
        $hash = hash('sha256', $token);
        $nuevoHash = password_hash($password, PASSWORD_DEFAULT);
        try {
            transaccion($pdo, function () use ($pdo, $hash, $nuevoHash) {
                $st = $pdo->prepare('SELECT id_token, id_usuario FROM tokens_recuperacion
                                     WHERE token_hash = ? AND vence_en > NOW() AND usado_en IS NULL FOR UPDATE');
                $st->execute([$hash]);
                $registro = $st->fetch();
                if (!$registro) throw new ErrorNegocio('El código no es válido o ya venció.');
                $uid = is_string($_POST['uid'] ?? null) ? $_POST['uid'] : '';
                registrar_uid($pdo, $uid, (int)$registro['id_usuario'], 'restablecer_password');
                $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?')->execute([$nuevoHash, $registro['id_usuario']]);
                $st = $pdo->prepare('UPDATE tokens_recuperacion SET usado_en = NOW() WHERE id_token = ? AND usado_en IS NULL AND vence_en > NOW()');
                $st->execute([$registro['id_token']]);
                if ($st->rowCount() !== 1) throw new ErrorNegocio('El código ya fue utilizado o venció.');
                $pdo->prepare('UPDATE tokens_recuperacion SET usado_en = NOW() WHERE id_usuario = ? AND usado_en IS NULL')->execute([$registro['id_usuario']]);
                bitacora('RESTABLECER_PASSWORD', 'usuarios', (int)$registro['id_usuario'], null, null, (int)$registro['id_usuario']);
            });
        } catch (ErrorNegocio $e) {
            flash('danger', $e->getMessage());
            redirigir('restablecer.php');
        }
        cerrar_sesion();
        iniciar_sesion_segura();
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        flash('success', 'Contraseña actualizada. Inicia sesión con tu nueva contraseña.');
        redirigir('login.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="container py-5"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h3 mb-2">Cambiar contraseña</h1>
    <p class="text-body-secondary">El código vence a los 30 minutos y solo puede utilizarse una vez.</p>
    <form method="post" class="needs-validation" novalidate><?= csrf_campo() . uid_campo() ?>
      <div class="mb-3"><label class="form-label" for="token">Código de recuperación</label><input class="form-control" id="token" name="token" required maxlength="64" pattern="[a-fA-F0-9]{64}" value="<?= e($token) ?>" autocomplete="one-time-code"></div>
      <div class="mb-3"><label class="form-label" for="password">Nueva contraseña</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><div class="form-text">Al menos 8 caracteres, con letras y números.</div></div>
      <div class="mb-3"><label class="form-label" for="confirmar">Repite la contraseña</label><input class="form-control" id="confirmar" name="confirmar" type="password" required minlength="8" autocomplete="new-password"></div>
      <button class="btn btn-accent" type="submit">Guardar contraseña</button>
    </form>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
